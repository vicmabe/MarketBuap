
<?php
$tipoSeleccionado = $_POST['tipo_publicacion'] ?? 'producto';
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear publicación | MarketBuap</title>
    <link rel="stylesheet" href="css/styles.css">
</head>

<body>

    <main class="publication-form-container">

        <section class="publication-form-section">

            <h1>Crear publicación</h1>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <p>Comparte un producto o servicio con la comunidad BUAP.</p>

            <form
                action="index.php?action=create_publication"
                method="POST"
                id="publicationForm"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                >

                <div class="form-group">

                    <label for="tipo_publicacion">
                        Tipo de publicación
                    </label>

                    <select
                        name="tipo_publicacion"
                        id="tipo_publicacion"
                        required
                    >
                        <option value="producto"
                            <?= $tipoSeleccionado === 'producto' ? 'selected' : '' ?>>
                            Producto
                        </option>

                        <option value="servicio"
                            <?= $tipoSeleccionado === 'servicio' ? 'selected' : '' ?>>
                            Servicio
                        </option>

                    </select>

                </div>

                <div class="form-group">

                    <label for="titulo">Título</label>

                    <input
                        type="text"
                        name="titulo"
                        id="titulo"
                        maxlength="150"
                        required
                        placeholder="Ej. Laptop Lenovo"
                    >

                </div>

                <div class="form-group">

                    <label for="descripcion">Descripción</label>

                    <textarea
                        name="descripcion"
                        id="descripcion"
                        rows="5"
                        required
                        placeholder="Describe tu producto o servicio..."
                    ></textarea>

                </div>

                <div class="form-group">

                    <label for="id_categoria">Categoría</label>

                    <select
                        name="id_categoria"
                        id="id_categoria"
                        required
                    >

                        <option value="">Selecciona una categoría</option>

                        <?php foreach ($categories as $category): ?>

                            <option value="<?= (int) $category['id_categoria'] ?>">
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
                        placeholder="0.00"
                    >

                </div>

                <div id="productFields">

                    <div class="form-group">

                        <label for="condicion">Condición</label>

                        <select name="condicion" id="condicion">

                            <option value="nuevo">Nuevo</option>
                            <option value="usado">Usado</option>

                        </select>

                    </div>

                    <div class="form-group">

                        <label for="stock">Cantidad disponible</label>

                        <input
                            type="number"
                            name="stock"
                            id="stock"
                            min="1"
                            step="1"
                            value="1"
                        >

                    </div>

                </div>

                <button type="submit">
                    Crear publicación
                </button>

                <a href="index.php?action=home">
                    Cancelar
                </a>

            </form>

        </section>

    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {

            const typeSelect = document.getElementById('tipo_publicacion');
            const productFields = document.getElementById('productFields');

            const conditionSelect = document.getElementById('condicion');
            const stockInput = document.getElementById('stock');

            function updateFields() {

                const isProduct = typeSelect.value === 'producto';

                productFields.hidden = !isProduct;

                conditionSelect.disabled = !isProduct;
                stockInput.disabled = !isProduct;

                conditionSelect.required = isProduct;
                stockInput.required = isProduct;
            }

            typeSelect.addEventListener('change', updateFields);

            updateFields();

        });
    </script>

</body>
</html>
