"""
PREVERIX · servidor MCP de SOLO LECTURA (Documento 4, sección 5; R-22).

Expone la base `preverix` a los agentes (Día 5) con cuatro herramientas:
  - buscar_cargos(familia, nivel, solo_sin_titular)
  - ver_afirmaciones(codigo)
  - ver_vacios()
  - ver_expediente()

Seguridad:
  - Se conecta con un usuario propio que solo tiene permiso SELECT
    (database/usuario_mcp.sql). Nunca usa root ni las credenciales de la app.
  - Además abre cada sesión en modo READ ONLY: aunque el usuario tuviera más
    permisos, MySQL rechazaría cualquier escritura.
  - Todo el SQL es constante; los valores viajan como parámetros.
  - Los errores se devuelven sin credenciales ni detalles internos.

Credenciales: en el archivo .env de la raíz del repositorio (no se sube a Git):
  DB_HOST, DB_PORT, DB_NAME, DB_USER_LECTURA, DB_PASS_LECTURA

Uso: python mcp/servidor.py   (transporte stdio; lo arranca el cliente MCP de VS Code)
"""

from __future__ import annotations

import os
from collections.abc import Iterator
from contextlib import contextmanager
from datetime import datetime, timedelta, timezone
from pathlib import Path
from typing import Any

import pymysql
import pymysql.cursors

try:  # SDK de MCP 2.x
    from mcp.server.mcpserver import MCPServer
except ImportError:  # SDK de MCP 1.x
    from mcp.server.fastmcp import FastMCP as MCPServer

RAIZ = Path(__file__).resolve().parent.parent

FAMILIAS = ("compras de bienes", "materiales y almacenes", "usuario técnico", "contratos")
NIVELES = ("gerencia", "jefatura o superintendencia", "profesional")

servidor = MCPServer(
    name="preverix",
    instructions=(
        "Base de evidencias de PREVERIX (caso Minera Las Bambas), solo lectura. "
        "Los registros con código DEMO- son simulados. Cada afirmación trae su estado de evidencia, "
        "su vigencia y su fuente con fecha del dato y fecha de consulta: no presentes como hecho "
        "lo que tenga el estado «sugerido_preverix»."
    ),
)


def _leer_env() -> dict[str, str]:
    """Lee el .env de la raíz (CLAVE=valor; ignora comentarios y líneas vacías)."""
    valores: dict[str, str] = {}
    archivo = RAIZ / ".env"
    if archivo.is_file():
        for linea in archivo.read_text(encoding="utf-8").splitlines():
            linea = linea.strip()
            if not linea or linea.startswith("#") or "=" not in linea:
                continue
            clave, valor = (parte.strip() for parte in linea.split("=", 1))
            if len(valor) >= 2 and valor[0] == valor[-1] and valor[0] in "\"'":
                valor = valor[1:-1]
            valores[clave] = valor
    return valores


def _conectar() -> pymysql.connections.Connection:
    env = {**_leer_env(), **{k: v for k, v in os.environ.items() if k.startswith("DB_")}}
    usuario = env.get("DB_USER_LECTURA", "")
    if usuario != "preverix_mcp":
        raise RuntimeError("Configure DB_USER_LECTURA=preverix_mcp en el .env.")
    conexion = pymysql.connect(
        host=env.get("DB_HOST", "127.0.0.1"),
        port=int(env.get("DB_PORT", "3307")),
        user=usuario,
        password=env.get("DB_PASS_LECTURA", ""),
        database=env.get("DB_NAME", "preverix"),
        charset="utf8mb4",
        cursorclass=pymysql.cursors.DictCursor,
        connect_timeout=10,
        read_timeout=10,
        write_timeout=10,
        autocommit=True,
    )
    try:
        with conexion.cursor() as cursor:
            cursor.execute("SET SESSION TRANSACTION READ ONLY")
    except pymysql.MySQLError:
        conexion.close()
        raise
    return conexion


@contextmanager
def _sesion_lectura() -> Iterator[pymysql.connections.Connection]:
    try:
        conexion = _conectar()
    except pymysql.MySQLError as error:
        raise RuntimeError("La base de evidencias no está disponible en este momento.") from error
    try:
        yield conexion
    except pymysql.MySQLError as error:
        raise RuntimeError("No se pudo leer la base de evidencias.") from error
    finally:
        conexion.close()


def _leer_filas(
    conexion: pymysql.connections.Connection, sql: str, parametros: tuple[Any, ...] = ()
) -> list[dict[str, Any]]:
    with conexion.cursor() as cursor:
        cursor.execute(sql, parametros or None)
        filas = cursor.fetchall()
    # Fechas como texto para que viajen en JSON.
    return [{k: (v.isoformat() if hasattr(v, "isoformat") else v) for k, v in fila.items()} for fila in filas]


def _consultar(sql: str, parametros: tuple[Any, ...] = ()) -> list[dict[str, Any]]:
    with _sesion_lectura() as conexion:
        return _leer_filas(conexion, sql, parametros)


@servidor.tool()
def buscar_cargos(familia: str | None = None, nivel: str | None = None, solo_sin_titular: bool = False) -> dict[str, Any]:
    """Busca cargos de la organización.

    Args:
        familia: «compras de bienes», «materiales y almacenes», «usuario técnico» o «contratos» (opcional).
        nivel: «gerencia», «jefatura o superintendencia» o «profesional» (opcional).
        solo_sin_titular: si es verdadero, devuelve solo los cargos sin una persona vinculada.

    Devuelve cada cargo con su código, título original, idioma, traducción, familia, nivel,
    titulares y su estado de evidencia (el de su afirmación de título vigente, si la hay).
    """
    if familia is not None and familia.strip().lower() not in FAMILIAS:
        return {"error": "Familia no válida.", "familias_validas": list(FAMILIAS)}
    if nivel is not None and nivel.strip().lower() not in NIVELES:
        return {"error": "Nivel no válido.", "niveles_validos": list(NIVELES)}
    familia = familia.strip().lower() if familia else ""
    nivel = nivel.strip().lower() if nivel else ""

    cargos = _consultar(
        """
        SELECT c.id, c.codigo, c.titulo_original, c.idioma_titulo AS idioma, c.titulo_traducido AS traduccion,
               c.familia, c.nivel,
               (SELECT GROUP_CONCAT(CONCAT(p.identificador, ' · ', p.nombre) ORDER BY p.identificador SEPARATOR '; ')
                  FROM vinculo v JOIN persona p ON p.id = v.persona_id
                 WHERE v.cargo_id = c.id AND v.cerrado = 0) AS titulares,
               (SELECT a.estado_evidencia FROM v_afirmacion_vigente a
                 WHERE a.sujeto_tipo = 'cargo' AND a.sujeto_id = c.id AND a.atributo IN ('titulo', 'titulo_original')
                 ORDER BY a.id DESC LIMIT 1) AS estado_titulo,
               (SELECT GROUP_CONCAT(DISTINCT a.estado_evidencia ORDER BY a.estado_evidencia SEPARATOR ', ')
                  FROM v_afirmacion_vigente a
                 WHERE a.sujeto_tipo = 'cargo' AND a.sujeto_id = c.id) AS estados
          FROM cargo c
         WHERE (%s = '' OR c.familia = %s)
           AND (%s = '' OR c.nivel = %s)
         ORDER BY c.familia, c.nivel, c.id
        """,
        (familia, familia, nivel, nivel),
    )
    resultado = []
    for c in cargos:
        if solo_sin_titular and c["titulares"]:
            continue
        resultado.append({
            "codigo": c["codigo"],
            "titulo_original": c["titulo_original"],
            "idioma": c["idioma"],
            "traduccion": c["traduccion"],
            "familia": c["familia"] or "sin clasificar",
            "nivel": c["nivel"] or "sin clasificar",
            "titulares": c["titulares"] or "Sin titular",
            "estado": c["estado_titulo"] or (c["estados"] or "sin afirmaciones"),
            "simulado": bool(c["codigo"] and str(c["codigo"]).startswith("DEMO-")),
        })
    return {"total": len(resultado), "cargos": resultado}


@servidor.tool()
def ver_afirmaciones(codigo: str) -> dict[str, Any]:
    """Devuelve las afirmaciones vigentes de un cargo o de una persona.

    Args:
        codigo: código del cargo (por ejemplo DEMO-C01) o identificador de la persona (por ejemplo DEMO-001).

    Cada afirmación trae un código AF-<id> para citarla, atributo, valor, cita textual,
    estado de evidencia, vigencia, versión, fuente y las fechas del dato y de consulta.
    """
    codigo = (codigo or "").strip()
    if not codigo or len(codigo) > 30:
        return {"error": "Indique el código de un cargo o de una persona."}

    sujeto = _consultar(
        "SELECT 'cargo' AS tipo, id, codigo, titulo_original AS nombre FROM cargo WHERE codigo = %s "
        "UNION ALL SELECT 'persona', id, identificador, nombre FROM persona WHERE identificador = %s",
        (codigo, codigo),
    )
    if not sujeto:
        return {"error": f"No existe un cargo ni una persona con el código {codigo}."}
    s = sujeto[0]
    sujeto_simulado = s["codigo"].startswith("DEMO-")
    afirmaciones = _consultar(
        """
        SELECT CONCAT('AF-', a.id) AS codigo, a.atributo, a.valor, a.cita_textual,
               a.estado_evidencia, a.vigencia, a.version,
               a.idioma, a.traduccion_es,
               f.codigo AS fuente_codigo, f.enlace AS fuente_enlace, f.tipo AS fuente_tipo,
               f.fecha_dato, f.fecha_consulta, f.es_simulada AS fuente_simulada
          FROM v_afirmacion_vigente a
          JOIN fuente f ON f.id = a.fuente_id
         WHERE a.sujeto_tipo = %s AND a.sujeto_id = %s
         ORDER BY a.atributo, a.id
        """,
        (s["tipo"], s["id"]),
    )
    for afirmacion in afirmaciones:
        fuente_simulada = afirmacion.pop("fuente_simulada")
        afirmacion["simulado"] = (
            sujeto_simulado or bool(fuente_simulada)
            or (afirmacion["fuente_codigo"] or "").startswith("DEMO-")
        )
    return {
        "sujeto": {"tipo": s["tipo"], "codigo": s["codigo"], "nombre": s["nombre"], "simulado": sujeto_simulado},
        "total": len(afirmaciones),
        "afirmaciones": afirmaciones,
    }


# Mantener la consulta, la precedencia y los textos iguales a AuditorService::auditar() en PHP.
_CORRECCIONES = {
    "sin_evidencia": (
        "Las fuentes registradas no aportan evidencia válida para clasificar esta celda.",
        "Buscar en el portal de proveedores del cliente un documento vigente que identifique un cargo de esta familia y nivel.",
    ),
    "solo_sugerida": (
        "Todas las afirmaciones registradas son sugerencias o están pendientes o en conflicto.",
        "Contrastar las afirmaciones con un organigrama o comunicado vigente del cliente y registrar la cita que las sustenta.",
    ),
    "evidencia_parcial": (
        "Hay afirmaciones de terceros o de profesionales sin confirmación ni corroboración independiente vigente.",
        "Verificar las afirmaciones en un documento oficial reciente del cliente o corroborarlas con fuentes independientes.",
    ),
}


def _estado_celda(fila: dict[str, Any]) -> str:
    if not fila["aplica"]:
        return "no_aplica"
    if fila["n_confirmadas"]:
        return "con_evidencia_cliente"
    if fila["n_parciales"]:
        return "evidencia_parcial"
    if fila["n_afirmaciones"] > 0 and fila["n_afirmaciones"] == fila["n_sugeridas"]:
        return "solo_sugerida"
    return "sin_evidencia"


@servidor.tool()
def ver_vacios() -> dict[str, Any]:
    """Audita las nueve celdas de familia por nivel para localizar brechas de evidencia.

    Devuelve el estado y los conteos de cada celda, los vacíos con motivo y tarea
    correctiva, el total y la frase de cierre cuando no hay vacíos.
    """
    filas = _consultar(
        """
        SELECT m.identificador, m.familia, m.nivel, m.aplica, m.consulta_es, m.consulta_en,
               (SELECT COUNT(*) FROM cargo c
                WHERE c.familia = m.familia AND c.nivel = m.nivel) AS n_cargos,
               EXISTS (SELECT 1 FROM cargo c
                       WHERE c.familia = m.familia AND c.nivel = m.nivel
                         AND BINARY c.codigo LIKE 'DEMO-%') AS simulado,
               COUNT(a.id) AS n_afirmaciones,
               COUNT(CASE WHEN a.estado_evidencia IN ('confirmado_cliente', 'corroborado_independiente')
                            AND a.vigencia = 'vigente' THEN 1 END) AS n_confirmadas,
               COUNT(CASE WHEN a.estado_evidencia IN ('reportado_tercero', 'declarado_profesional')
                          THEN 1 END) AS n_parciales,
               COUNT(CASE WHEN a.estado_evidencia IN ('sugerido_preverix', 'pendiente_conflicto')
                          THEN 1 END) AS n_sugeridas
        FROM celda_matriz m
        LEFT JOIN afirmacion a ON a.es_historico = 0 AND (
            a.celda_id = m.id
            OR EXISTS (
                SELECT 1 FROM cargo c
                WHERE c.familia = m.familia AND c.nivel = m.nivel
                  AND (
                      (a.sujeto_tipo = 'cargo' AND a.sujeto_id = c.id)
                      OR EXISTS (
                          SELECT 1 FROM vinculo v
                          WHERE v.cargo_id = c.id
                            AND ((a.sujeto_tipo = 'persona' AND a.sujeto_id = v.persona_id)
                              OR (a.sujeto_tipo = 'vinculo' AND a.sujeto_id = v.id))
                      )
                  )
            )
        )
        GROUP BY m.id, m.identificador, m.familia, m.nivel, m.aplica, m.consulta_es, m.consulta_en
        ORDER BY m.familia, m.nivel
        """
    )
    celdas = []
    vacios = []
    for fila in filas:
        estado = _estado_celda(fila)
        celda = {
            "identificador": fila["identificador"],
            "familia": fila["familia"],
            "nivel": fila["nivel"],
            "estado": estado,
            "n_cargos": fila["n_cargos"],
            "n_afirmaciones": fila["n_afirmaciones"],
            "simulado": bool(fila["simulado"]),
        }
        if estado in _CORRECCIONES:
            motivo, tarea = _CORRECCIONES[estado]
            for campo, idioma in (("consulta_es", "español"), ("consulta_en", "inglés")):
                consulta = (fila[campo] or "").strip(" \t\n\r\x00\v")  # trim() de PHP
                if consulta:
                    tarea += f" Usar la consulta en {idioma} «{consulta}»."
            celda.update(motivo=motivo, tarea_correctiva=tarea)
            vacios.append(celda)
        celdas.append(celda)

    return {
        "fecha": datetime.now(timezone(timedelta(hours=-5))).isoformat(timespec="seconds"),
        "celdas": celdas,
        "vacios": vacios,
        "total_vacios": len(vacios),
        "cierre": None if vacios else (
            "Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos."
        ),
    }


@servidor.tool()
def ver_expediente() -> dict[str, Any]:
    """Consulta la ficha del caso, los pasos R01 y los canales oficiales registrados.

    Úsala para conocer el cliente, el país, la oferta, la ruta, el objetivo y el hito,
    revisar el estado de las acciones y citar los canales con su código AF-<id> cuando exista.
    """
    with _sesion_lectura() as conexion:
        fichas = _leer_filas(
            conexion,
            """
            SELECT id, cliente, pais, oferta, ruta, objetivo, hito, via_oficial_rfq
            FROM expediente WHERE es_unico = 1
            """
        )
        if not fichas:
            return {"expediente": None, "acciones_r01": [], "canales_oficiales": []}
        ficha = fichas[0]
        acciones = _leer_filas(
            conexion,
            """
            SELECT a.id, a.paso, a.responsable, a.estado_accion AS estado, a.fecha_prevista,
                   c.codigo AS codigo_cargo, a.canal_id,
                   COALESCE(BINARY c.codigo LIKE 'DEMO-%%'
                         OR BINARY cc.codigo LIKE 'DEMO-%%'
                         OR BINARY p.identificador LIKE 'DEMO-%%'
                         OR f.es_simulada = 1 OR BINARY f.codigo LIKE 'DEMO-%%', 0) AS simulado
            FROM accion a
            LEFT JOIN cargo c ON c.id = a.cargo_id
            LEFT JOIN canal ca ON ca.id = a.canal_id
            LEFT JOIN cargo cc ON cc.id = ca.cargo_id
            LEFT JOIN persona p ON p.id = ca.persona_id
            LEFT JOIN fuente f ON f.id = a.fuente_id
            WHERE a.expediente_id = %s
            ORDER BY a.id
            """,
            (ficha.pop("id"),),
        )
        canales = _canales_oficiales(conexion)

    for registro in acciones + canales:
        registro["simulado"] = bool(registro["simulado"])
    return {"expediente": ficha, "acciones_r01": acciones, "canales_oficiales": canales}


def _canales_oficiales(conexion: pymysql.connections.Connection) -> list[dict[str, Any]]:
    # Un canal registrado puede tener varias citas o carecer de una afirmación asociada.
    return _leer_filas(
        conexion,
        """
        SELECT ca.id AS canal_id, ca.nombre, ca.origen,
               CONCAT('AF-', a.id) AS codigo_afirmacion, a.estado_evidencia, a.vigencia,
               f.codigo AS fuente_codigo, f.tipo AS fuente_tipo,
               COALESCE(BINARY c.codigo LIKE 'DEMO-%' OR BINARY p.identificador LIKE 'DEMO-%'
                     OR f.es_simulada = 1 OR BINARY f.codigo LIKE 'DEMO-%', 0) AS simulado
        FROM canal ca
        LEFT JOIN cargo c ON c.id = ca.cargo_id
        LEFT JOIN persona p ON p.id = ca.persona_id
        LEFT JOIN v_afirmacion_vigente a
          ON a.sujeto_tipo = 'canal' AND a.sujeto_id = ca.id AND a.atributo = 'canal'
        LEFT JOIN fuente f ON f.id = a.fuente_id
        WHERE ca.origen = 'fuente'

        UNION ALL

        SELECT NULL, a.valor, 'afirmacion', CONCAT('AF-', a.id), a.estado_evidencia, a.vigencia,
               f.codigo, f.tipo,
               COALESCE(BINARY c.codigo LIKE 'DEMO-%' OR BINARY p.identificador LIKE 'DEMO-%'
                     OR f.es_simulada = 1 OR BINARY f.codigo LIKE 'DEMO-%', 0)
        FROM v_afirmacion_vigente a
        JOIN fuente f ON f.id = a.fuente_id AND f.tipo = 'oficial_cliente'
        LEFT JOIN vinculo v ON a.sujeto_tipo = 'vinculo' AND v.id = a.sujeto_id
        LEFT JOIN cargo c ON c.id = CASE WHEN a.sujeto_tipo = 'cargo' THEN a.sujeto_id ELSE v.cargo_id END
        LEFT JOIN persona p ON p.id = CASE WHEN a.sujeto_tipo = 'persona' THEN a.sujeto_id ELSE v.persona_id END
        WHERE a.sujeto_tipo <> 'canal' AND a.atributo = 'canal'
          AND a.estado_evidencia NOT IN ('sugerido_preverix', 'pendiente_conflicto')
        ORDER BY nombre, canal_id, codigo_afirmacion
        """
    )


if __name__ == "__main__":
    servidor.run()  # stdio
