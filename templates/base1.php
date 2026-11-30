<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?php echo (defined('RUTA_APP') ? RUTA_APP : '') . '/css/styles.css'; ?>">
    <title><?php echo htmlspecialchars($titulo ?? 'ChessHub', ENT_QUOTES, 'UTF-8'); ?></title>
    <script src="<?php echo htmlspecialchars($rutaScript ?? '', ENT_QUOTES, 'UTF-8'); ?>"></script>
</head>
<body>
    <header>
        <h1><?php echo htmlspecialchars($cabecera ?? '', ENT_QUOTES, 'UTF-8'); ?></h1>
        <nav>
            <ul>
                <?php echo $menu ?? ''; ?>
            </ul>
        </nav>
    </header>
    <main>
        <?php echo $contenidoPrincipalVista ?? ''; ?>
    </main>
    <footer>
        &copy; <?php echo $pie ?? ''; ?>
    </footer>
</body>
</html>