
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro | MarketBuap</title>
    <link rel="stylesheet" href="css/styles.css">
</head>

<body>

    <main>
        <section class="form-container">
            <h2>Crear cuenta</h2>

            <?php if ($mensaje !== ''): ?>
                <p class="mensaje <?= $tipoMensaje === 'exito' ? 'exito' : 'error' ?>">
                    <?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <form method="POST" action="index.php?action=register">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                <label>
                <div class="form-group">
                    <label>Nombre completo</label>
                        <input
                            type="text"
                            name="nombre"
                            maxlength="100"
                            required
                        >
                </div>

                <div class="form-group">
                    <label>Correo electrónico</label>
                        <input
                            type="email"
                            name="correo"
                            maxlength="150"
                            autocomplete="username"
                            required
                        >
                </div>

                <div class="form-group">
                    <label>Tipo de usuario</label>
                    <select name="tipo_usuario" required>
                        <option value="">Selecciona una opción</option>
                        <option value="estudiante">Estudiante</option>
                        <option value="profesor">Profesor</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Contraseña</label>
                    <input
                        type="password"
                        name="password"
                        minlength="8"
                        autocomplete="new_password"
                        required
                    >
                </div>

                 <div class="form-group">
                    <label>Confirmar contraseña</label>
                    <input
                        type="password"
                        name="confirmacion"
                        minlength="8"
                        autocomplete="new_password"
                        required
                    >
                </div>
                <button type="submit">Registrarme</button>

            </form>

            <p>
                ¿Ya tienes cuenta?
                <a href="index.php?action=login">Inicia sesión</a>
            </p>

            <a href="index.php">Volver al inicio</a>
        </section>
    </main>

</body>
</html>
