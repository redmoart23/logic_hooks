<?php

// use PHPMailer\PHPMailer\PHPMailer;
// use PHPMailer\PHPMailer\Exception;

// require 'vendor/autoload.php';

/**
 * Función para enviar respuestas con formato estándar
 * @param string $status Estado de la respuesta ('success' o 'error')
 * @param string $message Mensaje descriptivo
 * @param array $data Datos adicionales
 * @param int $httpCode Código HTTP para la respuesta
 */

date_default_timezone_set('America/Bogota');

require_once 'modules/Contacts/Contact.php';
require_once 'modules/Meetings/Meeting.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Credentials: true");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'GET') {
    // Intentar leer datos de diferentes fuentes
    $data = [];
    if ($_SERVER['CONTENT_TYPE'] === 'application/json') {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
    }
    $data = array_merge($_POST, $_GET, $data);

    error_log('Datos combinados: ' . print_r($data, true));

    // Normalizar la acción
    if (isset($data['action'])) {
        $data['action'] = strtolower(str_replace('_', '-', trim($data['action'])));
        error_log('Acción normalizada: ' . $data['action']);
    }

    // Agregar log para ver qué datos están llegando
    error_log('Datos recibidos: ' . print_r($data, true));
    error_log('Método HTTP: ' . $_SERVER['REQUEST_METHOD']);

    if (!empty($data)) {
        // Log para ver qué acción se está procesando
        error_log('Acción recibida: ' . ($data['action'] ?? 'no action'));

        switch ($data['action']) {
            case 'register':
                handleRegistration($data);
                break;

            case 'request_meeting':
            case 'request-meeting':
            case 'requestmeeting':
                handleMeetingRequest($data);
                break;

            case 'verificarpaciente':
                handleVerifyPatient($data);
                break;

            case 'getavailableslots':
                getAvailableSlots($data);
                break;

            case 'changephonenumber':
                handleChangePhoneNumber($data);
                break;

            case 'newupdatephonenumber':
                updatePhoneNumber($data);
                break;

            case 'block-slots':
            case 'blockslots':  // Agregar variante sin guion
            case 'block_slots': // Agregar variante con guion bajo
                error_log('Entrando en case block-slots');
                handleBlockSlots($data);
                break;

            default:
                sendResponse('error', 'Accion no soportada', ['action_received' => $data['action']], 400);
        }
    } else {
        sendResponse('error', 'Datos de entrada invalidos', [], 400);
    }
} else {
    sendResponse('error', 'Metodo no soportado', [], 405);
}

// Función para verificar si un paciente existe
function handleVerifyPatient($data)
{
    // Validar datos requeridos
    if (empty($data['tipoDocumento']) || empty($data['numeroDocumento']) || empty($data['telefono'])) {
        sendResponse('error', 'Faltan datos requeridos para la verificacion.', [], 400);
        return;
    }

    $fieldsArray = array(
        'tipo_documento_c' => $data['tipoDocumento'],
        'numero_documento_c' => $data['numeroDocumento']
    );

    try {
        $contactBean = BeanFactory::newBean('Contacts');
        $patient = $contactBean->retrieve_by_string_fields($fieldsArray);

        if ($patient) {
            // Normalizar el número de teléfono para la comparación
            $registeredPhone = preg_replace('/\D/', '', $patient->phone_mobile); // Eliminar caracteres no numéricos
            $inputPhone = preg_replace('/\D/', '', $data['telefono']); // Eliminar caracteres no numéricos

            // Verificar si el teléfono coincide
            if ($registeredPhone === $inputPhone) {
                sendResponse('ok', 'Paciente encontrado.', ['contact_id' => $patient->id]);
            } else {
                sendResponse('success', 'Número diferente al registrado.', ['contact_id' => $patient->id],);
            }
        } else {
            sendResponse('not_found', 'No existe el Usuario.');
        }
    } catch (Exception $e) {
        sendResponse('error', 'Error en la base de datos: ' . $e->getMessage(), [], 500);
    }
}

// Función para manejar el registro de usuario
function handleRegistration($data)
{
    // Validar datos requeridos
    if (empty($data['tipoDocumento']) || empty($data['numeroDocumento']) || empty($data['nombre'])) {
        sendResponse('error', 'Faltan datos requeridos para el registro.', [], 400);
        return;
    }

    try {
        // Verificar si el paciente ya existe
        $fieldsArray = array(
            'tipo_documento_c' => $data['tipoDocumento'],
            'numero_documento_c' => $data['numeroDocumento']
        );

        $contactBean = BeanFactory::newBean('Contacts');
        $existingPatient = $contactBean->retrieve_by_string_fields($fieldsArray);

        if ($existingPatient) {
            // Si existe, enviar respuesta indicando que ya está registrado
            sendResponse('error', 'El usuario ya existe.', ['contact_id' => $existingPatient->id], 409); // 409 Conflict
            return;
        }

        // Si no existe, proceder con el registro
        $contact = BeanFactory::newBean('Contacts');
        $contact->tipo_documento_c = $data['tipoDocumento'];
        $contact->numero_documento_c = $data['numeroDocumento'];
        $contact->first_name = $data['nombre'];
        $contact->last_name = $data['apellido'];
        $contact->email1 = $data['email'];
        $contact->phone_mobile = $data['telefono'];

        if ($contact->save()) {
            sendResponse('success', 'Contacto registrado exitosamente.', ['contact_id' => $contact->id]);
        } else {
            sendResponse('error', 'Error al registrar el contacto.', [], 500);
        }
    } catch (Exception $e) {
        sendResponse('error', 'Error en la base de datos: ' . $e->getMessage(), [], 500);
    }
}

// Función para verificar si el número de celular ya existe
function checkPhoneNumberExists($phone)
{
    $contactBean = BeanFactory::newBean('Contacts');
    $query = "contacts.phone_mobile = '{$phone}' AND contacts.deleted = 0";
    $contacts = $contactBean->get_list('', $query);

    return !empty($contacts['list']); // Retorna true si existe al menos un contacto
}

// Función para manejar la solicitud de una reunión
function handleMeetingRequest($data)
{
    if (empty($data['contact_id']) || empty($data['slot']) || !isset($data['windowNumber'])) {
        sendResponse('error', 'Faltan datos requeridos para solicitar la reunión.', [], 400);
        return;
    }

    try {
        // Validar reuniones existentes
        $existingMeeting = checkUserMeetings($data['contact_id']);
        if ($existingMeeting) {
            sendResponse(
                "not_available",
                "Su turno para esta semana ya fue programado para el paciente {$existingMeeting['patient_name']} con número {$existingMeeting['phone']}.\nFecha: " . $existingMeeting['date'],
                200
            );
            return;
        }

        // Validar disponibilidad del horario
        if (!isTimeSlotAvailable($data['slot'], $data['windowNumber'])) {
            sendResponse('error', 'El horario seleccionado no está disponible para esta ventanilla.', [], 400);
            return;
        }

        switch ($data['windowNumber']) {
            case '1':
                $assigned_user_id = '821c6818-e0cc-0212-8c79-6743f1d35a9d';
                $created_by = 'ventanilla1';
                break;

            case '2':
                $assigned_user_id = '922c15bf-d0ba-f282-3a07-676c455eb910';
                $created_by = 'ventanilla2';
                break;

            case '3':
                $assigned_user_id = '57687c15-6713-9bdd-fa6f-676c4604dab3';
                $created_by = 'ventanilla3';
                break;

            case '4':
                $assigned_user_id = '4a88dc0a-c080-e18d-5592-676c476fc9c3';
                $created_by = 'ventanilla4';
                break;
        }

        // Crear la reunión
        $meeting = BeanFactory::newBean('Meetings');
        $meeting->name = $data['motivo'];
        $meeting->date_start = date('Y-m-d H:i:s', strtotime($data['slot']));
        $meeting->date_end = date('Y-m-d H:i:s', strtotime($data['slot'] . ' +6 minutes'));
        $meeting->status = "Planned";
        $meeting->duration_minutes = 6;
        $meeting->parent_id = $data['contact_id'];
        $meeting->parent_type = 'Contacts';
        $meeting->assigned_user_id = $assigned_user_id;
        $meeting->created_by = $assigned_user_id;
        $meeting->window_number_c = $data['windowNumber'];

        if ($meeting->save()) {
            // Crear la relación en meetings_contacts directamente
            $rel_id = create_guid();
            $db = DBManagerFactory::getInstance();
            $query = "INSERT INTO meetings_contacts (id, meeting_id, contact_id, date_modified, deleted)
                      VALUES ('{$rel_id}', '{$meeting->id}', '{$data['contact_id']}', NOW(), 0)";
            $db->query($query);

            // Actualizar el último meeting date del contacto
            $updateContact = "UPDATE contacts
                            SET last_meeting_date = '{$meeting->date_start}'
                            WHERE id = '{$data['contact_id']}'";
            $db->query($updateContact);

            sendResponse('success', 'Reunión reservada exitosamente.', ['meeting_id' => $meeting->id]);
        } else {
            sendResponse('error', 'Error al reservar la reunión.', [], 500);
        }
    } catch (Exception $e) {
        sendResponse('error', 'Error en la base de datos: ' . $e->getMessage(), [], 500);
    }
}

// Función para verificar reuniones existentes
function checkUserMeetings($contact_id)
{
    // Obtener el inicio y fin de la semana actual
    $weekStart = date('Y-m-d 00:00:00', strtotime('monday this week'));
    $weekEnd = date('Y-m-d 23:59:59', strtotime('friday this week'));

    // Primero obtenemos el número de teléfono del contacto actual
    $contactBean = BeanFactory::newBean('Contacts');
    $contact = $contactBean->retrieve($contact_id);
    if (!$contact || empty($contact->phone_mobile)) {
        return null;
    }

    // Permitir múltiples turnos para el número especial
    if (trim($contact->phone_mobile) === '30000000') {
        return null;
    }

    // Buscar todos los contactos con el mismo número de teléfono
    $db = DBManagerFactory::getInstance();
    $phone = $db->quote($contact->phone_mobile);

    $query = "
        SELECT DISTINCT m.*, c.phone_mobile,
        CONCAT(c.first_name, ' ', IFNULL(c.last_name, '')) as patient_name
        FROM meetings m
        INNER JOIN meetings_contacts mc ON m.id = mc.meeting_id
        INNER JOIN contacts c ON mc.contact_id = c.id
        WHERE c.phone_mobile = '{$phone}'
        AND m.date_start >= '{$weekStart}'
        AND m.date_start <= '{$weekEnd}'
        AND m.status != 'Realizada'
        AND m.deleted = 0
        AND c.deleted = 0
        LIMIT 1";

    $result = $db->query($query);
    $row = $db->fetchByAssoc($result);

    if ($row) {
        return [
            'status' => 'booked',
            'date' => date('d/m/Y H:i', strtotime($row['date_start'])),
            'phone' => $row['phone_mobile'],
            'patient_name' => $row['patient_name']
        ];
    }

    return null; // Sin reuniones
}

function getAvailableSlots($data)
{
    $startDate = $data['startDate'] ?? null;
    $endDate = $data['endDate'] ?? null;

    if (!$startDate || !$endDate) {
        sendResponse('error', 'Fechas de inicio y fin requeridas.', [], 400);
        return;
    }

    try {
        $db = DBManagerFactory::getInstance();

        // Consulta SQL directa para obtener todas las reuniones
        $query = "SELECT m.*, u.user_name as assigned_user_name
                 FROM meetings m
                 LEFT JOIN users u ON m.assigned_user_id = u.id
                 WHERE m.date_start >= '{$startDate}'
                 AND m.date_start <= '{$endDate}'
                 AND m.status IN ('Planned', 'Blocked', 'Not Held')
                 AND m.deleted = 0";

        error_log('Query getAvailableSlots: ' . $query);
        $result = $db->query($query);

        // Inicializar array de slots ocupados
        $bookedSlots = [];
        while ($row = $db->fetchByAssoc($result)) {
            $timeKey = date('H:i', strtotime($row['date_start']));
            if (!isset($bookedSlots[$timeKey])) {
                $bookedSlots[$timeKey] = [];
            }

            // Log detallado de cada reunión encontrada
            error_log("Reunión encontrada - ID: {$row['id']}, Hora: $timeKey, Status: {$row['status']}, Assigned User: {$row['assigned_user_id']}, Assigned Name: {$row['assigned_user_name']}");

            $bookedSlots[$timeKey][] = [
                'assigned_user_id' => $row['assigned_user_id'],
                'assigned_user_name' => $row['assigned_user_name'],
                'status' => $row['status'],
                'window_number' => $row['window_number_c']
            ];
        }

        // Definir los usuarios de las ventanillas con sus nombres
        $ventanillas = [
            '1' => [
                'id' => '821c6818-e0cc-0212-8c79-6743f1d35a9d',
                'name' => 'Santamaria 1',
                'assigned_name' => 'ventanilla1'
            ],
            '2' => [
                'id' => '922c15bf-d0ba-f282-3a07-676c455eb910',
                'name' => 'Santamaria 2',
                'assigned_name' => 'ventanilla2'
            ],
            '3' => [
                'id' => '57687c15-6713-9bdd-fa6f-676c4604dab3',
                'name' => 'Santamaria 3',
                'assigned_name' => 'ventanilla3'
            ],
            '4' => [
                'id' => '4a88dc0a-c080-e18d-5592-676c476fc9c3',
                'name' => 'Santamaria 4',
                'assigned_name' => 'ventanilla4'
            ]
        ];

        $intervals = array_merge(
            generateTimeIntervals('08:00', '11:54', 6),
            generateTimeIntervals('14:00', '16:54', 6)
        );

        $availableSlots = [];
        foreach ($intervals as $time) {
            foreach ($ventanillas as $windowNumber => $ventanilla) {
                $slotStatus = 'available';
                $ventanillaName = null;

                if (isset($bookedSlots[$time])) {
                    foreach ($bookedSlots[$time] as $slot) {
                        // Verificar por ID, nombre asignado o número de ventanilla
                        if ($slot['assigned_user_id'] === $ventanilla['id'] ||
                            $slot['assigned_user_name'] === $ventanilla['assigned_name'] ||
                            $slot['window_number'] === $windowNumber) {

                            // Determinar el estado del slot
                            if ($slot['status'] === 'Blocked') {
                                $slotStatus = 'blocked';
                            } else if ($slot['status'] === 'Planned' || $slot['status'] === 'Not Held') {
                                $slotStatus = 'booked';
                            }
                            $ventanillaName = $ventanilla['name'];

                            // Log para debug del estado del slot
                            error_log("Slot procesado - Hora: $time, Ventanilla: $windowNumber, Status: $slotStatus, Assigned Name: {$slot['assigned_user_name']}");
                            break;
                        }
                    }
                }

                $availableSlots[] = [
                    'time' => $time,
                    'status' => $slotStatus,
                    'ventanilla' => $ventanillaName,
                    'windowNumber' => $windowNumber
                ];
            }
        }

        // Log final de los slots procesados
        error_log('Total de slots procesados: ' . count($availableSlots));

        sendResponse('success', 'Horarios disponibles obtenidos.', ['slots' => $availableSlots]);
    } catch (Exception $e) {
        error_log('Error en getAvailableSlots: ' . $e->getMessage());
        error_log('Stack trace: ' . $e->getTraceAsString());
        sendResponse('error', 'Ocurrió un error al obtener los horarios.', ['error' => $e->getMessage()], 500);
    }
}

function generateTimeIntervals($start, $end, $intervalMinutes)
{
    $times = [];
    $current = strtotime($start);
    $endTime = strtotime($end);

    // Incluir el tiempo final
    while ($current <= $endTime) {
        $times[] = date('H:i', $current);
        $current = strtotime("+$intervalMinutes minutes", $current);
    }

    return $times;
}

function isTimeSlotAvailable($selectedTime, $windowNumber)
{
    $meetingBean = BeanFactory::newBean('Meetings');

    // Obtener la fecha completa y la hora de inicio y fin del slot
    $startSlotTime = date('Y-m-d H:i:s', strtotime($selectedTime));
    $endSlotTime = date('Y-m-d H:i:s', strtotime($selectedTime . ' +6 minutes'));

    // Obtener el assigned_user_id según la ventanilla
    $assigned_user_id = getAssignedUserIdByWindow($windowNumber);

    if (!$assigned_user_id) {
         // Esto no debería pasar si windowNumber es válido, pero es una seguridad
        return false;
    }

    // Verificar si ya existe una cita (Planned, Blocked, Not Held) que se solape con el slot seleccionado
    $query = "meetings.date_start < '{$endSlotTime}'
              AND meetings.date_end > '{$startSlotTime}'
              AND meetings.deleted = 0
              AND meetings.assigned_user_id = '{$assigned_user_id}'
              AND meetings.status IN ('Planned', 'Blocked', 'Not Held')";

    error_log('Query isTimeSlotAvailable: ' . $query);

    $existingMeetings = $meetingBean->get_list('', $query);

    // Log para debug
    error_log('Número de reuniones existentes en el slot: ' . count($existingMeetings['list']));
    error_log('assigned_user_id para ventanilla ' . $windowNumber . ': ' . $assigned_user_id);

    // El slot está disponible si no hay reuniones existentes que se solapen con él y tengan un estado relevante
    return empty($existingMeetings['list']);
}

// Función para manejar la solicitud de cambio de número de celular
function handleChangePhoneNumber($data)
{
    $contactId = $data['contactId'];
    if (empty($contactId)) {
        sendResponse('error', 'Falta el ID del Contacto para cambiar el número de celular.', [], 400);
        return;
    }

    $contactBean = BeanFactory::newBean('Contacts');
    $patient = $contactBean->retrieve($contactId);

    if ($patient) {
        $email = $patient->email1;
        $verificationCode = generateVerificationCode();
        $contactBean->codigo_recuperacion_c = $verificationCode;
        $contactBean->save();

        sendResponse('success', 'Código generado exitosamente.', []);
    } else {
        sendResponse('not_found', 'No existe el usuario con el número de documento proporcionado.');
    }
}

// Función para generar un código de verificación
function generateVerificationCode()
{
    return rand(100000, 999999); // Genera un código de 6 dígitos
}

function updatePhoneNumber($data)
{
    try {
        // Validar que vengan todos los datos necesarios
        if (empty($data['contactId']) || empty($data['newPhone']) || empty($data['verificationCode'])) {
            sendResponse('success', 'Faltan datos requeridos para actualizar el número.', [], 400);
            return;
        }

        $contactBean = BeanFactory::newBean('Contacts');
        $contact = $contactBean->retrieve($data['contactId']);

        if (!$contact) {
            sendResponse('not_found', 'No existe el usuario con el ID proporcionado.', [], 404);
            return;
        }

        // Verificar si el código de verificación coincide con el almacenado
        if ($contact->codigo_recuperacion_c !== $data['verificationCode']) {
            sendResponse('success', 'Código de verificación incorrecto.', [], 300);
            return;
        }

        // Actualizar el número de teléfono
        $contact->phone_mobile = $data['newPhone'];
        // Limpiar el código de verificación después de usarlo
        $contact->codigo_recuperacion_c = '';

        if ($contact->save()) {
            sendResponse('success', 'Número de celular actualizado exitosamente.');
        } else {
            sendResponse('error', 'Error al actualizar el número de celular.', [], 500);
        }
    } catch (Exception $e) {
        sendResponse('error', 'Error en el servidor: ' . $e->getMessage(), [], 500);
    }
}

function sendResponse($status, $message, $data = [], $httpCode = 200)
{
    http_response_code($httpCode);
    echo json_encode([
        'status' => $status,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

function getUserIdByUsername($username)
{
    $userBean = BeanFactory::newBean('Users');
    $query = "users.user_name = '{$username}' AND users.deleted = 0";
    $users = $userBean->get_list('', $query);

    if (!empty($users['list'])) {
        $user = reset($users['list']);
        return $user->id;
    }
    return null;
}

function handleBlockSlots($data)
{
    // Validar que sea el usuario autorizado
    if (empty($data['contact_id']) || $data['contact_id'] !== 'a8a5e6d9-39f0-0f42-ea01-67b45a5544eb') {
        sendResponse('error', 'No autorizado para bloquear turnos', [], 403);
        return;
    }

    // Validar datos requeridos
    if (empty($data['date']) || empty($data['timeFrame']) || empty($data['windows'])) {
        sendResponse('error', 'Faltan datos requeridos para bloquear slots', [
            'required' => ['date', 'timeFrame', 'windows']
        ], 400);
        return;
    }

    try {
        $db = DBManagerFactory::getInstance();
        // Definir rangos de horarios según timeFrame
        $timeRanges = [
            'morning' => ['start' => '08:00:00', 'end' => '11:54:00'],
            'afternoon' => ['start' => '14:00:00', 'end' => '16:54:00'],
            'fullday' => ['start' => '08:00:00', 'end' => '16:54:00']
        ];

        if (!isset($timeRanges[$data['timeFrame']])) {
            sendResponse('error', 'Franja horaria no válida', [], 400);
            return;
        }

        $timeRange = $timeRanges[$data['timeFrame']];
        $targetDate = date('Y-m-d', strtotime($data['date']));

        // Validar que la fecha no sea pasada
        if (strtotime($targetDate) < strtotime(date('Y-m-d'))) {
            sendResponse('error', 'No se pueden bloquear fechas pasadas', [], 400);
            return;
        }

        // Para cada ventanilla seleccionada
        foreach ($data['windows'] as $windowNumber) {
            if (!in_array($windowNumber, [1, 2, 3, 4])) {
                continue; // Saltar ventanillas inválidas
            }

            $assigned_user_id = getAssignedUserIdByWindow($windowNumber);

            // Crear reuniones de bloqueo para cada intervalo de 6 minutos
            $startTime = strtotime($targetDate . ' ' . $timeRange['start']);
            $endTime = strtotime($targetDate . ' ' . $timeRange['end']);

            while ($startTime < $endTime) {
                $meeting = BeanFactory::newBean('Meetings');
                $meeting->name = 'Bloqueo de ventanilla ' . $windowNumber;
                $meeting->date_start = date('Y-m-d H:i:s', $startTime);
                $meeting->date_end = date('Y-m-d H:i:s', $startTime + 360); // +6 minutos
                $meeting->status = "Blocked";
                $meeting->duration_minutes = 6;
                $meeting->assigned_user_id = $assigned_user_id;
                $meeting->created_by = $assigned_user_id;
                $meeting->window_number_c = $windowNumber;
                $meeting->parent_type = 'Contacts';
                $meeting->parent_id = $data['contact_id'];

                if ($meeting->save()) {
                    // Crear la relación en meetings_contacts
                    $rel_id = create_guid();
                    $query = "INSERT INTO meetings_contacts (id, meeting_id, contact_id, date_modified, deleted)
                             VALUES ('{$rel_id}', '{$meeting->id}', '{$data['contact_id']}', NOW(), 0)";
                    $db->query($query);
                }

                $startTime += 360; // Avanzar 6 minutos
            }
        }

        sendResponse('success', 'Slots bloqueados exitosamente', [
            'date' => $targetDate,
            'timeFrame' => $data['timeFrame'],
            'windows' => $data['windows']
        ]);
    } catch (Exception $e) {
        error_log('Error al bloquear slots: ' . $e->getMessage());
        error_log('Stack trace: ' . $e->getTraceAsString());
        sendResponse('error', 'Error al bloquear slots: ' . $e->getMessage(), [], 500);
    }
}

function getAssignedUserIdByWindow($windowNumber)
{
    $windowUsers = [
        '1' => '821c6818-e0cc-0212-8c79-6743f1d35a9d',
        '2' => '922c15bf-d0ba-f282-3a07-676c455eb910',
        '3' => '57687c15-6713-9bdd-fa6f-676c4604dab3',
        '4' => '4a88dc0a-c080-e18d-5592-676c476fc9c3'
    ];

    return $windowUsers[$windowNumber] ?? null;
}