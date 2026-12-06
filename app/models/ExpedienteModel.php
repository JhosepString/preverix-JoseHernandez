<?php
declare(strict_types=1);

/**
 * Expediente único del caso (R-09, R-10) y su historial de modificaciones.
 * Todas las consultas son sentencias preparadas con SQL constante.
 */
final class ExpedienteModel
{
    /** Campos editables: etiqueta y longitud máxima (la de la columna). */
    public const CAMPOS = [
        'cliente'         => ['Cliente', 255],
        'pais'            => ['País', 100],
        'oferta'          => ['Oferta del proveedor', 5000],
        'ruta'            => ['Ruta', 3],
        'objetivo'        => ['Objetivo', 500],
        'hito'            => ['Hito de éxito', 500],
        'profundidad'     => ['Profundidad', 20],
        'modo'            => ['Modo', 20],
        'formato_reporte' => ['Formato del reporte', 10],
        'via_oficial_rfq' => ['Vía oficial de recepción de la RFQ', 255],
    ];

    /** Campos de texto obligatorios: no vacíos ni de solo espacios. */
    public const OBLIGATORIOS = ['cliente', 'pais', 'oferta', 'objetivo', 'hito', 'via_oficial_rfq'];

    /** Valores cerrados (mismos que los ENUM de schema.sql, R-10.2). */
    public const OPCIONES = [
        'ruta'            => ['R00' => 'R00 · Conocer la organización', 'R01' => 'R01 · Conseguir mi primera cotización'],
        'profundidad'     => ['estandar' => 'Estándar (3 familias × 3 niveles)'],
        'modo'            => ['desde_cero' => 'Desde cero'],
        'formato_reporte' => ['PDF' => 'PDF'],
    ];

    /** Matriz 3 × 3 de la sección F del D0 (R-10.3), creada con el expediente. */
    private const CELDAS = [
        ['compras de bienes', 'gerencia', 'media', null, null],
        ['compras de bienes', 'jefatura o superintendencia', 'alta', null, null],
        ['compras de bienes', 'profesional', 'critica',
            '"Las Bambas" comprador analista compras de bienes',
            '"Las Bambas" buyer procurement analyst goods'],
        ['materiales y almacenes', 'gerencia', 'baja', null, null],
        ['materiales y almacenes', 'jefatura o superintendencia', 'critica',
            '"Las Bambas" jefe superintendente materiales almacenes',
            '"Las Bambas" materials warehouse head superintendent'],
        ['materiales y almacenes', 'profesional', 'alta', null, null],
        ['usuario técnico', 'gerencia', 'media', null, null],
        ['usuario técnico', 'jefatura o superintendencia', 'critica',
            '"Las Bambas" jefe superintendente mantenimiento planta',
            '"Las Bambas" plant maintenance head superintendent'],
        ['usuario técnico', 'profesional', 'alta', null, null],
    ];

    /** Valores iniciales para crear el expediente (R-10.1: decisiones por defecto). */
    public static function valoresPorDefecto(): array
    {
        return [
            'cliente' => '', 'pais' => '', 'oferta' => '', 'ruta' => 'R00',
            'objetivo' => '', 'hito' => '', 'profundidad' => 'estandar',
            'modo' => 'desde_cero', 'formato_reporte' => 'PDF', 'via_oficial_rfq' => '',
        ];
    }

    /** Quita espacios al inicio y al final, incluidos tabuladores, saltos y espacios no separables. */
    public static function limpiar(mixed $valor): string
    {
        return limpiarTexto($valor); // validar() rechaza el texto no UTF-8 con su propio mensaje
    }

    /** Lee solo los campos conocidos del formulario; ignora cualquier otro. */
    public static function leerFormulario(array $post): array
    {
        $valores = [];
        foreach (array_keys(self::CAMPOS) as $campo) {
            $valores[$campo] = self::limpiar($post[$campo] ?? '');
        }
        return $valores;
    }

    /**
     * Validación en el servidor (R-09.5, R-10.2). Devuelve [campo => mensaje];
     * vacío si todo es válido. No escribe nada.
     */
    public static function validar(array $valores): array
    {
        $errores = [];
        foreach (self::CAMPOS as $campo => [$etiqueta, $maximo]) {
            $valor = $valores[$campo] ?? '';
            if (!mb_check_encoding($valor, 'UTF-8')) {
                $errores[$campo] = "«{$etiqueta}» contiene caracteres no válidos (se espera texto UTF-8).";
                continue;
            }
            if (in_array($campo, self::OBLIGATORIOS, true) && $valor === '') {
                $errores[$campo] = "«{$etiqueta}» es obligatorio y no puede quedar vacío ni con solo espacios.";
                continue;
            }
            if (mb_strlen($valor) > $maximo) {
                $errores[$campo] = "«{$etiqueta}» admite como máximo {$maximo} caracteres.";
                continue;
            }
            if (isset(self::OPCIONES[$campo]) && !array_key_exists($valor, self::OPCIONES[$campo])) {
                $errores[$campo] = "«{$etiqueta}» tiene un valor no permitido.";
            }
        }
        return $errores;
    }

    public function obtener(): ?array
    {
        return Database::consultarUno(
            'SELECT id, cliente, pais, oferta, ruta, objetivo, hito, profundidad, modo,
                    formato_reporte, via_oficial_rfq
               FROM expediente
              WHERE es_unico = 1'
        );
    }

    /**
     * Crea el expediente único y su matriz de 9 celdas en una sola transacción
     * (R-09.4, R-10.3). Si algo falla, no queda nada guardado.
     */
    public function crear(array $v): int
    {
        return Database::transaccion(function (PDO $pdo) use ($v): int {
            $pdo->prepare(
                'INSERT INTO expediente (cliente, pais, oferta, ruta, objetivo, hito,
                                         profundidad, modo, formato_reporte, via_oficial_rfq)
                 VALUES (:cliente, :pais, :oferta, :ruta, :objetivo, :hito,
                         :profundidad, :modo, :formato_reporte, :via_oficial_rfq)'
            )->execute([
                ':cliente' => $v['cliente'], ':pais' => $v['pais'], ':oferta' => $v['oferta'],
                ':ruta' => $v['ruta'], ':objetivo' => $v['objetivo'], ':hito' => $v['hito'],
                ':profundidad' => $v['profundidad'], ':modo' => $v['modo'],
                ':formato_reporte' => $v['formato_reporte'], ':via_oficial_rfq' => $v['via_oficial_rfq'],
            ]);
            $expedienteId = (int) $pdo->lastInsertId();

            $pdo->prepare('INSERT INTO matriz_investigacion (expediente_id) VALUES (:expediente_id)')
                ->execute([':expediente_id' => $expedienteId]);
            $matrizId = (int) $pdo->lastInsertId();

            $insertarCelda = $pdo->prepare(
                'INSERT INTO celda_matriz (matriz_id, familia, nivel, identificador, aplica, prioridad,
                                           consulta_es, consulta_en)
                 VALUES (:matriz_id, :familia, :nivel, :identificador, 1, :prioridad,
                         :consulta_es, :consulta_en)'
            );
            foreach (self::CELDAS as [$familia, $nivel, $prioridad, $consultaEs, $consultaEn]) {
                $insertarCelda->execute([
                    ':matriz_id' => $matrizId, ':familia' => $familia, ':nivel' => $nivel,
                    ':identificador' => $familia . ' · ' . $nivel, ':prioridad' => $prioridad,
                    ':consulta_es' => $consultaEs, ':consulta_en' => $consultaEn,
                ]);
            }
            return $expedienteId;
        });
    }

    /**
     * Actualiza el expediente y registra en historial_expediente cada campo
     * que cambió (R-09.2), incluida la transición R00 → R01 (R-09.3).
     * Todo en una transacción: o se guardan el cambio y su historial, o nada.
     * Devuelve el número de campos modificados.
     */
    public function actualizar(array $anterior, array $v): int
    {
        $cambios = [];
        foreach (array_keys(self::CAMPOS) as $campo) {
            if ((string) $anterior[$campo] !== $v[$campo]) {
                $cambios[$campo] = [(string) $anterior[$campo], $v[$campo]];
            }
        }
        if ($cambios === []) {
            return 0;
        }

        Database::transaccion(function (PDO $pdo) use ($anterior, $v, $cambios): void {
            $pdo->prepare(
                'UPDATE expediente
                    SET cliente = :cliente, pais = :pais, oferta = :oferta, ruta = :ruta,
                        objetivo = :objetivo, hito = :hito, profundidad = :profundidad,
                        modo = :modo, formato_reporte = :formato_reporte,
                        via_oficial_rfq = :via_oficial_rfq
                  WHERE id = :id'
            )->execute([
                ':cliente' => $v['cliente'], ':pais' => $v['pais'], ':oferta' => $v['oferta'],
                ':ruta' => $v['ruta'], ':objetivo' => $v['objetivo'], ':hito' => $v['hito'],
                ':profundidad' => $v['profundidad'], ':modo' => $v['modo'],
                ':formato_reporte' => $v['formato_reporte'], ':via_oficial_rfq' => $v['via_oficial_rfq'],
                ':id' => $anterior['id'],
            ]);

            $registrar = $pdo->prepare(
                'INSERT INTO historial_expediente (expediente_id, campo, valor_anterior, valor_nuevo, fecha_hora)
                 VALUES (:expediente_id, :campo, :valor_anterior, :valor_nuevo, :fecha_hora)'
            );
            $fechaHora = date('Y-m-d H:i:s');
            foreach ($cambios as $campo => [$valorAnterior, $valorNuevo]) {
                $registrar->execute([
                    ':expediente_id' => $anterior['id'], ':campo' => $campo,
                    ':valor_anterior' => $valorAnterior, ':valor_nuevo' => $valorNuevo,
                    ':fecha_hora' => $fechaHora,
                ]);
            }
        });
        return count($cambios);
    }

    /** Acciones del plan R01 del expediente, solo lectura (P1). */
    public function acciones(int $expedienteId): array
    {
        return Database::consultar(
            'SELECT id, paso, responsable, estado_accion
               FROM accion
              WHERE expediente_id = :expediente_id
              ORDER BY id',
            [':expediente_id' => $expedienteId]
        );
    }

    public function historial(int $expedienteId): array
    {
        return Database::consultar(
            'SELECT campo, valor_anterior, valor_nuevo, fecha_hora
               FROM historial_expediente
              WHERE expediente_id = :expediente_id
              ORDER BY fecha_hora DESC, id DESC',
            [':expediente_id' => $expedienteId]
        );
    }
}
