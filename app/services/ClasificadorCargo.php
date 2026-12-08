<?php
declare(strict_types=1);

/**
 * Ubica en familia y nivel un cargo nuevo que crea el extractor, con reglas
 * fijas sobre su título (sin IA). Si ninguna regla aplica, devuelve null:
 * el cargo queda «sin clasificar» y nunca se inventa (enmienda E12).
 */
final class ClasificadorCargo
{
    /** Palabras del título → familia (se revisan en este orden). */
    private const FAMILIAS = [
        'contratos'              => ['contrato', 'contracts', 'contract'],
        'materiales y almacenes' => ['almacen', 'inventario', 'materiales', 'warehouse', 'inventory', 'logistica'],
        'compras de bienes'      => ['compra', 'comprador', 'abastecimiento', 'procurement', 'purchasing', 'buyer', 'suministro', 'supply'],
        'usuario técnico'        => ['mantenimiento', 'maintenance', 'confiabilidad', 'planta', 'ingenier', 'operaciones'],
    ];

    /** Palabras del título → nivel. */
    private const NIVELES = [
        'gerencia'                    => ['gerente', 'gerencia', 'manager', 'director'],
        'jefatura o superintendencia' => ['jefe', 'jefatura', 'superintendente', 'superintendencia', 'superintendent', 'head', 'lead'],
        'profesional'                 => ['analista', 'especialista', 'comprador', 'ingeniero', 'specialist', 'analyst', 'buyer', 'engineer', 'asistente', 'planner', 'planificador'],
    ];

    /** @return array{0: ?string, 1: ?string} [familia, nivel] */
    public static function clasificar(string $titulo): array
    {
        $t = self::simplificar($titulo);
        return [self::buscar($t, self::FAMILIAS), self::buscar($t, self::NIVELES)];
    }

    private static function buscar(string $titulo, array $reglas): ?string
    {
        foreach ($reglas as $valor => $palabras) {
            foreach ($palabras as $palabra) {
                if (str_contains($titulo, $palabra)) {
                    return $valor;
                }
            }
        }
        return null;
    }

    /** Minúsculas y sin tildes, para comparar palabras clave. */
    private static function simplificar(string $texto): string
    {
        $texto = mb_strtolower($texto);
        return strtr($texto, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    }
}
