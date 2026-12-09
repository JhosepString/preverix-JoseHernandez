# Bitácora del Día 5

## Dónde está cada regla

| Regla | Archivo | Función | Condición |
|---|---|---|---|
| `no_aplica` | `app/services/AuditorService.php` | `estado()` | La celda tiene `aplica = 0`. |
| `con_evidencia_cliente` | `app/services/AuditorService.php` | `estado()` | La celda aplicable tiene una afirmación confirmada por el cliente o corroborada de forma independiente y vigente. |
| `evidencia_parcial` | `app/services/AuditorService.php` | `estado()` | Tras las reglas anteriores, hay una afirmación de tercero o declarada por el profesional. |
| `solo_sugerida` | `app/services/AuditorService.php` | `estado()` | Tras las reglas anteriores, existe al menos una afirmación y todas son sugeridas o están pendientes o en conflicto. |
| `sin_evidencia` | `app/services/AuditorService.php` | `estado()` | Ninguna regla anterior asignó un estado. |
| Frase de cierre | `app/services/AuditorService.php` | `auditar()` | Cuando la lista de vacíos está vacía, devuelve «Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos.» |
| Motivo y tarea correctiva | `app/services/AuditorService.php` | `correccion()` | Los tres estados con vacío incluyen una acción de verificación y las consultas disponibles en español e inglés. |

El mapa abre P2 filtrado por familia y nivel. La integración con n8n usa `GET app/public/api/auditoria.php`. Las enmiendas E18 a E21 documentan estas decisiones y la simulación A2.

## Herramientas MCP

| Herramienta | Archivo y función | Datos de salida |
|---|---|---|
| Buscar cargos | `mcp/servidor.py`, `buscar_cargos()` | Cargos por familia, nivel y titularidad. |
| Ver afirmaciones | `mcp/servidor.py`, `ver_afirmaciones()` | Afirmaciones del cargo o persona con su código citable `AF-<id>`. |
| Ver vacíos | `mcp/servidor.py`, `ver_vacios()` | Resultado con las mismas reglas, tareas y cierre que `AuditorService::auditar()`. |
| Ver expediente | `mcp/servidor.py`, `ver_expediente()` | Ficha, acciones R01 con su estado y canales oficiales con citas disponibles. |

Las cuatro herramientas usan `_conectar()` con `preverix_mcp` y `SET SESSION TRANSACTION READ ONLY`.

## Dónde está cada regla de validación del plan R01

| Regla | Archivo | Función |
|---|---|---|
| JSON válido, objeto con las tres claves exactas y advertencia textual | `app/services/PlanValidator.php` | `validar()`, `clavesExactas()` |
| Lista de vacíos de tipo texto y lista de 5 a 8 pasos | `app/services/PlanValidator.php` | `validar()` |
| Ocho campos por paso, numeración consecutiva, texto de la acción, pertinencia y booleanos | `app/services/PlanValidator.php` | `validarPaso()` |
| Cargo por código o canal oficial por nombre, con comparación de canales insensible a mayúsculas y tildes | `app/services/PlanValidator.php` y `app/models/PlanModel.php` | `validarPaso()`, `cargo()`, `canal()` |
| Lista de citas no vacía y existencia de cada código de cargo o afirmación | `app/services/PlanValidator.php` y `app/models/PlanModel.php` | `validarCitas()`, `cargo()`, `afirmacion()` |
| Confianza igual al estado de evidencia de la primera afirmación AF citada | `app/services/PlanValidator.php` | `validarCitas()` |
| Evidencia sugerida o en conflicto exige un paso de verificación | `app/services/PlanValidator.php` | `validarPaso()` |
| Las citas que apuntan a registros o fuentes simulados exigen la marca de simulación | `app/services/PlanValidator.php` y `app/models/PlanModel.php` | `validarCitas()`, `afirmacion()` |
| Los seis hitos aparecen en las acciones, ignorando tildes y mayúsculas | `app/services/PlanValidator.php` | `validarHitos()` |
| Todos los errores detectados se devuelven juntos y el plan se rechaza si hay alguno | `app/services/PlanValidator.php` | `validar()` |
| Aceptación explícita con CSRF, propuesta de sesión y revalidación antes de guardar | `app/controllers/PlanController.php` | `mostrar()`, `aceptar()` |
