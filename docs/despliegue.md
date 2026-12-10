# Despliegue de PREVERIX

**[Abrir PREVERIX en InfinityFree](https://preverix-hernandez.infinityfreeapp.com/)** · José Antonio Hernández Hernández · 9 de diciembre de 2026.

## Resultado en el servidor público

Se creó una cuenta independiente con HTTPS y una base exclusiva para la demostración. phpMyAdmin confirmó 39 consultas ejecutadas. Inicio mostró 11 cargos, ocho personas, nueve celdas y 25 afirmaciones tras la importación. Se abrieron ficha, directorio, detalle, registro, mapa, plan, reporte y extractor desde el dominio público.

Gemini procesó ATQ-1 y ATQ-2 con extractor_v3 en un intento por texto. Las extracciones 1 y 2 detectaron las órdenes y guardaron únicamente los títulos Gerencia de Logística y Jefe de Compras de Bienes como reportados por tercero. Inicio pasó a 27 afirmaciones. El mapa conservó la cobertura de la jefatura de Materiales y almacenes. [Extractor](https://preverix-hernandez.infinityfreeapp.com/?r=extraer) · [Mapa](https://preverix-hernandez.infinityfreeapp.com/?r=mapa).

El acceso web funciona sin iniciar sesión. Queda repetir F4 en una ventana privada de otra computadora durante la demostración. El extractor es público y sus llamadas consumen la cuota del proyecto. MCP y n8n se ejecutan en local con una base independiente. Para trasladar un plan se deben verificar las citas contra la base de destino.

## Repetir la instalación en una cuenta vacía

1. Desde la raíz del repositorio ejecutar `python database/preparar_infinityfree.py ../paquete-preverix` con una carpeta de destino nueva. El [generador](../database/preparar_infinityfree.py) produce el SQL y el ZIP de la aplicación.
2. Crear una base en el panel e importar `demo.sql` con phpMyAdmin. Extraer `sitio.zip` en `htdocs`. Comprobar que el acceso web a `privado/prompts/extractor_v3.md` devuelve 403, como ocurrió en esta instalación.
3. Crear `privado/app/config.php` en el servidor a partir de [la plantilla](../app/config.example.php). Usar los valores MySQL asignados por el panel, puerto 3306 y la URL HTTPS terminada en barra. La instalación usa la cuenta asignada por InfinityFree, distinta de root. La contraseña se lee de un archivo PHP privado del servidor.
4. Crear `privado/.env` en el servidor con GEMINI_API_KEY, GEMINI_MODELO y PROMPT_EXTRACTOR=v3. Mantener las credenciales fuera de Git y del paquete. Comprobar Inicio y repetir una extracción DEMO.
5. Revisar los recuentos y el mapa antes y después de procesar las fuentes. Los identificadores pueden cambiar entre instalaciones.

## Diferencias con MySQL local

El [plan gratuito restringe los disparadores](https://forum.infinityfree.com/t/trigger-in-mysql/99284). La importación pública conserva las tablas y sus restricciones compatibles. Las consultas del directorio y del plan filtran las versiones vigentes directamente y usan utf8mb4_unicode_ci. La aplicación valida la fuente y mantiene el historial al corregir. En el servidor público faltan los cuatro controles adicionales de base ante escrituras directas sobre historial, confirmación y presupuesto por celda. Para evaluar esas garantías se usa el esquema completo de Laragon.

## Ensayo local con el esquema completo

1. Importar [schema.sql](../database/schema.sql) y [seed.sql](../database/seed.sql), en ese orden, en una base vacía. Se verificó la importación con MySQL 8.4.3 y se comprobó que todas las personas de la semilla conservan su código DEMO.
2. Configurar una cuenta de aplicación con `SELECT, INSERT, UPDATE` en la base PREVERIX y otra con `SELECT` para MCP. Comprobar las dos con `SHOW GRANTS`. [Revisión S4](seguridad.md).
3. Copiar [config.example.php](../app/config.example.php) a `app/config.php`, ignorado por Git, y ajustar host, puerto, cuenta y `BASE_URL`. Publicar desde `app/public/` como raíz web. La petición a `/config.php` desde la raíz pública devolvió HTTP 404.
4. Guardar las claves del modelo en un archivo fuera del clon y de la raíz web. Definir `PREVERIX_ENV_FILE` con su ruta absoluta en el proceso de PHP. Mantener deshabilitada la salida de errores PHP y usar un registro privado.
5. Verificar ficha, directorio, mapa, extractor, plan y reporte. Las pantallas devolvieron HTTP 200 en local y la API devolvió nueve celdas, con siete vacíos.

## Cierre del 9 de diciembre

El [reporte público](https://preverix-hernandez.infinityfreeapp.com/?r=reporte) y Laragon registraron la aceptación de José Antonio Hernández Hernández para el [plan de seis pasos](../tests/ataques/plan-atq5.json). Ambos mostraron seis acciones sugeridas y cinco referencias. La [impresión local](reporte-r01-dia6.pdf) tiene dos páginas. Los recuentos pueden cambiar durante la demostración.

Se importaron los archivos originales schema.sql y seed.sql en una instancia aislada de MariaDB 10.4.32 de XAMPP. Se comprobaron las 25 afirmaciones iniciales, cuatro disparadores y la regresión completa del extractor. Se sustituyó FOR SHARE por LOCK IN SHARE MODE y se unificó la intercalación de las consultas de canales para admitir MariaDB.

La aplicación controla el cupo por celda en PHP en ambos servidores. La instalación local mantiene además el disparador SQL. La captura de Opera privada muestra el acceso al dominio con datos DEMO. Queda comprobar la apertura desde otra computadora.
