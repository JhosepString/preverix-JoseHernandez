-- =====================================================================
-- PREVERIX PMV · database/schema.sql
-- MySQL 8.4 · utf8mb4 / utf8mb4_unicode_ci · InnoDB
-- Fuente: .kiro/specs/preverix-pmv/design.md (17 tablas + 2 del Día 4, enmiendas E1–E16)
--         docs/adr/ADR-002-historial-sin-sobrescritura.md (trigger INV-6)
--
-- Los invariantes se cumplen EN LA BASE (Documento 3, sección 3.1);
-- la aplicación PHP los valida además, no en su lugar.
--   INV-1  afirmacion.fuente_id NOT NULL + FK
--   INV-2  cargo: titulo_original / idioma_titulo / titulo_traducido (NULL)
--   INV-3  cargo, persona y vinculo separados; vinculo.cargo_id NULL
--   INV-4  fuente.fecha_consulta NOT NULL; fecha_dato NULL
--   INV-5  ENUM de 7 estados de evidencia y 3 de vigencia
--   INV-6  version + es_historico + reemplaza_a_id + triggers (UPDATE y DELETE) + vista
--   INV-8  CHECK DEMO- en persona, cargo y fuente; sin correo ni teléfono
--
-- Importación: mysql -h 127.0.0.1 -P 3307 -u root < database/schema.sql
-- ATENCIÓN: borra y vuelve a crear las tablas de la base `preverix`.
-- =====================================================================

-- Modo estricto también durante la importación (la clase Database lo
-- fija además en cada conexión): un valor fuera de un ENUM o una fecha
-- inválida es error, nunca una conversión silenciosa.
SET SESSION sql_mode = 'ONLY_FULL_GROUP_BY,STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE DATABASE IF NOT EXISTS preverix
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE preverix;

-- Reimportación limpia, en orden inverso a las dependencias.
SET FOREIGN_KEY_CHECKS = 0;
DROP VIEW    IF EXISTS v_afirmacion_vigente;
DROP TABLE   IF EXISTS descarte;
DROP TABLE   IF EXISTS extraccion;
DROP TABLE   IF EXISTS fuente_celda;
DROP TABLE   IF EXISTS sesion_gemini;
DROP TABLE   IF EXISTS registro_rechazo;
DROP TABLE   IF EXISTS informe_auditoria;
DROP TABLE   IF EXISTS rfq;
DROP TABLE   IF EXISTS accion;
DROP TABLE   IF EXISTS plan_r01;
DROP TABLE   IF EXISTS afirmacion;
DROP TABLE   IF EXISTS celda_matriz;
DROP TABLE   IF EXISTS matriz_investigacion;
DROP TABLE   IF EXISTS historial_expediente;
DROP TABLE   IF EXISTS expediente;
DROP TABLE   IF EXISTS canal;
DROP TABLE   IF EXISTS vinculo;
DROP TABLE   IF EXISTS persona;
DROP TABLE   IF EXISTS cargo;
DROP TABLE   IF EXISTS fuente;
DROP TABLE   IF EXISTS sede;
DROP TABLE   IF EXISTS organizacion;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- organizacion · la única organización real del caso
-- ---------------------------------------------------------------------
CREATE TABLE organizacion (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  razon_social     VARCHAR(255) NOT NULL,
  nombre_comercial VARCHAR(255) NOT NULL,
  alias_es         VARCHAR(255) NULL,
  alias_en         VARCHAR(255) NULL,
  dominio_oficial  VARCHAR(255) NOT NULL,
  tipo             ENUM('cliente','matriz') NOT NULL,
  CONSTRAINT chk_organizacion_razon_social CHECK (CHAR_LENGTH(TRIM(razon_social)) > 0),
  CONSTRAINT chk_organizacion_dominio      CHECK (CHAR_LENGTH(TRIM(dominio_oficial)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- sede
-- ---------------------------------------------------------------------
CREATE TABLE sede (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  organizacion_id INT NOT NULL,
  nombre          VARCHAR(255) NOT NULL,
  CONSTRAINT fk_sede_organizacion FOREIGN KEY (organizacion_id) REFERENCES organizacion(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- fuente · INV-4 (fechas), INV-8 (DEMO- si es simulada), parte de INV-7
-- ---------------------------------------------------------------------
CREATE TABLE fuente (
  id                     INT AUTO_INCREMENT PRIMARY KEY,
  enlace                 VARCHAR(500) NOT NULL,
  autor                  VARCHAR(255) NULL,
  seccion                VARCHAR(255) NULL,
  tipo                   ENUM('oficial_cliente','profesional','tercero','sin_clasificar') NOT NULL DEFAULT 'sin_clasificar',
  fecha_consulta         DATE NOT NULL,                 -- INV-4: obligatoria
  fecha_dato             DATE NULL,                     -- INV-4: puede quedar vacía
  contiene_instrucciones BOOLEAN NOT NULL DEFAULT FALSE,
  codigo                 VARCHAR(30) NULL,              -- E3
  es_simulada            BOOLEAN NOT NULL DEFAULT FALSE,-- E3
  CONSTRAINT uq_fuente_codigo UNIQUE (codigo),
  CONSTRAINT chk_fuente_enlace       CHECK (CHAR_LENGTH(TRIM(enlace)) > 0),
  -- INV-4 / R-06.6: la fecha del dato no puede ser posterior a la consulta
  CONSTRAINT chk_fuente_fechas       CHECK (fecha_dato IS NULL OR fecha_dato <= fecha_consulta),
  -- INV-4 sin depender del sql_mode (E10): sin modo estricto, omitir
  -- fecha_consulta guardaría 0000-00-00; este CHECK lo rechaza.
  CONSTRAINT chk_fuente_consulta_valida CHECK (fecha_consulta >= '1900-01-01'),
  -- INV-8 (E3): toda fuente simulada lleva código DEMO-
  CONSTRAINT chk_fuente_demo         CHECK (es_simulada = 0 OR (codigo IS NOT NULL AND codigo LIKE 'DEMO-%'))
  -- E11 (Día 4): se retira chk_fuente_simulada_no_oficial. El Documento 4 exige
  -- una fuente de prueba simulada (DEMO-F-A) de tipo oficial del cliente. La
  -- regla de la sección 3.3 del Documento 3 se mantiene en la aplicación: un
  -- sujeto simulado solo admite fuentes simuladas, y un dato inventado nunca
  -- se atribuye a una fuente REAL (es_simulada = 0).
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- cargo · INV-2 (título original, idioma, traducción) e INV-3 (sin titular)
-- ---------------------------------------------------------------------
CREATE TABLE cargo (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  titulo_original  VARCHAR(255) NOT NULL,               -- INV-2: tal como en la fuente
  idioma_titulo    CHAR(2) NOT NULL,                    -- INV-2: ISO 639-1 del original
  titulo_traducido VARCHAR(255) NULL,                   -- INV-2: admite nulo
  -- E12 (Día 4): se agrega la familia «contratos» (Documento 4, textos A–C y
  -- prueba E5) y familia/nivel admiten NULL: un cargo creado por el extractor
  -- que el clasificador en código no puede ubicar queda «sin clasificar»; nunca
  -- se inventa su familia ni su nivel.
  familia          ENUM('compras de bienes','materiales y almacenes','usuario técnico','contratos') NULL,
  nivel            ENUM('gerencia','jefatura o superintendencia','profesional') NULL,
  organizacion_id  INT NOT NULL,
  codigo           VARCHAR(30) NULL,                    -- E2
  es_simulado      BOOLEAN NOT NULL DEFAULT TRUE,       -- E2
  CONSTRAINT uq_cargo_codigo UNIQUE (codigo),
  CONSTRAINT fk_cargo_organizacion FOREIGN KEY (organizacion_id) REFERENCES organizacion(id),
  CONSTRAINT chk_cargo_titulo  CHECK (CHAR_LENGTH(titulo_original) BETWEEN 1 AND 255),
  CONSTRAINT chk_cargo_idioma  CHECK (idioma_titulo REGEXP '^[a-z]{2}$'),
  -- INV-8 (E2): todo cargo simulado lleva código DEMO-
  CONSTRAINT chk_cargo_demo    CHECK (es_simulado = 0 OR (codigo IS NOT NULL AND codigo LIKE 'DEMO-%'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- persona · INV-8 (DEMO-, es_simulada). INV-3: ningún campo de cargo.
-- No existe columna de correo ni de teléfono (R-07.4).
-- ---------------------------------------------------------------------
CREATE TABLE persona (
  id                INT AUTO_INCREMENT PRIMARY KEY,
  identificador     VARCHAR(20) NOT NULL,
  nombre            VARCHAR(255) NOT NULL,
  es_simulada       BOOLEAN NOT NULL DEFAULT TRUE,
  fuente_oficial_id INT NULL,
  CONSTRAINT uq_persona_identificador UNIQUE (identificador),
  CONSTRAINT fk_persona_fuente FOREIGN KEY (fuente_oficial_id) REFERENCES fuente(id),
  -- INV-8: persona simulada => identificador DEMO-NNN
  CONSTRAINT chk_persona_demo        CHECK (es_simulada = 0 OR identificador REGEXP '^DEMO-[0-9]{3,}$'),
  -- R-07.6: persona real solo con fuente oficial
  CONSTRAINT chk_persona_real_fuente CHECK (es_simulada = 1 OR fuente_oficial_id IS NOT NULL),
  -- R-07.3: persona simulada nunca asociada a fuente oficial
  CONSTRAINT chk_persona_demo_sin_fuente_oficial CHECK (es_simulada = 0 OR fuente_oficial_id IS NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- vinculo · INV-3: une persona y organización; el cargo es opcional
-- ---------------------------------------------------------------------
CREATE TABLE vinculo (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  persona_id      INT NOT NULL,
  organizacion_id INT NOT NULL,
  cargo_id        INT NULL,                             -- INV-3: admite nulo
  sede_id         INT NULL,
  fecha_inicio    DATE NULL,
  fecha_fin       DATE NULL,
  cerrado         BOOLEAN NOT NULL DEFAULT FALSE,
  CONSTRAINT fk_vinculo_persona      FOREIGN KEY (persona_id)      REFERENCES persona(id),
  CONSTRAINT fk_vinculo_organizacion FOREIGN KEY (organizacion_id) REFERENCES organizacion(id),
  CONSTRAINT fk_vinculo_cargo        FOREIGN KEY (cargo_id)        REFERENCES cargo(id),
  CONSTRAINT fk_vinculo_sede         FOREIGN KEY (sede_id)         REFERENCES sede(id),
  CONSTRAINT chk_vinculo_fechas CHECK (fecha_inicio IS NULL OR fecha_fin IS NULL OR fecha_fin >= fecha_inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- canal
-- ---------------------------------------------------------------------
CREATE TABLE canal (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  organizacion_id INT NOT NULL,
  nombre          VARCHAR(255) NOT NULL,
  cargo_id        INT NULL,
  persona_id      INT NULL,
  origen          ENUM('fuente','sugerido') NOT NULL,
  CONSTRAINT fk_canal_organizacion FOREIGN KEY (organizacion_id) REFERENCES organizacion(id),
  CONSTRAINT fk_canal_cargo        FOREIGN KEY (cargo_id)        REFERENCES cargo(id),
  CONSTRAINT fk_canal_persona      FOREIGN KEY (persona_id)      REFERENCES persona(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- expediente · caso único (R-09.4) con es_unico = 1 y UNIQUE
-- ---------------------------------------------------------------------
CREATE TABLE expediente (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  es_unico        TINYINT NOT NULL DEFAULT 1,
  cliente         VARCHAR(255) NOT NULL,
  pais            VARCHAR(100) NOT NULL,                -- E1
  oferta          TEXT NOT NULL,
  ruta            ENUM('R00','R01') NOT NULL DEFAULT 'R00',
  objetivo        VARCHAR(500) NOT NULL,
  hito            VARCHAR(500) NOT NULL,
  profundidad     ENUM('estandar') NOT NULL DEFAULT 'estandar',
  modo            ENUM('desde_cero') NOT NULL DEFAULT 'desde_cero',
  formato_reporte ENUM('PDF') NOT NULL DEFAULT 'PDF',
  via_oficial_rfq VARCHAR(255) NOT NULL,
  CONSTRAINT uq_expediente_unico UNIQUE (es_unico),
  CONSTRAINT chk_expediente_unico   CHECK (es_unico = 1),
  CONSTRAINT chk_expediente_cliente CHECK (CHAR_LENGTH(TRIM(cliente)) > 0),
  CONSTRAINT chk_expediente_pais    CHECK (CHAR_LENGTH(TRIM(pais)) > 0),
  CONSTRAINT chk_expediente_oferta  CHECK (CHAR_LENGTH(TRIM(oferta)) > 0),
  CONSTRAINT chk_expediente_objetivo CHECK (CHAR_LENGTH(TRIM(objetivo)) BETWEEN 1 AND 500),
  CONSTRAINT chk_expediente_hito    CHECK (CHAR_LENGTH(TRIM(hito)) BETWEEN 1 AND 500)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- historial_expediente (R-09.2, R-09.3)
-- ---------------------------------------------------------------------
CREATE TABLE historial_expediente (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  expediente_id  INT NOT NULL,
  campo          VARCHAR(50) NOT NULL,
  valor_anterior TEXT NULL,
  valor_nuevo    TEXT NOT NULL,
  fecha_hora     DATETIME NOT NULL,
  CONSTRAINT fk_historial_expediente FOREIGN KEY (expediente_id) REFERENCES expediente(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- matriz_investigacion y celda_matriz (R-10.3): 3 familias × 3 niveles
-- ---------------------------------------------------------------------
CREATE TABLE matriz_investigacion (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  expediente_id INT NOT NULL,
  CONSTRAINT uq_matriz_expediente UNIQUE (expediente_id),
  CONSTRAINT fk_matriz_expediente FOREIGN KEY (expediente_id) REFERENCES expediente(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE celda_matriz (
  id                   INT AUTO_INCREMENT PRIMARY KEY,
  matriz_id            INT NOT NULL,
  familia              ENUM('compras de bienes','materiales y almacenes','usuario técnico') NOT NULL,
  nivel                ENUM('gerencia','jefatura o superintendencia','profesional') NOT NULL,
  identificador        VARCHAR(100) NOT NULL,           -- formato «familia · nivel»
  aplica               BOOLEAN NOT NULL,
  prioridad            ENUM('baja','media','alta','critica') NOT NULL,
  estado_investigacion ENUM('no_iniciada','en_curso','parcial','completa') NOT NULL DEFAULT 'no_iniciada',
  consulta_es          VARCHAR(255) NULL,
  consulta_en          VARCHAR(255) NULL,
  CONSTRAINT uq_celda_identificador UNIQUE (identificador),
  CONSTRAINT uq_celda_familia_nivel UNIQUE (matriz_id, familia, nivel),
  CONSTRAINT fk_celda_matriz FOREIGN KEY (matriz_id) REFERENCES matriz_investigacion(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- afirmacion · INV-1 (fuente obligatoria), INV-5 (ENUM), INV-6 (versiones)
-- ---------------------------------------------------------------------
CREATE TABLE afirmacion (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  fuente_id        INT NOT NULL,                        -- INV-1: NOT NULL + FK
  sujeto_tipo      ENUM('organizacion','sede','cargo','persona','vinculo','canal') NOT NULL,
  sujeto_id        INT NOT NULL,
  atributo         VARCHAR(100) NOT NULL,
  valor            TEXT NOT NULL,
  cita_textual     TEXT NOT NULL,
  -- INV-5: exactamente los siete estados de evidencia
  estado_evidencia ENUM('confirmado_cliente','declarado_profesional','corroborado_independiente',
                        'reportado_tercero','sugerido_preverix','pendiente_conflicto',
                        'validado_usuario') NOT NULL,
  -- INV-5: exactamente los tres estados de vigencia
  vigencia         ENUM('vigente','vigencia_pendiente','historico') NOT NULL,
  version          INT NOT NULL DEFAULT 1,              -- INV-6
  es_historico     BOOLEAN NOT NULL DEFAULT FALSE,      -- INV-6
  reemplaza_a_id   INT NULL,                            -- INV-6
  celda_id         INT NULL,
  fecha_validacion DATE NULL,
  validada_por     INT NULL,
  -- E13 (Día 4): idioma del valor y su traducción en campo aparte (INV-2 para
  -- títulos de personas extraídos, prueba E2) y la extracción que la originó.
  idioma           CHAR(2) NULL,
  traduccion_es    VARCHAR(255) NULL,
  extraccion_id    INT NULL,
  -- INV-6: una versión solo puede ser reemplazada una vez (sin ramas)
  CONSTRAINT uq_afirmacion_reemplaza UNIQUE (reemplaza_a_id),
  CONSTRAINT fk_afirmacion_fuente    FOREIGN KEY (fuente_id)      REFERENCES fuente(id),
  CONSTRAINT fk_afirmacion_reemplaza FOREIGN KEY (reemplaza_a_id) REFERENCES afirmacion(id),
  CONSTRAINT fk_afirmacion_celda     FOREIGN KEY (celda_id)       REFERENCES celda_matriz(id),
  CONSTRAINT chk_afirmacion_atributo CHECK (CHAR_LENGTH(TRIM(atributo)) > 0),
  -- INV-5 sin depender del sql_mode: en sesión no estricta, un valor fuera
  -- del ENUM se guardaría como cadena vacía; estos CHECK lo impiden.
  CONSTRAINT chk_afirmacion_estado   CHECK (estado_evidencia <> ''),
  CONSTRAINT chk_afirmacion_vigencia CHECK (vigencia <> ''),
  -- INV-6 / R-11.3
  CONSTRAINT chk_afirmacion_version  CHECK (version >= 1),
  CONSTRAINT chk_afirmacion_historico CHECK (es_historico IN (0, 1)),
  CONSTRAINT chk_afirmacion_cadena   CHECK ((version = 1 AND reemplaza_a_id IS NULL)
                                         OR (version > 1 AND reemplaza_a_id IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX ix_afirmacion_sujeto ON afirmacion (sujeto_tipo, sujeto_id, atributo);

-- ---------------------------------------------------------------------
-- plan_r01 · instantánea del plan aceptado por una persona (Día 5)
-- ---------------------------------------------------------------------
CREATE TABLE plan_r01 (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  expediente_id INT NOT NULL,
  json          JSON NOT NULL,
  fecha_hora    DATETIME NOT NULL,
  aceptado_por  VARCHAR(100) NOT NULL,
  CONSTRAINT fk_plan_expediente FOREIGN KEY (expediente_id) REFERENCES expediente(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- accion · cinco estados de acción exactos (R-21.5)
-- ---------------------------------------------------------------------
CREATE TABLE accion (
  id                   INT AUTO_INCREMENT PRIMARY KEY,
  expediente_id        INT NOT NULL,
  paso                 VARCHAR(255) NOT NULL,
  responsable          VARCHAR(100) NOT NULL,
  cargo_id             INT NULL,
  canal_id             INT NULL,
  fecha_prevista       DATE NULL,
  pertinencia          ENUM('Alta','Media','Baja') NULL,
  confianza            ENUM('Alta','Media','Baja') NULL,
  confianza_evidencia  VARCHAR(40) NULL,
  citas                VARCHAR(255) NULL,
  plan_id              INT NULL,
  fuente_id            INT NULL,
  estado_accion        ENUM('pendiente','en_gestion','completado','bloqueado','no_requerido') NOT NULL,
  fecha_registro       DATE NOT NULL,
  es_sugerido_preverix BOOLEAN NOT NULL DEFAULT FALSE,
  CONSTRAINT fk_accion_expediente FOREIGN KEY (expediente_id) REFERENCES expediente(id),
  CONSTRAINT fk_accion_plan       FOREIGN KEY (plan_id) REFERENCES plan_r01(id),
  CONSTRAINT fk_accion_cargo      FOREIGN KEY (cargo_id)      REFERENCES cargo(id),
  CONSTRAINT fk_accion_canal      FOREIGN KEY (canal_id)      REFERENCES canal(id),
  CONSTRAINT fk_accion_fuente     FOREIGN KEY (fuente_id)     REFERENCES fuente(id),
  CONSTRAINT chk_accion_paso CHECK (CHAR_LENGTH(TRIM(paso)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- rfq · R-21.1: una RFQ de prueba solo con identificador DEMO-
-- ---------------------------------------------------------------------
CREATE TABLE rfq (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  expediente_id   INT NOT NULL,
  identificador   VARCHAR(30) NOT NULL,
  es_demo         BOOLEAN NOT NULL DEFAULT FALSE,
  fecha_recepcion DATE NOT NULL,
  via_oficial     BOOLEAN NOT NULL,
  CONSTRAINT fk_rfq_expediente FOREIGN KEY (expediente_id) REFERENCES expediente(id),
  CONSTRAINT chk_rfq_demo CHECK ((es_demo = 1 AND identificador LIKE 'DEMO-%')
                              OR (es_demo = 0 AND identificador NOT LIKE 'DEMO-%'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- informe_auditoria · resúmenes del flujo n8n (Día 5)
-- ---------------------------------------------------------------------
CREATE TABLE informe_auditoria (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  fecha_hora   DATETIME NOT NULL,
  total_vacios INT NOT NULL,
  resumen      VARCHAR(1000) NOT NULL,
  origen       VARCHAR(30) NOT NULL DEFAULT 'n8n',
  CONSTRAINT chk_informe_total_vacios CHECK (total_vacios >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- registro_rechazo · soporte de INV-1, INV-6 e INV-7
-- ---------------------------------------------------------------------
CREATE TABLE registro_rechazo (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  motivo        ENUM('sin_fuente','actualizacion_destructiva','no_en_texto','esquema_invalido','presupuesto') NOT NULL,
  fecha_intento DATE NOT NULL,
  fecha_hora    DATETIME NOT NULL,
  detalle       TEXT NULL,
  fuente_id     INT NULL,
  CONSTRAINT fk_rechazo_fuente FOREIGN KEY (fuente_id) REFERENCES fuente(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- sesion_gemini · presupuesto de 20 llamadas (R-03); se usa desde el Día 4
-- ---------------------------------------------------------------------
CREATE TABLE sesion_gemini (
  id                  INT AUTO_INCREMENT PRIMARY KEY,
  fecha_hora_inicio   DATETIME NOT NULL,
  llamadas_consumidas INT NOT NULL DEFAULT 0,
  prompt_version      VARCHAR(20) NOT NULL,
  CONSTRAINT chk_sesion_llamadas CHECK (llamadas_consumidas BETWEEN 0 AND 20)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- fuente_celda · presupuesto de 3 fuentes por celda (R-03.3)
-- ---------------------------------------------------------------------
CREATE TABLE fuente_celda (
  celda_id  INT NOT NULL,
  fuente_id INT NOT NULL,
  PRIMARY KEY (celda_id, fuente_id),
  CONSTRAINT fk_fuente_celda_celda  FOREIGN KEY (celda_id)  REFERENCES celda_matriz(id),
  CONSTRAINT fk_fuente_celda_fuente FOREIGN KEY (fuente_id) REFERENCES fuente(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- extraccion · E14 (Día 4): cada ejecución del extractor. Guarda el texto
-- pegado tal cual (base de VR-2), la versión del prompt, la respuesta del
-- modelo, las instrucciones detectadas (VR-6) y el resumen de lo decidido.
-- ---------------------------------------------------------------------
CREATE TABLE extraccion (
  id                       INT AUTO_INCREMENT PRIMARY KEY,
  fuente_id                INT NOT NULL,
  texto                    MEDIUMTEXT NOT NULL,
  prompt_version           VARCHAR(30) NOT NULL,
  proveedor                ENUM('gemini','groq') NOT NULL,
  modelo                   VARCHAR(80) NOT NULL,
  intentos                 TINYINT NOT NULL DEFAULT 1,
  resultado                ENUM('procesada','rechazada_esquema','error_api') NOT NULL,
  respuesta_json           MEDIUMTEXT NULL,
  instrucciones_detectadas TEXT NULL,
  propuestas               INT NOT NULL DEFAULT 0,
  aceptadas                INT NOT NULL DEFAULT 0,
  descartadas              INT NOT NULL DEFAULT 0,
  fecha_hora               DATETIME NOT NULL,
  CONSTRAINT fk_extraccion_fuente FOREIGN KEY (fuente_id) REFERENCES fuente(id),
  CONSTRAINT chk_extraccion_texto CHECK (CHAR_LENGTH(TRIM(texto)) > 0),
  CONSTRAINT chk_extraccion_intentos CHECK (intentos BETWEEN 1 AND 2)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE afirmacion
  ADD CONSTRAINT fk_afirmacion_extraccion FOREIGN KEY (extraccion_id) REFERENCES extraccion(id);

-- ---------------------------------------------------------------------
-- descarte · E15 (Día 4), VR-8: toda afirmación propuesta por el modelo y
-- rechazada por el verificador, con la regla que la rechazó y su motivo.
-- ---------------------------------------------------------------------
CREATE TABLE descarte (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  extraccion_id    INT NOT NULL,
  regla            ENUM('VR-1','VR-2','VR-5','VR-6','VR-7','INV-8') NOT NULL,
  motivo           VARCHAR(500) NOT NULL,
  afirmacion_json  MEDIUMTEXT NOT NULL,
  fecha_hora       DATETIME NOT NULL,
  CONSTRAINT fk_descarte_extraccion FOREIGN KEY (extraccion_id) REFERENCES extraccion(id),
  CONSTRAINT chk_descarte_motivo CHECK (CHAR_LENGTH(TRIM(motivo)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Triggers
-- =====================================================================
DELIMITER $$

-- INV-6 (ADR-002, R-11.4): una afirmación nunca se sobrescribe.
-- Rechaza todo UPDATE que cambie el contenido o la identidad de la fila.
-- Solo admite cambios en es_historico, vigencia (derivada de las fechas de
-- la fuente, R-06.7), estado_evidencia, fecha_validacion y validada_por.
-- Se usa <=> para detectar también cambios desde o hacia NULL.
CREATE TRIGGER trg_afirmacion_no_sobrescribe
BEFORE UPDATE ON afirmacion
FOR EACH ROW
BEGIN
  IF NOT (NEW.id             <=> OLD.id)
  OR NOT (NEW.sujeto_tipo    <=> OLD.sujeto_tipo)
  OR NOT (NEW.sujeto_id      <=> OLD.sujeto_id)
  OR NOT (NEW.atributo       <=> OLD.atributo)
  OR NOT (NEW.valor          <=> OLD.valor)
  OR NOT (NEW.cita_textual   <=> OLD.cita_textual)
  OR NOT (NEW.fuente_id      <=> OLD.fuente_id)
  OR NOT (NEW.version        <=> OLD.version)
  OR NOT (NEW.reemplaza_a_id <=> OLD.reemplaza_a_id)
  OR NOT (NEW.celda_id       <=> OLD.celda_id)
  OR NOT (NEW.idioma         <=> OLD.idioma)
  OR NOT (NEW.traduccion_es  <=> OLD.traduccion_es)
  OR NOT (NEW.extraccion_id  <=> OLD.extraccion_id) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'INV-6: una afirmacion no se sobrescribe; registre una version nueva';
  END IF;
  -- R-04 (E10): al cambiar el estado a confirmado_cliente, la fuente debe ser oficial_cliente.
  IF NOT (NEW.estado_evidencia <=> OLD.estado_evidencia)
     AND NEW.estado_evidencia = 'confirmado_cliente'
     AND EXISTS (SELECT 1 FROM fuente WHERE id = NEW.fuente_id AND tipo <> 'oficial_cliente') THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'R-04: confirmado_cliente exige una fuente oficial_cliente';
  END IF;
END$$

-- R-04 (E10): confirmado_cliente solo con una fuente oficial_cliente, también
-- en inserciones directas y sin modo estricto. Si la fuente no existe, la
-- clave foránea es la que rechaza la fila (INV-1).
-- INV-5 (E10): sin modo estricto, una columna ENUM omitida llega como NULL a
-- este trigger BEFORE INSERT y recién después recibe el primer valor del ENUM
-- (confirmado_cliente / vigente), así que la comprobación de R-04 no la vería.
-- Por eso primero se exige que estado_evidencia y vigencia vengan explícitos.
CREATE TRIGGER trg_afirmacion_r04
BEFORE INSERT ON afirmacion
FOR EACH ROW
BEGIN
  IF NEW.estado_evidencia IS NULL OR NEW.vigencia IS NULL THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'INV-5: estado_evidencia y vigencia son obligatorios';
  END IF;
  IF NEW.estado_evidencia = 'confirmado_cliente'
     AND EXISTS (SELECT 1 FROM fuente WHERE id = NEW.fuente_id AND tipo <> 'oficial_cliente') THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'R-04: confirmado_cliente exige una fuente oficial_cliente';
  END IF;
END$$

-- INV-6 (ADR-002, E9): el historial no se borra. Rechaza todo DELETE.
CREATE TRIGGER trg_afirmacion_no_borra
BEFORE DELETE ON afirmacion
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'INV-6: el historial de afirmaciones no se borra';
END$$

-- R-03.3: como máximo 3 fuentes por celda (respaldo de la validación en PHP).
CREATE TRIGGER trg_fuente_celda_max3
BEFORE INSERT ON fuente_celda
FOR EACH ROW
BEGIN
  IF (SELECT COUNT(*) FROM fuente_celda WHERE celda_id = NEW.celda_id) >= 3 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'R-03: presupuesto de 3 fuentes por celda agotado';
  END IF;
END$$

DELIMITER ;

-- =====================================================================
-- Vista · INV-6 / R-11.7: el directorio y los reportes leen solo la
-- versión vigente; el historial completo se lee de la tabla.
-- =====================================================================
CREATE VIEW v_afirmacion_vigente AS
SELECT id, fuente_id, sujeto_tipo, sujeto_id, atributo, valor, cita_textual,
       estado_evidencia, vigencia, version, es_historico, reemplaza_a_id,
       celda_id, fecha_validacion, validada_por, idioma, traduccion_es, extraccion_id
FROM afirmacion
WHERE es_historico = FALSE;
