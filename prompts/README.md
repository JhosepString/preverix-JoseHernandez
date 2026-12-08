# Biblioteca de instrucciones del extractor

Documento 4, sección 3.2. El prompt del extractor **lo redacta el equipo** y es parte de lo que se evalúa.

## Reglas de la biblioteca

- Cada versión es un archivo propio: `extractor_v1.md`, `extractor_v2.md`, … **Nunca se sobrescribe una versión**: si una prueba falla y se corrige el prompt, se crea la versión siguiente y el cambio se registra en `docs/bitacora-dia4.md`.
- La versión que usa la aplicación se elige en el `.env` con `PROMPT_EXTRACTOR=v1` (o `v2`, …). Cada extracción guarda la versión usada (tabla `extraccion`, columna `prompt_version`).
- Cada versión empieza con un encabezado con: **propósito, versión, entradas, salida, reglas y cambios respecto de la versión anterior**.

## Cómo lo usa la aplicación

- El archivo completo se envía como **instrucciones del sistema** del modelo.
- El texto pegado por el usuario viaja **aparte**, como dato, delimitado entre `<texto_fuente>` y `</texto_fuente>`. El prompt puede referirse a él con ese nombre.
- La salida estructurada la fuerza el código con el esquema obligatorio de la sección 3.1 (`responseSchema` en Gemini). El prompt debe pedir exactamente ese esquema, sin agregar ni quitar campos.
- El modelo **no** asigna el estado de evidencia ni la vigencia: lo hace el verificador en código (`app/services/VerificadorService.php`).
