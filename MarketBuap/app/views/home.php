
<?php
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>MarketBuap | Marketplace Universitario</title>

    <link rel="stylesheet" href="css/styles.css">
</head>

<body>

    <header class="catalog-header">

        <div class="header-content">

            <a href="index.php" class="brand">
                MarketBuap
            </a>

            <nav>

                <a href="index.php">Catálogo</a>

                <?php if (isset($_SESSION['usuario'])): ?>

                    <a href="index.php?action=dashboard">Mi cuenta</a>

                    <a href="index.php?action=create_publication">
                        Publicar
                    </a>

                <?php else: ?>

                    <a href="index.php?action=login">Iniciar sesión</a>

                    <a href="index.php?action=register">Registrarse</a>

                <?php endif; ?>

            </nav>

        </div>

    </header>

    <main class="catalog-main">

        <section class="catalog-banner">

            <h1>Encuentra lo que necesitas</h1>

            <p>
                Compra y vende productos y servicios
                dentro de la comunidad universitaria BUAP.
            </p>

            <form method="GET" action="index.php" class="search-form">

                <input
                    type="text"
                    name="q"
                    placeholder="¿Qué estás buscando?"
                    value="<?= e($search) ?>"
                >

                <button type="submit">Buscar</button>

            </form>

        </section>

        <section class="catalog-section">

            <h2>Explora las publicaciones</h2>

            <form method="GET" action="index.php" class="filters">

                <input
                    type="hidden"
                    name="q"
                    value="<?= e($search) ?>"
                >

                <div class="filter-group">

                    <label for="category">Categoría</label>

                    <select name="category" id="category">

                        <option value="">Todas las categorías</option>

                        <?php foreach ($categories as $cat): ?>

                            <option
                                value="<?= e($cat['id_categoria']) ?>"
                                <?= $category == $cat['id_categoria'] ? 'selected' : '' ?>
                            >
                                <?= e($cat['nombre']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="filter-group">

                    <label for="type">Tipo de publicación</label>

                    <select name="type" id="type">

                        <option value="">Todos</option>

                        <option
                            value="producto"
                            <?= $type === 'producto' ? 'selected' : '' ?>
                        >
                            Productos
                        </option>

                        <option
                            value="servicio"
                            <?= $type === 'servicio' ? 'selected' : '' ?>
                        >
                            Servicios
                        </option>

                    </select>

                </div>

                <button type="submit">Aplicar filtros</button>

                <a href="index.php" class="clear-filters">
                    Limpiar filtros
                </a>

            </form>

            <div class="catalog-results">

                <p>
                    <?= count($publications) ?>
                    publicación(es) encontrada(s).
                </p>

            </div>

            <?php if (count($publications) > 0): ?>

                <div class="products-grid">

                    <?php foreach ($publications as $publication): ?>

                        <a
                            href="index.php?action=publication&id=<?= (int)$publication['id_publicacion'] ?>"
                            class="product-card-link"
                        >
                            <article class="product-card">

                            <div class="product-image">

                                <?php if (!empty($publication['ruta_imagen'])): ?>

                                    <img
                                        src="<?= e($publication['ruta_imagen']) ?>"
                                        alt="<?= e($publication['titulo']) ?>"
                                    >

                                <?php else: ?>

                                    <div class="image-placeholder">
                                        Sin imagen disponible
                                    </div>

                                <?php endif; ?>

                            </div>

                            <div class="product-info">

                                <span class="product-category">
                                    <?= e($publication['categoria']) ?>
                                </span>

                                <h3>
                                    <?= e($publication['titulo']) ?>
                                </h3>

                                <p class="product-price">
                                    $<?= number_format(
                                        (float)$publication['precio'],
                                        2
                                    ) ?>
                                </p>

                                <p class="product-type">
                                    <?= $publication['tipo_publicacion'] === 'producto'
                                        ? 'Producto'
                                        : 'Servicio' ?>
                                    <?php if ($publication['condicion'] !== null): ?>
                                        · <?= e($publication['condicion']) ?>
                                    <?php endif; ?>
                                </p>

                                <p class="product-seller">
                                    Vendedor:
                                    <?= e($publication['vendedor']) ?>
                                </p>

                            </div>

                        </article>
                    </a>
                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="empty-catalog">

                    <h3>No encontramos publicaciones</h3>

                    <p>
                        Intenta modificar tu búsqueda o seleccionar
                        otra categoría.
                    </p>

                    <a href="index.php">Ver todas las publicaciones</a>

                </div>

            <?php endif; ?>

        </section>

    </main>

    <footer>
        <p>MarketBuap · Marketplace universitario</p>
        <p>Proyecto académico</p>
    </footer>

</body>
</html>
