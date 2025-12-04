<?php


$entry_point_registry['EncuestasTapxp'] = array(
    'file' => 'custom/EncuestasTapxp.php',
    'auth' => false,
);


// $query = "
// SELECT s.id, s.name, c.encuesta_json
// FROM tb11_sedes s
// LEFT JOIN tb11_sedes c ON s.id = c.id
// WHERE s.deleted = 0
// ";



$query = "
SELECT 
    t.id AS tap_id,
    t.name AS tap_name,
    ps.id AS punto_id,
    ps.name AS punto_name,
    ts.id AS tipo_servicio_id,
    ts.name AS tipo_servicio_name,
    tsc.encuesta_json
FROM tb11_taps t
LEFT JOIN tb11_puntos_servicio psc ON psc.tb11_taps_id = t.id
LEFT JOIN tb11_puntos_servicio ps ON ps.id = psc.id AND ps.deleted = 0
LEFT JOIN tb11_tipo_servicio ts ON ts.id = psc.tb11_tipo_servicio_id AND ts.deleted = 0
LEFT JOIN tb11_tipo_servicio tsc ON ts.id = tsc.id
WHERE t.id = '{$tap_id}' AND t.deleted = 0
";





<?php

global $db;
require_once 'modules/tb11_taps/tb11_taps.php';

date_default_timezone_set('America/Bogota');
header('Content-Type: application/json');
header("Access-Control-Allow-Methods: GET, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $tap_id = $_GET['tap_id'] ?? null;

    if (!$tap_id) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Parámetro tap_id es requerido'
        ]);
        exit();
    }

    try {
        $db = DBManagerFactory::getInstance();

        // Consulta corregida con la estructura de relaciones correcta
        $query = "
            SELECT 
                t.id AS tap_id,
                t.name AS tap_name,
                ps.id AS punto_id,
                ps.name AS punto_name,
                ts.id AS tipo_servicio_id,
                ts.name AS tipo_servicio_name,
                ts.encuesta_json
            FROM tb11_taps t
            LEFT JOIN tb11_puntos_servicio ps ON ps.tb11_taps_id = t.id AND ps.deleted = 0
            LEFT JOIN tb11_tipo_servicio ts ON ts.id = ps.tb11_tipo_servicio_id AND ts.deleted = 0
            WHERE t.id = '11250ce2-8d81-ad40-df8e-68668f4fe687' AND t.deleted = 0
        ";

        $result = $db->query($query);
        $data = [];

        // Verificar si hay resultados
        if (!$result) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Error en la consulta SQL'
            ]);
            exit();
        }

        $found_records = false;
        while ($row = $db->fetchByAssoc($result)) {
            $found_records = true;
            
            $rawEncuesta = $row['encuesta_json'] ?? '';
            $arrAtributos = null;

            // Procesar JSON solo si existe
            if (!empty($rawEncuesta)) {
                // Limpiar el JSON
                $json_string = str_replace('&quot;', '"', $rawEncuesta);
                $json_string = str_replace('\"', '"', $json_string);
                
                // Decodificar JSON
                $arrAtributos = json_decode($json_string, true);
                
                // Verificar si la decodificación fue exitosa
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $arrAtributos = null;
                }
            }

            $data[] = [
                'tap_id' => $row['tap_id'],
                'tap_name' => $row['tap_name'],
                'punto_servicio_id' => $row['punto_id'],
                'punto_servicio_name' => $row['punto_name'],
                'tipo_servicio_id' => $row['tipo_servicio_id'],
                'tipo_servicio_name' => $row['tipo_servicio_name'],
                'encuesta' => $arrAtributos
            ];
        }

        // Si no se encontraron registros, verificar si el TAP existe
        if (!$found_records) {
            $tap_check_query = "SELECT id, name FROM tb11_taps WHERE id = '{$tap_id}' AND deleted = 0";
            $tap_result = $db->query($tap_check_query);
            
            if ($db->fetchByAssoc($tap_result)) {
                // El TAP existe pero no tiene puntos de servicio asociados
                echo json_encode([
                    'status' => 'success',
                    'data' => [],
                    'message' => 'TAP encontrado pero sin puntos de servicio asociados'
                ]);
            } else {
                // El TAP no existe
                echo json_encode([
                    'status' => 'error',
                    'message' => 'TAP no encontrado'
                ]);
            }
        } else {
            echo json_encode([
                'status' => 'success',
                'data' => $data
            ]);
        }

    } catch (Exception $e) {
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'Método no permitido'
    ]);
}


<?php

global $db;
require_once 'modules/tb11_taps/tb11_taps.php';

date_default_timezone_set('America/Bogota');
header('Content-Type: application/json');
header("Access-Control-Allow-Methods: GET, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $tap_id = $_GET['tap_id'] ?? null;

    if (!$tap_id) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Parámetro tap_id es requerido'
        ]);
        exit();
    }

    try {
        $db = DBManagerFactory::getInstance();

        $query = "
            SELECT 
                t.id AS tap_id,
                t.name AS tap_name,
                ps.id AS punto_id,
                ps.name AS punto_name,
                ts.id AS tipo_servicio_id,
                ts.name AS tipo_servicio_name,
                tsc.encuesta_json
            FROM tb11_taps t
            LEFT JOIN tb11_puntos_servicio psc ON psc.tb11_taps_id = t.id
            LEFT JOIN tb11_puntos_servicio ps ON ps.id = psc.id AND ps.deleted = 0
            LEFT JOIN tb11_tipo_servicio ts ON ts.id = psc.tb11_tipo_servicio_id AND ts.deleted = 0
            LEFT JOIN tb11_tipo_servicio tsc ON ts.id = tsc.id
            WHERE t.id = '{$tap_id}' AND t.deleted = 0
        ";

        $result = $db->query($query);
        $data = [];

        while ($row = $db->fetchByAssoc($result)) {
            $rawEncuesta = $row['encuesta_json'] ?? '';

            $json_string = str_replace('&quot;', '"', $rawEncuesta);
            $json_string = str_replace('\"', '"', $json_string);
            $arrAtributos = json_decode($json_string, true);

            $data[] = [
                'tap_id' => $row['tap_id'],
                'tap_name' => $row['tap_name'],
                'punto_servicio_id' => $row['punto_id'],
                'punto_servicio_name' => $row['punto_name'],
                'tipo_servicio_id' => $row['tipo_servicio_id'],
                'tipo_servicio_name' => $row['tipo_servicio_name'],
                'encuesta' => $arrAtributos
            ];
        }

        echo json_encode([
            'status' => 'success',
            'data' => $data
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
}