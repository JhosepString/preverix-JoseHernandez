# ADR-002 · Cómo se implementa el historial que no sobrescribe (INV-6)

- **Estado:** aceptado
- **Fecha:** 2026-12-05
- **Requisitos relacionados:** R-06 y el requisito de corrección de afirmaciones · **Invariante:** INV-6

## Contexto
En PREVERIX un dato cambia con el tiempo: un cargo cambia de título, una fuente nueva contradice a otra, el usuario corrige un valor mal extraído. El caso exige que una corrección no borre lo anterior (sección 2.4: «historial que no se sobrescribe») porque el expediente debe poder explicar qué se sabía, cuándo y por qué cambió. Además, la sección 2.6 distingue entre fecha del dato y fecha de consulta: una versión antigua puede seguir siendo útil como dato histórico.

## Decisión
Las afirmaciones se versionan **en la misma tabla, solo agregando filas**:
- `afirmacion` tiene los campos `version` (INT, empieza en 1), `es_historico` (BOOLEAN) y `reemplaza_a_id` (FK opcional a la misma tabla).
- Corregir una afirmación = **insertar** una fila nueva con `version = anterior + 1` y `reemplaza_a_id` apuntando a la anterior, y marcar la anterior con `es_historico = TRUE`, todo dentro de una transacción.
- Un trigger `BEFORE UPDATE` (`trg_afirmacion_no_sobrescribe`) en `afirmacion` rechaza (`SIGNAL SQLSTATE '45000'`) cualquier cambio en `sujeto_tipo`, `sujeto_id`, `atributo`, `valor`, `cita_textual` o `fuente_id`. Solo se pueden actualizar `es_historico`, `vigencia` y los campos de la validación del usuario (`estado_evidencia`, `fecha_validacion`, `validada_por`), que R-05.4 y R-14.3 necesitan para resolver conflictos y aprobar sugerencias. `vigencia` se admite porque es un valor derivado de las fechas de la fuente, no contenido de la afirmación, y R-06.7 exige recalcularla cuando cambia `fecha_dato` (enmienda E7, Día 3).
- Un trigger `BEFORE DELETE` (`trg_afirmacion_no_borra`) en `afirmacion` rechaza (`SIGNAL SQLSTATE '45000'`) cualquier `DELETE`: el historial no se borra, igual que no se sobrescribe (enmienda E9, Día 3).
- El directorio muestra solo filas con `es_historico = FALSE`; la pantalla de detalle muestra la cadena completa de versiones.

## Alternativas descartadas
| Alternativa | Por qué se descarta |
|---|---|
| `UPDATE` normal con una tabla de auditoría aparte (`afirmacion_log`) | Hay dos lugares con la verdad; si el registro falla, se pierde la versión anterior y se rompe INV-6. |
| Tabla espejo `afirmacion_historico` a la que se mueve la fila antigua | Obliga a duplicar el esquema y a unir dos tablas para ver la historia; las FK hacia la afirmación se rompen al moverla. |
| Columnas temporales del motor (*system-versioned tables*) | MySQL 8 no las soporta de forma nativa (sí MariaDB); el stack fijado es MySQL. |

## Consecuencias
- **Positivas:** la historia completa vive en una sola tabla; INV-6 lo garantiza la base de datos y no solo el código; el auditor puede contar versiones y detectar datos muy corregidos.
- **Negativas:** la tabla crece con cada corrección; todas las consultas del directorio deben filtrar `es_historico = FALSE` (se resuelve con una vista `v_afirmacion_vigente`); la corrección requiere transacción.
- **Elementos de design.md afectados:** tabla `afirmacion` (campos `version`, `es_historico`, `reemplaza_a_id`), triggers `trg_afirmacion_no_sobrescribe` y `trg_afirmacion_no_borra`, vista `v_afirmacion_vigente`, vista `afirmacion_detalle.php`.