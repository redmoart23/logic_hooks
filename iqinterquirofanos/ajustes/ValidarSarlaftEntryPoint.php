<?php
if (!defined('sugarEntry') || !sugarEntry) die('Not A Valid Entry Point');

class ValidarSarlaftEntryPoint
{
    public function run()
    {
        error_log("SARLAFT: === Inicio validación SARLAFT ===");

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo "ERROR: Invalid method";
            exit;
        }

        if (!isset($_POST['record'])) {
            echo "ERROR: No record received";
            exit;
        }

        $contact_id = $_POST['record'];
        error_log("SARLAFT: Contact ID = $contact_id");

        $contact = BeanFactory::getBean('Contacts', $contact_id);

        if (!$contact) {
            echo "ERROR: Contact not found";
            exit;
        }

        $documento  = $contact->numero_documento2_c;
        $tipo_doc   = $contact->tipo_documento_c;
        $full_name  = trim($contact->full_name);

        error_log("SARLAFT: Documento=$documento Tipo=$tipo_doc Nombre=$full_name");

        if (empty($documento)) {
            echo "ERROR: Contact has no document";
            exit;
        }

        // === MAPEO PROCURADURÍA ===
        $mapa_tipo = [
            'CC'  => 1,
            'CE'  => 5,
            'NIT' => 2,
            'PE'  => 0,
            'PPT' => 10,
        ];

        $tipo_procu = isset($mapa_tipo[$tipo_doc]) ? $mapa_tipo[$tipo_doc] : 1;

        // ================================================================
        // ================= CONSULTA SDS V4 ===============================
        // ================================================================
        error_log("SARLAFT: Consultando SDS v4...");
        $result_sds = $this->consultarListasRestrictivas($documento, $full_name);
        error_log("SARLAFT SDS result: " . substr($result_sds, 0, 300));

        // ================================================================
        // ================= CONSULTA PROCURADURÍA V4 ======================
        // ================================================================
        error_log("SARLAFT: Consultando Procuraduría v4...");
        $result_proc = $this->consultarProcuraduria($documento, $tipo_procu);
        error_log("SARLAFT PROC result: " . substr($result_proc, 0, 300));

        // ================================================================
        // ========== PROCESAR Y FORMATEAR RESPUESTA PROCURADURÍA ==========
        // ================================================================
        $proc_data = json_decode($result_proc, true);
        $proc_formatted = "";
        $coinc_proc = "";
        $short_response = "";

        if ($proc_data && is_array($proc_data)) {
            // Formatear JSON con indentación
            $proc_formatted = json_encode($proc_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            // Extraer campos específicos
            $coinc_proc = isset($proc_data['coinc']) ? $proc_data['coinc'] : '';
            $short_response = isset($proc_data['short_response']) ? $proc_data['short_response'] : '';

            error_log("SARLAFT: Procuraduría - coinc=$coinc_proc, short_response=$short_response");
        } else {
            // Si no es JSON válido, guardar la respuesta tal cual
            $proc_formatted = $result_proc;
        }

        // ================================================================
        // ========== PROCESAR Y FORMATEAR RESPUESTA SDS ===================
        // ================================================================
        $sds_formatted = "";
        $listas_encontradas = "";
        $delitos_asociados = "";
        $nivel_riesgo = "";

        if (!empty($result_sds)) {
            $sds_data = json_decode($result_sds, true);
            if ($sds_data && is_array($sds_data)) {
                $sds_formatted = json_encode($sds_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                // Extraer información de las listas encontradas
                $listas_unicas = [];
                $delitos_unicos = [];
                $niveles_riesgo = [];

                // API v4 devuelve un array directo, v3 devuelve objeto con 'resultados'
                $resultados_array = [];
                if (isset($sds_data['resultados']) && is_array($sds_data['resultados'])) {
                    // Formato v3: {"buscado": {...}, "resultados": [...]}
                    $resultados_array = $sds_data['resultados'];
                    error_log("SARLAFT: Formato v3 - Procesando " . count($resultados_array) . " resultados");
                } elseif (isset($sds_data[0]) && is_array($sds_data[0])) {
                    // Formato v4: [{...}, {...}] - array directo
                    $resultados_array = $sds_data;
                    error_log("SARLAFT: Formato v4 - Procesando " . count($resultados_array) . " resultados");
                } else {
                    error_log("SARLAFT: No se pudo determinar el formato de la respuesta");
                }

                foreach ($resultados_array as $resultado) {
                    // Extraer nombre de lista
                    if (isset($resultado['nombre_lista']) && !empty($resultado['nombre_lista'])) {
                        $listas_unicas[$resultado['nombre_lista']] = true;
                        error_log("SARLAFT: Lista encontrada: " . $resultado['nombre_lista']);
                    }

                    // Extraer delito asociado (puede venir en listDescription o directamente)
                    if (isset($resultado['listDescription']['delito_asociado']) && !empty($resultado['listDescription']['delito_asociado'])) {
                        $delitos_unicos[$resultado['listDescription']['delito_asociado']] = true;
                        error_log("SARLAFT: Delito encontrado: " . $resultado['listDescription']['delito_asociado']);
                    } elseif (isset($resultado['delito_asociado']) && !empty($resultado['delito_asociado'])) {
                        $delitos_unicos[$resultado['delito_asociado']] = true;
                        error_log("SARLAFT: Delito encontrado (directo): " . $resultado['delito_asociado']);
                    }

                    // Extraer nivel de riesgo
                    if (isset($resultado['nivel_riesgo']) && !empty($resultado['nivel_riesgo'])) {
                        $niveles_riesgo[$resultado['nivel_riesgo']] = true;
                        error_log("SARLAFT: Nivel riesgo encontrado: " . $resultado['nivel_riesgo']);
                    }
                }

                // Formatear listas encontradas con * y salto de línea
                if (!empty($listas_unicas)) {
                    $listas_encontradas = "* " . implode("\n* ", array_keys($listas_unicas));
                } else {
                    // Si no hay listas encontradas, poner "Sin reporte"
                    $listas_encontradas = "Sin reporte";
                }

                // Formatear delitos asociados
                if (!empty($delitos_unicos)) {
                    $delitos_asociados = implode(", ", array_keys($delitos_unicos));
                }

                // Formatear niveles de riesgo
                if (!empty($niveles_riesgo)) {
                    $nivel_riesgo = implode(", ", array_keys($niveles_riesgo));
                } else {
                    // Si no hay nivel de riesgo, poner "Ninguno"
                    $nivel_riesgo = "Ninguno";
                }

                error_log("SARLAFT: Listas encontradas = $listas_encontradas");
                error_log("SARLAFT: Delitos asociados = $delitos_asociados");
                error_log("SARLAFT: Nivel riesgo = $nivel_riesgo");
            } else {
                $sds_formatted = $result_sds;
            }
        }

        // ================================================================
        // =============== GUARDAR REGISTRO SARLAFT ========================
        // ================================================================
        $bean = BeanFactory::newBean('tb11_sarlaft');

        // PRIMER GUARDADO: Solo información básica (sin campos de riesgo)
        $bean->name = "Validación SARLAFT - {$full_name}";
        $bean->listas_restrictivas_control = $sds_formatted;
        $bean->procuraduria = $proc_formatted;
        $bean->coincidencia_procuraduria_c = $coinc_proc;
        $bean->respuesta_corta_procuraduria_c = $short_response;

        $bean->save();

        if (empty($bean->id)) {
            echo "ERROR: Could not save SARLAFT record";
            exit;
        }

        error_log("SARLAFT: Registro creado con ID=" . $bean->id);

        // CREAR RELACIÓN CON CONTACT
        if ($bean->load_relationship('tb11_sarlaft_contacts')) {
            $bean->tb11_sarlaft_contacts->add($contact_id);
            error_log("SARLAFT: Relación creada con Contact ID=" . $contact_id);
        }

        // SEGUNDO GUARDADO: Ahora agregar los campos de riesgo
        // Esto permite que los Logic Hooks tengan acceso a la relación
        $bean->listas_encontradas_c = $listas_encontradas;
        $bean->delitos_asociados_c = $delitos_asociados;
        $bean->nivel_riesgo_c = $nivel_riesgo;

        $bean->save();

        error_log("SARLAFT: Campos de riesgo actualizados - Nivel: $nivel_riesgo");

        echo "OK - Registro SARLAFT creado con ID: {$bean->id}";
        exit;
    }

    // ======================= SDS API V4 ==========================
    protected function consultarListasRestrictivas($documento, $nombre)
    {
        $usuario = 'ws.interquirofanos';
        $clave   = 'MgmEJrtKAn959';

        $url = "https://demos.stradata.com.co/api/v3/buscador";  // Cambiado a v4

        $payload = [
            "min"     => 90,
            "nom"     => $nombre,
            "id"      => $documento,
            "min_id"  => 100,
            "format"  => "json",
            "extra"   => 1  // Con v4 y JSON, extra=1 ya trae listDescription completo
        ];

        $json_payload = json_encode($payload);

        error_log("SDS → URL: $url");
        error_log("SDS → Payload: " . $json_payload);

        $ch = curl_init($url);

        // Enviar como JSON (igual que tu comando curl exitoso)
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $json_payload,
            CURLOPT_USERPWD => "$usuario:$clave",
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json"
            ],
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => false
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);

        error_log("SDS → HTTP Code: $httpCode");
        error_log("SDS → cURL Error: " . ($curlError ?: 'ninguno'));
        error_log("SDS → Response length: " . strlen($response));
        error_log("SDS → Response (first 500 chars): " . substr($response, 0, 500));

        curl_close($ch);

        return $response;
    }

    // ======================= PROCURADURÍA V4 ======================
    protected function consultarProcuraduria($documento, $tipo)
    {
        $usuario = 'ws.interquirofanos';
        $clave   = 'MgmEJrtKAn959';

        $url = "https://demos.stradata.com.co/api/v4/procuraduria";

        $query = http_build_query([
            "id"     => $documento,
            "tipo"   => $tipo,
            "format" => "json"
        ]);

        $ch = curl_init("$url?$query");

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERPWD => "$usuario:$clave",
        ]);

        $response = curl_exec($ch);
        curl_close($ch);

        return $response;
    }
}

$entry = new ValidarSarlaftEntryPoint();
$entry->run();