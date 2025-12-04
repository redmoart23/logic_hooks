<?php
if(!defined('sugarEntry') || !sugarEntry) die('Not A Valid Entry Point');

// Permitir acceso desde tu app Angular (CORS)
header('Access-Control-Allow-Origin: https://tu-app-angular.com');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

// Si la solicitud es OPTIONS (preflight CORS), terminar aquí
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// === Configuración de Tableau ===
$tableau_server = "https://tableau.tenebit.co";
$tableau_trusted_url = "$tableau_server/trusted";
$tableau_username = "admin";

// === Petición del ticket ===
$handle = curl_init();
$postData = array(
  'username' => $tableau_username,
  'client_ip' => $_SERVER['REMOTE_ADDR']
);

curl_setopt_array($handle, array(
    CURLOPT_URL => $tableau_trusted_url,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $postData,
    CURLOPT_RETURNTRANSFER => true
));

$ticket = trim(curl_exec($handle));
curl_close($handle);

// Si falla el ticket
if (!$ticket || $ticket == "-1") {
    http_response_code(500);
    echo json_encode(["error" => "No se pudo obtener ticket de Tableau"]);
    exit;
}

// === Seleccionar reporte ===
$reporte = $_GET["reporte"] ?? '';
$views = [
    "comercial" => "DemoFondesa/TableroControl",
    "ventas" => "Informedeventas/Informedeventas",
    "pqrs" => "InformePQRS/InformePQRS",
    "efectividad" => "Informeefectividad/Informemedicindeefectividad",
    "pqrs_nps" => "PQRSyneps/InformacinPQRSyNPS",
    "auditoria_clientes" => "InformeAuditoriav3/Informeauditoriav3"
];

// Validar reporte
if (!isset($views[$reporte])) {
    http_response_code(400);
    echo json_encode(["error" => "Reporte no válido"]);
    exit;
}

// === Construir URL final ===
$final_url = "$tableau_server/trusted/$ticket/views/" . $views[$reporte] .
             "?iframeSizedToWindow=true&:toolbar=no&:embed=y&:showAppBanner=false&:display_count=no&:showVizHome=no";

echo json_encode([
    "url" => $final_url,
    "ticket" => $ticket
]);
