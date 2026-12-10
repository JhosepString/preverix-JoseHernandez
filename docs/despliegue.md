# Despliegue de PREVERIX

**Dirección pública** pendiente. **Validación local** realizada en `http://127.0.0.1:33317/` sobre una instancia temporal que se apagó al terminar. MCP y n8n se mantienen locales.

## Pasos comprobados

1. Importar [schema.sql](../database/schema.sql) y [seed.sql](../database/seed.sql), en ese orden, en una base vacía. Se verificó la importación con MySQL 8.4.3 y se comprobó que todas las personas de la semilla conservan su código DEMO.
2. Configurar una cuenta de aplicación con `SELECT, INSERT, UPDATE` en la base PREVERIX y otra con `SELECT` para MCP. Comprobar las dos con `SHOW GRANTS`. [Revisión S4](seguridad.md).
3. Copiar [config.example.php](../app/config.example.php) a `app/config.php`, ignorado por Git, y ajustar host, puerto, cuenta y `BASE_URL`. Publicar desde `app/public/` como raíz web. La petición a `/config.php` desde la raíz pública devolvió HTTP 404.
4. Guardar las claves del modelo en un archivo fuera del clon y de la raíz web. Definir `PREVERIX_ENV_FILE` con su ruta absoluta en el proceso de PHP. Mantener deshabilitada la salida de errores PHP y usar un registro privado.
5. Verificar ficha, directorio, mapa, extractor, plan y reporte. Las pantallas devolvieron HTTP 200 en local y la API devolvió nueve celdas, con siete vacíos.

## Publicación pendiente

El servidor de destino debe ofrecer PHP con PDO MySQL, cURL y mbstring, y un MySQL compatible con el esquema. El esquema usa `utf8mb4_unicode_ci` y se probó con MySQL 8.4.3. La importación en el MariaDB de XAMPP queda pendiente. [Stack y autorización de Laragon](../README.md).

Se eligió InfinityFree. Falta acceder al panel y comprobar la base asignada. El [plan gratuito restringe los disparadores](https://forum.infinityfree.com/t/trigger-in-mysql/99284). El esquema usa cuatro para proteger las versiones, la confirmación por el cliente, el historial y el límite por celda. La publicación requiere conservar esas garantías y comprobar F4 desde otra computadora.
