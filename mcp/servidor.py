"""
PREVERIX · servidor MCP de SOLO LECTURA (Documento 4, sección 5; R-22).

Expone la base `preverix` a los agentes (Día 5) con dos herramientas:
  - buscar_cargos(familia, nivel, solo_sin_titular)
  - ver_afirmaciones(codigo)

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
    if not usuario or usuario == "root":
        raise RuntimeError("Configure DB_USER_LECTURA (usuario de solo lectura, nunca root) en el .env.")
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
    with conexion.cursor() as cursor:
        cursor.execute("SET SESSION TRANSACTION READ ONLY")
    return conexion


def _consultar(sql: str, parametros: tuple[Any, ...] = ()) -> list[dict[str, Any]]:
    try:
        conexion = _conectar()
    except RuntimeError:
        raise
    except pymysql.MySQLError as error:
        raise RuntimeError("La base de evidencias no está disponible en este momento.") from error
    try:
        with conexion.cursor() as cursor:
            cursor.execute(sql, parametros)
            filas = list(cursor.fetchall())
    except pymysql.MySQLError as error:
        raise RuntimeError("No se pudo leer la base de evidencias.") from error
    finally:
        conexion.close()
    # Fechas y decimales como texto para que viajen en JSON.
    return [{k: (v.isoformat() if hasattr(v, "isoformat") else v) for k, v in fila.items()} for fila in filas]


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

    Cada afirmación trae atributo, valor, cita textual, estado de evidencia, vigencia,
    versión y su fuente (código, enlace, tipo) con la fecha del dato y la fecha de consulta.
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
    afirmaciones = _consultar(
        """
        SELECT a.atributo, a.valor, a.cita_textual, a.estado_evidencia, a.vigencia, a.version,
               a.idioma, a.traduccion_es,
               f.codigo AS fuente_codigo, f.enlace AS fuente_enlace, f.tipo AS fuente_tipo,
               f.fecha_dato, f.fecha_consulta
          FROM v_afirmacion_vigente a
          JOIN fuente f ON f.id = a.fuente_id
         WHERE a.sujeto_tipo = %s AND a.sujeto_id = %s
         ORDER BY a.atributo, a.id
        """,
        (s["tipo"], s["id"]),
    )
    return {
        "sujeto": {"tipo": s["tipo"], "codigo": s["codigo"], "nombre": s["nombre"]},
        "total": len(afirmaciones),
        "afirmaciones": afirmaciones,
    }


if __name__ == "__main__":
    servidor.run()  # stdio
