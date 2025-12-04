<?php

namespace App\Classes;

use Illuminate\Support\Facades\Http;

class BotChatCenter
{
    private $chatwoot_url = "https://chatcenter.tenebit.co";
    private $chatwoot_bot_token = "dVZf3iVzSziqiVUGt6bDbWKa";
    private $session = [];

    private $mensajes = [
        //Menu principal
        "0" => "Hola, Bienvenido a Ferticlinic! 
Somos una clínica especializada en reproducción asistida.
Gracias por confiar en nosotros 💙.

Antes de continuar, cuéntanos:
1️⃣ Es mi primera vez en Ferticlinic ✨
2️⃣ Ya soy paciente 🩺",

        // Submenú para primera vez
        "1" => "Perfecto, marca la opción que deseas consultar👇
1️⃣. Información general 
2️⃣. Agendar cita inicial
3️⃣. Orientación sobre tratamientos",

        // Submenú para pacientes existentes
        "2" => "Perfecto, marca la opción que deseas consultar👇
1️⃣. Cita de control
2️⃣. Resultados 
3️⃣. Otros servicios",

        // Mensaje final de confirmación
        "final" => "💙 ¡Gracias por tu respuesta!
En un momento una de nuestras asesoras te atenderá con todo gusto. Mientras tanto, si deseas, puedes escribirnos brevemente tu motivo de consulta para agilizar tu atención.",

        // Submenú opciones para primera vez
        "1.1" => "Información general",
        "1.2" => "Agendar cita inicial",
        "1.3" => "Orientación sobre tratamientos",

        // Submenú opciones para pacientes existentes
        "2.1" => "Cita de control",
        "2.2" => "Resultados",
        "2.3" => "Otros servicios",

        // Mensaje para opciones erróneas
        "opcion_errada" => "Por favor selecciona una opción válida del menú mostrado."

    ];

    function chat($request)
    {

        $archivo = "metadata_chatbot.json";

        // Obtener los datos actuales del archivo JSON
        if (file_exists($archivo)) {
            $this->session = json_decode(file_get_contents($archivo), true);
        }

        $event = $request['event'];




        //Los mensajes con el evento mensaje creado traen una etiqueta de más

        if ($event == "message_created") {

            $request = $request['conversation'];
        }

        $status = $request['status']; //Estado de la conversación (Resolved, Open, ..)

        $channel = $request['channel']; //Canal por el que se recibio el mensaje

        $phone = $request['contact_inbox']['source_id']; //Número del contacto
        //Se verifica si la conversación tiene un equipo asignado
        if (isset($request['meta']['team']['id']))
            $team = $request['meta']['team']['id'];
        else
            $team = "";
        //$request = $request->messages->{0};

        $request = $request['messages']['0'];

        $message_type = $request['message_type']; // 0 -> Mensaje entrante, 1 -> Mensaje saliente

        $message = $request['content']; //Contenido del mensajes

        $conversation = $request['conversation_id']; //ID de la conversación

        $contact = $request['sender_id'];

        $account = $request['account_id']; //ID de la instancia de chat del cliente

        $assignee_id = $request['conversation']['assignee_id']; //ID agente asignado a la conversación




        //Obtenemos fecha y hora en que se recibe el mensaje

        $updated_at = new \DateTime($request['updated_at']);

        $updated_at->sub(new \DateInterval('PT5H')); //Restamos 5 horas de diferencia servidor

        $fecha = $updated_at->format("d/m/Y");

        $day = $updated_at->format("w");

        $hour = floatval($updated_at->format("H.i"));

        $festivos = [
            "13/10/2025",
            "03/11/2025",
            "17/11/2025",
            "08/12/2025",
            "25/12/2025",
            "31/12/2025"
        ];
        if (
            $event == "conversation_status_changed" && $status == "resolved"
            && isset($this->session[$conversation])
        ) {
            //array_pop($this->session[$conversation]);
            $this->session[$conversation] = "-1";
            // Guardar los datos actualizados en el archivo JSON
            file_put_contents($archivo, json_encode($this->session));
        }

        //Inicio de una conversación por parte del usuario
        if (($message_type == 0 && $message == "0") || ($message_type == 0 && $event == "conversation_status_changed" && $status == "open")
            || ($event == "conversation_created" && $message_type == 0)
        ) {
            //Verificamos fecha y horario del mensaje
            if (in_array($fecha, $festivos) || $day == 0 || ($day == 6 && ($hour < 8 || $hour > 12)) || $hour < 7 || $hour > 17) {
                //     // $this->send_to_chatwoot($account, $conversation, $this->mensajes["fuera_horario"]);
                //     // $this->changeStatus($account, $conversation,"resolved");
            } else {
                $this->session[$conversation] = "0";

                $this->send_to_chatwoot($account, $conversation, $this->mensajes["0"]);

                // Guardar los datos actualizados en el archivo JSON
                file_put_contents($archivo, json_encode($this->session));
            }
        } else if ($message_type == 0) {
            //Menu principal - Primera vez vs Paciente existente
            if ($this->getMensaje("0", ['1', '2'], $message, "", $account, $conversation)) {
                // No cambiar session aquí, se maneja en getMensaje
            }
            // Submenú para primera vez (1.1, 1.2, 1.3)
            else if ($this->getMensaje("1", ['1', '2', '3'], $message, "1.", $account, $conversation)) {
                $this->session[$conversation] = "-1";
                file_put_contents($archivo, json_encode($this->session));
                $this->send_to_chatwoot($account, $conversation, $this->mensajes["final"]);
                $team_id = 347; // Equipo para nuevos pacientes
            }
            // Submenú para pacientes existentes (2.1, 2.2, 2.3)
            else if ($this->getMensaje("2", ['1', '2', '3'], $message, "2.", $account, $conversation)) {
                $this->session[$conversation] = "-1";
                file_put_contents($archivo, json_encode($this->session));
                $this->send_to_chatwoot($account, $conversation, $this->mensajes["final"]);
                $team_id = 349; // Equipo para pacientes existentes
            }
            // }else if($this->getMensaje("1", ['1', '2', '3', '4', '5', '6', '7', '8', '9','10'], $message, "1.", $account, $conversation)){º
            //     $this->session[$conversation] = "-1";
            //     file_put_contents($archivo, json_encode($this->session));
            //     // $team_id = 30;//Servicio al cliente

            // }else if($this->getMensaje("2", ['1', '2'], $message, "2.", $account, $conversation)){
            //     $this->session[$conversation] = "-1";
            //     file_put_contents($archivo, json_encode($this->session));
            //     // if(in_array($message, ["21", "22"])){
            //     //     $team_id = 31; //Acceso
            //     // }else if(in_array($message, ["23"])){
            //     //     $this->send_to_chatwoot($account, $conversation, $this->mensajes["nueva_solicitud"]);
            //     //     array_pop($this->session[$conversation]);
            //     //     $this->changeStatus($account, $conversation,"resolved");
            //     // }else if(in_array($message, ["24", "25"])){
            //     //     $team_id = 31; //Acceso
            //     // }

            // }
        }

        if (isset($team_id)) {
            $agent = $this->get_agent($account, $team_id, $assignee_id);
            $this->assignee_agent($account, $conversation, "", $agent["id"]);
            $this->assignee_agent($account, $conversation, $team_id, "");
        }
    }

    /* content -> La posición del último mensaje
    * opciones -> ¿Cuáles son las opciones que estariamos esperando del usaurio
    * message -> El contenido del mensaje enviado por el usuario
    * account -> id cuenta del chat
    * conversation -> id de la conversación
    */
    function getMensaje($content, $opciones, $message, $flujo, $account, $conversation)
    {
        if (
            isset($this->session[$conversation]) &&
            $this->session[$conversation] == $content
        ) {

            if (!in_array($message, $opciones)) {
                $this->send_to_chatwoot($account, $conversation, $this->mensajes['opcion_errada']);
            } else {

                if (isset($this->mensajes[$flujo . $message])) {
                    $this->session[$conversation] = $message;
                    $this->send_to_chatwoot($account, $conversation, $this->mensajes[$flujo . $message]);
                } else {
                    $this->session[$conversation] = "-1";
                }
            }

            $archivo = "metadata_chatbot.json";
            // Guardar los datos actualizados en el archivo JSON
            file_put_contents($archivo, json_encode($this->session));
            return true;
        }

        return false;
    }

    function get_agent($account, $team_id, $assignee_id)
    {

        $url = "{$this->chatwoot_url}/api/v1/accounts/{$account}/teams/{$team_id}/team_members";

        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);

        $header = array(
            "Content-Type:application/json",
            "api_access_token: {$this->chatwoot_bot_token}"
        );

        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $result = json_decode(curl_exec($ch));
        curl_close($ch);

        $agents = [];

        foreach ($result as $agent) {
            // if($agent->availability_status != "online")
            //     continue;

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

    function send_to_chatwoot($account, $conversation, $message)
    {

        $url = "{$this->chatwoot_url}/api/v1/accounts/{$account}/conversations/{$conversation}/messages";

        $header = array(
            "Content-Type:application/json",
            "api_access_token: {$this->chatwoot_bot_token}"
        );

        $payload = json_encode(
            array('content' => $message)
        );

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $result = curl_exec($ch);
        curl_close($ch);
        var_dump($result);
    }

    function assignee_agent($account, $conversation, $team_id, $agent_id)
    {

        $url = "{$this->chatwoot_url}/api/v1/accounts/{$account}/conversations/{$conversation}/assignments";

        $header = array(
            "Content-Type:application/json",
            "api_access_token: {$this->chatwoot_bot_token}"
        );

        if ($team_id == "") {
            $payload = json_encode(
                array(
                    "assignee_id" => $agent_id
                )
            );
        } else {
            $payload = json_encode(
                array(
                    "team_id" => $team_id
                )
            );
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $result = curl_exec($ch);
        curl_close($ch);
    }

    function changeStatus($account, $conversation, $status)
    {

        $url = "{$this->chatwoot_url}/api/v1/accounts/{$account}/conversations/{$conversation}/toggle_status";

        $header = array(
            "Content-Type:application/json",
            "api_access_token: {$this->chatwoot_bot_token}"
        );


        $payload = json_encode(
            array(
                "status" => $status
            )
        );


        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $result = curl_exec($ch);
        curl_close($ch);
    }
}