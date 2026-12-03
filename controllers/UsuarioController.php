<?php
require_once __DIR__ . '/Controller.php';

/**
 * Controlador de acciones de usuario (bonos y beneficios).
 */
class UsuarioController extends Controller
{
    public function reclamarBono(): void
    {
        $yo = $this->exigirSesion();

        try {
            $this->pdo->beginTransaction();
            $u = Usuario::obtenerSaldoYBono($this->pdo, (int)$yo['id']);

            if (!$u) {
                throw new Exception('No se encontró tu cuenta.');
            }
            if ((int)$u['puntos'] >= BONO_RESCATE_MIN_SALDO) {
                throw new Exception('Solo puedes pedir el bono de rescate cuando tengas menos de ' . BONO_RESCATE_MIN_SALDO . ' pts.');
            }
            if ($u['ultimo_bono'] !== null && (int)$u['mins_transcurridos'] < BONO_COOLDOWN_MINUTOS) {
                $faltan = BONO_COOLDOWN_MINUTOS - (int)$u['mins_transcurridos'];
                throw new Exception("Debes esperar {$faltan} minuto(s) para pedir otro bono.");
            }

            Usuario::otorgarBono($this->pdo, (int)$yo['id'], BONO_RESCATE_MONTO);
            $this->pdo->commit();

            $this->responder(['ok' => true, 'mensaje' => '¡Recibiste +' . number_format(BONO_RESCATE_MONTO) . ' pts de rescate!']);
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $this->responderError($e->getMessage());
        }
    }
}
