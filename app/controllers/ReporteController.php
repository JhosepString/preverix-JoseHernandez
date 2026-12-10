<?php
declare(strict_types=1);

require_once APP_DIR . '/models/ExpedienteModel.php';
require_once APP_DIR . '/services/AuditorService.php';
require_once APP_DIR . '/services/PlanValidator.php';

require_once APP_DIR . '/services/PresupuestoGemini.php';
require_once APP_DIR . '/services/PresupuestoFuentes.php';

final class ReporteController
{
    public function mostrar(): void
    {
        $expediente = (new ExpedienteModel())->obtener();
        $registro = $expediente === null ? null : (new PlanModel())->ultimo((int) $expediente['id']);
        $plan = $registro === null ? null : json_decode($registro['json'], true, 512, JSON_THROW_ON_ERROR);
        $auditoria = (new AuditorService())->auditar();
        $advertencia = PlanValidator::ADVERTENCIA;

        $limites = [];
        foreach (PresupuestoFuentes::celdas() as $celda) {
            if ((int) $celda['usadas'] >= PresupuestoFuentes::LIMITE) {
                $limites[] = $celda['identificador'] . ' alcanzó el límite de 3 fuentes distintas.';
            }
        }
        if (PresupuestoGemini::consumidas() >= PresupuestoGemini::LIMITE) {
            $limites[] = 'Se agotaron las 20 llamadas al modelo de esta sesión.';
        }
        $falloModelo = $_SESSION['fallo_modelo'] ?? null;
        $referencias = [];
        foreach ($plan['plan_r01'] ?? [] as $paso) {
            foreach ($paso['afirmaciones_citadas'] as $codigo) {
                if (isset($referencias[$codigo]) || !preg_match('/^AF-([0-9]+)$/', $codigo, $coincidencia)) {
                    continue;
                }
                $referencias[$codigo] = Database::consultarUno(
                    'SELECT a.valor, f.codigo, f.enlace, f.fecha_consulta
                     FROM afirmacion a JOIN fuente f ON f.id = a.fuente_id WHERE a.id = ?',
                    [(int) $coincidencia[1]]
                );
            }
        }
        renderizar('reporte', compact('referencias', 'limites', 'falloModelo', 'expediente', 'registro', 'plan', 'auditoria', 'advertencia'), 'Reporte R01');
    }
}
