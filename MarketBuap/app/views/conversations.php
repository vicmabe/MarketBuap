
<?php

$usuarioActual = (int) $_SESSION['usuario']['id_usuario'];

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Mis conversaciones | MarketBuap</title>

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
            <a href="index.php?action=conversations" class="active">
                Mis conversaciones
            </a>
            <a href="index.php?action=dashboard">Mi cuenta</a>
            <a href="index.php?action=logout">Cerrar sesión</a>
        </nav>

    </div>

</header>

<main class="conversations-page">

    <section class="page-heading">

        <div>
            <h1>Mis conversaciones</h1>
            <p>Consulta tus mensajes y mantente en contacto con otros usuarios.</p>
        </div>

        <a href="index.php" class="back-link">
            Explorar publicaciones
        </a>

    </section>

    <section class="conversations-section">

        <?php if (empty($conversations)): ?>

            <div class="empty-conversations">

                <div class="empty-icon">✉</div>

                <h2>No tienes conversaciones todavía</h2>

                <p>
                    Cuando contactes a un vendedor o alguien te escriba,
                    tus conversaciones aparecerán aquí.
                </p>

                <a href="index.php" class="primary-button">
                    Explorar publicaciones
                </a>

            </div>

        <?php else: ?>

           <div
    id="conversationsContainer"
    data-poll-url="index.php?action=poll_conversations"
>

    <?php if (!empty($conversations)): ?>

        <div class="conversations-list" id="conversationsList">

            <?php foreach ($conversations as $conversation): ?>

                <?php
                    $noLeidos = (int) $conversation['mensajes_no_leidos'];
                    $estado = $conversation['estado'];
                ?>

                <a
                    href="index.php?action=conversation_detail&id=<?= (int) $conversation['id_conversacion'] ?>"
                    class="conversation-card"
                >

                    <div class="conversation-avatar">
                        <?= strtoupper(substr(
                            $conversation['nombre_contraparte'],
                            0,
                            1
                        )) ?>
                    </div>

                    <div class="conversation-main">

                        <div class="conversation-top">

                            <h2>
                                <?= e($conversation['nombre_contraparte']) ?>
                            </h2>

                            <span class="conversation-status status-<?= e($estado) ?>">
                                <?= e(ucfirst($estado)) ?>
                            </span>

                        </div>

                        <h3 class="conversation-publication">
                            <?= e($conversation['nombre_publicacion']) ?>
                        </h3>

                        <p class="conversation-last-message">

                            <?php if (!empty($conversation['ultimo_mensaje'])): ?>
                                <?= e($conversation['ultimo_mensaje']) ?>
                            <?php else: ?>
                                <span>Sin mensajes todavía</span>
                            <?php endif; ?>

                        </p>

                    </div>

                    <?php if ($noLeidos > 0): ?>
                        <div class="conversation-unread">
                            <?= $noLeidos > 99 ? '99+' : $noLeidos ?>
                        </div>
                    <?php endif; ?>

                </a>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="empty-conversations" id="emptyConversations">
            <p>Aún no tienes conversaciones.</p>
            <span>Cuando contactes a un vendedor o alguien te contacte, aparecerán aquí.</span>
        </div>

    <?php endif; ?>

</div>

        <?php endif; ?>

    </section>

</main>

<footer class="market-footer">
    <p>MarketBuap · Marketplace universitario</p>
</footer>


    <script>
    document.addEventListener('DOMContentLoaded', () => {

        const container = document.getElementById('conversationsContainer');

        if (!container) return;

        const pollUrl = container.dataset.pollUrl;

        async function updateConversations() {
            try {
                const response = await fetch(pollUrl, {
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    cache: 'no-store'
                });

                if (!response.ok) {
                    throw new Error('Error al consultar las conversaciones');
                }

                const data = await response.json();

                if (!data.success) return;

                renderConversations(data.conversations);

            } catch (error) {
                console.error('Error al actualizar conversaciones:', error);
            }
        }

        function renderConversations(conversations) {

            let list = document.getElementById('conversationsList');
            let empty = document.getElementById('emptyConversations');

            if (!conversations || conversations.length === 0) {

                if (list) list.remove();

                if (!empty) {
                    empty = document.createElement('div');
                    empty.id = 'emptyConversations';
                    empty.className = 'empty-conversations';

                    const message = document.createElement('p');
                    message.textContent = 'Aún no tienes conversaciones.';

                    const description = document.createElement('span');
                    description.textContent =
                        'Cuando contactes a un vendedor o alguien te contacte, aparecerán aquí.';

                    empty.append(message, description);
                    container.appendChild(empty);
                }

                return;
            }

            if (empty) empty.remove();

            if (!list) {
                list = document.createElement('div');
                list.className = 'conversations-list';
                list.id = 'conversationsList';
                container.appendChild(list);
            }

            list.replaceChildren();

            conversations.forEach(conversation => {

                const card = document.createElement('a');
                card.className = 'conversation-card';
                card.href =
                    `index.php?action=conversation_detail&id=${encodeURIComponent(conversation.id_conversacion)}`;

                const avatar = document.createElement('div');
                avatar.className = 'conversation-avatar';
                avatar.textContent =
                    (conversation.nombre_contraparte || '?').charAt(0).toUpperCase();

                const main = document.createElement('div');
                main.className = 'conversation-main';

                const top = document.createElement('div');
                top.className = 'conversation-top';

                const name = document.createElement('h2');
                name.textContent = conversation.nombre_contraparte || '';

                const status = document.createElement('span');
                status.className =
                    `conversation-status status-${conversation.estado}`;
                status.textContent =
                    conversation.estado.charAt(0).toUpperCase() +
                    conversation.estado.slice(1);

                top.append(name, status);

                const publication = document.createElement('h3');
                publication.className = 'conversation-publication';
                publication.textContent = conversation.nombre_publicacion || '';

                const lastMessage = document.createElement('p');
                lastMessage.className = 'conversation-last-message';
                lastMessage.textContent =
                    conversation.ultimo_mensaje || 'Sin mensajes todavía';

                main.append(top, publication, lastMessage);
                card.append(avatar, main);

                const unread = Number(conversation.mensajes_no_leidos);

                if (unread > 0) {
                    const badge = document.createElement('div');
                    badge.className = 'conversation-unread';
                    badge.textContent = unread > 99 ? '99+' : unread;
                    card.appendChild(badge);
                }

                list.appendChild(card);
            });
        }

        // Primera actualización después de cargar la página.
        updateConversations();

        // Actualizar cada 3 segundos.
        setInterval(updateConversations, 3000);

    });
    </script>


</body>
</html>
