<?php
require_once __DIR__ . '/Controller.php';

/**
 * Controlador de autenticación: registro, login, activación y logout.
 */
class AuthController extends Controller
{
    public function registro(array $input): void
    {
        $apodo = trim($input['apodo'] ?? '');
        $nombre = trim($input['nombre_completo'] ?? '');
        $email = strtolower(trim($input['email'] ?? ''));
        $password = (string)($input['password'] ?? '');
        $avatarColor = trim($input['avatar_color'] ?? '#e11d48');

        if (!preg_match('/^[a-zA-Z0-9_.-]{3,25}$/', $apodo)) {
            $this->responderError('El apodo debe tener entre 3 y 25 caracteres (letras, números, _ . -)');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->responderError('Ingresa un correo electrónico válido');
        }
        if (strlen($password) < 4) {
            $this->responderError('La contraseña debe tener al menos 4 caracteres');
        }
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $avatarColor)) {
            $avatarColor = '#e11d48';
        }

        $dup = Usuario::buscarDuplicado($this->pdo, $apodo, $email);
        if ($dup) {
            if (strcasecmp($dup['apodo'], $apodo) === 0) {
                $this->responderError('Ese apodo ya está en uso. Elige otro o inicia sesión.');
            }
            $this->responderError('Ese correo electrónico ya está registrado.');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $nombreFinal = $nombre !== '' ? mb_substr($nombre, 0, 80) : null;
        $nuevoId = Usuario::crear($this->pdo, $apodo, $nombreFinal, $email, $hash, $avatarColor);

        $_SESSION['user_id'] = $nuevoId;
        unset($_SESSION['is_admin_verified']);

        $this->responder(['ok' => true, 'usuario' => Usuario::obtenerSeguro($this->pdo, $nuevoId)]);
    }

    public function login(array $input): void
    {
        $identificador = trim($input['identificador'] ?? '');
        $password = (string)($input['password'] ?? '');
        $adminKey = (string)($input['admin_key'] ?? '');

        if ($identificador === '') {
            $this->responderError('Escribe tu apodo o correo electrónico');
        }

        $user = Usuario::buscarPorIdentificador($this->pdo, $identificador);
        if (!$user) {
            $this->responderError('No existe ninguna cuenta con ese apodo o correo');
        }

        // Soporte para cuentas heredadas sin contraseña previa
        if ($user['password_hash'] === null) {
            $this->responder([
                'needs_password_setup' => true,
                'is_admin' => ($user['rol'] === 'admin'),
                'apodo' => $user['apodo'],
                'mensaje' => $user['rol'] === 'admin'
                    ? 'Cuenta de Administrador sin contraseña aún. Configura tu contraseña e ingresa la Clave Maestra de Admin (en config/config.php).'
                    : 'Tu cuenta fue creada antes del sistema de contraseñas. Configura tu contraseña y correo para proteger tus puntos.'
            ]);
        }

        if ($password === '' || !password_verify($password, $user['password_hash'])) {
            $this->responderError('Contraseña incorrecta', 401);
        }
        if ((int)($user['bloqueado'] ?? 0) === 1) {
            $this->responderError('Tu cuenta fue suspendida por el Administrador.', 403);
        }

        if ($user['rol'] === 'admin') {
            if ($adminKey === '') {
                $this->responder([
                    'needs_admin_key' => true,
                    'apodo' => $user['apodo'],
                    'mensaje' => 'Esta cuenta tiene privilegios de Administrador. Ingresa la Clave Maestra de Admin.'
                ]);
            }
            if (!hash_equals(ADMIN_MASTER_KEY, $adminKey)) {
                $this->responderError('Clave Maestra de Administrador incorrecta', 403);
            }
            $_SESSION['is_admin_verified'] = true;
        } else {
            unset($_SESSION['is_admin_verified']);
        }

        $_SESSION['user_id'] = (int)$user['id'];
        Usuario::marcarActividad($this->pdo, (int)$user['id']);
        $this->responder(['ok' => true, 'usuario' => Usuario::obtenerSeguro($this->pdo, (int)$user['id'])]);
    }

    public function activarCuenta(array $input): void
    {
        $apodo = trim($input['apodo'] ?? '');
        $email = strtolower(trim($input['email'] ?? ''));
        $nombre = trim($input['nombre_completo'] ?? '');
        $password = (string)($input['password'] ?? '');
        $adminKey = (string)($input['admin_key'] ?? '');

        if ($apodo === '' || strlen($password) < 4) {
            $this->responderError('Apodo requerido y contraseña de al menos 4 caracteres');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->responderError('El correo electrónico no es válido');
        }

        $user = Usuario::buscarPorApodo($this->pdo, $apodo);
        if (!$user || $user['password_hash'] !== null) {
            $this->responderError('Esta cuenta no requiere activación o no existe');
        }

        if ($user['rol'] === 'admin') {
            if ($adminKey === '' || !hash_equals(ADMIN_MASTER_KEY, $adminKey)) {
                $this->responderError('Se requiere la Clave Maestra de Administrador válida para activar esta cuenta.', 403);
            }
        }

        if ($email !== '' && Usuario::emailEnUso($this->pdo, $email, (int)$user['id'])) {
            $this->responderError('Ese correo ya pertenece a otra cuenta');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        Usuario::activarCuentaHeredada($this->pdo, (int)$user['id'], $hash, $email, $nombre);

        $_SESSION['user_id'] = (int)$user['id'];
        if ($user['rol'] === 'admin') {
            $_SESSION['is_admin_verified'] = true;
        } else {
            unset($_SESSION['is_admin_verified']);
        }

        $this->responder(['ok' => true, 'usuario' => Usuario::obtenerSeguro($this->pdo, (int)$user['id'])]);
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        $this->responder(['ok' => true]);
    }
}
