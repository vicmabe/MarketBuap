
<?php

class Conversation {

    private $db;

    public function __construct($connection) {
        $this->db = $connection;
    }

    /*
    ==========================================
    1. CREAR O RECUPERAR UNA CONVERSACIÓN
    ==========================================
    */

    public function getOrCreate($publicationId, $buyerId) {

        // Primero comprobar si ya existe una conversación
        $sql = "SELECT id_conversacion
                FROM conversaciones
                WHERE id_publicacion = :publication
                AND id_comprador = :buyer
                LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'publication' => $publicationId,
            'buyer' => $buyerId
        ]);

        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {

            $conversationId = (int)$existing['id_conversacion'];

            // Reabrir si el comprador vuelve a contactar
            $sql = "UPDATE conversaciones
                    SET estado = 'activa'
                    WHERE id_conversacion = :conversation
                    AND id_comprador = :buyer
                    AND estado = 'cerrada'";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                'conversation' => $conversationId,
                'buyer' => $buyerId
            ]);

            return $conversationId;
        }

        // Comprobar que la publicación permita iniciar una conversación
        $sql = "SELECT
                    p.id_usuario,
                    p.estado,
                    p.tipo_publicacion,
                    p.stock,
                    p.stock_reservado,
                    u.activo,
                    u.eliminado
                FROM publicaciones p
                INNER JOIN usuarios u
                    ON p.id_usuario = u.id_usuario
                WHERE p.id_publicacion = :publication
                AND p.eliminado = 0";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['publication' => $publicationId]);

        $publication = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$publication) {
            return false;
        }

        // No permitir contactar al propietario de la publicación
        if ((int)$publication['id_usuario'] === (int)$buyerId) {
            return false;
        }

        // Verificar que vendedor y publicación estén disponibles
        if (
            $publication['estado'] !== 'disponible' ||
            (int)$publication['activo'] !== 1 ||
            (int)$publication['eliminado'] !== 0
        ) {
            return false;
        }

        // Comprobar inventario cuando se trata de un producto
        if ($publication['tipo_publicacion'] === 'producto') {

            $available =
                (int)$publication['stock'] -
                (int)$publication['stock_reservado'];

            if ($available <= 0) {
                return false;
            }
        }

        /*
        INSERT IGNORE permite recuperar una conversación
        existente si dos solicitudes intentan crearla
        prácticamente al mismo tiempo.
        La restricción UNIQUE de la tabla evita duplicados.
        */

        $sql = "INSERT INTO conversaciones (
                    id_publicacion,
                    id_comprador,
                    fecha_creacion,
                    estado
                )
                VALUES (
                    :publication,
                    :buyer,
                    CURRENT_TIMESTAMP,
                    'activa'
                )
                ON DUPLICATE KEY UPDATE
                    id_conversacion =
                    LAST_INSERT_ID(id_conversacion)";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'publication' => $publicationId,
            'buyer' => $buyerId
        ]);

        $conversationId = (int)$this->db->lastInsertId();

        return $conversationId > 0
            ? $conversationId
            : false;
    }


    /*
    ==========================================
    2. OBTENER UNA CONVERSACIÓN
    ==========================================
    */

    
    public function getByIdForUser($conversationId, $userId) {

        $sql = "SELECT
                    c.id_conversacion,
                    c.id_publicacion,
                    c.id_comprador,
                    c.fecha_creacion,
                    c.estado,

                    p.titulo AS nombre_publicacion,
                    p.id_usuario AS id_vendedor,
                    p.tipo_publicacion,
                    p.stock,
                    p.stock_reservado,

                    CASE
                        WHEN c.id_comprador = :buyer
                        THEN vendedor.nombre
                        ELSE comprador.nombre
                    END AS nombre_contraparte

                FROM conversaciones c

                INNER JOIN publicaciones p
                    ON c.id_publicacion = p.id_publicacion

                INNER JOIN usuarios comprador
                    ON c.id_comprador = comprador.id_usuario

                INNER JOIN usuarios vendedor
                    ON p.id_usuario = vendedor.id_usuario

                WHERE c.id_conversacion = :conversation
                AND (
                    c.id_comprador = :buyer_filter
                    OR p.id_usuario = :seller
                )
                LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'buyer' => $userId,
            'conversation' => $conversationId,
            'buyer_filter' => $userId,
            'seller' => $userId
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }



    /*
    ==========================================
    3. OBTENER CONVERSACIONES DEL USUARIO
    ==========================================
    */

    
    public function getUserConversations($userId) {

        $sql = "SELECT
                    c.id_conversacion,
                    c.id_publicacion,
                    c.fecha_creacion,
                    c.estado,

                    p.titulo AS nombre_publicacion,

                    CASE
                        WHEN c.id_comprador = :user_buyer
                        THEN vendedor.nombre
                        ELSE comprador.nombre
                    END AS nombre_contraparte,

                    (
                        SELECT m.contenido
                        FROM mensajes m
                        WHERE m.id_conversacion = c.id_conversacion
                        ORDER BY m.fecha_envio DESC, m.id_mensaje DESC
                        LIMIT 1
                    ) AS ultimo_mensaje,

                    (
                        SELECT COUNT(*)
                        FROM mensajes m
                        WHERE m.id_conversacion = c.id_conversacion
                        AND m.id_emisor <> :user_reader
                        AND m.leido = 0
                    ) AS mensajes_no_leidos

                FROM conversaciones c

                INNER JOIN publicaciones p
                    ON c.id_publicacion = p.id_publicacion

                INNER JOIN usuarios comprador
                    ON c.id_comprador = comprador.id_usuario

                INNER JOIN usuarios vendedor
                    ON p.id_usuario = vendedor.id_usuario

                WHERE
                    c.id_comprador = :user_buyer_filter
                    OR p.id_usuario = :user_seller_filter

                ORDER BY c.fecha_creacion DESC";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'user_buyer' => $userId,
            'user_reader' => $userId,
            'user_buyer_filter' => $userId,
            'user_seller_filter' => $userId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }



    /*
    ==========================================
    4. OBTENER MENSAJES
    ==========================================
    */

    public function getMessages($conversationId) {

        $sql = "SELECT
                    m.id_mensaje,
                    m.id_conversacion,
                    m.id_emisor,
                    m.contenido,
                    m.fecha_envio,
                    m.leido,
                    u.nombre AS nombre_emisor

                FROM mensajes m

                INNER JOIN usuarios u
                    ON m.id_emisor = u.id_usuario

                WHERE m.id_conversacion = :conversation

                ORDER BY m.fecha_envio ASC, m.id_mensaje ASC";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'conversation' => $conversationId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


/*
==========================================
4.1. OBTENER MENSAJES NUEVOS
==========================================
*/

    public function getMessagesAfter($conversationId, $lastMessageId) {

        $sql = "SELECT
                    m.id_mensaje,
                    m.id_conversacion,
                    m.id_emisor,
                    m.contenido,
                    m.fecha_envio,
                    m.leido,
                    u.nombre AS nombre_emisor

                FROM mensajes m

                INNER JOIN usuarios u
                    ON m.id_emisor = u.id_usuario

                WHERE m.id_conversacion = :conversation
                AND m.id_mensaje > :last_message

                ORDER BY m.id_mensaje ASC";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'conversation' => $conversationId,
            'last_message' => $lastMessageId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    /*
    ==========================================
    5. MARCAR MENSAJES COMO LEÍDOS
    ==========================================
    */

    public function markMessagesAsRead($conversationId, $userId) {

        $sql = "UPDATE mensajes m

                INNER JOIN conversaciones c
                    ON m.id_conversacion = c.id_conversacion

                INNER JOIN publicaciones p
                    ON c.id_publicacion = p.id_publicacion

                SET m.leido = 1

                WHERE m.id_conversacion = :conversation
                AND m.id_emisor <> :sender

                AND (
                    c.id_comprador = :buyer
                    OR p.id_usuario = :seller
                )";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'conversation' => $conversationId,
            'sender' => $userId,
            'buyer' => $userId,
            'seller' => $userId
        ]);
    }


    /*
    ==========================================
    6. ENVIAR MENSAJE
    ==========================================
    */

    public function sendMessage($conversationId, $userId, $content) {

        $content = trim($content);

        // No permitir mensajes vacíos
        if ($content === '') {
            return false;
        }

        // Comprobar que la conversación existe y pertenece al usuario
        $conversation = $this->getByIdForUser(
            $conversationId,
            $userId
        );

        if (!$conversation) {
            return false;
        }

        // No permitir enviar mensajes en conversaciones cerradas
        if ($conversation['estado'] !== 'activa') {
            return false;
        }

        // Registrar mensaje
        $sql = "INSERT INTO mensajes (
                    id_conversacion,
                    id_emisor,
                    contenido,
                    fecha_envio,
                    leido
                )
                VALUES (
                    :conversation,
                    :sender,
                    :content,
                    CURRENT_TIMESTAMP,
                    0
                )";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'conversation' => $conversationId,
            'sender' => $userId,
            'content' => $content
        ]);

        return (int)$this->db->lastInsertId();
    }


    /*
    ==========================================
    7. CERRAR CONVERSACIÓN
    ==========================================
    Ambos participantes pueden cerrarla.
    ==========================================
    */

    public function closeConversation($conversationId, $userId) {

        $sql = "UPDATE conversaciones c

                INNER JOIN publicaciones p
                    ON c.id_publicacion = p.id_publicacion

                SET c.estado = 'cerrada'

                WHERE c.id_conversacion = :conversation

                AND c.estado = 'activa'

                AND (
                    c.id_comprador = :buyer
                    OR p.id_usuario = :seller
                )";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'conversation' => $conversationId,
            'buyer' => $userId,
            'seller' => $userId
        ]);

        return $stmt->rowCount() > 0;
    }


    /*
    ==========================================
    8. REABRIR CONVERSACIÓN
    ==========================================
    Solamente el comprador puede reabrirla.
    ==========================================
    */

    public function reopenConversation($conversationId, $userId) {

        $sql = "UPDATE conversaciones

                SET estado = 'activa'

                WHERE id_conversacion = :conversation
                AND id_comprador = :buyer
                AND estado = 'cerrada'";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'conversation' => $conversationId,
            'buyer' => $userId
        ]);

        return $stmt->rowCount() > 0;
    }

}
