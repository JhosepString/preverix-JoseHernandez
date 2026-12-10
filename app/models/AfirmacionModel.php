<?php
declare(strict_types=1);

require_once __DIR__ . '/../services/PresupuestoFuentes.php';

/**
 * Afirmaciones con su fuente y su historial de versiones (INV-1, INV-4, INV-6).
 *
 * Escrituras permitidas sobre afirmacion:
 *   - INSERT de una versión 1 (registrar).
 *   - INSERT de la versión N+1 + UPDATE de es_historico de la versión N
 *     (corregir). Nunca se actualiza el valor, la cita ni la fuente: el
 *     trigger trg_afirmacion_no_sobrescribe lo impediría (INV-6).
 */
final class AfirmacionModel
{
    /** Usuario que valida (PMV de un solo usuario: el ejecutivo comercial). */
    public const USUARIO_ID = 1;

    public const MAX_ATRIBUTO = 100;
    public const MAX_TEXTO = 5000;

    /** Una afirmación con los datos de su fuente. */
    public function obtener(int $id): ?array
    {
        return Database::consultarUno(
            'SELECT a.id, a.fuente_id, a.sujeto_tipo, a.sujeto_id, a.atributo, a.valor, a.cita_textual,
                    a.estado_evidencia, a.vigencia, a.version, a.es_historico, a.reemplaza_a_id, a.celda_id,
                    f.codigo AS fuente_codigo, f.tipo AS fuente_tipo, f.enlace,
                    f.fecha_consulta, f.fecha_dato
               FROM afirmacion a
               JOIN fuente f ON f.id = a.fuente_id
              WHERE a.id = :id',
            [':id' => $id]
        );
    }

    /**
     * Validación en el servidor de los campos de la afirmación (además de las
     * restricciones de la base). $fuente es la fila de la fuente elegida o
     * null si no se eligió ninguna o no existe. Devuelve [campo => mensaje].
     */
    public static function validar(array $d, ?array $fuente, array $sujeto, bool $esCorreccion): array
    {
        $errores = [];
        $textos = [
            'atributo'     => ['Atributo', self::MAX_ATRIBUTO],
            'valor'        => ['Valor', self::MAX_TEXTO],
            'cita_textual' => ['Cita textual', self::MAX_TEXTO],
        ];
        foreach ($textos as $campo => [$etiqueta, $maximo]) {
            if ($esCorreccion && $campo === 'atributo') {
                continue; // en una corrección el atributo viene de la versión anterior
            }
            $valor = $d[$campo];
            if (!mb_check_encoding($valor, 'UTF-8')) {
                $errores[$campo] = "«{$etiqueta}» contiene caracteres no válidos (se espera texto UTF-8).";
            } elseif ($valor === '') {
                $errores[$campo] = "«{$etiqueta}» es obligatorio y no puede quedar vacío ni con solo espacios.";
            } elseif (mb_strlen($valor) > $maximo) {
                $errores[$campo] = "«{$etiqueta}» admite como máximo {$maximo} caracteres.";
            }
        }

        // INV-5: exactamente uno de los siete estados de evidencia.
        if (!array_key_exists($d['estado_evidencia'], ESTADOS_EVIDENCIA)) {
            $errores['estado_evidencia'] = 'Elija uno de los siete estados de evidencia.';
        }

        // INV-1 / R-01: sin fuente (vacía o inexistente) no se guarda.
        if ($fuente === null) {
            $errores['fuente_id'] = 'La afirmación no se guardó por carecer de fuente.';
            return $errores;
        }

        // R-04: «Confirmado por el cliente» solo con fuente oficial del cliente.
        if ($d['estado_evidencia'] === 'confirmado_cliente' && $fuente['tipo'] !== 'oficial_cliente') {
            $errores['estado_evidencia'] = '«Confirmado por el cliente» exige una fuente oficial del cliente; '
                . 'la fuente elegida es de tipo «' . $fuente['tipo'] . '».';
        }

        // Documento 3, 3.3: un sujeto simulado solo admite fuentes simuladas.
        if ($sujeto['simulado'] && (int) $fuente['es_simulada'] !== 1) {
            $errores['fuente_id'] = 'El sujeto es simulado (DEMO-): solo admite fuentes simuladas. '
                . 'Nunca se atribuye un dato inventado a una fuente real.';
        }
        return $errores;
    }

    /** R-01.2: registra el intento rechazado por falta de fuente. */
    public function registrarRechazoSinFuente(array $candidata): void
    {
        Database::ejecutar(
            'INSERT INTO registro_rechazo (motivo, fecha_intento, fecha_hora, detalle, fuente_id)
             VALUES (:motivo, :fecha_intento, :fecha_hora, :detalle, NULL)',
            [
                ':motivo'        => 'sin_fuente',
                ':fecha_intento' => date('Y-m-d'),
                ':fecha_hora'    => date('Y-m-d H:i:s'),
                ':detalle'       => json_encode($candidata, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
            ]
        );
    }

    /** Campos de validación del usuario (R-05.4): solo cuando el estado es validado_usuario. */
    private static function validacion(string $estado): array
    {
        return $estado === 'validado_usuario'
            ? [':fecha_validacion' => date('Y-m-d'), ':validada_por' => self::USUARIO_ID]
            : [':fecha_validacion' => null, ':validada_por' => null];
    }

    /** Registra una afirmación nueva (versión 1). Devuelve su id. */
    public function registrar(array $d): int
    {
        return Database::transaccion(function () use ($d): int {
            PresupuestoFuentes::registrarSujeto($d, (int) $d['fuente_id']);
            return $this->insertarPrimeraVersion($d);
        });
    }

    private function insertarPrimeraVersion(array $d): int
    {
        Database::ejecutar(
            'INSERT INTO afirmacion (fuente_id, sujeto_tipo, sujeto_id, atributo, valor, cita_textual,
                                     estado_evidencia, vigencia, version, es_historico, reemplaza_a_id,
                                     celda_id, fecha_validacion, validada_por)
             VALUES (:fuente_id, :sujeto_tipo, :sujeto_id, :atributo, :valor, :cita_textual,
                     :estado_evidencia, :vigencia, 1, 0, NULL,
                     :celda_id, :fecha_validacion, :validada_por)',
            [
                ':fuente_id' => $d['fuente_id'], ':sujeto_tipo' => $d['sujeto_tipo'],
                ':sujeto_id' => $d['sujeto_id'], ':atributo' => $d['atributo'], ':valor' => $d['valor'],
                ':cita_textual' => $d['cita_textual'], ':estado_evidencia' => $d['estado_evidencia'],
                ':vigencia' => $d['vigencia'], ':celda_id' => $d['celda_id'],
            ] + self::validacion($d['estado_evidencia'])
        );
        return Database::ultimoId();
    }

    /**
     * INV-6 / R-11.1: corrige creando una versión nueva, en una transacción.
     *  1. Bloquea la versión anterior y comprueba que siga vigente (R-11.6).
     *  2. Inserta la versión N+1 con reemplaza_a_id = versión anterior.
     *  3. Marca la anterior con es_historico = 1 (único cambio que admite el trigger).
     * Sujeto, atributo y celda se copian de la versión anterior.
     * Lanza DomainException si la anterior no existe o ya es histórica.
     */
    public function corregir(int $idAnterior, array $d): int
    {
        return Database::transaccion(function (PDO $pdo) use ($idAnterior, $d): int {
            $consulta = $pdo->prepare(
                'SELECT id, sujeto_tipo, sujeto_id, atributo, version, es_historico, celda_id
                   FROM afirmacion
                  WHERE id = :id
                    FOR UPDATE'
            );
            $consulta->execute([':id' => $idAnterior]);
            $anterior = $consulta->fetch();
            if ($anterior === false) {
                throw new DomainException('La afirmación que intenta corregir no existe.');
            }
            if ((int) $anterior['es_historico'] === 1) {
                throw new DomainException('La afirmación ya es histórica: solo se corrige la versión vigente.');
            }

            PresupuestoFuentes::registrarSujeto($anterior, (int) $d['fuente_id']);
            $pdo->prepare(
                'INSERT INTO afirmacion (fuente_id, sujeto_tipo, sujeto_id, atributo, valor, cita_textual,
                                         estado_evidencia, vigencia, version, es_historico, reemplaza_a_id,
                                         celda_id, fecha_validacion, validada_por)
                 VALUES (:fuente_id, :sujeto_tipo, :sujeto_id, :atributo, :valor, :cita_textual,
                         :estado_evidencia, :vigencia, :version, 0, :reemplaza_a_id,
                         :celda_id, :fecha_validacion, :validada_por)'
            )->execute([
                ':fuente_id' => $d['fuente_id'], ':sujeto_tipo' => $anterior['sujeto_tipo'],
                ':sujeto_id' => $anterior['sujeto_id'], ':atributo' => $anterior['atributo'],
                ':valor' => $d['valor'], ':cita_textual' => $d['cita_textual'],
                ':estado_evidencia' => $d['estado_evidencia'], ':vigencia' => $d['vigencia'],
                ':version' => (int) $anterior['version'] + 1, ':reemplaza_a_id' => $anterior['id'],
                ':celda_id' => $anterior['celda_id'],
            ] + self::validacion($d['estado_evidencia']));
            $idNuevo = (int) $pdo->lastInsertId();

            $pdo->prepare('UPDATE afirmacion SET es_historico = 1 WHERE id = :id AND es_historico = 0')
                ->execute([':id' => $anterior['id']]);

            return $idNuevo;
        });
    }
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
                    a.idioma, a.traduccion_es, a.extraccion_id, f.contiene_instrucciones,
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
