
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


    private function validatePublicationImages($files) {

        if (
            !isset($files['name']) ||
            !is_array($files['name'])
        ) {
            throw new RuntimeException('Selecciona al menos una imagen.');
        }

        $validFiles = [];

        foreach ($files['name'] as $index => $name) {

            $error = $files['error'][$index] ?? UPLOAD_ERR_NO_FILE;

            // Ignorar posiciones vacías del input multiple
            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            if ($error !== UPLOAD_ERR_OK) {
                throw new RuntimeException(
                    'Ocurrió un error al recibir una de las imágenes.'
                );
            }

            $tmpName = $files['tmp_name'][$index] ?? '';
            $size = (int) ($files['size'][$index] ?? 0);

            if (
                $tmpName === '' ||
                !is_uploaded_file($tmpName)
            ) {
                throw new RuntimeException('Archivo de imagen no válido.');
            }

            // Máximo 5 MB por imagen
            if ($size <= 0 || $size > 5 * 1024 * 1024) {
                throw new RuntimeException(
                    'Cada imagen debe pesar como máximo 5 MB.'
                );
            }

            // Validar MIME real del archivo
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($tmpName);

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($allowedTypes[$mime])) {
                throw new RuntimeException(
                    'Solo se permiten imágenes JPG, PNG o WEBP.'
                );
            }

            // Comprobar que el archivo sea una imagen válida
            if (@getimagesize($tmpName) === false) {
                throw new RuntimeException('Una imagen está dañada o no es válida.');
            }

            $validFiles[] = [
                'tmp_name' => $tmpName,
                'extension' => $allowedTypes[$mime]
            ];
        }

        if (count($validFiles) < 1) {
            throw new RuntimeException('Debes seleccionar al menos una imagen.');
        }

        if (count($validFiles) > 5) {
            throw new RuntimeException('Solo puedes subir un máximo de 5 imágenes.');
        }

        return $validFiles;
    }


    private function storePublicationImages($files) {

        $validFiles = $this->validatePublicationImages($files);

        $directory = dirname(__DIR__, 2)
            . '/public/uploads/publicaciones/';

        if (
            !is_dir($directory) &&
            !mkdir($directory, 0755, true) &&
            !is_dir($directory)
        ) {
            throw new RuntimeException(
                'No fue posible preparar la carpeta de imágenes.'
            );
        }

        $storedPaths = [];
        $absolutePaths = [];

        try {

            foreach ($validFiles as $file) {

                $filename = bin2hex(random_bytes(16))
                    . '.' . $file['extension'];

                $destination = $directory . $filename;

                if (!move_uploaded_file(
                    $file['tmp_name'],
                    $destination
                )) {
                    throw new RuntimeException(
                        'No fue posible guardar una de las imágenes.'
                    );
                }

                $storedPaths[] = 'uploads/publicaciones/' . $filename;
                $absolutePaths[] = $destination;
            }

            return [
                'paths' => $storedPaths,
                'absolute' => $absolutePaths
            ];

        } catch (Throwable $e) {

            foreach ($absolutePaths as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }

            throw $e;
        }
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


    public function editForm() {

        // Verificar sesión
        $userId = $this->requireLogin();

        // Obtener identificador
        $id = $_GET['id'] ?? '';

        if (!ctype_digit((string)$id) || (int)$id <= 0) {
            http_response_code(404);
            require __DIR__ . "/../views/404.php";
            return;
        }

        // Consultar publicación del usuario
        $publication = $this->publication->getOwnedPublication(
            (int)$id,
            $userId
        );

        if (!$publication) {
            http_response_code(404);
            require __DIR__ . "/../views/404.php";
            return;
        }

        // Obtener categorías activas
        $categories = $this->publication->getCategories();

        require __DIR__ . "/../views/publication-edit.php";
    }

    public function update() {

        $userId = $this->requireLogin();

        // Solo aceptar solicitudes POST
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?action=my_publications");
            exit;
        }

        // Validar CSRF
        $csrfToken = $_POST['csrf_token'] ?? '';

        if (
            empty($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $csrfToken)
        ) {
            http_response_code(403);
            exit("Solicitud no válida. Actualiza la página e inténtalo nuevamente.");
        }

        // Validar identificador
        $id = $_POST['id_publicacion'] ?? '';

        if (!ctype_digit((string)$id) || (int)$id <= 0) {
            http_response_code(404);
            require __DIR__ . "/../views/404.php";
            return;
        }

        $id = (int)$id;

        // Comprobar que la publicación pertenece al usuario
        $publication = $this->publication->getOwnedPublication($id, $userId);

        if (!$publication) {
            http_response_code(404);
            require __DIR__ . "/../views/404.php";
            return;
        }

        // Obtener categorías activas
        $categories = $this->publication->getCategories();

        // Recuperar datos
        $titulo = trim($_POST['titulo'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $categoria = $_POST['id_categoria'] ?? '';
        $precio = $_POST['precio'] ?? '';

        // El tipo se obtiene de la base de datos, no del formulario
        $tipo = $publication['tipo_publicacion'];

        $error = '';
        $condicion = null;
        $stock = null;

        // Validaciones generales
        if ($titulo === '' || mb_strlen($titulo) > 150) {
            $error = 'El título es obligatorio y no debe superar los 150 caracteres.';
        } elseif ($descripcion === '') {
            $error = 'La descripción es obligatoria.';
        } elseif (!ctype_digit((string)$categoria) || (int)$categoria <= 0) {
            $error = 'Selecciona una categoría válida.';
        } elseif (!is_numeric($precio) || !is_finite((float)$precio) || (float)$precio < 0) {
            $error = 'Ingresa un precio válido, igual o mayor a cero.';
        }

        // Comprobar categoría activa
        if ($error === '') {

            $categoryIds = array_map(
                'intval',
                array_column($categories, 'id_categoria')
            );

            if (!in_array((int)$categoria, $categoryIds, true)) {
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
                (int)$stockInput < (int)$publication['stock_reservado']
            ) {

                $error = 'El stock debe ser un número entero igual o superior a las unidades reservadas.';

            } else {

                $stock = (int)$stockInput;
            }
        }

        // Si hay errores, volver al formulario
        if ($error !== '') {

            $publication['titulo'] = $titulo;
            $publication['descripcion'] = $descripcion;
            $publication['id_categoria'] = (int)$categoria;
            $publication['precio'] = $precio;

            if ($tipo === 'producto') {
                $publication['condicion'] = $condicion;
                $publication['stock'] = $stockInput ?? $publication['stock'];
            }

            require __DIR__ . "/../views/publication-edit.php";
            return;
        }

        // Preparar datos para el modelo
        $data = [
            'id_categoria' => (int)$categoria,
            'titulo' => $titulo,
            'descripcion' => $descripcion,
            'precio' => number_format((float)$precio, 2, '.', ''),
            'tipo_publicacion' => $tipo,
            'condicion' => $condicion,
            'stock' => $stock
        ];

        try {

            $this->publication->updateOwnedPublication(
                $data,
                $id,
                $userId
            );

            header("Location: index.php?action=my_publications");
            exit;

        } catch (PDOException $e) {

            error_log("Error al actualizar publicación: " . $e->getMessage());

            $error = 'No fue posible actualizar la publicación. Inténtalo nuevamente.';

            require __DIR__ . "/../views/publication-edit.php";
        }
    }



    public function delete() {

        $userId = $this->requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?action=my_publications");
            exit;
        }

        $csrfToken = $_POST['csrf_token'] ?? '';

        if (
            empty($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $csrfToken)
        ) {
            http_response_code(403);
            exit("Solicitud no válida. Actualiza la página e inténtalo nuevamente.");
        }

        $id = $_POST['id_publicacion'] ?? '';

        if (!ctype_digit((string)$id) || (int)$id <= 0) {
            http_response_code(404);
            require __DIR__ . '/../views/404.php';
            return;
        }

        $id = (int)$id;

        // Comprobar que la publicación pertenezca al usuario.
        $publication = $this->publication->getOwnedPublication($id, $userId);

        if (!$publication) {
            http_response_code(404);
            require __DIR__ . '/../views/404.php';
            return;
        }

        // Intentar eliminar lógicamente.
        $deleted = $this->publication->deleteOwnedPublication($id, $userId);

        if ($deleted) {
            header("Location: index.php?action=my_publications&message=deleted");
            exit;
        }

        // No se pudo eliminar: probablemente tiene operaciones pendientes.
        header("Location: index.php?action=my_publications&error=pending");
        exit;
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

        
        $uploadedImages = [];

        try {

            // Guardar físicamente las imágenes
            $uploadedImages = $this->storePublicationImages(
                $_FILES['imagenes'] ?? []
            );

            // Crear publicación y registrar las imágenes
            $publicationId = $this->publication->createWithImages(
                $data,
                $uploadedImages['paths']
            );

            header(
                "Location: index.php?action=publication&id=" . $publicationId
            );
            exit;

        } catch (Throwable $e) {

            // Limpiar archivos si falla el registro
            foreach ($uploadedImages['absolute'] ?? [] as $path) {

                if (is_file($path)) {
                    unlink($path);
                }
            }

            error_log("Error al crear publicación: " . $e->getMessage());

            $error = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'No fue posible crear la publicación. Inténtalo nuevamente.';

            require __DIR__ . "/../views/publication-create.php";
        }

    }


    /*
    ==========================================
    CONFIRMAR OPERACIÓN
    ==========================================
    */

    public function confirm() {

        $userId = $this->requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit("Método no permitido.");
        }

        $this->validateCsrf();

        $operationId = $_POST['id_operacion'] ?? '';
        $conversationId = $_POST['id_conversacion'] ?? '';

        if (
            !ctype_digit((string)$operationId) ||
            (int)$operationId <= 0 ||
            !ctype_digit((string)$conversationId) ||
            (int)$conversationId <= 0
        ) {
            http_response_code(400);
            exit("Datos de operación no válidos.");
        }

        // Verificar que la operación pertenezca
        // al comprador y a la conversación indicada
        $sql = "SELECT o.id_operacion
                FROM operaciones o
                INNER JOIN conversaciones c
                    ON c.id_publicacion = o.id_publicacion
                    AND c.id_comprador = o.id_comprador
                WHERE o.id_operacion = :operation
                AND c.id_conversacion = :conversation
                AND c.id_comprador = :buyer
                LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'operation' => (int)$operationId,
            'conversation' => (int)$conversationId,
            'buyer' => $userId
        ]);

        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(403);
            exit("No tienes permiso para responder esta operación.");
        }

        $result = $this->operation->confirmOperation(
            (int)$operationId,
            $userId
        );

        if ($result['success']) {
            $_SESSION['operation_success'] = $result['message'];
        } else {
            $_SESSION['operation_error'] = $result['message'];
        }

        header(
            "Location: index.php?action=conversation_detail&id=" .
            (int)$conversationId
        );
        exit;
    }


    /*
    ==========================================
    RECHAZAR OPERACIÓN
    ==========================================
    */

    public function reject() {

        $userId = $this->requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit("Método no permitido.");
        }

        $this->validateCsrf();

        $operationId = $_POST['id_operacion'] ?? '';
        $conversationId = $_POST['id_conversacion'] ?? '';

        if (
            !ctype_digit((string)$operationId) ||
            (int)$operationId <= 0 ||
            !ctype_digit((string)$conversationId) ||
            (int)$conversationId <= 0
        ) {
            http_response_code(400);
            exit("Datos de operación no válidos.");
        }

        // Verificar que la operación pertenezca
        // al comprador y a la conversación indicada
        $sql = "SELECT o.id_operacion
                FROM operaciones o
                INNER JOIN conversaciones c
                    ON c.id_publicacion = o.id_publicacion
                    AND c.id_comprador = o.id_comprador
                WHERE o.id_operacion = :operation
                AND c.id_conversacion = :conversation
                AND c.id_comprador = :buyer
                LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'operation' => (int)$operationId,
            'conversation' => (int)$conversationId,
            'buyer' => $userId
        ]);

        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(403);
            exit("No tienes permiso para responder esta operación.");
        }

        $result = $this->operation->rejectOperation(
            (int)$operationId,
            $userId
        );

        if ($result['success']) {
            $_SESSION['operation_success'] = $result['message'];
        } else {
            $_SESSION['operation_error'] = $result['message'];
        }

        header(
            "Location: index.php?action=conversation_detail&id=" .
            (int)$conversationId
        );
        exit;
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
