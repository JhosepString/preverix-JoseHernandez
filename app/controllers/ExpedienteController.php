<?php
declare(strict_types=1);

require_once APP_DIR . '/models/ExpedienteModel.php';

/**
 * P1 · Ficha de expediente: crear y editar el expediente único (R-09, R-10).
 */
final class ExpedienteController
{
    public function mostrar(): void
    {
        $modelo = new ExpedienteModel();
        $expediente = $modelo->obtener();
        $valores = $expediente ?? ExpedienteModel::valoresPorDefecto();
        $errores = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $valores = ExpedienteModel::leerFormulario($_POST);

            if (!csrfValido()) {
                $errores['_general'] = 'El formulario expiró. Revise los datos y vuelva a guardar.';
            } else {
                $errores = ExpedienteModel::validar($valores);
            }

            if ($errores === []) {
                try {
                    if ($expediente === null) {
                        $modelo->crear($valores);
                        $_SESSION['flash'] = 'Expediente creado con su matriz de 9 celdas.';
                    } else {
                        $cambios = $modelo->actualizar($expediente, $valores);
                        $_SESSION['flash'] = $cambios === 0
                            ? 'No había cambios que guardar.'
                            : "Expediente guardado: {$cambios} campo(s) modificado(s) y registrados en el historial.";
                    }
                    header('Location: ' . url('expediente'));
                    exit;
                } catch (PDOException $error) {
                    // La base rechazó el guardado (CHECK, ENUM, UNIQUE): la transacción
                    // se revirtió y no quedó ningún dato parcial.
                    error_log('PREVERIX expediente: ' . $error->getMessage());
                    $errores['_general'] = 'La base de datos rechazó el guardado. No se guardó ningún cambio.';
                }
            } elseif (!isset($errores['_general'])) {
                $errores['_general'] = 'No se guardó nada: corrija los campos marcados.';
            }
        }

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        renderizar('expediente_form', [
            'esNuevo'    => $expediente === null,
            'valores'    => $valores,
            'errores'    => $errores,
            'flash'      => $flash,
            'historial'  => $expediente !== null ? $modelo->historial((int) $expediente['id']) : [],
            'acciones'   => $expediente !== null ? $modelo->acciones((int) $expediente['id']) : [],
        ], 'P1 · Ficha de expediente');
    }
}
