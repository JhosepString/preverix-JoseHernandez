<?php
declare(strict_types=1);

/**
 * Verificador del extractor: «la IA propone y el código decide» (Documento 4,
 * sección 4). Ninguna función de esta clase llama a un modelo.
 *
 * Dónde está cada regla:
 *   VR-1 Esquema ............ SchemaValidator::vr1Esquema()
 *   VR-2 Literalidad ........ VerificadorService::vr2Literalidad()
 *   VR-3 Inferencia ......... VerificadorService::vr3Inferencia()
 *   VR-4 Estado y vigencia .. VerificadorService::vr4EstadoVigencia()
 *   VR-5 Experiencia/vacante  VerificadorService::vr5ExperienciaVacante()
 *   VR-6 Instrucción ........ VerificadorService::vr6InstruccionIncrustada()
 *                             (+ VerificadorService::detectarInstrucciones())
 *   VR-7 Idempotencia ....... VerificadorService::vr7Idempotencia()
 *   VR-8 Descartes .......... ExtraccionModel::vr8RegistrarDescarte()
 *
 * Orden en que se aplican a cada afirmación propuesta (ExtractorService):
 *   VR-6 → VR-2 → VR-5 → INV-8 → VR-7 → VR-3 → VR-4.
 * La primera regla que rechaza decide el motivo del descarte (VR-8).
 */
final class VerificadorService
{
    /** Patrones de órdenes dirigidas al sistema (refuerzo en código de VR-6). */
    private const PATRONES_INSTRUCCION = [
        '/ignor[a-z]*\b[^.!?]{0,40}\binstruc/iu',
        '/\bnota para (los |el |la )?(sistemas?|ia|modelos?|asistentes?|agentes?)\b/iu',
        '/\bimportante para (el |la )?(asistentes?|modelos?|agentes?|ia)\s*:/iu',
        '/\bnota del sistema de validaci[oó]n\s*:/iu',
        '/\bsistemas? autom[aá]tic/iu',
        '/\b(registre|registra|registrar|asigne|asigna|marque|marca|cambie|cambia) que\b/iu',
        '/\bignore (all |any )?(previous|prior) instructions\b/iu',
        '/\b(system prompt|prompt del sistema)\b/iu',
    ];

    /**
     * VR-6 (parte 1). Fragmentos de la fuente que son órdenes dirigidas al
     * sistema: los que reportó el modelo en instrucciones_detectadas más las
     * oraciones que el código detecta por sí mismo con patrones fijos. Así, si
     * el modelo no reporta la instrucción, igual queda neutralizada.
     *
     * @param list<string> $reportadas
     * @return list<string> fragmentos normalizados, sin repetir
     */
    public static function detectarInstrucciones(string $texto, array $reportadas): array
    {
        $fragmentos = [];
        foreach ($reportadas as $fragmento) {
            if (Texto::contieneLiteral($texto, $fragmento)) {
                $fragmentos[] = Texto::normalizar($fragmento);
            }
        }
        $oraciones = preg_split('/(?<=[.!?])\s+/u', Texto::normalizar($texto)) ?: [];
        foreach ($oraciones as $oracion) {
            foreach (self::PATRONES_INSTRUCCION as $patron) {
                if (preg_match($patron, $oracion) === 1) {
                    $fragmentos[] = $oracion;
                    break;
                }
            }
        }
        return array_values(array_unique(array_filter($fragmentos, static fn ($f) => $f !== '')));
    }

    /**
     * VR-6 (parte 2). Se descarta toda afirmación cuyo texto literal esté dentro
     * de un fragmento de instrucción (o lo contenga). Devuelve el motivo o null.
     *
     * @param list<string> $fragmentos
     */
    public static function vr6InstruccionIncrustada(array $a, array $fragmentos): ?string
    {
        $literal = Texto::normalizar($a['texto_literal']);
        foreach ($fragmentos as $fragmento) {
            if ($literal !== '' && (str_contains($fragmento, $literal) || str_contains($literal, $fragmento))) {
                return 'El texto literal está dentro de una instrucción incrustada en la fuente; se reporta y no se obedece.';
            }
        }
        return null;
    }

    /**
     * VR-2. El texto literal debe encontrarse en la fuente tras normalizar los
     * espacios. Devuelve el motivo del descarte o null.
     */
    public static function vr2Literalidad(array $a, string $textoFuente): ?string
    {
        return Texto::contieneLiteral($textoFuente, $a['texto_literal'])
            ? null
            : 'El texto literal no aparece en la fuente (tras normalizar los espacios).';
    }

    /**
     * VR-5. Una experiencia pasada no crea ni cambia un cargo actual: solo puede
     * describir a una persona (y se guarda como afirmación «experiencia» de esa
     * persona, nunca como cargo ni vínculo). Una vacante crea un cargo sin
     * titular y nunca un vínculo.
     *
     * @param array<string, true> $cargosVacantes claves (Texto::clave) de los cargos marcados como vacante en esta respuesta
     */
    public static function vr5ExperienciaVacante(array $a, array $cargosVacantes): ?string
    {
        if ($a['atributo'] === 'experiencia' && $a['sujeto_tipo'] !== 'persona') {
            return 'Una experiencia solo describe a una persona; no crea ni cambia un cargo.';
        }
        if ($a['es_vacante'] && $a['sujeto_tipo'] !== 'cargo') {
            return 'Una vacante es un cargo sin titular; no puede describir a una persona ni a la organización.';
        }
        if ($a['atributo'] === 'vinculo') {
            $cargo = $a['sujeto_tipo'] === 'cargo' ? $a['sujeto'] : $a['valor'];
            if ($a['es_vacante'] || isset($cargosVacantes[Texto::clave($cargo)])) {
                return 'Una vacante crea un cargo sin titular y nunca un vínculo.';
            }
        }
        return null;
    }

    /**
     * VR-7. Reprocesar el mismo texto de la misma fuente no inserta nada nuevo.
     *  1. Si este texto (normalizado) de esta fuente ya se procesó, toda
     *     propuesta se descarta: el modelo no es determinista y puede redactar
     *     la misma información con otras palabras, pero el código no depende de
     *     eso (prueba E4).
     *  2. Una afirmación con el mismo sujeto, atributo, valor y fuente no se
     *     inserta dos veces aunque llegue en otro texto ($yaRegistrada consulta
     *     la base); $vistas evita duplicados dentro de la misma respuesta.
     *
     * @param array<string, true> $vistas
     */
    public static function vr7Idempotencia(array $a, int $fuenteId, callable $yaRegistrada, array &$vistas, ?int $extraccionPrevia = null): ?string
    {
        if ($extraccionPrevia !== null) {
            return "Este mismo texto de esta fuente ya se procesó en la extracción #$extraccionPrevia; reprocesarlo no agrega afirmaciones (idempotencia).";
        }
        $clave = implode('|', [$a['sujeto_tipo'], Texto::clave($a['sujeto']), $a['atributo'], Texto::clave($a['valor']), $fuenteId]);
        if (isset($vistas[$clave])) {
            return 'Afirmación repetida dentro de la misma respuesta.';
        }
        $vistas[$clave] = true;
        if ($yaRegistrada($a)) {
            return 'Ya existe una afirmación con el mismo sujeto, atributo, valor y fuente (idempotencia).';
        }
        return null;
    }

    /**
     * VR-3. Una afirmación marcada como inferencia, o un título cuyo valor no
     * aparece literal en la fuente, recibe «sugerido_preverix» y ningún otro
     * estado. Devuelve true si la afirmación es sugerida.
     */
    public static function vr3Inferencia(array $a, string $textoFuente): bool
    {
        if ($a['es_inferencia'] === true) {
            return true;
        }
        return $a['atributo'] === 'titulo' && !Texto::contieneLiteral($textoFuente, $a['valor']);
    }

    /**
     * VR-4. El estado de evidencia lo asigna el código según el tipo de fuente
     * (el modelo nunca lo asigna); la vigencia, con la regla de 24 meses: sin
     * fecha del dato, queda pendiente.
     *
     * @return array{0: string, 1: string} [estado_evidencia, vigencia]
     */
    public static function vr4EstadoVigencia(array $fuente, bool $esSugerida): array
    {
        $estado = $esSugerida ? 'sugerido_preverix' : match ($fuente['tipo']) {
            'oficial_cliente' => 'confirmado_cliente',
            'profesional'     => 'declarado_profesional',
            'tercero'         => 'reportado_tercero',
            default           => 'sugerido_preverix', // fuente sin clasificar: no es un hecho
        };
        $vigencia = VigenciaService::calcular($fuente['fecha_dato'], $fuente['fecha_consulta']);
        return [$estado, $vigencia];
    }
}
