<?php
function formulario_para_iniciar_sesion($pagina_actual) {
    $errorHtml = "";
    if (isset($_GET["error_login"])) {
        $errorHtml = "<p style='color: #b71c1c; font-size: 0.85rem; margin: 0.3rem 0 0 0; font-weight: bold;'>Usuario o contraseña incorrectos</p>";
    }

    return "<div class='login-container'>
                <form class='login-form' action='iniciar_sesion.php' method='POST'>
                    <label for='username'>Usuario:</label>
                    <input type='text' id='username' name='username' placeholder='Introduce tu usuario' required>
                    <label for='password'>Contraseña:</label>
                    <input type='password' id='password' name='password' placeholder='Introduce tu contraseña' required>
                    <input type='hidden' id='origen' name='origen' value='$pagina_actual'>
                    $errorHtml
                    <button type='submit'>Iniciar sesión</button>
                </form>
            </div>";
}

function formulario_sesion_iniciada($nombre_usuario) {
    $nombreSeguro = htmlspecialchars($nombre_usuario, ENT_QUOTES, 'UTF-8');
    return "<div class='login-container'>
                <form class='login-form' action='cerrar_sesion.php' method='POST'>
                    <label>Usuario logueado: $nombreSeguro</label>
                    <button type='submit'>Cerrar sesión</button>
                </form>
            </div>";
}

function menu_navegacion() {
    return "<nav>
                <ul>
                    <li><a href='index.php'>Inicio</a></li>
                    <li><a href='nosotros.php'>Nosotros</a></li>
                    <li><a href='servicios.php'>Servicios</a></li>
                    <li><a href='contacto.php'>Contacto</a></li>
                    <li><a href='usuarios.php'>Usuarios</a></li>
                </ul>
            </nav>";
}
?>