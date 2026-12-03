<?php
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/EstadoController.php';
require_once __DIR__ . '/RuletaController.php';
require_once __DIR__ . '/UsuarioController.php';
require_once __DIR__ . '/RetoController.php';
require_once __DIR__ . '/AdminController.php';

/**
 * Front controller de la API.
 * Recibe el parámetro `accion` y delega en el controlador correspondiente.
 */
class ApiController
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function manejar(): void
    {
        $accion = $_GET['accion'] ?? '';
        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            $input = [];
        }

        switch ($accion) {
            case 'registro':
                (new AuthController($this->pdo))->registro($input);
                break;
            case 'login':
                (new AuthController($this->pdo))->login($input);
                break;
            case 'activar_cuenta':
                (new AuthController($this->pdo))->activarCuenta($input);
                break;
            case 'logout':
                (new AuthController($this->pdo))->logout();
                break;
            case 'estado':
                (new EstadoController($this->pdo))->estado();
                break;
            case 'apostar_ruleta':
                (new RuletaController($this->pdo))->apostar($input);
                break;
            case 'girar_ruleta':
                (new RuletaController($this->pdo))->girar($input);
                break;
            case 'reclamar_bono':
                (new UsuarioController($this->pdo))->reclamarBono();
                break;
            case 'crear_reto':
                (new RetoController($this->pdo))->crear($input);
                break;
            case 'apostar':
                (new RetoController($this->pdo))->apostar($input);
                break;
            case 'resolver':
                (new RetoController($this->pdo))->resolver($input);
                break;
            case 'admin_datos':
                (new AdminController($this->pdo))->datos();
                break;
            case 'admin_ajustar_puntos':
                (new AdminController($this->pdo))->ajustarPuntos($input);
                break;
            case 'admin_cancelar_ronda':
                (new AdminController($this->pdo))->cancelarRonda();
                break;
            case 'admin_eliminar_usuario':
                (new AdminController($this->pdo))->eliminarUsuario($input);
                break;
            case 'admin_limpiar_inactivos':
                (new AdminController($this->pdo))->limpiarInactivos($input);
                break;
            case 'admin_toggle_bloqueo':
                (new AdminController($this->pdo))->toggleBloqueo($input);
                break;
            case 'admin_eliminar_reto':
                (new AdminController($this->pdo))->eliminarReto($input);
                break;
            default:
                http_response_code(404);
                echo json_encode(['error' => 'Acción no reconocida'], JSON_UNESCAPED_UNICODE);
                break;
        }
    }
}
