# Bitácora Día 3 · PREVERIX

**Alumno:** Hernández Hernández José Antonio · **Fecha:** 2026-12-06 · **Repositorio:** <https://github.com/JhosepString/preverix-JoseHernandez>

## A. Prompts

**Herramienta:** agente de código Claude Code en Visual Studio Code. El agente generó el código y lo probó contra MySQL 8.4 (puerto 3307) y Apache (puerto 81) en Laragon; el alumno dirigió, revisó y decidió cada cambio.

**Numeración:** los prompts de construcción van de 0 a 11; los de corrección, revisión o decisión llevan la letra C. Todos aparecen en el orden en que se enviaron.

> **Nota del alumno:** C2, C5, C6, C7 y C8 vinieron de una revisión externa en otro chat de Claude, que probó el código en una base aparte; desde P1 dejé de usar la autorrevisión de Claude Code. C1, C3 y C4 son mis decisiones sobre las propuestas y revisiones del agente.

| Orden | Prompt | Objetivo | Archivos creados o cambiados | Resultado |
|---|---|---|---|---|
| 1 | Prompt 0 | Leer el Documento 3 y la especificación, y resumir el plan del día | Ninguno | Aceptado. El resumen señaló discrepancias que se resolvieron en el prompt 1 |
| 2 | Prompt 1 | Aplicar las enmiendas E1–E6 | design.md, tech.md, structure.md, tasks.md, .gitignore | Aceptado. El CHECK de E2 y E3 se corrigió en el prompt 2 |
| 3 | Prompt 2 | Confirmar los invariantes, aplicar E7 y escribir el esquema | design.md, tech.md, structure.md, tasks.md, database/schema.sql | Aceptado y probado en una base temporal. Ampliado después en C1, C2, C6 y C7 |
| 4 | C1 | Decisiones E8, E9 y vigencia en el trigger | design.md, ADR-002, tasks.md, schema.sql, app/config.example.php | Aceptado y probado |
| 5 | C2 | Revisión externa: CHECK de INV-5 sin modo estricto | schema.sql, design.md | Aceptado. Error 3819 comprobado con `sql_mode=''` |
| 6 | Prompt 3 | Generar los datos semilla | database/seed.sql | Aceptado y probado. Corregido después en C4 |
| 7 | C3 | Revisar seed.sql sin cambiarlo | Ninguno | Revisión: tres observaciones (a, b, c) |
| 8 | C4 | Decisiones sobre seed.sql | seed.sql | Se aplicó c (acciones literales); a y b se aceptaron sin cambios |
| 9 | Prompt 4 | Base de la aplicación PHP | app/public/index.php, app/models/Database.php, app/views/*, app/public/css/estilos.css, app/.htaccess, app/public/.htaccess, app/config.example.php | Aceptado. El conteo del inicio se cambió a SQL constante en el mismo paso |
| 10 | Prompt 5 | P1 · Ficha de expediente | ExpedienteModel.php, ExpedienteController.php, expediente_form.php, index.php | Aceptado. Durante las pruebas se añadió el rechazo de texto que no es UTF-8 |
| 11 | Prompt 6 | P2 · Directorio | DirectorioModel.php, DirectorioController.php, directorio.php, helpers.php, estilos.css | Aceptado y probado |
| 12 | Prompt 7 | P3 · Detalle con evidencia | SujetoModel.php, AfirmacionModel.php, EvidenciaController.php, afirmacion_detalle.php, estilos.css | Aceptado y probado |
| 13 | Prompt 8 | P4 · Registrar o corregir afirmación | VigenciaService.php, FuenteModel.php, AfirmacionModel.php, SujetoModel.php, EvidenciaController.php, afirmacion_form.php, afirmacion.js, helpers.php, ExpedienteModel.php | Aceptado y probado. Corregido después en C5 |
| 14 | C5 | Rechazar en P4 la corrección de afirmaciones de la organización | EvidenciaController.php | Aceptado. 404 en GET y POST, sin escrituras |
| 15 | Prompt 9 | Revisión de invariantes, seguridad y pruebas V1–V5 | Ninguno | Revisión: INV-4 e INV-5 dependían del modo estricto; README y bitácora pendientes; INV-7 para el Día 4 |
| 16 | C6 | Corregir el pendiente 1: E10 | schema.sql, design.md | Aceptado. Las pruebas mostraron que omitir el estado seguía pasando, lo que llevó a C7 |
| 17 | C7 | Exigir estado y vigencia explícitos en el trigger | schema.sql, design.md | Aceptado. Error 1644 comprobado con `sql_mode=''` |
| 18 | Prompt 10 | Sección de instalación del README | README.md | Aceptado. Completado en C8 |
| 19 | C8 | Ampliar el README | README.md | Aceptado. Se corrigió la fila V3 para incluir DEMO-C04 |
| 20 | Prompt 11 | Crear esta bitácora | docs/bitacora-dia3.md | Este archivo |

### Texto literal de los prompts

#### Prompt 0

~~~~text
Lee también C:\laragon\www\reto-docs\Documento3-Dia3.md: es el enunciado del Día 3 con la rúbrica. Cuando te cite «la sección 3.1», «la 3.2» o «la 4», me refiero a ese documento.
Lee .kiro/steering/product.md, tech.md, structure.md y reglas-preverix.md, y .kiro/specs/preverix-pmv/requirements.md, design.md y tasks.md. Hoy es el Día 3 del reto: construir sin IA dentro del producto la base de datos (schema.sql y seed.sql) y una aplicación PHP sin frameworks con cuatro pantallas: ficha de expediente, directorio, detalle con evidencia y registrar o corregir afirmación. Mi entorno es Laragon: Apache en el puerto 81, MySQL 8.4 en el puerto 3307, usuario root sin contraseña, carpeta C:\laragon\www\preverix-JoseHernandez. No escribas nada todavía: resume en 10 líneas qué tablas, invariantes y pantallas vas a construir hoy y qué tareas de tasks.md corresponden.
~~~~

#### Prompt 1

~~~~text
Confirmo tu resumen con estos ajustes:
- Punto 10: de acuerdo, se quedan las 17 tablas de design.md; las nueve entidades del Documento 3 están incluidas y lo explicaré en la bitácora. Los datos reales de la organización te los daré en el prompt del seed; no los inventes.
- Punto 9: aplica ahora estas enmiendas al diseño, sin cambiar nada más:
E1. En design.md, tabla expediente: agrega pais VARCHAR(100) NOT NULL (la pantalla P1 valida cliente, país, oferta y objetivo).
E2. En design.md, tabla cargo: agrega codigo VARCHAR(30) NULL UNIQUE y es_simulado BOOLEAN NOT NULL DEFAULT TRUE, con CHECK (es_simulado = 0 OR codigo LIKE 'DEMO-%').
E3. En design.md, tabla fuente: agrega codigo VARCHAR(30) NULL UNIQUE y es_simulada BOOLEAN NOT NULL DEFAULT FALSE, con CHECK (es_simulada = 0 OR codigo LIKE 'DEMO-%').
E4. En tech.md, structure.md y design.md: las credenciales de MySQL van en app/config.php (en .gitignore) y se versiona app/config.example.php sin valores reales. Agrega app/config.php al .gitignore.
E5. En structure.md y tasks.md: el archivo de datos de prueba se llama database/seed.sql.
E6. En tasks.md, tarea 1.3: reemplaza «sin datos reales de Las Bambas» por «la organización y sus 3 fuentes oficiales son reales, con enlace y fecha de consulta; todo lo demás es simulado con DEMO-», como exige la sección 3.2 del Documento 3.
Además, para el esquema: INV-8 debe tener CHECK de DEMO- en persona, cargo y fuente; y el trigger trg_afirmacion_no_sobrescribe debe rechazar cambios en sujeto_tipo, sujeto_id, atributo, valor, cita_textual y fuente_id, y permitir solo es_historico, estado_evidencia, fecha_validacion y validada_por, como dice docs/adr/ADR-002.
Al terminar las enmiendas, dame una tabla con cada una: archivo, qué decía, qué dice ahora y por qué. Después pásame la lista de invariantes con la restricción que usarás y espera mi confirmación antes de escribir schema.sql.
~~~~

#### Prompt 2

~~~~text
Confirmo la lista de invariantes con estos ajustes:
1. De acuerdo con el CHECK corregido: en cargo usa CHECK (es_simulado = 0 OR (codigo IS NOT NULL AND codigo LIKE 'DEMO-%')) y en fuente CHECK (es_simulada = 0 OR (codigo IS NOT NULL AND codigo LIKE 'DEMO-%')). Actualízalo también en design.md como parte de E2 y E3.
2. Aplica E7: en tasks.md, tareas 2.1 y 25.1, y en design.md, el texto del trigger, deja todo coherente con ADR-002 y con app/config.php.
3. Unifica la configuración: todas las variables (credenciales de MySQL, BASE_URL y, desde el Día 4, GEMINI_API_KEY) van en app/config.php, ignorado por Git, y se versiona solo app/config.example.php sin valores reales. Quita .env y .env.example de tech.md, structure.md, design.md y tasks.md, y agrégalo a E7.
4. El modo STRICT no debe depender de schema.sql: la clase Database debe ejecutar al conectar SET SESSION sql_mode con STRICT_ALL_TABLES. En schema.sql agrega también un SET SESSION sql_mode igual al inicio, para la importación.
Dame la tabla actualizada de E2, E3 y E7 y luego escribe database/schema.sql. No hagas commit.
~~~~

#### C1

~~~~text
Decisiones:
1. E8: acepto las restricciones extra (chk_persona_demo_sin_fuente_oficial, chk_fuente_simulada_no_oficial, uq_afirmacion_reemplaza, el chk_afirmacion_cadena más estricto, los CHECK de texto no vacío y el de idioma_titulo). Decláralas en design.md, en la tabla correspondiente, como enmienda E8.
2. E9: agrega el trigger BEFORE DELETE en afirmacion que rechace cualquier DELETE (INV-6: el historial no se borra). Decláralo en design.md y en ADR-002.
3. Ajuste al trigger trg_afirmacion_no_sobrescribe: permite también actualizar vigencia, porque R-06.7 exige recalcularla cuando cambia la fecha_dato de la fuente; la vigencia es un valor derivado de las fechas, no el contenido de la afirmación. Actualiza ADR-002 y design.md (parte de E7).
4. El acceso del MCP a las credenciales de solo lectura se decide el Día 4; no lo toques hoy.
5. DB_NAME = preverix en app/config.example.php.
Vuelve a probar en una base temporal: un DELETE de afirmacion rechazado, un UPDATE de vigencia aceptado y un UPDATE de valor rechazado. Dame la tabla actualizada de enmiendas E7, E8 y E9. No hagas commit.
~~~~

#### C2

~~~~text
Revisión externa de schema.sql. Aplica estos cambios y nada más:
1. INV-5 no debe depender del sql_mode: en una sesión no estricta, un valor fuera del ENUM se guarda como cadena vacía. Agrega en afirmacion CONSTRAINT chk_afirmacion_estado CHECK (estado_evidencia <> '') y CONSTRAINT chk_afirmacion_vigencia CHECK (vigencia <> ''). Decláralo en design.md como parte de E8.
2. Cambia el encabezado a «enmiendas E1–E9».
3. En el comentario de importación usa: mysql -h 127.0.0.1 -P 3307 -u root < database/schema.sql
Después vuelve a probar en una base temporal: con SET SESSION sql_mode = '' un INSERT con estado_evidencia 'confirmado' debe dar error 3819. No hagas commit.
~~~~

#### Prompt 3

~~~~text
Genera database/seed.sql para la base preverix de database/schema.sql. Respeta todas las restricciones del esquema y los nombres exactos de design.md.

Datos reales (solo estos; no inventes ningún otro dato real):
- Organización: razón social Minera Las Bambas S.A.; nombre comercial Las Bambas; alias en español Minera Las Bambas; alias en inglés Las Bambas; dominio oficial lasbambas.com; tipo cliente.
- Fuente oficial 1: enlace https://www.lasbambas.com/menu-footer-2-declaracion-de-privacidad-politica-de-privacidad; autor Minera Las Bambas; sección Política de privacidad; tipo oficial_cliente; es_simulada 0; fecha de consulta 2026-12-06; fecha del dato NULL.
- Fuente oficial 2: enlace https://www.lasbambas.com/index.php/menu-principal-2-about-las-bambas-our-operations; autor Minera Las Bambas; sección About Las Bambas · Our Operations; tipo oficial_cliente; es_simulada 0; fecha de consulta 2026-12-06; fecha del dato NULL.
- Fuente oficial 3: enlace https://www.lasbambas.com/index.php/proveedores-registro-de-proveedores; autor Minera Las Bambas; sección Registro para proveedores; tipo oficial_cliente; es_simulada 0; fecha de consulta 2026-12-06; fecha del dato NULL.
- Tres afirmaciones sobre la organización (sujeto_tipo organizacion, sujeto_id de la organización), estado confirmado_cliente y vigencia vigencia_pendiente (no tienen fecha del dato):
  A1: atributo razon_social, valor «Minera Las Bambas S.A.», cita «Minera Las Bambas S.A.», fuente oficial 1.
  A2: atributo tipo_operacion, valor «Open-pit mine», cita «Las Bambas is an open-pit mine», fuente oficial 2.
  A3: atributo proceso_evaluacion_proveedores, valor «Homologación», cita «llevamos a cabo procesos de homologación de nuestros proveedores», fuente oficial 3.

Mínimos obligatorios:
- 6 fuentes: las 3 oficiales de arriba y 3 simuladas con código DEMO-F01 a DEMO-F03 (es_simulada 1, tipo tercero o profesional, enlace evidentemente ficticio como https://demo.preverix.local/DEMO-F01). Fechas del dato: DEMO-F01 dentro de los 24 meses previos a la consulta (2025-06-01), DEMO-F02 más antigua que 24 meses (2022-03-01) y DEMO-F03 sin fecha del dato (NULL).
- 10 cargos simulados con código DEMO-C01 en adelante y es_simulado 1: cubren las 3 familias y los 3 niveles; 2 con título original en inglés (idioma_titulo en) y su traducción; 2 sin titular.
- 8 personas simuladas, identificador DEMO-001 en adelante y nombre evidentemente ficticio; 2 sin cargo conocido.
- 8 vínculos con la organización: 6 con cargo y 2 con cargo_id NULL (las personas sin cargo).
- 25 afirmaciones en total (incluidas A1, A2 y A3): cubren los 7 estados de evidencia y los 3 de vigencia; la vigencia de cada una debe ser coherente con la fecha del dato de su fuente según la regla de 24 meses de reglas-preverix.md; al menos dos sugerido_preverix sobre cargos (para la prueba V5); pendiente_conflicto con dos valores distintos del mismo atributo del mismo cargo, cada uno con su fuente simulada; 1 afirmación con dos versiones (versión 1 con es_historico 1 y versión 2 con reemplaza_a_id a la versión 1). Las afirmaciones sobre cargos llevan el celda_id de la celda de su familia y nivel.
- 1 matriz y sus 9 celdas, tomadas de la sección F de mi D0. Todas con aplica 1. El identificador sigue el formato «familia · nivel». Prioridades:
  compras de bienes · gerencia: media; compras de bienes · jefatura o superintendencia: alta; compras de bienes · profesional: critica.
  materiales y almacenes · gerencia: baja; materiales y almacenes · jefatura o superintendencia: critica; materiales y almacenes · profesional: alta.
  usuario técnico · gerencia: media; usuario técnico · jefatura o superintendencia: critica; usuario técnico · profesional: alta.
  Consultas solo en las tres celdas críticas (las demás en NULL):
  compras de bienes · profesional: consulta_es «"Las Bambas" comprador analista compras de bienes»; consulta_en «"Las Bambas" buyer procurement analyst goods».
  materiales y almacenes · jefatura o superintendencia: consulta_es «"Las Bambas" jefe superintendente materiales almacenes»; consulta_en «"Las Bambas" materials warehouse head superintendent».
  usuario técnico · jefatura o superintendencia: consulta_es «"Las Bambas" jefe superintendente mantenimiento planta»; consulta_en «"Las Bambas" plant maintenance head superintendent».
- 1 expediente: cliente Minera Las Bambas; país Perú; oferta rejillas, plataformas y tuberías de fibra de vidrio (FRP); ruta R00; objetivo «Recibir la primera solicitud de cotización por la vía oficial del cliente»; hito «R00: cargo o canal pertinente identificado con evidencia. R01: primera RFQ recibida por vía oficial»; via_oficial_rfq «Registro para proveedores de lasbambas.com».
- 6 acciones del plan R01, todas con estado pendiente, responsable «Ejecutivo comercial» y fecha_registro 2026-12-06: registro como proveedor, inscripción en la categoría, identificación del interlocutor, presentación, evaluación y solicitud de cotización.

Reglas de datos simulados:
- Lo real se limita a la organización y a sus 3 fuentes oficiales. Ninguna persona real entra a la base.
- Toda afirmación sobre una persona o un cargo simulado apunta a una fuente simulada. Nunca atribuyas un dato inventado a una fuente real.
- confirmado_cliente solo con fuente oficial_cliente.

El archivo empieza con SET SESSION sql_mode estricto y USE preverix, e inserta en el orden de las claves foráneas. Al final agrega comentarios con el conteo esperado de cada tabla. No hagas commit.
~~~~

#### C3

~~~~text
Revisa database/seed.sql sin cambiarlo todavía. Comprueba y dime en una tabla: cada mínimo de la sección 3.2 del Documento 3 con el conteo real del archivo; que todo cargo, persona y fuente simulados tengan código DEMO-; que ninguna afirmación sobre un cargo o persona simulada apunte a una de las 3 fuentes oficiales; que confirmado_cliente solo use fuentes oficial_cliente; que los datos reales sean exactamente los que te di y no haya ningún otro dato real; y que el orden de los INSERT respete las claves foráneas. Si algo falla, propón la corrección y espera mi confirmación.
~~~~

#### C4

~~~~text
Decisiones sobre seed.sql:
a. Apruebo los 4 cargos sin titular; lo explicaré en la bitácora.
b. Deja la oferta con mayúscula inicial («Rejillas, plataformas y tuberías de fibra de vidrio (FRP)»); no la cambies.
c. Apruebo tu propuesta: las 6 acciones con los nombres literales (Registro como proveedor, Inscripción en la categoría, Identificación del interlocutor, Presentación, Evaluación, Solicitud de cotización), fuente_id NULL y es_sugerido_preverix 0.
Aplica c, vuelve a probar en una base temporal y dame el conteo final de cada tabla. No hagas commit.
~~~~

#### Prompt 4

~~~~text
Crea la base de la aplicación PHP en app/ siguiendo structure.md, sin frameworks: app/public/index.php como único punto de entrada con un enrutador simple por parámetro, app/config.example.php con host 127.0.0.1, puerto 3307, base preverix, usuario y contraseña vacíos y BASE_URL http://localhost:81/preverix-JoseHernandez/app/public/, una clase Database con PDO (utf8mb4, ERRMODE_EXCEPTION, sentencias preparadas siempre, nunca concatenar texto del usuario) que lee app/config.php, una función de escape con htmlspecialchars para toda salida, y un layout HTML/CSS con menú a las cuatro pantallas y estilos distintos para: etiqueta «Simulado», «Sugerido por PREVERIX» (borde punteado y fondo propio) y los demás estados de evidencia. Confirma que app/config.php está en .gitignore. No crees todavía las pantallas.
~~~~

#### Prompt 5

~~~~text
Crea la pantalla P1 Ficha de expediente: crear y editar el expediente único del caso con los campos de la tabla expediente. Valida en el servidor que cliente, país, oferta y objetivo no estén vacíos ni sean solo espacios, y muestra un mensaje por campo; si falla, no guardes nada y vuelve a mostrar los valores. Registra cada edición en historial_expediente (campo, valor anterior, valor nuevo, fecha y hora). Usa PDO con sentencias preparadas. Al terminar, indica archivo y líneas de cada validación y de cada restricción de la base que respalda la pantalla.
~~~~

#### Prompt 6

~~~~text
Crea la pantalla P2 Directorio: lista los cargos y las personas desde la vista v_afirmacion_vigente y las tablas cargo, persona y vinculo, con filtros combinables por familia, nivel, estado de evidencia y vigencia. Cada fila muestra su estado de evidencia y su vigencia; los registros con código DEMO- llevan la etiqueta «Simulado»; lo que esté en sugerido_preverix se muestra con la etiqueta «Sugerido por PREVERIX» y un estilo distinto al de un hecho. Muestra los cargos sin titular («Sin titular») y las personas sin cargo («Sin cargo conocido») sin errores. Incluye arriba una sección «Organización» con sus afirmaciones vigentes (las confirmado_cliente de las fuentes oficiales), para que en la misma pantalla se vean juntas una afirmación confirmado_cliente y una sugerido_preverix. Cada cargo y persona enlaza a su detalle (P3). Usa sentencias preparadas también para los filtros. Al terminar, indica archivo y líneas donde se cumplen INV-3, INV-5 e INV-8.
~~~~

#### Prompt 7

~~~~text
Crea la pantalla P3 Detalle con evidencia: para un cargo o una persona, muestra sus afirmaciones atributo por atributo, cada una con su fuente (enlace clicable, autor, fecha del dato y fecha de consulta), su estado de evidencia y su vigencia. Para un cargo, muestra el título original, su idioma y la traducción en campos separados. Muestra el historial de versiones de cada afirmación, de la más reciente a la más antigua, marcando la vigente y las históricas. Incluye un botón «Corregir» que lleve a P4 con la afirmación elegida. Al terminar, indica archivo y líneas donde se cumplen INV-2, INV-4 e INV-6.
~~~~

#### Prompt 8

~~~~text
Crea la pantalla P4 Registrar o corregir afirmación, en EvidenciaController::formulario (ruta ?r=afirmacion), reutilizando AfirmacionModel y SujetoModel.

Registrar (sin parámetros): formulario con sujeto (tipo cargo o persona y el registro, elegido de listas cargadas de la base), atributo, valor, cita textual, fuente (lista de fuentes existentes, con su código DEMO- o «oficial») y estado de evidencia. La vigencia NO la elige el usuario: se calcula con la regla de 24 meses de reglas-preverix.md a partir de fecha_dato y fecha_consulta de la fuente elegida, y se muestra antes de guardar.

Corregir (?r=afirmacion&corregir=<id>, el enlace del botón «Corregir» de P3): carga la afirmación vigente, precarga sus datos y permite cambiar valor, cita, fuente y estado. Nunca hagas UPDATE del valor: en una transacción inserta una fila nueva con version = anterior + 1 y reemplaza_a_id = id anterior, y marca la anterior con es_historico = 1 (lo único que el trigger permite). Si la afirmación indicada no existe o ya es histórica, muestra un error y no guardes nada.

Validaciones en el servidor, además de las restricciones de la base:
- INV-1: si no se elige fuente, muestra el error «La afirmación no se guardó por carecer de fuente», no envíes nada a afirmacion y registra el intento en registro_rechazo con motivo sin_fuente (R-01.2). Si la base rechaza la inserción, captura el error y muestra un mensaje claro.
- R-04: confirmado_cliente solo si la fuente es oficial_cliente.
- Documento 3, sección 3.3: si el sujeto es simulado (código DEMO-), solo se permiten fuentes simuladas; nunca se atribuye un dato inventado a una fuente real.
- Atributo, valor y cita obligatorios (no vacíos ni solo espacios); estado dentro de los 7 valores exactos.
Usa CSRF, PDO con sentencias preparadas y e() en toda salida. Después de guardar, redirige al detalle (P3) del sujeto con un mensaje de éxito. Al terminar, indica archivo y líneas donde se cumplen INV-1, INV-5 e INV-6.
~~~~

#### C5

~~~~text
En EvidenciaController::formulario, modo corregir: si la afirmación existe pero su sujeto_tipo no es 'cargo' ni 'persona' (por ejemplo 'organizacion'), responde igual que cuando no existe: 404 con el mensaje «Desde P4 solo se corrigen afirmaciones de cargos o personas. No se guardó nada.», tanto en GET como en POST, sin escribir nada en la base. No cambies nada más.
~~~~

#### Prompt 9

~~~~text
Revisa, sin modificar ningún archivo, que cada invariante del steering se cumpla en database/schema.sql, database/seed.sql y app/. Para cada uno (INV-1 a INV-8, y las enmiendas E1–E9 de la bitácora) entrega una tabla con: invariante, dónde se cumple en la base (archivo y líneas), dónde se cumple en la aplicación (archivo y líneas), cómo se puede demostrar en vivo (pantalla o consulta SQL exacta) y estado: «cumple», «cumple parcialmente» o «no cumple».

Revisa también:
- Que ninguna consulta concatene datos del usuario (todo con sentencias preparadas) y que toda salida use e().
- Que ningún formulario que escribe en la base acepte POST sin CSRF.
- Que no haya correos, teléfonos ni nombres de personas reales en el seed, y que ningún dato DEMO- esté atribuido a una fuente real.
- Que app/config.php esté en .gitignore y no aparezca en git (git ls-files app/config.php debe salir vacío).
- Que las pruebas V1–V5 de tasks.md se puedan ejecutar con el estado actual, indicando para cada una la URL o la consulta exacta.

No corrijas nada: solo informa. Si algo «no cumple» o «cumple parcialmente», explica por qué en una línea.
~~~~

#### C6

~~~~text
Corrige solo el pendiente 1 de tu informe, en database/schema.sql, sin tocar nada más:

1. INV-4: en fuente agrega CONSTRAINT chk_fuente_consulta_valida CHECK (fecha_consulta >= '1900-01-01'), para que la fecha 0000-00-00 que se guarda sin modo estricto sea rechazada.
2. R-04 en la base: un trigger BEFORE INSERT en afirmacion (trg_afirmacion_r04) que, si estado_evidencia = 'confirmado_cliente' y la fuente referida no es de tipo 'oficial_cliente', haga SIGNAL SQLSTATE '45000' con el mensaje «R-04: confirmado_cliente exige una fuente oficial_cliente». Aplica la misma comprobación en el UPDATE, añadiéndola al trigger trg_afirmacion_no_sobrescribe existente (cuando cambie estado_evidencia), sin cambiar lo que ese trigger ya permite o bloquea.
3. Comprueba que seed.sql siga importando sin errores sobre el schema nuevo (las afirmaciones 1–3 usan fuentes oficial_cliente).
4. Comprueba en una base temporal y luego bórrala:
   - sin modo estricto, INSERT en fuente omitiendo fecha_consulta → rechazado (3819);
   - INSERT de afirmación confirmado_cliente con una fuente DEMO → rechazado (1644);
   - UPDATE de estado_evidencia a confirmado_cliente en una afirmación con fuente DEMO → rechazado;
   - P4 sigue mostrando su mensaje propio de R-04 (la validación de la app va antes).
5. Agrega una línea en design.md, en la sección de enmiendas, como E10: «CHECK de fecha_consulta y trigger R-04 en la base, para que INV-4 y R-04 no dependan del modo estricto».

Al terminar, indica las líneas cambiadas y el resultado de cada comprobación. No modifiques la base preverix real.
~~~~

#### C7

~~~~text
En database/schema.sql, dentro del trigger trg_afirmacion_r04, agrega al inicio del BEGIN esta comprobación, antes de la de R-04, sin cambiar nada más:

  IF NEW.estado_evidencia IS NULL OR NEW.vigencia IS NULL THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'INV-5: estado_evidencia y vigencia son obligatorios';
  END IF;

Motivo: sin modo estricto, una columna ENUM omitida llega como NULL al trigger BEFORE INSERT y recién después recibe el primer valor del ENUM (confirmado_cliente / vigente), así que la comprobación de R-04 no la detecta. Actualiza el comentario del trigger para decirlo y amplía la línea E10 de design.md: «… y trigger que exige estado y vigencia explícitos». Comprueba en una base temporal que un INSERT con sql_mode='' que omite estado_evidencia o vigencia es rechazado con 1644, y que seed.sql sigue importando.
~~~~

#### Prompt 10

~~~~text
Actualiza README.md con una sección «Instalación (Día 3)» con estos pasos numerados: 1) clonar el repositorio en C:\laragon\www, 2) iniciar Laragon (Apache en el puerto 81, MySQL en el 3307), 3) importar database/schema.sql y luego database/seed.sql en phpMyAdmin, 4) copiar app/config.example.php como app/config.php y completar las credenciales, 5) abrir http://localhost:81/preverix-JoseHernandez/app/public/. Agrega a la tabla de documentos los enlaces a database/schema.sql, database/seed.sql y docs/bitacora-dia3.md. No cambies el resto del README.
~~~~

#### C8

~~~~text
Actualiza README.md manteniendo su formato y todo lo que ya está; cambia solo esto:

1. «Seguridad»: reemplaza «`.env` está en `.gitignore`» por: la configuración está en `app/config.php` (ignorado por Git), que se crea copiando `app/config.example.php`; no hay `.env` (E4/E7). Nunca se suben credenciales ni la clave de Gemini.
2. «Integrantes»: en «Responsable de», agrega «base de datos, semilla y aplicación PHP (Día 3)».
3. «Instalación (Día 3)»:
   - Antes del paso 1, una línea de requisitos: Laragon con PHP 8.3, Apache en el puerto 81 y MySQL 8.4 en el 3307.
   - En el paso 3, agrega: «schema.sql borra y recrea las tablas; seed.sql se importa una sola vez, siempre después de schema.sql (si se repite, reimportar ambos)».
4. Después de «Instalación», agrega:
   - «Pantallas»: tabla con P1 Ficha de expediente (?r=expediente), P2 Directorio (?r=directorio), P3 Detalle con evidencia (?r=detalle&tipo=cargo&id=1) y P4 Registrar o corregir afirmación (?r=afirmacion).
   - «Pruebas en vivo (V1–V5)»: tabla con qué se hace y qué debe verse, usando exactamente las URL y consultas de la sección 4 de tu informe de revisión de invariantes (V1: P4 sin fuente + INSERT con fuente_id NULL → #1048; V2: ?r=detalle&tipo=cargo&id=1; V3: ?r=directorio&estado%5B%5D=sugerido_preverix; V4: Corregir desde P3, que crea una versión nueva y deja la anterior como histórica; V5: ?r=directorio&estado%5B%5D=confirmado_cliente&estado%5B%5D=sugerido_preverix).
   - «Datos»: los registros con código DEMO- son simulados; los únicos datos reales son los de Minera Las Bambas S.A., con sus fuentes oficiales de lasbambas.com. No hay correos ni teléfonos.
No cambies nada más. Al terminar, muéstrame el README completo.
~~~~

#### Prompt 11

~~~~text
Crea docs/bitacora-dia3.md con cinco bloques. No modifiques ningún otro archivo.

# Bitácora Día 3 · PREVERIX
Encabezado: alumno Hernández Hernández José Antonio, fecha 2026-12-06, repositorio https://github.com/JhosepString/preverix-JoseHernandez.

## A. Prompts
Todos los prompts que recibiste hoy, en orden y textuales, numerados (prompt 0 a 10 y los prompts de corrección). Para cada uno: objetivo en una línea, archivos creados o cambiados y resultado (aceptado, corregido después, etc.). Indica que los prompts de corrección vinieron de una revisión externa en otro chat de Claude, no de autorrevisión. Si no tienes alguno en el historial, deja «[pegar prompt N]» en su lugar.

## B. Tres explicaciones
Copia EXACTAMENTE el texto que está entre las marcas INICIO-B y FIN-B, sin corregir, resumir ni reformular nada (lo escribí yo). Solo dale formato Markdown: «Fragmento N» como subtítulo ###, y los bloques de código con ```sql o ```php según el archivo.

[El texto entre INICIO-B y FIN-B se reproduce en el bloque B de esta bitácora.]

Comprueba que los números de línea indicados sigan coincidiendo con los archivos actuales; si alguno no coincide, NO lo cambies: avísame al final cuál es.

## C. Tareas
Tabla con las tareas del Día 3 de tasks.md: número, descripción corta, estado (hecha hoy / pendiente / descartada) y razón si no está hecha. Las PBT opcionales pueden quedar pendientes para el Día 6; INV-7 queda para el Día 4 por diseño (sección 3.1).

## D. Enmiendas
Tabla E1 a E10: qué cambió, por qué y dónde está (archivo y sección). Incluye E10: CHECK chk_fuente_consulta_valida y trigger trg_afirmacion_r04 (R-04 y estado/vigencia explícitos), para que INV-4, INV-5 y R-04 no dependan del modo estricto.

## E. Fuentes oficiales
Tabla con las 3 fuentes oficiales de seed.sql (fuente 1 a 3): enlace, sección o página, tipo, fecha de consulta, fecha del dato (vacía si no tiene) y qué afirmación respalda. Debajo, una línea aclarando que DEMO-F01 a DEMO-F03 son fuentes simuladas y que ningún dato simulado está atribuido a una fuente oficial.

Al terminar, muéstrame el archivo completo.
~~~~

## B. Tres explicaciones

### Fragmento 1: Validación de la fuente de una afirmación

Archivo: `database/schema.sql`
Líneas: 249 y 269.
Invariante: INV-1.

```sql
fuente_id INT NOT NULL,

CONSTRAINT fk_afirmacion_fuente
FOREIGN KEY (fuente_id) REFERENCES fuente(id),
```

Explicación:
En esta parte del código establecí que toda afirmación debe tener una fuente obligatoriamente. Para ello se utiliza `NOT NULL` y una clave foránea que relaciona la afirmación con la tabla de fuentes. Esto evita que se registre información sin respaldo o con una fuente que no existe. De esta manera, la validación no depende solamente del formulario, sino también de la propia base de datos. Lo comprobé en phpMyAdmin: un INSERT con fuente_id NULL devuelve el error #1048.

### Fragmento 2: Separación de cargos, personas y vínculos

Archivo: `database/schema.sql`
Líneas: 151-153 y 158-160.
Invariante: INV-3.

```sql
persona_id      INT NOT NULL,
organizacion_id INT NOT NULL,
cargo_id        INT NULL,

CONSTRAINT fk_vinculo_persona
FOREIGN KEY (persona_id) REFERENCES persona(id),
CONSTRAINT fk_vinculo_organizacion
FOREIGN KEY (organizacion_id) REFERENCES organizacion(id),
CONSTRAINT fk_vinculo_cargo
FOREIGN KEY (cargo_id) REFERENCES cargo(id),
```

Explicación:
Para esta parte trabajé con los cargos, las personas y los vínculos en tablas separadas, ya que no siempre se conoce el cargo que ocupa una persona o quién es el titular de un cargo. Por eso, el campo `cargo_id` permite valores nulos. Esto me permite registrar información incompleta sin tener que inventar datos y mantener una mejor organización dentro de la base de datos.

### Fragmento 3: Historial de versiones de las afirmaciones

Archivo: `app/models/AfirmacionModel.php`
Líneas: 169-177.
Invariante: INV-6.

```php
':version' => (int) $anterior['version'] + 1,
':reemplaza_a_id' => $anterior['id'],
':celda_id' => $anterior['celda_id'],
] + self::validacion($d['estado_evidencia']));

$idNuevo = (int) $pdo->lastInsertId();

$pdo->prepare('UPDATE afirmacion SET es_historico = 1 WHERE id = :id AND es_historico = 0')
    ->execute([':id' => $anterior['id']]);

return $idNuevo;
```

Explicación:
En este fragmento se realiza el control de versiones cuando se corrige una afirmación. En lugar de reemplazar la información anterior, el sistema registra una nueva versión aumentando su número y relacionándola con la afirmación anterior. Después, marca la versión antigua como histórica. Con esto puedo conservar los datos anteriores y consultar los cambios que se realizaron sin perder información. Las dos operaciones están dentro de una transacción (`Database::transaccion`): si una falla, no se guarda ninguna, así que nunca quedan dos versiones vigentes. El UPDATE solo cambia es_historico, que es lo que el trigger permite; el valor nunca se sobrescribe.

## C. Tareas

Tareas del Día 3 de [tasks.md](../.kiro/specs/preverix-pmv/tasks.md).

| N.º | Descripción corta | Estado | Razón si no está hecha |
|---|---|---|---|
| 1.1 | `schema.sql` con las 17 tablas y sus restricciones | Hecha hoy | — |
| 1.2 | Triggers `trg_afirmacion_no_sobrescribe` y `trg_fuente_celda_max3`, vista `v_afirmacion_vigente` | Hecha hoy | También `trg_afirmacion_no_borra` (E9) y `trg_afirmacion_r04` (E10) |
| 1.3 | `seed.sql`: organización y 3 fuentes oficiales reales; lo demás DEMO- | Hecha hoy | — |
| 1.4 | Prueba de integración de la base (opcional) | Pendiente | Se comprobó a mano en bases temporales (clave foránea, triggers, `information_schema`); la prueba automatizada queda para el Día 6 |
| 2.1 | Estructura `app/`, `index.php`, enrutador, `Database.php`, `config.example.php` | Hecha hoy | — |
| 2.2 | Layout y estilos por estado; «Sugerido por PREVERIX» con estilo propio | Hecha hoy | — |
| 3.1 | P1: modelo, controlador y vista del expediente; historial; matriz de 9 celdas | Hecha hoy | Una sola vista (`expediente_form.php`) con formulario e historial |
| 3.2 | Pruebas de ejemplo del expediente (opcional) | Pendiente | Se comprobó a mano con curl (prueba de P1); la prueba automatizada queda para el Día 6 |
| 4.1 | `Validadores.php` (fechas, URL, longitudes, ENUM) | Pendiente | Las validaciones de las pantallas de hoy están en `ExpedienteModel::validar`, `AfirmacionModel::validar` y `limpiarTexto`; las de fechas y URL de fuentes esperan a una pantalla de registro de fuentes, que no forma parte de las cuatro de hoy |
| 4.2 | `VigenciaService::calcular` (regla de 24 meses) | Hecha hoy | — |
| 4.3 | `CargoModel`, `PersonaModel`, `VinculoModel` | Pendiente | Hoy solo se leen cargos, personas y vínculos (`SujetoModel`); no hay pantalla para crearlos. INV-3 se cumple en la base |
| 4.4 | Reglas DEMO- al registrar personas | Pendiente | No hay pantalla de registro de personas; INV-8 se cumple en la base con CHECK |
| 4.5 | `FuenteModel` y `AfirmacionModel` con rechazo `sin_fuente` y R-04 | Pendiente (parcial) | `AfirmacionModel` está hecha (INV-1, `registro_rechazo`, R-04); `FuenteModel` solo lee, porque el registro de fuentes no está en las cuatro pantallas |
| 4.6 | `VersionService::corregir` y `ConflictoService` | Pendiente (parcial) | La corrección como versión nueva está en `AfirmacionModel::corregir`; la validación de conflictos (R-05.4) queda pendiente |
| 4.7.1–4.7.11 | Pruebas PBT y de ejemplo de la base de evidencias (opcionales) | Pendiente | Quedan para el Día 6 (PHPUnit todavía no está instalado) |
| 4.9 | `EvidenciaController` y vistas de detalle y registro | Hecha hoy (parcial) | P3 y P4 hechas (registro, corrección e historial); faltan la ficha de la fuente con `contiene_instrucciones` (INV-7, Día 4) y la validación de conflictos |
| 4.8 | Checkpoint del Día 3 (PHPUnit y carga de la base) | Pendiente | La carga de `schema.sql` y `seed.sql` está comprobada; PHPUnit queda para el Día 6 |
| 6.1 | P2: directorio con filtros por estado y vigencia | Hecha hoy (parcial) | Hecha como lista de cargos y personas con filtros por familia, nivel, estado y vigencia (sección 4 del Documento 3); la tabla de 3 × 3 con conteos por celda de R-13 queda pendiente |
| 6.3 | Pruebas de ejemplo del directorio (opcional) | Pendiente | Se comprobó a mano con curl; la prueba automatizada queda para el Día 6 |
| 6.4 | Aprobación de sugerencias con evidencia | Pendiente | No forma parte de las cuatro pantallas de hoy |
| 6.5 | PBT Property 14 (opcional) | Pendiente | Queda para el Día 6 |

INV-7 (instrucciones dentro de una fuente) queda para el Día 4 por diseño (Documento 3, sección 3.1); hoy solo existe la columna `fuente.contiene_instrucciones`. Ninguna tarea del Día 3 se descartó.

## D. Enmiendas

| # | Qué cambió | Por qué | Dónde está |
|---|---|---|---|
| E1 | `expediente.pais VARCHAR(100) NOT NULL` | P1 valida cliente, país, oferta y objetivo (Documento 3, sección 4) | design.md, tabla `expediente`; schema.sql |
| E2 | `cargo.codigo VARCHAR(30) NULL UNIQUE` y `es_simulado BOOLEAN NOT NULL DEFAULT TRUE`, con `CHECK (es_simulado = 0 OR (codigo IS NOT NULL AND codigo LIKE 'DEMO-%'))` | Todo cargo simulado lleva código DEMO- (secciones 3.1 y 3.3). El CHECK incluye `codigo IS NOT NULL` porque, sin esa condición, un código NULL pasaba la restricción | design.md, tabla `cargo`; schema.sql |
| E3 | `fuente.codigo VARCHAR(30) NULL UNIQUE` y `es_simulada BOOLEAN NOT NULL DEFAULT FALSE`, con el mismo CHECK | La sección 3.2 pide 3 fuentes simuladas con código DEMO- | design.md, tabla `fuente`; schema.sql |
| E4 | Las credenciales de MySQL pasan a `app/config.php` (ignorado por Git); se versiona `app/config.example.php` | Sección 2 y tabla de errores frecuentes de la sección 11 del Documento 3 | tech.md, structure.md, design.md (riesgos); .gitignore |
| E5 | El archivo de datos se llama `database/seed.sql` | Nombre exigido en la sección 2 del Documento 3 | structure.md; tasks.md, tareas 1.3, 4.8 y 26.1 |
| E6 | Tarea 1.3: la organización y sus 3 fuentes oficiales son reales; todo lo demás es DEMO- | La sección 3.2 exige datos reales de la organización | tasks.md, tarea 1.3 |
| E7 | Trigger de INV-6 alineado con ADR-002 (bloquea sujeto, atributo, valor, cita y fuente; permite `es_historico`, `vigencia`, `estado_evidencia`, `fecha_validacion` y `validada_por`); toda la configuración en `app/config.php`, sin `.env`; `SET SESSION sql_mode` estricto al conectar | Coherencia con ADR-002; R-06.7 exige recalcular la vigencia; una sola configuración; INV-5 sin conversiones silenciosas | design.md (trigger y riesgos); ADR-002; tech.md; structure.md; tasks.md, tareas 1.2, 2.1, 10.1, 25.1, 26.1 y 28.2; app/config.example.php |
| E8 | Restricciones adicionales: textos no vacíos, `idioma_titulo` de dos letras, persona simulada sin fuente oficial, fuente simulada nunca `oficial_cliente`, fechas del vínculo, celda única por familia y nivel, `uq_afirmacion_reemplaza`, `chk_afirmacion_cadena` más estricto, `chk_afirmacion_estado` y `chk_afirmacion_vigencia` | Llevar a la base reglas que antes solo validaba la aplicación (R-07.3, sección 3.3, R-11.3) y que INV-5 no dependa del modo estricto | design.md, tablas `organizacion`, `cargo`, `persona`, `vinculo`, `fuente`, `afirmacion`, `expediente`, `celda_matriz` y `accion`; schema.sql |
| E9 | Trigger `trg_afirmacion_no_borra` (BEFORE DELETE) que rechaza todo DELETE en `afirmacion` | INV-6: el historial no se borra | design.md, tabla `afirmacion`; ADR-002; tasks.md, tarea 1.2; schema.sql |
| E10 | `CONSTRAINT chk_fuente_consulta_valida CHECK (fecha_consulta >= '1900-01-01')` y trigger `trg_afirmacion_r04` (BEFORE INSERT): exige estado y vigencia explícitos y `confirmado_cliente` solo con fuente `oficial_cliente`; la misma regla R-04 en el UPDATE de `trg_afirmacion_no_sobrescribe` | Para que INV-4, INV-5 y R-04 no dependan del modo estricto: sin él, MySQL guardaba `0000-00-00` y el primer valor de cada ENUM (`confirmado_cliente` / `vigente`) | design.md, sección «Enmiendas»; schema.sql, tabla `fuente` y triggers |

## E. Fuentes oficiales

| Fuente | Enlace | Sección o página | Tipo | Fecha de consulta | Fecha del dato | Afirmación que respalda |
|---|---|---|---|---|---|---|
| 1 | <https://www.lasbambas.com/menu-footer-2-declaracion-de-privacidad-politica-de-privacidad> | Política de privacidad | oficial_cliente | 2026-12-06 | | A1: `razon_social` = «Minera Las Bambas S.A.» |
| 2 | <https://www.lasbambas.com/index.php/menu-principal-2-about-las-bambas-our-operations> | About Las Bambas · Our Operations | oficial_cliente | 2026-12-06 | | A2: `tipo_operacion` = «Open-pit mine» |
| 3 | <https://www.lasbambas.com/index.php/proveedores-registro-de-proveedores> | Registro para proveedores | oficial_cliente | 2026-12-06 | | A3: `proceso_evaluacion_proveedores` = «Homologación» |

DEMO-F01 a DEMO-F03 son fuentes simuladas, y ningún dato simulado está atribuido a una fuente oficial: en seed.sql solo las afirmaciones 1 a 3, sobre la organización, usan las fuentes 1 a 3.
