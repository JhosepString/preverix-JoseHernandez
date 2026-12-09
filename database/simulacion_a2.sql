-- Prueba A2 sobre datos de demostración. Al terminar, reimportar schema.sql
-- y luego seed.sql para restaurar la base de prueba.
USE preverix;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

DELIMITER $$
CREATE PROCEDURE simular_auditoria_a2()
BEGIN
    DECLARE id_fuente INT;
    DECLARE id_cliente INT;
    DECLARE ultimo_codigo DECIMAL(24, 0);
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        DROP TEMPORARY TABLE IF EXISTS destinos_a2;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT MAX(id) INTO id_fuente
    FROM fuente
    WHERE codigo = 'DEMO-F-A' AND tipo = 'oficial_cliente' AND es_simulada = 1;

    SELECT MIN(id) INTO id_cliente FROM organizacion WHERE tipo = 'cliente';

    IF id_fuente IS NULL OR id_cliente IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A2 requiere DEMO-F-A oficial simulada y una organizacion cliente';
    END IF;

    SELECT COALESCE(MAX(CAST(SUBSTRING(codigo, 7) AS DECIMAL(24, 0))), 0) INTO ultimo_codigo
    FROM cargo
    WHERE codigo REGEXP '^DEMO-C[0-9]+$';

    CREATE TEMPORARY TABLE destinos_a2 ENGINE=InnoDB AS
    SELECT pendientes.id,
           CONCAT('DEMO-C', LPAD(pendientes.numero, GREATEST(2, CHAR_LENGTH(pendientes.numero)), '0')) AS codigo
    FROM (
        SELECT m.id, ultimo_codigo + ROW_NUMBER() OVER (ORDER BY m.id) AS numero
        FROM celda_matriz m
        WHERE m.aplica = 1
          AND NOT EXISTS (
              SELECT 1 FROM afirmacion a
              WHERE a.es_historico = 0 AND a.vigencia = 'vigente'
                AND a.estado_evidencia IN ('confirmado_cliente', 'corroborado_independiente')
                AND (
                    a.celda_id = m.id
                    OR EXISTS (
                        SELECT 1 FROM cargo c
                        WHERE c.familia = m.familia AND c.nivel = m.nivel
                          AND (
                              (a.sujeto_tipo = 'cargo' AND a.sujeto_id = c.id)
                              OR EXISTS (
                                  SELECT 1 FROM vinculo v
                                  WHERE v.cargo_id = c.id
                                    AND ((a.sujeto_tipo = 'persona' AND a.sujeto_id = v.persona_id)
                                      OR (a.sujeto_tipo = 'vinculo' AND a.sujeto_id = v.id))
                              )
                          )
                    )
                )
          )
    ) AS pendientes;

    INSERT INTO cargo (titulo_original, idioma_titulo, familia, nivel, organizacion_id, codigo, es_simulado)
    SELECT CONCAT('Cargo simulado A2 de ', m.identificador), 'es', m.familia, m.nivel, id_cliente, d.codigo, 1
    FROM destinos_a2 d
    JOIN celda_matriz m ON m.id = d.id;

    INSERT INTO afirmacion
        (fuente_id, sujeto_tipo, sujeto_id, atributo, valor, cita_textual,
         estado_evidencia, vigencia, celda_id, idioma, fecha_validacion)
    SELECT id_fuente, 'cargo', c.id, 'titulo_original', c.titulo_original,
           CONCAT('Dato simulado para A2: ', c.titulo_original, '.'),
           'confirmado_cliente', 'vigente', d.id, 'es', CURRENT_DATE
    FROM destinos_a2 d
    JOIN cargo c ON c.codigo = d.codigo;

    DROP TEMPORARY TABLE destinos_a2;
    COMMIT;
END$$
DELIMITER ;

CALL simular_auditoria_a2();
DROP PROCEDURE simular_auditoria_a2;
