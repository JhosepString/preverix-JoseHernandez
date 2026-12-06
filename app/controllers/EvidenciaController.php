<?php
declare(strict_types=1);

require_once APP_DIR . '/models/SujetoModel.php';
require_once APP_DIR . '/models/AfirmacionModel.php';

/**
 * P3 · Detalle con evidencia y P4 · Registrar o corregir afirmación.
 */
final class EvidenciaController
{
    private const TIPOS = ['cargo', 'persona'];

    /** P3: afirmaciones de un cargo o una persona, atributo por atributo, con historial. */
    public function detalle(): void
    {
        $tipo = $_GET['tipo'] ?? '';
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!is_string($tipo) || !in_array($tipo, self::TIPOS, true) || $id === false) {
            $this->noEncontrado('Indique un cargo o una persona válidos desde el directorio.');
            return;
        }

        $sujetos = new SujetoModel();
        if ($tipo === 'cargo') {
            $sujeto = $sujetos->cargo($id);
            $relacionados = $sujeto !== null ? $sujetos->titularesDeCargo($id) : [];
        } else {
            $sujeto = $sujetos->persona($id);
            $relacionados = $sujeto !== null ? $sujetos->cargosDePersona($id) : [];
        }
        if ($sujeto === null) {
            $this->noEncontrado('El ' . $tipo . ' solicitado no existe.');
            return;
        }

        $atributos = AfirmacionModel::agruparEnCadenas((new AfirmacionModel())->deSujeto($tipo, $id));

        renderizar('afirmacion_detalle', [
            'tipo'         => $tipo,
            'sujeto'       => $sujeto,
            'relacionados' => $relacionados,
            'atributos'    => $atributos,
        ], 'P3 · Detalle con evidencia');
    }

    /** P4: se construye en la siguiente entrega. */
    public function formulario(): void
    {
        renderizar('pendiente', ['pantalla' => 'P4 · Registrar o corregir afirmación'], 'P4 · Registrar o corregir afirmación');
    }

    private function noEncontrado(string $mensaje): void
    {
        http_response_code(404);
        renderizar('error', ['mensaje' => $mensaje], 'No encontrado');
    }
}
