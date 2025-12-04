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
        "0" => "Bienvenido a Medicina Integral S.A.S,
Salud con propósito, atención con corazón.
Estimado usuario. Por motivos de calidad, su mensaje será grabado y eventualmente monitoreado. Los datos personales serán protegidos conforme a la ley 1581 de 2012.

A continuación, lea atentamente las opciones disponibles en nuestro menú:\n
Si es usuario Magisterio marque 1
Si es usuarios Nueva EPS marque 2
Si desea contactarse o información sobre los  Equipos de cuidado integral de la Salud (ECIS-M) marque 3

Escriba el número del servicio que requiere: 👇",

        "opcion_errada" => "Lo sentimos, no reconocemos la opción que estás marcando. Recuerda digitar únicamente el número de la opción que deseas. O marca0 para volver al menú principal",

        //Opción 1
        "1" => "Al marcar 1, usuario Magisterio para ayudarnos a dirigir su mensaje al área encargada, por favor, indique el motivo de su solicitud
1.Cita médica
2.Cancelación de citas
3.Programación Quirúrgica
4.Programación de Terapias
5.Transcripciones y Autorizaciones
6.Información sobre servicios

Marca 0️⃣ si desea volver al menú principal.
Escriba el número del servicio que requiere: 👇",

        "opcion_errada" => "Lo sentimos, no reconocemos la opción que estás marcando. Recuerda digitar únicamente el número de la opción que deseas. Marca 0para volver al menú principal.",

        //Opción 1 -> 1 y 5
        "1.1" => "Por favor haznos saber cómo podemos ayudarte para tu solicitud. Completa la siguiente información.

- Tipo y Número de Identificación.
- Nombre Completo
- Municipio
- Correo electrónico
- Numero de Celular
- Especialidad que solicita
- Archivo en pdf de Historia Clínica y Orden Médica si lo requiere
- Jornada am/pm que desea que le agenden la Cita.

Por favor realizar la solicitud una sola vez y esperar el turno; en caso de volver a escribir, se reinicia el turno. En el transcurso del día se le envía lainformación solicitada.
Para lograr esto, le solicitamos amablemente que complete la información requerida. Esto nos permitirá comprender mejor sus necesidades y brindarle una solución más rápida.
Recuerde que los mensajes se responden por orden de llegada, nuestros horarios de atención son lunes a viernes de 8:00 am y 6:00 pm Y los sábados de 8:00 ama 12:00 pm.

Marca 0️⃣ si desea volver al menú principal.",

        //Opción 1 -> 2
        "1.2" => "Por favor haznos saber cómo podemos ayudarte para tu solicitud. Completa la siguiente información.

- Tipo y Número de Identificación.
- Nombre Completo
- Motivo de Cancelación
- Tipo de servicio que desea cancelar.

Por favor realizar la solicitud una sola vez y esperar el turno; en caso de volver a escribir, se reinicia el turno. En el transcurso del día se le envía lainformación solicitada.
Para lograr esto, le solicitamos amablemente que complete la información requerida. Esto nos permitirá comprender mejor sus necesidades y brindarle una solución más rápida.
Recuerde que los mensajes se responden por orden de llegada, nuestros horarios de atención son lunes a viernes de 8:00 am y 6:00 pm Y los sábados de 8:00 ama 12:00 pm.

Marca 0️⃣ si desea volver al menú principal.",

        //Opción 1 -> 2
        "1.3" => "Por favor haznos saber cómo podemos ayudarte para tu solicitud. Completa la siguiente información.
- Tipo y Número de Identificación.
- Nombre Completo
- Correo electrónico
- Numero de Celular
- Anexar en pdf Autorización, historia clínica del cirujano y valoración de anestesia, laboratorios y/o imagenología.

Por favor realizar la solicitud una sola vez y esperar el turno; en caso de volver a escribir, se reinicia el turno. En el transcurso del día se le envía lainformación solicitada.
Para lograr esto, le solicitamos amablemente que complete la información requerida. Esto nos permitirá comprender mejor sus necesidades y brindarle una solución más rápida.
Recuerde que los mensajes se responden por orden de llegada, nuestros horarios de atención son lunes a viernes de 8:00 am y 6:00 pm Y los sábados de 8:00 ama 12:00 pm.

Marca 0️⃣ si desea volver al menú principal.",

        //Opción 1 -> 4
        "1.4" => "Por favor haznos saber cómo podemos ayudarte para tu solicitud. Completa la siguiente información.
- Tipo y Número de Identificación.
- Nombre Completo
- Correo electrónico
- Numero de Celular
- Tipo de terapia que solicita
- Archivo en pdf de Historia Clínica y Orden Médica
- Jornada am/pm que desea que le agenden la terapia.

Por favor realizar la solicitud una sola vez y esperar el turno; en caso de volver a escribir, se reinicia el turno. En el transcurso del día se le envía lainformación solicitada.
Para lograr esto, le solicitamos amablemente que complete la información requerida. Esto nos permitirá comprender mejor sus necesidades y brindarle una solución más rápida.
Recuerde que los mensajes se responden por orden de llegada, nuestros horarios de atención son lunes a viernes de 8:00 am y 6:00 pm Y los sábados de 8:00 ama 12:00 pm.

Marca 0️⃣ si desea volver al menú principal.",

        //Opción 1 -> 6
        "1.6" => "1. Medicamentos:
Usuario magisterio si quieres contactarte para el operador logístico contratado por FOMAG Ramedicas
numero de teléfono: +57 317 472 6401
correo electrónico: atencion1fomag@ramedicas.com

    2.Incapacidades
Usuario magisterio si se encuentra incapacitado a partir del 1 de  mayo, debe dirigirse a través del siguiente correo Incapacidadesfomag@fiduprevisora.com.co a la Fiduprevisora para que le apliquen el TRÁMITE DE INCAPACIDAD en la plataforma humano en linea.

    3.Afiliaciones
Usuario magisterio para afiliaciones pueden contactarse al siguiente correo afiliciacionynovedades@fidurevisora.com.co o puede dirigirse a la Calle 26 #3-38(Local 3)

    4.Horarios
Nuestro horario de atención es de lunes a viernes de 8am a 6pm y sábados de 8am a 12pm. Esperamos su mensaje en esa franja horaria, estaremos atentos a ayudarle.

    5.Reembolso
los servicios para todos los afiliados al FOMAG está a cargo de Fiduprevisora,  para obtener información sobre la cobertura de los traslados puede acceder ala página webwww.fomag.gov.co  o comunicarse a la línea 018000160500 y las solicitudes de reembolso deben ser enviadas al correo: reembolsosfomag@fiduprevisora.com.co

    6.Tutelas
Usuario magisterio todas las tutelas se deben radicar al siguiente correo notjudicial@fiduprevisora.com.co",

        "HCyOM" => "Hola, por favor, anexa tu Historia Clínica y la Orden Médica para poder continuar con tu proceso. Muchas gracias.
¡Gracias por contactarnos! Ya te estamos contactando con un asesor para realizar tu gestión. Te atenderemos en brevedad.",

        "Documento" => "Para proporcionale un mejor servicio, por favor digite su numero de identificación.",
        //Opción 2
        "2" => "Al marcar 2, Usuario Nueva EPS para ayudarnos a dirigir su mensaje al área encargada, por favor, indique el motivo de su solicitud

1.Cita médica
2.Cancelación de citas
3.Programación Quirúrgica
4.Programación de Terapias
5.Autorizaciones/ Transcripciones de Imagenología y Laboratorio

Marca 0️⃣ si desea volver al menú principal.
Escriba el número del servicio que requiere: 👇",

"2.1" => "Por favor haznos saber cómo podemos ayudarte para tu solicitud. Completa la siguiente información.

- Tipo y Número de Identificación.
- Nombre Completo
- Municipio
- Correo electrónico
- Numero de Celular
- Especialidad que solicita
- Archivo en pdf de Historia Clínica y Orden Médica si lo requiere
- Jornada am/pm que desea que le agenden la Cita.

Por favor realizar la solicitud una sola vez y esperar el turno; en caso de volver a escribir, se reinicia el turno. En el transcurso del día se le envía lainformación solicitada.
Para lograr esto, le solicitamos amablemente que complete la información requerida. Esto nos permitirá comprender mejor sus necesidades y brindarle una solución más rápida.
Recuerde que los mensajes se responden por orden de llegada, nuestros horarios de atención son lunes a viernes de 8:00 am y 6:00 pm Y los sábados de 8:00 ama 12:00 pm.

Marca 0️⃣ si desea volver al menú principal.",

"2.5" => "Por favor haznos saber cómo podemos ayudarte para tu solicitud. Completa la siguiente información.

- Tipo y Número de Identificación.
- Nombre Completo
- Municipio
- Correo electrónico
- Numero de Celular
- Especialidad que solicita
- Archivo en pdf de Historia Clínica y Orden Médica si lo requiere
- Jornada am/pm que desea que le agenden la Cita.

Por favor realizar la solicitud una sola vez y esperar el turno; en caso de volver a escribir, se reinicia el turno. En el transcurso del día se le envía lainformación solicitada.
Para lograr esto, le solicitamos amablemente que complete la información requerida. Esto nos permitirá comprender mejor sus necesidades y brindarle una solución más rápida.
Recuerde que los mensajes se responden por orden de llegada, nuestros horarios de atención son lunes a viernes de 8:00 am y 6:00 pm Y los sábados de 8:00 ama 12:00 pm.

Marca 0️⃣ si desea volver al menú principal.",

"2.2" => "Por favor haznos saber cómo podemos ayudarte para tu solicitud. Completa la siguiente información.

- Tipo y Número de Identificación.
- Nombre Completo
- Motivo de Cancelación
- Tipo de servicio que desea cancelar.

Por favor realizar la solicitud una sola vez y esperar el turno; en caso de volver a escribir, se reinicia el turno. En el transcurso del día se le envía lainformación solicitada.
Para lograr esto, le solicitamos amablemente que complete la información requerida. Esto nos permitirá comprender mejor sus necesidades y brindarle una solución más rápida.
Recuerde que los mensajes se responden por orden de llegada, nuestros horarios de atención son lunes a viernes de 8:00 am y 6:00 pm Y los sábados de 8:00 ama 12:00 pm.

Marca 0️⃣ si desea volver al menú principal.",

        //Opción 1 -> 2
        "2.3" => "Por favor haznos saber cómo podemos ayudarte para tu solicitud. Completa la siguiente información.
- Tipo y Número de Identificación.
- Nombre Completo
- Correo electrónico
- Numero de Celular
- Anexar en pdf Autorización, historia clínica del cirujano y valoración de anestesia, laboratorios y/o imagenología.

Por favor realizar la solicitud una sola vez y esperar el turno; en caso de volver a escribir, se reinicia el turno. En el transcurso del día se le envía lainformación solicitada.
Para lograr esto, le solicitamos amablemente que complete la información requerida. Esto nos permitirá comprender mejor sus necesidades y brindarle una solución más rápida.
Recuerde que los mensajes se responden por orden de llegada, nuestros horarios de atención son lunes a viernes de 8:00 am y 6:00 pm Y los sábados de 8:00 ama 12:00 pm.

Marca 0️⃣ si desea volver al menú principal.",

"2.4" => "Por favor haznos saber cómo podemos ayudarte para tu solicitud. Completa la siguiente información.
- Tipo y Número de Identificación.
- Nombre Completo
- Correo electrónico
- Numero de Celular
- Tipo de terapia que solicita
- Archivo en pdf de Historia Clínica y Orden Médica
- Jornada am/pm que desea que le agenden la terapia.

Por favor realizar la solicitud una sola vez y esperar el turno; en caso de volver a escribir, se reinicia el turno. En el transcurso del día se le envía lainformación solicitada.
Para lograr esto, le solicitamos amablemente que complete la información requerida. Esto nos permitirá comprender mejor sus necesidades y brindarle una solución más rápida.
Recuerde que los mensajes se responden por orden de llegada, nuestros horarios de atención son lunes a viernes de 8:00 am y 6:00 pm Y los sábados de 8:00 ama 12:00 pm.

Marca 0️⃣ si desea volver al menú principal.",

//Opción 3
"3" => "Al marcar 3, Si desea contactarse o información sobre los  Equipos de cuidado integral de la Salud (ECIS-M).

1.Solicita el Agendamiento de la visita a tu familia por parte de ECIS.
2.Valida la identidad de un ECIS.
",

// Opcion 3-1 
"3.1" => "
Hola, usuario.
Por favor, para hacer efectiva tu solicitud, te pedimos que nos compartas la siguiente información:

Tipo y Número de Identificación.
Nombre Completo
Correo electrónico
Numero de Celular 
Dirección de residencia, incluyendo Barrio, vereda o corregimiento, y municipio.


Marca 0️⃣ si deseas volver al menú principal.

Escriba el número del servicio que requiere: 👇

Nota: Por favor realizar la solicitud una sola vez y esperar el turno; en caso de volver a escribir, se reinicia el turno. En el transcurso del día se le envía la información solicitada. Le agradecemos su interés en nuestros servicios y deseamos ofrecerle una atención personalizada y eficaz. Para lograr esto, le solicitamos amablemente que complete la información requerida. 

Esto nos permitirá comprender mejor sus necesidades y brindarle una solución más rápida.



Recuerde que los mensajes se responden por orden de llegada, nuestros horarios de atención son lunes a viernes de 8:00 am y 6:00 pm Y los sábados de 8:00 am a 12:00 pm. 
",

// Opcion 3-2
"3.2"=>"Ingresa a nuestra página web https://medicinaintegralsa.com/convenio-magisterio/, desliza hacia abajo y encontrarás información sobre ECIS.

Nota: Por favor realizar la solicitud una sola vez y esperar el turno; en caso de volver a escribir, se reinicia el turno. En el transcurso del día se le envía la información solicitada. Le agradecemos su interés en nuestros servicios y deseamos ofrecerle una atención personalizada y eficaz. Para lograr esto, le solicitamos amablemente que complete la información requerida. 

Esto nos permitirá comprender mejor sus necesidades y brindarle una solución más rápida.



Recuerde que los mensajes se responden por orden de llegada, nuestros horarios de atención son lunes a viernes de 8:00 am y 6:00 pm Y los sábados de 8:00 am a 12:00 pm. 
",


        "opcion_errada" => "Lo sentimos, no reconocemos la opción que estás marcando. Recuerda digitar únicamente el número de la opción que deseas. Marca 0para volver al menú principal.",


        "fin_atencion" => "¡Gracias por contactarnos! Ya te estamos comunicando con un asesor para realizar tu gestión. Te atenderemos en brevedad.",
        //"opcion_errada" => "Lo sentimos, no reconocemos la opción que estás marcando. Recuerda digitar únicamente el número de la opción que deseas. Marca0 para volver al menú principal.",

        ////////////////////////////////////

        "fuera_horario" => "Gracias por comunicarse a Medicina Integral S.A.S. En el momento no estamos disponibles.Le recordamos que nuestro horario de atención es de lunes a viernes de 8am a 6pm y sábados de 8am a 12pm.Esperamos su mensaje en esa franja horaria, estaremos atentos a ayudarle."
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
            "16/10/2023",
            "06/11/2023",
            "13/11/2023",
            "08/12/2023",
            "25/12/2023"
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
        if(($message_type == 0 && $message == "0") || ($message_type == 0 && $event == "conversation_status_changed" && $status == "open")
        || ($event == "conversation_created" && $message_type == 0)) {

                //$this->session[$conversation] = "0";
                //file_put_contents($archivo, json_encode($this->session));
                //$this->send_to_chatwoot($account, $conversation, $this->mensajes["0"]);


                //$this->session[$conversation] = "-1";
                //file_put_contents($archivo, json_encode($this->session));
                //$this->send_to_chatwoot($account, $conversation, $this->mensajes["0"]);


            if (($day == 6 && ($hour < 8 || $hour > 12)) || (in_array($day, [1, 2, 3, 4, 5]) && ($hour < 8 || $hour > 18))) {
            //     //if(in_array($fecha, $festivos) || $day == 0 || $day == 5 || $hour < 6 || $hour > 16.30) {
            //     //$this->send_to_chatwoot($account, $conversation, $this->mensajes["fuera_horario"]);
            //     $this->changeStatus($account, $conversation, "resolved");
            } else {
                $this->session[$conversation] = "0";
                $this->send_to_chatwoot($account, $conversation, $this->mensajes["0"]);
                file_put_contents($archivo, json_encode($this->session));
                //$this->session[$conversation] = "0";
                //$this->send_to_chatwoot($account, $conversation, $this->mensajes["0"]);

                // Guardar los datos actualizados en el archivo JSON
                file_put_contents($archivo, json_encode($this->session));
            }
        } else if ($message_type == "0") {

            // Validación de horario
            if (($day == 6 && ($hour < 8 || $hour > 12)) || (in_array($day, [1, 2, 3, 4, 5]) && ($hour < 8 || $hour > 18))) {
                $this->send_to_chatwoot($account, $conversation, $this->mensajes["fuera_horario"]);
                $this->session[$conversation] = "fuera_horario";
                file_put_contents($archivo, json_encode($this->session));
                $this->changeStatus($account, $conversation, "resolved");
            } else {
                // Menú principal
                if ($this->getMensaje("0", ['0', '1', '2', '3'], $message, "", $account, $conversation)) {
                    //$this->session[$conversation] = $message;
                    //file_put_contents($archivo, json_encode($this->session));
                    //$this->session[$conversation] = "0";
                    //file_put_contents($archivo, json_encode($this->session));
                        //$this->session[$conversation] = $message;
                        //$file_put_contents($archivo, json_encode($this->session));
                    if ($message == "1") {
                        $team_id = 1139;
                        $this->send_to_chatwoot($account, $conversation, $this->mensajes["1"]);
                    } elseif ($message == "2") {
                        $team_id = 1142;
                        $this->send_to_chatwoot($account, $conversation, $this->mensajes["2"]);
                    }
                    elseif ($message == "3") {
                        $team_id = 1073; // TODO: Cambiar a al equipo correcto
                        $this->send_to_chatwoot($account, $conversation, $this->mensajes["3"]);
                    }

                }

                // Opción 1: Submenú
                else if ($this->getMensaje("1", ['0', '1', '2', '3', '4', '5', '6'], $message, "1.", $account, $conversation)) {
                    //$this->session[$conversation] = "1.";
                    //file_put_contents($archivo, json_encode($this->session));
                    if (in_array($message, ["1", "5"])) {
                        $this->session[$conversation] = "1.1";
                        $this->send_to_chatwoot($account, $conversation, $this->mensajes["1.1"]);
                    } elseif ($message == "2") {
                        $this->session[$conversation] = "1.2";
                        $this->send_to_chatwoot($account, $conversation, $this->mensajes["1.2"]);
                    } elseif ($message == "3") {
                        $this->session[$conversation] = "1.3";
                        $this->send_to_chatwoot($account, $conversation, $this->mensajes["1.3"]);
                    } elseif ($message == "4") {
                        $this->session[$conversation] = "1.4";
                        $this->send_to_chatwoot($account, $conversation, $this->mensajes["1.4"]);
                    } elseif ($message == "6") {
                        $this->session[$conversation] = "1.6";
                        $this->send_to_chatwoot($account, $conversation, $this->mensajes["1.6"]);
                    }
                    file_put_contents($archivo, json_encode($this->session));
                }

                // Opción 2: Submenú
                else if ($this->getMensaje("2", ['0', '1', '2', '3', '4', '5'], $message, "2.", $account, $conversation)) {
                    //$this->session[$conversation] = "2.";
                    //file_put_contents($archivo, json_encode($this->session));
                    if ($message == "1") {
                        $this->session[$conversation] = "2.1";
                        $this->send_to_chatwoot($account, $conversation, $this->mensajes["2.1"]);  // Cambié a "2.1"
                    } elseif ($message == "2") {
                        $this->session[$conversation] = "2.2";
                        $this->send_to_chatwoot($account, $conversation, $this->mensajes["2.2"]);  // Cambié a "2.2"
                    } elseif ($message == "3") {
                        $this->session[$conversation] = "2.3";
                        $this->send_to_chatwoot($account, $conversation, $this->mensajes["2.3"]);  // Cambié a "2.3"
                    } elseif ($message == "4") {
                        $this->session[$conversation] = "2.4";
                        $this->send_to_chatwoot($account, $conversation, $this->mensajes["2.4"]);  // Cambié a "2.4"
                    } elseif ($message == "5") {
                        $this->session[$conversation] = "2.5";
                        $this->send_to_chatwoot($account, $conversation, $this->mensajes["2.5"]);  // Cambié a "2.5"
                    }
                    file_put_contents($archivo, json_encode($this->session));
                }
                elseif($this->getMensaje("3", ['0', '1', '2'], $message, "3.", $account, $conversation)){

                    if ($message == "1") {
                        $this->session[$conversation] = "3.1";
                        $this->send_to_chatwoot($account, $conversation, $this->mensajes["3.1"]);  // Cambié a "2.1"
                    } elseif ($message == "2") {
                        $this->session[$conversation] = "3.2";
                        $this->send_to_chatwoot($account, $conversation, $this->mensajes["3.2"]);  // Cambié a "2.2"
                    }

                    file_put_contents($archivo, json_encode($this->session));
                }
            }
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
                //$this->send_to_chatwoot($account, $conversation, $this->mensajes['opcion_errada']);
            } else {

                if (isset($this->mensajes[$flujo . $message])) {
                    $this->session[$conversation] = $message;
                    //$this->send_to_chatwoot($account, $conversation, $this->mensajes[$flujo.$message]);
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