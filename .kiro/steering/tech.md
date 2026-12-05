---
inclusion: always
---

# Stack técnico (obligatorio y cerrado)

El stack lo fija el curso. **No se proponen otras tecnologías.** Si una tarea parece necesitar algo que no está aquí, se resuelve con lo que hay o se declara como limitación.

| Capa | Tecnología | Notas |
|---|---|---|
| Aplicación web | PHP 8 y MySQL 8 sobre XAMPP | PHP sin framework, patrón MVC simple; acceso a datos con PDO y consultas preparadas |
| Interfaz | HTML, CSS y JavaScript sin frameworks | Nada de React, Vue, Angular, Tailwind ni Bootstrap por CDN |
| Inteligencia artificial | API de Gemini con salida estructurada en JSON | Se usa `responseMimeType: application/json` y `responseSchema`; la llamada se hace desde PHP con cURL |
| Acceso del agente a los datos | Servidor MCP en Python, **solo lectura** | Usuario MySQL con permiso `SELECT` únicamente |
| Orquestación | n8n | Flujo del auditor y del agente estratega |
| Versiones | Git y GitHub (repositorio público) | Commits pequeños con mensaje en español |
| Diagramas | Mermaid dentro de los archivos `.md` | Nunca diagramas pegados como imagen |

## Tecnologías prohibidas en este proyecto
Node.js/Express como backend, Laravel u otros frameworks PHP, React/Vue/Angular, PostgreSQL, MongoDB, SQLite, Firebase, Docker, servicios de pago, ORMs, y cualquier LLM distinto de Gemini.

## Secretos y configuración
- La clave de Gemini y las credenciales de MySQL viven en `.env` (ignorado por Git). Se versiona solo `.env.example` con valores vacíos.
- Ninguna clave aparece en código, documentos ni commits.

## Restricciones de calidad
- Toda entrada del usuario se valida en el servidor (PHP), no solo en JavaScript.
- Toda respuesta de Gemini se valida contra su esquema antes de usarse; si no cumple, se rechaza completa.
- Fechas en formato ISO 8601 (`AAAA-MM-DD`); juego de caracteres `utf8mb4`.
- Las restricciones del modelo de datos (NOT NULL, FOREIGN KEY, CHECK, ENUM) se declaran en MySQL, además de validarse en PHP.
