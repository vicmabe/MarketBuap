
<?php
$e = static function ($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Mis publicaciones | MarketBuap</title>

    <link rel="stylesheet" href="css/styles.css">
</head>

<body>

    <header class="main-header">
        <nav class="main-nav">

            <a href="index.php" class="main-brand">
                MarketBuap
            </a>

            <div class="main-nav-links">
                <a href="index.php">Catálogo</a>

                <a href="index.php?action=dashboard">Mi cuenta</a>

                <a href="index.php?action=my_publications">
                    Mis publicaciones
                </a>

                <a href="index.php?action=conversations">
                    Mis conversaciones
                </a>

                <a href="index.php?action=create_publication">
                    Publicar
                </a>

                <form method="POST" action="index.php?action=logout">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= $e($_SESSION['csrf_token']) ?>"
                    >

                    <button type="submit">Cerrar sesión</button>
                </form>
            </div>

        </nav>
    </header>

    <main class="my-publications-container">

        <section class="my-publications-header">

            <div>
                <h1>Mis publicaciones</h1>

                <p>
                    Administra los productos y servicios que has publicado.
                </p>
            </div>

            <a
                href="index.php?action=create_publication"
                class="btn-create-publication"
            >
                + Crear publicación
            </a>

        </section>

        <section class="my-publications-list">

            <div class="publications-count">
                <p>
                    <?= count($publications) ?>
                    publicación(es) registrada(s).
                </p>
            </div>

            <?php if (!empty($publications)): ?>

                <div class="my-publications-grid">

                    <?php foreach ($publications as $publication): ?>

                        <article class="my-publication-card">

                            <div class="my-publication-image">

                                <?php if (!empty($publication['ruta_imagen'])): ?>

                                    <img
                                        src="<?= $e($publication['ruta_imagen']) ?>"
                                        alt="<?= $e($publication['titulo']) ?>"
                                    >

                                <?php else: ?>

                                    <div class="image-placeholder">
                                        Sin imagen disponible
                                    </div>

                                <?php endif; ?>

                            </div>

                            <div class="my-publication-info">

                                <span class="my-publication-category">
                                    <?= $e($publication['categoria']) ?>
                                </span>

                                <h2>
                                    <?= $e($publication['titulo']) ?>
                                </h2>

                                <p class="my-publication-price">
                                    $<?= number_format(
                                        (float)$publication['precio'],
                                        2
                                    ) ?> MXN
                                </p>

                                <p>
                                    <strong>Tipo:</strong>
                                    <?= $publication['tipo_publicacion'] === 'producto'
                                        ? 'Producto'
                                        : 'Servicio' ?>
                                </p>

                                <?php if ($publication['tipo_publicacion'] === 'producto'): ?>

                                    <p>
                                        <strong>Condición:</strong>
                                        <?= $e($publication['condicion']) ?>
                                    </p>

                                    <p>
                                        <strong>Stock total:</strong>
                                        <?= (int)$publication['stock'] ?>
                                    </p>

                                    <p>
                                        <strong>Reservado:</strong>
                                        <?= (int)$publication['stock_reservado'] ?>
                                    </p>

                                    <p>
                                        <strong>Disponible:</strong>
                                        <?= (int)$publication['stock_disponible'] ?>
                                    </p>

                                <?php endif; ?>

                                <p>
                                    <strong>Estado:</strong>

                                    <span class="publication-status status-<?= $e($publication['estado']) ?>">
                                        <?= ucfirst($e($publication['estado'])) ?>
                                    </span>
                                </p>

                                <p class="my-publication-date">
                                    Publicado:
                                    <?= date(
                                        'd/m/Y',
                                        strtotime($publication['fecha_publicacion'])
                                    ) ?>
                                </p>

                                <div class="my-publication-actions">

                                    <a
                                        href="index.php?action=publication&id=<?= (int)$publication['id_publicacion'] ?>"
                                        class="btn-view-publication"
                                    >
                                        Ver publicación
                                    </a>

                                    <a
                                        href="index.php?action=edit_publication&id=<?= (int)$publication['id_publicacion'] ?>"
                                        class="btn-edit-publication"
                                    >
                                        Editar
                                    </a>

                                    <form
                                        method="POST"
                                        action="index.php?action=delete_publication"
                                        onsubmit="return confirm('¿Estás seguro de que deseas eliminar esta publicación? Esta acción no se puede deshacer.');"
                                    >
                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= $e($_SESSION['csrf_token']) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="id_publicacion"
                                            value="<?= (int)$publication['id_publicacion'] ?>"
                                        >

                                        <button type="submit" class="btn-delete-publication">
                                            Eliminar
                                        </button>
                                    </form>

                                </div>
                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="my-publications-empty">

                    <h2>Aún no tienes publicaciones</h2>

                    <p>
                        Cuando publiques un producto o servicio,
                        aparecerá aquí.
                    </p>

                    <a href="index.php?action=create_publication">
                        Crear mi primera publicación
                    </a>

                </div>

            <?php endif; ?>

        </section>

    </main>

</body>
</html>
