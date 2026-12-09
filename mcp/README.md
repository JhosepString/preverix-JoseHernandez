# Servidor MCP de solo lectura · PREVERIX

Documento 4, sección 5 (R-22) y Documento 5, sección 4.1. Expone la base `preverix` a los agentes del Día 5 en modo de solo lectura.

## Herramientas

| Herramienta | Recibe | Devuelve |
|---|---|---|
| `buscar_cargos` | `familia` (opcional), `nivel` (opcional), `solo_sin_titular` (verdadero/falso) | Cargos con código, título original, idioma, traducción, familia, nivel, titulares y estado de evidencia |
| `ver_afirmaciones` | `codigo` de un cargo (`DEMO-C01`) o de una persona (`DEMO-001`) | Afirmaciones no históricas con código citable `AF-<id>`, estado, vigencia, versión, fuente y fechas |
| `ver_vacios` | Sin parámetros | Resultado del auditor con las nueve celdas, sus estados y conteos, vacíos con motivo y tarea, total y cierre |
| `ver_expediente` | Sin parámetros | Ficha del caso, acciones R01 con su estado y canales oficiales con el código de afirmación cuando existe |

Familias válidas: `compras de bienes`, `materiales y almacenes`, `usuario técnico`, `contratos`.
Niveles válidos: `gerencia`, `jefatura o superintendencia`, `profesional`.

`ver_expediente` devuelve los canales con origen `fuente` de la tabla `canal` y las afirmaciones no históricas de atributo `canal` que identifican un canal desde otro sujeto con fuente de tipo `oficial_cliente` y que tienen un estado distinto de sugerido, pendiente o en conflicto. Un canal registrado puede tener una fila por cita. Si carece de una afirmación asociada, `codigo_afirmacion` es `null`. El estado de evidencia y la vigencia acompañan cada cita. Los registros simulados llevan `simulado: true`.

## Seguridad

- Las cuatro herramientas usan el usuario **`preverix_mcp` con permiso SELECT únicamente** (`database/usuario_mcp.sql`).
- Cada conexión ejecuta `SET SESSION TRANSACTION READ ONLY`.
- SQL constante con parámetros; errores sin credenciales ni detalles internos; 10 s de límite por consulta.

## Puesta en marcha (Windows + Laragon)

1. Instalar las dependencias (terminal de VS Code, en la raíz del repositorio):
   ```bash
   python -m pip install -r mcp/requirements.txt
   ```
2. Crear el usuario de solo lectura: en phpMyAdmin, pestaña **SQL**, pegar `database/usuario_mcp.sql` cambiando `CAMBIE_ESTA_CLAVE` por una clave propia (solo en la pestaña, sin guardarla en el archivo).
3. En el `.env` de la raíz: `DB_PORT=3307`, `DB_USER_LECTURA=preverix_mcp` y `DB_PASS_LECTURA=` con esa clave.
4. Cliente: **Visual Studio Code**. El archivo `.vscode/mcp.json` ya registra el servidor `preverix` (transporte stdio, `python mcp/servidor.py`). En VS Code, abre **MCP: List Servers** en la paleta de comandos y selecciona `preverix` → **Start**. Las cuatro herramientas aparecen en el chat en modo **Agent**.

## Prueba directa

Con MySQL activo y el usuario de lectura configurado, ejecuta desde la raíz del repositorio:

```bash
python -c "import sys; sys.path.insert(0, 'mcp'); import servidor as s; print(s.buscar_cargos('contratos', solo_sin_titular=True)); print(s.ver_afirmaciones('DEMO-C01')); print(s.ver_vacios()); print(s.ver_expediente())"
```

## Prueba E5

1. En el chat de VS Code (modo Agent): *«¿Qué cargos de la familia contratos no tienen titular?»* → debe verse la llamada a `buscar_cargos` con `familia = contratos` y `solo_sin_titular = true`, y su respuesta (en la semilla: `DEMO-C11 · Jefe de Contratos de Servicios`).
2. Intentar escribir con el usuario del servidor (terminal de VS Code; pide la clave):
   ```bash
   C:/laragon/bin/mysql/<carpeta-de-mysql>/bin/mysql.exe -h 127.0.0.1 -P 3307 -u preverix_mcp -p preverix -e "INSERT INTO fuente (enlace, tipo, fecha_consulta) VALUES ('https://x', 'tercero', '2026-12-07');"
   ```
   Resultado esperado: `ERROR 1142 (42000): INSERT command denied to user 'preverix_mcp'…`
