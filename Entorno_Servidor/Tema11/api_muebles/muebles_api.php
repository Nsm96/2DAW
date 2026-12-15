<?php

declare(strict_types=1);

require_once __DIR__ . '/conexion.php';

header('Content-Type: application/json; charset=utf-8');

function responder(int $estado, array $datos): never
{
    http_response_code($estado);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responder(405, [
        'error' => [
            'code' => 'METHOD_NOT_ALLOWED',
            'message' => 'Método no permitido. Solo se admite GET.'
        ]
    ]);
}

$title = trim($_GET['title'] ?? '');
$company = trim($_GET['company'] ?? '');
$priceRaw = $_GET['price'] ?? null;
$price = null;

if ($priceRaw !== null && $priceRaw !== '') {
    if (!is_numeric($priceRaw) || (float) $priceRaw < 0) {
        responder(400, [
            'error' => [
                'code' => 'INVALID_PRICE',
                'message' => 'El parámetro price debe ser un número mayor o igual que 0.'
            ]
        ]);
    }
    $price = (float) $priceRaw;
}

$page = 1;
if (isset($_GET['page']) && $_GET['page'] !== '') {
    $pageValidada = filter_var($_GET['page'], FILTER_VALIDATE_INT);
    if ($pageValidada === false || $pageValidada < 1) {
        responder(400, [
            'error' => [
                'code' => 'INVALID_PAGE',
                'message' => 'El parámetro page debe ser un entero mayor o igual que 1.'
            ]
        ]);
    }
    $page = $pageValidada;
}

$limit = 10;
if (isset($_GET['limit']) && $_GET['limit'] !== '') {
    $limitValidado = filter_var($_GET['limit'], FILTER_VALIDATE_INT);
    if ($limitValidado === false || $limitValidado < 1 || $limitValidado > 100) {
        responder(400, [
            'error' => [
                'code' => 'INVALID_LIMIT',
                'message' => 'El parámetro limit debe ser un entero entre 1 y 100.'
            ]
        ]);
    }
    $limit = $limitValidado;
}

$condiciones = [];
$tipos = '';
$parametros = [];

if ($title !== '') {
    $condiciones[] = 'title LIKE ?';
    $tipos .= 's';
    $parametros[] = '%' . $title . '%';
}

if ($company !== '') {
    $condiciones[] = 'company = ?';
    $tipos .= 's';
    $parametros[] = $company;
}

if ($price !== null) {
    $condiciones[] = 'price <= ?';
    $tipos .= 'd';
    $parametros[] = $price;
}

$whereSql = $condiciones !== [] ? ' WHERE ' . implode(' AND ', $condiciones) : '';

try {
    $conexion = conectar();

    $sqlTotal = 'SELECT COUNT(*) AS total FROM mobiliario' . $whereSql;
    $stmtTotal = $conexion->prepare($sqlTotal);

    if ($parametros !== []) {
        $stmtTotal->bind_param($tipos, ...$parametros);
    }

    $stmtTotal->execute();
    $total = (int) $stmtTotal->get_result()->fetch_assoc()['total'];
    $pages = $total > 0 ? (int) ceil($total / $limit) : 0;

    $offset = ($page - 1) * $limit;
    $sqlDatos = 'SELECT id, title, company, image, price FROM mobiliario'
        . $whereSql
        . ' ORDER BY id ASC LIMIT ? OFFSET ?';

    $stmtDatos = $conexion->prepare($sqlDatos);
    $tiposDatos = $tipos . 'ii';
    $parametrosDatos = [...$parametros, $limit, $offset];

    $stmtDatos->bind_param($tiposDatos, ...$parametrosDatos);
    $stmtDatos->execute();
    $filas = $stmtDatos->get_result()->fetch_all(MYSQLI_ASSOC);

    $muebles = array_map(static function (array $fila): array {
        return [
            'id' => (int) $fila['id'],
            'title' => $fila['title'],
            'company' => $fila['company'],
            'image' => $fila['image'],
            'price' => (float) $fila['price'],
        ];
    }, $filas);

    responder(200, [
        'data' => $muebles,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'pages' => $pages,
        ]
    ]);
} catch (mysqli_sql_exception $error) {
    error_log($error->getMessage());
    responder(500, [
        'error' => [
            'code' => 'DATABASE_ERROR',
            'message' => $error->getMessage()
        ]
    ]);
}
