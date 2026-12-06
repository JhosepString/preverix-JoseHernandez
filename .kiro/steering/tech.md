---
inclusion: always
---

# Stack técnico (obligatorio y cerrado)

El stack lo fija el curso. **No se proponen otras tecnologías.** Si una tarea parece necesitar algo que no está aquí, se resuelve con lo que hay o se declara como limitación.

## Entorno local: Laragon (autorizado por la docente)
El curso indica XAMPP; en este proyecto se usa **Laragon** con autorización de la docente, porque XAMPP no funciona en el equipo de desarrollo. Laragon ofrece el mismo stack (Apache + PHP + MySQL), así que nada del diseño depende de esta elección.

| Elemento | Valor en este equipo |
|---|---|
| Laragon | 2025, v8.3.0 |
| PHP | 8.3 |
| MySQL | 8.4 |
| Apache | puerto **81** (no 80) |
| MySQL | puerto **3307** (no 3306) |
| Carpeta del proyecto | `C:\laragon\www\preverix-JoseHernandez` |
| URL local | `http://localhost:81/preverix-JoseHernandez/app/public/` |
| Administración de BD | HeidiSQL (incluido en Laragon) o phpMyAdmin |

- Host, puerto, base de datos, usuario y contraseña de MySQL se leen de `app/config.php` (en `.gitignore`; se versiona `app/config.example.php` sin valores reales); nunca se escriben fijos en el código, para que la aplicación funcione igual en Laragon o en XAMPP.
- Toda URL interna se arma desde una constante `BASE_URL` definida en `app/config.php`, porque el puerto 81 rompe las rutas escritas a mano.

## Capas
| Capa | Tecnología | Notas |
|---|---|---|
| Aplicación web | PHP 8.3 y MySQL 8.4 sobre Laragon | PHP sin framework, patrón MVC simple; acceso a datos con PDO y consultas preparadas |
| Interfaz | HTML, CSS y JavaScript sin frameworks | Nada de React, Vue, Angular, Tailwind ni Bootstrap por CDN |
| Inteligencia artificial | API de Gemini con salida estructurada en JSON | Se usa `responseMimeType: application/json` y `responseSchema`; la llamada se hace desde PHP con cURL |
| Acceso del agente a los datos | Servidor MCP en Python, **solo lectura** | Se conecta a MySQL en el puerto 3307 con un usuario que solo tiene permiso `SELECT` |
| Orquestación | n8n | Flujo del auditor y del agente estratega; llama a la aplicación en `http://localhost:81` |
| Versiones | Git y GitHub (repositorio público) | Commits pequeños con mensaje en español |
| Diagramas | Mermaid dentro de los archivos `.md` | Nunca diagramas pegados como imagen |

## Dependencias de Composer permitidas
- **dompdf**: generación del PDF del reporte R01 (biblioteca, no framework).
- **PHPUnit**: pruebas automatizadas, solo como dependencia de desarrollo.

## Tecnologías prohibidas en este proyecto
Node.js/Express como backend, Laravel u otros frameworks PHP, React/Vue/Angular, PostgreSQL, MongoDB, SQLite, Firebase, Docker, servicios de pago, ORMs, y cualquier LLM distinto de Gemini.

## Secretos y configuración
- Toda la configuración vive en `app/config.php` (ignorado por Git). Se versiona solo `app/config.example.php` sin valores reales, con: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_USER_LECTURA`, `DB_PASS_LECTURA`, `BASE_URL` y, desde el Día 4, `GEMINI_API_KEY`.
- La clase `Database` ejecuta al conectar `SET SESSION sql_mode` con `STRICT_ALL_TABLES`, para que un valor fuera de un ENUM o un CHECK sea error y no se convierta en silencio.
- Ninguna clave aparece en código, documentos ni commits.

## Restricciones de calidad
- Toda entrada del usuario se valida en el servidor (PHP), no solo en JavaScript.
- Toda respuesta de Gemini se valida contra su esquema antes de usarse; si no cumple, se rechaza completa.
- Fechas en formato ISO 8601 (`AAAA-MM-DD`); juego de caracteres `utf8mb4` y cotejamiento `utf8mb4_unicode_ci`.
- Las restricciones del modelo de datos (NOT NULL, FOREIGN KEY, CHECK, ENUM) se declaran en MySQL, además de validarse en PHP. MySQL 8.4 aplica los CHECK.