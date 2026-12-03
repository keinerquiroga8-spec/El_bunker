<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../models/Reto.php';

/**
 * Controlador de retos 1v1.
 */
class RetoController extends Controller
{
    public function crear(array $input): void
    {
        $yo = $this->exigirSesion();
        $titulo = trim($input['titulo'] ?? '');

        if ($titulo === '') {
            $this->responderError('Falta el título del reto');
        }

        Reto::crear($this->pdo, $yo['apodo'], $titulo);
        $this->responder(['ok' => true]);
    }

    public function apostar(array $input): void
    {
        $yo = $this->exigirSesion();
        $retoId = (int)($input['reto_id'] ?? 0);
        $eleccion = $input['eleccion'] ?? '';
        $monto = (int)($input['monto'] ?? 0);

        if ($monto <= 0 || !in_array($eleccion, ['si', 'no'], true)) {
            $this->responderError('Monto o elección inválida');
        }

        try {
            $this->pdo->beginTransaction();
            Reto::apostar($this->pdo, $yo, $retoId, $eleccion, $monto);
            $this->pdo->commit();
            $this->responder(['ok' => true]);
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $this->responderError($e->getMessage());
        }
    }

    public function resolver(array $input): void
    {
        $yo = $this->exigirSesion();
        $retoId = (int)($input['reto_id'] ?? 0);
        $ganador = $input['ganador'] ?? '';

        if (!in_array($ganador, ['si', 'no'], true)) {
            $this->responderError('Opción ganadora inválida');
        }

        try {
            $this->pdo->beginTransaction();
            Reto::resolver($this->pdo, $yo, $retoId, $ganador, $this->esAdminVerificado($yo));
            $this->pdo->commit();
            $this->responder(['ok' => true]);
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $this->responderError($e->getMessage());
        }
    }
}
