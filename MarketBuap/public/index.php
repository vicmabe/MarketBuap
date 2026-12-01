<?php

session_start();

// Generar token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Configuración y controladores
require_once __DIR__ . "/../app/config/database.php";
require_once __DIR__ . "/../app/controllers/HomeController.php";
require_once __DIR__ . "/../app/controllers/AuthController.php";
require_once __DIR__ . "/../app/controllers/PublicationController.php";
require_once __DIR__ . "/../app/controllers/ConversationController.php";
require_once __DIR__ . "/../app/controllers/OperationController.php";

// Conexión a la base de datos
$database = new Database();
$db = $database->connect();

// Acción solicitada
$action = $_GET['action'] ?? 'home';

// Controladores
$authController = new AuthController($db);
$conversationController = new ConversationController($db);
$publicationController = new PublicationController($db);
$operationController = new OperationController($db);

// Enrutamiento
switch ($action) {

    // AUTENTICACIÓN

    case 'register':
        $authController->register();
        break;

    case 'login':
        $authController->login();
        break;

    case 'dashboard':
        $authController->dashboard();
        break;

    case 'logout':
        $authController->logout();
        break;


    // PUBLICACIONES

    case 'publication':
        $controller = new PublicationController($db);
        $controller->detail();
        break;

    case 'create_publication':

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $publicationController->create();
        } else {
            $publicationController->createForm();
        }

    break;

    case 'my_publications':
        $publicationController->myPublications();
        break;

    case 'edit_publication':
        $publicationController->editForm();
        break;

    case 'update_publication':
        $publicationController->update();
        break;

    case 'delete_publication':
        $publicationController->delete();
        break;
    // CONVERSACIONES

    case 'conversation':
        $conversationController->open();
        break;

    case 'conversations':
        $conversationController->index();
        break;

    case 'send_message':
        $conversationController->sendMessage();
        break;

    case 'close_conversation':
        $conversationController->close();
        break;

    case 'reopen_conversation':
        $conversationController->reopen();
        break;

    case 'conversation_detail':
        $conversationController->detail();
        break;

    case 'poll_messages':
        $conversationController->pollMessages();
        break;

    case 'poll_conversations':
        $conversationController->pollConversations();
        break;

    case 'create_operation':
        $operationController->create();
        break;

    case 'confirm_operation':
        $operationController->confirm();
        break;

    case 'reject_operation':
        $operationController->reject();
        break;

    // CATÁLOGO PRINCIPAL

    case 'home':
    default:
        $controller = new HomeController($db);
        $controller->index();
        break;
}
