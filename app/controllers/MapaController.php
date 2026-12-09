<?php
declare(strict_types=1);

require_once APP_DIR . '/services/AuditorService.php';
require_once APP_DIR . '/models/InformeAuditoriaModel.php';

final class MapaController
{
    public function mostrar(): void
    {
        $auditoria = (new AuditorService())->auditar();
        $informes = (new InformeAuditoriaModel())->ultimos();
        renderizar('mapa', compact('auditoria', 'informes'), 'Mapa familia × nivel');
    }
}
