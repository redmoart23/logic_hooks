<?php

namespace App\Classes;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Classes\SuiteCRM;

use App\Classes\ChatCenter;

class BotChatCenter
{

    private $suitecrm;

    private $chatwoot_url;
    private $chatwoot_bot_token;
    private $session = [];

    public $event;          //Evento que lanzo el WebHook en el chat
    public $status;         //Estado de la conversación (Resolved, Open, ..)
    public $channel;        //Canal por el que se recibio el mensaje
    public $phone;          //Número del contacto
    public $team;           //ID equipo asignado
    public $message_type;   // 0 -> Mensaje entrante, 1 -> Mensaje saliente
    public $message;        //Contenido del mensajes
    public $conversation;   //ID de la conversación
    public $contact;
    public $account;        //ID de la instancia de chat del cliente
    public $assignee_id;    //ID agente asignado a la conversación
    public $fecha;          //Fecha en que se recibe el mensaje
    public $day;            //Día de la semana en que se recibe el mensaje
    public $hour;           //Hora en que se recibe el mensaje
    public $sender_id;      //ID usuario que envía el mensaje
    public $custom_attributes;
    public $id_mensaje;
    public $labels;

    //Definición de mensajes
    private $mensajes = [
        //Menu principal
        "0" => "¡Hola! Bienvenido a Clínica - Óptica Santa Lucía 💙 Cuidamos tus sentidos para que vivas cada momento de la vida.
Al continuar en este chat acepta nuestra política de tratamiento de datos, la cual puede consultar en siguiente link https://onx.la/1c95e

1. Clínica de Oftalmología
2. Óptica/Optometría
3. Audiologia
4. Unidad de ojo seco
5. Tienda Virtual
6. Farmacia
7. Novedades - PQRSF

Escriba el número del servicio que requiere: 👇",


        "clinica" => "Para avanzar en este chat elija una de las siguientes opciones:
1. Particulares, pólizas y prepagadas
2. Pacientes internacionales/International patient
3. Convenios institucionales
4. Plan complementario Salud para todos y Salud a tu alcance
5. Sura EPS
6. Gestión de lentes prémium
7. Información de sedes y horarios
8. Remitidos a oftalmología (Solo Ópticas)

Escriba el número del servicio que requiere: 👇
Marca 0️⃣ si desea volver al menú principal.",

        "clinica_1" => "¿Cómo podemos ayudarle el día de hoy?
1. Gestión de citas.
2. Información de cirugías (Cotización, preparación y programación)
3. Terapia intravítrea

Escriba el número del servicio que requiere: 👇
Marca 0️⃣ si desea volver al menú principal.",

        "clinica_2" => "Gracias por comunicarse con nosotros. Déjenos su solicitud y estaremos respondiendo tan pronto como sea posible.😎
Thank you for reaching out to us. Leave us your request and we will be responding as soon as possible.
Mark 0️⃣ if you want to come back to principal menu
Marca 0️⃣ si desea volver al menú principal.",

        "clinica_3" => "Gracias por comunicarse con nosotros. Déjenos su solicitud y estaremos respondiendo tan pronto como sea posible.💙

Marca 0️⃣ si desea volver al menú principal.",

        "clinica_4" => "¿Cómo podemos ayudarle el día de hoy.
1. Gestión de citas.
2. Programación de cirugía.
3. Terapia intravítrea

Escriba el número del servicio que requiere: 👇
Marca 0️⃣ si desea volver al menú principal.",

        "clinica_5" => "Para gestionar tus lentes premium te invitamos a contactarte al número 3103276011 📱, nuestra gestora esta atenta para brindarte la asesoría e información que requieres.

Marca 0️⃣ si desea volver al menú principal.",

        "clinica_6" => "En el siguiente link podrá visualizar todas nuestras sedes de clínica y horarios de atención https://clinicasantalucia.com.co/sedes/ 💙💙

Marca 0️⃣ si desea volver al menú principal.",

        "clinica_7" => "Gracias por comunicarse con nosotros. Déjenos su solicitud y estaremos respondiendo tan pronto como sea posible. 💙

Marca 0️⃣ si desea volver al menú principal.",

        "conectar_asesor" => "Lo estamos comunicando con un asesor, para mejorar su experiencia y facilitar la comunicación, por favor diligencie los siguientes datos:
Nombre:
Número de documento:
Correo electrónico:",

        "optica" => "Para avanzar en este chat elija una de las siguientes opciones:
1. Particulares, pólizas, prepagadas, plan complementario y convenios institucionales
2. Sura EPS
3. Información sedes y horarios
4. Contactar asesor

Escriba el número del servicio que requiere: 👇
Marca 0️⃣ si desea volver al menú principal.",

        "optica_1" => "1.Gestión de citas de optometría

Marca 0️⃣ si desea volver al menú principal.",

        "optica_2" => "1.Gestión de citas de optometría

Marca 0️⃣ si desea volver al menú principal.",

        "optica_3" => "Gracias por comunicarse con nosotros. En el siguiente link podrá visualizar todas nuestras sedes de óptica y horarios de atención: https://santalucia.com.co/pages/puntos-de-servicio 💙💙

Marca 0️⃣ si desea volver al menú principal",
        "optica_4" => "Gracias por comunicarse con nosotros. Déjenos su solicitud y estaremos respondiendo tan pronto como sea posible. 🤓

Marca 0️⃣ si desea volver al menú principal.",

        "tienda" => "Ahora puedes explorar y comprar desde nuestra tienda virtual.
Haz clic aquí para ingresar 👉 Entrar a la tienda https://santalucia.com.co/?wizyopen=true",

//         "tienda_1" => "Con el fin de brindarle una mejor asesoría, indíqueme en cuál de nuestros productos se encuentra interesado. 😎

// Marca 0️⃣ si desea volver al menú principal.",

//         "tienda_2" => "Por favor digite el número de su pedido y en un momento le estaremos brindando información. 😎

// Marca 0️⃣ si desea volver al menú principal.",

        "farmacia" => "¡Gracias por comunicarse con nosotros!  Mi nombre es Lucía, ¿en qué le puedo ayudar el día de hoy?

Marca 0️⃣ si desea volver al menú principal.",

        "Audiologia" => "¡Gracias por comunicarse con nosotros! En unos minutos uno de nuestros Asesores te atenderá.

Marca 0️⃣ si desea volver al menú principal.",

         "OjoSeco" => "¡Gracias por comunicarse con nosotros! En unos minutos uno de nuestros Asesores te atenderá.

Marca 0️⃣ si desea volver al menú principal.",

        "novedades_pqrs" => "Para avanzar en este chat elija una de las siguientes opciones:
1. PQRSF Clínica
2. PQRSF Óptica

Escriba el número del servicio que requiere: 👇
Marca 0️⃣ si desea volver al menú principal.",

        "novedades_pqrs_1" => "¡Gracias por comunicarse con nosotros! para radicar su PQRS referente a nuestros servicios de clínica puede hacerlo ingresandoal siguiente link https://clinicasantalucia.com.co/pqrs/ y estaremos brindándole respuesta de acuerdo a los términos establecidos.

Marca 0️⃣ si desea volver al menú principal.",

        "novedades_pqrs_2" => "¡Gracias por comunicarse con nosotros!   Mi nombre es Lucía, para radicar su PQRS referente a nuestros servicios de óptica puede hacerlo ingresando al siguiente link https://santalucia.com.co/pages/pqrs y estaremos brindándole respuesta de acuerdo a los términos establecidos.

Marca 0️⃣ si desea volver al menú principal.",

        "dejar_solicitud" => "Gracias por comunicarse con nosotros. Por favor déjenos su solicitud y estaremos respondiendo tan pronto como sea posible.

Marca 0️⃣ si desea volver al menú principal.",

        //Fuera del horario laboral
        "fuera_horario" => "🟠🟠 ¡Hola! Gracias por contactarnos. En este momento no estamos disponibles. Lo invitamos a comunicarse nuevamente en nuestro horario de atención que es de lunes a viernes de 7:00 am. a 5:00 pm 👀💙",
        //Opción errada
        "opcion_errada" => "Lo sentimos 🫣
No reconocemos la opción marcada. 😅
Recuerde digitar únicamente el número de la opción que desea 💙
Marque 0️⃣ para volver al menú principal.",
        //"fuera_horario_2" => "Nuestros horarios de atención son de lunes a viernes a 7:00 a.m. a 4:00 p.m. y sábados de 8:00 a.m. a 12:00 m",
        //"fuera_horario_3" => "Nuestros horarios de atención son de lunes a jueves 7:00 a.m. a 12:00 m y de 2:00p.m. a 6:00 p.m. Viernes de 7:00 a.m. a 12:00 m y de 2:00p.m a 5:00 p.m. y sábados de 8:00 a.m. a 12:00 m",
        //"fuera_horario_4" => "Nuestros horarios de atención son de lunes a viernes 8:00 a.m. a 12:00 m y de 2:00p.m. a 5:00 p.m. y sábados de 8:00 a.m. a 12:00 m",
        //"fuera_horario_5" => "Nuestros horarios de atención son de lunes a viernes 8:00 a.m. a 12:00 m y de 2:00p.m. a 5:00 p.m. y sábados de 8:00 a.m. a 12:00 m"
    ];

    private $festivos = [
        "20/03/2023",
        "02/04/2023",
        "06/04/2023",
        "07/04/2023",
        "09/04/2023",
        "01/05/2023",
        "22/05/2023",
        "12/06/2023",
        "19/06/2023",
        "03/07/2023",
        "20/07/2023",
        "07/08/2023",
        "21/08/2023",
        "14/10/2024",
        "04/11/2024",
        "11/11/2024",
        "08/12/2024",
        "25/12/2024",
        "31/12/2024"
    ];


    public function __construct($request)
    {
        $this->chatwoot_url = "https://chatcenter.tenebit.co"; //env('CRM_URI');
        $this->chatwoot_bot_token = env('TOKEN_BOT');//Token Lucia Bot
        // $this->suitecrm = new SuiteCRM();
        $this->getDataChat($request);

        //$this->session = BotChatCenter::readFileMetadata();
        $this->session = BotChatCenter::getMetadataConversation($this->conversation);
    }

    /* Función getDataChat
     * Obtiene información necesaria del Request recibido por el Chat
     */
    function getDataChat($request)
    {

        $this->event = $request['event'];

        //Los mensajes con el evento mensaje creado traen una etiqueta de más
        if ($this->event == "message_created") {
            $request = $request['conversation'];
        }

        $this->custom_attributes = $request['meta']['sender']['custom_attributes'];

        $this->labels = $request['labels'];
        $this->status = $request['status']; //Estado de la conversación (Resolved, Open, ..)
        $this->channel = $request['channel']; //Canal por el que se recibio el mensaje
        $this->phone = $request['contact_inbox']['source_id']; //Número del contacto
        $this->contact = $request['meta']['sender']['id']; //ID contact
        //Se verifica si la conversación tiene un equipo asignado
        if (isset($request['meta']['team']['id']))
            $this->team = $request['meta']['team']['id'];
        else
            $this->team = "";

        //$request = $request->messages->{0};
        $request = $request['messages']['0'];

        $this->id_mensaje = $request['id'];
        $this->message_type = $request['message_type']; // 0 -> Mensaje entrante, 1 -> Mensaje saliente
        $this->message = $request['content']; //Contenido del mensajes
        $this->conversation = $request['conversation_id']; //ID de la conversación
        $this->account = $request['account_id']; //ID de la instancia de chat del cliente
        $this->assignee_id = $request['conversation']['assignee_id']; //ID agente asignado a la conversación
        $this->sender_id = $request['sender_id']; //ID usuario que envía el mensaje

        //Obtenemos fecha y hora en que se recibe el mensaje
        $updated_at = new \DateTime($request['updated_at']);
        $updated_at->sub(new \DateInterval('PT5H')); //Restamos 5 horas de diferencia servidor

        $this->fecha = $updated_at->format("d/m/Y");
        $this->day = $updated_at->format("w");
        $this->hour = floatval($updated_at->format("H.i"));

        //Realización de pruebas
        // if(!in_array($this->contact, ["35054", "406065", "404013", "60387", "135471", "22345"]))
        //     die();ç
        // if(!in_array($this->contact, ["844563","834473","814178"]))
        // die();

    }

    /* Función readFileMetadata
     * Permite leer un archivo json (metadata_chat.json)
     */
    static function readFileMetadata()
    {
        $archivo = "metadata_chat.json";
        $json = [];

        // Obtener los datos actuales del archivo JSON
        if (file_exists($archivo)) {
            $json = json_decode(file_get_contents($archivo), true);
        }

        return $json;
    }

    /* Función writeFileMetadata
     * Permite escribir en un archivo json (metadata_chat.json)
     */
    static function writeFileMetadata($json)
    {
        $archivo = "metadata_chat.json";

        file_put_contents($archivo, json_encode($json));
    }

    /* Función getMetadataConversation
     * Permite obtener la metadata de un chat por el id de la conversación
     */
    static function getMetadataConversation($id_conversation)
    {

        $mysql = "SELECT * FROM `tmp_metadata_chat`
        WHERE id_conversation = '{$id_conversation}'";

        $result = DB::select($mysql);

        if (count($result) > 0) {
            return unserialize($result[0]->metadata);
        }

        return [];
    }

    /* Función setMetadataConversation
     * Permite guardar la metadata de un chat por el id de la conversación
     */
    static function setMetadataConversation($id_conversation, $metadata)
    {

        $metadata = serialize($metadata);

        $result = DB::table('tmp_metadata_chat')->updateOrInsert(
            ['id_conversation' => $id_conversation], // Columna y valor para buscar un registro existente
            ['metadata' => $metadata] // Datos a insertar o actualizar
        );

        Log::debug("Conversation id: {$id_conversation}, Metadata: {$metadata}");
        return $result;
    }

    private function limpiarMetadata()
    {
        //Limpiar la metada de la conversación
        $this->session = [
            "flujo_conversacion" => "-1",
            "status" => "resolved"
        ];
        // Guardar los datos actualizados en el archivo JSON
        BotChatCenter::setMetadataConversation($this->conversation, $this->session);
    }

    private function cerrarConversacion()
    {
        $this->changeStatus("resolved");
        $this->limpiarMetadata();
    }


    //Definición de acciones para la resolucion de conversaciones
    private function flujoResuelveConversacion()
    {

        //Se resuelve una conversación
        if ($this->event == "conversation_status_changed" && $this->status == "resolved") {

            //Aqui se pueden especificar que acciones realizar cuando se resuelve una conversaci´ón

            if (count($this->session) > 0) {//Tenemos metadata almacenada de la conversación
                //Limpiar la metada de la conversación
                $this->limpiarMetadata();
            }

            return true;
        } elseif ($this->status != "open") {
            $this->session["status"] = $this->status;
            BotChatCenter::setMetadataConversation($this->conversation, $this->session);
        }
        return false;
    }


    //Definición de acciones cuando el usuario inicia una conversación
    private function flujoInicioConversacionUsuario()
    {


        if (//Inicio de una conversación por parte del usuario
            ($this->message_type == 0 && $this->event == "conversation_status_changed" && $this->status == "open") //Inicia conversación usuario
            || ($this->event == "conversation_created" && $this->message_type == 0) //Un usuario escribe por primera vez
        ) {

            //Validar que el estado anterior de la conversación sea no definido o resuelto
            if (!(isset($this->session["status"])) || $this->session["status"] == "resolved") {
                Log::debug("Entro 1");
                if (count($this->session) > 0) {//Tenemos metadata almacenada de la conversación
                    Log::debug("Entro 2");
                    // Se espera algun estado (conversaciones abiertas por plantillas)
                    // if($this->session["flujo_conversacion"] == "ESTADO"){
                    //     return true;
                    // }
                }

                //Guardamos metadata inicial conversación
                $this->session = [
                    "flujo_conversacion" => "0",
                    "id_mensaje_inicial" => $this->id_mensaje,
                    "status" => $this->status
                ];

                // Guardar los datos actualizados en el archivo JSON
                BotChatCenter::setMetadataConversation($this->conversation, $this->session);
                //Envío mensaje inicial bienvenida
                Log::debug($this->mensajes["0"]);
                $this->send_to_chatwoot($this->mensajes["0"]);
                return true;
            } else {
                return false;
            }
        }

        return false;
    }


    //Definición de acciones cuando llega un mensaje entrante
    private function flujoMensajeEntrante()
    {
        if ($this->message_type == 0) {

            //validamos que no se realice dos veces una acción para los mensajes que abren la conversación
            if (isset($this->session["id_mensaje_inicial"]) && $this->session["id_mensaje_inicial"] == $this->id_mensaje) {
                return true;
            } else {//Guardamos id_mensaje, para evitar acciones repetidas
                $this->session["id_mensaje_inicial"] = $this->id_mensaje;
                BotChatCenter::setMetadataConversation($this->conversation, $this->session);
            }
            Log::debug("MENSAJE " . $this->message);
            Log::debug("FLUJO " . $this->session["flujo_conversacion"]);

            if ($this->message == "0") {
                $this->send_to_chatwoot($this->mensajes["0"]);
                //Guardamos metadata inicial conversación
                $this->session["flujo_conversacion"] = "0";
                // Guardar los datos actualizados en el archivo JSON
                BotChatCenter::setMetadataConversation($this->conversation, $this->session);

            }
            if ($this->esOpcionEsperada("0", ['0', '1', '2', '3', '4', '5', '6', '7'])) {
                if ($this->message == "1" && $this->session["flujo_conversacion"] == "0") {
                    $this->send_to_chatwoot($this->mensajes["clinica"]);
                    $this->session["flujo_conversacion"] = "clinica";
                    BotChatCenter::setMetadataConversation($this->conversation, $this->session);

                } else if ($this->message == "2" && $this->session["flujo_conversacion"] == "0") {
                    $this->send_to_chatwoot($this->mensajes["optica"]);
                    $this->session["flujo_conversacion"] = "optica";
                    BotChatCenter::setMetadataConversation($this->conversation, $this->session);

                }
                else if ($this->message == "3" && $this->session["flujo_conversacion"] == "0") {
                    $team_id = 1337;
                    $this->send_to_chatwoot($this->mensajes["Audiologia"]);
                    $this->session["flujo_conversacion"] = "Audiologia";
                    BotChatCenter::setMetadataConversation($this->conversation, $this->session);

                }
                else if ($this->message == "4" && $this->session["flujo_conversacion"] == "0") {
                    $this->send_to_chatwoot($this->mensajes["OjoSeco"]);
                    $team_id = 1338;
                    $this->session["flujo_conversacion"] = "OjoSeco";
                    BotChatCenter::setMetadataConversation($this->conversation, $this->session);

                }
                else if ($this->message == "5" && $this->session["flujo_conversacion"] == "0") {
                    $this->send_to_chatwoot($this->mensajes["tienda"]);
                    $this->session["flujo_conversacion"] = "tienda";
                    BotChatCenter::setMetadataConversation($this->conversation, $this->session);

                }else if ($this->message == "6" && $this->session["flujo_conversacion"] == "0") {
                    $this->send_to_chatwoot($this->mensajes["farmacia"]);
                    $team_id = 752;
                    $this->session["flujo_conversacion"] = "farmacia";
                    BotChatCenter::setMetadataConversation($this->conversation, $this->session);

                }else if ($this->message == "7" && $this->session["flujo_conversacion"] == "0") {
                    $this->send_to_chatwoot($this->mensajes["novedades_pqrs"]);
                    $this->session["flujo_conversacion"] = "novedades_pqrs";
                    BotChatCenter::setMetadataConversation($this->conversation, $this->session);

                }
            } else if ($this->esOpcionEsperada("clinica", ['0', '1', '2', '3', '4', '5', '6', '7', '8'])) {
                if ($this->message == "1" && $this->session["flujo_conversacion"] == "clinica") {
                    $this->send_to_chatwoot($this->mensajes["clinica_1"]);
                    $this->session["flujo_conversacion"] = "clinica_1";
                    BotChatCenter::setMetadataConversation($this->conversation, $this->session);

                } else if ($this->message == "2" && $this->session["flujo_conversacion"] == "clinica") {
                    $this->send_to_chatwoot($this->mensajes["clinica_2"]);
                    $this->session["flujo_conversacion"] = "clinica_2";
                    if ($this->mensajes["clinica_2"]) {
                        $team_id = 747;
                    }
                    BotChatCenter::setMetadataConversation($this->conversation, $this->session);

                } else if ($this->message == "3" && $this->session["flujo_conversacion"] == "clinica") {
                    $this->send_to_chatwoot($this->mensajes["clinica_3"]);
                    $this->session["flujo_conversacion"] = "clinica_3";
                    if ($this->mensajes["clinica_2"]) {
                        $team_id = 748;
                    }
                    BotChatCenter::setMetadataConversation($this->conversation, $this->session);

                } else if (($this->message == "4" || $this->message == "5") && $this->session["flujo_conversacion"] == "clinica") {
                    $horario = 1;
                    $team_id = ($this->message == "4") ? 1370 : 974;
                    //Verificamos fecha y horario del mensaje
                    if ($this->estaFueraHorario($horario)) {
                        //Fuera del horario laboral
                        //$team_id = 974;
                        //$team_id = ($this->message == "4") ? 1370 : 974;
                        $this->send_to_chatwoot($this->mensajes["fuera_horario"]);
                        $this->changeStatus("resolved");
                    } else {
                        $this->send_to_chatwoot($this->mensajes["clinica_4"]);
                        $this->session["flujo_conversacion"] = "clinica_4";
                        BotChatCenter::setMetadataConversation($this->conversation, $this->session);
                    }
                } else if ($this->message == "6" && $this->session["flujo_conversacion"] == "clinica") {
                    $this->send_to_chatwoot($this->mensajes["clinica_5"]);
                    if ($this->mensajes["clinica_5"]) {
                        $team_id = 750;
                    }
                    $this->session["flujo_conversacion"] = "clinica_5";
                    BotChatCenter::setMetadataConversation($this->conversation, $this->session);

                } else if ($this->message == "7" && $this->session["flujo_conversacion"] == "clinica") {
                    $this->send_to_chatwoot($this->mensajes["clinica_6"]);
                    $this->session["flujo_conversacion"] = "clinica_6";
                    BotChatCenter::setMetadataConversation($this->conversation, $this->session);

                } else if ($this->message == "8" && $this->session["flujo_conversacion"] == "clinica") {
                    $this->send_to_chatwoot($this->mensajes["clinica_7"]);
                    if ($this->mensajes["clinica_7"]) {
                        $team_id = 975;
                    }
                    $this->session["flujo_conversacion"] = "clinica_7";
                    BotChatCenter::setMetadataConversation($this->conversation, $this->session);

                }
            } else if ($this->esOpcionEsperada("optica", ['0', '1', '2', '3', '4'])) {

                if ($this->message == "1" && $this->session["flujo_conversacion"] == "optica") {
                    $this->send_to_chatwoot($this->mensajes["optica_1"]);
                    $this->send_to_chatwoot($this->mensajes["conectar_asesor"]);
                    if ($this->mensajes["optica_1"]) {
                        $team_id = 743;
                    }
                    $this->session["flujo_conversacion"] = "optica_1";
                    BotChatCenter::setMetadataConversation($this->conversation, $this->session);

                } else if ($this->message == "2" && $this->session["flujo_conversacion"] == "optica") {
                    $horario = 1;
                    //Verificamos fecha y horario del mensaje
                    if ($this->estaFueraHorario($horario)) {
                        //Fuera del horario laboral
                        $team_id = 976;
                        $this->send_to_chatwoot($this->mensajes["fuera_horario"]);
                        $this->changeStatus("resolved");

                    } else {
                        $this->send_to_chatwoot($this->mensajes["optica_2"]);
                        $this->send_to_chatwoot($this->mensajes["conectar_asesor"]);
                        $team_id = 976;
                        $this->session["flujo_conversacion"] = "optica_2";
                        BotChatCenter::setMetadataConversation($this->conversation, $this->session);
                    }

                } else if ($this->message == "3" && $this->session["flujo_conversacion"] == "optica") {
                    $this->send_to_chatwoot($this->mensajes["optica_3"]);
                    $this->session["flujo_conversacion"] = "optica_3";
                    BotChatCenter::setMetadataConversation($this->conversation, $this->session);

                } else if ($this->message == "4" && $this->session["flujo_conversacion"] == "optica") {
                    $this->send_to_chatwoot($this->mensajes["optica_4"]);
                    if ($this->mensajes["optica_4"]) {
                        $team_id = 743;
                    }
                    $this->session["flujo_conversacion"] = "optica_4";
                    BotChatCenter::setMetadataConversation($this->conversation, $this->session);

                }
            // } else if ($this->esOpcionEsperada("tienda", ['0', '1', '2'])) {
            //     if ($this->message == "1" && $this->session["flujo_conversacion"] == "tienda") {
            //         $this->send_to_chatwoot($this->mensajes["tienda_1"]);
            //         if ($this->mensajes["tienda_1"]) {
            //             $team_id = 751;
            //         }
            //         $this->session["flujo_conversacion"] = "tienda_1";
            //         BotChatCenter::setMetadataConversation($this->conversation, $this->session);

            //     } else if ($this->message == "2" && $this->session["flujo_conversacion"] == "tienda") {
            //         $this->send_to_chatwoot($this->mensajes["tienda_2"]);
            //         if ($this->mensajes["tienda_2"]) {
            //             $team_id = 751;
            //         }
            //         $this->session["flujo_conversacion"] = "tienda_2";
            //         BotChatCenter::setMetadataConversation($this->conversation, $this->session);

            //     }
            } else if ($this->esOpcionEsperada("novedades_pqrs", ['0', '1', '2'])) {
                if ($this->message == "1" && $this->session["flujo_conversacion"] == "novedades_pqrs") {
                    $this->send_to_chatwoot($this->mensajes["novedades_pqrs_1"]);
                    $team_id = 743;
                    $this->session["flujo_conversacion"] = "novedades_pqrs_1";
                    BotChatCenter::setMetadataConversation($this->conversation, $this->session);

                } else if ($this->message == "2" && $this->session["flujo_conversacion"] == "novedades_pqrs") {
                    $this->send_to_chatwoot($this->mensajes["novedades_pqrs_2"]);
                    $team_id = 743;
                    $this->session["flujo_conversacion"] = "novedades_pqrs_2";
                    BotChatCenter::setMetadataConversation($this->conversation, $this->session);

                }
            }


            //clinica
            else if ($this->message == "1" && $this->session["flujo_conversacion"] == "clinica_1") {
                $this->send_to_chatwoot($this->mensajes["conectar_asesor"]);
                if ($this->mensajes["conectar_asesor"]) {
                    $team_id = 975;
                }
                $this->session["flujo_conversacion"] = "clinica_1_1";
                BotChatCenter::setMetadataConversation($this->conversation, $this->session);

            } else if ($this->message == "2" && $this->session["flujo_conversacion"] == "clinica_1") {
                $this->send_to_chatwoot($this->mensajes["conectar_asesor"]);
                if ($this->mensajes["conectar_asesor"]) {
                    $team_id = 745;
                }

                $this->session["flujo_conversacion"] = "clinica_1_2";
                BotChatCenter::setMetadataConversation($this->conversation, $this->session);

            } else if ($this->message == "3" && $this->session["flujo_conversacion"] == "clinica_1") {
                $this->send_to_chatwoot($this->mensajes["conectar_asesor"]);
                if ($this->mensajes["conectar_asesor"]) {
                    $team_id = 746;
                }
                $this->session["flujo_conversacion"] = "clinica_1_3";
                BotChatCenter::setMetadataConversation($this->conversation, $this->session);

            }// flujo para opcion uno clinica
            else if ($this->message == "1" && $this->session["flujo_conversacion"] == "clinica") {
                $this->send_to_chatwoot($this->mensajes["clinica_4"]);
                $this->session["flujo_conversacion"] = "clinica_4";
                BotChatCenter::setMetadataConversation($this->conversation, $this->session);

            } else if ($this->message == "1" && $this->session["flujo_conversacion"] == "clinica_4") {
                $this->send_to_chatwoot($this->mensajes["conectar_asesor"]);
                if ($this->mensajes["conectar_asesor"]) {
                    //$team_id = 974;
                }
                $this->session["flujo_conversacion"] = "clinica_4_1";
                BotChatCenter::setMetadataConversation($this->conversation, $this->session);

            } else if ($this->message == "2" && $this->session["flujo_conversacion"] == "clinica_4") {
                $this->send_to_chatwoot($this->mensajes["dejar_solicitud"]);
                if ($this->mensajes["dejar_solicitud"]) {
                    //$team_id = 749;
                }
                $this->session["flujo_conversacion"] = "clinica_4_2";
                BotChatCenter::setMetadataConversation($this->conversation, $this->session);

            } else if ($this->message == "3" && $this->session["flujo_conversacion"] == "clinica_4") {
                $this->send_to_chatwoot($this->mensajes["conectar_asesor"]);
                if ($this->mensajes["conectar_asesor"]) {
                    //$team_id = 746;
                }
                $this->session["flujo_conversacion"] = "clinica_4_3";
                BotChatCenter::setMetadataConversation($this->conversation, $this->session);

            }
            //Asignación de agentes y equipos
            if (isset($team_id)) {
                $agent = $this->get_agent($team_id, $this->assignee_id);
                $this->assignee_agent("", $agent["id"]);
                $this->assignee_agent($team_id, "");
            }

            return true;
        }

        return false;
    }

    /*
     * Función flujoChat
     * Parametrización del flujo de la conversación del chat
     */
    function flujoChat()
    {

        //Omitir los mensajes que llegan desde correo
        // if($this->channel == "Channel::Email")
        //     return;

        //Ejecución acciones cuando se resuelve una conversación
        $this->flujoResuelveConversacion();

        //Ejecución acciones cuando se inicia una conversación por el usuario
        if (!$this->flujoInicioConversacionUsuario()) {
            //No se inicia un conversación pero llega un mensaje entrante
            $this->flujoMensajeEntrante();
        }
    }

    /* content -> La posición del último mensaje
     * opciones -> ¿Cuáles son las opciones que estariamos esperando del usaurio
     * flujo -> prefijo en el nombre de los mensajes
     * mensaje_error -> Nombre mensaje error
     */
    function getMensaje($content, $opciones, $flujo = "", $mensaje_error = "opcion_errada")
    {

        if (
            count($this->session) > 0 &&
            $this->session["flujo_conversacion"] == $content
        ) {
            if (!in_array($this->message, $opciones)) {
                $this->send_to_chatwoot($this->mensajes[$mensaje_error]);
            } else {
                if (isset($this->mensajes[$flujo . $this->message])) {
                    $this->session["flujo_conversacion"] = $flujo . $this->message;
                    $this->send_to_chatwoot($this->mensajes[$flujo . $this->message]);
                } else {
                    $this->session = ["flujo_conversacion" => "-1"];
                }
            }

            BotChatCenter::setMetadataConversation($this->conversation, $this->session);
            return true;
        }

        return false;
    }

    function esOpcionEsperada($content, $opciones, $mensaje_error = "opcion_errada")
    {


        if (
            count($this->session) > 0 &&
            $this->session["flujo_conversacion"] == $content
        ) {
            Log::alert(!in_array($this->message, $opciones));
            if (!in_array($this->message, $opciones)) {
                $this->send_to_chatwoot($this->mensajes[$mensaje_error]);
                return false;
            } else {
                return true;
            }
        }

        return false;
    }

    function estaFueraHorario($horario)
    {
        $fuera_horario = false;

        if (in_array($this->fecha, $this->festivos) || $this->day == 0) {//Festivos y domingos
            $fuera_horario = true;
        } else {

            if ($horario == 1) {
                if (
                    ($this->day == 6 && ($this->hour < 7 || $this->hour > 7)) ||
                    (in_array($this->day, [1, 2, 3, 4, 5]) && ($this->hour < 7 || $this->hour > 17))
                ) {
                    $fuera_horario = true;
                }
            }

        }

        return $fuera_horario;
    }
    function get_agent($team_id, $assignee_id)
    {

        //Obtenemos los miembros del equipo
        $result = ChatCenter::getMembersTeam($this->account, $team_id);

        $agents = [];

        foreach ($result as $agent) {
            //Validación fuera de línea o no
            if ($agent->availability_status != "online")
                continue;

            if ($agent->id == $assignee_id) {
                $agent = [
                    "id" => $agent->id,
                    "name" => $agent->name,
                    "email" => ""
                ];
                return $agent;
            }

            array_push($agents, $agent);
        }

        $agent = ["id" => "", "name" => ""];

        //Selección aleatoria de un agente
        if (count($agents) > 0) {
            $index = random_int(0, count($agents) - 1);
            $agent = [
                "id" => $agents[$index]->id,
                "name" => $agents[$index]->name,
                "email" => $agents[$index]->email
            ];
        }

        return $agent;

    }

    function send_to_chatwoot($message)
    {

        ChatCenter::sendMessage($this->account, $this->conversation, $message);
    }

    function assignee_agent($team_id, $agent_id)
    {
        ChatCenter::assigneeAgent($this->account, $this->conversation, $team_id, $agent_id);
    }

    function changeStatus($status)
    {
        ChatCenter::changeStatus($this->account, $this->conversation, $status);
    }

    private function getIdUserCrm($email)
    {

        $mysql = "SELECT rel_email.bean_id bean_id
                FROM email_addr_bean_rel rel_email
                LEFT JOIN email_addresses email ON rel_email.email_address_id = email.id AND rel_email.deleted = 0
                JOIN users ON users.id = rel_email.bean_id AND users.status = 'Active'
                WHERE email.deleted = 0 AND rel_email.bean_module = 'Users'
                AND email.email_address = '{$email}' LIMIT 1";

        $result = DB::select($mysql);

        foreach ($result as $row) {
            return $row->bean_id;
        }
    }
    private function addLabel($newLabel)
    {
        if (!in_array($newLabel, $this->labels)) {
            array_push($this->labels, $newLabel);
            return true; // Elemento agregado al array
        }
        return false; // Elemento ya estaba en el array
    }

    private function deleteLabel($oldLabel)
    {
        $index = array_search($oldLabel, $this->labels);
        if ($index !== false) {
            unset($this->labels[$index]);
            return true; // Elemento encontrado y eliminado
        }
        return false; // Elemento no encontrado
    }

    public function SentPacienteToCRM($paciente)
    {
        Log::alert($paciente);
        $modulo = "Contacts";
        //$filtro = "filter[numero_documento_c][eq]=" . $paciente['numero_documento_c'];
        $filtro = "(numero_documento_c = '{$paciente['numero_documento_c']}' OR phone_mobile LIKE '%{$paciente['phone_mobile']}%')";

        $idCliente = $this->suitecrm->CrearActualizarRegistroCRM($modulo, $filtro, $paciente);

        return $idCliente;
    }

    /*
     * Función existeSolicitudAnterior
     * Nos permite validar si el usuario que esta desarrollando el flujo de donantes, ya habia realizado una solicitud anterior .
     */
    function validarCorreoElectronico($correo)
    {
        // Patrón de expresión regular para validar el correo electrónico
        $patron = '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/';

        // Usar la función preg_match para verificar si el correo cumple con el patrón
        if (preg_match($patron, $correo)) {
            return true; // El correo es válido
        } else {
            return false; // El correo no es válido
        }
    }

}