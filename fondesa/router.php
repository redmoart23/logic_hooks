<?php

/**
 * Router para SuiteCRM API
 * Este archivo maneja las peticiones de la aplicación Angular
 * Ubicación: /api/crm/router.php
 */

// Configuración de CORS para permitir peticiones desde Angular
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Content-Type: application/json; charset=utf-8');

// Manejar preflight OPTIONS requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Incluir SuiteCRM
require_once('../../include/entryPoint.php');

// Obtener la URL de la petición
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);

// Remover el prefijo /api/crm/ si existe
$path = preg_replace('/^\/api\/crm\//', '', $path);

// Obtener el método HTTP
$method = $_SERVER['REQUEST_METHOD'];

// Obtener el token de autorización
$headers = getallheaders();
$auth_token = null;

if (isset($headers['Authorization'])) {
    $auth_header = $headers['Authorization'];
    if (preg_match('/Bearer\s+(.*)$/i', $auth_header, $matches)) {
        $auth_token = $matches[1];
    }
}

// Función para responder con JSON
function jsonResponse($data, $status_code = 200)
{
    http_response_code($status_code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

// Función para manejar errores
function errorResponse($message, $status_code = 400)
{
    jsonResponse(['error' => $message], $status_code);
}

// Función para validar token
function validateToken($token)
{
    global $db;

    if (!$token) {
        return false;
    }

    // Buscar el token en la base de datos
    $query = "SELECT user_id FROM oauth_access_tokens WHERE access_token = ? AND expires > NOW()";
    $stmt = $db->prepare($query);
    $stmt->execute([$token]);

    return $stmt->fetch() !== false;
}

// Función para obtener el usuario actual
function getCurrentUser($token)
{
    global $db;

    $query = "SELECT user_id FROM oauth_access_tokens WHERE access_token = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$token]);
    $result = $stmt->fetch();

    if ($result) {
        return $result['user_id'];
    }

    return null;
}

// Validar autenticación para todas las rutas excepto login
if ($path !== 'Api/access_token' && $method !== 'OPTIONS') {
    if (!validateToken($auth_token)) {
        errorResponse('Token de autenticación inválido o expirado', 401);
    }
}

// Router principal
try {
    switch ($path) {
        case 'Api/access_token':
            if ($method === 'POST') {
                handleLogin();
            } else {
                errorResponse('Método no permitido', 405);
            }
            break;

        case 'Api/V8/module/Opportunities':
            if ($method === 'GET') {
                handleGetCases();
            } else {
                errorResponse('Método no permitido', 405);
            }
            break;

        default:
            errorResponse('Ruta no encontrada', 404);
    }
} catch (Exception $e) {
    errorResponse('Error interno del servidor: ' . $e->getMessage(), 500);
}

// Función para manejar login
function handleLogin()
{
    global $db;

    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        errorResponse('Datos de entrada inválidos');
    }

    $username = $input['username'] ?? '';
    $password = $input['password'] ?? '';

    if (empty($username) || empty($password)) {
        errorResponse('Usuario y contraseña son requeridos');
    }

    // Validar credenciales
    $query = "SELECT id, user_name, first_name, last_name FROM users WHERE user_name = ? AND deleted = 0";
    $stmt = $db->prepare($query);
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user) {
        errorResponse('Credenciales inválidas', 401);
    }

    // Verificar contraseña (ajustar según tu configuración de SuiteCRM)
    if (!password_verify($password, $user['password_hash'])) {
        errorResponse('Credenciales inválidas', 401);
    }

    // Generar token de acceso
    $access_token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', strtotime('+24 hours'));

    // Guardar token en la base de datos
    $query = "INSERT INTO oauth_access_tokens (access_token, user_id, expires) VALUES (?, ?, ?)";
    $stmt = $db->prepare($query);
    $stmt->execute([$access_token, $user['id'], $expires]);

    jsonResponse([
        'access_token' => $access_token,
        'token_type' => 'Bearer',
        'expires_in' => 86400,
        'user' => [
            'id' => $user['id'],
            'username' => $user['user_name'],
            'name' => $user['first_name'] . ' ' . $user['last_name']
        ]
    ]);
}

// Función para manejar obtención de casos
function handleGetModuleFixed($module)
{
    global $db;

    $page = $_GET['page']['number'] ?? 1;
    $page_size = $_GET['page']['size'] ?? 10;
    $offset = ($page - 1) * $page_size;

    // Mapeo de módulos válidos con sus tablas y campos relevantes
    $valid_modules = [
        'Opportunities' => [
            'table' => 'opportunities',
            'fields' => 'id, name, sales_stage, amount, institucion_c, numero_credito_c,integracion_c, producto_c,assigned_user_id, date_entered, date_modified, estado_c'
        ],
    ];

    if (!isset($valid_modules[$module])) {
        errorResponse("Módulo no soportado: $module", 400);
    }

    $table = $valid_modules[$module]['table'];
    $fields = $valid_modules[$module]['fields'];

    $where_conditions = ['deleted = 0'];
    $params = [];

    // Filtros
    if (isset($_GET['filter']) && is_array($_GET['filter'])) {
        foreach ($_GET['filter'] as $field => $filter_value) {
            // Ejemplo: filter[estado_c][eq]=en_proceso
            if (is_array($filter_value)) {
                if (isset($filter_value['eq'])) {
                    $where_conditions[] = "$field = ?";
                    $params[] = $filter_value['eq'];
                } elseif (isset($filter_value['LIKE'])) {
                    $where_conditions[] = "$field LIKE ?";
                    $params[] = $filter_value['LIKE'];
                }
            } else {
                // Ejemplo: filter[status]=Active
                $where_conditions[] = "$field = ?";
                $params[] = $filter_value;
            }
        }
    }

    $where_clause = implode(' AND ', $where_conditions);

    // 🔹 Consulta total de registros filtrados
    $count_query = "SELECT COUNT(*) AS total FROM $table WHERE $where_clause";
    $count_stmt = $db->prepare($count_query);
    $count_stmt->execute($params);
    $total = (int)$count_stmt->fetchColumn();

    // 🔹 Consulta de datos paginados
    $query = "SELECT $fields FROM $table WHERE $where_clause ORDER BY date_modified DESC LIMIT ? OFFSET ?";
    $params_data = array_merge($params, [$page_size, $offset]);
    $stmt = $db->prepare($query);
    $stmt->execute($params_data);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 🔹 Armar respuesta
    jsonResponse([
        "meta" => [
            "total-pages" => ceil($total / $page_size),
            "records-on-this-page" => count($records)
        ],
        "data" => $records
    ]);
}
