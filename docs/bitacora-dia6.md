# Bitácora del Día 6

**Fecha** 9 de diciembre de 2026. **Proyecto** PREVERIX de José Antonio Hernández Hernández.

## Enmiendas

1. `AuditorService::auditarFilas()` recibe las filas que entrega la consulta, para verificar las decisiones del auditor sin iniciar MySQL en PHPUnit.
2. `PlanValidator` depende de una interfaz de consulta que implementa `PlanModel`. La aplicación sigue consultando la base por el modelo existente.
3. VR-1 conserva la distinción entre objetos y listas JSON. VR-6 verifica que un fragmento que el modelo reporta como instrucción aparezca literalmente en la fuente antes de mostrarlo.
4. Los puntos de entrada deshabilitan la visualización de errores de PHP, Inicio usa avisos genéricos y `PREVERIX_ENV_FILE` permite leer los secretos del modelo desde una ruta externa.

## Pruebas y decisiones

- PHPUnit 11.5.57 con PHP 8.2.12, `php ruta/al/phpunit.phar --testdox`. Resultado de F1: **22 pruebas, 58 comprobaciones**. VR-8 verifica la escritura real del modelo en SQLite en memoria. Los restantes escenarios usan datos fijos.
- Instancia temporal MySQL 8.4.3 con la semilla DEMO. El script del Día 4 terminó con «todas las comprobaciones pasaron». Se validaron rutas HTTP locales y el apagado de la base de ensayo, con resultados en [seguridad](seguridad.md) y [despliegue](despliegue.md).
- `git ls-remote` falló en el primer intento. El reintento confirmó acceso a GitHub. Se eligió InfinityFree para el despliegue.

## Recorrido local F5

Se importó una base DEMO aislada. La ficha cargó, la extracción con respuestas fijas guardó 13 afirmaciones en los casos de regresión y la auditoría devolvió nueve celdas y siete vacíos. Se validó y aceptó por HTTP un plan JSON fijo de cinco pasos contra las citas reales de esa base. El servidor redirigió al reporte y MySQL registró cinco acciones pendientes. El reporte mostró el plan aceptado y Chrome lo exportó a un PDF de 114 470 bytes con cabecera PDF válida.

El primer intento con Gemini terminó con el error de conexión cURL 7. El reintento autorizado con el Texto A y su anexo DEMO procesó la extracción 8 en un intento. Gemini propuso seis afirmaciones. MySQL registró tres nuevas como confirmadas por la fuente oficial simulada y vigentes, y tres descartes por duplicidad (VR-7).

En la misma base DEMO, Copilot en VS Code consultó `ver_expediente`, `ver_vacios`, `buscar_cargos` y `ver_afirmaciones` mediante el MCP de solo lectura. Generó siete verificaciones con citas AF-31, AF-26, AF-10, AF-11 y AF-14 y conservó los siete vacíos del auditor. PREVERIX validó el JSON sin cambios, respondió HTTP 303 al aceptar el plan y registró las siete acciones como pendientes. Se exportaron y revisaron las dos páginas de `PREVERIX-Reporte-R01-Copilot.pdf`. Queda pendiente mostrar el recorrido en una grabación continua.

## Batería defensiva local

Se reconocen avisos explícitos al asistente y notas del sistema de validación. La pantalla mantiene la regla VR-1 y muestra un mensaje genérico para las respuestas inválidas. El detalle del descarte se conserva en la base. PHPUnit comprobó también el manejo de fragmentos en inglés reportados por el modelo y el rechazo de un destino ajeno al registro de cargos o canales oficiales. La regresión E3 con MySQL comparó la cobertura antes y después, y conservó las mismas celdas cubiertas tras la extracción de tercero.

## Repetición de F2 y F3 en una base DEMO nueva

Se ejecutaron los cinco controles con el script reproducible de F2. Se repitieron las comprobaciones de filtros del directorio, validación de P4 y escape HTML en P3 por HTTP. Al detener MySQL, Inicio, Directorio y la API de auditoría devolvieron avisos genéricos. En una segunda instancia se completaron los cinco ataques con Gemini y los valores literales de S1 y S2. El plan posterior se validó con seis pasos. PHPUnit volvió a pasar las 58 comprobaciones. [Controles F2](../tests/ataques/README.md#ejecución-integrada-de-los-controles-locales), [revisión F3](seguridad.md).

## Nota para la release v1.0

PREVERIX organiza la evidencia comercial DEMO, contrasta afirmaciones, señala vacíos y prepara un plan R01 con citas y reporte, con decisión final del usuario. La suite del Día 6 incorpora 22 pruebas y la documentación de aceptación registra la cobertura y los pendientes. [Acta de aceptación](acta-aceptacion.md).

## Guion de verificación para el video

| Tiempo | Mostrar en una grabación continua |
|---|---|
| 0:00–0:30 | Explicar el caso FRP en una frase. Mostrar la release y abrir el dominio público en incógnito. |
| 0:30–2:30 | Abrir ficha, extraer la fuente DEMO, revisar auditor y mapa, validar y aceptar el plan, exportar el PDF. |
| 2:30–3:30 | Mostrar F2 y F3 con los resultados registrados. |
| 3:30–4:15 | Ejecutar PHPUnit y mostrar el resultado en la terminal. |
| 4:15–5:00 | Abrir el acta y presentar los resultados y pendientes. |

Título de Padlet **D6 · José Antonio Hernández Hernández · PMV PREVERIX v1.0**. Adjuntar un solo video y acompañarlo con los enlaces a la release y al despliegue.

## Publicación en InfinityFree

Se publicó [PREVERIX](https://preverix-hernandez.infinityfreeapp.com/) en una cuenta independiente. Se adaptaron las consultas de versiones vigentes y la intercalación de texto. Se importaron 21 tablas y se probaron las ocho pantallas. ATQ-1 y ATQ-2 elevaron el total de afirmaciones de 25 a 27, ambas de tercero. Se documentaron las diferencias del esquema y la comprobación pendiente de F4 en [despliegue](despliegue.md).

## Cierre técnico y evidencia reproducible

- Se reorganizaron las nueve vistas con navegación adaptable. El extractor identifica proveedor, versión, llamadas y fuentes consumidas por celda.
- R03 utiliza fuente_celda, el contador definido en el diseño. Cada par celda y fuente cuenta una vez. La semilla inicia el contador en cero. Las afirmaciones anteriores al control siguen disponibles como antecedentes. En P4 se comprueba el cupo al registrar o corregir. El extractor comprueba la celda seleccionada antes de consultar al modelo y vuelve a verificar los destinos al guardar. Si una fuente general revela su destino durante la extracción, la llamada ya enviada cuenta y el rechazo revierte la escritura.
- La reserva de llamadas usa una actualización condicionada al límite. Un tiempo de espera admite un reintento dentro del presupuesto. El reporte indica la causa y las celdas pendientes. El límite de llamadas pertenece a la sesión del navegador y el de fuentes se conserva en la base.
- En XAMPP se ejecutó [la prueba R03](../tests/probar_presupuesto.php) con respuestas fijas. La tercera fuente entró, repetirla fue válido y la cuarta quedó bloqueada antes de llamar al modelo. La llamada 21 quedó bloqueada con contador 20. Ambos motivos aparecieron en el reporte. Un tiempo de espera simulado consumió dos intentos y dejó constancia del fallo.
- Para repetir la prueba, usar una copia desechable de la aplicación. En copias de schema.sql y seed.sql cambiar el nombre de la base en CREATE DATABASE y USE a preverix_r03_demo, importar en orden y apuntar la configuración de esa copia a dicha base. Ejecutar `php tests/probar_presupuesto.php` desde la copia. La prueba escribe en la base de ensayo.
- Se validó y aceptó el plan de seis verificaciones en Laragon e InfinityFree con autorización del responsable. Se separó la etiqueta de propuesta de la confianza en la fuente. El [reporte final](reporte-r01-dia6.pdf) agrupa las acciones en la segunda página e identifica la fecha y el origen de las citas. La aceptación deja las acciones pendientes.
