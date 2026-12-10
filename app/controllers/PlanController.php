<?php
declare(strict_types=1);

require_once APP_DIR . '/services/PlanValidator.php';

final class PlanController
{
    public function mostrar(): void
    {
        $json = '';
        $plan = null;
        $token = '';
        $aceptadoPor = '';
        $errores = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrfValido()) {
                http_response_code(403);
                $errores[] = 'El formulario expiró. Vuelva a cargar la pantalla e inténtelo de nuevo.';
            } elseif (($_POST['operacion'] ?? null) === 'validar') {
                unset($_SESSION['plan_prevalidado']);
                $json = is_string($_POST['json'] ?? null) ? $_POST['json'] : '';
                [$plan, $errores] = (new PlanValidator())->validar($json);
                if ($plan !== null) {
                    $token = bin2hex(random_bytes(32));
                    $_SESSION['plan_prevalidado'] = ['token' => $token, 'json' => $json];
                }
            } elseif (($_POST['operacion'] ?? null) === 'aceptar') {
                $token = is_string($_POST['propuesta'] ?? null) ? $_POST['propuesta'] : '';
                $propuesta = $_SESSION['plan_prevalidado'] ?? null;
                if ($propuesta === null || !hash_equals($propuesta['token'], $token)) {
                    $errores[] = 'La propuesta ya no está disponible. Vuelva a validar el JSON.';
                } else {
                    $json = $propuesta['json'];
                    $aceptadoPor = limpiarTexto($_POST['aceptado_por'] ?? '');
                    [$plan, $errores] = $this->aceptar($json, $aceptadoPor);
                    if ($errores === []) {
                        unset($_SESSION['plan_prevalidado']);
                        header('Location: ' . url('reporte'), true, 303);
                        return;
                    }
                }
            } else {
                http_response_code(400);
                $errores[] = 'Seleccione una operación válida.';
            }
        }

        renderizar('plan', compact('json', 'plan', 'token', 'aceptadoPor', 'errores'), 'Importar plan');
    }

    private function aceptar(string $json, string $aceptadoPor): array
    {
        return Database::transaccion(function () use ($json, $aceptadoPor): array {
            $modelo = new PlanModel();
            [$plan, $errores] = (new PlanValidator($modelo))->validar($json);
            if ($plan === null) {
                return [null, $errores];
            }
            if (!mb_check_encoding($aceptadoPor, 'UTF-8') || $aceptadoPor === '' || mb_strlen($aceptadoPor, 'UTF-8') > 100) {
                return [$plan, ['Ingrese el nombre de quien acepta el plan (hasta 100 caracteres).']];
            }
            $expediente = Database::consultarUno('SELECT id FROM expediente WHERE es_unico = 1 LOCK IN SHARE MODE');
            if ($expediente === null) {
                return [$plan, ['Cree la ficha del expediente antes de aceptar el plan.']];
            }
            $modelo->guardar((int) $expediente['id'], $plan, $aceptadoPor);
            return [$plan, []];
        });
    }
}
