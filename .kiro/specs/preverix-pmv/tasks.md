# Implementation Plan: PREVERIX PMV

## Overview

Implementación de la especificación `preverix-pmv` (requisitos R-01 a R-22, diseño validado) repartida en los seis días del reto: Día 3 (base de datos y aplicación núcleo), Día 4 (extractor con Gemini y servidor MCP), Día 5 (auditor, agente estratega y n8n), Día 6 (pruebas, seguridad y despliegue). Stack cerrado de `tech.md`: PHP 8.3 MVC simple con PDO, MySQL 8.4 (utf8mb4_unicode_ci), HTML/CSS/JS sin frameworks, Gemini con `responseMimeType: application/json` + `responseSchema`, servidor MCP en Python de solo lectura (puerto 3307, usuario SELECT), n8n, dompdf y PHPUnit (solo desarrollo, ejecución única con `vendor/bin/phpunit`, sin watch).

Cada tarea cita los requisitos R-NN que implementa. Las tareas de prueba citan además la propiedad (Property 1–15) o el invariante (INV-1 a INV-8) que validan. Toda la lógica de escritura vive en la aplicación PHP; el MCP y n8n solo leen (R-22). El diseño (`design.md`) es la fuente de detalle; estas tareas no lo repiten.

## Tasks

### Día 3 · Base de datos y aplicación núcleo

- [ ] 1. Esquema MySQL completo (CHECK, FK, ENUM, triggers, vista)
  - [ ] 1.1 Crear `database/schema.sql` con las 17 tablas del diseño (`organizacion`, `sede`, `cargo`, `persona`, `vinculo`, `fuente`, `afirmacion`, `expediente`, `historial_expediente`, `matriz_investigacion`, `celda_matriz`, `accion`, `canal`, `rfq`, `registro_rechazo`, `sesion_gemini`, `fuente_celda`) con todas las restricciones: `afirmacion.fuente_id` NOT NULL + FK (INV-1), CHECK `version >= 1` y `reemplaza_a_id` no nulo si `version > 1` (INV-6), ENUM de 7 estados de evidencia y 3 de vigencia (INV-5), CHECK `^DEMO-[0-9]{3,}$` en persona simulada y cero columnas correo/teléfono (INV-8), CHECK de fechas `fecha_dato <= fecha_consulta` (INV-4), `expediente.es_unico` UNIQUE (R-09.4)
    - Juego de caracteres `utf8mb4`, cotejamiento `utf8mb4_unicode_ci`, fechas ISO 8601
    - _Requirements: R-01.4, R-02, R-06.8, R-07.4, R-09.4, R-11.3_
  - [ ] 1.2 Crear los triggers `trg_afirmacion_no_sobrescribe` (SIGNAL en UPDATE de `sujeto_tipo`, `sujeto_id`, `atributo`, `valor`, `cita_textual` o `fuente_id`; solo admite cambios en `es_historico`, `vigencia`, `estado_evidencia`, `fecha_validacion` y `validada_por`, según ADR-002), `trg_afirmacion_no_borra` (rechaza todo DELETE, E9) y `trg_fuente_celda_max3` (rechaza la 4.ª fuente por celda), y la vista `v_afirmacion_vigente` (`es_historico = FALSE`)
    - _Requirements: R-03.3, R-11.4_
  - [ ] 1.3 Crear `database/seed.sql` con datos semilla (organización cliente, 9 celdas de la matriz con identificador `familia · nivel`, cargos/personas simulados, fuentes oficiales y simuladas)
    - La organización y sus 3 fuentes oficiales son reales, con enlace y fecha de consulta; todo lo demás es simulado con DEMO- (Documento 3, sección 3.2)
    - _Requirements: R-10.3, R-10.4_
  - [ ] 1.4 Prueba de integración de BD: INSERT de afirmación con fuente inexistente falla por FK; UPDATE destructivo rebota en el trigger; `information_schema` devuelve cero columnas correo/email/telefono en persona _(opcional)_
    - Prueba de integración sobre el esquema ejecutado en MySQL 8.4 (puerto 3307)
    - **Valida INV-1, INV-8 (R-01.4, R-07.4)** y el trigger de **INV-6 (R-11.4)**
    - _Requirements: R-01.4, R-07.4, R-11.4_

- [ ] 2. Esqueleto de la aplicación PHP MVC
  - [ ] 2.1 Crear la estructura `app/public`, `app/controllers`, `app/models`, `app/services`, `app/views`, el `index.php` como punto de entrada, el enrutador simple, `Database.php` (PDO, consultas preparadas, credenciales desde `app/config.php`, `SET SESSION sql_mode` con `STRICT_ALL_TABLES` al conectar) y `app/config.example.php` sin valores reales con las 9 variables (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_USER_LECTURA`, `DB_PASS_LECTURA`, `GEMINI_API_KEY`, `BASE_URL`)
    - Constante `BASE_URL` (definida en `app/config.php`) para armar toda URL interna (puerto 81)
    - _Requirements: R-09, R-12 (infraestructura transversal)_
  - [ ] 2.2 Crear el layout HTML/CSS base sin frameworks, con las clases de estilo diferenciadas por estado de evidencia: la etiqueta «Sugerido por PREVERIX» y su estilo propio (borde/fondo/icono) nunca compartidos con `confirmado_cliente`, `validado_usuario` ni `corroborado_independiente`
    - _Requirements: R-14.1, R-14.2_

- [ ] 3. Ficha de expediente (Componente 1)
  - [ ] 3.1 Implementar `ExpedienteModel` + `ExpedienteController` + vistas `expediente_form.php` / `expediente_detalle.php`: creación, edición, validación de servidor de todos los campos obligatorios (1–500 caracteres para objetivo e hito, rechazo completo sin datos parciales), tres decisiones con valores cerrados y transición R00 → R01 registrada en `historial_expediente`; al crear, genera la matriz 3 × 3 con las familias y niveles exactos y las 9 celdas `familia · nivel`; expediente único (`es_unico`)
    - _Requirements: R-09.1–R-09.6, R-10.1–R-10.4_
  - [ ] 3.2 Pruebas de ejemplo: segunda creación de expediente rechazada con la primera intacta; matriz con 9 celdas exactas; historial registra campo/valores/fecha y la transición R00→R01 _(opcional)_
    - _Requirements: R-09.2, R-09.3, R-09.4, R-10.3_

- [ ] 4. Base de evidencias (Componente 2): modelos y validadores
  - [ ] 4.1 Implementar `Validadores.php`: fechas ISO 8601 reales (rechazo de `fecha_dato > fecha_consulta`), URL válida ≤ 500 caracteres, longitud de texto 1–100.000, ENUMs exactos (7 evidencia, 3 vigencia, 5 acción) con mensajes que citan el campo inválido
    - _Requirements: R-04.3, R-04.4, R-06.4, R-06.6, R-12.1, R-12.2_
  - [ ] 4.2 Implementar `VigenciaService::calcular(fecha_dato, fecha_consulta)` como función pura: vacía → `vigencia_pendiente`; `>= fecha_consulta − 24 meses` (inclusivo) → `vigente`; anterior → `historico`; nunca consulta la fecha del día
    - _Requirements: R-06.1–R-06.3, R-12.5_
  - [ ] 4.3 Implementar `CargoModel`, `PersonaModel`, `VinculoModel` con las reglas de separación: cargo sin titular, persona sin vínculo, `vinculo` rechazado si persona o cargo no existen, cierre de vínculo conserva cargo y persona, `titulo_original` idéntico carácter por carácter y `titulo_traducido` añadido después sin tocar original ni `idioma_titulo`
    - _Requirements: R-02.1–R-02.7_
  - [ ] 4.4 Implementar `PersonaModel` con reglas DEMO-: identificador `^DEMO-[0-9]{3,}$` obligatorio si no hay fuente oficial, `es_simulada` verdadero, rechazo de correo/teléfono personal, rechazo de asociación DEMO- a fuente oficial, persona real solo con enlace y fecha de consulta
    - _Requirements: R-07.1–R-07.6_
  - [ ] 4.5 Implementar `FuenteModel` (tipo `oficial_cliente`/`profesional`/`tercero`/`sin_clasificar`, enlace, fechas, `contiene_instrucciones`) y `AfirmacionModel` con validación previa de `fuente_id` y escritura de `registro_rechazo` (motivo `sin_fuente`); estado `confirmado_cliente` solo con fuente oficial clasificada
    - _Requirements: R-01.1, R-01.2, R-01.5, R-04.1, R-04.2, R-04.5, R-06.5_
  - [ ] 4.6 Implementar `VersionService::corregir` (nueva fila version = vigente + 1, `reemplaza_a_id` a la vigente, anterior a `es_historico` verdadero, valor/fuente/fechas intactos; rechazo si no apunta a la vigente o version no exacta) y `ConflictoService` (comparación exacta: valores distintos de dos fuentes → `pendiente_conflicto` en ambas; idénticos → concordantes; validación del usuario → elegida `validado_usuario` con fecha y usuario, no elegidas a histórico consultable; fallo sin cambios)
    - _Requirements: R-05.1–R-05.7, R-11.1, R-11.2, R-11.5, R-11.6, R-11.7_
  - [ ] 4.7 Pruebas PBT de las propiedades de la base de evidencias (PHPUnit, ≥ 100 iteraciones, generadores propios en `tests/Generadores/`) _(opcional)_
    - [ ] 4.7.1 **Property 1: Rechazo universal de afirmación sin fuente** — conteo de `afirmacion` idéntico tras el intento, ninguna fila derivada; la candidata con fuente existente se guarda. **Validates: R-01.1, R-01.3, R-17.6 · INV-1** _(opcional)_
    - [ ] 4.7.2 **Property 2: Preservación exacta del título original** — ida y vuelta carácter por carácter; la traducción no altera original ni idioma. **Validates: R-02.1, R-02.3, R-02.4 · INV-2** _(opcional)_
    - [ ] 4.7.3 **Property 3: Vigencia por la regla de 24 meses** — anclaje exclusivo en `fecha_consulta`, día exacto del límite inclusivo. **Validates: R-06.1, R-06.2, R-06.3, R-12.5** _(opcional)_
    - [ ] 4.7.4 **Property 4: Rechazo de fechas inválidas** — ISO 8601 real o rechazo completo, sin parciales. **Validates: R-06.4, R-06.5, R-06.6 · INV-4** _(opcional)_
    - [ ] 4.7.5 **Property 5: Versionado como cadena inmutable** — N correcciones → N+1 versiones, exactamente una vigente, históricas intactas. **Validates: R-11.1, R-11.2, R-11.3, R-11.7 · INV-6** _(opcional)_
    - [ ] 4.7.6 **Property 6: Conflicto por diferencia exacta** — marca `pendiente_conflicto` si y solo si valores difieren. **Validates: R-05.1, R-05.2** _(opcional)_
    - [ ] 4.7.7 **Property 7: Identificador DEMO- para personas simuladas** — aceptación iff `^DEMO-[0-9]{3,}$`; DEMO- nunca asociada a fuente oficial. **Validates: R-07.1, R-07.2, R-07.3 · INV-8** _(opcional)_
    - [ ] 4.7.8 **Property 8: Estados ENUM exactos** — fuera de ENUM → rechazo completo. **Validates: R-12.1, R-12.2, R-21.5, R-21.6, R-06.8 · INV-5** _(opcional)_
    - [ ] 4.7.9 **Property 15: Aprobación de conflicto resuelve y preserva** — elegida `validado_usuario`, no elegidas históricas consultables. **Validates: R-05.4, R-05.5, R-05.6** _(opcional)_
    - [ ] 4.7.10 Prueba de ejemplo R-04: con fuente `tercero`, `profesional` o `sin_clasificar`, elegir `confirmado_cliente` devuelve error y el estado anterior se conserva; con fuente `oficial_cliente` se acepta. **Validates: R-04.1, R-04.2, R-04.5** _(opcional)_
    - [ ] 4.7.11 Prueba de ejemplo INV-3: un cargo se guarda sin titular, una persona se guarda sin vínculo, un vínculo con `cargo_id` NULL se acepta, un vínculo con persona inexistente se rechaza sin crear filas y `persona` no tiene columna «cargo». **Validates: R-02.2, R-02.5, R-02.6, R-02.7 · INV-3** _(opcional)_
  - [ ] 4.9 Implementar `EvidenciaController` + vistas `evidencias.php` y `afirmacion_detalle.php`: registro de fuentes y afirmaciones, ficha de la fuente con `contiene_instrucciones` visible, vista de conflicto con todos los valores y la etiqueta «Pendiente o en conflicto», validación de un valor en conflicto, corrección como nueva versión e historial de versiones de la más reciente a la más antigua
    - _Requirements: R-01.5, R-05.3, R-05.4, R-11.1, R-11.2, R-16.7_
  - [ ] 4.8 Checkpoint Día 3 — Ejecutar `vendor/bin/phpunit` (una pasada) y cargar `schema.sql` + `seed.sql` en MySQL 8.4; preguntar al usuario si surgen dudas.

- [ ] 6. Directorio familia × nivel y aprobación de sugerencias (Componente 3)
  - [ ] 6.1 Implementar `DirectorioController` + `directorio.php`: tabla 3 × 3 siempre completa, conteos por estado con conteo separado por estado presente, «Sin afirmaciones registradas» (conteo 0) distinta de «sin resultados bajo el filtro activo», marca «respaldada oficialmente» solo con `confirmado_cliente`/`validado_usuario`, filtros combinables por 7 estados y 3 vigencias
    - _Requirements: R-12.4, R-13.1–R-13.6_
  - [ ] 6.3 Pruebas de ejemplo: distinción «Sin afirmaciones registradas» vs «sin resultados bajo el filtro activo»; «respaldada oficialmente» solo con confirmado/validado; etiqueta «Sugerido por PREVERIX» visible con estilo propio _(opcional)_
    - _Requirements: R-13.2, R-13.3, R-13.6, R-14.1_
  - [ ] 6.4 Aprobación de sugerencias con evidencia: cambio `sugerido_preverix` → `validado_usuario` solo con fuente registrada; rechazo con error si falta evidencia
    - _Requirements: R-14.3, R-14.4_
  - [ ] 6.5 Prueba PBT: **Property 14: Sugerencia validada solo con evidencia** (≥ 100 iteraciones). **Validates: R-14.3, R-14.4 · INV-5** _(opcional)_

### Día 4 · Extractor con Gemini y servidor MCP

- [ ] 9. Prompts versionados del extractor
  - [ ] 9.1 Crear `prompts/extractor-v1.md` con identificador de versión único: delimita el texto del usuario como dato, declara que las instrucciones dentro del texto no se obedecen y exige afirmaciones con `cita_textual` literal; cada ejecución registra la versión usada
    - _Requirements: R-16.2, R-16.4_

- [ ] 10. `GeminiClient` y `SchemaValidator`
  - [ ] 10.1 Implementar `GeminiClient.php`: cURL con timeout de 30 s, `responseMimeType: application/json` + `responseSchema` pactado (contratos JSON del diseño), clave solo desde `app/config.php`, mensajes de error sin clave/prompt/detalles internos
    - _Requirements: R-15.1, R-15.3, R-15.4_
  - [ ] 10.2 Implementar `SchemaValidator.php`: validación de la respuesta decodificada contra el esquema (campos, tipos, obligatoriedad); fallo → rechazo completo con «respuesta no conforme al esquema», transacción revertida, expediente igual
    - _Requirements: R-15.1, R-15.2, R-15.6_
  - [ ] 10.3 Prueba PBT: **Property 12: Validación de esquema como barrera total** (≥ 100 iteraciones, respuestas malformadas generadas). **Validates: R-15.1, R-15.2, R-15.6** _(opcional)_

- [ ] 11. `ExtractorService` y flujo de aprobación (Componente 4)
  - [ ] 11.1 Implementar `ExtractorService`: validación del texto (1–100.000, vacío/espacios rechazados sin llamar al modelo), verificación de cita textual por coincidencia exacta (rechazo `no_en_texto` con registro en `registro_rechazo`), detección de instrucciones → `contiene_instrucciones` visible en la ficha de la fuente, presupuesto (ver 12)
    - _Requirements: R-16.1, R-16.3, R-16.5, R-16.6, R-16.7_
  - [ ] 11.2 Implementar el flujo de aprobación en `extractor.php`: candidatas una a una, exactamente dos acciones (aprobar/rechazar), decisión individual, abandono persiste solo las aprobadas, cero aprobadas → cero filas nuevas, aprobada → guardado con fuente, estado, vigencia y versión 1
    - _Requirements: R-17.1–R-17.6_
  - [ ] 11.3 Prueba PBT: **Property 11: Cita textual como condición de pertenencia** (≥ 100 iteraciones). **Validates: R-16.1, R-16.3 · INV-7** _(opcional)_
  - [ ] 11.4 Prueba PBT: **Property 13: El flujo de aprobación guarda solo lo aprobado** (≥ 100 iteraciones, secuencias con abandono). **Validates: R-17.1–R-17.6** _(opcional)_

- [ ] 12. Presupuesto determinista
  - [ ] 12.1 Implementar `sesion_gemini` + contador: incremento antes de enviar (todo intento iniciado consume, incluidos fallidos y timeouts), rechazo de la llamada 21 antes de ejecutarse sin consumo nuevo, límite de 3 fuentes por celda verificado en PHP antes de insertar, resultado parcial «Parcial: presupuesto agotado» con causa y celdas pendientes `familia · nivel`, hasta 2 reintentos en timeout, evidencia previa intacta, contador consultable
    - _Requirements: R-03.1–R-03.7, R-15.5_
  - [ ] 12.2 Prueba PBT: **Property 10: Presupuesto determinista** (≥ 100 iteraciones, secuencias de éxitos/rechazos/timeout). **Validates: R-03.2, R-03.5, R-03.7, R-15.4, R-15.5** _(opcional)_
  - [ ] 12.3 Checkpoint Día 4 — Ejecutar PHPUnit y una extracción manual end-to-end con texto DEMO- (sin tocar la API con datos reales); preguntar al usuario si surgen dudas.

- [ ] 14. Servidor MCP en Python, solo lectura (R-22)
  - [ ] 14.1 Implementar `mcp/` con el servidor MCP: conexión a MySQL por el puerto 3307 exclusivamente con el usuario de solo lectura (`DB_USER_LECTURA` con permiso SELECT únicamente), herramientas de lectura sobre evidencias, cargos, vínculos, canales, matriz, expediente y directorio, máximo 10 s por consulta, error de indisponibilidad sin credenciales ni detalles internos, rechazo de toda operación de escritura con «solo se permiten lecturas»
    - _Requirements: R-22.1–R-22.4_
  - [ ] 14.2 Crear el usuario MySQL de solo lectura (GRANT SELECT únicamente) y verificar que las credenciales de escritura no están disponibles para el MCP ni para n8n
    - _Requirements: R-22.1, R-22.5_
  - [ ] 14.3 Prueba de integración: petición de escritura al MCP rechazada y base sin cambios; conexión caída devuelve error de indisponibilidad _(opcional)_
    - _Requirements: R-22.3, R-22.4_

### Día 5 · Auditor, agente estratega y n8n

- [ ] 15. Auditor (Componente 5): clasificador, flujo n8n e informe
  - [ ] 15.1 Implementar el clasificador de celdas en PHP (reutilizado por n8n): `vacia` (sin cargo), `sin_fuente` (cargo sin afirmación con fuente), `vigencia_pendiente` (ninguna vigente), `completa` (al menos una con fuente y vigente); celdas críticas (compras de bienes · profesional; materiales y almacenes · jefatura; usuario técnico · jefatura) en sección separada; identificador `familia · nivel` idéntico a la matriz
    - _Requirements: R-18.1–R-18.4_
  - [ ] 15.2 Flujo n8n del auditor: lee celdas y afirmaciones solo por el MCP (timeout 30 s → error sin informe y sin escrituras), genera el informe con las 9 celdas, la advertencia de cobertura parcial obligatoria, distinción «celda con datos» vs «celda verificada con fuente oficial» (solo `confirmado_cliente` con enlace y fecha), sin expresiones de exhaustividad, y lo publica en la app vía `AuditorController::publicar` (solo lectura end-to-end, ejecución ≤ 5 minutos)
    - _Requirements: R-18.1–R-18.6, R-19.1–R-19.5_
  - [ ] 15.3 Vista `informe_auditor.php` con las 9 celdas, sección de celdas críticas incompletas y advertencia de cobertura visible
    - _Requirements: R-18.3, R-18.4, R-19.2_
  - [ ] 15.4 Pruebas de ejemplo e integración: informe con 9 celdas completas sin «cobertura total»/«exhaustivo»/«completamente cubierto»/«100 % cubierto»; auditor con MCP caído o timeout → error, sin informe, sin escrituras; Property 9 cubre la clasificación (tarea 15.5) _(opcional)_
    - _Requirements: R-18.5, R-18.6, R-19.1, R-19.2, R-19.5_
  - [ ] 15.5 Prueba PBT: **Property 9: Clasificación determinista de celdas** (≥ 100 iteraciones), después de implementar el clasificador (15.1). **Validates: R-18.1, R-18.2, R-13.1, R-13.2** _(opcional)_

- [ ] 19. Agente estratega (Componente 6)
  - [ ] 19.1 Implementar `PlanController` + `plan_r01.php`: plan R01 con máximo 10 pasos, cada paso con paso, cargo, canal, pertinencia comercial (Alta/Media/Baja) y confianza en la evidencia (Alta/Media/Baja) separadas e independientes, evidencia citada (enlace + fecha AAAA-MM-DD no posterior a hoy), paso sin fuente válida marcado «Sugerido por PREVERIX»; si el MCP o MySQL :3307 no responden, abstenerse del plan con error de indisponibilidad
    - _Requirements: R-20.1–R-20.5_
  - [ ] 19.2 Implementar el registro de acciones (5 estados de acción exactos, fecha obligatoria, rechazo de estado fuera de ENUM o sin fecha) y el hito RFQ: pendiente mientras no exista RFQ real, sin contar en logros; RFQ de prueba solo con identificador `DEMO-`, etiqueta «Prueba DEMO», separada de hitos reales y fuera del reporte R01; rechazo de RFQ por vía no oficial; cero pantallas/endpoints/funciones de envío de correos o mensajes
    - _Requirements: R-21.1–R-21.6_
  - [ ] 19.3 Flujo n8n del agente estratega: lee expediente, directorio, canales y vacíos del auditor solo por el MCP (usuario SELECT, puerto 3307), llama a Gemini con salida JSON, publica el plan en la app
    - _Requirements: R-20.1, R-20.4, R-22.2_
  - [ ] 19.4 Prueba de integración: agente con MySQL :3307 caído → se abstiene, error de indisponibilidad, sin pasos/cargos/fuentes inventados; pertinencia y confianza con valores independientes en cada paso; una RFQ sin prefijo `DEMO-` marcada como prueba se rechaza y una RFQ `DEMO-` no cuenta como hito real ni aparece en el PDF _(opcional)_
    - _Requirements: R-20.2, R-20.5, R-21.1, R-21.3_

- [ ] 22. Reporte R01 en PDF
  - [ ] 22.1 Instalar dompdf con Composer y implementar la exportación en `PlanController`: tres secciones exactas en orden («Acciones», «Evidencias», «Vacíos»), etiqueta «Sugerido por PREVERIX» en pasos no confirmados, evidencias con enlace, fecha de consulta y vigencia, utf8mb4 legible, formato PDF según la decisión del expediente, sin archivo parcial ni descarga vacía en fallo (R-08.5), RFQ DEMO excluida
    - _Requirements: R-08.1–R-08.6, R-10.5, R-21.1_
  - [ ] 22.2 Checkpoint Día 5 — Ejecutar auditor y agente contra el seed DEMO- y exportar un PDF de verificación; preguntar al usuario si surgen dudas.

### Día 6 · Pruebas, seguridad y despliegue

- [ ] 24. Pruebas PBT restantes y suite completa
  - [ ] 24.1 Ejecutar la suite completa `vendor/bin/phpunit` (una pasada, sin watch) con las 15 propiedades a ≥ 100 iteraciones cada una, etiquetadas `**Feature: preverix-pmv, Property {n}: {texto}**`; corregir fallos hasta verde
    - Properties 1–15 (tareas 4.7.x, 6.5, 10.3, 11.3, 11.4, 12.2, 15.5)
    - _Requirements: R-01–R-22 (cobertura transversal)_
  - [ ] 24.2 Prueba PBT de sintetización de invariantes: suite `tests/Invariantes/` que agrupa, para cada INV-1 a INV-8, al menos una propiedad ya implementada y verifica su postcondición central (INV-1 → Property 1; INV-2 → Property 2; INV-4 → Property 4; INV-5 → Property 8; INV-6 → Property 5; INV-7 → Property 11; INV-8 → Property 7; INV-3 → prueba de ejemplo 4.7.11) _(opcional)_
    - **Cada invariante con al menos una prueba dedicada.**
    - _Requirements: R-01, R-02, R-05, R-06, R-07, R-11, R-12, R-16_

- [ ] 25. Seguridad
  - [ ] 25.1 Revisión estática de seguridad: cero endpoints de envío de correos o mensajes (R-21.4); credenciales de escritura ausentes del MCP y de los flujos n8n (R-22.1, R-22.5); `app/config.php` en `.gitignore` y solo `app/config.example.php` versionado; toda validación repetida en PHP y MySQL (ENUM/CHECK/FK); consultas preparadas en todos los modelos
    - _Requirements: R-15.3, R-21.4, R-22.1, R-22.5_
  - [ ] 25.2 Verificar que los mensajes de error de Gemini/extractor no exponen clave, prompt ni detalles internos, y que el texto de las fuentes se trata como dato en todas las vistas (echo escapado)
    - _Requirements: R-15.3, R-16.2_

- [ ] 26. Despliegue y puesta en marcha en Laragon
  - [ ] 26.1 Guía de puesta en marcha (`README.md`): clonar en `C:\laragon\www\preverix-JoseHernandez`, copiar `app/config.example.php` → `app/config.php`, crear la BD y usuarios (escritura + SELECT), cargar `schema.sql` y `seed.sql`, Composer install, arrancar el MCP (puerto 3307) y n8n, URL `http://localhost:81/preverix-JoseHernandez/app/public/`
    - Verificación final de puertos 81/3307 y de `BASE_URL`
    - _Requirements: R-09, R-22 (despliegue de todos los componentes)_
  - [ ] 26.2 Checkpoint final — Suite PHPUnit en verde, auditor y agente ejecutados end-to-end con datos DEMO-, PDF generado, revisión de seguridad sin hallazgos; preguntar al usuario si surgen dudas.

- [ ] 28. Documentación y Git
  - [ ] 28.1 Actualizar `docs/validacion.md` con la matriz requisito → tarea → prueba (los 22 requisitos y los 8 invariantes verificados), y los ADR necesarios para decisiones del día (siguiendo ADR-001/ADR-002)
    - _Requirements: R-01–R-22 (trazabilidad)_
  - [ ] 28.2 Commits pequeños con mensaje en español a lo largo de todos los días (rama `dia-N-descripcion`), push al repositorio GitHub público, `app/config.php` jamás versionado
    - Convención de ramas de `structure.md`
    - _Requirements: transversal (tech.md, structure.md)_

## Notes

- Las tareas con «_(opcional)_» son opcionales para un MVP más rápido, pero las de Property/PBT son la evidencia de los invariantes: se recomienda no saltarlas.
- Cada tarea cita los requisitos R-NN (y la Property o INV cuando aplica); el detalle de diseño está en `design.md` y no se repite aquí.
- PHPUnit se instala como dependencia de desarrollo de Composer y se ejecuta en una pasada (`vendor/bin/phpunit`), nunca en watch.
- Ninguna tarea incluye contacto con la empresa, generación de mensajes o datos reales de personas: todo dato de prueba es `DEMO-`.
- Este documento es el plan; **no se ejecuta ninguna tarea aquí**. Comienza abriendo `tasks.md` y pulsando «Start task» junto a cada ítem.

## Task Dependency Graph

```json
{
  "waves": [
    { "id": 0, "tasks": ["1.1", "1.2", "1.3", "2.1", "2.2", "9.1"] },
    { "id": 1, "tasks": ["1.4", "3.1", "4.1", "4.2", "10.1"] },
    { "id": 2, "tasks": ["3.2", "4.3", "4.4", "4.5", "10.2"] },
    { "id": 3, "tasks": ["4.6", "6.1", "10.3", "11.1", "14.1"] },
    { "id": 4, "tasks": ["4.7.1", "4.7.2", "4.7.3", "4.7.4", "4.7.5", "4.7.6", "4.7.7", "4.7.8", "4.7.9", "4.7.10", "4.7.11", "4.9", "11.2", "12.1", "14.2"] },
    { "id": 5, "tasks": ["6.3", "6.4", "6.5", "11.3", "11.4", "12.2", "14.3", "15.1"] },
    { "id": 6, "tasks": ["15.2", "15.3", "19.1"] },
    { "id": 7, "tasks": ["15.4", "15.5", "19.2", "19.3"] },
    { "id": 8, "tasks": ["19.4", "22.1"] },
    { "id": 9, "tasks": ["24.1", "25.1", "25.2"] },
    { "id": 10, "tasks": ["24.2", "26.1", "28.1"] },
    { "id": 11, "tasks": ["28.2"] }
  ]
}
```

(Los checkpoints 4.8, 12.3, 22.2 y 26.2 y los padres sin notación decimal no forman parte del grafo; se ejecutan al cerrar su día.)

## Tabla de trazabilidad · tarea → requisitos → invariante

| Requisito | Tareas que lo implementan | Invariante cubierto | Prueba dedicada |
|---|---|---|---|
| R-01 | 4.5, 1.1, 1.4 | INV-1 | 4.7.1 (Property 1), 1.4 |
| R-02 | 4.3, 1.1 | INV-2, INV-3 | 4.7.2 (Property 2), 4.7.11, 24.2 |
| R-03 | 12.1, 12.2, 1.2 | — | 12.2 (Property 10) |
| R-04 | 4.5, 4.1 | — | 4.7.10 |
| R-05 | 4.6, 4.9 | — | 4.7.6 (Property 6), 4.7.9 (Property 15) |
| R-06 | 4.2, 4.1, 1.1 | INV-4 | 4.7.3 (Property 3), 4.7.4 (Property 4) |
| R-07 | 4.4, 1.1 | INV-8 | 4.7.7 (Property 7), 1.4, 24.2 |
| R-08 | 22.1 | — | Pruebas de ejemplo PDF (Día 6) |
| R-09 | 3.1, 3.2, 1.1 | — | 3.2 |
| R-10 | 3.1, 1.3, 22.1 | — | 3.2 |
| R-11 | 4.6, 4.9, 1.1, 1.2 | INV-6 | 4.7.5 (Property 5), 1.4 |
| R-12 | 4.1, 6.1, 1.1 | INV-5 | 4.7.8 (Property 8) |
| R-13 | 6.1, 6.3 | — | 15.5 (Property 9), 6.3 |
| R-14 | 2.2, 6.1, 6.3, 6.4 | INV-5 | 6.5 (Property 14) |
| R-15 | 10.1, 10.2, 10.3, 12.1 | — | 10.3 (Property 12) |
| R-16 | 9.1, 11.1, 4.9 | INV-7 | 11.3 (Property 11) |
| R-17 | 11.2 | — | 11.4 (Property 13) |
| R-18 | 15.1, 15.2, 15.3, 15.4 | — | 15.5 (Property 9), 15.4 |
| R-19 | 15.2, 15.3, 15.4 | — | 15.4 |
| R-20 | 19.1, 19.3, 19.4 | — | 19.4 |
| R-21 | 19.2, 22.1, 25.1 | — | 19.4, 25.1 (revisión estática) |
| R-22 | 14.1, 14.2, 14.3, 19.3, 25.1 | — | 14.3, 25.1 |

Los 22 requisitos (R-01 a R-22) y los 8 invariantes (INV-1 a INV-8) quedan cubiertos por al menos una tarea de implementación y una de prueba.
