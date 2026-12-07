<?php
require_once "./php/conexion.php";
require_once "./php/funciones.php";

$conexion = conectarBD();
$noticias = [];
$testimonioAleatorio = null;
$errorBD = "";

try {
    $sqlNoticias = "SELECT Id, Titulo, Contenido, Imagen, `Fecha publicación` 
                    FROM noticia 
                    WHERE `Fecha publicación` <= CURDATE() 
                    ORDER BY `Fecha publicación` DESC, Id DESC 
                    LIMIT 3";
    $stmtNoticias = $conexion->prepare($sqlNoticias);
    $stmtNoticias->execute();
    $resultadoNoticias = $stmtNoticias->get_result();
    while ($fila = $resultadoNoticias->fetch_assoc()) {
        $noticias[] = $fila;
    }
    $resultadoNoticias->free();
    $stmtNoticias->close();

    $sqlTestimonio = "SELECT t.Contenido, s.Nombre 
                      FROM testimonio t 
                      INNER JOIN socio s ON t.Autor = s.Id 
                      ORDER BY RAND() 
                      LIMIT 1";
    $stmtTestimonio = $conexion->prepare($sqlTestimonio);
    $stmtTestimonio->execute();
    $resultadoTestimonio = $stmtTestimonio->get_result();
    $testimonioAleatorio = $resultadoTestimonio->fetch_assoc();
    $resultadoTestimonio->free();
    $stmtTestimonio->close();
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $errorBD = "No se pudieron cargar los datos de portada.";
}

imprimirCabecera("./", "Inicio - Club Deportivo");
?>

<?php if ($errorBD !== ""): ?>
    <div class="bloque-inicio" style="border-left: 5px solid #c62828;">
        <strong><?php echo htmlspecialchars($errorBD, ENT_QUOTES, 'UTF-8'); ?></strong>
    </div>
<?php endif; ?>

<section class="bloque-inicio">
    <h2>Últimas Noticias</h2>
    <div class="grid-noticias">
        <?php if (count($noticias) > 0): ?>
            <?php foreach ($noticias as $noticia): ?>
                <article class="tarjeta-noticia">
                    <img src="./<?php echo htmlspecialchars($noticia['Imagen'], ENT_QUOTES, 'UTF-8'); ?>" alt="Imagen de la noticia">
                    <h3><?php echo htmlspecialchars($noticia['Titulo'], ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p><?php echo htmlspecialchars(recortarTexto($noticia['Contenido'], 100), ENT_QUOTES, 'UTF-8'); ?></p>
                    <a href="./php/noticia_detalle.php?id=<?php echo (int) $noticia['Id']; ?>" class="btn">Leer noticia completa</a>
                </article>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No hay noticias publicadas todavía.</p>
        <?php endif; ?>
    </div>
</section>

<section class="bloque-inicio">
    <h2>Lo que dicen nuestros socios</h2>
    <?php if ($testimonioAleatorio): ?>
        <blockquote class="tarjeta-testimonio">
            <p>"<?php echo htmlspecialchars($testimonioAleatorio['Contenido'], ENT_QUOTES, 'UTF-8'); ?>"</p>
            <footer>— <strong><?php echo htmlspecialchars($testimonioAleatorio['Nombre'], ENT_QUOTES, 'UTF-8'); ?></strong></footer>
        </blockquote>
    <?php else: ?>
        <p>Aún no hay testimonios registrados.</p>
    <?php endif; ?>
</section>

<section class="bloque-inicio">
    <h2>Contacto e Información</h2>
    <p>¿Quieres hacerte socio o solicitar información sobre nuestras instalaciones? Escríbenos:</p>
    <form action="#" method="post" class="form-contacto">
        <label for="contacto_nombre">Nombre:</label>
        <input type="text" id="contacto_nombre" name="contacto_nombre" placeholder="Tu nombre">

        <label for="contacto_email">Correo electrónico:</label>
        <input type="email" id="contacto_email" name="contacto_email" placeholder="tu@email.com">

        <label for="contacto_mensaje">Consulta:</label>
        <textarea id="contacto_mensaje" name="contacto_mensaje" rows="3" placeholder="Escribe tu consulta..."></textarea>

        <button type="submit" onclick="alert('Formulario informativo (sin envío en esta versión).'); return false;">Enviar consulta</button>
    </form>
</section>

<?php
$conexion->close();
imprimirPie();
?>