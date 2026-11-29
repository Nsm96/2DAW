<?php
// carrito.php
session_set_cookie_params([
    'lifetime' => 0,
    'path' => "/",
    'secure' => true,
    'httponly' => true,
    'samesite' => 'lax'
]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario']) || ($_SESSION['rol'] ?? '') !== 'cliente') {
    header('Location: login.php');
    exit;
}


if ($_SERVER['REQUEST_METHOD'] ===  'POST') {
    $producto = trim($_POST['producto'] ?? '');
    if ($producto !== '') {
        if (!isset($_SESSION['carrito'])) {
            $_SESSION['carrito'] = [];
        }
        $_SESSION['carrito'][] = $producto;
    }
}

if (isset($_GET['vaciar']) && $_GET['vaciar'] === '1') {
    unset($_SESSION['carrito']);
}
$usuario = htmlspecialchars($_SESSION['usuario'], ENT_QUOTES, 'UTF-8');

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrito</title>
</head>

<body>
    <h1>Carrito de <?= $usuario ?></h1>

    <?php if (!empty($_SESSION['carrito'])): ?>
        <ul>
            <?php foreach ($_SESSION['carrito'] as $item): ?>
                <li><?= htmlspecialchars($item, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>
        <form method="post">
            <input type="text" name="producto" required>
            <button type="submit">Añadir</button>
        </form>
    <?php else: ?>
        <p>El carrito está vacío</p>
    <?php endif; ?>
    <a href="carrito.php?vaciar=1">Vaciar carrito</a>
    <a href="logout.php">Cerrar sesión</a>
</body>

</html>