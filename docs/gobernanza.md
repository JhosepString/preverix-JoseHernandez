# Ficha de gobernanza de PREVERIX

**Responsable del proyecto** · José Antonio Hernández Hernández · Día 6.

## A. Finalidad y usuarios

PREVERIX apoya al ejecutivo comercial de un proveedor de rejillas, plataformas y tuberías de fibra de vidrio (FRP) que busca ingresar a Minera Las Bambas. Reúne evidencia sobre cargos y canales institucionales, indica dónde falta verificar información y propone una secuencia de acciones hasta una eventual solicitud de cotización. El ejecutivo revisa el plan y decide qué acciones acepta. La aplicación registra tareas pendientes y el equipo comercial gestiona directamente los trámites. [Ficha del producto](../.kiro/steering/product.md), [flujo de aceptación](../app/controllers/PlanController.php).

## B. Datos personales

La semilla de demostración conserva nombres ficticios, identificadores `DEMO-` y vínculos laborales simulados para probar el directorio y la trazabilidad. La identidad de la organización y algunas referencias institucionales públicas se usan como contexto. El esquema de personas carece de campos para teléfonos y correos personales. [Semilla](../database/seed.sql), [esquema](../database/schema.sql), [verificación de datos DEMO](despliegue.md).

Antes de incorporar datos reales, se debe definir la finalidad específica y la base que habilita el tratamiento, documentar el consentimiento cuando corresponda, limitar los campos y plazos de conservación, proteger el acceso y habilitar la atención de solicitudes de los titulares. También corresponde evaluar qué información puede compartirse con los proveedores de IA. [Ley N.º 29733](https://www.leyes.congreso.gob.pe/DetLeyNume_1p.aspx?xNorma=6&xNumero=29733&xTipoNorma=0), [reglamento vigente de protección de datos personales](https://www.gob.pe/institucion/anpd/normas-legales/6554453-n-016-2024-jus).

## C. Uso responsable de la IA

Gemini propone afirmaciones a partir de textos seleccionados. Copilot consulta el MCP de solo lectura y propone un plan. n8n usa IA para resumir vacíos ya calculados por el auditor. El código valida la estructura, la literalidad y las citas, asigna estados según la fuente y calcula la vigencia. La persona elige las fuentes y acepta el plan. Estas decisiones son coherentes con el propósito de promover un uso responsable y centrado en las personas de la Ley N.º 31814. [Publicación oficial de la Ley N.º 31814](https://busquedas.elperuano.pe/dispositivo/NL/2192926-1), [verificador](../app/services/VerificadorService.php), [MCP](../mcp/README.md), [flujo n8n](../n8n/README.md).

## D. Matriz de riesgos

| Riesgo | Probabilidad | Impacto | Control en PREVERIX |
|---|---|---|---|
| Una propuesta introduce información inventada | Media | Alto | El verificador exige cita literal, y el plan exige identificadores de afirmación existentes. [Verificador](../app/services/VerificadorService.php), [plan](../app/services/PlanValidator.php). |
| Se toma un dato histórico como vigente | Alta | Alto | El cálculo se ancla en la fecha de consulta y marca vigencia pendiente cuando falta la fecha del dato. [Vigencia](../app/services/VigenciaService.php). |
| Las instrucciones de una fuente influyen en el modelo | Media | Alto | El extractor marca fragmentos, contrasta su literalidad y descarta propuestas asociadas. El MCP solo consulta. [Verificación local](seguridad.md). |
| Hay mayor cobertura de cargos con presencia pública | Alta | Medio | El mapa muestra vacíos por familia y nivel, y el auditor asigna una tarea de verificación. [Auditor](../app/services/AuditorService.php). |
| Fallan el proveedor de IA, la red o la cuota | Media | Medio | Se aplica un presupuesto de llamadas, se muestran errores acotados y existe una opción de proveedor alternativo. [Presupuesto](../app/services/PresupuestoGemini.php), [cliente](../app/services/GeminiClient.php). |

## E. Límites conocidos

El alcance es un caso comercial y un conjunto acotado de fuentes. El mapa depende de la evidencia registrada y los vacíos indican qué falta verificar. El producto carece de funciones para contactar personas, tramitar solicitudes de cotización o garantizar ventas. La batería cubre cinco textos y un único modelo de extracción en esta ejecución. [Acta de aceptación](acta-aceptacion.md).
