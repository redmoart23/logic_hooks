<?php

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=UTF-8');

// Manejar preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Solo permitir POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'error' => 'Método no permitido. Solo POST está permitido.'
    ]);
    exit();
}

// Cargar configuración de TeleOne
require_once __DIR__ . '/config-teleone.php';

$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Log de entrada (solo para debug)
error_log('[TeleOne SMS] Request recibido: ' . print_r($data, true));

// Validar parámetros requeridos
if (empty($data['phoneNumber'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'El parámetro "phoneNumber" es requerido'
    ]);
    exit();
}

$phoneNumber = trim($data['phoneNumber']);
$contactId = isset($data['contactId']) ? trim($data['contactId']) : null;
$isRegistration = isset($data['isRegistration']) && $data['isRegistration'] === true;


try {
    // PASO 1: Generar código de verificación
    $verificationCode = generateVerificationCode();
    error_log("🔑 [TeleOne SMS] Código generado: {$verificationCode} para {$phoneNumber}");

    // PASO 2: Guardar código en CRM (solo si NO es registro y hay contactId)
    if (!$isRegistration && !empty($contactId)) {
        saveCodeInCRM($contactId, $verificationCode);
        error_log("[TeleOne SMS] Código guardado en CRM para contacto: {$contactId}");
    } elseif ($isRegistration) {
        error_log("[TeleOne SMS] Modo REGISTRO - Código no se guarda en CRM");
    } else {
        error_log(" [TeleOne SMS] No se proporcionó contactId - Código no guardado en CRM");
    }

    // PASO 3: Formatear número de teléfono
    $phoneFormatted = formatPhoneNumber($phoneNumber);
    error_log("[TeleOne SMS] Número formateado: {$phoneFormatted}");

    // PASO 4: Preparar mensaje SMS
    $message = "Tu clave de acceso es: {$verificationCode}. No compartas esta clave con nadie. Ingresala solo en el sitio o aplicacion oficial para confirmar tu identidad.";
    // PASO 5: Enviar SMS a través de TeleOne
    $teleoneResponse = sendSMSTeleOne(
        $TELEONE_API_URL,
        $TELEONE_USER,
        $TELEONE_PASSWORD,
        $TELEONE_FROM,
        $phoneFormatted,
        $message
    );
    error_log("[TeleOne SMS] SMS enviado exitosamente a {$phoneFormatted}");

    // PASO 6: Respuesta exitosa
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'code' => $verificationCode, // En producción, considerar remover esto
        'message' => 'SMS enviado exitosamente',
        'phoneNumber' => $phoneFormatted,
        'method' => 'TeleOne',
        'teleoneResponse' => $teleoneResponse
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    error_log(" [TeleOne SMS] Error: " . $e->getMessage());

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

/**
 * Genera un código alfanumérico de 6 caracteres
 *
 * @return string Código de verificación (ej: "A3K9M2")
 */
function generateVerificationCode() {
    $characters = '0123456789';
    $charactersLength = strlen($characters);
    $code = '';

    for ($i = 0; $i < 6; $i++) {
        $code .= $characters[random_int(0, $charactersLength - 1)];
    }

    return $code;
}

/**
 * Formatea el número de teléfono al formato internacional
 * Asume que el número ya viene con código de país
 *
 * @param string $phoneNumber Número de teléfono (ej: "573123456789" o "+57 312 345 6789")
 * @return string Número limpio (ej: "573123456789")
 */
function formatPhoneNumber($phoneNumber) {
    // Eliminar espacios, guiones, paréntesis y el símbolo +
    $cleaned = preg_replace('/[\s\-\(\)\+]/', '', $phoneNumber);

    // Eliminar cualquier caracter que no sea número
    $cleaned = preg_replace('/\D/', '', $cleaned);

    return $cleaned;
}

/**
 * Guarda el código de verificación en el campo doble_factor_c del contacto
 * Solo funciona si SuiteCRM está disponible
 *
 * @param string $contactId ID del contacto en SuiteCRM
 * @param string $code Código de verificación
 * @throws Exception Si el contacto no existe o no se puede guardar
 */
function saveCodeInCRM($contactId, $code) {
    // Verificar si BeanFactory existe (estamos dentro de SuiteCRM)
    if (!class_exists('BeanFactory')) {
        throw new Exception('BeanFactory no disponible. Este endpoint debe ejecutarse dentro de SuiteCRM.');
    }

    $bean = BeanFactory::getBean('Contacts', $contactId);

    if (!$bean || empty($bean->id)) {
        throw new Exception("Contacto no encontrado con ID: {$contactId}");
    }

    $bean->doble_factor_c = $code;
    $saved = $bean->save();

    if (!$saved) {
        throw new Exception("Error al guardar el código en el contacto {$contactId}");
    }

    return true;
}

/**
 * Envía SMS a través de la API de TeleOne
 * Usa autenticación Basic Auth
 *
 * @param string $apiUrl URL de la API de TeleOne
 * @param string $user Usuario de TeleOne
 * @param string $password Contraseña de TeleOne
 * @param string $from Remitente del SMS
 * @param string $phoneNumber Número de destino
 * @param string $message Mensaje a enviar
 * @return array Respuesta de TeleOne parseada
 * @throws Exception Si hay error en la comunicación con TeleOne
 */
function sendSMSTeleOne($apiUrl, $user, $password, $from, $phoneNumber, $message) {
    // Preparar autenticación Basic Auth
    $authHeader = base64_encode("{$user}:{$password}");

    // Preparar payload JSON
    $payload = json_encode([
        'to' => [$phoneNumber],
        'text' => $message,
        'from' => $from
    ], JSON_UNESCAPED_UNICODE);

    // Configurar cURL
    $ch = curl_init($apiUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Accept: application/json',
            "Authorization: Basic {$authHeader}"
        ],
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => true
    ]);

    // Ejecutar petición
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    // Verificar errores de cURL
    if ($curlError) {
        throw new Exception("Error de conexión con TeleOne: {$curlError}");
    }

    // Verificar código de respuesta HTTP
    if ($httpCode < 200 || $httpCode >= 300) {
        $errorMessage = "TeleOne respondió con código {$httpCode}";
        if ($response) {
            $errorMessage .= ": {$response}";
        }
        throw new Exception($errorMessage);
    }

    // Parsear respuesta JSON
    $responseData = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("Respuesta inválida de TeleOne: " . json_last_error_msg());
    }

    return $responseData;
}