<?php
declare(strict_types=1);

require_once APP_DIR . '/models/ExpedienteModel.php';
require_once APP_DIR . '/services/AuditorService.php';
require_once APP_DIR . '/services/PlanValidator.php';

final class ReporteController
{
    public function mostrar(): void
    {
        $expediente = (new ExpedienteModel())->obtener();
        $registro = $expediente === null ? null : (new PlanModel())->ultimo((int) $expediente['id']);
        $plan = $registro === null ? null : json_decode($registro['json'], true, 512, JSON_THROW_ON_ERROR);
        $auditoria = (new AuditorService())->auditar();
        $advertencia = PlanValidator::ADVERTENCIA;

        renderizar('reporte', compact('expediente', 'registro', 'plan', 'auditoria', 'advertencia'), 'Reporte R01');
    }
}
