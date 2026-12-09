# Flujo de auditoría de PREVERIX

Inicia Laragon y comprueba que Apache sirve PREVERIX en el puerto 81. Para una base instalada, aplica el bloque `CREATE TABLE informe_auditoria` de [schema.sql](../database/schema.sql). El endpoint de guardado requiere que `N8N_TOKEN` esté definido en el `.env` de PREVERIX.

Inicia n8n 1.x en la misma máquina desde PowerShell con `npx "n8n@1" start` y abre el editor en `http://localhost:5678`. El flujo usa las URL locales de PREVERIX.

## Crear las credenciales

En n8n, abre **Credentials → Create Credential**, busca **Header Auth** y guarda una credencial por cada fila. **Credencial** es el nombre con que se selecciona en el nodo. **Name** es el campo del formulario que define la cabecera HTTP.

| Credencial | Name | Value |
|---|---|---|
| Gemini | `x-goog-api-key` | Clave de la API de Gemini. |
| PREVERIX | `X-Preverix-Token` | Valor de `N8N_TOKEN` del `.env` de PREVERIX. |

[Credenciales Header Auth en n8n](https://docs.n8n.io/integrations/builtin/credentials/httprequest/#using-header-auth) · [Claves de la API de Gemini](https://ai.google.dev/gemini-api/docs/api-key)

## Importar el flujo

1. Ve a **Workflows**, abre un flujo nuevo y selecciona **⋯ → Import from File** en el editor. Elige [flujo_auditoria.json](flujo_auditoria.json). [Documentación de importación de n8n](https://docs.n8n.io/workflows/export-import/).
2. Si n8n pide asignar las credenciales, abre **Resumen con Gemini** y selecciona **Gemini** en **Generic Credential Type → Header Auth**. En **Guardar informe** y **Sin vacíos**, selecciona **PREVERIX** en ese mismo campo. **Auditoría** usa un GET público.
3. Guarda el flujo y pulsa **Test workflow** o **Execute workflow**, según la versión del editor. Con vacíos, Gemini resume la lista y **Guardar informe** envía el resumen. Con cero vacíos, **Sin vacíos** guarda directamente la frase de cierre.
4. Comprueba que el nodo que guarda devuelve `ok: true` e `id`. Abre `?r=mapa` en PREVERIX y verifica que el registro aparezca en **Informes de n8n**.

## Volver a exportar

1. En el editor, abre **⋯ → Download** y guarda la copia JSON del flujo. [Documentación de exportación de n8n](https://docs.n8n.io/workflows/export-import/).
2. Abre la copia antes de compartirla. En los tres nodos autenticados, deja en `credentials.httpHeaderAuth` solo `{"name":"Gemini"}` o `{"name":"PREVERIX"}`, según corresponda. Quita cualquier ID de credencial y cualquier cabecera de autenticación que se haya agregado como parámetro del nodo.
3. Desde la raíz del repositorio, valida el archivo con `python -m json.tool n8n/flujo_auditoria.json` y revisa que el JSON no contenga coincidencias para `key`, `token`, `AIza` y `AQ.`. Los secretos permanecen en las credenciales de n8n.
