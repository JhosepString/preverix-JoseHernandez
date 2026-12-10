<?php
declare(strict_types=1);

final class PresupuestoFuentes
{
    public const LIMITE = 3;

    // El presupuesto cuenta fuentes investigadas en fuente_celda según el diseño R-03.
    // El bloqueo de la celda serializa altas y correcciones concurrentes.
    public static function comprobar(int $celda, int $fuente, bool $guardar): void
    {
        $fila = Database::consultarUno(
            'SELECT identificador FROM celda_matriz WHERE id = ? FOR UPDATE', [$celda]
        );
        if ($fila === null) {
            throw new DomainException('La celda seleccionada no existe.');
        }
        $asignadas = array_column(Database::consultar(
            'SELECT fuente_id FROM fuente_celda WHERE celda_id = ? FOR UPDATE', [$celda]
        ), 'fuente_id');
        $ids = array_map('intval', $asignadas);
        if (in_array($fuente, $ids, true)) {
            return;
        }
        if (count($ids) >= self::LIMITE) {
            $motivo = $fila['identificador'] . ' alcanzó el límite de 3 fuentes distintas.';
            throw new DomainException($motivo . ' Se rechazó la fuente adicional.');
        }
        if ($guardar) {
            Database::ejecutar('INSERT INTO fuente_celda (celda_id, fuente_id) VALUES (?, ?)', [$celda, $fuente]);
        }
    }

    public static function celdas(): array
    {
        return Database::consultar(
            'SELECT m.id, m.identificador, COUNT(f.fuente_id) AS usadas
             FROM celda_matriz m LEFT JOIN fuente_celda f ON f.celda_id = m.id
             GROUP BY m.id, m.identificador ORDER BY m.id'
        );
    }

    public static function registrarSujeto(array $datos, int $fuente): void
    {
        if ($datos['celda_id'] !== null) {
            self::comprobar((int) $datos['celda_id'], $fuente, true);
        }
        if ($datos['sujeto_tipo'] === 'persona') {
            $celdas = Database::consultar(
                'SELECT DISTINCT m.id FROM vinculo v JOIN cargo c ON c.id = v.cargo_id
                 JOIN celda_matriz m ON m.familia = c.familia AND m.nivel = c.nivel
                 WHERE v.persona_id = ? ORDER BY m.id', [$datos['sujeto_id']]
            );
            foreach ($celdas as $celda) {
                self::comprobar((int) $celda['id'], $fuente, true);
            }
        }
    }
}
