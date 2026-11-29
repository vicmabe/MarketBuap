
<?php
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$estadoTexto = [
    'disponible' => 'Disponible',
    'reservado' => 'Unidades reservadas',
    'vendido' => 'Agotado'
];

$estado = $publication['estado'];
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($publication['titulo']) ?> | MarketBuap</title>

    <link rel="stylesheet" href="css/styles.css">
</head>

<body>

<header class="catalog-header">

    <div class="header-content">

        <a href="index.php" class="brand">MarketBuap</a>

        <nav>
            <a href="index.php">Catálogo</a>

            <?php if (isset($_SESSION['usuario'])): ?>
                <a href="index.php?action=dashboard">Mi cuenta</a>
            <?php else: ?>
                <a href="index.php?action=login">Iniciar sesión</a>
                <a href="index.php?action=register">Registrarse</a>
            <?php endif; ?>
        </nav>

    </div>

</header>

<main class="detail-main">

    <a href="index.php" class="back-link">
        ← Volver al catálogo
    </a>

    <section class="detail-container">

        <div class="detail-gallery">

            <?php if (count($images) > 0): ?>

                <div class="main-image">

                    <img
                        src="<?= e($images[0]['ruta_imagen']) ?>"
                        alt="<?= e($publication['titulo']) ?>"
                    >

                </div>

                <?php if (count($images) > 1): ?>

                    <div class="thumbnail-gallery">

                        <?php foreach ($images as $image): ?>

                            <img
                                src="<?= e($image['ruta_imagen']) ?>"
                                alt="Fotografía de <?= e($publication['titulo']) ?>"
                            >

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            <?php else: ?>

                <div class="detail-no-image">
                    Sin imágenes disponibles
                </div>

            <?php endif; ?>

        </div>

        <div class="detail-information">

            <span class="detail-category">
                <?= e($publication['categoria']) ?>
            </span>

            <h1><?= e($publication['titulo']) ?></h1>

            <p class="detail-price">
                $<?= number_format((float)$publication['precio'], 2) ?>
            </p>

            <div class="detail-status">

                <span class="status-indicator <?= e($estado) ?>">
                    <?= e($estadoTexto[$estado] ?? $estado) ?>
                </span>

            </div>

            <div class="detail-data">

                <p>
                    <strong>Tipo:</strong>
                    <?= $publication['tipo_publicacion'] === 'producto'
                        ? 'Producto'
                        : 'Servicio' ?>
                </p>

                <?php if ($publication['condicion'] !== null): ?>

                    <p>
                        <strong>Condición:</strong>
                        <?= e($publication['condicion']) ?>
                    </p>

                <?php endif; ?>

                <?php if ($publication['tipo_publicacion'] === 'producto'): ?>

                    <p>
                        <strong>Unidades disponibles:</strong>
                        <?= $stockDisponible ?>
                    </p>

                <?php endif; ?>

                <p>
                    <strong>Publicado:</strong>
                    <?= date(
                        'd/m/Y',
                        strtotime($publication['fecha_publicacion'])
                    ) ?>
                </p>

            </div>

            <div class="seller-box">

                <h3>Información del vendedor</h3>

                <p><?= e($publication['vendedor']) ?></p>

            </div>

            <?php if ($estado === 'disponible'): ?>

                <?php if (!isset($_SESSION['usuario'])): ?>

                    <a
                        href="index.php?action=login"
                        class="contact-button"
                    >
                        Inicia sesión para contactar
                    </a>

                <?php elseif (
                    (int) $_SESSION['usuario']['id_usuario'] !==
                    (int) $publication['id_usuario']
                ): ?>

                    <a
                        href="index.php?action=conversation&id=<?= (int) $publication['id_publicacion'] ?>"
                        class="contact-button"
                    >
                        Contactar vendedor
                    </a>

                <?php else: ?>

                    <p class="contact-notice">
                        Esta es tu publicación. No puedes iniciar una conversación contigo mismo.
                    </p>

                <?php endif; ?>

            <?php else: ?>

                <p class="contact-notice">
                    Esta publicación no está disponible para nuevas operaciones.
                </p>

            <?php endif; ?>


        </div>

        <div class="detail-description">

            <h2>Descripción</h2>

            <p><?= nl2br(e($publication['descripcion'])) ?></p>

        </div>

    </section>

</main>

<footer>
    <p>MarketBuap · Marketplace universitario</p>
    <p>Proyecto académico</p>
</footer>

</body>
</html>
