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

        case 'Api/V8/module/Cases':
            if ($method === 'GET') {
                handleGetCases();
            } else {
                errorResponse('Método no permitido', 405);
            }
            break;

        case 'Api/V8/module/Accounts':
            if ($method === 'GET') {
                handleGetAccounts();
            } else {
                errorResponse('Método no permitido', 405);
            }
            break;

        case 'Api/V8/module/Contacts':
            if ($method === 'GET') {
                handleGetContacts();
            } else {
                errorResponse('Método no permitido', 405);
            }
            break;

        case 'Api/V8/module/Users':
            if ($method === 'GET') {
                handleGetUsers();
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
function handleGetCases()
{
    global $db;

    $page = $_GET['page']['number'] ?? 1;
    $page_size = $_GET['page']['size'] ?? 10;
    $offset = ($page - 1) * $page_size;

    // Construir consulta base
    $where_conditions = ['deleted = 0'];
    $params = [];

    // Filtro deleted
    if (isset($_GET['filter']['deleted'])) {
        $where_conditions[] = 'deleted = ?';
        $params[] = $_GET['filter']['deleted'];
    }

    // Filtro status (ahora soporta múltiples valores)
    if (isset($_GET['filter']['status'])) {
        $statuses = $_GET['filter']['status'];

        // Si viene un solo valor, lo convertimos en array
        if (!is_array($statuses)) {
            $statuses = [$statuses];
        }

        // Generar placeholders (?, ?, ?)
        $placeholders = implode(',', array_fill(0, count($statuses), '?'));

        $where_conditions[] = "status IN ($placeholders)";
        $params = array_merge($params, $statuses);
    }

    // Filtro priority
    if (isset($_GET['filter']['priority'])) {
        $where_conditions[] = 'priority = ?';
        $params[] = $_GET['filter']['priority'];
    }

    // Filtro type
    if (isset($_GET['filter']['type'])) {
        $where_conditions[] = 'type = ?';
        $params[] = $_GET['filter']['type'];
    }

    // Filtro name LIKE
    if (isset($_GET['filter']['name']['LIKE'])) {
        $where_conditions[] = 'name LIKE ?';
        $params[] = $_GET['filter']['name']['LIKE'];
    }

    $where_clause = implode(' AND ', $where_conditions);

    // Consulta para obtener casos
    $query = "SELECT 
                id, name, status, priority, description, 
                date_entered, date_modified, assigned_user_name, 
                assigned_user_id, created_by_name, created_by,
                account_name, causa_c, plantas_c, type, fecha_resolucion_c
              FROM cases 
              WHERE $where_clause 
              ORDER BY date_entered DESC 
              LIMIT ? OFFSET ?";

    $params[] = $page_size;
    $params[] = $offset;

    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $cases = $stmt->fetchAll();

    // Contar total de registros
    $count_query = "SELECT COUNT(*) as total FROM cases WHERE $where_clause";
    $count_stmt = $db->prepare($count_query);
    $count_params = array_slice($params, 0, -2); // Remover LIMIT y OFFSET
    $count_stmt->execute($count_params);
    $total = $count_stmt->fetch()['total'];

    jsonResponse([
        'data' => $cases,
        'meta' => [
            'page' => $page,
            'page_size' => $page_size,
            'total' => $total,
            'total_pages' => ceil($total / $page_size)
        ]
    ]);
}


// Función para manejar obtención de cuentas
function handleGetAccounts()
{
    global $db;

    $page = $_GET['page']['number'] ?? 1;
    $page_size = $_GET['page']['size'] ?? 10;
    $offset = ($page - 1) * $page_size;

    $where_conditions = ['deleted = 0'];
    $params = [];

    if (isset($_GET['filter']['name']['LIKE'])) {
        $where_conditions[] = 'name LIKE ?';
        $params[] = $_GET['filter']['name']['LIKE'];
    }

    $where_clause = implode(' AND ', $where_conditions);

    $query = "SELECT 
                id, name, industry, website, phone_office, email1,
                billing_address_street, billing_address_city, billing_address_state,
                billing_address_postalcode, billing_address_country, annual_revenue,
                employees, assigned_user_name, assigned_user_id, date_entered, 
                date_modified, description
              FROM accounts 
              WHERE $where_clause 
              ORDER BY date_modified DESC 
              LIMIT ? OFFSET ?";

    $params[] = $page_size;
    $params[] = $offset;

    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $accounts = $stmt->fetchAll();

    $count_query = "SELECT COUNT(*) as total FROM accounts WHERE $where_clause";
    $count_stmt = $db->prepare($count_query);
    $count_params = array_slice($params, 0, -2);
    $count_stmt->execute($count_params);
    $total = $count_stmt->fetch()['total'];

    jsonResponse([
        'data' => $accounts,
        'meta' => [
            'page' => $page,
            'page_size' => $page_size,
            'total' => $total,
            'total_pages' => ceil($total / $page_size)
        ]
    ]);
}

// Función para manejar obtención de contactos
function handleGetContacts()
{
    global $db;

    $page = $_GET['page']['number'] ?? 1;
    $page_size = $_GET['page']['size'] ?? 10;
    $offset = ($page - 1) * $page_size;

    $where_conditions = ['deleted = 0'];
    $params = [];

    if (isset($_GET['filter']['name']['LIKE'])) {
        $where_conditions[] = '(first_name LIKE ? OR last_name LIKE ?)';
        $search_term = $_GET['filter']['name']['LIKE'];
        $params[] = $search_term;
        $params[] = $search_term;
    }

    $where_clause = implode(' AND ', $where_conditions);

    $query = "SELECT 
                id, first_name, last_name, email1, phone_work, 
                title, department, account_id, account_name,
                assigned_user_name, assigned_user_id, date_entered, 
                date_modified, description
              FROM contacts 
              WHERE $where_clause 
              ORDER BY date_modified DESC 
              LIMIT ? OFFSET ?";

    $params[] = $page_size;
    $params[] = $offset;

    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $contacts = $stmt->fetchAll();

    $count_query = "SELECT COUNT(*) as total FROM contacts WHERE $where_clause";
    $count_stmt = $db->prepare($count_query);
    $count_params = array_slice($params, 0, -2);
    $count_stmt->execute($count_params);
    $total = $count_stmt->fetch()['total'];

    jsonResponse([
        'data' => $contacts,
        'meta' => [
            'page' => $page,
            'page_size' => $page_size,
            'total' => $total,
            'total_pages' => ceil($total / $page_size)
        ]
    ]);
}

// Función para manejar obtención de usuarios
function handleGetUsers()
{
    global $db;

    $page = $_GET['page']['number'] ?? 1;
    $page_size = $_GET['page']['size'] ?? 50;
    $offset = ($page - 1) * $page_size;

    $where_conditions = ['deleted = 0', 'status = "Active"'];
    $params = [];

    if (isset($_GET['filter']['name']['LIKE'])) {
        $where_conditions[] = '(first_name LIKE ? OR last_name LIKE ? OR user_name LIKE ?)';
        $search_term = $_GET['filter']['name']['LIKE'];
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
    }

    $where_clause = implode(' AND ', $where_conditions);

    $query = "SELECT 
                id, user_name, first_name, last_name, email1, 
                phone_work, title, department, date_entered, 
                date_modified, status
              FROM users 
              WHERE $where_clause 
              ORDER BY first_name, last_name 
              LIMIT ? OFFSET ?";

    $params[] = $page_size;
    $params[] = $offset;

    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $users = $stmt->fetchAll();

    $count_query = "SELECT COUNT(*) as total FROM users WHERE $where_clause";
    $count_stmt = $db->prepare($count_query);
    $count_params = array_slice($params, 0, -2);
    $count_stmt->execute($count_params);
    $total = $count_stmt->fetch()['total'];

    jsonResponse([
        'data' => $users,
        'meta' => [
            'page' => $page,
            'page_size' => $page_size,
            'total' => $total,
            'total_pages' => ceil($total / $page_size)
        ]
    ]);
}
