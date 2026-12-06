<?php
declare(strict_types=1);

/**
 * Afirmaciones con su fuente y su historial de versiones (INV-1, INV-4, INV-6).
 */
final class AfirmacionModel
{
    /**
     * Todas las versiones (vigentes e históricas) de las afirmaciones de un
     * sujeto, con los datos de su fuente. Se lee la TABLA afirmacion, no la
     * vista v_afirmacion_vigente, porque el detalle muestra el historial.
     */
    public function deSujeto(string $sujetoTipo, int $sujetoId): array
    {
        return Database::consultar(
            'SELECT a.id, a.atributo, a.valor, a.cita_textual, a.estado_evidencia, a.vigencia,
                    a.version, a.es_historico, a.reemplaza_a_id, a.fecha_validacion, a.validada_por,
                    f.id AS fuente_id, f.enlace, f.autor, f.seccion, f.tipo AS fuente_tipo,
                    f.fecha_consulta, f.fecha_dato, f.codigo AS fuente_codigo, f.es_simulada AS fuente_simulada
               FROM afirmacion a
               JOIN fuente f ON f.id = a.fuente_id
              WHERE a.sujeto_tipo = :sujeto_tipo AND a.sujeto_id = :sujeto_id
              ORDER BY a.atributo, a.version DESC, a.id DESC',
            [':sujeto_tipo' => $sujetoTipo, ':sujeto_id' => $sujetoId]
        );
    }

    /**
     * INV-6: reconstruye las cadenas de versiones a partir de reemplaza_a_id.
     * La cabeza de cada cadena es la versión que ninguna otra reemplaza; desde
     * ella se recorre hacia atrás. Cada cadena queda ordenada de la versión más
     * reciente a la más antigua. Devuelve [atributo => [cadena, cadena, ...]].
     */
    public static function agruparEnCadenas(array $filas): array
    {
        $porId = [];
        $reemplazadas = [];
        foreach ($filas as $fila) {
            $porId[(int) $fila['id']] = $fila;
            if ($fila['reemplaza_a_id'] !== null) {
                $reemplazadas[(int) $fila['reemplaza_a_id']] = true;
            }
        }

        $porAtributo = [];
        foreach ($porId as $id => $fila) {
            if (isset($reemplazadas[$id])) {
                continue; // no es cabeza: otra versión la reemplaza
            }
            $cadena = [];
            $actual = $fila;
            $vistos = [];
            while ($actual !== null && !isset($vistos[(int) $actual['id']])) {
                $vistos[(int) $actual['id']] = true;
                $cadena[] = $actual;
                $anterior = $actual['reemplaza_a_id'];
                $actual = $anterior !== null ? ($porId[(int) $anterior] ?? null) : null;
            }
            usort($cadena, static fn (array $x, array $y): int => (int) $y['version'] <=> (int) $x['version']);
            $porAtributo[$fila['atributo']][] = $cadena;
        }
        ksort($porAtributo);
        return $porAtributo;
    }
}
