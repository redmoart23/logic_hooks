<?php

$hook_version = 1;
$hook_array = array();

$hook_array['after_save'] = array();

$hook_array['after_save'][] = array(
    1,
    'Enviar encuesta a n8n',
    'custom/modules/tb11_respuesta_json/hooks/EncuestaHook.php',
    'EncuestaHook',
    'enviarAN8N'
);
