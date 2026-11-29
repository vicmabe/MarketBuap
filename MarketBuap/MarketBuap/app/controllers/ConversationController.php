
<?php

require_once __DIR__ . "/../models/Conversation.php";

class ConversationController {

    private $conversation;
    private $db;

    public function __construct($connection) {
        $this->db = $connection;
        $this->conversation = new Conversation($connection);
    }

    /*
    ==========================================
    VERIFICAR SESIÓN
    ==========================================
    */

    private function requireLogin() {

        if (!isset($_SESSION['usuario']['id_usuario'])) {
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
    ABRIR O RECUPERAR CONVERSACIÓN
    ==========================================
    */

    public function open() {

        $userId = $this->requireLogin();

        $publicationId = $_GET['id'] ?? '';

        if (
            !ctype_digit((string)$publicationId) ||
            (int)$publicationId <= 0
        ) {
            http_response_code(400);
            exit("Identificador de publicación no válido.");
        }

        $conversationId = $this->conversation->getOrCreate(
            (int)$publicationId,
            $userId
        );

        if (!$conversationId) {
            http_response_code(403);
            exit("No es posible iniciar una conversación con esta publicación.");
        }

        header(
            "Location: index.php?action=conversation_detail&id=" .
            $conversationId
        );

        exit;
    }


    /*
    ==========================================
    LISTAR CONVERSACIONES
    ==========================================
    */

    public function index() {

        $userId = $this->requireLogin();

        $conversations = $this->conversation->getUserConversations(
            $userId
        );

        require __DIR__ . "/../views/conversations.php";
    }


/*
==========================================
ACTUALIZAR LISTA DE CONVERSACIONES (AJAX)
==========================================
*/

    public function pollConversations() {

        $userId = $this->requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            exit;
        }

        // Obtener las conversaciones actualizadas
        $conversations = $this->conversation->getUserConversations(
            $userId
        );

        // Responder en formato JSON
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        echo json_encode(
            [
                'success' => true,
                'conversations' => $conversations
            ],
            JSON_UNESCAPED_UNICODE
        );

        exit;
}


    
    /*
    ==========================================
    MOSTRAR DETALLE DE CONVERSACIÓN
    ==========================================
    */

    public function detail() {

        $userId = $this->requireLogin();

        $conversationId = $_GET['id'] ?? '';

        if (
            !ctype_digit((string)$conversationId) ||
            (int)$conversationId <= 0
        ) {
            http_response_code(400);
            exit("Identificador de conversación no válido.");
        }

        $conversation = $this->conversation->getByIdForUser(
            (int)$conversationId,
            $userId
        );

        if (!$conversation) {
            http_response_code(404);
            exit("Conversación no encontrada.");
        }

        // Marcar como leídos los mensajes recibidos
        $this->conversation->markMessagesAsRead(
            (int)$conversationId,
            $userId
        );

       $messages = $this->conversation->getMessages(
            (int)$conversationId
        );

        // Consultar operaciones relacionadas con la conversación
        require_once __DIR__ . "/../models/Operation.php";

        $operationModel = new Operation($this->db);

        $operations = $operationModel->getConversationOperations(
            (int)$conversationId,
            $userId
        );

        require __DIR__ . "/../views/conversation-detail.php";
    }


/*
==========================================
CONSULTAR MENSAJES NUEVOS (AJAX)
==========================================
*/

    public function pollMessages() {

        $userId = $this->requireLogin();

        // Evitar solicitudes por métodos distintos a GET
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            exit;
        }

        // Obtener identificadores
        $conversationId = $_GET['id'] ?? '';
        $lastMessageId = $_GET['last_message_id'] ?? '0';

        // Validar identificadores
        if (
            !ctype_digit((string)$conversationId) ||
            (int)$conversationId <= 0 ||
            !ctype_digit((string)$lastMessageId)
        ) {
            http_response_code(400);
            exit;
        }

        // Verificar que el usuario pertenezca a la conversación
        $conversation = $this->conversation->getByIdForUser(
            (int)$conversationId,
            $userId
        );

        if (!$conversation) {
            http_response_code(404);
            exit;
        }

        // Obtener únicamente los mensajes nuevos
        $newMessages = $this->conversation->getMessagesAfter(
            (int)$conversationId,
            (int)$lastMessageId
        );

        // Marcar como leídos los mensajes recibidos
        $this->conversation->markMessagesAsRead(
            (int)$conversationId,
            $userId
        );

        // Responder en formato JSON
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        echo json_encode(
            [
                'success' => true,
                'messages' => $newMessages
            ],
            JSON_UNESCAPED_UNICODE
        );

        exit;
    }


    /*
    ==========================================
    ENVIAR MENSAJE
    ==========================================
    */

    public function sendMessage() {

        $userId = $this->requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit("Método no permitido.");
        }

        $this->validateCsrf();

        $conversationId = $_POST['id_conversacion'] ?? '';
        $content = $_POST['contenido'] ?? '';

        if (
            !ctype_digit((string)$conversationId) ||
            (int)$conversationId <= 0
        ) {
            http_response_code(400);
            exit("Identificador de conversación no válido.");
        }

        $result = $this->conversation->sendMessage(
            (int)$conversationId,
            $userId,
            $content
        );

        if (!$result) {
            http_response_code(400);
            exit("No fue posible enviar el mensaje.");
        }

        header(
            "Location: index.php?action=conversation_detail&id=" .
            (int)$conversationId
        );

        exit;
    }


    /*
    ==========================================
    CERRAR CONVERSACIÓN
    ==========================================
    */

    public function close() {

        $userId = $this->requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit("Método no permitido.");
        }

        $this->validateCsrf();

        $conversationId = $_POST['id_conversacion'] ?? '';

        if (
            !ctype_digit((string)$conversationId) ||
            (int)$conversationId <= 0
        ) {
            http_response_code(400);
            exit("Identificador no válido.");
        }

        $result = $this->conversation->closeConversation(
            (int)$conversationId,
            $userId
        );

        if (!$result) {
            http_response_code(400);
            exit("No fue posible cerrar la conversación.");
        }

        header(
            "Location: index.php?action=conversation_detail&id=" .
            (int)$conversationId
        );

        exit;
    }


    /*
    ==========================================
    REABRIR CONVERSACIÓN
    ==========================================
    */

    public function reopen() {

        $userId = $this->requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit("Método no permitido.");
        }

        $this->validateCsrf();

        $conversationId = $_POST['id_conversacion'] ?? '';

        if (
            !ctype_digit((string)$conversationId) ||
            (int)$conversationId <= 0
        ) {
            http_response_code(400);
            exit("Identificador no válido.");
        }

        $result = $this->conversation->reopenConversation(
            (int)$conversationId,
            $userId
        );

        if (!$result) {
            http_response_code(403);
            exit("Solo el comprador puede reabrir una conversación cerrada.");
        }

        header(
            "Location: index.php?action=conversation_detail&id=" .
            (int)$conversationId
        );

        exit;
    }

}
