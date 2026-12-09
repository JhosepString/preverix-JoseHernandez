<?php
declare(strict_types=1);

require_once APP_DIR . '/services/AuditorService.php';

final class MapaController
{
    public function mostrar(): void
    {
        $auditoria = (new AuditorService())->auditar();
        renderizar('mapa', ['auditoria' => $auditoria], 'Mapa familia × nivel');
    }
}
