
<?php

require_once __DIR__ . "/../models/Publication.php";

class PublicationController {

    private $publication;

    public function __construct($connection) {
        $this->publication = new Publication($connection);
    }


    private function requireLogin() {

        if (empty($_SESSION['usuario']['id_usuario'])) {
            header("Location: index.php?action=login");
            exit;
        }

        return (int) $_SESSION['usuario']['id_usuario'];
    }

    public function createForm() {

        $this->requireLogin();

        $categories = $this->publication->getCategories();

        require __DIR__ . "/../views/publication-create.php";
    }

    public function myPublications() {

        // Verificar sesión e identificar al usuario
        $userId = $this->requireLogin();

        // Recuperar sus publicaciones
        $publications = $this->publication->getUserPublications($userId);

        // Mostrar vista
        require __DIR__ . "/../views/my-publications.php";
    }

    public function create() {
        
    $userId = $this->requireLogin();

    // Solo aceptar solicitudes POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header("Location: index.php?action=create_publication");
        exit;
    }

    // Validar token CSRF
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $csrfToken)
    ) {
        http_response_code(403);
        exit("Solicitud no válida. Actualiza la página e inténtalo nuevamente.");
    }

        // Recuperar y limpiar datos
        $tipo = $_POST['tipo_publicacion'] ?? '';
        $titulo = trim($_POST['titulo'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $categoria = $_POST['id_categoria'] ?? '';
        $precio = $_POST['precio'] ?? '';

        $condicion = null;
        $stock = null;
        $stockReservado = null;

        // Validaciones generales
        $error = '';

        if (!in_array($tipo, ['producto', 'servicio'], true)) {
            $error = 'Selecciona un tipo de publicación válido.';
        } elseif ($titulo === '' || mb_strlen($titulo) > 150) {
            $error = 'El título es obligatorio y no debe superar los 150 caracteres.';
        } elseif ($descripcion === '') {
            $error = 'La descripción es obligatoria.';
        } elseif (!ctype_digit((string)$categoria) || (int)$categoria <= 0) {
            $error = 'Selecciona una categoría válida.';
        } elseif (!is_numeric($precio) || (float)$precio < 0) {
            $error = 'Ingresa un precio válido, igual o mayor a cero.';
        }

        // Comprobar que la categoría exista y esté activa
        $categories = $this->publication->getCategories();

        if ($error === '') {
            $categoryIds = array_column($categories, 'id_categoria');

            if (!in_array((int)$categoria, array_map('intval', $categoryIds), true)) {
                $error = 'La categoría seleccionada no está disponible.';
            }
        }

        // Validaciones específicas para productos
        if ($error === '' && $tipo === 'producto') {

            $condicion = $_POST['condicion'] ?? '';
            $stockInput = $_POST['stock'] ?? '';

            if (!in_array($condicion, ['nuevo', 'usado'], true)) {
                $error = 'Selecciona una condición válida.';
            } elseif (
                filter_var($stockInput, FILTER_VALIDATE_INT) === false ||
                (int)$stockInput < 1
            ) {
                $error = 'La cantidad disponible debe ser un número entero mayor a cero.';
            } else {
                $stock = (int)$stockInput;
                $stockReservado = 0;
            }
        }

        // Si hay errores, volver a mostrar el formulario
        if ($error !== '') {
            require __DIR__ . "/../views/publication-create.php";
            return;
        }

        // Preparar datos para el modelo
        $data = [
            'id_usuario' => $userId,
            'id_categoria' => (int)$categoria,
            'titulo' => $titulo,
            'descripcion' => $descripcion,
            'tipo_publicacion' => $tipo,
            'precio' => number_format((float)$precio, 2, '.', ''),
            'condicion' => $condicion,
            'stock' => $stock,
            'stock_reservado' => $stockReservado
        ];

        try {

            $publicationId = $this->publication->create($data);

            header("Location: index.php?action=publication&id=" . $publicationId);
            exit;

        } catch (PDOException $e) {

            error_log("Error al crear publicación: " . $e->getMessage());

            $error = 'No fue posible crear la publicación. Inténtalo nuevamente.';
            require __DIR__ . "/../views/publication-create.php";
        }
    }

    public function detail() {

        $id = $_GET['id'] ?? '';

        if (!ctype_digit((string)$id) || (int)$id <= 0) {
            http_response_code(404);
            require __DIR__ . "/../views/404.php";
            return;
        }

        $publication = $this->publication->getById((int)$id);

        if (!$publication) {
            http_response_code(404);
            require __DIR__ . "/../views/404.php";
            return;
        }

        $images = $this->publication->getImages((int)$id);

        $stockDisponible = null;

        if ($publication['tipo_publicacion'] === 'producto') {
            $stockDisponible =
                (int)$publication['stock'] -
                (int)$publication['stock_reservado'];
        }

        require __DIR__ . "/../views/publication-detail.php";
    }
}
