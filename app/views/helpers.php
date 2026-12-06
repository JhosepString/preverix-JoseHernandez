<?php
declare(strict_types=1);

/**
 * Funciones de vista. Regla: TODA salida de datos pasa por e().
 */

/** Escapa un valor para HTML (texto y atributos). */
function e(mixed $valor): string
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Quita espacios al inicio y al final (incluidos tabuladores, saltos y
 * espacios no separables). Un texto que no es UTF-8 se devuelve tal cual
 * para que la validación lo rechace con su propio mensaje.
 */
function limpiarTexto(mixed $valor): string
{
    if (!is_string($valor)) {
        return '';
    }
    if (!mb_check_encoding($valor, 'UTF-8')) {
        return $valor;
    }
    return preg_replace('/^[\s\x{00A0}\x{200B}]+|[\s\x{00A0}\x{200B}]+$/u', '', $valor) ?? '';
}

/** URL interna construida desde BASE_URL (el puerto 81 rompe las rutas a mano). */
function url(string $ruta = 'inicio', array $parametros = []): string
{
    $base = rtrim(BASE_URL, '/') . '/';
    if ($ruta === 'inicio' && $parametros === []) {
        return $base;
    }
    return $base . '?' . http_build_query(['r' => $ruta] + $parametros);
}

/** URL de un recurso estático de app/public (css, js). */
function recurso(string $ruta): string
{
    return rtrim(BASE_URL, '/') . '/' . ltrim($ruta, '/');
}

/** Renderiza una vista de app/views dentro del layout. */
function renderizar(string $vista, array $datos = [], string $titulo = 'PREVERIX'): void
{
    $archivo = APP_DIR . '/views/' . $vista . '.php';
    if (!preg_match('/^[a-z_]+$/', $vista) || !is_file($archivo)) {
        throw new RuntimeException('Vista inexistente.');
    }
    extract($datos, EXTR_SKIP);
    ob_start();
    require $archivo;
    $contenido = ob_get_clean();
    require APP_DIR . '/views/layout.php';
}

// ---------------------------------------------------------------------
// Etiquetas de estado (valores exactos de reglas-preverix.md)
// ---------------------------------------------------------------------

const ESTADOS_EVIDENCIA = [
    'confirmado_cliente'        => 'Confirmado por el cliente',
    'declarado_profesional'     => 'Declarado por profesional',
    'corroborado_independiente' => 'Corroborado de forma independiente',
    'reportado_tercero'         => 'Reportado por tercero',
    'sugerido_preverix'         => 'Sugerido por PREVERIX',
    'pendiente_conflicto'       => 'Pendiente o en conflicto',
    'validado_usuario'          => 'Validado por el usuario',
];

const VIGENCIAS = [
    'vigente'            => 'Vigente',
    'vigencia_pendiente' => 'Vigencia pendiente',
    'historico'          => 'Dato histórico',
];

/** Etiqueta de estado de evidencia; cada estado tiene su propia clase CSS. */
function etiquetaEstado(string $estado): string
{
    if (!isset(ESTADOS_EVIDENCIA[$estado])) {
        return '<span class="etiqueta">' . e($estado) . '</span>';
    }
    return '<span class="etiqueta estado estado-' . e($estado) . '">'
        . e(ESTADOS_EVIDENCIA[$estado]) . '</span>';
}

/** Etiqueta de vigencia. */
function etiquetaVigencia(string $vigencia): string
{
    if (!isset(VIGENCIAS[$vigencia])) {
        return '<span class="etiqueta">' . e($vigencia) . '</span>';
    }
    return '<span class="etiqueta vigencia vigencia-' . e($vigencia) . '">'
        . e(VIGENCIAS[$vigencia]) . '</span>';
}

/** Etiqueta «Simulado» para todo registro con código DEMO- (Documento 3, 3.3). */
function etiquetaSimulado(): string
{
    return '<span class="etiqueta simulado" title="Dato simulado (código DEMO-)">Simulado</span>';
}

/** INV-8: un registro es simulado si su código o identificador empieza por DEMO-. */
function esCodigoDemo(?string $codigo): bool
{
    return $codigo !== null && str_starts_with($codigo, 'DEMO-');
}

/** Devuelve la etiqueta «Simulado» solo si el código es DEMO-. */
function etiquetaSiSimulado(?string $codigo): string
{
    return esCodigoDemo($codigo) ? etiquetaSimulado() : '';
}

// ---------------------------------------------------------------------
// Protección CSRF para los formularios (P1 y P4)
// ---------------------------------------------------------------------

function tokenCsrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function campoCsrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e(tokenCsrf()) . '">';
}

function csrfValido(): bool
{
    $enviado = $_POST['csrf'] ?? '';
    return is_string($enviado) && hash_equals(tokenCsrf(), $enviado);
}
