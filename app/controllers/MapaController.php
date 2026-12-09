<?php
declare(strict_types=1);

require_once APP_DIR . '/services/AuditorService.php';

final class MapaController
{
    public function mostrar(): void
    {
        $auditoria = (new AuditorService())->auditar();
        $matriz = [];
        $niveles = [];
        foreach ($auditoria['celdas'] as $celda) {
            $matriz[$celda['familia']][$celda['nivel']] = $celda;
            $niveles[$celda['nivel']] = $celda['nivel'];
        }

        renderizar('mapa', [
            'matriz' => $matriz,
            'niveles' => $niveles,
            'auditoria' => $auditoria,
        ], 'Mapa familia × nivel');
    }
}
