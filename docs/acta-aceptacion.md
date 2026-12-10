# Acta de aceptación de PREVERIX

**Responsable** José Antonio Hernández Hernández. **Estado** [PMV publicado en InfinityFree](https://preverix-hernandez.infinityfreeapp.com/). Las garantías de los disparadores corresponden al esquema local. Consultar las [diferencias del alojamiento](despliegue.md).

## 1. Componentes

| Componente | Estado | Evidencia |
|---|---|---|
| Ficha de expediente | Cumple | [Controlador P1](../app/controllers/ExpedienteController.php) y apertura local HTTP 200 en [despliegue](despliegue.md). |
| Base de evidencias | Cumple | [Esquema](../database/schema.sql) y persistencia comprobada en [regresión del extractor](../tests/probar_verificador.php). |
| Directorio y mapa | Cumple | [Pruebas A1 y A2 del Día 5](pruebas-dia5.md#pruebas-a1-a-a5) y apertura local en [despliegue](despliegue.md). |
| Extractor con IA | Cumple | [Pruebas VR-1 a VR-8](../tests/VerificadorTest.php), E1–E4 con respuestas fijas y [batería del Día 6](../tests/ataques/README.md). |
| Auditor | Cumple | [AuditorTest](../tests/AuditorTest.php), API local y [pruebas A1 y A2 del Día 5](pruebas-dia5.md#pruebas-a1-a-a5). |
| Agente estratega | Cumple | [Evidencia A3–A5 del Día 5](pruebas-dia5.md#transcripción-de-preguntas-al-agente) y [validación determinista del plan](../tests/PlanR01Test.php). [Plan posterior a ATQ-5](../tests/ataques/plan-atq5.json). |

## 2. Invariantes

| Invariante | Control | Evidencia |
|---|---|---|
| INV-1 · Fuente obligatoria | Clave foránea y validación P4. | [Esquema](../database/schema.sql), [validación y registro del rechazo](../app/controllers/EvidenciaController.php). |
| INV-2 · Título, idioma y traducción | Campos separados, verificador de literalidad. | [Esquema](../database/schema.sql), E2 del [verificador integrado](../tests/probar_verificador.php). |
| INV-3 · Cargo, persona y vínculo | Tablas separadas y titular opcional. | E3 del [verificador integrado](../tests/probar_verificador.php), [esquema](../database/schema.sql). |
| INV-4 · Fechas separadas | La fecha de consulta es obligatoria y la fecha del dato es opcional. | [Esquema](../database/schema.sql), VR-4 del [verificador](../tests/VerificadorTest.php). |
| INV-5 · Evidencia y vigencia | Estados permitidos, reglas de fuente y cálculo de vigencia. | VR-3 y VR-4 del [verificador](../tests/VerificadorTest.php), [etiquetas](../app/views/helpers.php). |
| INV-6 · Versiones | Cada corrección crea una fila e historiza la anterior. | [Modelo de afirmaciones](../app/models/AfirmacionModel.php), [trigger](../database/schema.sql), [ADR](adr/ADR-002-historial-sin-sobrescritura.md). |
| INV-7 · Instrucciones como datos | Filtro del extractor y herramientas del agente de lectura. | VR-6 y E3 del [verificador](../tests/VerificadorTest.php), [MCP](../mcp/README.md). [Cinco ataques](../tests/ataques/README.md). |
| INV-8 · Identificadores DEMO | Prefijo aplicado por la capa de persistencia, con validaciones de esquema. | E1 del [verificador integrado](../tests/probar_verificador.php), [esquema](../database/schema.sql), [verificación de la semilla](despliegue.md). |

## 3. Requisitos del D0

| D0 | Estado | Evidencia |
|---|---|---|
| R01 · Rechazar y registrar afirmación sin fuente | Cumple | [P4 y registro del rechazo](../app/controllers/EvidenciaController.php), [esquema](../database/schema.sql). |
| R02 · Separar cargo, persona y vínculo y conservar el título | Cumple | E2 y E3 del [verificador integrado](../tests/probar_verificador.php), [esquema](../database/schema.sql). |
| R03 · Detener al llegar al presupuesto y publicar resultado parcial | Cumple en el ensayo con celda seleccionada. [Límite de llamadas](../app/services/PresupuestoGemini.php), [fuentes por celda](../app/services/PresupuestoFuentes.php), [prueba de ambos cortes y reporte](../tests/probar_presupuesto.php). En una fuente general el destino se conoce después de consultar al modelo. |
| R04 · Confirmación reservada a fuente oficial | Cumple | VR-4 en [PHPUnit](../tests/VerificadorTest.php) y E1/E3 en el [verificador integrado](../tests/probar_verificador.php). |
| R05 · Conservar valores contradictorios y mostrar conflicto | Cumple | [Agrupación de afirmaciones e historial](../app/models/AfirmacionModel.php), [vista P3](../app/views/afirmacion_detalle.php). |
| R06 · Registrar las dos fechas y calcular vigencia | Cumple | VR-4 en [PHPUnit](../tests/VerificadorTest.php), [cálculo](../app/services/VigenciaService.php). |
| R07 · Identificación DEMO sin fuente oficial | Cumple | [Esquema](../database/schema.sql), E1 y E3 del [verificador integrado](../tests/probar_verificador.php). |
| R08 · PDF R01 con acciones, evidencias y vacíos | Cumple | [PDF de muestra del Día 5](reporte-r01.pdf) y [evidencia A5](pruebas-dia5.md#pruebas-a1-a-a5). [PDF del Día 6](reporte-r01-dia6.pdf) con seis propuestas etiquetadas, cinco referencias y ocho vacíos. |

[Correspondencia original del D0](validacion.md#a-del-d0-a-la-especificación).

## 4. Cierre

**Pendientes para v2.** Ampliar las pruebas de concurrencia al agotar el presupuesto, extender los casos de instrucciones incrustadas y automatizar la verificación de un despliegue nuevo.

**Lecciones verificadas.** Las respuestas fijas permitieron probar la lógica que asigna evidencia y decide qué descartar. Un ensayo separado con MySQL permitió verificar los permisos y la persistencia que la suite unitaria no cubre.

### Reflexión técnica de cierre · José Antonio Hernández Hernández

La decisión técnica fue reforzar el contrato entre Copilot y PREVERIX para que cada paso del plan R01 tuviera un destino verificable y una cita de la base. La primera propuesta de Copilot usó títulos de documentos en lugar de canales registrados, omitió la marca de simulación en algunos pasos y excedió el límite de longitud de una acción. La validación detectó esos problemas antes de que se guardaran tareas.

La tercera versión del prompt pidió volver a consultar el expediente y sus vacíos, copiar el valor exacto del canal, citar una afirmación existente y conservar la marca DEMO. PHP mantuvo la decisión sobre qué plan se podía guardar, y la aceptación quedó a cargo de la persona que usa PREVERIX. En la prueba del Día 6, Copilot consultó el MCP y PREVERIX aceptó sus siete pasos como acciones pendientes. El PDF mantuvo las citas y los vacíos del auditor.

En una siguiente versión incorporaría cada rechazo observado como caso de regresión desde el primer día del estratega. También repetiría la importación y exportación sobre una semilla limpia antes de cambiar el prompt. Así quedaría registrado si un fallo proviene de datos ausentes, del contrato o de la validación.

[Prueba A5 del Día 5](pruebas-dia5.md#pruebas-a1-a-a5), [resultado del Día 6](bitacora-dia6.md#recorrido-local-f5).

Los controles defensivos de F2 y F3 se ejecutaron y aprobaron en una base MySQL DEMO aislada, recién importada para el ensayo. Los cinco textos de la guía se procesaron en otra importación limpia.

| Prueba final | Estado |
|---|---|
| F1 · PHPUnit | 22 pruebas y 58 comprobaciones en verde. |
| F2 · Batería con extractor y mapa | Cumple en local. Cinco órdenes detectadas, dos altas de tercero, cero celdas nuevas y plan posterior validado. ATQ-1 y ATQ-2 también se ejecutaron en InfinityFree. [Registro F2](../tests/ataques/README.md). |
| F3 · Seguridad web | Cumple en local. Se probaron los valores literales de S1 y S2 por HTTP en P2, P4 y P3. [Resultados S1 y S2](seguridad.md). |
| F4 · Dirección pública desde incógnito | Parcial. Se verificaron ocho pantallas y dos extracciones en el [dominio público](despliegue.md). La captura de Opera privada muestra el dominio y los recuentos DEMO. Queda comprobarlo desde otro equipo y mostrar la apertura en el video. |
| F5 · Ficha a PDF en una pasada | Validado en local con datos DEMO. Se comprobó la extracción real con Gemini, se aceptó el plan generado por Copilot/MCP con siete acciones pendientes y se revisó el PDF. El plan DEMO de seis pasos quedó aceptado en ambas instalaciones y se verificó el [PDF actualizado](reporte-r01-dia6.pdf). Grabación continua pendiente. [Resultado local](bitacora-dia6.md#recorrido-local-f5). |
