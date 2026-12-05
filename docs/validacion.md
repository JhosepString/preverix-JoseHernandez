# Validación de la especificación · PREVERIX PMV

> Antes de publicar: cambia cada `⚠️ VERIFICAR` y cada `[COMPLETAR]` por el contenido real y borra esta nota. Todo elemento que cites tiene que existir con ese nombre exacto en `requirements.md` o `design.md`.

## A. Del D0 a la especificación
| Requisito del D0 (Día 1) | Resumen | Identificador en requirements.md |
|---|---|---|
| R01 · Regla 2.5 (no inventar) | Rechazar y registrar afirmación sin fuente | R-01 |
| R02 · Regla 2.5 (separar) | Cargo, persona y vínculo separados; título tal como en la fuente | R-02 |
| R03 · Regla 2.5 (parcial) | Presupuesto agotado → resultado parcial con causa | R-03 |
| R04 · Estado de evidencia | «Confirmado por el cliente» solo con fuente oficial | R-04 |
| R05 · Estado de evidencia | Valores contradictorios → «pendiente o en conflicto» | R-05 |
| R06 · Vigencia | Fecha del dato y de consulta separadas; cálculo de vigencia | R-06 |
| R07 · Regla de datos | Persona sin fuente oficial → id DEMO- obligatorio | R-07 |
| R08 · Libre | Exportar reporte R01 en PDF con acciones, evidencias y vacíos | R-08 |

Correcciones hechas al pasar del D0 a la especificación: [COMPLETAR, p. ej. «R06: se añadió el umbral de 24 meses que en el D0 estaba solo en la sección D»].

## B. Trazabilidad de invariantes
| Invariante | Requisito que lo cubre | Elemento de design.md que lo hace cumplir |
|---|---|---|
| INV-1 | R-01 | Tabla `afirmacion`, campo `fuente_id` NOT NULL + FK; tabla `registro_rechazo` ⚠️ VERIFICAR |
| INV-2 | R-02 | Tabla `cargo`: `titulo_original`, `idioma_titulo`, `titulo_traducido` ⚠️ VERIFICAR |
| INV-3 | R-02 ⚠️ VERIFICAR | Tablas `cargo`, `persona`, `vinculo`; `vinculo.cargo_id` NULL ⚠️ VERIFICAR |
| INV-4 | R-06 | Tabla `fuente`: `fecha_consulta` NOT NULL, `fecha_dato` NULL ⚠️ VERIFICAR |
| INV-5 | R-04, R-05 ⚠️ VERIFICAR | `afirmacion.estado_evidencia` ENUM(7), `afirmacion.vigencia` ENUM(3); pantalla Directorio con etiqueta «Sugerido» ⚠️ VERIFICAR |
| INV-6 | [R-NN de corrección] ⚠️ VERIFICAR | `afirmacion.version`, `es_historico`, `reemplaza_a_id`; trigger `trg_afirmacion_no_sobrescribe` ⚠️ VERIFICAR |
| INV-7 | [R-NN del extractor] ⚠️ VERIFICAR | Contrato del extractor (texto delimitado, regla en el prompt de sistema); campo `fuente.contiene_instrucciones` ⚠️ VERIFICAR |
| INV-8 | R-07 | Tabla `persona`: `codigo` con CHECK `LIKE 'DEMO-%'` si `es_simulada`; sin campos de correo ni teléfono ⚠️ VERIFICAR |

## C. Cinco correcciones a Kiro
> Una fila por corrección real. Copia lo que generó Kiro **antes** de corregirlo (guárdalo también en captura).

| # | Archivo y sección | Qué generó Kiro | Por qué era incorrecto o insuficiente para el caso | Cómo quedó |
|---|---|---|---|---|
| 1 | [COMPLETAR] | [COMPLETAR] | [COMPLETAR] | [COMPLETAR] |
| 2 | [COMPLETAR] | [COMPLETAR] | [COMPLETAR] | [COMPLETAR] |
| 3 | [COMPLETAR] | [COMPLETAR] | [COMPLETAR] | [COMPLETAR] |
| 4 | [COMPLETAR] | [COMPLETAR] | [COMPLETAR] | [COMPLETAR] |
| 5 | [COMPLETAR] | [COMPLETAR] | [COMPLETAR] | [COMPLETAR] |

## D. Registro de uso de IA
| Herramienta | Uso | Prompt literal |
|---|---|---|
| Kiro | Generación de requirements.md | [COMPLETAR: pega el prompt base tal como lo enviaste] |
| Kiro | Corrección de requirements.md | [COMPLETAR] |
| Kiro | Generación y corrección de design.md | [COMPLETAR] |
| Kiro | Generación de tasks.md | [COMPLETAR] |
| Claude (Anthropic) | Borrador de los cuatro archivos de steering, de los dos ADR, del README y de esta plantilla; revisados y ajustados por el equipo | «Bien, ahora genérame una guía para hacer esta guía y entregable del día dos, actúa como un experto en la materia y hagamos un proyecto bien hecho que nos haga merecedor de una nota aproximada de 20.» |
