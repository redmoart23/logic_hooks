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
                ts.encuesta_json
            FROM tb11_taps t
            INNER JOIN tb11_puntos_servicio_tb11_taps_c rel1
                ON rel1.tb11_puntos_servicio_tb11_tapstb11_taps_idb = t.id
                AND rel1.deleted = 0
            INNER JOIN tb11_puntos_servicio ps
                ON ps.id = rel1.tb11_puntos_servicio_tb11_tapstb11_puntos_servicio_ida
                AND ps.deleted = 0
            INNER JOIN tb11_tipo_servicio_tb11_puntos_servicio_c rel2
                ON rel2.tb11_tipo_servicio_tb11_puntos_serviciotb11_puntos_servicio_idb = ps.id
                AND rel2.deleted = 0
            INNER JOIN tb11_tipo_servicio ts
                ON ts.id = rel2.tb11_tipo_servicio_tb11_puntos_serviciotb11_tipo_servicio_ida
                AND ts.deleted = 0
            WHERE t.id = '{$tap_id}'
                AND t.deleted = 0
        ";

        $result = $db->query($query);
        $data = [];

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

            if (!empty($rawEncuesta)) {
                $json_string = str_replace('&quot;', '"', $rawEncuesta);
                $json_string = str_replace('\"', '"', $json_string);
                $arrAtributos = json_decode($json_string, true);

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

        if (!$found_records) {
            $tap_check_query = "SELECT id, name FROM tb11_taps WHERE id = '{$tap_id}' AND deleted = 0";
            $tap_result = $db->query($tap_check_query);

            if ($db->fetchByAssoc($tap_result)) {
                echo json_encode([
                    'status' => 'success',
                    'data' => [],
                    'message' => 'TAP encontrado pero sin puntos de servicio asociados'
                ]);
            } else {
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
 