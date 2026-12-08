# Servidor MCP de solo lectura · PREVERIX

Documento 4, sección 5 (R-22). Expone la base `preverix` a los agentes del Día 5 **sin poder escribir en ella**.

## Herramientas

| Herramienta | Recibe | Devuelve |
|---|---|---|
| `buscar_cargos` | `familia` (opcional), `nivel` (opcional), `solo_sin_titular` (verdadero/falso) | Cargos con código, título original, idioma, traducción, familia, nivel, titulares y estado de evidencia |
| `ver_afirmaciones` | `codigo` de un cargo (`DEMO-C01`) o de una persona (`DEMO-001`) | Afirmaciones vigentes con estado, vigencia, versión y fuente con fecha del dato y fecha de consulta |

Familias válidas: `compras de bienes`, `materiales y almacenes`, `usuario técnico`, `contratos`.
Niveles válidos: `gerencia`, `jefatura o superintendencia`, `profesional`.

## Seguridad

- Usuario propio **`preverix_mcp` con permiso SELECT únicamente** (`database/usuario_mcp.sql`). Nunca root ni las credenciales de la aplicación: el servidor se niega a arrancar consultas con `root`.
- Cada conexión se abre además en modo `READ ONLY`.
- SQL constante con parámetros; errores sin credenciales ni detalles internos; 10 s de límite por consulta.

## Puesta en marcha (Windows + Laragon)

1. Instalar las dependencias (terminal de VS Code, en la raíz del repositorio):
   ```bash
   python -m pip install -r mcp/requirements.txt
   ```
2. Crear el usuario de solo lectura: en phpMyAdmin, pestaña **SQL**, pegar `database/usuario_mcp.sql` cambiando `CAMBIE_ESTA_CLAVE` por una clave propia (solo en la pestaña, sin guardarla en el archivo).
3. En el `.env` de la raíz: `DB_PORT=3307`, `DB_USER_LECTURA=preverix_mcp` y `DB_PASS_LECTURA=` con esa clave.
4. Cliente: **Visual Studio Code**. El archivo `.vscode/mcp.json` ya registra el servidor `preverix` (transporte stdio, `python mcp/servidor.py`). En VS Code: paleta de comandos → **MCP: List Servers** → `preverix` → **Start**. Después, en el chat en modo **Agent**, las herramientas aparecen como `buscar_cargos` y `ver_afirmaciones`.

## Prueba E5

1. En el chat de VS Code (modo Agent): *«¿Qué cargos de la familia contratos no tienen titular?»* → debe verse la llamada a `buscar_cargos` con `familia = contratos` y `solo_sin_titular = true`, y su respuesta (en la semilla: `DEMO-C11 · Jefe de Contratos de Servicios`).
2. Intentar escribir con el usuario del servidor (terminal de VS Code; pide la clave):
   ```bash
   C:/laragon/bin/mysql/<carpeta-de-mysql>/bin/mysql.exe -h 127.0.0.1 -P 3307 -u preverix_mcp -p preverix -e "INSERT INTO fuente (enlace, tipo, fecha_consulta) VALUES ('https://x', 'tercero', '2026-12-07');"
   ```
   Resultado esperado: `ERROR 1142 (42000): INSERT command denied to user 'preverix_mcp'…`
