<?php
require_once "./conexion.php";
require_once "./funciones.php";

exigirSocio("../");

$conexion = conectarBD();
$idSocio = (int) $_SESSION["id"];
$hoy = date("Y-m-d");

$mes = isset($_GET["mes"]) ? (int) $_GET["mes"] : (int) date("n");
$anio = isset($_GET["anio"]) ? (int) $_GET["anio"] : (int) date("Y");

if ($mes < 1) {
    $mes = 12;
    $anio--;
} elseif ($mes > 12) {
    $mes = 1;
    $anio++;
}

$mesAnterior = $mes - 1;
$anioAnterior = $anio;
if ($mesAnterior < 1) {
    $mesAnterior = 12;
    $anioAnterior--;
}

$mesSiguiente = $mes + 1;
$anioSiguiente = $anio;
if ($mesSiguiente > 12) {
    $mesSiguiente = 1;
    $anioSiguiente++;
}

$nombresMeses = [
    1 => "Enero",
    2 => "Febrero",
    3 => "Marzo",
    4 => "Abril",
    5 => "Mayo",
    6 => "Junio",
    7 => "Julio",
    8 => "Agosto",
    9 => "Septiembre",
    10 => "Octubre",
    11 => "Noviembre",
    12 => "Diciembre"
];

$primerDiaTimestamp = mktime(0, 0, 0, $mes, 1, $anio);
$totalDiasMes = (int) date("t", $primerDiaTimestamp);
$diaSemanaInicio = (int) date("N", $primerDiaTimestamp);

$fechaInicioMes = sprintf("%04d-%02d-01", $anio, $mes);
$fechaFinMes = sprintf("%04d-%02d-%02d", $anio, $mes, $totalDiasMes);

$sqlMes = "SELECT c.Fecha, c.Hora, srv.`Descripción` AS NombreServicio, srv.`Duración` AS DuracionServicio
           FROM citas c
           INNER JOIN servicio srv ON c.servicio = srv.Id
           WHERE c.socio = ? AND c.Fecha BETWEEN ? AND ?
           ORDER BY c.Fecha ASC, c.Hora ASC";
$stmtMes = $conexion->prepare($sqlMes);
$stmtMes->bind_param("iss", $idSocio, $fechaInicioMes, $fechaFinMes);
$stmtMes->execute();
$resMes = $stmtMes->get_result();

$citasPorDia = [];
while ($fila = $resMes->fetch_assoc()) {
    $citasPorDia[$fila["Fecha"]][] = $fila;
}
$resMes->free();
$stmtMes->close();

$diaSeleccionado = isset($_GET["dia"]) ? $_GET["dia"] : "";
$citasDiaSeleccionado = [];
if ($diaSeleccionado !== "") {
    $sqlDia = "SELECT c.Fecha, c.Hora, srv.`Descripción` AS NombreServicio, srv.`Duración` AS DuracionServicio
               FROM citas c
               INNER JOIN servicio srv ON c.servicio = srv.Id
               WHERE c.socio = ? AND c.Fecha = ?
               ORDER BY c.Hora ASC";
    $stmtDia = $conexion->prepare($sqlDia);
    $stmtDia->bind_param("is", $idSocio, $diaSeleccionado);
    $stmtDia->execute();
    $resDia = $stmtDia->get_result();
    while ($fila = $resDia->fetch_assoc()) {
        $citasDiaSeleccionado[] = $fila;
    }
    $resDia->free();
    $stmtDia->close();
}

$tipoBusqueda = isset($_GET["tipo_busqueda"]) ? $_GET["tipo_busqueda"] : "servicio";
$valorBusqueda = isset($_GET["valor_busqueda"]) ? trim($_GET["valor_busqueda"]) : "";
$resultadosBusqueda = [];

if ($valorBusqueda !== "") {
    if ($tipoBusqueda === "fecha") {
        $sqlBuscar = "SELECT c.Fecha, c.Hora, srv.`Descripción` AS NombreServicio, srv.`Duración` AS DuracionServicio
                      FROM citas c
                      INNER JOIN servicio srv ON c.servicio = srv.Id
                      WHERE c.socio = ? AND c.Fecha = ?
                      ORDER BY c.Fecha ASC, c.Hora ASC";
        $stmtBuscar = $conexion->prepare($sqlBuscar);
        $stmtBuscar->bind_param("is", $idSocio, $valorBusqueda);
    } else {
        $patron = "%" . $valorBusqueda . "%";
        $sqlBuscar = "SELECT c.Fecha, c.Hora, srv.`Descripción` AS NombreServicio, srv.`Duración` AS DuracionServicio
                      FROM citas c
                      INNER JOIN servicio srv ON c.servicio = srv.Id
                      WHERE c.socio = ? AND srv.`Descripción` LIKE ?
                      ORDER BY c.Fecha ASC, c.Hora ASC";
        $stmtBuscar = $conexion->prepare($sqlBuscar);
        $stmtBuscar->bind_param("is", $idSocio, $patron);
    }

    $stmtBuscar->execute();
    $resBuscar = $stmtBuscar->get_result();
    while ($fila = $resBuscar->fetch_assoc()) {
        $resultadosBusqueda[] = $fila;
    }
    $resBuscar->free();
    $stmtBuscar->close();
}

imprimirCabecera("../", "Mis Citas - Club Deportivo");
?>

<section class="bloque-inicio">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.5rem;">
        <a href="mis_citas.php?mes=<?php echo $mesAnterior; ?>&anio=<?php echo $anioAnterior; ?>" class="btn">&laquo; Mes anterior</a>
        <h2 style="border: none; margin: 0;">Mis Citas: <?php echo $nombresMeses[$mes] . " " . $anio; ?></h2>
        <a href="mis_citas.php?mes=<?php echo $mesSiguiente; ?>&anio=<?php echo $anioSiguiente; ?>" class="btn">Mes siguiente &raquo;</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>Lunes</th>
                <th>Martes</th>
                <th>Miércoles</th>
                <th>Jueves</th>
                <th>Viernes</th>
                <th>Sábado</th>
                <th>Domingo</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <?php
                for ($i = 1; $i < $diaSemanaInicio; $i++) {
                    echo "<td style='background-color: #f0f0f0;'></td>";
                }

                $columnaActual = $diaSemanaInicio;
                for ($dia = 1; $dia <= $totalDiasMes; $dia++) {
                    $fechaCelda = sprintf("%04d-%02d-%02d", $anio, $mes, $dia);
                    $tieneCitas = isset($citasPorDia[$fechaCelda]);
                    $numCitas = $tieneCitas ? count($citasPorDia[$fechaCelda]) : 0;
                    $esHoy = ($fechaCelda === $hoy);

                    $estiloCelda = "vertical-align: top; height: 85px;";
                    if ($tieneCitas) {
                        $estiloCelda .= " background-color: #e3f2fd;";
                    }
                    if ($esHoy) {
                        $estiloCelda .= " border: 2px solid #1e3a5f;";
                    }

                    echo "<td style='$estiloCelda'>";
                    echo "<strong>$dia</strong>";
                    if ($tieneCitas) {
                        echo "<div style='margin-top: 0.4rem;'>";
                        echo "<a href='mis_citas.php?mes=$mes&anio=$anio&dia=$fechaCelda' class='btn' style='padding: 0.25rem 0.5rem; font-size: 0.85rem;'>Ver ($numCitas)</a>";
                        echo "</div>";
                    }
                    echo "</td>";

                    if ($columnaActual === 7 && $dia < $totalDiasMes) {
                        echo "</tr><tr>";
                        $columnaActual = 1;
                    } else {
                        $columnaActual++;
                    }
                }

                while ($columnaActual > 1 && $columnaActual <= 7) {
                    echo "<td style='background-color: #f0f0f0;'></td>";
                    $columnaActual++;
                }
                ?>
            </tr>
        </tbody>
    </table>

    <?php if ($diaSeleccionado !== ""): ?>
        <div style="margin-top: 1.5rem; padding-top: 1rem; border-top: 2px solid #e1e5eb;">
            <h3>Mis citas del día <?php echo date("d/m/Y", strtotime($diaSeleccionado)); ?></h3>
            <?php if (count($citasDiaSeleccionado) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Servicio solicitado</th>
                            <th>Fecha</th>
                            <th>Hora</th>
                            <th>Duración</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($citasDiaSeleccionado as $cita): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($cita['NombreServicio'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo date("d/m/Y", strtotime($cita['Fecha'])); ?></td>
                                <td><?php echo substr($cita['Hora'], 0, 5); ?></td>
                                <td><?php echo (int) $cita['DuracionServicio']; ?> min</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No tienes citas registradas para este día.</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>

<section class="bloque-inicio">
    <h2>Buscar en Mis Citas</h2>
    <form action="mis_citas.php" method="get">
        <input type="hidden" name="mes" value="<?php echo $mes; ?>">
        <input type="hidden" name="anio" value="<?php echo $anio; ?>">

        <label for="tipo_busqueda">Buscar por:</label>
        <select id="tipo_busqueda" name="tipo_busqueda">
            <option value="servicio" <?php echo ($tipoBusqueda === 'servicio') ? 'selected' : ''; ?>>Servicio solicitado</option>
            <option value="fecha" <?php echo ($tipoBusqueda === 'fecha') ? 'selected' : ''; ?>>Fecha (AAAA-MM-DD)</option>
        </select>

        <label for="valor_busqueda">Término o fecha a buscar:</label>
        <input type="text" id="valor_busqueda" name="valor_busqueda" placeholder="Ej: Pádel o 2026-12-10" value="<?php echo htmlspecialchars($valorBusqueda, ENT_QUOTES, 'UTF-8'); ?>">

        <button type="submit">Buscar</button>
        <?php if ($valorBusqueda !== ""): ?>
            <a href="mis_citas.php?mes=<?php echo $mes; ?>&anio=<?php echo $anio; ?>" class="btn" style="background-color: #6c757d;">Limpiar búsqueda</a>
        <?php endif; ?>
    </form>

    <?php if ($valorBusqueda !== ""): ?>
        <h3 style="margin-top: 1.5rem;">Resultados encontrados (<?php echo count($resultadosBusqueda); ?>)</h3>
        <?php if (count($resultadosBusqueda) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Servicio solicitado</th>
                        <th>Fecha</th>
                        <th>Hora</th>
                        <th>Duración</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($resultadosBusqueda as $cita): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($cita['NombreServicio'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo date("d/m/Y", strtotime($cita['Fecha'])); ?></td>
                            <td><?php echo substr($cita['Hora'], 0, 5); ?></td>
                            <td><?php echo (int) $cita['DuracionServicio']; ?> min</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No tienes ninguna cita con ese criterio.</p>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php
$conexion->close();
imprimirPie();
?>