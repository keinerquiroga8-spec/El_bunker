<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../models/Ruleta.php';

/**
 * Controlador de las acciones de la ruleta.
 */
class RuletaController extends Controller
{
    public function apostar(array $input): void
    {
        $yo = $this->exigirSesion();
        $color = $input['color'] ?? '';
        $monto = (int)($input['monto'] ?? 0);

        if (!isset(RULETA_MULTIPLICADORES[$color])) {
            $this->responderError('Color inválido. Elige rojo, negro o verde.');
        }
        if ($monto < 50) {
            $this->responderError('La apuesta mínima es de 50 puntos');
        }

        try {
            $this->pdo->beginTransaction();
            Ruleta::apostar($this->pdo, $yo, $color, $monto);
            $this->pdo->commit();
            $this->responder(['ok' => true, 'mensaje' => 'Apuesta registrada en la mesa']);
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $this->responderError($e->getMessage());
        }
    }

    public function girar(array $input): void
    {
        $yo = $this->exigirSesion();
        $partidaId = (int)($input['partida_id'] ?? 0);

        try {
            $this->pdo->beginTransaction();
            $resultado = Ruleta::girar($this->pdo, $yo, $partidaId, $this->esAdminVerificado($yo));
            $this->pdo->commit();

            $this->responder(array_merge(['ok' => true], $resultado));
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $this->responderError($e->getMessage());
        }
    }
}
