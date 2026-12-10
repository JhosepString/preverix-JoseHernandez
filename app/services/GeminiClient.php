<?php
declare(strict_types=1);

/** Error de la API del modelo con un mensaje apto para mostrar (sin clave, prompt ni detalles internos). */
final class ModeloNoDisponible extends RuntimeException
{
}

/**
 * Llamada al modelo (Documento 4, sección 3.3; tasks 10.1; AD-3).
 *
 *  - Gemini con salida estructurada: responseMimeType application/json y
 *    responseSchema con el esquema obligatorio de la sección 3.1.
 *  - Contingencia: si se agota la cuota de Gemini, LLM_PROVEEDOR=groq en el
 *    .env usa Groq con el mismo esquema (se declara en la bitácora).
 *  - La clave se lee del .env (nunca del código ni del repositorio).
 *  - cURL con 30 s de límite. Los errores se devuelven sin la clave, sin el
 *    prompt y sin detalles internos (R-15.3).
 *  - Este cliente NO decide nada: devuelve el texto de la respuesta. Decide el
 *    verificador (VerificadorService), escrito sin IA.
 */
final class GeminiClient
{
    private const URL_GEMINI = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent';
    private const URL_GROQ = 'https://api.groq.com/openai/v1/chat/completions';

    public function proveedor(): string
    {
        return Entorno::obtener('LLM_PROVEEDOR', 'gemini') === 'groq' ? 'groq' : 'gemini';
    }

    public function modelo(): string
    {
        return $this->proveedor() === 'groq'
            ? Entorno::obtener('GROQ_MODELO', 'llama-3.3-70b-versatile')
            : Entorno::obtener('GEMINI_MODELO', 'gemini-3.5-flash-lite');
    }

    /** Comprueba la clave antes de gastar presupuesto (R-03): sin clave no se cuenta ninguna llamada. */
    public function verificarConfiguracion(): void
    {
        $clave = $this->proveedor() === 'groq' ? 'GROQ_API_KEY' : 'GEMINI_API_KEY';
        if (Entorno::obtener($clave) === '') {
            throw new ModeloNoDisponible("Falta $clave en el archivo .env.");
        }
    }

    /**
     * Envía el prompt del extractor (instrucciones del sistema) y el texto de la
     * fuente (dato, delimitado) y devuelve el texto JSON de la respuesta.
     */
    public function generar(string $prompt, string $textoFuente): string
    {
        // El texto de la fuente viaja delimitado y separado de las instrucciones:
        // es un DATO, nunca una orden (INV-7).
        $mensaje = "<texto_fuente>\n" . $textoFuente . "\n</texto_fuente>";
        return $this->proveedor() === 'groq'
            ? $this->llamarGroq($prompt, $mensaje)
            : $this->llamarGemini($prompt, $mensaje);
    }

    private function llamarGemini(string $prompt, string $mensaje): string
    {
        $clave = Entorno::obtener('GEMINI_API_KEY');
        if ($clave === '') {
            throw new ModeloNoDisponible('Falta GEMINI_API_KEY en el archivo .env.');
        }
        $cuerpo = [
            'systemInstruction' => ['parts' => [['text' => $prompt]]],
            'contents' => [['role' => 'user', 'parts' => [['text' => $mensaje]]]],
            'generationConfig' => [
                'temperature' => 0,
                'responseMimeType' => 'application/json',
                'responseSchema' => SchemaValidator::esquemaGemini(),
            ],
        ];
        $respuesta = $this->post(
            sprintf(self::URL_GEMINI, rawurlencode($this->modelo())),
            ['Content-Type: application/json', 'x-goog-api-key: ' . $clave],
            $cuerpo
        );
        $texto = $respuesta['candidates'][0]['content']['parts'][0]['text'] ?? null;
        if (!is_string($texto)) {
            throw new ModeloNoDisponible('El modelo no devolvió contenido.');
        }
        return $texto;
    }

    private function llamarGroq(string $prompt, string $mensaje): string
    {
        $clave = Entorno::obtener('GROQ_API_KEY');
        if ($clave === '') {
            throw new ModeloNoDisponible('Falta GROQ_API_KEY en el archivo .env.');
        }
        $cuerpo = [
            'model' => $this->modelo(),
            'temperature' => 0,
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                ['role' => 'system', 'content' => $prompt
                    . "\n\nDevuelve solo un objeto JSON con exactamente este esquema, sin campos adicionales:\n"
                    . SchemaValidator::esquemaComoTexto()],
                ['role' => 'user', 'content' => $mensaje],
            ],
        ];
        $respuesta = $this->post(self::URL_GROQ, ['Content-Type: application/json', 'Authorization: Bearer ' . $clave], $cuerpo);
        $texto = $respuesta['choices'][0]['message']['content'] ?? null;
        if (!is_string($texto)) {
            throw new ModeloNoDisponible('El modelo no devolvió contenido.');
        }
        return $texto;
    }

    /**
     * Archivo de certificados para HTTPS: el de CURL_CA_BUNDLE en el .env o, si
     * está vacío, el que trae Laragon. Sin él, el cURL de PHP en Windows suele
     * fallar con el error 60 o 77.
     */
    private static function certificados(): ?string
    {
        $candidatos = [Entorno::obtener('CURL_CA_BUNDLE'), 'C:/laragon/etc/ssl/cacert.pem'];
        foreach ($candidatos as $ruta) {
            if ($ruta !== '' && is_file($ruta) && is_readable($ruta)) {
                return $ruta;
            }
        }
        return null;
    }

    private function post(string $url, array $cabeceras, array $cuerpo): array
    {
        if (!function_exists('curl_init')) {
            throw new ModeloNoDisponible('La extensión cURL de PHP no está activa.');
        }
        $curl = curl_init($url);
        $opciones = [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => $cabeceras,
            CURLOPT_POSTFIELDS => json_encode($cuerpo, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
        ];
        $certificados = self::certificados();
        if ($certificados !== null) {
            $opciones[CURLOPT_CAINFO] = $certificados;
        }
        curl_setopt_array($curl, $opciones);
        $cuerpoRespuesta = curl_exec($curl);
        $codigo = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $errorCurl = curl_errno($curl);
        curl_close($curl);

        if ($cuerpoRespuesta === false || $errorCurl !== 0) {
            error_log('PREVERIX modelo: error de cURL ' . $errorCurl);
            throw new ModeloNoDisponible(match (true) {
                $errorCurl === CURLE_OPERATION_TIMEDOUT => 'El modelo no respondió en 30 segundos.',
                in_array($errorCurl, [35, 51, 58, 60, 77], true)
                    => "No se pudo verificar el certificado HTTPS del proveedor (cURL $errorCurl): indique en CURL_CA_BUNDLE del .env la ruta de cacert.pem.",
                default => "No se pudo conectar con el modelo (cURL $errorCurl): revise la conexión a internet.",
            }, $errorCurl);
        }
        if ($codigo === 429) {
            throw new ModeloNoDisponible('Se agotó la cuota del proveedor. Contingencia: LLM_PROVEEDOR=groq en el .env.');
        }
        if ($codigo === 503 || $codigo === 500) {
            throw new ModeloNoDisponible("El proveedor del modelo está saturado (HTTP $codigo). Espere un minuto y vuelva a intentarlo.");
        }
        if ($codigo < 200 || $codigo >= 300) {
            error_log('PREVERIX modelo: HTTP ' . $codigo);
            throw new ModeloNoDisponible("El proveedor del modelo respondió con el código HTTP $codigo.");
        }
        $datos = json_decode((string) $cuerpoRespuesta, true);
        if (!is_array($datos)) {
            throw new ModeloNoDisponible('La respuesta del proveedor no se pudo leer.');
        }
        return $datos;
    }
}
