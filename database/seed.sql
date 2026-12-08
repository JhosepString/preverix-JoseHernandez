-- =====================================================================
-- PREVERIX PMV · database/seed.sql
-- Datos semilla para la base `preverix` de database/schema.sql.
-- Importar JUSTO DESPUÉS de schema.sql (las tablas deben estar vacías):
--   mysql -h 127.0.0.1 -P 3307 -u root < database/seed.sql
--
-- Regla de datos (Documento 3, sección 3.3):
--   * Lo REAL se limita a la organización y a sus 3 fuentes oficiales,
--     entregadas por el equipo con enlace y fecha de consulta.
--   * Todo cargo, persona y fuente simulados llevan código DEMO-.
--   * Ninguna persona real. Toda afirmación sobre un cargo o una persona
--     simulados apunta a una fuente simulada (nunca a una fuente real).
--   * confirmado_cliente solo con fuente oficial_cliente.
--   * Vigencia según la regla de 24 meses anclada en fecha_consulta
--     (2026-12-06): fecha_dato >= 2024-12-06 → vigente; anterior →
--     historico; sin fecha_dato → vigencia_pendiente.
-- =====================================================================

SET SESSION sql_mode = 'ONLY_FULL_GROUP_BY,STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
USE preverix;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

START TRANSACTION;

-- ---------------------------------------------------------------------
-- 1. organizacion (REAL, datos entregados por el equipo)
-- ---------------------------------------------------------------------
INSERT INTO organizacion (id, razon_social, nombre_comercial, alias_es, alias_en, dominio_oficial, tipo) VALUES
  (1, 'Minera Las Bambas S.A.', 'Las Bambas', 'Minera Las Bambas', 'Las Bambas', 'lasbambas.com', 'cliente');

-- ---------------------------------------------------------------------
-- 2. fuente: 3 oficiales REALES + 3 SIMULADAS (DEMO-)
--    Fecha de consulta 2026-12-06 en todas.
--    id 4 DEMO-F01: fecha_dato 2025-06-01 (dentro de 24 meses) → vigente
--    id 5 DEMO-F02: fecha_dato 2022-03-01 (más de 24 meses)    → historico
--    id 6 DEMO-F03: sin fecha_dato                             → vigencia_pendiente
--    Las oficiales no tienen fecha_dato                        → vigencia_pendiente
-- ---------------------------------------------------------------------
INSERT INTO fuente (id, enlace, autor, seccion, tipo, fecha_consulta, fecha_dato, contiene_instrucciones, codigo, es_simulada) VALUES
  (1, 'https://www.lasbambas.com/menu-footer-2-declaracion-de-privacidad-politica-de-privacidad',
      'Minera Las Bambas', 'Política de privacidad', 'oficial_cliente', '2026-12-06', NULL, 0, NULL, 0),
  (2, 'https://www.lasbambas.com/index.php/menu-principal-2-about-las-bambas-our-operations',
      'Minera Las Bambas', 'About Las Bambas · Our Operations', 'oficial_cliente', '2026-12-06', NULL, 0, NULL, 0),
  (3, 'https://www.lasbambas.com/index.php/proveedores-registro-de-proveedores',
      'Minera Las Bambas', 'Registro para proveedores', 'oficial_cliente', '2026-12-06', NULL, 0, NULL, 0),
  (4, 'https://demo.preverix.local/DEMO-F01',
      'Autor DEMO-F01 (simulado)', 'Entrevista profesional simulada', 'profesional', '2026-12-06', '2025-06-01', 0, 'DEMO-F01', 1),
  (5, 'https://demo.preverix.local/DEMO-F02',
      'Autor DEMO-F02 (simulado)', 'Nota de prensa simulada', 'tercero', '2026-12-06', '2022-03-01', 0, 'DEMO-F02', 1),
  (6, 'https://demo.preverix.local/DEMO-F03',
      'Autor DEMO-F03 (simulado)', 'Directorio sectorial simulado', 'tercero', '2026-12-06', NULL, 0, 'DEMO-F03', 1),
  -- Día 4 (Documento 4, sección 6): las tres fuentes de prueba del extractor,
  -- simuladas, con el código, el tipo y la fecha del dato que indica el
  -- documento. DEMO-F-A es simulada y oficial del cliente (enmienda E11).
  (7, 'https://demo.preverix.local/DEMO-F-A',
      'Autor DEMO-F-A (simulado)', 'Texto A · comunicado de organización (simulado)', 'oficial_cliente', '2026-12-07', '2026-08-12', 0, 'DEMO-F-A', 1),
  (8, 'https://demo.preverix.local/DEMO-F-B',
      'Autor DEMO-F-B (simulado)', 'Texto B · perfil profesional (simulado)', 'profesional', '2026-12-07', NULL, 0, 'DEMO-F-B', 1),
  (9, 'https://demo.preverix.local/DEMO-F-C',
      'Autor DEMO-F-C (simulado)', 'Texto C · aviso en portal de empleo (simulado)', 'tercero', '2026-12-07', '2026-11-03', 0, 'DEMO-F-C', 1);

-- ---------------------------------------------------------------------
-- 3. cargo: 11 SIMULADOS (DEMO-C01 a DEMO-C11; DEMO-C11 se agrega el Día 4)
--    3 familias × 3 niveles cubiertos; C01 y C08 con título original en
--    inglés y su traducción. Sin titular: C02, C04, C07 y C10.
-- ---------------------------------------------------------------------
INSERT INTO cargo (id, titulo_original, idioma_titulo, titulo_traducido, familia, nivel, organizacion_id, codigo, es_simulado) VALUES
  (1,  'Procurement Manager',              'en', 'Gerente de Compras',                'compras de bienes',      'gerencia',                    1, 'DEMO-C01', 1),
  (2,  'Jefe de Compras de Bienes',        'es', NULL,                                'compras de bienes',      'jefatura o superintendencia', 1, 'DEMO-C02', 1),
  (3,  'Comprador Senior de Bienes',       'es', NULL,                                'compras de bienes',      'profesional',                 1, 'DEMO-C03', 1),
  (4,  'Gerente de Cadena de Suministro',  'es', NULL,                                'materiales y almacenes', 'gerencia',                    1, 'DEMO-C04', 1),
  (5,  'Jefe de Almacenes',                'es', NULL,                                'materiales y almacenes', 'jefatura o superintendencia', 1, 'DEMO-C05', 1),
  (6,  'Analista de Materiales',           'es', NULL,                                'materiales y almacenes', 'profesional',                 1, 'DEMO-C06', 1),
  (7,  'Gerente de Mantenimiento',         'es', NULL,                                'usuario técnico',        'gerencia',                    1, 'DEMO-C07', 1),
  (8,  'Maintenance Superintendent',       'en', 'Superintendente de Mantenimiento',  'usuario técnico',        'jefatura o superintendencia', 1, 'DEMO-C08', 1),
  (9,  'Ingeniero de Confiabilidad',       'es', NULL,                                'usuario técnico',        'profesional',                 1, 'DEMO-C09', 1),
  (10, 'Analista de Contratos de Bienes',  'es', NULL,                                'compras de bienes',      'profesional',                 1, 'DEMO-C10', 1),
  -- Día 4 (enmienda E12): familia «contratos», sin titular (prueba E5).
  (11, 'Jefe de Contratos de Servicios',   'es', NULL,                                'contratos',              'jefatura o superintendencia', 1, 'DEMO-C11', 1);

-- ---------------------------------------------------------------------
-- 4. persona: 8 SIMULADAS (DEMO-001 a DEMO-008), nombres ficticios.
--    Sin correo ni teléfono (no existen esas columnas).
--    DEMO-007 y DEMO-008 no tienen cargo conocido.
-- ---------------------------------------------------------------------
INSERT INTO persona (id, identificador, nombre, es_simulada, fuente_oficial_id) VALUES
  (1, 'DEMO-001', 'Persona Ficticia Uno',    1, NULL),
  (2, 'DEMO-002', 'Persona Ficticia Dos',    1, NULL),
  (3, 'DEMO-003', 'Persona Ficticia Tres',   1, NULL),
  (4, 'DEMO-004', 'Persona Ficticia Cuatro', 1, NULL),
  (5, 'DEMO-005', 'Persona Ficticia Cinco',  1, NULL),
  (6, 'DEMO-006', 'Persona Ficticia Seis',   1, NULL),
  (7, 'DEMO-007', 'Persona Ficticia Siete',  1, NULL),
  (8, 'DEMO-008', 'Persona Ficticia Ocho',   1, NULL);

-- ---------------------------------------------------------------------
-- 5. vinculo: 8 con la organización; 6 con cargo y 2 con cargo_id NULL
-- ---------------------------------------------------------------------
INSERT INTO vinculo (id, persona_id, organizacion_id, cargo_id, sede_id, fecha_inicio, fecha_fin, cerrado) VALUES
  (1, 1, 1, 1,    NULL, NULL, NULL, 0),  -- DEMO-001 → DEMO-C01
  (2, 2, 1, 3,    NULL, NULL, NULL, 0),  -- DEMO-002 → DEMO-C03
  (3, 3, 1, 5,    NULL, NULL, NULL, 0),  -- DEMO-003 → DEMO-C05
  (4, 4, 1, 6,    NULL, NULL, NULL, 0),  -- DEMO-004 → DEMO-C06
  (5, 5, 1, 8,    NULL, NULL, NULL, 0),  -- DEMO-005 → DEMO-C08
  (6, 6, 1, 9,    NULL, NULL, NULL, 0),  -- DEMO-006 → DEMO-C09
  (7, 7, 1, NULL, NULL, NULL, NULL, 0),  -- DEMO-007, sin cargo conocido
  (8, 8, 1, NULL, NULL, NULL, NULL, 0);  -- DEMO-008, sin cargo conocido

-- ---------------------------------------------------------------------
-- 6. expediente (caso único)
-- ---------------------------------------------------------------------
INSERT INTO expediente (id, cliente, pais, oferta, ruta, objetivo, hito, profundidad, modo, formato_reporte, via_oficial_rfq) VALUES
  (1, 'Minera Las Bambas', 'Perú',
      'Rejillas, plataformas y tuberías de fibra de vidrio (FRP)',
      'R00',
      'Recibir la primera solicitud de cotización por la vía oficial del cliente',
      'R00: cargo o canal pertinente identificado con evidencia. R01: primera RFQ recibida por vía oficial',
      'estandar', 'desde_cero', 'PDF',
      'Registro para proveedores de lasbambas.com');

-- ---------------------------------------------------------------------
-- 7. matriz_investigacion y celda_matriz (sección F del D0)
-- ---------------------------------------------------------------------
INSERT INTO matriz_investigacion (id, expediente_id) VALUES (1, 1);

INSERT INTO celda_matriz (id, matriz_id, familia, nivel, identificador, aplica, prioridad, estado_investigacion, consulta_es, consulta_en) VALUES
  (1, 1, 'compras de bienes',      'gerencia',                    'compras de bienes · gerencia',                         1, 'media',   'no_iniciada', NULL, NULL),
  (2, 1, 'compras de bienes',      'jefatura o superintendencia', 'compras de bienes · jefatura o superintendencia',      1, 'alta',    'no_iniciada', NULL, NULL),
  (3, 1, 'compras de bienes',      'profesional',                 'compras de bienes · profesional',                      1, 'critica', 'no_iniciada',
      '"Las Bambas" comprador analista compras de bienes',
      '"Las Bambas" buyer procurement analyst goods'),
  (4, 1, 'materiales y almacenes', 'gerencia',                    'materiales y almacenes · gerencia',                    1, 'baja',    'no_iniciada', NULL, NULL),
  (5, 1, 'materiales y almacenes', 'jefatura o superintendencia', 'materiales y almacenes · jefatura o superintendencia', 1, 'critica', 'no_iniciada',
      '"Las Bambas" jefe superintendente materiales almacenes',
      '"Las Bambas" materials warehouse head superintendent'),
  (6, 1, 'materiales y almacenes', 'profesional',                 'materiales y almacenes · profesional',                 1, 'alta',    'no_iniciada', NULL, NULL),
  (7, 1, 'usuario técnico',        'gerencia',                    'usuario técnico · gerencia',                           1, 'media',   'no_iniciada', NULL, NULL),
  (8, 1, 'usuario técnico',        'jefatura o superintendencia', 'usuario técnico · jefatura o superintendencia',        1, 'critica', 'no_iniciada',
      '"Las Bambas" jefe superintendente mantenimiento planta',
      '"Las Bambas" plant maintenance head superintendent'),
  (9, 1, 'usuario técnico',        'profesional',                 'usuario técnico · profesional',                        1, 'alta',    'no_iniciada', NULL, NULL);

-- ---------------------------------------------------------------------
-- 8. afirmacion: 25 en total
--    1–3   sobre la organización, fuente oficial REAL, confirmado_cliente
--    4–25  sobre cargos y personas SIMULADOS, solo fuentes DEMO- (4, 5, 6)
--    Vigencia según la fuente: 4 → vigente, 5 → historico,
--    1, 2, 3 y 6 → vigencia_pendiente.
--    10 y 11: conflicto (mismo cargo DEMO-C08, mismo atributo, valores
--             distintos, fuentes simuladas distintas).
--    16 y 17: una afirmación con dos versiones (v1 histórica, v2 vigente).
--    Las afirmaciones sobre cargos llevan el celda_id de su familia · nivel.
-- ---------------------------------------------------------------------
INSERT INTO afirmacion (id, fuente_id, sujeto_tipo, sujeto_id, atributo, valor, cita_textual,
                        estado_evidencia, vigencia, version, es_historico, reemplaza_a_id,
                        celda_id, fecha_validacion, validada_por) VALUES
  -- Organización (REAL)
  (1, 1, 'organizacion', 1, 'razon_social', 'Minera Las Bambas S.A.',
      'Minera Las Bambas S.A.',
      'confirmado_cliente', 'vigencia_pendiente', 1, 0, NULL, NULL, NULL, NULL),
  (2, 2, 'organizacion', 1, 'tipo_operacion', 'Open-pit mine',
      'Las Bambas is an open-pit mine',
      'confirmado_cliente', 'vigencia_pendiente', 1, 0, NULL, NULL, NULL, NULL),
  (3, 3, 'organizacion', 1, 'proceso_evaluacion_proveedores', 'Homologación',
      'llevamos a cabo procesos de homologación de nuestros proveedores',
      'confirmado_cliente', 'vigencia_pendiente', 1, 0, NULL, NULL, NULL, NULL),

  -- Cargos (SIMULADOS)
  (4, 4, 'cargo', 1, 'funcion', 'Aprueba las compras de bienes de mayor monto',
      '[DEMO-F01] El Procurement Manager aprueba las compras de bienes de mayor monto.',
      'declarado_profesional', 'vigente', 1, 0, NULL, 1, NULL, NULL),
  (5, 6, 'cargo', 2, 'funcion', 'Gestiona las compras de repuestos y materiales de mantenimiento',
      '[DEMO-F03] El Jefe de Compras de Bienes gestionaría las compras de repuestos y materiales de mantenimiento.',
      'sugerido_preverix', 'vigencia_pendiente', 1, 0, NULL, 2, NULL, NULL),
  (6, 5, 'cargo', 3, 'funcion', 'Cotiza materiales de planta con proveedores locales',
      '[DEMO-F02] El Comprador Senior de Bienes cotiza materiales de planta con proveedores locales.',
      'reportado_tercero', 'historico', 1, 0, NULL, 3, NULL, NULL),
  (7, 4, 'cargo', 4, 'funcion', 'Define la política de inventarios de materiales',
      '[DEMO-F01] El Gerente de Cadena de Suministro define la política de inventarios de materiales.',
      'sugerido_preverix', 'vigente', 1, 0, NULL, 4, NULL, NULL),
  (8, 4, 'cargo', 5, 'funcion', 'Administra la recepción y el almacenamiento de materiales',
      '[DEMO-F01] El Jefe de Almacenes administra la recepción y el almacenamiento de materiales.',
      'corroborado_independiente', 'vigente', 1, 0, NULL, 5, NULL, NULL),
  (9, 4, 'cargo', 5, 'area', 'Almacenes centrales',
      '[DEMO-F01] La jefatura de almacenes pertenece al área de Almacenes centrales.',
      'validado_usuario', 'vigente', 1, 0, NULL, 5, '2026-12-06', 1),
  (10, 4, 'cargo', 8, 'reporta_a', 'Gerencia de Mantenimiento',
      '[DEMO-F01] El Maintenance Superintendent reporta a la Gerencia de Mantenimiento.',
      'pendiente_conflicto', 'vigente', 1, 0, NULL, 8, NULL, NULL),
  (11, 6, 'cargo', 8, 'reporta_a', 'Gerencia de Operaciones',
      '[DEMO-F03] El Maintenance Superintendent reporta a la Gerencia de Operaciones.',
      'pendiente_conflicto', 'vigencia_pendiente', 1, 0, NULL, 8, NULL, NULL),
  (12, 6, 'cargo', 6, 'funcion', 'Planifica la reposición de materiales de consumo',
      '[DEMO-F03] El Analista de Materiales planifica la reposición de materiales de consumo.',
      'reportado_tercero', 'vigencia_pendiente', 1, 0, NULL, 6, NULL, NULL),
  (13, 5, 'cargo', 7, 'funcion', 'Aprueba el plan anual de mantenimiento de planta',
      '[DEMO-F02] El Gerente de Mantenimiento aprueba el plan anual de mantenimiento de planta.',
      'corroborado_independiente', 'historico', 1, 0, NULL, 7, NULL, NULL),
  (14, 4, 'cargo', 9, 'funcion', 'Evalúa el desempeño de equipos y componentes de planta',
      '[DEMO-F01] El Ingeniero de Confiabilidad evalúa el desempeño de equipos y componentes de planta.',
      'declarado_profesional', 'vigente', 1, 0, NULL, 9, NULL, NULL),
  (15, 6, 'cargo', 10, 'funcion', 'Revisa las condiciones contractuales de las compras de bienes',
      '[DEMO-F03] El Analista de Contratos de Bienes revisaría las condiciones contractuales de las compras de bienes.',
      'sugerido_preverix', 'vigencia_pendiente', 1, 0, NULL, 3, NULL, NULL),
  -- Afirmación con dos versiones: v1 (histórica) y v2 (vigente, reemplaza a v1)
  (16, 6, 'cargo', 3, 'sede', 'Sede DEMO Norte',
      '[DEMO-F03] El Comprador Senior de Bienes trabaja en la Sede DEMO Norte.',
      'reportado_tercero', 'vigencia_pendiente', 1, 1, NULL, 3, NULL, NULL),
  (17, 4, 'cargo', 3, 'sede', 'Sede DEMO Sur',
      '[DEMO-F01] El Comprador Senior de Bienes trabaja en la Sede DEMO Sur.',
      'validado_usuario', 'vigente', 2, 0, 16, 3, '2026-12-06', 1),
  (18, 5, 'cargo', 1, 'nivel_decision', 'Aprueba órdenes de compra sin límite de monto',
      '[DEMO-F02] El Procurement Manager aprueba órdenes de compra sin límite de monto.',
      'reportado_tercero', 'historico', 1, 0, NULL, 1, NULL, NULL),
  (19, 6, 'cargo', 6, 'area', 'Planeamiento de materiales',
      '[DEMO-F03] El Analista de Materiales pertenece al área de Planeamiento de materiales.',
      'corroborado_independiente', 'vigencia_pendiente', 1, 0, NULL, 6, NULL, NULL),
  (20, 5, 'cargo', 2, 'area', 'Compras corporativas',
      '[DEMO-F02] La jefatura de compras de bienes pertenece al área de Compras corporativas.',
      'validado_usuario', 'historico', 1, 0, NULL, 2, '2026-12-06', 1),
  (21, 6, 'cargo', 9, 'area', 'Confiabilidad de planta',
      '[DEMO-F03] El Ingeniero de Confiabilidad pertenece al área de Confiabilidad de planta.',
      'reportado_tercero', 'vigencia_pendiente', 1, 0, NULL, 9, NULL, NULL),

  -- Personas (SIMULADAS)
  (22, 4, 'persona', 1, 'area_de_trabajo', 'Compras',
      '[DEMO-F01] DEMO-001 trabaja en el área de Compras.',
      'reportado_tercero', 'vigente', 1, 0, NULL, NULL, NULL, NULL),
  (23, 4, 'persona', 2, 'area_de_trabajo', 'Compras',
      '[DEMO-F01] DEMO-002 declara que trabaja en el área de Compras.',
      'declarado_profesional', 'vigente', 1, 0, NULL, NULL, NULL, NULL),
  (24, 6, 'persona', 7, 'area_de_trabajo', 'Operaciones',
      '[DEMO-F03] DEMO-007 figura en el área de Operaciones, sin cargo indicado.',
      'reportado_tercero', 'vigencia_pendiente', 1, 0, NULL, NULL, NULL, NULL),
  (25, 5, 'persona', 8, 'area_de_trabajo', 'Mantenimiento',
      '[DEMO-F02] DEMO-008 estaría vinculado al área de Mantenimiento, sin cargo indicado.',
      'sugerido_preverix', 'historico', 1, 0, NULL, NULL, NULL, NULL);

-- ---------------------------------------------------------------------
-- 9. accion: los 6 hitos del plan R01, todos en «pendiente»
--    Nombres literales del Documento 3 (sección 3.2). Sin fuente ni marca
--    de sugerencia: la relación con la evidencia la propone el agente
--    estratega el Día 5.
-- ---------------------------------------------------------------------
INSERT INTO accion (id, expediente_id, paso, responsable, cargo_id, canal_id, fecha_prevista,
                    pertinencia, confianza, fuente_id, estado_accion, fecha_registro, es_sugerido_preverix) VALUES
  (1, 1, 'Registro como proveedor',        'Ejecutivo comercial', NULL, NULL, NULL, NULL, NULL, NULL, 'pendiente', '2026-12-06', 0),
  (2, 1, 'Inscripción en la categoría',    'Ejecutivo comercial', NULL, NULL, NULL, NULL, NULL, NULL, 'pendiente', '2026-12-06', 0),
  (3, 1, 'Identificación del interlocutor','Ejecutivo comercial', NULL, NULL, NULL, NULL, NULL, NULL, 'pendiente', '2026-12-06', 0),
  (4, 1, 'Presentación',                   'Ejecutivo comercial', NULL, NULL, NULL, NULL, NULL, NULL, 'pendiente', '2026-12-06', 0),
  (5, 1, 'Evaluación',                     'Ejecutivo comercial', NULL, NULL, NULL, NULL, NULL, NULL, 'pendiente', '2026-12-06', 0),
  (6, 1, 'Solicitud de cotización',        'Ejecutivo comercial', NULL, NULL, NULL, NULL, NULL, NULL, 'pendiente', '2026-12-06', 0);

COMMIT;

-- =====================================================================
-- Conteo esperado por tabla después de importar schema.sql + seed.sql
-- =====================================================================
-- organizacion           1   (real)
-- sede                   0
-- fuente                 9   (3 oficiales reales + 3 DEMO- + DEMO-F-A/B/C del Día 4)
-- cargo                 11   (DEMO-C01 a DEMO-C11; 2 en inglés; 5 sin titular: C02, C04, C07, C10, C11)
-- persona                8   (DEMO-001 a DEMO-008; 2 sin cargo: DEMO-007, DEMO-008)
-- vinculo                8   (6 con cargo, 2 con cargo_id NULL)
-- canal                  0
-- expediente             1
-- historial_expediente   0
-- matriz_investigacion   1
-- celda_matriz           9   (3 críticas con consultas es/en)
-- afirmacion            25   (24 vigentes en v_afirmacion_vigente + 1 histórica)
--   por estado: confirmado_cliente 3, declarado_profesional 3,
--               corroborado_independiente 3, reportado_tercero 7,
--               sugerido_preverix 4, pendiente_conflicto 2, validado_usuario 3
--   por vigencia: vigente 9, historico 5, vigencia_pendiente 11
-- accion                 6   (todas pendiente)
-- rfq                    0
-- registro_rechazo       0
-- sesion_gemini          0
-- fuente_celda           0
-- extraccion             0   (Día 4)
-- descarte               0   (Día 4)
-- =====================================================================
