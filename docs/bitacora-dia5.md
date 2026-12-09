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
