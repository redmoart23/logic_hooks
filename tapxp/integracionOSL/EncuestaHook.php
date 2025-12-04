<?php
class EncuestaHook {
    public function enviarAN8N($bean, $event, $arguments) {
        $url = "https://n8n.tenebit.co/webhook-test/43101266-6c03-4878-92cc-73ccca331fe9";
        $data = [
            "id" => $bean->id,
            "name" => $bean->name,
            "description" => $bean->description,
        ];
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_exec($ch);
        curl_close($ch);
    }
}
