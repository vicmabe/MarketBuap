
<?php

class Operation {

    private $db;

    public function __construct($connection) {
        $this->db = $connection;
    }


    /*
    ==========================================
    1. REGISTRAR UNA OPERACIÓN
    ==========================================
    El vendedor registra una operación para
    un comprador y reserva el inventario.
    ==========================================
    */

    public function createOperation(
        $publicationId,
        $buyerId,
        $sellerId,
        $quantity
    ) {

        // Validar identificadores y cantidad
        if (
            (int)$publicationId <= 0 ||
            (int)$buyerId <= 0 ||
            (int)$sellerId <= 0 ||
            (int)$quantity <= 0 ||
            (int)$buyerId === (int)$sellerId
        ) {
            return [
                'success' => false,
                'message' => 'Los datos de la operación no son válidos.'
            ];
        }

        try {

            // Iniciar transacción
            $this->db->beginTransaction();

            /*
            Bloquear la publicación para evitar
            que dos operaciones reserven las
            mismas unidades simultáneamente.
            */

            $sql = "SELECT
                        p.id_publicacion,
                        p.id_usuario,
                        p.tipo_publicacion,
                        p.precio,
                        p.stock,
                        p.stock_reservado,
                        p.estado,
                        p.eliminado,
                        u.activo,
                        u.eliminado AS usuario_eliminado

                    FROM publicaciones p

                    INNER JOIN usuarios u
                        ON p.id_usuario = u.id_usuario

                    WHERE p.id_publicacion = :publication
                    AND p.id_usuario = :seller

                    LIMIT 1
                    FOR UPDATE";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                'publication' => $publicationId,
                'seller' => $sellerId
            ]);

            $publication = $stmt->fetch(PDO::FETCH_ASSOC);

            // Verificar que la publicación pertenezca al vendedor
            if (!$publication) {
                $this->db->rollBack();

                return [
                    'success' => false,
                    'message' => 'La publicación no existe o no te pertenece.'
                ];
            }

            // Verificar disponibilidad de publicación y vendedor
            if (
                $publication['estado'] !== 'disponible' ||
                (int)$publication['eliminado'] !== 0 ||
                (int)$publication['activo'] !== 1 ||
                (int)$publication['usuario_eliminado'] !== 0
            ) {
                $this->db->rollBack();

                return [
                    'success' => false,
                    'message' => 'La publicación no está disponible.'
                ];
            }

            // Verificar que el comprador exista y esté activo
            $sql = "SELECT id_usuario
                    FROM usuarios
                    WHERE id_usuario = :buyer
                    AND activo = 1
                    AND eliminado = 0
                    LIMIT 1";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                'buyer' => $buyerId
            ]);

            if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                $this->db->rollBack();

                return [
                    'success' => false,
                    'message' => 'El comprador no existe o no está activo.'
                ];
            }

            // Los servicios siempre utilizan cantidad 1
            if (
                $publication['tipo_publicacion'] === 'servicio' &&
                (int)$quantity !== 1
            ) {
                $this->db->rollBack();

                return [
                    'success' => false,
                    'message' => 'Los servicios solamente permiten una unidad.'
                ];
            }

            /*
            Validar y reservar inventario
            únicamente para productos.
            */

            if ($publication['tipo_publicacion'] === 'producto') {

                $stockDisponible =
                    (int)$publication['stock'] -
                    (int)$publication['stock_reservado'];

                if ($stockDisponible < (int)$quantity) {

                    $this->db->rollBack();

                    return [
                        'success' => false,
                        'message' => 'No hay suficiente inventario disponible.'
                    ];
                }

                // Incrementar unidades reservadas
                $sql = "UPDATE publicaciones
                       SET stock_reservado = stock_reservado + :quantity,
                        estado = CASE
                            WHEN stock - stock_reservado = 0
                            THEN 'reservado'
                            ELSE estado
                        END
                        WHERE id_publicacion = :publication";

                $stmt = $this->db->prepare($sql);

                $stmt->execute([
                    'quantity' => $quantity,
                    'publication' => $publicationId
                ]);
            }

            // Calcular límite de respuesta: 48 horas
            $sql = "INSERT INTO operaciones (
                        id_publicacion,
                        id_comprador,
                        cantidad,
                        precio_unitario,
                        estado,
                        fecha_registro,
                        fecha_confirmacion,
                        fecha_limite_respuesta
                    )
                    VALUES (
                        :publication,
                        :buyer,
                        :quantity,
                        :price,
                        'pendiente',
                        CURRENT_TIMESTAMP,
                        NULL,
                        DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 48 HOUR)
                    )";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                'publication' => $publicationId,
                'buyer' => $buyerId,
                'quantity' => $quantity,
                'price' => $publication['precio']
            ]);

            $operationId = (int)$this->db->lastInsertId();

            // Confirmar todos los cambios
            $this->db->commit();

            return [
                'success' => true,
                'id_operacion' => $operationId,
                'message' => 'La operación se registró correctamente.'
            ];

        } catch (PDOException $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log(
                "Error al registrar operación: " . $e->getMessage()
            );

            return [
                'success' => false,
                'message' => 'No fue posible registrar la operación.'
            ];
        }
    }


    /*
    ==========================================
    2. CONSULTAR OPERACIONES DE UNA CONVERSACIÓN
    ==========================================
    */

    public function getConversationOperations($conversationId, $userId) {

        $sql = "SELECT
                    o.id_operacion,
                    o.id_publicacion,
                    o.id_comprador,
                    o.cantidad,
                    o.precio_unitario,
                    o.estado,
                    o.fecha_registro,
                    o.fecha_limite_respuesta,
                    p.titulo AS nombre_publicacion,
                    p.tipo_publicacion,
                    p.id_usuario AS id_vendedor

                FROM operaciones o

                INNER JOIN publicaciones p
                    ON o.id_publicacion = p.id_publicacion

                INNER JOIN conversaciones c
                    ON c.id_publicacion = o.id_publicacion
                    AND c.id_comprador = o.id_comprador

                WHERE c.id_conversacion = :conversation
                AND (
                    c.id_comprador = :buyer
                    OR p.id_usuario = :seller
                )

                ORDER BY o.fecha_registro DESC";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'conversation' => $conversationId,
            'buyer' => $userId,
            'seller' => $userId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    /*
    ==========================================
    3. CONFIRMAR OPERACIÓN
    ==========================================
    */

    public function confirmOperation($operationId, $buyerId) {

        try {

            $this->db->beginTransaction();

            // Bloquear operación y publicación
            $sql = "SELECT
                        o.id_operacion,
                        o.id_publicacion,
                        o.id_comprador,
                        o.cantidad,
                        o.estado AS estado_operacion,
                        p.tipo_publicacion,
                        p.stock,
                        p.stock_reservado,
                        p.estado AS estado_publicacion

                    FROM operaciones o

                    INNER JOIN publicaciones p
                        ON o.id_publicacion = p.id_publicacion

                    WHERE o.id_operacion = :operation
                    LIMIT 1
                    FOR UPDATE";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                'operation' => $operationId
            ]);

            $operation = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$operation) {
                $this->db->rollBack();

                return [
                    'success' => false,
                    'message' => 'La operación no existe.'
                ];
            }

            // Verificar que sea el comprador
            if ((int)$operation['id_comprador'] !== (int)$buyerId) {
                $this->db->rollBack();

                return [
                    'success' => false,
                    'message' => 'No tienes permiso para confirmar esta operación.'
                ];
            }

            // Solo permitir operaciones pendientes
            if ($operation['estado_operacion'] !== 'pendiente') {
                $this->db->rollBack();

                return [
                    'success' => false,
                    'message' => 'Esta operación ya fue atendida.'
                ];
            }

            // Verificar que la reserva exista
            if ($operation['tipo_publicacion'] === 'producto') {

                if (
                    (int)$operation['stock_reservado'] <
                    (int)$operation['cantidad']
                ) {
                    $this->db->rollBack();

                    return [
                        'success' => false,
                        'message' => 'La reserva de inventario no es válida.'
                    ];
                }

                $nuevoStock =
                    (int)$operation['stock'] -
                    (int)$operation['cantidad'];

                $nuevaReserva =
                    (int)$operation['stock_reservado'] -
                    (int)$operation['cantidad'];

                if ($nuevoStock < 0) {
                    $this->db->rollBack();

                    return [
                        'success' => false,
                        'message' => 'No hay inventario suficiente para confirmar.'
                    ];
                }

                // Actualizar inventario y estado comercial
                $sql = "UPDATE publicaciones
                        SET
                            stock = :stock,
                            stock_reservado = :reserved,
                            estado = CASE
                                WHEN estado = 'inactivo' THEN 'inactivo'
                                WHEN :stock_status = 0 THEN 'vendido'
                                WHEN :available_status = 0 THEN 'reservado'
                                ELSE 'disponible'
                            END
                        WHERE id_publicacion = :publication";

                $stmt = $this->db->prepare($sql);

                $stmt->execute([
                    'stock' => $nuevoStock,
                    'reserved' => $nuevaReserva,
                    'stock_status' => $nuevoStock,
                    'available_status' => $nuevoStock - $nuevaReserva,
                    'publication' => $operation['id_publicacion']
                ]);
            }

            // Actualizar estado de la operación
            $sql = "UPDATE operaciones
                    SET
                        estado = 'confirmada',
                        fecha_confirmacion = CURRENT_TIMESTAMP
                    WHERE id_operacion = :operation
                    AND estado = 'pendiente'";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                'operation' => $operationId
            ]);

            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException(
                    'No fue posible actualizar la operación.'
                );
            }

            $this->db->commit();

            return [
                'success' => true,
                'message' => 'La operación fue confirmada correctamente.'
            ];

        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log(
                "Error al confirmar operación: " . $e->getMessage()
            );

            return [
                'success' => false,
                'message' => 'No fue posible confirmar la operación.'
            ];
        }
    }


    /*
    ==========================================
    4. RECHAZAR OPERACIÓN
    ==========================================
    */

    public function rejectOperation($operationId, $buyerId) {

        try {

            $this->db->beginTransaction();

            // Bloquear operación y publicación
            $sql = "SELECT
                        o.id_operacion,
                        o.id_publicacion,
                        o.id_comprador,
                        o.cantidad,
                        o.estado AS estado_operacion,
                        p.tipo_publicacion,
                        p.stock,
                        p.stock_reservado,
                        p.estado AS estado_publicacion

                    FROM operaciones o

                    INNER JOIN publicaciones p
                        ON o.id_publicacion = p.id_publicacion

                    WHERE o.id_operacion = :operation
                    LIMIT 1
                    FOR UPDATE";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                'operation' => $operationId
            ]);

            $operation = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$operation) {
                $this->db->rollBack();

                return [
                    'success' => false,
                    'message' => 'La operación no existe.'
                ];
            }

            // Verificar comprador
            if ((int)$operation['id_comprador'] !== (int)$buyerId) {
                $this->db->rollBack();

                return [
                    'success' => false,
                    'message' => 'No tienes permiso para rechazar esta operación.'
                ];
            }

            // Verificar estado
            if ($operation['estado_operacion'] !== 'pendiente') {
                $this->db->rollBack();

                return [
                    'success' => false,
                    'message' => 'Esta operación ya fue atendida.'
                ];
            }

            if ($operation['tipo_publicacion'] === 'producto') {

                if (
                    (int)$operation['stock_reservado'] <
                    (int)$operation['cantidad']
                ) {
                    $this->db->rollBack();

                    return [
                        'success' => false,
                        'message' => 'La reserva de inventario no es válida.'
                    ];
                }

                $nuevaReserva =
                    (int)$operation['stock_reservado'] -
                    (int)$operation['cantidad'];

                $stockDisponible =
                    (int)$operation['stock'] -
                    $nuevaReserva;

                // Liberar inventario reservado
                $sql = "UPDATE publicaciones
                        SET
                            stock_reservado = :reserved,
                            estado = CASE
                                WHEN estado = 'inactivo' THEN 'inactivo'
                                WHEN :available_status = 0 THEN 'reservado'
                                ELSE 'disponible'
                            END
                        WHERE id_publicacion = :publication";

                $stmt = $this->db->prepare($sql);

                $stmt->execute([
                    'reserved' => $nuevaReserva,
                    'available_status' => $stockDisponible,
                    'publication' => $operation['id_publicacion']
                ]);
            }

            // Actualizar estado de operación
            $sql = "UPDATE operaciones
                    SET estado = 'rechazada'
                    WHERE id_operacion = :operation
                    AND estado = 'pendiente'";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                'operation' => $operationId
            ]);

            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException(
                    'No fue posible actualizar la operación.'
                );
            }

            $this->db->commit();

            return [
                'success' => true,
                'message' => 'La operación fue rechazada y el inventario fue liberado.'
            ];

        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log(
                "Error al rechazar operación: " . $e->getMessage()
            );

            return [
                'success' => false,
                'message' => 'No fue posible rechazar la operación.'
            ];
        }
    }

}
