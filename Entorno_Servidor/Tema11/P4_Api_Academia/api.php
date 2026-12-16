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

function extraerIdDePeticion(): ?string
{
    if (isset($_GET['id']) && $_GET['id'] !== '') {
        return (string) $_GET['id'];
    }

    $pathInfo = trim($_SERVER['PATH_INFO'] ?? '', '/');
    if ($pathInfo === '' || $pathInfo === 'asignaturas' || $pathInfo === 'api/asignaturas') {
        return null;
    }

    if (preg_match('#^(?:(?:api/)?asignaturas/)?([^/]+)$#', $pathInfo, $coincidencias) === 1) {
        return $coincidencias[1];
    }

    responder(404, [
        'error' => [
            'code' => 'ENDPOINT_NOT_FOUND',
            'message' => 'Ruta no encontrada.'
        ]
    ]);
}

function leerCuerpoJson(): array
{
    $contenido = file_get_contents('php://input');
    if ($contenido === false || trim($contenido) === '') {
        responder(400, [
            'error' => [
                'code' => 'EMPTY_BODY',
                'message' => 'El cuerpo de la petición no puede estar vacío.'
            ]
        ]);
    }

    $entrada = json_decode($contenido, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        responder(400, [
            'error' => [
                'code' => 'INVALID_JSON',
                'message' => 'El cuerpo no contiene JSON válido.'
            ]
        ]);
    }

    if (!is_array($entrada) || ($entrada !== [] && array_is_list($entrada))) {
        responder(400, [
            'error' => [
                'code' => 'INVALID_BODY',
                'message' => 'El cuerpo debe ser un objeto JSON.'
            ]
        ]);
    }

    return $entrada;
}

function validarAsignatura(array $entrada): array
{
    $errores = [];

    $nombreRaw = $entrada['nombre_asignatura'] ?? '';
    $nombre = is_string($nombreRaw) ? trim($nombreRaw) : '';
    if ($nombre === '') {
        $errores['nombre_asignatura'] = 'El nombre de la asignatura es obligatorio.';
    }

    $creditos = $entrada['creditos'] ?? null;
    if (!is_int($creditos) || $creditos < 1 || $creditos > 60) {
        $errores['creditos'] = 'Los créditos deben ser un número entero entre 1 y 60.';
    }

    if ($errores !== []) {
        responder(422, [
            'error' => [
                'code' => 'VALIDATION_ERROR',
                'message' => 'Los datos enviados no son válidos.',
                'fields' => $errores
            ]
        ]);
    }

    return [$nombre, $creditos];
}

function validarId(string $idRaw): int
{
    $id = filter_var($idRaw, FILTER_VALIDATE_INT);
    if ($id === false || $id < 1) {
        responder(400, [
            'error' => [
                'code' => 'INVALID_ID',
                'message' => 'El identificador de la asignatura debe ser un entero positivo.'
            ]
        ]);
    }
    return $id;
}

function obtenerAsignaturaPorId(mysqli $conexion, int $id): ?array
{
    $stmt = $conexion->prepare(
        'SELECT id_asignatura, nombre_asignatura, creditos FROM asignaturas WHERE id_asignatura = ?'
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();

    if ($fila === null) {
        return null;
    }

    return [
        'id_asignatura' => (int) $fila['id_asignatura'],
        'nombre_asignatura' => $fila['nombre_asignatura'],
        'creditos' => (int) $fila['creditos'],
    ];
}

function listarAsignaturas(mysqli $conexion): never
{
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

    $stmtTotal = $conexion->prepare('SELECT COUNT(*) AS total FROM asignaturas');
    $stmtTotal->execute();
    $total = (int) $stmtTotal->get_result()->fetch_assoc()['total'];
    $pages = $total > 0 ? (int) ceil($total / $limit) : 0;

    $offset = ($page - 1) * $limit;
    $stmtDatos = $conexion->prepare(
        'SELECT id_asignatura, nombre_asignatura, creditos FROM asignaturas ORDER BY id_asignatura ASC LIMIT ? OFFSET ?'
    );
    $stmtDatos->bind_param('ii', $limit, $offset);
    $stmtDatos->execute();
    $filas = $stmtDatos->get_result()->fetch_all(MYSQLI_ASSOC);

    $asignaturas = array_map(static function (array $fila): array {
        return [
            'id_asignatura' => (int) $fila['id_asignatura'],
            'nombre_asignatura' => $fila['nombre_asignatura'],
            'creditos' => (int) $fila['creditos'],
        ];
    }, $filas);

    responder(200, [
        'data' => $asignaturas,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'pages' => $pages,
        ]
    ]);
}

function consultarAsignatura(mysqli $conexion, int $id): never
{
    $asignatura = obtenerAsignaturaPorId($conexion, $id);
    if ($asignatura === null) {
        responder(404, [
            'error' => [
                'code' => 'NOT_FOUND',
                'message' => 'Asignatura no encontrada.'
            ]
        ]);
    }

    responder(200, ['data' => $asignatura]);
}

function crearAsignatura(mysqli $conexion): never
{
    $entrada = leerCuerpoJson();
    [$nombre, $creditos] = validarAsignatura($entrada);

    $stmt = $conexion->prepare(
        'INSERT INTO asignaturas (nombre_asignatura, creditos) VALUES (?, ?)'
    );
    $stmt->bind_param('si', $nombre, $creditos);
    $stmt->execute();

    $id = (int) $conexion->insert_id;
    $script = $_SERVER['SCRIPT_NAME'] ?? '/api.php';
    header("Location: {$script}?id={$id}");

    responder(201, [
        'data' => [
            'id_asignatura' => $id,
            'nombre_asignatura' => $nombre,
            'creditos' => $creditos,
        ]
    ]);
}

function actualizarAsignatura(mysqli $conexion, int $id): never
{
    $entrada = leerCuerpoJson();
    [$nombre, $creditos] = validarAsignatura($entrada);

    $stmt = $conexion->prepare(
        'UPDATE asignaturas SET nombre_asignatura = ?, creditos = ? WHERE id_asignatura = ?'
    );
    $stmt->bind_param('sii', $nombre, $creditos, $id);
    $stmt->execute();

    if ($stmt->affected_rows === 0 && obtenerAsignaturaPorId($conexion, $id) === null) {
        responder(404, [
            'error' => [
                'code' => 'NOT_FOUND',
                'message' => 'Asignatura no encontrada.'
            ]
        ]);
    }

    responder(200, [
        'data' => obtenerAsignaturaPorId($conexion, $id)
    ]);
}

function eliminarAsignatura(mysqli $conexion, int $id): never
{
    $stmt = $conexion->prepare('DELETE FROM asignaturas WHERE id_asignatura = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();

    if ($stmt->affected_rows === 0) {
        responder(404, [
            'error' => [
                'code' => 'NOT_FOUND',
                'message' => 'Asignatura no encontrada.'
            ]
        ]);
    }

    http_response_code(204);
    exit;
}

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$idRaw = extraerIdDePeticion();

try {
    $conexion = conectar();

    if ($idRaw === null) {
        switch ($metodo) {
            case 'GET':
                listarAsignaturas($conexion);
            case 'POST':
                crearAsignatura($conexion);
            default:
                header('Allow: GET, POST');
                responder(405, [
                    'error' => [
                        'code' => 'METHOD_NOT_ALLOWED',
                        'message' => 'Método no permitido para la colección.'
                    ]
                ]);
        }
    }

    $id = validarId($idRaw);

    switch ($metodo) {
        case 'GET':
            consultarAsignatura($conexion, $id);
        case 'PUT':
            actualizarAsignatura($conexion, $id);
        case 'DELETE':
            eliminarAsignatura($conexion, $id);
        default:
            header('Allow: GET, PUT, DELETE');
            responder(405, [
                'error' => [
                    'code' => 'METHOD_NOT_ALLOWED',
                    'message' => 'Método no permitido para un recurso individual.'
                ]
            ]);
    }
} catch (mysqli_sql_exception $error) {
    error_log($error->getMessage());
    responder(500, [
        'error' => [
            'code' => 'DATABASE_ERROR',
            'message' => 'No se pudo completar la operación en la base de datos.'
        ]
    ]);
}
