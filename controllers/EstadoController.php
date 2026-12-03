<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../models/Ruleta.php';
require_once __DIR__ . '/../models/Reto.php';

/**
 * Controlador del estado general de la aplicación.
 * Devuelve sesión, ruleta, historial, ranking y retos en una sola respuesta.
 */
class EstadoController extends Controller
{
    public function estado(): void
    {
        $userId = (int)($_SESSION['user_id'] ?? 0);
        $yo = $userId > 0 ? Usuario::obtenerSeguro($this->pdo, $userId) : null;

        if ($yo && ((int)($yo['bloqueado'] ?? 0) === 1 || ($yo['rol'] === 'admin' && empty($_SESSION['is_admin_verified'])))) {
            $yo = null;
            unset($_SESSION['user_id'], $_SESSION['is_admin_verified']);
        }
        if ($yo) {
            Usuario::marcarActividad($this->pdo, (int)$yo['id']);
        }
        if ($userId > 0 && !$yo) {
            unset($_SESSION['user_id'], $_SESSION['is_admin_verified']);
        }

        $partidaAbierta = Ruleta::obtenerOCrearPartidaAbierta($this->pdo, $yo['id'] ?? null);
        $ruletaActual = Ruleta::construirResumenPartida($this->pdo, $partidaAbierta, $yo['id'] ?? null);
        $ultimaFinalizada = Ruleta::ultimaFinalizada($this->pdo);
        $historialRuleta = Ruleta::historial($this->pdo);
        $statsColores = Ruleta::estadisticasColores($this->pdo);
        $misUltimas = $yo ? Ruleta::misUltimasApuestas($this->pdo, (int)$yo['id']) : [];
        $ranking = Usuario::ranking($this->pdo);
        $retos = Reto::listar($this->pdo);

        $this->responder([
            'yo'                => $yo,
            'ruleta'            => $ruletaActual,
            'ultima_finalizada' => $ultimaFinalizada,
            'historial_ruleta'  => $historialRuleta,
            'stats_colores'     => $statsColores,
            'mis_ultimas'       => $misUltimas,
            'ranking'           => $ranking,
            'retos'             => $retos,
            'casillas'          => RULETA_CASILLAS,
        ]);
    }
}
