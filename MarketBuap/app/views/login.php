
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión | MarketBuap</title>
    <link rel="stylesheet" href="css/styles.css">
</head>

<body>

    <main>
        <section class="form-container">

            <h2>Iniciar sesión</h2>

            <?php if ($mensaje !== ''): ?>
                <p class="mensaje error">
                    <?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <form method="POST" action="index.php?action=login">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                >
            <div class="form-group">
                <label for="correo">Correo electrónico</label>

                <input
                    type="email"
                    id="correo"
                    name="correo"
                    autocomplete="username"
                    required
                >
            </div>
            <div class="form-group">
                <label for="password">Contraseña</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="current-password"
                    required
                >
            </div>
                <button type="submit">Iniciar sesión</button>

            </form>

            <p>
                ¿Todavía no tienes cuenta?
                <a href="index.php?action=register">Regístrate</a>
            </p>

            <a href="index.php">Volver al inicio</a>

        </section>
    </main>

</body>
</html>
