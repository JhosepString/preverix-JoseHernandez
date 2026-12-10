<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/PlanModel.php';

final class PlanValidator
{
    public const ADVERTENCIA = 'El plan no garantiza una solicitud de cotización.';

    private const CAMPOS_PLAN = ['plan_r01', 'vacios_que_limitan_el_plan', 'advertencia'];
    private const CAMPOS_PASO = [
        'paso', 'accion', 'cargo_o_canal', 'pertinencia', 'confianza',
        'afirmaciones_citadas', 'es_verificacion', 'simulado',
    ];
    private const HITOS = ['registro', 'categoria', 'interlocutor', 'presentacion', 'evaluacion', 'solicitud de cotizacion'];
    private const ESTADOS_VERIFICACION = ['sugerido_preverix', 'pendiente_conflicto'];

    public function __construct(private readonly PlanEvidenceLookup $modelo = new PlanModel())
    {
    }

    /** @return array{?array, list<string>} */
    public function validar(string $json): array
    {
        try {
            $entrada = json_decode($json, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [null, ['Pegue un JSON válido.']];
        }
        if (!$entrada instanceof stdClass) {
            return [null, ['El plan debe ser un objeto JSON.']];
        }

        $errores = [];
        if (!$this->clavesExactas($entrada, self::CAMPOS_PLAN)) {
            $errores[] = 'El objeto debe contener exactamente plan_r01, vacios_que_limitan_el_plan y advertencia.';
        }
        if (($entrada->advertencia ?? null) !== self::ADVERTENCIA) {
            $errores[] = 'La advertencia debe ser exactamente: ' . self::ADVERTENCIA;
        }
        $vacios = $entrada->vacios_que_limitan_el_plan ?? null;
        if (!is_array($vacios) || array_filter($vacios, fn ($vacio) => !$this->texto($vacio)) !== []) {
            $errores[] = 'vacios_que_limitan_el_plan debe ser una lista de textos no vacíos.';
        }
        $pasos = $entrada->plan_r01 ?? null;
        if (!is_array($pasos) || count($pasos) < 5 || count($pasos) > 8) {
            $errores[] = 'plan_r01 debe ser una lista de entre 5 y 8 pasos.';
        }

        $acciones = [];
        $plan = [];
        foreach (is_array($pasos) ? $pasos : [] as $indice => $paso) {
            $numero = $indice + 1;
            if (!$paso instanceof stdClass) {
                $errores[] = "Paso {$numero}: debe ser un objeto.";
                continue;
            }
            $pasoValidado = (array) $paso;
            $this->validarPaso($paso, $numero, $errores);
            if ($this->texto($paso->accion ?? null)) {
                $acciones[] = $paso->accion;
                $pasoValidado['accion'] = trim($paso->accion);
            }
            $plan[] = $pasoValidado;
        }
        if (is_array($pasos)) {
            $this->validarHitos($acciones, $errores);
        }
        if ($errores !== []) {
            return [null, $errores];
        }

        return [[
            'plan_r01' => $plan,
            'vacios_que_limitan_el_plan' => $vacios,
            'advertencia' => self::ADVERTENCIA,
        ], []];
    }

    private function validarPaso(stdClass $paso, int $numero, array &$errores): void
    {
        $contexto = "Paso {$numero}: ";
        if (!$this->clavesExactas($paso, self::CAMPOS_PASO)) {
            $errores[] = $contexto . 'debe incluir exactamente los ocho campos del contrato R01.';
        }
        if (($paso->paso ?? null) !== $numero) {
            $errores[] = $contexto . "paso debe ser el entero {$numero} (numeración consecutiva desde 1).";
        }
        if (!$this->texto($paso->accion ?? null)) {
            $errores[] = $contexto . 'accion debe ser un texto no vacío.';
        } elseif (mb_strlen(trim($paso->accion), 'UTF-8') > 255) {
            $errores[] = $contexto . 'accion admite hasta 255 caracteres.';
        }
        $destino = $paso->cargo_o_canal ?? null;
        if (!$this->texto($destino)
            || ($this->modelo->cargo(trim($destino)) === null && $this->modelo->canal(trim($destino)) === null)) {
            $errores[] = $contexto . 'cargo_o_canal debe identificar un cargo existente o un canal oficial registrado.';
        }
        if (!in_array($paso->pertinencia ?? null, ['alta', 'media', 'baja'], true)) {
            $errores[] = $contexto . 'pertinencia debe ser alta, media o baja.';
        }
        if (!is_bool($paso->es_verificacion ?? null)) {
            $errores[] = $contexto . 'es_verificacion debe ser un booleano.';
        }
        if (!is_bool($paso->simulado ?? null)) {
            $errores[] = $contexto . 'simulado debe ser un booleano.';
        }
        if (in_array($paso->confianza ?? null, self::ESTADOS_VERIFICACION, true) && ($paso->es_verificacion ?? null) !== true) {
            $errores[] = $contexto . 'la evidencia sugerida o en conflicto requiere es_verificacion = true.';
        }
        $this->validarCitas($paso, $contexto, $errores);
    }

    private function validarCitas(stdClass $paso, string $contexto, array &$errores): void
    {
        $citas = $paso->afirmaciones_citadas ?? null;
        if (!is_array($citas) || $citas === []) {
            $errores[] = $contexto . 'afirmaciones_citadas debe ser una lista no vacía de códigos.';
            return;
        }
        $tieneAf = false;
        $primeraAf = null;
        $simulado = false;
        $codigos = [];
        foreach ($citas as $indice => $codigo) {
            if (!$this->texto($codigo)) {
                $errores[] = $contexto . 'la cita ' . ($indice + 1) . ' debe ser un código de texto no vacío.';
                continue;
            }
            $codigos[] = $codigo;
            if (preg_match('/\AAF-([1-9][0-9]*)\z/', $codigo, $partes)) {
                $afirmacion = strlen($partes[1]) <= 10 && (int) $partes[1] <= 2147483647
                    ? $this->modelo->afirmacion((int) $partes[1])
                    : null;
                if (!$tieneAf) {
                    $primeraAf = $afirmacion;
                    $tieneAf = true;
                }
                if ($afirmacion === null) {
                    $errores[] = $contexto . "la afirmación {$codigo} no existe.";
                } elseif ((bool) $afirmacion['simulado']) {
                    $simulado = true;
                }
                continue;
            }
            $cargo = $this->modelo->cargo($codigo);
            if ($cargo === null) {
                $errores[] = $contexto . "el código citado {$codigo} no identifica una afirmación ni un cargo.";
            } elseif (str_starts_with($cargo['codigo'], 'DEMO-')) {
                $simulado = true;
            }
        }
        if (mb_strlen(implode(', ', $codigos), 'UTF-8') > 255) {
            $errores[] = $contexto . 'las citas separadas por coma y espacio admiten hasta 255 caracteres.';
        }
        if (!$tieneAf) {
            $errores[] = $contexto . 'cite al menos una afirmación AF-<id> para comprobar confianza.';
        } elseif ($primeraAf !== null && ($paso->confianza ?? null) !== $primeraAf['estado_evidencia']) {
            $errores[] = $contexto . 'confianza debe coincidir con el estado de evidencia de la primera afirmación AF citada.';
        }
        if ($simulado && ($paso->simulado ?? null) !== true) {
            $errores[] = $contexto . 'una cita simulada requiere simulado = true.';
        }
    }

    private function validarHitos(array $acciones, array &$errores): void
    {
        $texto = mb_strtolower(implode('. ', $acciones), 'UTF-8');
        $texto = strtr($texto, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
        $texto = preg_replace('/\p{Mn}/u', '', $texto);
        $texto = preg_replace('/\s+/u', ' ', $texto);
        foreach (self::HITOS as $hito) {
            if (!preg_match('/\b' . preg_quote($hito, '/') . '\b/u', $texto)) {
                $errores[] = "Falta el hito R01 «{$hito}» en el texto de las acciones.";
            }
        }
    }

    private function clavesExactas(stdClass $objeto, array $claves): bool
    {
        $recibidas = array_keys((array) $objeto);
        return count($recibidas) === count($claves) && array_diff($claves, $recibidas) === [];
    }

    private function texto(mixed $valor): bool
    {
        return is_string($valor) && preg_match('/[^\s\x{200B}\x{0000}]/u', $valor) === 1;
    }
}
