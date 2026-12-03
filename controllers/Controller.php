<?php
require_once __DIR__ . '/../models/Usuario.php';

/**
 * Controlador base.
 * Agrupa respuestas JSON y validaciones de sesión/administrador.
 */
abstract class Controller
{
    protected PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    protected function responder(array $data, int $code = 200): void
    {
        http_response_code($code);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function responderError(string $mensaje, int $code = 400): void
    {
        $this->responder(['error' => $mensaje], $code);
    }

    protected function esAdminVerificado(?array $user): bool
    {
        return $user !== null
            && ($user['rol'] ?? 'jugador') === 'admin'
            && !empty($_SESSION['is_admin_verified']);
    }

    protected function exigirSesion(): array
    {
        $userId = (int)($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            $this->responderError('Debes iniciar sesión para continuar', 401);
        }

        $user = Usuario::obtenerSeguro($this->pdo, $userId);
        if (!$user || ($user['rol'] === 'admin' && empty($_SESSION['is_admin_verified']))) {
            unset($_SESSION['user_id'], $_SESSION['is_admin_verified']);
            $this->responderError('Sesión inválida, vuelve a iniciar sesión', 401);
        }
        if ((int)($user['bloqueado'] ?? 0) === 1) {
            unset($_SESSION['user_id'], $_SESSION['is_admin_verified']);
            $this->responderError('Tu cuenta fue suspendida por el Administrador.', 403);
        }

        Usuario::marcarActividad($this->pdo, $userId);
        return $user;
    }

    protected function exigirAdmin(): array
    {
        $user = $this->exigirSesion();
        if (!$this->esAdminVerificado($user)) {
            $this->responderError('Acceso denegado: solo el administrador autorizado puede realizar esta acción.', 403);
        }
        return $user;
    }
}
