<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../models/Ruleta.php';
require_once __DIR__ . '/../models/Reto.php';

/**
 * Controlador del panel de administración.
 */
class AdminController extends Controller
{
    public function datos(): void
    {
        $this->exigirAdmin();

        $usuarios = Usuario::listarAdmin($this->pdo);
        $enLinea = 0;
        $inactivos24h = 0;
        $puntosTotales = 0;

        foreach ($usuarios as &$u) {
            $u['id'] = (int)$u['id'];
            $u['bloqueado'] = (int)$u['bloqueado'];
            $u['puntos'] = (int)$u['puntos'];
            $u['segundos_inactivo'] = max(0, (int)$u['segundos_inactivo']);
            $u['en_linea'] = $u['segundos_inactivo'] <= 15;
            if ($u['en_linea']) $enLinea++;
            if ($u['rol'] === 'jugador' && $u['segundos_inactivo'] >= 86400) $inactivos24h++;
            $puntosTotales += $u['puntos'];
        }
        unset($u);

        $totalRondas = Ruleta::contarFinalizadas($this->pdo);
        $retos = Reto::listarAdmin($this->pdo);

        $this->responder([
            'ok' => true,
            'resumen' => [
                'total_jugadores' => count($usuarios),
                'en_linea'        => $enLinea,
                'inactivos_24h'   => $inactivos24h,
                'puntos_totales'  => $puntosTotales,
                'total_rondas'    => $totalRondas,
            ],
            'usuarios' => $usuarios,
            'retos'    => $retos,
        ]);
    }

    public function ajustarPuntos(array $input): void
    {
        $this->exigirAdmin();
        $targetId = (int)($input['usuario_id'] ?? 0);
        $delta = (int)($input['delta'] ?? 0);
        $fijar = isset($input['fijar']) ? (int)$input['fijar'] : null;

        if ($targetId <= 0 || ($delta === 0 && $fijar === null)) {
            $this->responderError('Usuario o monto inválido');
        }

        try {
            $this->pdo->beginTransaction();
            $target = Usuario::ajustarPuntos($this->pdo, $targetId, $delta, $fijar);
            $this->pdo->commit();

            $this->responder([
                'ok' => true,
                'mensaje' => "Saldo de @{$target['apodo']} actualizado a " . number_format($target['nuevo_saldo']) . " pts"
            ]);
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $this->responderError($e->getMessage());
        }
    }

    public function cancelarRonda(): void
    {
        $this->exigirAdmin();

        try {
            $this->pdo->beginTransaction();
            Ruleta::cancelarRonda($this->pdo);
            $this->pdo->commit();

            $this->responder(['ok' => true, 'mensaje' => 'Ronda reiniciada y todas las apuestas fueron reembolsadas.']);
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $this->responderError($e->getMessage());
        }
    }

    public function eliminarUsuario(array $input): void
    {
        $admin = $this->exigirAdmin();
        $targetId = (int)($input['usuario_id'] ?? 0);

        if ($targetId <= 0 || $targetId === (int)$admin['id']) {
            $this->responderError('No puedes eliminar tu propia cuenta de administrador.');
        }

        $target = Usuario::buscarBasico($this->pdo, $targetId);
        if (!$target) {
            $this->responderError('Jugador no encontrado');
        }
        if ($target['rol'] === 'admin') {
            $this->responderError('No se puede eliminar una cuenta de administrador.');
        }

        Usuario::eliminar($this->pdo, $targetId);
        $this->responder(['ok' => true, 'mensaje' => "Cuenta @{$target['apodo']} eliminada."]);
    }

    public function limpiarInactivos(array $input): void
    {
        $admin = $this->exigirAdmin();
        $minutos = max(1, (int)($input['minutos'] ?? 1440));
        $soloSinSaldo = !empty($input['solo_sin_saldo']);

        $eliminados = Usuario::limpiarInactivos($this->pdo, (int)$admin['id'], $minutos, $soloSinSaldo);

        $this->responder([
            'ok'         => true,
            'eliminados' => $eliminados,
            'mensaje'    => $eliminados > 0
                ? "Se eliminaron {$eliminados} jugador(es) inactivo(s)."
                : 'No había jugadores inactivos que cumplieran ese criterio.'
        ]);
    }

    public function toggleBloqueo(array $input): void
    {
        $admin = $this->exigirAdmin();
        $targetId = (int)($input['usuario_id'] ?? 0);

        if ($targetId <= 0 || $targetId === (int)$admin['id']) {
            $this->responderError('No puedes suspender tu propia cuenta.');
        }

        $target = Usuario::buscarBasico($this->pdo, $targetId);
        if (!$target || $target['rol'] === 'admin') {
            $this->responderError('Jugador no encontrado o es administrador.');
        }

        $nuevoEstado = Usuario::toggleBloqueo($this->pdo, $targetId);

        $this->responder([
            'ok' => true,
            'mensaje' => $nuevoEstado === 1
                ? "Cuenta @{$target['apodo']} suspendida."
                : "Cuenta @{$target['apodo']} reactivada."
        ]);
    }

    public function eliminarReto(array $input): void
    {
        $this->exigirAdmin();
        $retoId = (int)($input['reto_id'] ?? 0);

        try {
            $this->pdo->beginTransaction();
            Reto::eliminar($this->pdo, $retoId);
            $this->pdo->commit();
            $this->responder(['ok' => true, 'mensaje' => 'Reto eliminado correctamente.']);
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $this->responderError($e->getMessage());
        }
    }
}
