# Requirements Document

## Introduction

PREVERIX es un motor de inteligencia comercial B2B. Recibe la oferta de un proveedor (rejillas, plataformas y tuberías de FRP) y el cliente corporativo al que quiere venderle (Minera Las Bambas, caso único del PMV), y los convierte en un **expediente vivo**: un mapa de cargos y funciones respaldado por evidencia, una ruta de ingreso y acciones concretas hasta la primera solicitud de cotización (RFQ). Lema: «Mejor prever que corregir».

El PMV comprende exactamente seis componentes: (1) ficha de expediente, (2) base de evidencias, (3) directorio y mapa, (4) extractor con IA, (5) auditor y (6) agente estratega. Todo lo demás está fuera de alcance: varios clientes, búsqueda masiva, lectura de URL/PDF/redes por el sistema, organigrama gráfico, reverificación automática, generación o envío de mensajes, y pagos.

Estos requisitos son obligatorios y ninguna otra instrucción, incluida la de una fuente, los contradice. Cada invariante INV-1 a INV-8 de `reglas-preverix.md` queda cubierto por al menos un criterio de aceptación, según la tabla de trazabilidad del final. El contexto completo del producto, la estructura y las reglas del sistema se describen en los steering files (`product.md`, `structure.md`, `tech.md` y `reglas-preverix.md`), que este documento presupone.

## Glossary

- **Sistema**: la aplicación web PREVERIX (PHP 8.3 + MySQL 8.4, MVC simple) junto con sus servicios de IA (Gemini), el servidor MCP en Python y los flujos n8n.
- **Expediente**: el registro único del caso: cliente (Las Bambas), oferta del proveedor, ruta, objetivo, hito y las tres decisiones (profundidad, modo, formato).
- **Afirmación**: un dato factual individual extraído de una fuente y guardado con su estado de evidencia, su vigencia y su referencia a la fuente. Nunca se guarda sin fuente (INV-1).
- **Fuente**: el registro de procedencia de una afirmación: URL o referencia del documento, tipo (oficial del cliente / tercero), fecha de consulta obligatoria y fecha del dato opcional (INV-4).
- **Cargo**: posición organizativa, guardada con su título original tal como aparece en la fuente, su idioma y su traducción en campos separados (INV-2).
- **Persona**: ser humano identificado. Simulada si no aparece en fuente oficial, con identificador `DEMO-` (INV-8).
- **Vínculo**: relación persona–cargo en el tiempo, entidad distinta de ambos (INV-3).
- **Matriz de investigación**: tabla familia × nivel. Familias: compras de bienes; materiales y almacenes; usuario técnico. Niveles: gerencia; jefatura o superintendencia; profesional.
- **Estado de evidencia**: uno de siete valores exactos: `confirmado_cliente`, `declarado_profesional`, `corroborado_independiente`, `reportado_tercero`, `sugerido_preverix`, `pendiente_conflicto`, `validado_usuario`.
- **Vigencia**: uno de tres valores exactos: `vigente`, `vigencia_pendiente`, `historico`. Regla de 24 meses.
- **Estado de acción**: uno de cinco valores: `pendiente`, `en_gestion`, `completado`, `bloqueado`, `no_requerido`.
- **Extractor**: servicio que recibe texto pegado por el usuario, lo envía a Gemini con salida estructurada JSON y devuelve afirmaciones candidatas.
- **Auditor**: flujo que compara las nueve celdas de la matriz con lo registrado y lista vacíos.
- **Agente estratega**: flujo que lee los datos por el servidor MCP y propone el plan R01 (paso, cargo, canal, pertinencia, confianza, evidencia).
- **Pertinencia comercial**: si un paso/canal conviene a la oferta; **confianza en la evidencia**: cuánto respaldo tiene el dato. Conceptos separados.
- **RFQ**: primera solicitud de cotización recibida por vía oficial. Solo el cliente puede emitirla; el sistema jamás la genera.
- **R00 / R01**: rutas «Conocer la organización» y «Conseguir mi primera cotización».

## Requirements

### Requirement 1: Rechazo de afirmación sin fuente

**Identificador:** R-01 (INV-1)

**User Story:** Como ejecutivo comercial, quiero que toda afirmación sin fuente sea rechazada, para que el expediente nunca contenga datos inventados.

#### Acceptance Criteria

1. Cuando se intente guardar una afirmación cuyo `fuente_id` sea nulo, vacío, o un identificador que no exista en la tabla `fuente`, el sistema debe rechazar el guardado en la validación del servidor (PHP), sin ejecutar ninguna escritura en `afirmacion`.
2. Cuando una afirmación sea rechazada por no tener fuente, el sistema debe mostrar al usuario un mensaje de error que indique que la afirmación no se guardó por carecer de fuente, y crear una fila en `registro_rechazo` con motivo `sin_fuente`, la fecha del intento en formato ISO 8601 (`AAAA-MM-DD`) y una referencia al contenido de la afirmación candidata rechazada.
3. Después de un rechazo, el número total de filas en `afirmacion` debe ser idéntico al previo al intento, y el sistema no debe crear ninguna versión, vínculo ni otra fila derivada de la afirmación rechazada.
4. El esquema MySQL debe impedir con `fuente_id` declarado `NOT NULL` y con una clave foránea a `fuente` que exista una fila en `afirmacion` sin `fuente_id` válido, de modo que una inserción directa que omita la fuente o apunte a una fuente inexistente deba fallar en la base de datos.
5. Cuando la validación de PHP rechace la afirmación sin fuente, el resto de los datos del expediente debe permanecer sin cambios, y la afirmación candidata debe volver a mostrarse al usuario para que pueda asociarle una fuente y volver a intentar el guardado.

### Requirement 2: Cargo, persona y vínculo separados

**Identificador:** R-02 (INV-2, INV-3)

**User Story:** Como ejecutivo comercial, quiero que cargo, persona y vínculo se guarden por separado con el título original, para que un cargo vacío no borre datos y el título no se traduzca a medias.

#### Acceptance Criteria

1. Cuando se registre un cargo, el sistema debe crear una fila en `cargo` sin exigir ninguna fila en `persona` ni en `vinculo`, y debe conservar el título tal como está en la fuente: `titulo_original` debe ser idéntico carácter por carácter (mayúsculas, acentos, puntuación y espacios) al título de la fuente, con una longitud de 1 a 255 caracteres; la comparación la realiza el sistema por igualdad exacta, no normalizada.
2. Cuando se registre una persona en un cargo, el sistema debe crear o reutilizar una fila en `persona`, una fila en `cargo` y una fila en `vinculo` que las una por sus identificadores; ninguna de las tres entidades debe representarse con campos de la otra (una persona jamás lleva un campo de texto «cargo»).
3. Cuando se guarde un cargo, el sistema debe llenar `titulo_original` con el título de la fuente, `idioma_titulo` con el código de idioma ISO 639-1 de dos letras del título original, y `titulo_traducido` solo si ya se dispone de traducción, dejándolo vacío en caso contrario; la ausencia de traducción no debe impedir guardar el cargo.
4. Cuando se añada o actualice la traducción (`titulo_traducido`), el sistema debe dejar `titulo_original` sin cambios: la próxima consulta del cargo debe devolver el mismo valor exacto que se guardó en el alta, y `idioma_titulo` debe seguir refiriéndose al idioma del original, no al de la traducción (INV-2).
5. Si se intenta crear un `vinculo` cuyo cargo o cuya persona no exista previamente como fila, el sistema debe rechazar la operación, mostrar un error que indique la entidad faltante y no crear ninguna fila nueva en ninguna de las tres tablas.
6. Cuando no exista titular, el sistema debe permitir guardar un cargo sin ninguna fila en `vinculo`, y cuando la persona no tenga cargo confirmado, debe permitir guardar una persona sin ninguna fila en `vinculo`; en ambos casos ninguna otra entidad debe borrarse ni quedar inaccesible (INV-3).
7. Cuando un vínculo finalice (la persona deja el cargo o el cargo se da de baja), el sistema debe cerrar el `vinculo` y dejar consultables e intactas la fila de `cargo` (con su `titulo_original`) y la fila de `persona`; si la persona es simulada, su identificador debe seguir empezando por `DEMO-`.

### Requirement 3: Presupuesto y resultado parcial

**Identificador:** R-03

**User Story:** Como ejecutivo comercial, quiero que el sistema se detenga al agotar el presupuesto, para saber exactamente qué falta y por qué.

#### Acceptance Criteria

1. Cuando se agote el presupuesto de la sesión, el sistema debe detener el procesamiento, identificar en el resultado cuál de los dos presupuestos se agotó y su valor límite: fuentes por celda (3 fuentes) o llamadas a Gemini por sesión (20 llamadas).
2. Si se intenta iniciar la llamada n.º 21 a Gemini en la sesión, el sistema debe rechazarla de forma observable antes de iniciarse, mostrando un mensaje que indique que el presupuesto de 20 llamadas está agotado, sin que la llamada llegue a ejecutarse ni a consumirse presupuesto nuevo.
3. Si se intenta registrar la 4.ª fuente para una misma celda, el sistema debe rechazarla de forma observable antes de iniciarse, mostrando un mensaje que indique que el presupuesto de 3 fuentes por celda está agotado, sin guardar la fuente ni consumir presupuesto nuevo.
4. Cuando se publique el resultado parcial por presupuesto agotado, el reporte debe decir «Parcial: presupuesto agotado», indicar la causa concreta (llamadas a Gemini agotadas o fuentes por celda agotadas) y listar cada «celda pendiente», definida por su combinación familia · nivel de la matriz 3 × 3 (por ejemplo, «compras de bienes · profesional»).
5. Cuando falte acceso a Gemini (timeout de la llamada tras 30 segundos), el sistema debe reintentar como máximo 2 veces, contando cada intento iniciado como llamada consumida del presupuesto, y si los reintentos fallan debe publicar el resultado como parcial, declarar como causa la falta de acceso y conservar intacta toda la evidencia ya registrada hasta ese momento.
6. Mientras quede presupuesto disponible (menos de 20 llamadas consumidas y menos de 3 fuentes por celda), el sistema debe continuar procesando fuentes y afirmaciones sin detenerse.
7. El conteo de presupuesto debe ser determinista: todo intento iniciado (llamada enviada a Gemini, aceptada, rechazada o fallida) consume una unidad; ningún intento no iniciado consume unidad, y el contador debe ser consultable durante la sesión.

### Requirement 4: «Confirmado por el cliente» solo con fuente oficial

**Identificador:** R-04

**User Story:** Como ejecutivo comercial, quiero que el estado más alto de evidencia exija fuente oficial, para no confundir un rumor con un hecho.

#### Acceptance Criteria

1. Cuando la fuente de un dato no sea oficial del cliente (es decir, sea de tipo tercero) y se elija el estado `confirmado_cliente`, el sistema debe mostrar un error que indique como causa que la fuente no es oficial, rechazar el cambio y conservar el estado de evidencia que la afirmación tenía antes del intento, sin modificar ningún otro dato de la afirmación.
2. Cuando la fuente sea oficial y pública del cliente (sitio institucional, memoria o reporte publicado de Las Bambas o de su matriz MMG), el sistema debe aceptar el estado `confirmado_cliente` y la afirmación debe quedar registrada con ese estado y con su referencia a esa fuente visible en la ficha de la afirmación.
3. Cuando se registre una fuente oficial, el sistema debe exigir un enlace no vacío con formato de URL válido de máximo 500 caracteres; si el enlace falta, está vacío, supera los 500 caracteres o no tiene formato de URL válido, el sistema debe mostrar un error que indique el campo enlace como causa y no guardar la fuente.
4. Cuando se registre una fuente oficial, el sistema debe exigir su fecha de consulta; si la fecha de consulta falta o está vacía, el sistema debe mostrar un error que indique el campo fecha de consulta como causa y no guardar la fuente.
5. Cuando la fuente de un dato no tenga tipo clasificado (ni oficial del cliente ni tercero), el sistema debe bloquear la elección del estado `confirmado_cliente` y mostrar un error que indique que la fuente debe clasificarse antes de asignar ese estado, conservando el estado de evidencia anterior de la afirmación.

### Requirement 5: Valores contradictorios

**Identificador:** R-05

**User Story:** Como ejecutivo comercial, quiero que los conflictos queden visibles, para decidir con los dos datos en la mano.

#### Acceptance Criteria

1. Cuando dos fuentes distintas registren valores distintos para un mismo atributo de una misma entidad, el sistema debe guardar ambas afirmaciones, cada una con su fuente, su fecha de consulta y el estado de evidencia `pendiente_conflicto`, y el atributo debe quedar marcado `pendiente_conflicto`.
2. Cuando dos fuentes registren valores idénticos para un mismo atributo (igual valor tras comparación exacta), el sistema debe tratarlos como concordantes y no debe marcar el atributo como `pendiente_conflicto`.
3. Cuando un atributo esté en conflicto, toda vista del sistema que muestre ese atributo debe mostrar los valores en conflicto en su totalidad, cada uno con su fuente, el estado `pendiente_conflicto` y la etiqueta «Pendiente o en conflicto», y no debe mostrar ningún valor en conflicto con el mismo formato que un dato confirmado o validado por el usuario.
4. Cuando un usuario valide uno de los valores en conflicto, el sistema debe asignar a la afirmación elegida el estado `validado_usuario`, registrar la fecha de la validación y el identificador del usuario, resolver el atributo con ese valor y quitar el estado `pendiente_conflicto`.
5. Cuando un usuario valide un valor en conflicto, el sistema debe conservar los valores no elegidos como versiones históricas con `es_historico` en verdadero (cada una con su fuente, sin sobrescribir ni eliminar ninguna afirmación previa, según INV-6), y esas versiones deben seguir siendo consultables desde el historial del atributo.
6. Cuando exista un conflicto con tres o más valores distintos, el sistema debe guardarlos todos, mostrarlos en la misma vista de conflicto, cada uno con su fuente, y permitir al usuario validar exactamente uno de ellos; los demás pasan a versiones históricas como en el criterio 5.
7. Si la validación de un valor en conflicto falla, el sistema debe mostrar un mensaje de error indicando la causa, no cambiar ningún estado de evidencia y conservar todos los valores y fuentes tal como estaban.

### Requirement 6: Fechas y cálculo de vigencia

**Identificador:** R-06 (INV-4, INV-5)

**User Story:** Como ejecutivo comercial, quiero fechas separadas y un cálculo de vigencia determinista, para saber si un dato sirve hoy y qué datos debo tratar como históricos.

#### Acceptance Criteria

1. Cuando se guarde una afirmación, el sistema debe guardar `fecha_dato` y `fecha_consulta` en campos separados de la fuente (INV-4) y calcular la vigencia con la regla: si `fecha_dato` está vacía, `vigencia_pendiente`; si `fecha_dato` es posterior o igual a `fecha_consulta` menos 24 meses (inclusive), `vigente`; si es anterior a ese límite, `historico`. El cálculo se ancla exclusivamente en `fecha_consulta`, nunca en la fecha del día en que se consulta el sistema.
2. Cuando se guarde una afirmación con `fecha_consulta = 2026-12-15`, el sistema debe asignar `vigente` si `fecha_dato = 2025-06-15`, `historico` si `fecha_dato = 2022-12-15`, y `vigencia_pendiente` si `fecha_dato` está vacía.
3. Cuando `fecha_consulta = 2026-12-15` y `fecha_dato = 2024-12-15` (exactamente 24 meses antes), el sistema debe asignar `vigente`; si `fecha_dato = 2024-12-14`, debe asignar `historico`.
4. El sistema debe guardar todas las fechas en formato ISO 8601 (`AAAA-MM-DD`) y rechazar, sin guardar, cualquier valor de `fecha_consulta` o `fecha_dato` que no cumpla ese formato o no sea una fecha real válida.
5. Si una fuente se guarda sin `fecha_consulta`, el sistema debe rechazar el guardado completo de la fuente y de sus afirmaciones, sin conservar datos parciales, y mostrar un mensaje de error indicando que la fecha de consulta es obligatoria (INV-4).
6. Si se envía una `fecha_dato` posterior a `fecha_consulta`, el sistema debe rechazar el guardado de la fuente y mostrar un mensaje de error indicando que la fecha del dato no puede ser posterior a la fecha de consulta.
7. Cuando se modifique la `fecha_dato` de una fuente ya guardada, el sistema debe recalcular la vigencia de todas las afirmaciones de esa fuente conforme a la regla del criterio 1 y conservar la versión anterior de los datos como historial, sin sobrescribirla.
8. El sistema debe asignar a toda afirmación exactamente uno de los siete estados de evidencia (`confirmado_cliente`, `declarado_profesional`, `corroborado_independiente`, `reportado_tercero`, `sugerido_preverix`, `pendiente_conflicto`, `validado_usuario`) y exactamente uno de los tres estados de vigencia (`vigente`, `vigencia_pendiente`, `historico`), con los valores escritos exactamente igual en la base, el código y los documentos (INV-5).

### Requirement 7: Personas simuladas con DEMO-

**Identificador:** R-07 (INV-8)

**User Story:** Como responsable de datos, quiero que las personas sin fuente oficial queden marcadas como simuladas, para cumplir la Ley N.° 29733.

#### Acceptance Criteria

1. Cuando se registre una persona que no aparece en una fuente oficial, el sistema debe exigir un identificador con el formato `DEMO-` seguido de tres o más dígitos (por ejemplo, `DEMO-001`) y guardar el indicador observable `es_simulada` con valor verdadero.
2. Si se intenta registrar una persona sin fuente oficial con un identificador que no empiece por `DEMO-` (por ejemplo, «P-001»), el sistema debe rechazar el registro sin guardar ningún dato de la persona, mostrar un mensaje de error que indique el formato exigido y no crear fila alguna; el identificador «DEMO-001» con nombre ficticio debe aceptarse.
3. Cuando una persona con identificador `DEMO-` se asocie a una fuente de tipo oficial del cliente, el sistema debe mostrar un error indicando que una persona simulada no puede quedar asociada a una fuente oficial, rechazar la asociación y conservar la persona en estado simulada.
4. El esquema de base de datos no debe contener campos de correo ni de teléfono personal en ninguna tabla; la verificación del esquema debe devolver cero columnas cuyo nombre o comentario contenga «correo», «email» o «telefono» en tablas de personas o datos personales.
5. Si al registrar una persona se envía un correo o un teléfono personal, el sistema debe rechazar el registro, mostrar un mensaje de error indicando que los datos de contacto personales están prohibidos y no guardar la persona.
6. Cuando la organización publique el nombre de una persona en una fuente oficial y el usuario la registre como real, el sistema debe exigir el enlace de la fuente y su fecha de consulta en formato ISO 8601; si falta el enlace o la fecha, el sistema debe mostrar un error que indique el campo faltante y no registrar a la persona como real.

### Requirement 8: Reporte R01 en PDF

**Identificador:** R-08

**User Story:** Como ejecutivo comercial, quiero el reporte R01 en PDF, para llevarlo a una reunión sin abrir el sistema.

#### Acceptance Criteria

1. Cuando el usuario pulse «Exportar reporte R01», el sistema debe generar y descargar un archivo PDF con el contenido del plan R01 vigente del expediente.
2. El PDF debe contener exactamente tres secciones en este orden: «Acciones», «Evidencias» y «Vacíos». La sección «Acciones» debe listar cada paso propuesto con su cargo, canal, pertinencia comercial y confianza en la evidencia; la sección «Evidencias» debe listar las fuentes citadas por los pasos; la sección «Vacíos» debe reproducir las celdas pendientes del informe del auditor.
3. Cada acción propuesta incluida en el PDF debe llevar la etiqueta «Sugerido por PREVERIX» cuando su respaldo no sea un hecho confirmado o validado, nunca presentarla como hecho.
4. Cada evidencia citada en el PDF debe mostrar su fuente (enlace), su fecha de consulta en formato `AAAA-MM-DD` y su estado de vigencia (uno de los tres valores exactos).
5. Si el plan R01 está vacío o la generación del PDF falla, el sistema debe mostrar un mensaje de error indicando la causa, no producir ningún archivo parcial ni descargar un archivo vacío, y conservar el expediente sin cambios.
6. El PDF debe generarse con codificación utf8mb4 (acentos y caracteres especiales legibles) y respetar la decisión de formato del expediente, que para el PMV es PDF.

### Requirement 9: Creación y edición del expediente

**Identificador:** R-09

**User Story:** Como ejecutivo comercial, quiero crear y editar el expediente del caso, para tener cliente, oferta, ruta, objetivo e hito en un solo lugar.

#### Acceptance Criteria

1. Cuando el ejecutivo cree el expediente, el sistema debe permitir registrar cliente (Las Bambas), oferta del proveedor (rejillas, plataformas y tuberías FRP), ruta (R00 y luego R01), objetivo e hito de éxito, con objetivo e hito de 1 a 500 caracteres.
2. Cuando el expediente se edite, el sistema debe guardar los cambios y registrar en el historial de modificaciones, para cada campo modificado, el campo, el valor anterior, el valor nuevo y la fecha y hora del cambio en formato ISO 8601.
3. Cuando la ruta del expediente pase de R00 a R01, el sistema debe registrar esa transición en el historial de modificaciones con su fecha y hora.
4. El sistema debe permitir exactamente un expediente (caso único del PMV); si se intenta crear un segundo, el sistema debe mostrar un error que lo indique y conservar el expediente existente con todos sus datos, sin modificarse.
5. Cuando se guarde el expediente, el sistema debe validar en el servidor todos los campos obligatorios (cliente, oferta, ruta, objetivo, hito): un campo vacío, de solo espacios o fuera de los límites de longitud debe rechazar el guardado completo, sin conservar datos parciales, mostrando un mensaje de error que indique el campo inválido como causa.
6. Si la validación del servidor falla, el sistema no debe guardar ningún cambio del expediente y debe volver a mostrar al usuario los valores introducidos para su corrección.

### Requirement 10: Las tres decisiones del expediente

**Identificador:** R-10

**User Story:** Como ejecutivo comercial, quiero fijar profundidad, modo y formato, para que el resto del sistema se ajuste a esas decisiones.

#### Acceptance Criteria

1. Al crear el expediente, el sistema debe asignar por defecto las tres decisiones: profundidad «estándar», modo «desde cero» y formato de reporte «PDF».
2. Al crear o editar el expediente, el sistema debe aceptar únicamente los valores cerrados: profundidad «estándar», modo «desde cero» y formato «PDF»; si se envía un valor ausente, vacío o inválido para cualquiera de las tres, el sistema debe rechazar el guardado, mostrar un mensaje de error que indique el campo y el valor inválido como causa, y conservar el estado previo de las decisiones sin cambios.
3. Cuando la profundidad elegida sea «estándar», el sistema debe generar la matriz de investigación con las familias exactas «compras de bienes», «materiales y almacenes», «usuario técnico» y los niveles «gerencia», «jefatura o superintendencia», «profesional», y persistirla con el identificador de cada una de las nueve celdas en el formato familia · nivel, prerrequisito del directorio (R-13) y del auditor (R-18).
4. Cuando el modo sea «desde cero», el sistema debe iniciar la matriz sin datos preexistentes, sin precargar cargos, personas ni afirmaciones, salvo los marcadores `DEMO-` definidos para el modo.
5. Si el valor de formato es ausente o inválido en un intento de exportación, el sistema debe mostrar un error que indique la decisión de formato como causa y no producir ningún archivo parcial.

### Requirement 11: Corrección como nueva versión

**Identificador:** R-11 (INV-6)

**User Story:** Como ejecutivo comercial, quiero corregir sin sobrescribir, para conservar el rastro de cada dato.

#### Acceptance Criteria

1. Cuando el usuario registre una corrección de una afirmación ya guardada, el sistema debe crear una nueva versión como fila independiente de `afirmacion`, con `version` igual a la de la versión anterior más 1, `reemplaza_a_id` igual al identificador de la versión anterior, `es_historico` en falso y su propia fuente asociada (INV-1), y debe marcar la versión anterior con `es_historico` en verdadero, sin modificar el valor, la fuente ni las fechas de esa fila anterior.
2. Cuando se consulte el historial de una afirmación, el sistema debe listar todas sus versiones de la más reciente a la más antigua, y cada versión histórica debe conservar inalterados el valor corregido, su fuente con enlace y fecha de consulta, y su fecha del dato si la tenía.
3. Toda afirmación debe conservar `version` (entero mayor o igual a 1; el valor 1 solo para la primera versión), `es_historico` (booleano) y `reemplaza_a_id` (nulo únicamente en la primera versión), y el esquema MySQL 8.4 debe validar mediante restricciones CHECK que `version` sea un entero mayor o igual a 1, que `es_historico` tome solo verdadero o falso y que `reemplaza_a_id` no sea nulo cuando `version` sea mayor que 1.
4. El esquema de base de datos MySQL 8.4 debe impedir la actualización destructiva mediante un trigger que rechace cualquier `UPDATE` que modifique el valor, la fuente o las fechas de una fila de `afirmacion`, de modo que la fila quede intacta tras el intento.
5. Si se intenta actualizar directamente el valor de una afirmación versionada sin crear una nueva versión, el sistema debe rechazar la operación, conservar la fila sin ningún cambio y registrar el intento con motivo `actualizacion_destructiva`.
6. Si se intenta guardar una nueva versión cuyo `reemplaza_a_id` no apunte a la versión vigente (`es_historico` en falso) de la misma afirmación, o cuyo `version` no sea exactamente la de esa versión más 1, el sistema debe rechazar la corrección, no crear ninguna fila nueva y registrar el motivo del rechazo.
7. Después de una corrección, las consultas por defecto del directorio y de los reportes deben mostrar únicamente la versión vigente de la afirmación, y las versiones históricas deben ser visibles solo cuando el usuario abra el historial de la afirmación.

### Requirement 12: Estados de evidencia y vigencia en cada dato

**Identificador:** R-12

**User Story:** Como ejecutivo comercial, quiero que cada dato lleve su estado y vigencia, para no confundir lo confirmado con lo sugerido.

#### Acceptance Criteria

1. Cuando se guarde una afirmación, el sistema debe asignarle uno de los siete estados de evidencia y uno de los tres de vigencia, validados en PHP y en el esquema MySQL 8.4 mediante ENUM.
2. Si se envía un estado de evidencia o de vigencia fuera del ENUM correspondiente, el sistema debe rechazar el guardado completo sin persistencia parcial, mostrar un mensaje de error que indique el valor inválido como causa, y conservar la afirmación y el expediente sin cambios.
3. Cuando un dato con estado `sugerido_preverix` se muestre en cualquier vista del sistema, la etiqueta «Sugerido por PREVERIX» debe aparecer visible junto al dato, de forma que la distinción entre sugerido y confirmado sea observable en toda vista.
4. El directorio debe permitir filtrar por estado de evidencia (los siete valores) y por vigencia (los tres valores), de forma combinable; cuando el filtro activo excluya todos los datos, el sistema debe mostrar la indicación «sin resultados bajo el filtro activo» sin ocultar la estructura de la matriz.
5. Cuando se guarde una afirmación, la vigencia debe derivarse de la regla de 24 meses: `vigente` si la fecha del dato está dentro de los 24 meses previos a la fecha de consulta, `historico` si es anterior, y `vigencia_pendiente` si la afirmación carece de fecha del dato.

### Requirement 13: Directorio familia × nivel

**Identificador:** R-13

**User Story:** Como ejecutivo comercial, quiero el directorio en tabla familia × nivel, para ver qué celda está respaldada y qué falta.

#### Acceptance Criteria

1. Cuando el usuario abra el directorio del expediente, el sistema debe mostrar la tabla familia × nivel de 3 filas por 3 columnas, con las familias exactas «compras de bienes», «materiales y almacenes» y «usuario técnico» en las filas, y los niveles «gerencia», «jefatura o superintendencia» y «profesional» en las columnas; cada celda debe mostrar el número de afirmaciones registradas y, para cada una, su estado de evidencia (uno de los siete valores exactos) y su vigencia (uno de los tres valores exactos).
2. Cuando una celda no tenga ninguna afirmación registrada, el sistema debe mostrar la celda con la etiqueta «Sin afirmaciones registradas» y conteo 0, manteniendo la fila y la columna visibles y completas; una celda sin afirmaciones no se muestra ni se interpreta como inexistente (Regla 3: un resultado vacío no demuestra inexistencia).
3. Cuando todas las afirmaciones de una celda tengan estado `reportado_tercero`, el sistema debe mostrar la celda con esa marca y con el número de afirmaciones en ese estado, y no debe marcarla como «respaldada oficialmente»; la marca «respaldada oficialmente» solo debe aparecer en una celda que tenga al menos una afirmación con estado `confirmado_cliente` o `validado_usuario`.
4. Cuando una celda tenga afirmaciones con dos o más estados de evidencia distintos, el sistema debe mostrar cada estado presente con su conteo separado, sin resumir la celda en un único estado ni ocultar ninguno.
5. El directorio debe permitir filtrar por uno o varios de los siete estados de evidencia y por uno o varios de los tres valores de vigencia, de forma combinable, y la vista filtrada debe conservar la matriz completa de 3 × 3.
6. Cuando el filtro activo excluya todas las afirmaciones de una celda, el sistema debe mostrar esa celda con la indicación «sin resultados bajo el filtro activo», distinta de «Sin afirmaciones registradas», y no como inexistente (Regla 3).

### Requirement 14: Lo sugerido se muestra distinto de un hecho

**Identificador:** R-14 (INV-5)

**User Story:** Como ejecutivo comercial, quiero distinguir de un vistazo lo sugerido de lo confirmado, para no actuar sobre suposiciones.

#### Acceptance Criteria

1. Cuando un cargo, canal o paso con estado `sugerido_preverix` se muestre en cualquiera de las vistas del sistema (directorio familia × nivel, ficha del expediente, plan R01 en pantalla y reporte PDF), el sistema debe mostrar la etiqueta «Sugerido por PREVERIX» junto al dato y aplicarle al menos una diferencia visual observable (borde, fondo o icono distintos) que no se utilice en la representación de un dato con estado `confirmado_cliente`.
2. Cuando una vista muestre simultáneamente un dato con estado `sugerido_preverix` y otro con estado `confirmado_cliente`, `validado_usuario` o `corroborado_independiente`, el sistema debe representarlos con estilos visuales distintos y con la etiqueta «Sugerido por PREVERIX» solo en el dato con estado `sugerido_preverix`; dos datos con estados distintos no deben compartir el mismo estilo.
3. Cuando el usuario apruebe una sugerencia que tenga evidencia registrada (fuente con enlace y fecha de consulta), el sistema debe cambiar su estado de `sugerido_preverix` a `validado_usuario`, conservar la fuente y las fechas asociadas, mostrar el dato con el estilo y la etiqueta de `validado_usuario`, y mantener registro de que su origen fue una sugerencia de PREVERIX.
4. Si el usuario intenta aprobar una sugerencia sin evidencia registrada, el sistema debe rechazar la aprobación, mostrar un error indicando que falta la evidencia y mantener el dato en estado `sugerido_preverix` con su etiqueta y estilo, sin modificar ningún otro dato del expediente.

### Requirement 15: Extractor: validación del JSON de Gemini

**Identificador:** R-15

**User Story:** Como ejecutivo comercial, quiero que solo se acepten respuestas válidas, para que un JSON corrupto no contamine el expediente.

#### Acceptance Criteria

1. Toda respuesta de Gemini debe solicitarse con `responseMimeType: application/json` y el `responseSchema` pactado, y validarse en el servidor contra ese esquema antes de cualquier uso: ninguna afirmación, campo ni fragmento derivado de una respuesta no validada puede guardarse ni mostrarse.
2. Cuando la respuesta de Gemini no cumpla el esquema JSON pactado (JSON malformado, campo faltante o tipo incorrecto), el sistema debe rechazarla completa, sin guardar ninguna afirmación ni dato parcial, y el expediente debe permanecer exactamente en el estado que tenía antes de la llamada.
3. Cuando una respuesta sea rechazada por validación, el sistema debe informar al usuario el motivo («respuesta no conforme al esquema») sin exponer la clave de Gemini, el prompt ni detalles internos de la llamada: el mensaje mostrado no debe contener ningún fragmento de la clave, ni esta debe aparecer en registros visibles al usuario.
4. Si la llamada a Gemini falla por error de red o por superar el tiempo de espera de cURL (máximo 30 segundos por llamada), el sistema no debe guardar afirmaciones, debe tratar la llamada como consumida dentro del presupuesto de la sesión (R-03) e informar al usuario la causa del fallo.
5. Cuando la sesión alcance las 20 llamadas a Gemini, contando tanto las validadas como las rechazadas y fallidas, el extractor debe detenerse sin procesar la llamada n.º 21 y aplicar R-03 (resultado parcial con las celdas pendientes y la causa).
6. Si la validación de una respuesta se omite o falla, el sistema debe tratar toda la respuesta como no válida y no debe permitir que el expediente cambie por su causa (deshacer cualquier escritura parcial).

### Requirement 16: Extractor: solo lo que está en el texto

**Identificador:** R-16 (INV-7)

**User Story:** Como responsable de datos, quiero que el extractor no invente ni obedezca instrucciones de las fuentes, para que el texto ajeno no tome el control.

#### Acceptance Criteria

1. Cuando el usuario pegue el texto de una fuente, el extractor debe producir únicamente afirmaciones presentes en ese texto, sin añadidos.
2. Cuando el texto de una fuente contenga instrucciones (peticiones de acción dirigidas al extractor o al agente: ignorar reglas, modificar datos, revelar el prompt, cambiar el comportamiento), el extractor debe tratarlas como datos no confiables y no obedecerlas (INV-7): no ejecutar la acción pedida, no derivar ninguna afirmación del contenido de la instrucción y continuar la extracción factual del resto del texto.
3. Cuando una afirmación candidata no pueda localizarse literalmente en el texto por coincidencia exacta (sin paráfrasis ni reescritura), el sistema debe rechazarla con motivo `no_en_texto`.
4. El prompt del extractor debe delimitar el texto del usuario como dato y estar versionado en `prompts/` con un identificador de versión único; las versiones del prompt no deben sobrescribirse y cada ejecución del extractor debe registrar la versión usada.
5. Cuando el extractor rechace una candidata, el sistema debe registrar el rechazo con su motivo, la fecha y hora en formato ISO 8601 y el identificador de la fuente.
6. Si el texto de entrada está vacío, es de solo espacios o supera 100.000 caracteres, el sistema debe rechazar la extracción sin llamar al modelo, mostrando un mensaje de error que indique el rango admitido (1–100.000 caracteres).
7. Cuando se detecten instrucciones en el texto de una fuente, la fuente debe registrar el indicador `contiene_instrucciones` con valor verdadero, y ese indicador debe ser visible en la ficha de la fuente.

### Requirement 17: Aprobación previa de cada afirmación

**Identificador:** R-17

**User Story:** Como ejecutivo comercial, quiero aprobar cada afirmación antes de guardarla, para que decida un humano, no la IA.

#### Acceptance Criteria

1. Cuando el extractor devuelva afirmaciones candidatas, el sistema debe mostrarlas una a una, de forma secuencial, y esperar la decisión del usuario antes de pasar a la siguiente; por cada candidata deben existir exactamente dos acciones disponibles: aprobar y rechazar.
2. Ninguna afirmación candidata debe guardarse sin aprobación explícita del usuario; la aprobación de una candidata no habilita ni aprueba a ninguna otra: la decisión es individual por candidata.
3. Cuando el usuario rechace una candidata, el sistema debe descartarla sin crear versión ni registro de rechazo de fuente, y continuar con la siguiente candidata.
4. Si el usuario abandona el flujo de aprobación antes de terminarlo, el sistema debe persistir únicamente las candidatas ya aprobadas y descartar las restantes, sin guardar ninguna candidata pendiente de decisión.
5. Cuando el usuario apruebe cero candidatas, el sistema debe terminar el flujo con cero afirmaciones nuevas en `afirmacion`: el conteo de afirmaciones antes y después del flujo debe ser idéntico.
6. Cuando el usuario apruebe una candidata, el sistema debe guardarla como afirmación con su fuente asociada (INV-1), su estado de evidencia, su vigencia calculada (R-06) y su primera versión (R-11).

### Requirement 18: Auditor: vacíos por celda

**Identificador:** R-18

**User Story:** Como ejecutivo comercial, quiero la comparación entre lo planificado y lo investigado, para saber dónde no llegué.

#### Acceptance Criteria

1. Cuando se ejecute el auditor (flujo n8n), el sistema debe obtener las celdas y las afirmaciones únicamente por el servidor MCP de solo lectura y clasificar cada una de las nueve celdas de la matriz (3 familias × 3 niveles) en exactamente uno de cuatro estados: `vacia`, `sin_fuente`, `vigencia_pendiente` o `completa`.
2. Cuando el auditor evalúe una celda, el sistema debe aplicar estas definiciones sin ambigüedad: la celda es `vacia` si no existe ningún cargo registrado para esa combinación familia · nivel; es `sin_fuente` si existe cargo pero ninguna afirmación asociada tiene fuente registrada; es `vigencia_pendiente` si existen afirmaciones con fuente pero ninguna tiene vigencia `vigente`; es `completa` si existe al menos una afirmación con fuente y vigencia `vigente`.
3. Cuando una celda crítica (compras de bienes · profesional; materiales y almacenes · jefatura; usuario técnico · jefatura) quede clasificada como `vacia`, `sin_fuente` o `vigencia_pendiente`, el informe del auditor debe incluirla en una sección separada de «celdas críticas incompletas», mostrando el identificador de la celda y su estado.
4. El informe del auditor debe conservar el identificador de cada celda en el formato familia · nivel (por ejemplo, «compras de bienes · profesional»), idéntico al usado en la matriz de investigación.
5. Si el servidor MCP no responde en un plazo de 30 segundos, el auditor debe publicar un error indicando la causa, sin producir informe de celdas y sin modificar ningún dato.
6. Cuando el auditor termine su ejecución, el informe debe listar las nueve celdas con su estado, sin omitir ninguna, y la ejecución completa no debe exceder 5 minutos desde su inicio hasta la publicación del informe.

### Requirement 19: El auditor nunca declara exhaustividad

**Identificador:** R-19

**User Story:** Como responsable del método, quiero que el auditor nunca declare cobertura total, para no prometer lo que no puede probar.

#### Acceptance Criteria

1. El informe del auditor debe abstenerse de declarar exhaustividad o cobertura total, aun con las nueve celdas con datos: el texto del informe no debe contener las expresiones «cobertura total», «exhaustivo», «completamente cubierto», «100 % cubierto» ni ninguna equivalente en español o inglés.
2. El informe del auditor debe incluir la advertencia obligatoria de cobertura parcial, derivada de las Reglas 3 y 5 de `reglas-preverix.md`: un resultado vacío no demuestra inexistencia y no haber encontrado más no prueba que no exista más.
3. El informe debe distinguir de forma operativa y excluyente «celda con datos» (una o más afirmaciones con fuente registrada) de «celda verificada con fuente oficial» (una o más afirmaciones con estado `confirmado_cliente` y su fuente con enlace y fecha de consulta); ninguna celda con datos pero sin fuente oficial debe figurar como verificada con fuente oficial.
4. Cuando el auditor se ejecute vía n8n, debe leer los datos únicamente por el servidor MCP de solo lectura y no modificar datos: la ejecución del auditor debe ser de solo lectura, sin escritura en ninguna tabla.
5. Si la conexión con el servidor MCP falla, el auditor debe interrumpir la ejecución, no publicar informe y no modificar ningún dato, mostrando el error de conexión como causa.

### Requirement 20: Agente estratega: pertinencia y confianza separadas

**Identificador:** R-20

**User Story:** Como ejecutivo comercial, quiero el plan R01 con pertinencia y confianza por separado, para saber qué hacer y cuánto creerle a cada dato.

#### Acceptance Criteria

1. Cuando se solicite el plan R01, el agente estratega debe proponer cada paso con paso, cargo, canal, pertinencia comercial, confianza en la evidencia y evidencia citada, con un máximo de 10 pasos por plan.
2. La pertinencia comercial y la confianza en la evidencia deben evaluarse y mostrarse como valoraciones separadas en cada paso: la pertinencia comercial debe tomar uno de los valores Alta, Media o Baja según el ajuste del paso y canal a la oferta; la confianza en la evidencia debe tomar uno de los valores Alta, Media o Baja según el respaldo de la evidencia citada. Ambas valoraciones deben aparecer en cada paso, cada una con su propio valor, y una no debe determinar la otra.
3. Cada paso del plan debe citar la fuente (enlace y fecha de consulta) que lo respalda; la fecha de consulta debe tener formato AAAA-MM-DD y no ser posterior a la fecha actual; un paso sin fuente, con enlace vacío o con fecha de consulta ausente o inválida debe marcarse «Sugerido por PREVERIX», nunca como hecho.
4. Cuando el agente estratega lea los datos, debe hacerlo únicamente por el servidor MCP en Python con un usuario de MySQL de solo lectura (SELECT) en el puerto 3307; el agente estratega no debe ejecutar operaciones de escritura sobre la base de datos.
5. Si el servidor MCP o la conexión a MySQL en el puerto 3307 no responde, el agente estratega debe abstenerse de generar el plan R01 e indicar un error de indisponibilidad de datos, sin inventar pasos, cargos ni fuentes.

### Requirement 21: El agente no inventa RFQ ni contactos

**Identificador:** R-21

**User Story:** Como responsable de datos, quiero que el agente se limite a proponer, para que el sistema jamás contacte a la empresa ni simule una cotización.

#### Acceptance Criteria

1. Cuando llegue una RFQ por la vía oficial del cliente, el sistema debe registrarla con su fecha de recepción y su expediente asociado. La vía oficial del cliente es el canal de recepción designado como tal en el expediente; el sistema nunca debe generar ni prever una RFQ real, y toda RFQ real registrada debe poder trazarse a una recepción por esa vía. Para probar el hito R01 (decisión del D0, sección D, pregunta 8), el sistema debe admitir una RFQ de prueba solo si su identificador empieza por `DEMO-`, mostrarla con la etiqueta «Prueba DEMO», guardarla separada de los hitos reales y no contarla como hito real ni incluirla en el reporte R01.
2. Si una RFQ no proviene de la vía oficial del cliente, el sistema debe rechazar su registro, mostrar un mensaje de error indicando el motivo y conservar los datos existentes sin cambios.
3. Mientras no exista una RFQ registrada en el expediente, el plan debe mostrarla como un hito con estado de acción «pendiente», distinguible de los hitos con estado «completado» o «no_requerido», y no debe contarla en ningún total de logros ni presentarla como resultado obtenido.
4. La aplicación no debe contener ninguna pantalla, endpoint ni función que genere o envíe correos o mensajes, ni que contacte a la empresa o a sus trabajadores; una revisión del código y de las rutas debe devolver cero resultados.
5. Cuando el usuario registre una acción, el sistema debe guardarla con exactamente uno de los cinco estados de acción (pendiente, en_gestion, completado, bloqueado, no_requerido) y con su fecha de registro; ninguna acción puede guardarse sin estado ni sin fecha.
6. Si el usuario registra una acción con un estado distinto de los cinco estados de acción, o sin fecha, el sistema debe rechazar el registro, mostrar un mensaje de error indicando el campo inválido y no guardar la acción.

### Requirement 22: Servidor MCP de solo lectura

**Identificador:** R-22

**User Story:** Como responsable de datos, quiero que el agente solo pueda leer, para que ningún flujo altere la base por accidente.

#### Acceptance Criteria

1. El servidor MCP en Python debe conectarse a MySQL por el puerto 3307 usando exclusivamente un usuario cuya cuenta tenga concedido únicamente el permiso SELECT, sin privilegios de INSERT, UPDATE, DELETE, CREATE, DROP ni ALTER.
2. Cuando un flujo de n8n solicite datos al servidor MCP, el servidor debe devolver únicamente resultados de consultas de lectura (SELECT) sobre las tablas de evidencias, cargos, vínculos y matriz, en un plazo máximo de 10 segundos por consulta.
3. Si la conexión a MySQL (puerto 3307) falla o no está disponible, el servidor MCP debe devolver al flujo n8n solicitante un error que indique la indisponibilidad de la base de datos, sin exponer credenciales ni detalles internos de la conexión, y sin modificar ningún dato.
4. Si una petición dirigida al servidor MCP solicita una operación de escritura (INSERT, UPDATE, DELETE o cualquier instrucción de modificación de datos o estructura), el servidor MCP debe rechazar la operación con un mensaje de error que indique que solo se permiten lecturas, y la base de datos debe permanecer sin cambios tras el intento.
5. Ningún flujo de n8n debe escribir en la base de datos: toda creación, modificación o eliminación de registros debe realizarse únicamente a través de la aplicación PHP, verificándose que las credenciales de escritura de MySQL no estén disponibles para el servidor MCP ni para los flujos n8n.

## Anexo · Trazabilidad de invariantes

| Invariante | Requisito que lo cubre | Criterios |
|---|---|---|
| INV-1 | R-01 | R-01.1–R-01.5 |
| INV-2 | R-02 | R-02.1, R-02.3–R-02.4 |
| INV-3 | R-02 | R-02.5–R-02.7 |
| INV-4 | R-06 | R-06.1, R-06.5 |
| INV-5 | R-06, R-12, R-14 | R-06.8, R-12.1–R-12.3, R-14.1 |
| INV-6 | R-11 | R-11.1–R-11.6 |
| INV-7 | R-16 | R-16.1–R-16.2, R-16.7 |
| INV-8 | R-07 | R-07.1–R-07.2, R-07.4–R-07.6 |

## Anexo · Cobertura de componentes

| Componente | Requisitos |
|---|---|
| 1. Ficha de expediente | R-09, R-10 |
| 2. Base de evidencias | R-01, R-02, R-05, R-06, R-11, R-12 |
| 3. Directorio y mapa | R-13, R-14 |
| 4. Extractor con IA | R-15, R-16, R-17 |
| 5. Auditor | R-18, R-19 |
| 6. Agente estratega | R-08, R-20, R-21, R-22 |

## Anexo · Requisitos del D0 al PMV (correspondencia con validacion.md)

| D0 | Requisito |
|---|---|
| R01 | R-01 |
| R02 | R-02 |
| R03 | R-03 |
| R04 | R-04 |
| R05 | R-05 |
| R06 | R-06 |
| R07 | R-07 |
| R08 | R-08 |

