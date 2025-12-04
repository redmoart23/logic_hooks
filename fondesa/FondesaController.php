<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use GuzzleHttp\Client;
use Exception;
use Illuminate\Support\Facades\DB;

// require_once(__DIR__ . '/services/ApplicationWS.php');
// require_once(__DIR__ . '/services/EmailMarketingWS.php');

class FondesaController extends Controller
{
    //CRM Variables
    protected $base_uri;
    protected $client_id;
    protected $client_password;
    protected $horatoken;
    protected $token;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(){
        $this->base_uri = env('CRM_URI');
        $this->client_id = env('CRM_USER_ID');
        $this->client_password = env('CRM_PASSWORD');
        $this->horatoken = CarbonImmutable::now();
    }

    public function loginOAuth()
    {
        $expira = $this->horatoken->addMinutes(10);
        $ahora = new Carbon();
        $diff = $expira->lessThan($ahora);
        if ($this->token == null  || $diff) {
            $this->horatoken = CarbonImmutable::now();
            $clientAuth = new \GuzzleHttp\Client(['base_uri' => $this->base_uri]);
            $responseAuth = $clientAuth->request('POST', 'access_token', [
                'json' => [
                'grant_type' => 'client_credentials',
                'client_id' => $this->client_id,
                'client_secret' => $this->client_password
                ],
                'headers' => [
                'Content-type' => 'application/vnd.api+json',
                'Accept'     => 'application/vnd.api+json'
                ]
            ]);
            $payloadAuth = json_decode($responseAuth->getBody()->getContents());
            $this->token = $payloadAuth->access_token;
            return $this->token;
        } else {
            return $this->token;
        }
    }

    public function integracionVBout(Request $request){
        $fechaInicioProceso = (Carbon::now());
        Log::info("Inicio proceso creación Caso - Fecha de incio: " . $fechaInicioProceso->toDateTimeString());

        $api_key = '2111070562035400241204563';

        $fecha_limite = $request->input('date');

        $client = new \GuzzleHttp\Client([
            //'headers' => $headers
        ]);

        $fechaInicioSolicitudListasVBout = (Carbon::now());
        Log::info("Inicio consulta listas VBout - Fecha de incio: " . $fechaInicioSolicitudListasVBout->toDateTimeString());

        $result = $client->request('GET', "https://api.vbout.com/1/emailmarketing/getlists.json?key={$api_key}");

        $lists = json_decode($result->getBody()->getContents(), true)['response']['data']['lists']['items'];
        $fechaFinSolicitudListasVBout = (Carbon::now());
        $diff = $fechaInicioSolicitudListasVBout->diff($fechaFinSolicitudListasVBout);
        Log::info("Fin consulta listas VBout - Tiempo de ejecución: " . $diff->h . " horas " . $diff->i . " minutos " . $diff->s . " segundos");

        $contactos = [];

        foreach($lists as $list){
            if($list['id'] == ""){
                continue;
            }

            /*foreach($list['fields'] as $key => $fields){
                $campos[$key] = $fields;
                echo "$key : $fields<br>";
            }

            echo (isset($contact['email']) == 1)?$contact['email']:"";
            echo ":";
            echo (isset($contact['id']) == 1)?$contact['id']:"";
            echo ":{$list['id']}:{$list['creation_date']}:{$contact['registration_date']}<br>";

            continue;*/
            $fechaInicioSolicitudContactosVBout = (Carbon::now());
            Log::info("Inicio consulta contactos VBout - Fecha de incio: " . $fechaInicioSolicitudContactosVBout->toDateTimeString());

            $result = $client->request('GET', "https://api.vbout.com/1/emailmarketing/getcontacts.json?key={$api_key}&listid={$list['id']}");
            $contacts = json_decode($result->getBody()->getContents(), true)['response']['data']['contacts']['items'];
            $fechaFinSolicitudContactosVBout = (Carbon::now());
            $diff = $fechaInicioSolicitudContactosVBout->diff($fechaFinSolicitudContactosVBout);
            Log::info("Fin consulta contactos VBout - Tiempo de ejecución: " . $diff->h . " horas " . $diff->i . " minutos " . $diff->s . " segundos");

            foreach($contacts as $contact){

                /**Códigos campos**
                 * 223186:Nombres
                 * 223187:Apellidos
                 * 223189:Teléfono
                 * 223199:Sexo
                 * 223198:Fecha nacimiento
                 */

                $email = (isset($contact['email']) == 1)?$contact['email']:"";

                if($email == "")
                    continue;

                $nombre = $this->ObtenerCampoVBout('223187', $list, $contact);
                $primer_apellido = explode(" ", $nombre)[0];
                $segundo_apellido = str_replace($primer_apellido, "", $nombre);

                $telefono = $this->ObtenerCampoVBout('223189', $list, $contact);
                $telefono = str_replace("-", "", explode(" ", $telefono)[0]);

                $contacto = ['account_type' => 'Prospecto',
                            'etapa_prospecto_c' => 'Prospecto_Seguimiento_Lead',
                            'nombre_c' => $this->ObtenerCampoVBout('223186', $list, $contact),
                            'primer_apellido_c' => $primer_apellido,
                            'segundo_apellido_c' => $segundo_apellido,
                            'tipo_de_identificacion_c' => '',
                            'apodo_c' => '',
                            'fecha_de_nacimiento_c' => $this->ObtenerCampoVBout('223198', $list, $contact),
                            'sexo_c' => $this->ObtenerCampoVBout('223199', $list, $contact),
                            'estado_civil_c' => '',
                            'nacionalidad_c' => '',
                            'phone_alternate' => $telefono,
                            'celular_2_c' => "",
                            'phone_fax' => "",
                            'email1' => $email,
                            'tipo_de_red_social_c' => '',
                            'id_promocion_c' => $list['id'],
                            'promocion_c' => $list['name']
                ];

                //array_push($contactos, $contacto);

                $idRegistro = $this->existeRegistro($email, $telefono);

                if($idRegistro != ""){
                    $this->ActualizarRegistroCRM("Accounts", $contacto, $idRegistro);
                }else{
                    $this->CrearRegistroCRM("Accounts", $contacto);
                }

                print_r($contacto);
                exit();
            }
            //exit();
        }
        $fechaFinProceso = (Carbon::now());
        $diff = $fechaInicioProceso->diff($fechaFinProceso);
        Log::info("Fin integración VBout - Tiempo de ejecución: " . $diff->h . " horas " . $diff->i . " minutos " . $diff->s . " segundos");
        //print_r($contactos);
    }

    public function ObtenerCampoVBout($campo, $lista, $contacto){
        if(isset($lista['fields'][$campo]) == 1){
            if(isset($contacto[$lista['fields'][$campo]]) == 1){
                return $contacto[$lista['fields'][$campo]];
            }
        }
        return "";
    }

    public function depurarTelefono($telefono, $tipo = 'telefono'){
        if($telefono == "")
            return "";

        $telefono = str_replace(array('(',')','-','.','_',' '), "", $telefono);

        if($tipo == 'celular')
            $telefono = "1{$telefono}";

        return $telefono;
    }

    public function existeRegistro($email, $telefono, $numeroDocumento = "", $tipoDocumento = ""){
        if($numeroDocumento != ""){
            $mysql = "SELECT id_c FROM accounts_cstm WHERE accounts_cstm.numero_de_identificacion_c = '{$numeroDocumento}'";

            $result = DB::select($mysql);

            if(count($result) > 0)
                return $result[0]->id_c;
            else
                return "";
        }

        $parametros = "";

        if($email != ""){
            $parametros = "email_addr_bean_rel.deleted = 0 AND email_addresses.email_address = '{$email}'";
        }

        if($email != "" && $telefono != "")
            $parametros .= " OR ";

        if($telefono != "")
            $parametros .= "accounts.phone_alternate = '{$telefono}'";

        $joinAccountsCstm = "";
        if($tipoDocumento != "" || $numeroDocumento != ""){
            if($parametros != "")
                $parametros .= " OR ";

            $parametros .= "(";

            if($tipoDocumento != "")
                $parametros .= "accounts_cstm.tipo_de_identificacion_c = '{$tipoDocumento}'";

            if($tipoDocumento != "" && $numeroDocumento != ""){
                $parametros .= " AND ";
            }

            if($numeroDocumento != ""){
                $parametros .= "accounts_cstm.numero_de_identificacion_c = '{$numeroDocumento}'";
            }

            $parametros .= ")";
            $joinAccountsCstm = " LEFT JOIN accounts_cstm ON accounts.id = accounts_cstm.id_c ";
        }

        $mysql = "SELECT accounts.id id_account
                    FROM accounts LEFT JOIN email_addr_bean_rel ON accounts.id = email_addr_bean_rel.bean_id
                    LEFT JOIN email_addresses ON email_addresses.id = email_addr_bean_rel.email_address_id
                    {$joinAccountsCstm}
                    WHERE (email_addr_bean_rel.bean_module = 'Accounts' OR email_addr_bean_rel.bean_module IS NULL)
                        AND accounts.deleted = 0
                        AND ({$parametros})
                    ORDER BY accounts.date_modified DESC
                    LIMIT 1";

        $result = DB::select($mysql);

        if(count($result) == 0)
            return "";
        else
            return $result[0]->id_account;
    }

    public function CalculaFechas(Request $request){
        date_default_timezone_set("America/Bogota");
        if ($request['fechaInicio']) {
            $fechaInicio = $request['fechaInicio'];
        } else {
            $fechaInicio = date('Y-m-d', strtotime('-1 day'));
        }
        Log::debug("Verificación de fecha inicio: " . $fechaInicio);
        if ($request['fechaFin']) {
            $fechaFin = $request['fechaFin'];
        } else {
            $fechaFin = date("Y-m-d");
        }
        Log::debug("Verificación de fecha fin: " . $fechaFin);
        $fechas = [
            'fechaInicio' => $fechaInicio,
            'fechaFin' => $fechaFin
        ];
        return $fechas;
    }

    public function obtenerDirecciones($idRegistroCliente){
        $mysql = "SELECT direcciones_c
                    FROM accounts_cstm
                    WHERE id_c = '{$idRegistroCliente}'";

        $result = DB::select($mysql);

        if(count($result) == 0)
            return "";
        else
            return $result[0]->direcciones_c;
    }

    public function agregarDireccion($idRegistroCliente, $direccion, $integracion){
        $direcciones = $this->obtenerDirecciones($idRegistroCliente);
        if(strpos($direcciones, $direccion) === false){
            $hoy = date('Y-m-d');
            return "{$direcciones}
                    {$hoy}:{$integracion}:{$direccion};";
        }else{
            return $direccion;
        }
    }

    public function limpiarCamposRegistro($registro){
        foreach($registro as $campo => $valor){
            if($valor == "" OR $valor == null)
                continue;

            $registroDepurado[$campo] = $valor;
        }

        return $registroDepurado;
    }

    public function IntegracionChatbot(Request $request){
        $fechaInicioProceso = (Carbon::now());
        Log::info("Inicio integración ChatBot - Fecha de incio: " . $fechaInicioProceso->toDateTimeString());
        Log::debug($request);
        try {
            $tokenRecibido = $request["token"];

            $token = env('TOKEN_FONDESA');

            if( $token == $tokenRecibido ){
                switch ($request["flujo"]) {
                    case 'inicio':
                        $idCliente = $this->CrearClienteChatbot($request);
                        if($idCliente == null){
                            $response = [
                                "error" => "Error al crear el registro"
                            ];
                        }
                        else{
                            $response = [
                                "id_cliente" => $idCliente
                            ];
                        }
                        break;
                    case 'Programa Profe':
                    case 'Credito Educativo':
                        $idCliente = $this->CrearClienteChatbot($request);
                        $idSolicitudCredito = $this->CrearSolicitudCreditoChatbot($request, $idCliente);
                        if($idCliente == null || $idSolicitudCredito == null){
                            $response = [
                                "error" => "Error al crear el registro"
                            ];
                        }
                        else{
                            $response = [
                                "id_cliente" => $idCliente,
                                "id_solicitud_credito" => $idSolicitudCredito
                            ];
                        }
                        break;
                    case 'Calculo cuota':
                        $idCliente = $this->CrearClienteChatbot($request);
                        if($idCliente == null){
                            $response = [
                                "error" => "Error al crear el registro"
                            ];
                        }
                        else{
                            $response = [
                                "id_cliente" => $idCliente
                            ];
                        }
                        break;
                    case 'Servicio al cliente':
                        $idCliente = $this->CrearClienteChatbot($request);
                        $idPQRS = $this->CrearPQRSChatbot($request, $idCliente);
                        if($idCliente == null || $idPQRS == null){
                            $response = [
                                "error" => "Error al crear el registro"
                            ];
                        }
                        else{
                            $response = [
                                "id_cliente" => $idCliente,
                                "id_servicio_cliente" => $idPQRS
                            ];
                        }
                        break;
                    default:
                        Log::info("Flujo de petición no definido");
                        $response = [
                            "error" => "Flujo no definido"
                        ];
                        break;
                }
            }
        } catch (\Throwable $th) {
            Log::alert("Error al procesar registros CRM - Fondesa: " . $th->getMessage());

            $response = [
                "error" => "Error de conexión. " . $th->getMessage()
            ];
        }
        $fechaFinProceso = (Carbon::now());
        $diff = $fechaInicioProceso->diff($fechaFinProceso);
        Log::info("Fin integración ChatBot - Tiempo de ejecución: " . $diff->h . " horas " . $diff->i . " minutos " . $diff->s . " segundos");

        return json_encode($response, true);
    }

    public function CrearClienteChatbot(Request $request){

        $arrCliente = [
            //"account_type" => $request["tipo_cliente"],
            "nombre_c" => $request["nombre"],
            "primer_apellido_c" => $request["primer_apellido"],
            "segundo_apellido_c" => isset($request["segundo_apellido"]) ? $request["segundo_apellido"] : "",
            "tipo_de_identificacion_c" => isset($request["tipo_identificacion"]) ? $this->ObtenerTipoDocumento($request["tipo_identificacion"]) : "",
            "numero_de_identificacion_c" => isset($request["numero_identificacion"]) ? $request["numero_identificacion"] : "",
            "phone_alternate" => isset($request["celular"]) ? str_replace(array(' ', '-','.','_','(',')'), "", $request["celular"]) : "",
            "email1" => isset($request["correo"]) ? $request["correo"] : "",
            "tipo_lead_c" => isset($request["tipo_lead"]) ? $this->ObtenerTipoLead($request["tipo_lead"]) : "",
            "tipo_de_red_social_c" => isset($request["tipo_red"]) ? $request["tipo_red"] : "",
            "producto_c" => isset($request["producto_interes"]) ? $this->ObtenerValorProducto($request["producto_interes"]) : "",
            "franja_horaria_contacto_c" => isset($request["franja_horaria"]) ? $request["franja_horaria"] : "",
            "provincia_c" => isset($request["provincia"]) ? $request["provincia"] : "",
            "integracion_c" => "ChatBot",
            "link_conversacion_c" => isset($request["Link"]) ? $request["Link"] : ""
        ];

        $idCliente = $this->existeRegistro($arrCliente["email1"], $arrCliente["phone_alternate"]);

        if($idCliente != ""){
            $idCliente = $this->ActualizarRegistroCRM("Accounts", $arrCliente, $idCliente);
        }else{
            $idCliente = $this->CrearRegistroCRM("Accounts", $arrCliente);
        }
        return $idCliente;
    }

    public function ObtenerTipoDocumento($tipoDocumento){
        switch ($tipoDocumento) {
            case 'Cédula':
                $tipoDocumento = 'Cedula';
                break;
            case 'Pasaporte':
                $tipoDocumento = 'Pasaporte';
                break;
            case 'RNC':
                $tipoDocumento = 'Rnc';
                break;
            case 'RNC form. Passport.':
                $tipoDocumento = 'Rnc_En_formato_cedula';
                break;
            default:
                Log::info("Tipo de documento no definido");
                break;
        }
        return $tipoDocumento;
    }

    public function ObtenerTipoLead($tipoLead){
        switch ($tipoLead) {
            case 'whatsapp':
                $tipoLead = "Whatsapp";
                break;
            case 'Pagina Web':
            case 'web':
                $tipoLead = "Pagina_web";
                break;
            case 'Red Social':
                $tipoLead = "Red_social";
                break;
            default:
                Log::info("Tipo de lead no definido");
                break;
        }
        return $tipoLead;
    }

    public function ObtenerValorProducto($productoInteres){
        switch ($productoInteres) {
            case "1. Grado/Lic.":
                $productoInteres = "credito_grado_licenciatura";
                break;
            case "2. Docente/Inst.":
                $productoInteres = "programa_profe";
                break;
            default:
                Log::info("Producto no definido");
                break;
        }
        return $productoInteres;
    }

    public function CrearSolicitudCreditoChatbot(Request $request, $idCliente){
        /****** ESTUDIO CRÉDITO ******
         * PRODUCTO
         * credito_grado_licenciatura -> Credito de grado o licenciatura
         * credito_colegiatura -> Credito para colegiatura
         * programa_profe -> Credito para docentes e instituciones educativas (programa profe)
         * credito_estudios_complementarios_equipos_tecnologicos -> Credito para estudios complementarios o equipos tecnológicos
         * credito_postgrados_maestrias_doctorados -> Credito para postgrados, maestrias y doctorados
         * credito_programa_extranjero -> Crédito para programas en el extranjero
         *
         * FORMA PAGO
         * Cuota_fija -> Cuota fija*
         *
        */

        $arrCredito = [
            "account_id" => $idCliente,
            "producto_c" => isset($request["producto_interes"]) ? $this->ObtenerValorProducto($request["producto_interes"]) : "",
            //"numero_credito_c" => isset($request["numero_identificacion"]) ? $request["numero_identificacion"] : "",
            "institucion_c" => isset($request["centro_educativo"]) ? $request["centro_educativo"] : "",
            "programa_c" => isset($request["carrera"]) ? $request["carrera"] : "",
            "proyecto_c" => isset($request["proyecto_financiar"]) ? $request["proyecto_financiar"] : "",
            "amount" => isset($request["monto"]) ? $request["monto"] : "",
            "plazo_c" => isset($request["plazo"]) ? $request["plazo"] : "",
            "integracion_c" => "ChatBot"
        ];
        // $filtro = "filter[producto_c][eq]=" . $arrCredito["producto_c"];
        // //$filtro = "filter[account_id][eq]=" . $arrCredito["account_id"] . "&filter[producto_c][eq]=" . $arrCredito["producto_c"];

        // if($arrCredito["institucion_c"] != ""){
        //     $filtro .= "&filter[institucion_c][eq]=" . $arrCredito["institucion_c"];
        // }

        // if($arrCredito["programa_c"] != ""){
        //     $filtro .= "&filter[programa_c][eq]=" . $arrCredito["programa_c"];
        // }

        // if($arrCredito["proyecto_c"] != ""){
        //     $filtro .= "&filter[proyecto_c][eq]=" . $arrCredito["proyecto_c"];
        // }
        return $this->CrearRegistroCRM("Opportunities", $arrCredito);
        //return $this->CrearActualizarRegistroCRM("Opportunities", $filtro, $arrCredito);
    }

    public function CrearPQRSChatbot(Request $request, $idCliente){
        /****** PQRS ******
         * TIPO
         * sugerencia
         * reclamacion
         * solicitud_servicios
         *
        */

        $arrCaso = [
            "account_id" => $idCliente,
            "nombres_c" => $request["nombre"] . " " . $request["primer_apellido"] . " " . (isset($request["segundo_apellido_c"]) ? $request["segundo_apellido_c"] : ""),
            "cedula_c" => $request["numero_identificacion"],
            "correo_c" => $request["correo"],
            "tipo_c" => $this->ObtenerTipoPQRS($request["titulo"]),
            "name" => $request["titulo"],
            "description" => $request["descripcion"],
            "state" => "Open",
            "integracion_c" => "ChatBot",
            "assigned_user_id" => "88286ff3-bcb0-9884-b07d-61785fc725b0" //Como solo viajan sugerencias y reclamaciones se asignan a Vanessa
        ];

        return $this->CrearRegistroCRM("Cases", $arrCaso);
    }

    public function ObtenerTipoPQRS($tipoPQRS){
        switch ($tipoPQRS) {
            case 'Queja':
                $tipoPQRS = "reclamacion";
                break;
            case 'Sugerencia':
                $tipoPQRS = "sugerencia";
                break;
            default:
                Log::info("Tipo de PQRS no definido");
                break;
        }
        return $tipoPQRS;
    }

    public function CrearActualizarRegistroCRM($type, $filter, $attributes){
        $resultadoConsulta = $this->ConsultarRegistroCRM($type, $filter);
        if (empty($resultadoConsulta)) {
            return $this->CrearRegistroCRM($type, $attributes);
        } else {
            $idRegistro = $resultadoConsulta['0']['id'];
            return $this->ActualizarRegistroCRM($type, $attributes, $idRegistro);
        }
    }

    public function ConsultarRegistroCRM($type, $filter){
        try {
            $client = new \GuzzleHttp\Client(['base_uri' => $this->base_uri]);
            $accesToken = $this->loginOAuth();
            $headers = [
                'Authorization' => 'Bearer ' . $accesToken,
                'Accept'        => 'application/json',
            ];
            $response = $client->request('GET', 'V8/module/' . $type . '?filter[operator]=and&' . $filter, [
                'headers' => $headers
            ]);
            $registroCRM = json_decode($response->getBody()->getContents(), true);
            return ($registroCRM['data']);
        } catch (\Throwable $th) {
            Log::alert("Error al establecer conexión con el CRM - Fondesa (Modulo " . $type . "): " . $th->getMessage());
            return null;
        }
    }

    public function CrearRegistroCRM($type, $attributes){
        try {
            $client = new \GuzzleHttp\Client(['base_uri' => $this->base_uri]);
            $accesToken = $this->loginOAuth();
            $headers = [
                'Authorization' => 'Bearer ' . $accesToken,
                'Accept'        => 'application/json',
            ];
            $arrBody = [
                "data" => [
                "type" => $type,
                "attributes" =>  $attributes
                ]
            ];
            $response = $client->request('POST', 'V8/module', [
                'headers' => $headers,
                'json' => $arrBody
            ]);
            $registro = json_decode($response->getBody()->getContents(), true);
            Log::debug("SE CREA REGISTRO  - MODULO: " . $type . " - ID: " . $registro['data']['id']);
            return $registro['data']['id'];
        } catch (\Throwable $th) {
            Log::alert("Error al crear registro en el CRM - Fondesa (Modulo " . $type . "): " . $th->getMessage());
            return null;
        }
    }

    public function ActualizarRegistroCRM($type, $attributes, $idRegistro){
        try {
            $client = new \GuzzleHttp\Client(['base_uri' => $this->base_uri]);
            $accesToken = $this->loginOAuth();
            $headers = [
                'Authorization' => 'Bearer ' . $accesToken,
                'Accept' => 'application/json',
            ];
            $arrBody = [
                "data" => [
                "type" => $type,
                "id" => $idRegistro,
                "attributes" => $attributes,
                ],
            ];
            $response = $client->request('PATCH', 'V8/module', [
                'headers' => $headers,
                'json' => $arrBody,
            ]);
            $registro = json_decode($response->getBody()->getContents(), true);
            log::debug("SE ACTUALIZA REGISTRO  - MODULO: " . $type . " - ID: " . $registro['data']['id']);
            return $registro['data']['id'];
        } catch (\Throwable $th) {
            Log::alert("Error al actualizar registro en el CRM - Fondesa (Modulo " . $type . "): " . $th->getMessage());
            return null;
        }
    }

    public function CrearRelacionCRM($modulo, $id, $moduloRelacionado, $id2){

        $client = new \GuzzleHttp\Client(['base_uri' => $this->base_uri]);
        $accesToken = $this->loginOAuth();

        $headers = [
          'Authorization' => 'Bearer ' . $accesToken,
          'Accept' => 'application/json',
        ];

        $data = ['data' =>
                    ['type' => $moduloRelacionado,
                     'id' => $id2]
                ];

        try {
            $responseRelationship = $client->request('POST', "V8/module/{$modulo}/{$id}/relationships", [
                'json' => $data,
                'headers' => $headers
            ]);
        }catch(\Throwable $th){
          Log::alert("Error al establecer relación entre {$modulo} ({$id}) y {$moduloRelacionado} ({$id}): " . $th->getMessage());
        }
    }

    public function CargarCaso(Request $request){
        $fechaInicioProceso = (Carbon::now());
        Log::info("Inicio proceso creación Caso - Fecha de incio: " . $fechaInicioProceso->toDateTimeString());
        Log::debug($request);

        $tipoRegistro = "Accounts";
        $filtroRegistro = "filter[tipo_documento_c][eq]=" . $request['tipo_documento'] . "&filter[numero_documento_c][eq]=" . $request['identificacion'];
        $arrPaciente = [
          "name" => $request['nombre'],
          "tipo_documento_c" => $request['tipo_documento'],
          "numero_documento_c" => $request['identificacion'],
          //"phone_office" => $request['telefono'],
          "email1" => $request['correo'],
        ];
        $idCliente = $this->CrearActualizarRegistroCRM($tipoRegistro, $filtroRegistro, $arrPaciente);

        $arrCaso = [
          "name" => $request['asunto'],
          "description" => $request['descripcion'],
          "n_factura_c" => $request['num_factura'],
          "referencia_c" => $request['referencia'],
          "nombre_paciente_c" => $request['nombre'],
          "cedula_nit_c" => $request['identificacion'],
          "correo_electronico_c" => $request['correo'],
          "account_id" => $idCliente,
          "tipo_c" => $request['tipo_gestion'],
          "categoria_c" => $request['motivo'],
          "referencia_c" => $request['referencia'],
          "assigned_user_id" => "7143d4a6-204a-5d16-ae3c-60de1d934f16",
        ];
        $idCaso = $this->crearRegistroCRM("Cases", $arrCaso);
        $fechaFinProceso = (Carbon::now());
        $diff = $fechaInicioProceso->diff($fechaFinProceso);
        Log::info("Fin proceso creación Caso - Tiempo de ejecución: " . $diff->h . " horas " . $diff->i . " minutos " . $diff->s . " segundos");
    }

    //Función creada dic/2023
        /**
         * capturarFechaEtapa
         *
         * Función para capturar la fecha y hora del cambio de etapa de un cliente
     * para la realización de auditoria
         *
         * @param json $request json con el id del cliente y la nueva etapa
         */
    public function capturarFechaEtapa(Request $request){
        Log::alert($request);

        $id_cliente = $request["id_cliente"]; //'eb12ca59-db40-4109-4170-61c1142e9262';
        $etapaActual = $request["etapa"];

        //Buscamos el último registro de cambio de etapa para el cliente (si tiene)
        $mysql = "
            SELECT * FROM `tmp_auditoria_etapas_cliente`
            WHERE id_cliente = '{$id_cliente}'
            ORDER BY fecha_inicio DESC
        ";

        $result = DB::select($mysql);

        $fecha = new \DateTime(); //Obtenemos la fecha y hora actual
        $fecha->sub(new \DateInterval('PT5H')); //Restar 5 horas-Diferencia servidor
        $fecha = $fecha->format("Y-m-d H:i:s");
        $nro_veces_paso_etapa = 1;
        $id_proceso = 1;

        //Verificamos que exista un registro de cambio de etapa
        if(count($result) > 0){

            if($result[0]->etapa == $etapaActual)
                return;

            $id_proceso = $result[0]->id_proceso;

            //La última etapa es ganado o perdido
            if(in_array($result[0]->etapa, array ("Ganado","Perdido"))){
                $id_proceso++;
            }else{
                //Actualizamos la fecha_fin de la etapa que sale el cliente
                DB::table('tmp_auditoria_etapas_cliente')
                    ->where('id', '=', $result[0]->id)
                    ->update(["fecha_fin" => $fecha]);
            }
        }

        $mysql = "
            SELECT COUNT(*) + 1 nro_veces_paso_etapa
                FROM `tmp_auditoria_etapas_cliente`
                WHERE id_cliente = '{$id_cliente}'
                AND etapa = '{$etapaActual}'
                AND id_proceso = '{$id_proceso}'
                GROUP BY etapa
        ";

        $result = DB::select($mysql);

        if(count($result) > 0){
            $nro_veces_paso_etapa = $result[0]->nro_veces_paso_etapa;
        }

        DB::table('tmp_auditoria_etapas_cliente')->insert([
                'id_cliente' => $id_cliente,
                'fecha_inicio' => $fecha,
                'id_proceso' => $id_proceso,
                'etapa' => $etapaActual,
                'nro_veces_paso_etapa' => $nro_veces_paso_etapa
            ]
        );

    }
}