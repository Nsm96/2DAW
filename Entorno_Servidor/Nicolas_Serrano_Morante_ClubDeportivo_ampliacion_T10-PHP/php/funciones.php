<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function esAdministrador() {
    return isset($_SESSION["id"]) && (int) $_SESSION["id"] === 0;
}

function esSocio() {
    return isset($_SESSION["id"]) && (int) $_SESSION["id"] > 0;
}

function estaAutenticado() {
    return isset($_SESSION["id"]);
}

function exigirAdministrador($rutaRaiz = "../") {
    if (!esAdministrador()) {
        header("Location: " . $rutaRaiz . "php/acceder.php");
        exit;
    }
}

function exigirSocio($rutaRaiz = "../") {
    if (!esSocio()) {
        header("Location: " . $rutaRaiz . "php/acceder.php");
        exit;
    }
}

function imprimirCabecera($rutaRaiz = "./", $tituloPagina = "Club Deportivo") {
    $nombreUsuario = isset($_SESSION["nombre"]) ? htmlspecialchars($_SESSION["nombre"], ENT_QUOTES, 'UTF-8') : "";
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo htmlspecialchars($tituloPagina, ENT_QUOTES, 'UTF-8'); ?></title>
        <link rel="stylesheet" href="<?php echo $rutaRaiz; ?>estilos/estilos.css">
    </head>
    <body>
        <header>
            <div class="contenedor-header">
                <h1>Club Deportivo</h1>
                <nav>
                    <ul>
                        <li><a href="<?php echo $rutaRaiz; ?>index.php">Inicio</a></li>

                        <?php if (esAdministrador()): ?>
                            <li><a href="<?php echo $rutaRaiz; ?>php/socios.php">Socios</a></li>
                            <li><a href="<?php echo $rutaRaiz; ?>php/servicios.php">Servicios</a></li>
                            <li><a href="<?php echo $rutaRaiz; ?>php/testimonios.php">Testimonios</a></li>
                            <li><a href="<?php echo $rutaRaiz; ?>php/noticias.php">Noticias</a></li>
                            <li><a href="<?php echo $rutaRaiz; ?>php/citas.php">Citas</a></li>
                            <li><a href="<?php echo $rutaRaiz; ?>php/acceder.php?salir=1" style="background-color: #c62828;">Cerrar sesión de Administrador</a></li>

                        <?php elseif (esSocio()): ?>
                            <li><a href="<?php echo $rutaRaiz; ?>php/servicios.php">Servicios</a></li>
                            <li><a href="<?php echo $rutaRaiz; ?>php/testimonios.php">Testimonios</a></li>
                            <li><a href="<?php echo $rutaRaiz; ?>php/noticias.php">Noticias</a></li>
                            <li><a href="<?php echo $rutaRaiz; ?>php/mis_citas.php">Mis citas</a></li>
                            <li><a href="<?php echo $rutaRaiz; ?>php/mis_datos.php">Mis datos personales</a></li>
                            <li><a href="<?php echo $rutaRaiz; ?>php/acceder.php?salir=1" class="btn-salir">Cerrar sesión de Administrador</a></li>

                        <?php else: ?>
                            <li><a href="<?php echo $rutaRaiz; ?>php/servicios.php">Servicios</a></li>
                            <li><a href="<?php echo $rutaRaiz; ?>php/testimonios.php">Testimonios</a></li>
                            <li><a href="<?php echo $rutaRaiz; ?>php/acceder.php">Acceder</a></li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
        </header>
        <main class="contenedor-principal">
    <?php
}

function imprimirPie() {
    ?>
        </main>
        <footer>
            <p>&copy; <?php echo date("Y"); ?> Club Deportivo Nico - Gestión de Socios y Servicios - Ampliación T10</p>
        </footer>
    </body>
    </html>
    <?php
}

function recortarTexto($texto, $limite = 100) {
    if (mb_strlen($texto, "UTF-8") <= $limite) {
        return $texto;
    }
    return mb_substr($texto, 0, $limite, "UTF-8") . "...";
}
?>