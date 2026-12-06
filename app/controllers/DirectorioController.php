<?php
declare(strict_types=1);

require_once APP_DIR . '/models/DirectorioModel.php';

/**
 * P2 · Directorio (R-12.4, R-13, R-14): organización, cargos y personas con
 * sus afirmaciones vigentes y filtros combinables.
 */
final class DirectorioController
{
    public function mostrar(): void
    {
        $filtros = DirectorioModel::filtrosDesde($_GET);
        $filtraEvidencia = $filtros['estado'] !== [] || $filtros['vigencia'] !== [];
        $filtraCargo = $filtros['familia'] !== [] || $filtros['nivel'] !== [];

        $modelo = new DirectorioModel();
        $afirmacionesCargo = $modelo->afirmacionesPorSujeto('cargo', $filtros);
        $afirmacionesPersona = $modelo->afirmacionesPorSujeto('persona', $filtros);
        $titulares = $modelo->titularesPorCargo();
        $cargosDePersona = $modelo->cargosPorPersona();

        // Con filtro de estado o vigencia, solo se listan los registros que
        // tienen al menos una afirmación que lo cumple.
        $cargos = [];
        foreach ($modelo->cargos($filtros) as $cargo) {
            $id = (int) $cargo['id'];
            $cargo['afirmaciones'] = $afirmacionesCargo[$id] ?? [];
            $cargo['titulares'] = $titulares[$id] ?? [];
            if (!$filtraEvidencia || $cargo['afirmaciones'] !== []) {
                $cargos[] = $cargo;
            }
        }

        $personas = [];
        foreach ($modelo->personas($filtros) as $persona) {
            $id = (int) $persona['id'];
            $persona['afirmaciones'] = $afirmacionesPersona[$id] ?? [];
            $persona['cargos'] = $cargosDePersona[$id] ?? [];
            if (!$filtraEvidencia || $persona['afirmaciones'] !== []) {
                $personas[] = $persona;
            }
        }

        // La organización no tiene familia ni nivel: con esos filtros no se muestra.
        $organizacion = $filtraCargo ? null : $modelo->organizacion();
        $afirmacionesOrganizacion = $organizacion !== null
            ? ($modelo->afirmacionesPorSujeto('organizacion', $filtros)[(int) $organizacion['id']] ?? [])
            : [];

        renderizar('directorio', [
            'filtros'                  => $filtros,
            'filtraEvidencia'          => $filtraEvidencia,
            'filtraCargo'              => $filtraCargo,
            'organizacion'             => $organizacion,
            'afirmacionesOrganizacion' => $afirmacionesOrganizacion,
            'cargos'                   => $cargos,
            'personas'                 => $personas,
        ], 'P2 · Directorio');
    }
}
