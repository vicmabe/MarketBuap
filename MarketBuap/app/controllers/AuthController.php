
<?php

require_once __DIR__ . "/../models/User.php";

class AuthController {

    private $user;

    public function __construct($connection) {
        $this->user = new User($connection);
    }

    public function register() {

        $mensaje = "";
        $tipoMensaje = "";

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $token = $_POST['csrf_token'] ?? '';

            if (!hash_equals($_SESSION['csrf_token'], $token)) {
                die("Solicitud no válida.");
            }

            $nombre = trim($_POST['nombre'] ?? '');
            $correo = trim($_POST['correo'] ?? '');
            $password = $_POST['password'] ?? '';
            $confirmacion = $_POST['confirmacion'] ?? '';
            $tipo = $_POST['tipo_usuario'] ?? '';

            if (
                $nombre === '' ||
                $correo === '' ||
                $password === '' ||
                $confirmacion === ''
            ) {
                $mensaje = "Todos los campos son obligatorios.";
                $tipoMensaje = "error";

            } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {

                $mensaje = "El correo electrónico no es válido.";
                $tipoMensaje = "error";

            } elseif (!in_array($tipo, ['estudiante', 'profesor'], true)) {

                $mensaje = "Selecciona un tipo de usuario válido.";
                $tipoMensaje = "error";

            } elseif (strlen($password) < 8) {

                $mensaje = "La contraseña debe tener al menos 8 caracteres.";
                $tipoMensaje = "error";

            } elseif ($password !== $confirmacion) {

                $mensaje = "Las contraseñas no coinciden.";
                $tipoMensaje = "error";

            } else {

                try {

                    if ($this->user->findByEmail($correo)) {

                        $mensaje = "El correo ya está registrado.";
                        $tipoMensaje = "error";

                    } else {

                        $this->user->create(
                            $nombre,
                            $correo,
                            $password,
                            $tipo
                        );

                        $mensaje = "¡Registro realizado correctamente!";
                        $tipoMensaje = "exito";
                    }

                } catch (PDOException $e) {

                    if ($e->getCode() === '23000') {
                        $mensaje = "El correo ya está registrado.";
                    } else {
                        $mensaje = "Ocurrió un error al registrar el usuario.";
                    }

                    $tipoMensaje = "error";
                }
            }
        }

        require __DIR__ . "/../views/register.php";
    }

    public function login() {

        $mensaje = "";

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $token = $_POST['csrf_token'] ?? '';

            if (!hash_equals($_SESSION['csrf_token'], $token)) {
                die("Solicitud no válida.");
            }

            $correo = trim($_POST['correo'] ?? '');
            $password = $_POST['password'] ?? '';

            if ($correo === '' || $password === '') {

                $mensaje = "Ingresa tu correo y contraseña.";

            } else {

                $usuario = $this->user->findByEmail($correo);

                if (
                    $usuario &&
                    (int)$usuario['activo'] === 1 &&
                    (int)$usuario['eliminado'] === 0 &&
                    password_verify($password, $usuario['password'])
                ) {

                    session_regenerate_id(true);

                    $_SESSION['usuario'] = [
                        'id_usuario' => $usuario['id_usuario'],
                        'nombre' => $usuario['nombre'],
                        'correo' => $usuario['correo'],
                        'tipo_usuario' => $usuario['tipo_usuario'],
                        'rol' => $usuario['rol']
                    ];

                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    header("Location: index.php?action=dashboard");
                    exit;

                } else {

                    $mensaje = "Correo o contraseña incorrectos, o cuenta no disponible.";
                }
            }
        }

        require __DIR__ . "/../views/login.php";
    }

    public function dashboard() {

        if (!isset($_SESSION['usuario'])) {
            header("Location: index.php?action=login");
            exit;
        }

        require __DIR__ . "/../views/dashboard.php";
    }

    public function logout() {

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit("Método no permitido.");
        }

        $token = $_POST['csrf_token'] ?? '';

        if (!hash_equals($_SESSION['csrf_token'], $token)) {
            die("Solicitud no válida.");
        }

        $_SESSION = [];

        if (ini_get("session.use_cookies")) {

            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();

        header("Location: index.php");
        exit;
    }
}
