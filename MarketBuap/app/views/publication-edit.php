
<?php
$tipo = $publication['tipo_publicacion'];
$esProducto = $tipo === 'producto';
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar publicación | MarketBuap</title>
    <link rel="stylesheet" href="css/styles.css">
</head>

<body>

    <main class="publication-form-container">

        <section class="publication-form-section">

            <h1>Editar publicación</h1>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <p>Actualiza la información de tu publicación.</p>

            <form
                action="index.php?action=update_publication"
                method="POST"
                id="publicationForm"
            >

                <input type="hidden" name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                <input type="hidden" name="id_publicacion"
                    value="<?= (int)$publication['id_publicacion'] ?>">

                <input type="hidden" name="tipo_publicacion"
                    value="<?= htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8') ?>">

                <div class="form-group">
                    <label>Tipo de publicación</label>
                    <input type="text"
                        value="<?= $esProducto ? 'Producto' : 'Servicio' ?>"
                        disabled>
                </div>

                <div class="form-group">
                    <label for="titulo">Título</label>
                    <input
                        type="text"
                        name="titulo"
                        id="titulo"
                        maxlength="150"
                        required
                        value="<?= htmlspecialchars($publication['titulo'], ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="descripcion">Descripción</label>
                    <textarea
                        name="descripcion"
                        id="descripcion"
                        rows="5"
                        required
                    ><?= htmlspecialchars($publication['descripcion'], ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>

                <div class="form-group">
                    <label for="id_categoria">Categoría</label>
                    <select name="id_categoria" id="id_categoria" required>

                        <?php foreach ($categories as $category): ?>
                            <option
                                value="<?= (int)$category['id_categoria'] ?>"
                                <?= (int)$category['id_categoria'] === (int)$publication['id_categoria'] ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($category['nombre'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label for="precio">Precio (MXN)</label>
                    <input
                        type="number"
                        name="precio"
                        id="precio"
                        min="0"
                        step="0.01"
                        required
                        value="<?= htmlspecialchars((string)$publication['precio'], ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>

                <?php if ($esProducto): ?>

                    <div class="form-group">
                        <label for="condicion">Condición</label>
                        <select name="condicion" id="condicion" required>
                            <option value="nuevo"
                                <?= $publication['condicion'] === 'nuevo' ? 'selected' : '' ?>>
                                Nuevo
                            </option>

                            <option value="usado"
                                <?= $publication['condicion'] === 'usado' ? 'selected' : '' ?>>
                                Usado
                            </option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="stock">Cantidad total disponible</label>
                        <input
                            type="number"
                            name="stock"
                            id="stock"
                            min="<?= (int)$publication['stock_reservado'] ?>"
                            step="1"
                            required
                            value="<?= (int)$publication['stock'] ?>"
                        >

                        <small>
                            Unidades reservadas:
                            <?= (int)$publication['stock_reservado'] ?>.
                            No puedes establecer una cantidad inferior a las unidades reservadas.
                        </small>
                    </div>

                <?php endif; ?>

                <button type="submit">Guardar cambios</button>

                <a href="index.php?action=my_publications">
                    Cancelar
                </a>

            </form>

        </section>

    </main>

</body>
</html>
