
<?php

require_once __DIR__ . "/../models/Operation.php";

class OperationController {

    private $operation;
    private $db;

    public function __construct($connection) {
        $this->db = $connection;
        $this->operation = new Operation($connection);
    }


    /*
    ==========================================
    VERIFICAR SESIÓN
    ==========================================
    */

    private function requireLogin() {

        if (empty($_SESSION['usuario']['id_usuario'])) {
            header("Location: index.php?action=login");
            exit;
        }

        return (int)$_SESSION['usuario']['id_usuario'];
    }


    /*
    ==========================================
    VALIDAR TOKEN CSRF
    ==========================================
    */

    private function validateCsrf() {

        $token = $_POST['csrf_token'] ?? '';

        if (
            empty($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            http_response_code(403);
            exit("Solicitud no válida.");
        }
    }


    /*
    ==========================================
    REGISTRAR OPERACIÓN DESDE CONVERSACIÓN
    ==========================================
    */

    public function create() {

        $userId = $this->requireLogin();

        // Solo aceptar solicitudes POST
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit("Método no permitido.");
        }

        // Validar CSRF
        $this->validateCsrf();

        // Recuperar datos del formulario
        $conversationId = $_POST['id_conversacion'] ?? '';
        $quantityInput = $_POST['cantidad'] ?? '';

        // Validar identificador
        if (
            !ctype_digit((string)$conversationId) ||
            (int)$conversationId <= 0
        ) {
            http_response_code(400);
            exit("Identificador de conversación no válido.");
        }

        // Validar cantidad
        if (
            filter_var($quantityInput, FILTER_VALIDATE_INT) === false ||
            (int)$quantityInput <= 0
        ) {
            header(
                "Location: index.php?action=conversation_detail&id=" .
                (int)$conversationId . "&error=quantity"
            );
            exit;
        }

        try {

            /*
            Obtener información de la conversación,
            publicación, comprador y vendedor.
            */

            $sql = "SELECT
                        c.id_conversacion,
                        c.id_publicacion,
                        c.id_comprador,
                        c.estado,
                        p.id_usuario AS id_vendedor

                    FROM conversaciones c

                    INNER JOIN publicaciones p
                        ON c.id_publicacion = p.id_publicacion

                    WHERE c.id_conversacion = :conversation
                    LIMIT 1";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                'conversation' => (int)$conversationId
            ]);

            $conversation = $stmt->fetch(PDO::FETCH_ASSOC);

            // Verificar que exista
            if (!$conversation) {
                http_response_code(404);
                exit("Conversación no encontrada.");
            }

            // Solamente el vendedor puede registrar la operación
            if ((int)$conversation['id_vendedor'] !== $userId) {
                http_response_code(403);
                exit("Solo el vendedor puede registrar una operación.");
            }

            // La conversación debe estar activa
            if ($conversation['estado'] !== 'activa') {
                header(
                    "Location: index.php?action=conversation_detail&id=" .
                    (int)$conversationId . "&error=closed"
                );
                exit;
            }

            // Registrar operación
            $result = $this->operation->createOperation(
                (int)$conversation['id_publicacion'],
                (int)$conversation['id_comprador'],
                $userId,
                (int)$quantityInput
            );

            if (!$result['success']) {

                $_SESSION['operation_error'] = $result['message'];

                header(
                    "Location: index.php?action=conversation_detail&id=" .
                    (int)$conversationId
                );

                exit;
            }

            $_SESSION['operation_success'] = $result['message'];

            header(
                "Location: index.php?action=conversation_detail&id=" .
                (int)$conversationId
            );

            exit;

        } catch (PDOException $e) {

            error_log(
                "Error en OperationController: " . $e->getMessage()
            );

            http_response_code(500);
            exit("No fue posible procesar la operación.");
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
            exit("Identificadores no válidos.");
        }

        // Verificar que la operación pertenezca al comprador
        // y a la conversación indicada.
        $sql = "SELECT o.id_operacion
                FROM operaciones o
                INNER JOIN conversaciones c
                    ON c.id_publicacion = o.id_publicacion
                    AND c.id_comprador = o.id_comprador
                WHERE o.id_operacion = :operation
                AND c.id_conversacion = :conversation
                AND o.id_comprador = :buyer
                LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'operation' => (int)$operationId,
            'conversation' => (int)$conversationId,
            'buyer' => $userId
        ]);

        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(403);
            exit("No tienes permiso para confirmar esta operación.");
        }

        // Confirmar mediante el modelo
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
            exit("Identificadores no válidos.");
        }

        // Verificar que la operación pertenezca al comprador
        // y a la conversación indicada.
        $sql = "SELECT o.id_operacion
                FROM operaciones o
                INNER JOIN conversaciones c
                    ON c.id_publicacion = o.id_publicacion
                    AND c.id_comprador = o.id_comprador
                WHERE o.id_operacion = :operation
                AND c.id_conversacion = :conversation
                AND o.id_comprador = :buyer
                LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'operation' => (int)$operationId,
            'conversation' => (int)$conversationId,
            'buyer' => $userId
        ]);

        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(403);
            exit("No tienes permiso para rechazar esta operación.");
        }

        // Rechazar mediante el modelo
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

}
