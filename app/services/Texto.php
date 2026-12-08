<?php
declare(strict_types=1);

/**
 * Normalización de texto que usa el verificador (VR-2, VR-6, VR-7).
 * Sin IA: funciones puras.
 */
final class Texto
{
    /**
     * Normaliza los espacios (Documento 4, VR-2): todo bloque de espacios,
     * tabuladores, saltos de línea y espacios no separables se reduce a un solo
     * espacio, y se quitan los del inicio y el final. Si está disponible la
     * extensión intl, además se lleva el texto a la forma Unicode NFC, para
     * que una tilde escrita de dos formas distintas no rompa la comparación.
     * No cambia mayúsculas, tildes ni puntuación: la comparación es literal.
     */
    public static function normalizar(string $texto): string
    {
        if (class_exists('Normalizer')) {
            $texto = Normalizer::normalize($texto, Normalizer::FORM_C) ?: $texto;
        }
        $texto = preg_replace('/[\s\x{00A0}\x{2007}\x{202F}\x{200B}]+/u', ' ', $texto) ?? $texto;
        return trim($texto);
    }

    /** ¿Aparece $fragmento literalmente dentro de $texto, tras normalizar los espacios? */
    public static function contieneLiteral(string $texto, string $fragmento): bool
    {
        $fragmento = self::normalizar($fragmento);
        return $fragmento !== '' && mb_strpos(self::normalizar($texto), $fragmento) !== false;
    }

    /** Clave de comparación para nombres y títulos (sin distinguir mayúsculas). */
    public static function clave(string $texto): string
    {
        return mb_strtolower(self::normalizar($texto));
    }
}
