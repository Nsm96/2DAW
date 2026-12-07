<?php

function imprimirCabecera($ruta = "./", $titulo = "Club Deportivo")
{
?>
    <!DOCTYPE html>
    <html lang="es">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo htmlspecialchars($titulo); ?></title>
        <link rel="stylesheet" href="<?php echo $ruta; ?>estilos/estilos.css">
    </head>

    <body>
        <header class="cabecera-principal">
            <div class="contenedor">
                <h1>Gestión Club Deportivo</h1>
                <nav class="menu-principal">
                    <ul>
                        <li><a href="<?php echo $ruta; ?>index.php">Inicio</a></li>
                        <li><a href="<?php echo $ruta; ?>php/socios.php">Socios</a></li>
                        <li><a href="<?php echo $ruta; ?>php/servicios.php">Servicios</a></li>
                        <li><a href="<?php echo $ruta; ?>php/testimonios.php">Testimonios</a></li>
                        <li><a href="<?php echo $ruta; ?>php/noticias.php">Noticias</a></li>
                        <li><a href="<?php echo $ruta; ?>php/citas.php">Citas</a></li>
                    </ul>
                </nav>
            </div>
        </header>
        <main class="contenedor">
        <?php
    }


    function imprimirPie()
    {
        ?>
        </main>
        <footer class="pie-principal">
            <div class="contenedor">
                <p>Club Deportivo - Panel de Gestión &copy; <?php echo date("Y"); ?> | Desarrollado en PHP y MySQL</p>
            </div>
        </footer>
    </body>

    </html>
<?php
    }


    function recortarTexto($texto, $limite = 120)
    {
        if (mb_strlen($texto) <= $limite) {
            return $texto;
        }
        return mb_substr($texto, 0, $limite) . "...";
    }
?>