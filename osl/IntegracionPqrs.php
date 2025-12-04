<?php

if (!defined('sugarEntry') || !sugarEntry)
    die('Not A Valid Entry Point');

if (!isset($_REQUEST['action'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Acción no permitida"
    ]);
    die();
}

if ($_REQUEST['action'] == "registrarPQRS") {

    // Obtener los datos del request
    $data = json_decode(file_get_contents('php://input'), true);

    // Validar que el asunto no esté vacío
    if (empty($data['subject'])) {
        echo json_encode([
            "status" => "error",
            "message" => "El asunto es obligatorio para crear la PQR"
        ]);
        die();
    }

    //Estructuración de datos cliente
    $integracion = new IntegracionFormPQRS();
    $usuarioBean = BeanFactory::getBean('tb11_pacientes')->retrieve_by_string_fields(['numero_documento_c' => $data['document']]);


    $tiposDoc = [
        'CC' => 'cc',
        'CE' => 'ce',
        'PA' => 'pa',
        'TI' => 'ti',
        'RC' => 'rc',
        'MIS' => 'ms',
        'AS' => 'as',
        'CN' => 'cn',
        'PE' => 'pe',
        'PPT' => 'ppt',
        'NU' => 'nu',
        'NIT' => 'nit'
    ];

    $tipoCasos = [
        'Petición' => 'peticion',
        'Queja' => 'queja',
        'Reclamo' => 'reclamo',
        'Sugerencias' => 'sugerencia',
        'Felicitación' => 'felicitacion',
        'Solicitud' => 'solicitud'
    ];
    $tipoUsuarios = [
        'Usuario Particular' => 'particular',
        'Usuario EPS Sura' => 'epa_sura',
        'Usuario Pregadas' => 'reclamo',
        'Usuario Convenios empresariales' => 'sugerencia',
        'Usuario Regimen especial' => 'felicitacion',
        'Otro' => 'otro'
    ];
    $sedes = [
        'Sede Poblado' => 'clinica_poblado',
        'Sede Bolivariana' => 'clinica_bolivariana',
        'Sede Arrayanes' => 'clinica_arrayanes',
        'Sede Estación Niquía' => 'clinica_estacion_niquia',
        'Clínica - Aventura' => 'clinica_aventura',
        // opciones optica
        'P.C. El Tesoro' => 'optica_tesoro',
        'C.C Oviedo' => 'optica_oviedo',
        'C.C San Diego' => 'optica_san_diego',
        'CC Punto Clave' => 'optica_punto_clave',
        'C.C Premium Plaza' => 'optica_premium_plaza',
        'C.C Santafé' => 'optica_santa_fe',
        'Av. Poblado' => 'optica_poblado',
        'Suramericana' => 'optica_suramericana',
        'Bolivariana' => 'optica_bolivariana',
        'H. Pablo Tobón Uribe' => 'optica_h_pablo_tobon',
        'P.C Florida' => 'optica_florida',
        'P.C Florida 2' => 'optica_florida_2',
        'C.C Los Molinos' => 'optica_molinos',
        'C.C Arkadia' => 'optica_arkadia',
        'Av. Oriental' => 'optica_av_oriental',
        'Sucre' => 'optica_sucre',
        'C.C La Central' => 'optica_central',
        'Envigado 1' => 'optica_envigado_1',
        'Envigado 2' => 'optica_envigado_2',
        'C.C Viva Envigado' => 'optica_viva_envigado',
        'C.C Mayorca 1' => 'optica_mayorca_1',
        'C.C Mayorca 2' => 'optica_mayorca_2',
        'Itagüí 1' => 'optica_itagui_1',
        'C.C Plaza Arrayanes' => 'optica_arrayanes',
        'Bello centro' => 'optica_bello_centro',
        'C.C Puerta del Norte' => 'optica_puerta_norte',
        'C.C Estación Niquía' => 'optica_estacion_niquia',
        'C.C Parque Fabricato' => 'optica_fabricato',
        'Rionegro 1' => 'optica_rionegro_1',
        'Rionegro 2' => 'optica_rionegro_2',
        'C.C San Nicolás' => 'optica_san_nicolas',
        'C.C San Nicolás Nueva Etapa' => 'optica_san_nicolas_2',
        'C.C Nuestro Urabá' => 'optica_nuestro_uraba',
        'C.C Plaza del rio' => 'optica_plaza_rio',
        'C.C Gran Estación' => 'optica_gran_estacion',
        'C.C Nuestro Bogotá' => 'optica_nuestro_bogota',
        'C.C Andino' => 'optica_andino',
        'C.C Viva Tunja' => 'optica_viva_tunja',
    ];
    $motivos = [
        'Clínica - Atención inadecuada profesional' => 'clinica__atencion_inadecuada_profesional',
        'Clínica - Demora en asignación ayudas diagnósticas' => 'clinica__demora_asignacion_ayudas_diagnostica',
        'Clínica - Demora en asignación de citas especialistas' => 'clinica__demora_asignacion_citas_especialista',
        'Clínica - Demora en atención telefónica' => 'clinica__demora_atencion_telefonica',
        'Clínica - Demora en programación de cirugía' => 'clinica__demora_programacion_cirugia',
        'Clínica - Falla en los canales de comunicación call center' => 'clinica__falla_canales_comunicacion_call_cent',
        'Clínica - Información  brindada el usuario' => 'clinica__informacion_brindanda_al_usuario',
        'Clínica - Inconformidad infraestructura' => 'clinica__inconformidad_infraestructura',
        'Clínica - Asignación de citas' => 'clinica__asignacion_citas',
        'Clínica - Producto o procedimiento' => 'clinica__producto_procedimiento',
        'Clínica - Producto Garantía' => 'clinica__productgarantias',
        'Clínica - Porgramación de Cirugía' => 'clinica__programacion_cirugia',
        'Clínica - Inconformidad puntualidad y horarios' => 'clinica__informidad_puntualidad_horarios',
        'Clínica - Manejo clínico o diagnóstico' => 'clinica__manejo_clinico_diagnostico',
        'Clínica - presentación personal' => 'clinica__presentacion_personal',
        'Clínica - Canales de comunicación' => 'clinica_canales_comunicacion',
        'Clínica - Atención inadecuada funcionario' => 'clinica_atencion_inadecuada_funcionario',
        'Clínica - Inconformidad MIRES' => 'clinica__Inconformidad_mipres',
        'Clínica - Servicio y Atención ' => 'clinica_servicio_atencion',
        'Clínica - Otros' => 'clinica__otros',
        //Opciones para optica
        'Óptica - Adaptación o error en fórmula externa' => 'optica__adaptacion_error_formula_externa',
        'Óptica - Adaptación o error en fórmula interna' => 'optica_adaptacion_error_formula_interna',
        'Óptica - Inconformidad área administrativa' => 'optica_administrativa',
        'Óptica - Atención inadecuada asesora' => 'optica_atencion_inadecuada_asesora',
        'Óptica - Atención inadecuada profesional' => 'optica_atencion_inadecuada_profesional',
        'Óptica - Dificultad con lentes de contacto' => 'optica_dificultad_lentes_contacto',
        'Óptica - Dificultad con montura' => 'optica_dificultad_montura',
        'Óptica - Digitación errada de fórmula' => 'optica_digitacion_errada_formula',
        'Óptica - Fallas en canales de comunicación' => 'optica_fallas_canales_comunicacion',
        'Óptica - Fallas en proceso de lente oftálmico' => 'optica_fallas_proceslente_oftalmico',
        'Óptica - Falta de seguimiento Tienda Virtual' => 'optica_falta_seguimiebto_virtual',
        'Óptica - Falta de seguimiento en pedidos' => 'optica_falta_seguimientpedidos',
        'Óptica - Inconformidad devolución de dinero' => 'optica_inconformidad_devolucion_diner',
        'Óptica - Inconformidad en publicidad' => 'optica_inconformidad_publicidad',
        'Óptica - Inconformidad con la puntualidad y los horarios' => 'optica_inconformidad_puntualidad_horarios',
        'Óptica - Inconsistencias en medidas o centro óptico' => 'optica_inconsistencias_medidas_centroptic',
        'Óptica - Incumplimiento en tiempo de entrega óptica' => 'optica_incumplimienttiempd_entrega_optica',
        'Óptica - Incumplimiento en tiempo de entrega tienda virtual' => 'optica_incumplimienttiempentrega_tienda_virtu',
        'Óptica - Información errónea dada al usuario' => 'optica_informacion_erronea_usuario',
        'Óptica - Mala presentación personal' => 'optica_mala_presentacion_personal',
        'Óptica - Producto Garantía' => 'optica_productgarantias',
        'Óptica - Compra en Tienda Virtual' => 'optica_compra_tienda_virtual',
        'Óptica - Información suministrada' => 'optica_informacion_suministrada',
        'Óptica - Asignación de citas' => 'optica_asignacion_citas',
        'Óptica - Manejo Clínico o Diagnóstico' => 'optica_manejclinicdiagnostico',
        'Óptica - Servicios generales' => 'optica__servicios_generales',
        'Óptica - Otros' => 'optica_otros',
    ];

    // Asignación de variables, validación de valores
    $tipoDoc = isset($tiposDoc[$data['document_type']]) ? $tiposDoc[$data['document_type']] : '';
    $tipoCaso = isset($tipoCasos[$data["requirement_type"]]) ? $tipoCasos[$data["requirement_type"]] : '';
    $tipoUsuario = isset($tipoUsuarios[$data["user_type"]]) ? $tipoUsuarios[$data["user_type"]] : '';
    $sede = isset($sedes[$data["clinic_store"]]) ? $sedes[$data["clinic_store"]] : '';
    $motivo = isset($motivos[$data["reason"]]) ? $motivos[$data["reason"]] : '';

    // Crear el PQRS
    $pqrs = BeanFactory::newBean('tb11_PQRSF');
    $pqrs->subject = $data['subject'];
    $pqrs->organizacion = $data['organization'];
    $pqrs->sede = $sede;
    $pqrs->tipo_usuario = $tipoUsuario;
    $pqrs->firstname_c = $data['name'];
    $pqrs->lastname_c = $data['last_name'];
    $pqrs->correo_electronico = $data['email'];
    $pqrs->celular = $data['phone'];
    $pqrs->tipo_documento = $tipoDoc;
    $pqrs->numero_documento = $data['document'];
    $pqrs->topo_requerimiento = $tipoCaso;
    $pqrs->motivo = $motivo;
    $pqrs->name = $data['subject'];
    $pqrs->integracion_pqrs_c = "1";
    $pqrs->status = "Assigned";
    $pqrs->canal_ingreso_pqrsf = "pagina_web";
    $pqrs->tb11_pacientes_tb11_pqrsf_1tb11_pacientes_ida = $usuarioBean ? $usuarioBean->id : null;
    $pqrs->description = $data['description'];

    // Guardar la PQRS
    $pqrs->save();

    // Si existen archivos en base64 en el arreglo
    if (!empty($data['file'])) {
        foreach ($data['file'] as $index => $file_base64) {
            $file_mime_type = '';
            $file_extension = '';

            // Identificar el tipo de archivo basado en el prefijo base64
            if (strpos($file_base64, 'data:image/png;base64,') !== false) {
                $file_mime_type = 'image/png';
                $file_extension = '.png';
                $file_base64 = explode('base64,', $file_base64)[1];
            } elseif (strpos($file_base64, 'data:image/jpeg;base64,') !== false) {
                $file_mime_type = 'image/jpeg';
                $file_extension = '.jpeg';
                $file_base64 = explode('base64,', $file_base64)[1];
            } elseif (strpos($file_base64, 'data:application/pdf;base64,') !== false) {
                $file_mime_type = 'application/pdf';
                $file_extension = '.pdf';
                $file_base64 = explode('base64,', $file_base64)[1];
            } elseif (strpos($file_base64, 'data:application/msword;base64,') !== false) {
                $file_mime_type = 'application/msword';
                $file_extension = '.doc';
                $file_base64 = explode('base64,', $file_base64)[1];
            } elseif (strpos($file_base64, 'data:application/vnd.openxmlformats-officedocument.wordprocessingml.document;base64,') !== false) {
                $file_mime_type = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
                $file_extension = '.docx';
                $file_base64 = explode('base64,', $file_base64)[1];
            } elseif (strpos($file_base64, 'data:application/vnd.ms-excel;base64,') !== false) {
                $file_mime_type = 'application/vnd.ms-excel';
                $file_extension = '.xls';
                $file_base64 = explode('base64,', $file_base64)[1];
            } elseif (strpos($file_base64, 'data:application/vnd.openxmlformats-officedocument.spreadsheetml.sheet;base64,') !== false) {
                $file_mime_type = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
                $file_extension = '.xlsx';
                $file_base64 = explode('base64,', $file_base64)[1];
            } elseif (strpos($file_base64, 'data:text/plain;base64,') !== false) {
                $file_mime_type = 'text/plain';
                $file_extension = '.txt';
                $file_base64 = explode('base64,', $file_base64)[1];
            } elseif (strpos($file_base64, 'data:application/vnd.ms-powerpoint;base64,') !== false) {
                $file_mime_type = 'application/vnd.ms-powerpoint';
                $file_extension = '.ppt';
                $file_base64 = explode('base64,', $file_base64)[1];
            } elseif (strpos($file_base64, 'data:application/vnd.openxmlformats-officedocument.presentationml.presentation;base64,') !== false) {
                $file_mime_type = 'application/vnd.openxmlformats-officedocument.presentationml.presentation';
                $file_extension = '.pptx';
                $file_base64 = explode('base64,', $file_base64)[1];
            } elseif (strpos($file_base64, 'data:video/mp4;base64,') !== false) {
                $file_mime_type = 'video/mp4';
                $file_extension = '.mp4';
                $file_base64 = explode('base64,', $file_base64)[1];
            } else {
                echo json_encode([
                    "status" => "error",
                    "message" => "Formato de archivo no soportado en índice " . $index . ". Los formatos permitidos son: PNG, JPEG, PDF, DOC, DOCX, XLS, XLSX, TXT, PPT, PPTX y MP4"
                ]);
                die();
            }

            // Decodificar el archivo base64
            $decoded_file = base64_decode($file_base64);

            // Crear el archivo adjunto en el módulo Notes
            $note = BeanFactory::newBean('Notes');
            $note->name = 'Archivo adjunto PQR: ' . $data['subject'] . ' - Archivo ' . ($index + 1);
            $note->parent_type = 'tb11_PQRSF'; // Asegúrate de que 'tb11_PQRSF' sea el tipo correcto de módulo
            $note->parent_id = $pqrs->id; // Relacionar el archivo con el PQRS creado
            $note->file_mime_type = $file_mime_type;
            $note->filename = isset($data['file_name'][$index]) ? $data['file_name'][$index] : 'archivo_' . ($index + 1) . $file_extension; // Nombre del archivo
            $note->tb11_pqrsf_notes_1tb11_pqrsf_ida = $pqrs->id;

            // Verifica si se pudo decodificar correctamente
            if ($decoded_file !== false) {
                $note->file = $decoded_file; // Asignar el contenido decodificado del archivo
            } else {
                echo json_encode([
                    "status" => "error",
                    "message" => "Error al decodificar el archivo base64 en índice " . $index
                ]);
                die();
            }

            // Guardar la nota con el archivo adjunto
            $note->save();

            // Mover el archivo adjunto a su ubicación en el sistema
            if (!empty($note->id)) {
                $upload_file = new UploadFile('file');
                $upload_file->set_for_soap($note->filename, $decoded_file);
                $upload_file->final_move($note->id);
            }
        }
    }

    echo json_encode([
        "status" => "success",
        "message" => "PQR creada correctamente y archivos adjuntos guardados"
    ]);

    // Obtener el número de PQRS actualizado
    $pqrsActualizada = BeanFactory::getBean('tb11_PQRSF', $pqrs->id);
    $numeroPqrs = $pqrsActualizada->tb11_pqrsf_number;
    $nombrePqrs = $pqrsActualizada->name;
    $organizacion = $pqrsActualizada->motivo;



    // Verificar y relacionar con paciente (pasando la PQRS actualizada)
    checkAndRelatePqrsWithPaciente($pqrsActualizada);

    echo json_encode([
        "tb11_pqrsf_number" => $numeroPqrs,
        "pqrs_id" => $pqrs->id,
        "name" => $nombrePqrs,
        "motivo" => $organizacion
    ]);
}

function checkAndRelatePqrsWithPaciente($bean)
{
    $numeroDocumento = $bean->numero_documento;
    $tipoDocumento = $bean->tipo_documento;
    $usuarioPqrs = null;

    // Buscar en el módulo tb11_pacientes por número y tipo de documento
    $pacienteBean = BeanFactory::getBean('tb11_pacientes');
    $paciente = $pacienteBean->retrieve_by_string_fields([
        'numero_documento_c' => $numeroDocumento,
        'tipo_documento_c' => $tipoDocumento
    ]);

    // Si no encuentra paciente, entonces buscar o crear en tb11_usuariopqrsf
    if (!$paciente) {
        // Buscar en tb11_usuariopqrsf solo por número de documento
        $usuarioPqrsBean = BeanFactory::getBean('tb11_usuariopqrsf');
        $usuarioPqrs = $usuarioPqrsBean->retrieve_by_string_fields([
            'numero_documento_c' => $numeroDocumento
        ]);

        // Crear o actualizar usuario PQRSF
        if (!$usuarioPqrs) {
            $usuarioPqrs = BeanFactory::newBean('tb11_usuariopqrsf');
        }

        // Actualizar campos independientemente de si es nuevo o existente
        $usuarioPqrs->numero_documento_c = $numeroDocumento;
        $usuarioPqrs->email1 = $bean->correo_electronico;
        $usuarioPqrs->phone_mobile = $bean->celular;
        $usuarioPqrs->last_name = $bean->lastname_c;
        $usuarioPqrs->first_name = $bean->firstname_c;
        $usuarioPqrs->numero_pqrsf_c = $bean->tb11_pqrsf_number;
        $usuarioPqrs->description = $bean->motivo;
        $usuarioPqrs->department = $bean->name;
        $usuarioPqrs->save();

        // Relacionar PQRS con usuario PQRSF
        if ($usuarioPqrs) {
            // Asegurarnos de guardar primero el usuario PQRSF
            $usuarioPqrs->save();

            // Establecer la relación bidireccional
            if ($bean->load_relationship('tb11_usuariopqrsf_tb11_pqrsf_2')) {
                $bean->tb11_usuariopqrsf_tb11_pqrsf_2->add($usuarioPqrs->id);
            }

            // Establecer los campos de relación
            $bean->tb11_usuariopqrsf_tb11_pqrsf_2_name = $usuarioPqrs->name;
            $bean->tb11_usuariopqrsf_tb11_pqrsf_2tb11_usuariopqrsf_ida = $usuarioPqrs->id;

            // Forzar el guardado de la PQRS
            $bean->save();
        }
        $bean->es_usuario_c = 'asignar';
    } else {
        // Si encuentra paciente, establecer la relación
        if ($paciente->load_relationship('tb11_pqrsf_tb11_pacientes_1')) {
            $paciente->tb11_pqrsf_tb11_pacientes_1->add($bean->id);
            $bean->es_usuario_c = 'si';
        }

        // Actualizar el campo email_address del paciente encontrado
        $paciente->email_address = $bean->correo_electronico; // Asignar el email
        $paciente->email1 = $bean->correo_electronico; // Asignar el email
        error_log("verificando ciclo infinito", $paciente->email_address);
        $paciente->save(); // Guardar los cambios
    }

    // Guardar la PQRS con todas las relaciones establecidas
    $bean->save();
}

class IntegracionFormPQRS
{
    protected $base_uri = "https://osl.tenebit.co/Api/";
    protected $client_id = "90d30438-6a52-d111-5f60-66ba9e0cf3f0";
    protected $client_secret = "Tenebit1122*";

    public function procesarRegistro($data)
    {
        $dataBean = BeanFactory::newBean($data["modulo"]);

        if ($data["field_key"] != "") {
            $beanList = $dataBean->retrieve_by_string_fields(
                array(
                    $data["field_key"] => $data["fields"][$data["field_key"]],
                )
            );
        }

        if (isset($beanList->id)) {
            $dataBean = BeanFactory::getBean($data["modulo"], $beanList->id);
        }

        foreach ($data["fields"] as $key => $campo) {
            if ($campo != "") {
                $dataBean->{$key} = $campo;
            }
        }

        $dataBean->save();

        return $dataBean;
    }

    public function getTokenCRM()
    {

        $url = $this->base_uri . "access_token";

        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => '{
                "client_id": "90d30438-6a52-d111-5f60-66ba9e0cf3f0",
                "client_secret": "Tenebit1122*",
                "grant_type": "client_credentials"
            }',
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json'
            ),
        ));

        $response = curl_exec($curl);
        curl_close($curl);

        return json_decode($response, true)['access_token'];
    }

    public function uploadFile($file, $caso, $cliente)
    {
        $token = $this->getTokenCRM();

        try {
            $url = $this->base_uri . "V8/module";

            $header = array(
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json'
            );

            $payload = json_encode(
                array(
                    "data" => [
                        "type" => "Notes",
                        "attributes" => [
                            "name" => $file["name"],
                            "filename" => $file["name"],
                            "parent_type" => "tb11_PQRSF",
                            "parent_id" => $caso,
                            "contact_id" => $cliente,
                            "description" => "Archivo adjunto PQRS",
                            "filecontents" => base64_encode(file_get_contents($file["file"]))
                        ],
                    ]
                )
            );

            $curl = curl_init();

            curl_setopt_array($curl, array(
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => $header,
            ));

            $response = curl_exec($curl);
            curl_close($curl);

            return;
        } catch (Exception $e) {
            return "Error actualización doc";
        }
    }
}