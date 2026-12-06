<?php
declare(strict_types=1);

/**
 * Acceso a MySQL con PDO.
 *
 * Reglas (Documento 3, sección 4, y tech.md):
 *  - Toda consulta es una sentencia preparada: el SQL es siempre un texto
 *    constante escrito en el código y los valores del usuario viajan
 *    SOLO como parámetros (:nombre o ?). Nunca se concatena texto del
 *    usuario en el SQL, ni siquiera nombres de columnas u ordenamientos.
 *  - Credenciales leídas de app/config.php (ignorado por Git).
 *  - utf8mb4, ERRMODE_EXCEPTION y preparación real en el servidor
 *    (EMULATE_PREPARES desactivado).
 *  - Modo estricto en cada conexión (E7): un valor fuera de un ENUM o una
 *    fecha inválida es error, nunca una conversión silenciosa.
 */
final class Database
{
    private const SQL_MODE = 'ONLY_FULL_GROUP_BY,STRICT_ALL_TABLES,NO_ZERO_IN_DATE,'
        . 'NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

    private static ?PDO $pdo = null;

    private function __construct()
    {
    }

    public static function conexion(): PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                DB_HOST,
                (int) DB_PORT,
                DB_NAME
            );
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            // Textos constantes: no contienen ningún dato del usuario.
            $pdo->exec("SET SESSION sql_mode = '" . self::SQL_MODE . "'");
            $pdo->exec('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');
            self::$pdo = $pdo;
        }
        return self::$pdo;
    }

    /** SELECT que devuelve todas las filas. */
    public static function consultar(string $sql, array $parametros = []): array
    {
        $sentencia = self::conexion()->prepare($sql);
        $sentencia->execute($parametros);
        return $sentencia->fetchAll();
    }

    /** SELECT que devuelve una fila o null. */
    public static function consultarUno(string $sql, array $parametros = []): ?array
    {
        $sentencia = self::conexion()->prepare($sql);
        $sentencia->execute($parametros);
        $fila = $sentencia->fetch();
        return $fila === false ? null : $fila;
    }

    /** INSERT / UPDATE; devuelve el número de filas afectadas. */
    public static function ejecutar(string $sql, array $parametros = []): int
    {
        $sentencia = self::conexion()->prepare($sql);
        $sentencia->execute($parametros);
        return $sentencia->rowCount();
    }

    public static function ultimoId(): int
    {
        return (int) self::conexion()->lastInsertId();
    }

    /**
     * Ejecuta $operacion dentro de una transacción: si algo falla, se
     * revierte todo y no quedan datos parciales (design.md, Error Handling).
     */
    public static function transaccion(callable $operacion): mixed
    {
        $pdo = self::conexion();
        $pdo->beginTransaction();
        try {
            $resultado = $operacion($pdo);
            $pdo->commit();
            return $resultado;
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }
    }
}
