
<?php

class Publication {

    private $db;

    public function __construct($connection) {
        $this->db = $connection;
    }

    public function getCatalog($search = '', $category = '', $type = '') {

        $sql = "SELECT
                    p.id_publicacion,
                    p.titulo,
                    p.descripcion,
                    p.tipo_publicacion,
                    p.precio,
                    p.condicion,
                    p.stock,
                    p.stock_reservado,
                    c.nombre AS categoria,
                    u.nombre AS vendedor,
                    i.ruta_imagen
                FROM publicaciones p

                INNER JOIN categorias c
                    ON p.id_categoria = c.id_categoria

                INNER JOIN usuarios u
                    ON p.id_usuario = u.id_usuario

                LEFT JOIN imagenes i
                    ON p.id_publicacion = i.id_publicacion
                    AND i.orden = 1

                WHERE
                    p.estado = 'disponible'
                    AND p.eliminado = 0
                    AND u.activo = 1
                    AND u.eliminado = 0
                    AND (
                        p.tipo_publicacion = 'servicio'
                        OR p.stock > p.stock_reservado
                    )";

        $params = [];

        if ($search !== '') {

            $sql .= " AND (
                p.titulo LIKE :busqueda
                OR p.descripcion LIKE :busqueda
            )";

            $params['busqueda'] = '%' . $search . '%';
        }

        if ($category !== '') {

            $sql .= " AND p.id_categoria = :categoria";

            $params['categoria'] = $category;
        }

        if ($type !== '') {

            $sql .= " AND p.tipo_publicacion = :tipo";

            $params['tipo'] = $type;
        }

        $sql .= " ORDER BY p.fecha_publicacion DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function getCategories() {

        $sql = "SELECT id_categoria, nombre
                FROM categorias
                WHERE estado = 1
                ORDER BY nombre ASC";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll();
    }
    
    public function getById($id) {

        $sql = "SELECT
                    p.id_publicacion,
                    p.id_usuario,
                    p.titulo,
                    p.descripcion,
                    p.tipo_publicacion,
                    p.precio,
                    p.condicion,
                    p.stock,
                    p.stock_reservado,
                    p.estado,
                    p.fecha_publicacion,
                    c.nombre AS categoria,
                    u.nombre AS vendedor
                FROM publicaciones p

                INNER JOIN categorias c
                    ON p.id_categoria = c.id_categoria

                INNER JOIN usuarios u
                    ON p.id_usuario = u.id_usuario

                WHERE
                    p.id_publicacion = :id
                    AND p.eliminado = 0
                    AND p.estado <> 'inactivo'
                    AND u.activo = 1
                    AND u.eliminado = 0
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    public function getImages($id) {

        $sql = "SELECT
                    id_imagen,
                    ruta_imagen,
                    orden
                FROM imagenes
                WHERE id_publicacion = :id
                ORDER BY orden ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetchAll();
    }


    public function create($data) {

        $sql = "INSERT INTO publicaciones (
                    id_usuario,
                    id_categoria,
                    titulo,
                    descripcion,
                    tipo_publicacion,
                    precio,
                    condicion,
                    stock,
                    stock_reservado,
                    estado,
                    eliminado
                ) VALUES (
                    :id_usuario,
                    :id_categoria,
                    :titulo,
                    :descripcion,
                    :tipo_publicacion,
                    :precio,
                    :condicion,
                    :stock,
                    :stock_reservado,
                    'disponible',
                    0
                )";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'id_usuario' => $data['id_usuario'],
            'id_categoria' => $data['id_categoria'],
            'titulo' => $data['titulo'],
            'descripcion' => $data['descripcion'],
            'tipo_publicacion' => $data['tipo_publicacion'],
            'precio' => $data['precio'],
            'condicion' => $data['condicion'],
            'stock' => $data['stock'],
            'stock_reservado' => $data['stock_reservado']
        ]);

        return $this->db->lastInsertId();
    }


    public function createWithImages($data, $imagePaths) {

        try {

            $this->db->beginTransaction();

            // Crear publicación
            $sql = "INSERT INTO publicaciones (
                        id_usuario,
                        id_categoria,
                        titulo,
                        descripcion,
                        tipo_publicacion,
                        precio,
                        condicion,
                        stock,
                        stock_reservado,
                        estado,
                        eliminado
                    ) VALUES (
                        :id_usuario,
                        :id_categoria,
                        :titulo,
                        :descripcion,
                        :tipo_publicacion,
                        :precio,
                        :condicion,
                        :stock,
                        :stock_reservado,
                        'disponible',
                        0
                    )";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                'id_usuario' => $data['id_usuario'],
                'id_categoria' => $data['id_categoria'],
                'titulo' => $data['titulo'],
                'descripcion' => $data['descripcion'],
                'tipo_publicacion' => $data['tipo_publicacion'],
                'precio' => $data['precio'],
                'condicion' => $data['condicion'],
                'stock' => $data['stock'],
                'stock_reservado' => $data['stock_reservado']
            ]);

            $publicationId = (int) $this->db->lastInsertId();

            // Registrar las imágenes
            $sqlImage = "INSERT INTO imagenes (
                            id_publicacion,
                            ruta_imagen,
                            orden
                        ) VALUES (
                            :id_publicacion,
                            :ruta_imagen,
                            :orden
                        )";

            $stmtImage = $this->db->prepare($sqlImage);

            foreach ($imagePaths as $index => $path) {

                $stmtImage->execute([
                    'id_publicacion' => $publicationId,
                    'ruta_imagen' => $path,
                    'orden' => $index + 1
                ]);
            }

            $this->db->commit();

            return $publicationId;

        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }



    
    public function getUserPublications($userId) {

        $sql = "SELECT
                    p.id_publicacion,
                    p.titulo,
                    p.descripcion,
                    p.tipo_publicacion,
                    p.precio,
                    p.condicion,
                    p.stock,
                    p.stock_reservado,
                    CASE
                        WHEN p.tipo_publicacion = 'producto'
                        THEN p.stock - p.stock_reservado
                        ELSE NULL
                    END AS stock_disponible,
                    p.estado,
                    p.fecha_publicacion,
                    c.nombre AS categoria,
                    i.ruta_imagen
                FROM publicaciones p

                INNER JOIN categorias c
                    ON p.id_categoria = c.id_categoria

                LEFT JOIN imagenes i
                    ON p.id_publicacion = i.id_publicacion
                    AND i.orden = 1

                WHERE
                    p.id_usuario = :id_usuario
                    AND p.eliminado = 0

                ORDER BY p.fecha_publicacion DESC";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'id_usuario' => $userId
        ]);

        return $stmt->fetchAll();
    }



    public function getOwnedPublication($publicationId, $userId) {

        $sql = "SELECT
                    p.id_publicacion,
                    p.id_usuario,
                    p.id_categoria,
                    p.titulo,
                    p.descripcion,
                    p.tipo_publicacion,
                    p.precio,
                    p.condicion,
                    p.stock,
                    p.stock_reservado,
                    p.estado,
                    p.fecha_publicacion
                FROM publicaciones p
                WHERE
                    p.id_publicacion = :id_publicacion
                    AND p.id_usuario = :id_usuario
                    AND p.eliminado = 0
                LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'id_publicacion' => $publicationId,
            'id_usuario' => $userId
        ]);

        return $stmt->fetch();
    }



    
    public function updateOwnedPublication($data, $publicationId, $userId) {

        $sql = "UPDATE publicaciones
                SET
                    id_categoria = :id_categoria,
                    titulo = :titulo,
                    descripcion = :descripcion,
                    precio = :precio";

        $params = [
            'id_categoria' => $data['id_categoria'],
            'titulo' => $data['titulo'],
            'descripcion' => $data['descripcion'],
            'precio' => $data['precio'],
            'id_publicacion' => $publicationId,
            'id_usuario' => $userId,
            'tipo_publicacion' => $data['tipo_publicacion']
        ];

        if ($data['tipo_publicacion'] === 'producto') {

            $sql .= ",
                condicion = :condicion,
                stock = :stock";

            $params['condicion'] = $data['condicion'];
            $params['stock'] = $data['stock'];
            $params['stock_nuevo'] = $data['stock'];

            $sql .= " WHERE
                        id_publicacion = :id_publicacion
                        AND id_usuario = :id_usuario
                        AND tipo_publicacion = :tipo_publicacion
                        AND eliminado = 0
                        AND :stock_nuevo >= stock_reservado";

        } else {

            $sql .= " WHERE
                        id_publicacion = :id_publicacion
                        AND id_usuario = :id_usuario
                        AND tipo_publicacion = :tipo_publicacion
                        AND eliminado = 0";
        }

        $stmt = $this->db->prepare($sql);

        return $stmt->execute($params);
    }

    
    public function deleteOwnedPublication($publicationId, $userId) {

        $sql = "UPDATE publicaciones AS p
                SET
                    eliminado = 1,
                    fecha_eliminacion = NOW()
                WHERE
                    p.id_publicacion = :id_publicacion
                    AND p.id_usuario = :id_usuario
                    AND p.eliminado = 0
                    AND NOT EXISTS (
                        SELECT 1
                        FROM operaciones AS o
                        WHERE
                            o.id_publicacion = p.id_publicacion
                            AND o.estado = 'pendiente'
                    )";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'id_publicacion' => $publicationId,
            'id_usuario' => $userId
        ]);

        return $stmt->rowCount() > 0;
    }

}
