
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
                enctype="multipart/form-data"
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
                        value="<?= htmlspecialchars($_POST['titulo'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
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
                    ><?= htmlspecialchars($_POST['descripcion'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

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

                            <option
                                value="<?= (int)$category['id_categoria'] ?>"
                                <?= (string)($_POST['id_categoria'] ?? '') === (string)$category['id_categoria'] ? 'selected' : '' ?>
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
                        placeholder="0.00"
                        value="<?= htmlspecialchars($_POST['precio'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    >

                </div>

                <div id="productFields">

                    <div class="form-group">

                        <label for="condicion">Condición</label>

                        <select name="condicion" id="condicion">

                            <option value="nuevo"
                                <?= ($_POST['condicion'] ?? '') === 'nuevo' ? 'selected' : '' ?>>
                                Nuevo
                            </option>

                            <option value="usado"
                                <?= ($_POST['condicion'] ?? '') === 'usado' ? 'selected' : '' ?>>
                                Usado
                            </option>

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
                            value="<?= htmlspecialchars($_POST['stock'] ?? '1', ENT_QUOTES, 'UTF-8') ?>"
                        >

                    </div>

                </div>

                <!-- IMÁGENES DE LA PUBLICACIÓN -->

                <div class="form-group">

                    <label for="imagenes">
                        Imágenes de la publicación
                    </label>

                    <p>
                        Selecciona entre 1 y 5 imágenes.
                        La primera será la imagen principal.
                    </p>

                    <input
                        type="file"
                        name="imagenes[]"
                        id="imagenes"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        multiple
                        required
                    >

                    <small>
                        Formatos permitidos: JPG, JPEG, PNG y WEBP.
                        Tamaño máximo: 5 MB por imagen.
                    </small>

                    <div id="imagePreview"
                         class="image-preview"
                         aria-live="polite">
                    </div>

                    <p id="imageMessage" role="alert"></p>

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

            // Campos específicos de productos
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


            // Vista previa de imágenes
            const imageInput = document.getElementById('imagenes');
            const imagePreview = document.getElementById('imagePreview');
            const imageMessage = document.getElementById('imageMessage');

            const maxImages = 5;
            const maxSize = 5 * 1024 * 1024;

            const allowedTypes = [
                'image/jpeg',
                'image/png',
                'image/webp'
            ];

            imageInput.addEventListener('change', () => {

                imagePreview.innerHTML = '';
                imageMessage.textContent = '';

                const files = Array.from(imageInput.files);

                if (files.length === 0) {
                    return;
                }

                if (files.length > maxImages) {

                    imageMessage.textContent =
                        'Solo puedes seleccionar un máximo de 5 imágenes.';

                    imageInput.value = '';
                    return;
                }

                let invalid = false;

                files.forEach(file => {

                    if (!allowedTypes.includes(file.type)) {

                        imageMessage.textContent =
                            'Uno de los archivos tiene un formato no permitido.';

                        invalid = true;
                    }

                    if (file.size > maxSize) {

                        imageMessage.textContent =
                            'Cada imagen debe pesar como máximo 5 MB.';

                        invalid = true;
                    }
                });

                if (invalid) {
                    imageInput.value = '';
                    return;
                }

                files.forEach((file, index) => {

                    const reader = new FileReader();

                    reader.onload = event => {

                        const container = document.createElement('div');
                        container.className = 'image-preview-item';

                        const image = document.createElement('img');
                        image.src = event.target.result;
                        image.alt = 'Vista previa de imagen ' + (index + 1);

                        container.appendChild(image);

                        if (index === 0) {

                            const label = document.createElement('span');
                            label.textContent = 'Principal';
                            container.appendChild(label);

                        }

                        imagePreview.appendChild(container);
                    };

                    reader.readAsDataURL(file);

                });

            });

        });
    </script>

</body>
</html>
