<?php
require_once "./conexion.php";
require_once "./funciones.php";

if (!estaAutenticado()) {
    header("Location: acceder.php");
    exit;
}

$conexion = conectarBD();
$mensaje = "";
$tipoMensaje = "";

if (esAdministrador() && $_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["accion"]) && $_POST["accion"] === "insertar") {
    $titulo = trim($_POST["titulo"]);
    $contenido = trim($_POST["contenido"]);
    $fechaPublicacion = $_POST["fecha_publicacion"];

    $rutaImagenBD = "";
    if (isset($_FILES["imagen"]) && $_FILES["imagen"]["error"] === UPLOAD_ERR_OK) {
        $nombreOriginal = basename($_FILES["imagen"]["name"]);
        $nombreArchivo = time() . "_" . preg_replace("/[^a-zA-Z0-9._-]/", "", $nombreOriginal);
        $rutaDestinoFisica = "../imagenes/noticias/" . $nombreArchivo;
        $rutaImagenBD = "imagenes/noticias/" . $nombreArchivo;

        if (!move_uploaded_file($_FILES["imagen"]["tmp_name"], $rutaDestinoFisica)) {
            $mensaje = "Error al guardar la imagen de la noticia en el servidor.";
            $tipoMensaje = "error";
        }
    }

    if ($tipoMensaje !== "error" && $rutaImagenBD !== "" && $titulo !== "" && $contenido !== "" && $fechaPublicacion !== "") {
        try {
            $sqlInsert = "INSERT INTO noticia (Titulo, Contenido, Imagen, `Fecha publicación`) VALUES (?, ?, ?, ?)";
            $stmt = $conexion->prepare($sqlInsert);
            $stmt->bind_param("ssss", $titulo, $contenido, $rutaImagenBD, $fechaPublicacion);
            $stmt->execute();
            $stmt->close();

            $mensaje = "Noticia guardada correctamente.";
            $tipoMensaje = "exito";
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            $mensaje = "Error al guardar la noticia.";
            $tipoMensaje = "error";
        }
    }
}

$noticiasPorPagina = 4;
$paginaActual = isset($_GET["pagina"]) ? (int) $_GET["pagina"] : 1;
if ($paginaActual < 1) {
    $paginaActual = 1;
}

$totalNoticias = 0;
$totalPaginas = 1;
$noticias = [];

try {
    $resTotal = $conexion->query("SELECT COUNT(*) AS total FROM noticia");
    $filaTotal = $resTotal->fetch_assoc();
    $totalNoticias = (int) $filaTotal["total"];
    $resTotal->free();

    $totalPaginas = (int) ceil($totalNoticias / $noticiasPorPagina);
    if ($totalPaginas < 1) {
        $totalPaginas = 1;
    }
    if ($paginaActual > $totalPaginas) {
        $paginaActual = $totalPaginas;
    }

    $offset = ($paginaActual - 1) * $noticiasPorPagina;

    $sqlListado = "SELECT Id, Titulo, Contenido, Imagen, `Fecha publicación` 
                   FROM noticia 
                   ORDER BY `Fecha publicación` DESC, Id DESC 
                   LIMIT ? OFFSET ?";
    $stmtListado = $conexion->prepare($sqlListado);
    $stmtListado->bind_param("ii", $noticiasPorPagina, $offset);
    $stmtListado->execute();
    $resultadoNoticias = $stmtListado->get_result();
    while ($fila = $resultadoNoticias->fetch_assoc()) {
        $noticias[] = $fila;
    }
    $resultadoNoticias->free();
    $stmtListado->close();
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $mensaje = "Error al cargar las noticias.";
    $tipoMensaje = "error";
}

imprimirCabecera("../", "Noticias - Club Deportivo");
?>

<?php if ($mensaje !== ""): ?>
    <div class="bloque-inicio" style="border-left: 5px solid <?php echo ($tipoMensaje === 'exito') ? '#2e7d32' : '#c62828'; ?>;">
        <strong><?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?></strong>
    </div>
<?php endif; ?>

<?php if (esAdministrador()): ?>
    <section class="bloque-inicio">
        <h2>Publicar Nueva Noticia</h2>

        <form action="noticias.php" method="post" enctype="multipart/form-data">
            <input type="hidden" name="accion" value="insertar">

            <label for="titulo">Título de la noticia:</label>
            <input type="text" id="titulo" name="titulo" required>

            <label for="fecha_publicacion">Fecha de publicación:</label>
            <input type="date" id="fecha_publicacion" name="fecha_publicacion" required value="<?php echo date('Y-m-d'); ?>">

            <label for="imagen">Imagen asociada:</label>
            <input type="file" id="imagen" name="imagen" accept="image/*" required>

            <label for="contenido">Contenido de la noticia:</label>
            <textarea id="contenido" name="contenido" rows="5" required></textarea>

            <button type="submit">Guardar Noticia</button>
        </form>
    </section>
<?php endif; ?>

<section class="bloque-inicio">
    <h2>Listado de Noticias (Total: <?php echo $totalNoticias; ?>)</h2>

    <?php if (count($noticias) > 0): ?>
        <div class="grid-noticias">
            <?php foreach ($noticias as $noticia): ?>
                <article class="tarjeta-noticia">
                    <img src="../<?php echo htmlspecialchars($noticia['Imagen'], ENT_QUOTES, 'UTF-8'); ?>" alt="Imagen noticia">
                    <h3><?php echo htmlspecialchars($noticia['Titulo'], ENT_QUOTES, 'UTF-8'); ?></h3>
                    <small>Publicación: <strong><?php echo date("d/m/Y", strtotime($noticia['Fecha publicación'])); ?></strong></small>
                    <p><?php echo htmlspecialchars(recortarTexto($noticia['Contenido'], 120), ENT_QUOTES, 'UTF-8'); ?></p>
                    <a href="noticia_detalle.php?id=<?php echo (int) $noticia['Id']; ?>" class="btn">Ver noticia completa</a>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPaginas > 1): ?>
            <div style="margin-top: 1.5rem; display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center;">
                <?php if ($paginaActual > 1): ?>
                    <a href="noticias.php?pagina=<?php echo $paginaActual - 1; ?>" class="btn">&laquo; Anterior</a>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                    <a href="noticias.php?pagina=<?php echo $i; ?>" class="btn" style="<?php echo ($i === $paginaActual) ? 'background-color: #0d1b2a; text-decoration: underline;' : 'background-color: #4a6fa5;'; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>

                <?php if ($paginaActual < $totalPaginas): ?>
                    <a href="noticias.php?pagina=<?php echo $paginaActual + 1; ?>" class="btn">Siguiente &raquo;</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <p>No hay noticias registradas todavía.</p>
    <?php endif; ?>
</section>

<?php
$conexion->close();
imprimirPie();
?>