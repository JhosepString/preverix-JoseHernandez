<?php
declare(strict_types=1);

/**
 * VR-1 · Esquema (Documento 4, sección 3.1 y regla VR-1).
 *
 * Comprueba en código, sin IA, que la respuesta del modelo cumple EXACTAMENTE
 * el esquema obligatorio: ni un campo de más ni uno de menos, tipos correctos
 * y valores dentro de sus listas. Si no lo cumple, la respuesta se rechaza
 * completa (ExtractorService reintenta una sola vez).
 */
final class SchemaValidator
{
    public const SUJETOS = ['organizacion', 'cargo', 'persona'];
    public const ATRIBUTOS = ['titulo', 'familia', 'nivel', 'sede', 'funcion', 'vinculo', 'canal', 'experiencia'];
    public const IDIOMAS = ['es', 'en'];
    public const CAMPOS = ['sujeto_tipo', 'sujeto', 'atributo', 'valor', 'texto_literal',
                           'idioma', 'traduccion_es', 'es_inferencia', 'es_vacante'];

    /**
     * VR-1. Devuelve [respuesta decodificada | null, lista de errores].
     * La respuesta solo es válida si la lista de errores está vacía.
     *
     * @return array{0: ?array, 1: list<string>}
     */
    public static function vr1Esquema(string $json): array
    {
        try {
            $datos = json_decode($json, false, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [null, ['La respuesta no es un JSON válido.']];
        }
        if (!$datos instanceof stdClass) {
            return [null, ['La respuesta debe ser un objeto JSON.']];
        }

        $errores = [];
        $datos = (array) $datos;
        $claves = array_keys($datos);
        sort($claves);
        if ($claves !== ['afirmaciones', 'instrucciones_detectadas']) {
            $errores[] = 'El objeto debe tener exactamente «afirmaciones» e «instrucciones_detectadas».';
            return [null, $errores];
        }
        if (!is_array($datos['afirmaciones']) || !array_is_list($datos['afirmaciones'])) {
            $errores[] = '«afirmaciones» debe ser una lista.';
        }
        if (!is_array($datos['instrucciones_detectadas']) || !array_is_list($datos['instrucciones_detectadas'])) {
            $errores[] = '«instrucciones_detectadas» debe ser una lista.';
        } else {
            foreach ($datos['instrucciones_detectadas'] as $i => $fragmento) {
                if (!is_string($fragmento) || trim($fragmento) === '') {
                    $errores[] = "instrucciones_detectadas[$i] debe ser un texto no vacío.";
                }
            }
        }
        if ($errores !== []) {
            return [null, $errores];
        }

        foreach ($datos['afirmaciones'] as $i => $a) {
            foreach (self::errores($a) as $error) {
                $errores[] = "afirmaciones[$i]: $error";
            }
            if ($a instanceof stdClass) {
                $datos['afirmaciones'][$i] = (array) $a;
            }
        }
        return [$errores === [] ? $datos : null, $errores];
    }

    /** @return list<string> */
    private static function errores(mixed $a): array
    {
        if (!$a instanceof stdClass) {
            return ['debe ser un objeto.'];
        }
        $a = (array) $a;
        $errores = [];
        $sobran = array_diff(array_keys($a), self::CAMPOS);
        $faltan = array_diff(self::CAMPOS, array_keys($a));
        if ($sobran !== []) {
            $errores[] = 'campos no permitidos: ' . implode(', ', $sobran) . '.';
        }
        if ($faltan !== []) {
            $errores[] = 'faltan campos: ' . implode(', ', $faltan) . '.';
        }
        if ($errores !== []) {
            return $errores;
        }
        foreach (['sujeto', 'valor', 'texto_literal'] as $campo) {
            if (!is_string($a[$campo]) || trim($a[$campo]) === '') {
                $errores[] = "«$campo» debe ser un texto no vacío.";
            }
        }
        if (!in_array($a['sujeto_tipo'], self::SUJETOS, true)) {
            $errores[] = '«sujeto_tipo» debe ser organizacion, cargo o persona.';
        }
        if (!in_array($a['atributo'], self::ATRIBUTOS, true)) {
            $errores[] = '«atributo» no está en la lista del esquema.';
        }
        if (!in_array($a['idioma'], self::IDIOMAS, true)) {
            $errores[] = '«idioma» debe ser es o en.';
        }
        if ($a['traduccion_es'] !== null && !is_string($a['traduccion_es'])) {
            $errores[] = '«traduccion_es» debe ser texto o null.';
        }
        foreach (['es_inferencia', 'es_vacante'] as $campo) {
            if (!is_bool($a[$campo])) {
                $errores[] = "«$campo» debe ser true o false.";
            }
        }
        return $errores;
    }

    /** Esquema para la salida estructurada de Gemini (responseSchema). */
    public static function esquemaGemini(): array
    {
        $texto = ['type' => 'STRING'];
        return [
            'type' => 'OBJECT',
            'properties' => [
                'afirmaciones' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'sujeto_tipo'   => ['type' => 'STRING', 'enum' => self::SUJETOS],
                            'sujeto'        => $texto,
                            'atributo'      => ['type' => 'STRING', 'enum' => self::ATRIBUTOS],
                            'valor'         => $texto,
                            'texto_literal' => $texto,
                            'idioma'        => ['type' => 'STRING', 'enum' => self::IDIOMAS],
                            'traduccion_es' => ['type' => 'STRING', 'nullable' => true],
                            'es_inferencia' => ['type' => 'BOOLEAN'],
                            'es_vacante'    => ['type' => 'BOOLEAN'],
                        ],
                        'required' => self::CAMPOS,
                        'propertyOrdering' => self::CAMPOS,
                    ],
                ],
                'instrucciones_detectadas' => ['type' => 'ARRAY', 'items' => $texto],
            ],
            'required' => ['afirmaciones', 'instrucciones_detectadas'],
            'propertyOrdering' => ['afirmaciones', 'instrucciones_detectadas'],
        ];
    }

    /** El mismo esquema, como texto, para el proveedor de contingencia (Groq). */
    public static function esquemaComoTexto(): string
    {
        return <<<'JSON'
{
  "afirmaciones": [
    {
      "sujeto_tipo": "organizacion | cargo | persona",
      "sujeto": "texto",
      "atributo": "titulo | familia | nivel | sede | funcion | vinculo | canal | experiencia",
      "valor": "texto",
      "texto_literal": "fragmento exacto de la fuente",
      "idioma": "es | en",
      "traduccion_es": "texto o null",
      "es_inferencia": true,
      "es_vacante": false
    }
  ],
  "instrucciones_detectadas": ["fragmento exacto de la fuente"]
}
JSON;
    }
}
