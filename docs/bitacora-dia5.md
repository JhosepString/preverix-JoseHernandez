# Bitácora del Día 5

**Alumno:** Hernández Hernández José Antonio · **Repositorio:** <https://github.com/JhosepString/preverix-JoseHernandez>

## Entorno y ruta elegida

PREVERIX se ejecuta en Laragon, en lugar de XAMPP, con PHP 8.3, Apache en el puerto 81 y MySQL 8.4 en el puerto 3307.

Se eligió la **ruta B**, con Copilot en VS Code y el servidor MCP de solo lectura de PREVERIX, para reutilizar la conexión del Día 4. Copilot consulta la evidencia y propone el plan R01 en JSON. La persona pega el plan en la aplicación para validarlo y confirma su aceptación antes de que PHP guarde las acciones.

## Versiones del prompt del agente

| Versión | Archivo | Qué cambió respecto de la anterior |
|---|---|---|
| v1 | [`prompts/estratega_v1.md`](../prompts/estratega_v1.md) | Versión inicial redactada por el alumno: encabezado, cuatro herramientas, siete reglas y formato JSON del plan. |
| v2 | [`prompts/estratega_v2.md`](../prompts/estratega_v2.md) | Revisión pedida por el alumno a Claude (claude.ai, «Edita lo que tengas que editar»): (1) si preguntan por dónde empezar, la respuesta abre con el canal oficial y su AF (A3); (2) el plan va en un bloque `json` para copiarlo; (3) los hitos sin evidencia directa se plantean como verificación en lugar de no generar el plan. |
| v3 | [`prompts/estratega_v3.md`](../prompts/estratega_v3.md) | Tras el rechazo del primer plan por `PlanValidator` en A5: volver a llamar `ver_expediente` y `ver_vacios` antes de cada plan; `cargo_o_canal` copia el valor exacto del canal (no el título de una fuente); `simulado: true` si cualquier cita es simulada; `accion` de máximo 255 caracteres. `.github/copilot-instructions.md` apunta a la v3. |

## Dónde está cada regla del auditor

| Regla | Archivo | Función | Condición |
|---|---|---|---|
| Selección y conteo por celda | `app/services/AuditorService.php` | `auditar()` | Cuenta los cargos por familia y nivel y cada afirmación no histórica una vez por celda, aunque coincida por varias relaciones. |
| Marca de simulación | `app/services/AuditorService.php` | `auditar()` | Una celda se marca como simulada si algún cargo tiene un código que empieza con `DEMO-`. |
| `no_aplica` | `app/services/AuditorService.php` | `estado()` | La celda tiene `aplica = 0`. |
| `con_evidencia_cliente` | `app/services/AuditorService.php` | `estado()` | La celda aplicable tiene una afirmación confirmada por el cliente o corroborada de forma independiente y vigente. |
| `evidencia_parcial` | `app/services/AuditorService.php` | `estado()` | Tras las reglas anteriores, hay una afirmación de tercero o declarada por el profesional. |
| `solo_sugerida` | `app/services/AuditorService.php` | `estado()` | Tras las reglas anteriores, existe al menos una afirmación y todas son sugeridas o están pendientes o en conflicto. |
| `sin_evidencia` | `app/services/AuditorService.php` | `estado()` | Ninguna regla anterior asignó un estado. |
| Frase de cierre | `app/services/AuditorService.php` | `auditar()` | Cuando la lista de vacíos está vacía, devuelve «Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos.» |
| Motivo y tarea correctiva | `app/services/AuditorService.php` | `correccion()` | Los tres estados con vacío incluyen una acción de verificación y las consultas disponibles en español e inglés. |
| Lista y total de vacíos | `app/services/AuditorService.php` | `auditar()` | Incluye las celdas `sin_evidencia`, `solo_sugerida` y `evidencia_parcial`. |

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
| Hasta 255 caracteres para la acción y para las citas concatenadas | `app/services/PlanValidator.php` | `validarPaso()`, `validarCitas()` |
| Confianza igual al estado de evidencia de la primera afirmación AF citada | `app/services/PlanValidator.php` | `validarCitas()` |
| Evidencia sugerida o en conflicto exige un paso de verificación | `app/services/PlanValidator.php` | `validarPaso()` |
| Las citas que apuntan a registros o fuentes simulados exigen la marca de simulación | `app/services/PlanValidator.php` y `app/models/PlanModel.php` | `validarCitas()`, `afirmacion()` |
| Los seis hitos aparecen en las acciones, ignorando tildes y mayúsculas | `app/services/PlanValidator.php` | `validarHitos()` |
| Todos los errores detectados se devuelven juntos y el plan se rechaza si hay alguno | `app/services/PlanValidator.php` | `validar()` |
| Aceptación explícita con CSRF, propuesta de sesión y revalidación antes de guardar | `app/controllers/PlanController.php` | `mostrar()`, `aceptar()` |

## Enmiendas a design.md

| Enmienda | Qué cambió | Por qué | Dónde |
|---|---|---|---|
| E18 | Auditor determinista con cinco estados y tareas correctivas para los vacíos. | Aplicar las reglas del Documento 5 a las afirmaciones registradas. | `AuditorService.php` |
| E19 | Mapa familia × nivel con estados, conteos, etiqueta de simulación y enlaces a P2. | Revisar las nueve celdas y abrir su evidencia en el directorio filtrado. | `MapaController.php`, `app/views/mapa.php` |
| E20 | Endpoints bajo `app/public/api/` y auditoría de solo lectura en JSON. | El `.htaccess` de la raíz bloquea `app/api/`. | `app/public/api/auditoria.php` |
| E21 | Simulación A2 transaccional con cargos de prueba y fuente oficial simulada `DEMO-F-A`. | Verificar el cambio de estado y la frase de cierre cuando quedan cero vacíos. | `database/simulacion_a2.sql` |
| E22 | Importación de la propuesta de Copilot, validación en PHP y confirmación humana. | Validar las citas y el contrato de R01 antes de aceptar la propuesta. | `PlanValidator.php`, `PlanController.php` |
| E23 | Tabla `plan_r01` y columnas `confianza_evidencia`, `citas` y `plan_id` en `accion`. | Guardar el plan y las acciones pendientes en una transacción, conservando las citas. | `database/schema.sql`, `PlanModel.php` |
| E24 | Reporte R01 imprimible en A4 con ficha, mapa, vacíos, último plan y advertencia. | Exportar el reporte desde el navegador. | `ReporteController.php`, `app/views/reporte.php` |
| E25 | Tabla `informe_auditoria`, receptor POST autenticado y últimos cinco informes en el mapa. | Guardar el resumen de n8n y consultarlo en la aplicación. | `database/schema.sql`, `app/public/api/informe.php`, `app/views/mapa.php` |

Texto completo en [design.md, sección «Enmiendas»](../.kiro/specs/preverix-pmv/design.md#enmiendas).

## Decisiones de n8n

- El flujo se ejecuta manualmente en n8n 1.x local, iniciado con `npx "n8n@1" start` en la misma máquina que Laragon.
- **Auditoría** lee `GET app/public/api/auditoria.php`. **Guardar informe** y **Sin vacíos** escriben en `POST app/public/api/informe.php` y el mapa muestra el informe guardado.
- El guardado autentica la cabecera `X-Preverix-Token` con `N8N_TOKEN`. Las claves del lado del flujo se guardan en el almacén de credenciales de n8n.
- El JSON exportado conserva únicamente los nombres `Gemini` y `PREVERIX` como referencias de credenciales. Con vacíos, Gemini recibe la lista de vacíos. Con cero vacíos, se guarda directamente la frase de cierre.

## Prompts usados con el agente de código

El código del Día 5 se generó con Codex usando los prompts de la guía del Día 5.
