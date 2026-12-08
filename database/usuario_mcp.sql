-- =====================================================================
-- PREVERIX · usuario de SOLO LECTURA para el servidor MCP (Día 4, R-22).
--
-- Ejecutar UNA vez en phpMyAdmin (pestaña SQL), como root, DESPUÉS de
-- importar schema.sql. Antes de ejecutar, cambie CAMBIE_ESTA_CLAVE por una
-- clave propia SOLO en la pestaña SQL (no guarde la clave en este archivo):
-- la misma clave va en DB_PASS_LECTURA del archivo .env, que no se sube.
--
-- El usuario tiene permiso SELECT y nada más: un INSERT, UPDATE o DELETE
-- hecho con él falla con «ERROR 1142 ... command denied» (prueba E5).
-- =====================================================================

CREATE USER IF NOT EXISTS 'preverix_mcp'@'localhost' IDENTIFIED BY 'CAMBIE_ESTA_CLAVE';
CREATE USER IF NOT EXISTS 'preverix_mcp'@'127.0.0.1' IDENTIFIED BY 'CAMBIE_ESTA_CLAVE';

GRANT SELECT ON preverix.* TO 'preverix_mcp'@'localhost';
GRANT SELECT ON preverix.* TO 'preverix_mcp'@'127.0.0.1';
FLUSH PRIVILEGES;

-- Comprobación: debe mostrar solo USAGE y SELECT ON `preverix`.*
SHOW GRANTS FOR 'preverix_mcp'@'127.0.0.1';
