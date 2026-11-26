
<?php

$usuarioActual = (int) $_SESSION['usuario']['id_usuario'];

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$esComprador = $usuarioActual === (int) $conversation['id_comprador'];
$estaActiva = $conversation['estado'] === 'activa';

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Conversación | MarketBuap</title>

    <link rel="stylesheet" href="css/styles.css">
</head>

<body>

<header class="market-header">

    <div class="market-header-content">

        <a href="index.php" class="market-logo">
            MarketBuap
        </a>

        <nav class="market-nav">
            <a href="index.php">Inicio</a>
            <a href="index.php?action=conversations">Mis conversaciones</a>
            <a href="index.php?action=dashboard">Mi cuenta</a>
            <a href="index.php?action=logout">Cerrar sesión</a>
        </nav>

    </div>

</header>

<main class="chat-page">

    <section class="chat-card">

        <div class="chat-heading">

            <a href="index.php?action=conversations" class="chat-back">
                ← Volver a conversaciones
            </a>

            <div class="chat-publication-info">

                <div>
                    <h1><?= e($conversation['nombre_publicacion']) ?></h1>

                    <p>
                        Conversación con
                        <strong><?= e($conversation['nombre_contraparte']) ?></strong>
                    </p>
                </div>

                <span class="conversation-status status-<?= e($conversation['estado']) ?>">
                    <?= e(ucfirst($conversation['estado'])) ?>
                </span>

            </div>

        </div>

        <div
            class="chat-messages"
            id="chatMessages"
            data-conversation-id="<?= (int) $conversation['id_conversacion'] ?>"
            data-current-user-id="<?= $usuarioActual ?>"
            data-last-message-id="<?= !empty($messages) ? (int) end($messages)['id_mensaje'] : 0 ?>"
            data-poll-url="index.php?action=poll_messages"
        >

            <?php if (empty($messages)): ?>

                <div class="chat-empty">
                    <p>Aún no hay mensajes.</p>
                    <span>Envía el primer mensaje para iniciar la conversación.</span>
                </div>

            <?php else: ?>

                <?php foreach ($messages as $message): ?>

                    <?php
                    $esPropio = (int) $message['id_emisor'] === $usuarioActual;
                    ?>

                    <div class="message-row <?= $esPropio ? 'message-row-own' : 'message-row-other' ?>">

                        <div class="message-bubble <?= $esPropio ? 'message-own' : 'message-other' ?>">

                            <span class="message-sender">
                                <?= $esPropio ? 'Tú' : e($message['nombre_emisor']) ?>
                            </span>

                            <p class="message-content">
                                <?= nl2br(e($message['contenido'])) ?>
                            </p>

                            <span class="message-date">
                                <?= e($message['fecha_envio']) ?>
                            </span>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

        <?php if ($estaActiva): ?>

            <form
                action="index.php?action=send_message"
                method="POST"
                class="chat-form"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['csrf_token']) ?>"
                >

                <input
                    type="hidden"
                    name="id_conversacion"
                    value="<?= (int) $conversation['id_conversacion'] ?>"
                >

                <textarea
                    name="contenido"
                    placeholder="Escribe un mensaje..."
                    rows="2"
                    required
                ></textarea>

                <button type="submit" class="chat-send-button">
                    Enviar mensaje
                </button>

            </form>

        <?php else: ?>

            <div class="chat-closed-notice">
                Esta conversación está cerrada.
            </div>

            <?php if ($esComprador): ?>

                <form
                    action="index.php?action=reopen_conversation"
                    method="POST"
                    class="chat-action-form"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($_SESSION['csrf_token']) ?>"
                    >

                    <input
                        type="hidden"
                        name="id_conversacion"
                        value="<?= (int) $conversation['id_conversacion'] ?>"
                    >

                    <button type="submit" class="chat-reopen-button">
                        Reabrir conversación
                    </button>

                </form>

            <?php endif; ?>

        <?php endif; ?>

        <?php if ($estaActiva): ?>

            <form
                action="index.php?action=close_conversation"
                method="POST"
                class="chat-action-form"
                onsubmit="return confirm('¿Deseas cerrar esta conversación?');"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['csrf_token']) ?>"
                >

                <input
                    type="hidden"
                    name="id_conversacion"
                    value="<?= (int) $conversation['id_conversacion'] ?>"
                >

                <button type="submit" class="chat-close-button">
                    Cerrar conversación
                </button>

            </form>

        <?php endif; ?>

    </section>

</main>

<footer class="market-footer">
    <p>MarketBuap · Marketplace universitario</p>
</footer>


    <script>
    document.addEventListener('DOMContentLoaded', function () {

        const chat = document.getElementById('chatMessages');

        if (!chat) {
            return;
        }

        const conversationId = chat.dataset.conversationId;
        const currentUserId = Number(chat.dataset.currentUserId);
        const pollUrl = chat.dataset.pollUrl;

        let lastMessageId = Number(chat.dataset.lastMessageId);

        // Mantener el chat en la parte inferior al abrirlo
        chat.scrollTop = chat.scrollHeight;

        /*
        ======================================
        CREAR ELEMENTO DE MENSAJE
        ======================================
        */

        function createMessage(message) {

            const isOwnMessage =
                Number(message.id_emisor) === currentUserId;

            const row = document.createElement('div');

            row.className = 'message-row ' +
                (isOwnMessage
                    ? 'message-row-own'
                    : 'message-row-other');

            const bubble = document.createElement('div');

            bubble.className = 'message-bubble ' +
                (isOwnMessage
                    ? 'message-own'
                    : 'message-other');

            const sender = document.createElement('span');

            sender.className = 'message-sender';

            sender.textContent = isOwnMessage
                ? 'Tú'
                : message.nombre_emisor;

            const content = document.createElement('p');

            content.className = 'message-content';

            // textContent evita interpretar HTML enviado por usuarios
            content.textContent = message.contenido;

            content.style.whiteSpace = 'pre-wrap';

            const date = document.createElement('span');

            date.className = 'message-date';

            date.textContent = message.fecha_envio;

            bubble.appendChild(sender);
            bubble.appendChild(content);
            bubble.appendChild(date);

            row.appendChild(bubble);

            return row;
        }

        /*
        ======================================
        CONSULTAR MENSAJES NUEVOS
        ======================================
        */

        async function loadNewMessages() {

            try {

                const params = new URLSearchParams({
                    id: conversationId,
                    last_message_id: lastMessageId
                });

                const response = await fetch(
                    pollUrl + '&' + params.toString(),
                    {
                        method: 'GET',
                        credentials: 'same-origin',
                        cache: 'no-store',
                        headers: {
                            'Accept': 'application/json'
                        }
                    }
                );

                if (!response.ok) {
                    return;
                }

                const data = await response.json();

                if (!data.success || !Array.isArray(data.messages)) {
                    return;
                }

                if (data.messages.length === 0) {
                    return;
                }

                // Eliminar aviso de conversación vacía
                const emptyMessage = chat.querySelector('.chat-empty');

                if (emptyMessage) {
                    emptyMessage.remove();
                }

                // Agregar los mensajes recibidos
                data.messages.forEach(function (message) {

                    const messageId = Number(message.id_mensaje);

                    // Evitar duplicados
                    if (messageId <= lastMessageId) {
                        return;
                    }

                    chat.appendChild(createMessage(message));

                    lastMessageId = messageId;

                });

                // Actualizar el último identificador
                chat.dataset.lastMessageId = lastMessageId;

                // Mostrar los mensajes más recientes
                chat.scrollTop = chat.scrollHeight;

            } catch (error) {

                console.error(
                    'Error al actualizar los mensajes:',
                    error
                );

            }

        }

        // Primera consulta y actualización cada 3 segundos
        loadNewMessages();

        setInterval(loadNewMessages, 3000);

    });
</script>
</body>
</html>

