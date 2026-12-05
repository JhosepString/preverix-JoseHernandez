# ADR-001 · Dónde se hace cumplir INV-1 (una afirmación sin fuente no se guarda)

- **Estado:** aceptado
- **Fecha:** 2026-12-05
- **Requisitos relacionados:** R-01 · **Invariante:** INV-1

## Contexto
La regla 1 del caso («No inventar») es la base de PREVERIX: si una afirmación entra sin fuente, el directorio muestra como dato algo que nadie respalda y el agente estratega puede recomendar sobre esa base. Las afirmaciones pueden entrar por tres caminos: el formulario manual, el extractor con IA (Gemini devuelve JSON que el usuario aprueba) y, en días posteriores, scripts de carga de datos `DEMO-`. Cualquiera de los tres puede fallar: un formulario con un campo vacío, un JSON de Gemini sin `fuente_id` o un `INSERT` escrito a mano durante las pruebas.

## Decisión
INV-1 se hace cumplir **en las dos capas**:
1. **Base de datos (garantía final):** `afirmacion.fuente_id` es `INT NOT NULL` con `FOREIGN KEY` a `fuente(id)`. Ninguna fila puede existir sin fuente válida, venga de donde venga.
2. **Aplicación PHP (mensaje y registro):** antes del `INSERT`, `AfirmacionModel::guardar()` valida que la fuente exista. Si falta, no intenta guardar: devuelve un error comprensible al usuario y escribe una fila en `registro_rechazo` con el motivo `sin_fuente`, como exige el criterio de R-01.

## Alternativas descartadas
| Alternativa | Por qué se descarta |
|---|---|
| Solo en la aplicación | Un `INSERT` directo (script de prueba, consola de phpMyAdmin, error de programación) saltaría la validación y rompería INV-1 sin que nadie lo note. |
| Solo en la base de datos | La restricción bloquea, pero MySQL devuelve un error técnico (`1048 Column cannot be null`) que el usuario no entiende y no deja el registro del motivo que pide R-01. |
| Trigger `BEFORE INSERT` en lugar de `NOT NULL` + FK | Hace lo mismo con más código y es más difícil de probar; la restricción declarativa es suficiente. |

## Consecuencias
- **Positivas:** INV-1 no depende de que todo el código sea correcto; los rechazos quedan auditables; las pruebas del Día 6 pueden intentar un `INSERT` sin fuente y comprobar que falla.
- **Negativas:** la regla está en dos sitios y hay que mantenerlos alineados; para registrar un dato primero hay que crear la fuente (un paso más para el usuario, que la pantalla de extractor resuelve pidiendo la fuente antes de pegar el texto).
- **Elementos de design.md afectados:** tabla `afirmacion` (campo `fuente_id`), tabla `registro_rechazo`, componente `AfirmacionModel`.
