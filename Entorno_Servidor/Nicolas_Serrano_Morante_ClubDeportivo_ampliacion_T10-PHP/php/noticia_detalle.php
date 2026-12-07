<?php
require_once "./conexion.php";
require_once "./funciones.php";

$conexion = conectarBD();

$idNoticia = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
$noticia = null;

if ($idNoticia > 0) {
    try {
        $sql = "SELECT Id, Titulo, Contenido, Imagen, `Fecha publicación` FROM noticia WHERE Id = ?";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("i", $idNoticia);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $noticia = $resultado->fetch_assoc();
        $resultado->free();
        $stmt->close();
    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
    }
}

imprimirCabecera("../", $noticia ? $noticia['Titulo'] : "Noticia no encontrada");
?>

<section class="bloque-inicio">
    <?php if ($noticia): ?>
        <h2><?php echo htmlspecialchars($noticia['Titulo'], ENT_QUOTES, 'UTF-8'); ?></h2>
        <p style="margin-bottom: 1rem; color: #555;">
            Fecha de publicación: <strong><?php echo date("d/m/Y", strtotime($noticia['Fecha publicación'])); ?></strong>
        </p>
        <img src="../<?php echo htmlspecialchars($noticia['Imagen'], ENT_QUOTES, 'UTF-8'); ?>" alt="Imagen completa" style="max-width: 100%; max-height: 400px; object-fit: cover; border-radius: 6px; margin-bottom: 1.5rem;">
        <div style="line-height: 1.8;">
            <?php echo nl2br(htmlspecialchars($noticia['Contenido'], ENT_QUOTES, 'UTF-8')); ?>
        </div>
    <?php else: ?>
        <h2>Noticia no encontrada</h2>
        <p>La noticia solicitada no existe.</p>
    <?php endif; ?>

    <div style="margin-top: 2rem;">
        <?php if (estaAutenticado()): ?>
            <a href="noticias.php" class="btn">Volver a Noticias</a>
        <?php endif; ?>
        <a href="../index.php" class="btn" style="background-color: #6c757d;">Ir al Inicio</a>
    </div>
</section>

<?php
$conexion->close();
imprimirPie();
?>