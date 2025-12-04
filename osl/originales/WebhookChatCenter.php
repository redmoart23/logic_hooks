<?php
if(!defined('sugarEntry') || !sugarEntry) die('Not A Valid Entry Point');

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


//Definición parametros
/*$servidor_autorizado = "";

if($_SERVER['SERVER_NAME'] != $servidor_autorizado)
    die("No autorizado");
*/

if(!isset($_REQUEST['action']))
    die("Acción no permitida");

if($_REQUEST['action'] == "registrarChat"){
    $data = json_decode(file_get_contents('php://input'), true);

    $integracion = new IntegracionChatCenter();

    $user = $integracion->getInfoUser($data);

    //if($user["assigned_user"] == "")
        //return;

    //Crear actualizar contacto
        if($user["assigned_user"] != ""){
        $data_user = $integracion->procesarRegistro($user);
        $user['parent_id'] = $data_user->id;
        }
        else{
        if($data['status'] == 'resolved')
        $integracion->procesarRegistro($user, "gestion");

        //$integracion->procesarRegistro($user, "gestion");
        return;
        }
        //if($user['assigned_user'] != "") {
            //$data_user = $integracion->procesarRegistro($user, "tb11_pacientes");
            //$user['parent_id'] = $data_user->id;
        //} else {
            // Crear registro en el módulo Calls si assigned_user está vacío
            //$integracion->procesarRegistro($user, "Calls");
        //}

    //Actualización contacto Chat
        if($user["assigned_user"] != ""){
        $integracion->updateContact($user);
        }else{
        if($data['status'] == 'resolved')
        $integracion->procesarRegistro($user, "gestion");
        //$integracion->procesarRegistro($user, "gestion");
        return;
        }

    //Crear gestion
    //if($data['event'] == 'conversation_status_changed' && $data['status'] == 'resolved')
    if($data['status'] == 'resolved')
        $integracion->procesarRegistro($user, "gestion");
}

class IntegracionChatCenter{

    private $configChat = [
        "url" => "https://chatcenter.tenebit.co/",
        "email" => "soporte@tenebit.com.co",
        "password" => "Tenebit2211*"
    ];

    //private $url_crm = "https://macier.tenebit.co/index.php?action=ajaxui#ajaxUILoc=index.php%3Fmodule%3DAccounts%26offset%3D1%26stamp%3D1703201832073265900%26return_module%3DAccounts%26action%3DDetailView%26record%3D";
    private $url_crm = "https://osl.tenebit.co/#/tb11_pacientes/record/";
    /******Arreglo parametros modulo y campos que se van a registrar
        array(
            "modulo" => "Nombre_modulo_CRM",
            "fields" => array(
                "nombre_campo_CRM" => array(
                    "nombreChat" => "nombre_campo_chat",
                    "list" => array("opcion_chat" = "opcion_CRM"), //opcional
                    "readonly" => true //opcional (campos que no se deben actualizar)
                )
            ),
            "field_key" => "nombre_campo_CRM" //Campo por el que se buscaran coincidencias en el CRM, dejar vacio si solo se van a crear registros
        )
    */

    private $fieldsContact = [
        "modulo" => "tb11_pacientes",
        "fields" => array(
            "phone_mobile" => array(
                "nombreChat" => "phone_number"
            ),
            "first_name" => array(
                "nombreChat" => "first_name"
            ),
            "last_name" => array(
                "nombreChat" => "last_name"
            ),
            "email1" => array(
                "nombreChat" => "email"
            ),
            "enlace_chat_c" => array(
                "nombreChat" => "url_conversacion"
            ),
            "tipo_paciente_c" => array(
                "nombreChat" => "tipo_usuario",
                "list" => array(
                    "Optica" => "optica",
                    "Clínica" => "clinica",
                    "Clínica y Óptica" => "clinica_optica"
                ),
            ),
            "tipo_documento_c" => array(
                "nombreChat" => "tipo_documento",
                "list" => array(
                    "CC" => "cc",
                    "CE" => "ce",
                    "PA" => "pa",
                    "TI" => "ti",
                    "RC" => "rc",
                    "MS" => "ms",
                    "AS" => "as",
                    "CN" => "cn",
                    "PE" => "pe",
                    "PPT" => "ppt",
                    "NU" => "nu",
                    "NIT" => "nit"
                ),
            ),
            "numero_documento_c" => array(
                "nombreChat" => "documento_de_identidad"
           ),
            "integracion_chat_center_c" => array(
                 "value" => "1",
            ),
            "assigned_user_id" => array(
                "nombreChat" => "assigned_user"
                //"readonly" => true
            ),
            "acepta_tratamiento_datos_c" => array(
            "value" => "si_acepta"
        ),
        ),
        "field_key" => "phone_mobile"
    ];
    //id_personal_c, id_personal
    /*private $fieldsGestion = [
        "modulo" => "Calls",
        "fields" => array(
            "nombre_gestion_c" => array(
                "nombreChat" => "asunto"
            ),
            "direction" => array(
                "value" => "Inbound"
            ),
            "status" => array(
                "value" => "Held"
            ),
            "assigned_user_id" => array(
                "nombreChat" => "assigned_user"
            ),
            "date_start" => array(
                "nombreChat" => "date_start"
                //"value" => date("Y-m-d H:i:s")
            ),
            //"date_entered" => array(
                //"nombreChat" => "date_start"
                //"value" => date("Y-m-d H:i:s")
            //),
            "date_modified" => array(
                "nombreChat" => "date_start"
                //"value" => date("Y-m-d H:i:s")
            ),
            "enlace_chat_c" => array(
                "nombreChat" => "url_conversacion"
            ),
            "celular_usuario_c" => array(
                "nombreChat" => "phone_number"
            ),
            "nombre_usuario_c" => array(
                "nombreChat" => "name"
            ),
            "correo_usuario_c" => array(
                "nombreChat" => "email"
            ),
            "parent_type" => array(
                "value" => "tb11_pacientes"
            ),
            "parent_id" => array(
                "nombreChat" => "parent_id"
            ),
            "tipificacion_c" => array(
                "nombreChat" => "tipificacion",
                "list" => array(
                    "Falla tecnica" => "falla_tecnica",
                    "Se asigna cita de primera vez" => "primera_vez",
                    "Se asigna cita de control" => "cita_control",
                    "Se deja paciente en lista de espera-  EPS" => "paciente_espera",
                    "Se asigna cita prioritaria" => "asigna_cita_prioritaria",
                    "Cancela cita" => "cancela_cita",
                    "Reprograma cita" => "reprograma_cita",
                    "Confirma cita" => "confirma_cita",
                    "Contactología SURA" => "contactologia_sura",
                    "Contactología Particular" => "contactologia_particular",
                    "Se programa cirugía" => "programa_cirugia",
                    "No contactado" => "no_contactado",
                    "Se deja mensaje con tercero" => "deja_mensaje_tercero",
                    "Número directo a buzón" => "numero_directo_buzon",
                    "Número equivocado" => "numero_equivocado",
                    "Se toma pedido" => "toma_pedido",
                    "PQRSF" => "pqrsf",
                    "Se asigna exámen diagnóstico" => "se_asigna_examen_diagnostico"
                    //"Cita de otorrinolaringología" => "cita_otorrinolaringologia",
                    //"Información recomendaciones" => "informacion_recomendaciones",
                    //"Información valor de cita y/o examen" => "informacion_valor_cita_examen",
                    //"Pendiente programación cirugía" => "pendiente_programacion_cirugia",
                    //"Información sobre programación de cirugia" => "informacion_sobre_programacion_cirugia",
                    //"Cotización medicamentos" => "cotizacion_medicamentos",
                    //"Se transfiere llamada /Chat" => "se_transfiere_llamada_chat",
                    //"IPS no capitada" => "ips_no_apitada",
                    //"Campaña Promocional" => "campana_promocional"
                ),
            ),

        ),
        "field_key" => ""
    ];*/
    private $fieldsGestion2 = [
        "modulo" => "tb11_Gestioneschat",
        "fields" => array(
            "nombre_gestion" => array(
                "nombreChat" => "asunto"
            ),
            // "direction" => array(
            //     "value" => "Inbound"
            // ),
            "estado" => array(
                "value" => "realizada"
            ),
            "assigned_user_id" => array(
                "nombreChat" => "assigned_user"
            ),

            //"description" => array(
                //"nombreChat" => "assigned_team"
            //),
            "etiqueta_chat_c" => array(
                "nombreChat" => "labels"
            ),
            "equipo_c" => array(
                "nombreChat" => "assigned_team",
                "list" => array(
                    "743" => "servicio_al_cliente",
                    "744" => "call_center",
                    "745" => "gestores_particulares",
                    "746" => "gestores_terapia_intravitrea",
                    "747" => "pacientes_internacionales",
                    "748" => "convenios institucionales",
                    "749" => "programacion_de_cirugia",
                    "750" => "gestion_lentes_premium",
                    "751" => "tienda_virtual",
                    "752" => "farmacia",
                    "974" => "atencion_sura",
                    "975" => "atencion_privilegio",
                    "976" => "optometria_sura",
                    "1040" => "sin_asignar",
                    "1337" => "audiologia",
                    "1338" => "ojo_seco"
                ),
            ),
            "fecha_inicio" => array(
                "nombreChat" => "date_start"
                //"value" => date("Y-m-d H:i:s")
            ),
            //"date_entered" => array(
                //"nombreChat" => "date_start"
                //"value" => date("Y-m-d H:i:s")
            //),
            "date_modified" => array(
                "nombreChat" => "date_start"
                //"value" => date("Y-m-d H:i:s")
            ),
            "enlace_chat" => array(
                "nombreChat" => "url_conversacion"
            ),
            "celular_usuario" => array(
                "nombreChat" => "phone_number"
            ),
            "nombre_usuario" => array(
                "nombreChat" => "name"
            ),
            "correo_usuario" => array(
                "nombreChat" => "email"
            ),
            "name" => array(
                "nombreChat" => "tipificacion"
            ),
            // "parent_type" => array(
            //     "value" => "tb11_pacientes"
            // ),
            // "parent_id" => array(
            //     "nombreChat" => "parent_id"
            // ),
            "tipo_usuario_c" => array(
                "nombreChat" => "tipo_usuario",
                "list" => array(
                    "Optica" => "optica",
                    "Clínica" => "clinica",
                    "Clínica y Óptica" => "clinica_optica"
                ),
            ),
            "tipificacion" => array(
                "nombreChat" => "tipificacion",
                "list" => array(
                    "Falla tecnica" => "falla_tecnica",
                    "Se asigna cita de primera vez" => "primera_vez",
                    "Se asigna cita de control" => "cita_control",
                    "Se deja paciente en lista de espera-  EPS" => "paciente_espera",
                    "Se asigna cita prioritaria" => "asigna_cita_prioritaria",
                    "Cancela cita" => "cancela_cita",
                    "Reprograma cita" => "reprograma_cita",
                    "Confirma cita" => "confirma_cita",
                    "Contactología SURA" => "contactologia_sura",
                    "Contactología Particular" => "contactologia_particular",
                    "Se programa cirugía" => "programa_cirugia",
                    "No contactado" => "no_contactado",
                    "Se deja mensaje con tercero" => "deja_mensaje_tercero",
                    "Número directo a buzón" => "numero_directo_buzon",
                    "Número equivocado" => "numero_equivocado",
                    "Se toma pedido" => "toma_pedido",
                    "PQRSF" => "PQRSF",
                    "Se asigna exámen diagnóstico" => "se_asigna_examen_diagnostico",
                    "Cita de otorrinolaringología" => "cita_otorrinolaringologia",
                    "Información recomendaciones" => "informacion_recomendaciones",
                    "Información valor de cita y/o examen" => "informacion_valor_cita_examen",
                    "Pendiente programación cirugía" => "pendiente_programacion_cirugia",
                    "Información sobre programación de cirugia" => "informacion_sobre_programacion_cirugia",
                    "Cotización medicamentos" => "cotizacion_medicamentos",
                    "Se transfiere llamada /Chat" => "se_transfiere_llamada_chat",
                    "IPS no capitada" => "ips_no_apitada",
                    "Campaña Promocional" => "campana_promocional"
                ),
            ),

        ),
        "field_key" => ""
    ];


    private $fieldsChatUser = [
        "atributos" => array(
           "id", "email", "name", "phone_number"
        ),
        "custom" => array(
                "tipo_usuario",
                "documento_de_identidad",
                "tipificacion",
                "tipo_documento",
                //  "celular_2",
                //  "id_rnc",
                //  "canal",
                //  "categora",
                //  "id_personal",
                //  "tipo",
                //  "cmo_se_enter_de_nosotros",
                //  "tipo_de_lead"
        ),
        "adicionales" => array()
   ];

   private $fieldsRelations = [
       /*0 => array(
        "modulo" => "Accounts",
        "condicion" => "accounts.name LIKE '/company_name/%' AND accounts_cstm.estado_c = 'Activo'",
        "campo_id_relacion" => "account_id"
       )*/
   ];

    public function getInfoUser($request){
        $user = array();

        $id_account = $request['messages'][0]['account_id'];

        $user['url_conversacion'] = "https://chatcenter.tenebit.co/app/accounts/{$id_account}/conversations/{$request['messages'][0]['conversation_id']}";
        $user['channel'] = str_replace("Channel::", "", $request['channel']);
        $user['labels'] = implode(",", $request['labels']);
        $user['assigned_user'] = $this->getUsuarioAsignado($id_account, $request['meta']['assignee']['id']);
        $user['date_start'] = date("Y-m-d H:i:s", $request['messages'][0]['created_at']);
        $user['assigned_team'] = $request['meta']['team']['id'];

        $user['id_account'] = $id_account;
                $user['id_contact'] = $request['contact_inbox']['contact_id'];

        $data = $request['meta']['sender'];

        foreach($this->fieldsChatUser["atributos"] as $campo){

            $user[$campo] = $data[$campo];

            if($campo == "name"){
                $pos = strripos(trim($data[$campo]), " ");
                if($pos !== false){
                    $user['first_name'] = substr(trim($data[$campo]), 0, $pos);
                    $user['last_name'] = trim(substr(trim($data[$campo]), $pos));
                }else{
                    $user['first_name'] = $data[$campo];
                    $user['last_name'] = $data[$campo];
                }
           }else if($campo == "phone_number"){
                //Para evitar la creación de duplicados en el CRM (3cx guarda los teléfonos sin el +)
                $user['phone_number'] = str_replace("+", "", $data[$campo]);
           }
        }

        foreach($this->fieldsChatUser["custom"] as $campo){
           $user[$campo] = $data['custom_attributes'][$campo];
        }

        foreach($this->fieldsChatUser["adicionales"] as $campo){
           $user[$campo] = $data['additional_attributes'][$campo];
        }

        //Otra información particular del cliente
        //if ($user["assigned_user"] != ""){
        $user['asunto'] = "Gestión chat {$user["name"]}";
        return $user;
        //}else {
        //$user['asunto'] = "Gestión chat";
        //return $user;
        //}
    }

    //Consultar información usuario asignado
    private function getUsuarioAsignado($id_account, $id_user_chat){
        $users = $this->getDataChat("getAgentes", $id_account);

        foreach($users as $user){
            if($user->id == $id_user_chat){
                $email_user = $user->email;
                break;
            }
        }

        $beanUser = $this->getDataCRM("Users", "email",  $email_user);

        return $beanUser->id;
    }

    //Función para actualizar datos contacto Chat
        function updateContact($data){

                //print_r($data);

                $token = $this->getToken();
                //$token = $this->configChat['token'];

                $url ="{$this->configChat['url']}api/v1/accounts/{$data['id_account']}/contacts/{$data['id_contact']}";

                $header = [
                        "Content-Type:application/json",
                        "api_access_token: {$token}"
                ];


                $json = [
                        "custom_attributes" => [
                                "enlace_crm" => $this->url_crm . $data['parent_id']
                                //"enlace_crm" => "holaaaaa"
                        ]
                ];

                $ch = curl_init();

                curl_setopt($ch,CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true );
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($json));

                $result = curl_exec($ch);
                curl_close($ch);

                return json_decode($result);
        }


    private function getToken(){
        $ch = curl_init();

        curl_setopt($ch,CURLOPT_URL, "{$this->configChat['url']}auth/sign_in");

        $payload = json_encode(
            array(
                "email"=> $this->configChat['email'],
                "password"=> $this->configChat['password'],
            )
        );

        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt( $ch, CURLOPT_POSTFIELDS, $payload );
        curl_setopt( $ch, CURLOPT_HTTPHEADER, array('Content-Type:application/json'));
        # Return response instead of printing.
        curl_setopt( $ch, CURLOPT_RETURNTRANSFER, true );

        $result = curl_exec($ch);
        curl_close($ch);

        $data = json_decode($result);

        return $data->data->access_token;
    }

    private function getDataChat($endpoint, $id_account){

        $token = $this->getToken();

        if($endpoint == "getAgentes"){
            $url ="{$this->configChat['url']}api/v1/accounts/{$id_account}/agents";
        }else{
            return false;
        }

        $ch = curl_init();

        curl_setopt($ch,CURLOPT_URL, $url);

        $header = array(
            "Content-Type:application/json",
            "api_access_token: {$token}"
        );

        curl_setopt( $ch, CURLOPT_HTTPHEADER, $header);
        # Return response instead of printing.
        curl_setopt( $ch, CURLOPT_RETURNTRANSFER, true );

        $result = curl_exec($ch);
        curl_close($ch);

        return json_decode($result);
    }

    private function getDataCRM($modulo, $field_key, $value){

        if($field_key == "email"){
            global $db;

            $query = "SELECT rel_email.bean_id
                    FROM email_addr_bean_rel rel_email
                    LEFT JOIN email_addresses email ON rel_email.email_address_id = email.id AND rel_email.deleted = 0
                    JOIN users ON users.id = rel_email.bean_id AND users.status = 'Active'
                    WHERE email.deleted = 0 AND rel_email.bean_module = '{$modulo}'
                    AND email.email_address = '{$value}' LIMIT 1";

            $result =$db->query($query);

            while($row = $db->fetchByAssoc($result)){
                return (object) array('id' => $row['bean_id']);
            }

            return;
        }

        $dataBean = BeanFactory::newBean($modulo);

        $beanList = $dataBean->retrieve_by_string_fields(
                        array($field_key => $value)
                    );

        if(isset($beanList->id)){
            $dataBean = BeanFactory::getBean($modulo, $beanList->id);
            return $dataBean;
        }

        return;
    }

    public function procesarRegistro($data, $type = ""){
        if($type == "gestion"){
            $fields = $this->fieldsGestion2;
        }else{
            $fields = $this->fieldsContact;
        }

        $modulo = $fields['modulo'];
        $field_key = $fields['field_key'];
        $fields = $fields['fields'];

        LoggerManager::getLogger()->info("*Procesando lead*");

        $dataBean = BeanFactory::newBean($modulo);

        // Buscar primero por tipo y número de documento
        if($modulo == "tb11_pacientes") {
            $beanList = $dataBean->retrieve_by_string_fields([
                'tipo_documento_c' => $data['tipo_documento'],
                'numero_documento_c' => $data['documento_de_identidad']
            ]);
        } else if($field_key != "") {
            //Buscamos si existe un registro en el CRM con la condición dada
            if($fields[$field_key]['nombreChat'] == "phone_number"){
                $tel_phone = substr($data["phone_number"], -10);
                $beanList = $dataBean->get_list(
                    "id", //Ordenar por
                    strtolower($modulo).".{$field_key} LIKE '%{$tel_phone}'", //Condición busqueda
                    0,
                    1 //Limite resultados
                );

                if(isset($beanList["list"][0]))
                    $beanList = $beanList["list"][0];
                else
                    $beanList = null;
            } else {
                $beanList = $dataBean->retrieve_by_string_fields(
                    array(
                        $field_key => $data[$fields[$field_key]['nombreChat']],
                    )
                );
            }
        }

        if(isset($beanList->id)){
            $dataBean = BeanFactory::getBean($modulo, $beanList->id);
            LoggerManager::getLogger()->info("*Actualizando registro existente*");
        } else {
            LoggerManager::getLogger()->info("*Creando nuevo registro*");
        }

        //Asociamos la nueva información al registro
        foreach($fields as $key => $field){
            $value = "";

            //Verificar si es un campo con valor por defecto
            if(isset($field['value']) && $field['value'] != ""){
                $value = $field['value'];
            }else{
                $nameFields = $field['nombreChat'];

                //Verificar si el valor de un campo esta compuesto por varios datos (Listas dependientes CRM)
                if(is_array($nameFields)){
                    foreach($nameFields as $nameField){
                        if(isset($data[$nameField]) && $data[$nameField] != ""){
                            if($value == "")
                                $value = $data[$nameField];
                            else
                                $value .= "_{$data[$nameField]}";
                        }
                    }
                }else if(isset($data[$nameFields])){
                    $value = $data[$nameFields];
                }
            }

            if($value == "")
                continue;

            //saltar campos que no se deben actualizar
            if(isset($field['readonly']) && $field['readonly'] === true && $dataBean->{$key} != "")
                continue;

            //Relacionamos los campos de lista con la opción equivalente en el CRM
            if(isset($field['list']) && $field['list'] != ""){
                $dataBean->{$key} = isset($field['list'][$value]) ? $field['list'][$value] : "";
            }else{
                $dataBean->{$key} = $value;
            }
        }

        //Creación de relaciones entre módulos
        foreach($this->fieldsRelations as $relacion){
            if($relacion['modulo'] != $modulo)
                continue;

            $campo = explode("/", $relacion['condicion'])[1];
            $dato = explode(" ", $data[$campo]);
            $param_condicion = "";

            foreach($dato as $valor){
                $param_condicion = "%{$valor}";
            }

            $condicion = str_replace("/{$campo}/", $param_condicion,$relacion['condicion']);
            $relacionBean = BeanFactory::newBean($relacion['modulo']);
            $beanRelation = $relacionBean->get_list(
                "id", //Ordenar por
                $condicion, //Condición busqueda
                0,
                1 //Limite resultados
            );

            $moduloR = strtolower($relacion['modulo']);
            $dataBean->load_relationship($moduloR);
            $ids_relacion = $dataBean->{$moduloR}->get();

            if(count($ids_relacion) == 0)
                $dataBean->{$moduloR}->add($beanRelation["list"][0]->id);
        }

        $dataBean->save();

        if(!isset($beanList->id)){
            echo "Prospecto Creado {$dataBean->id}";
        }else{
            echo "Prospecto actualizado {$dataBean->id}";
        }

        if($modulo == "Calls"){
            $rel_dataBean = BeanFactory::getBean("tb11_pacientes", $data['parent_id']);
            $rel_dataBean->load_relationship("calls");
            $rel_dataBean->calls->add($dataBean->id);
        }
        return $dataBean;
    }
}