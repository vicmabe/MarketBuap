
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi cuenta | MarketBuap</title>
    <link rel="stylesheet" href="css/styles.css">
</head>

<body>

    
    <header class="main-header">
        <nav class="main-nav">

            <a href="index.php?action=home" class="main-brand">
                MarketBuap
            </a>

            <div class="main-nav-links">
                <a href="index.php?action=home">Catálogo</a>
                <a href="index.php?action=dashboard">Mi cuenta</a>
                <a href="index.php?action=my_publications">Mis publicaciones</a>
                <a href="index.php?action=conversations">Mis conversaciones</a>

                <form method="POST" action="index.php?action=logout">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <button type="submit">Cerrar sesión</button>
                </form>
            </div>

        </nav>
    </header>



    <main>

        <section>

            <h1>Bienvenido a MarketBuap</h1>

            <h2>
                Hola,
                <?= htmlspecialchars(
                    $_SESSION['usuario']['nombre'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </h2>

            <p>
                Correo:
                <?= htmlspecialchars(
                    $_SESSION['usuario']['correo'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </p>

            <p>
                Tipo de usuario:
                <?= htmlspecialchars(
                    $_SESSION['usuario']['tipo_usuario'] ?? 'No aplica',
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </p>

            <p>
                Rol:
                <?= htmlspecialchars(
                    $_SESSION['usuario']['rol'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </p>

        </section>

    </main>

</body>
</html>
