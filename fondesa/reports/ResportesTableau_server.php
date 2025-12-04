<?php
if(!defined('sugarEntry') || !sugarEntry) die('Not A Valid Entry Point');

$handle = curl_init();

$url = "https://tableau.tenebit.co/trusted";

// Array with the fields names and values.
// The field names should match the field names in the form.

$postData = array(
  'username' => 'admin',
  'client_ip' =>  $_SERVER['REMOTE_ADDR'],
);

curl_setopt_array($handle,
  array(
    CURLOPT_URL => $url,
     // Enable the post response.
    CURLOPT_POST       => true,
    // The data to transfer with the response.
    CURLOPT_POSTFIELDS => $postData,
    CURLOPT_RETURNTRANSFER     => true,
  )
);

$data = curl_exec($handle);

curl_close($handle);

global $current_user;

$nombre_vendedor = $current_user->first_name." ".$current_user->last_name;


if($_GET["reporte"]=="comercial"){
  $url = "https://tableau.tenebit.co/trusted/$data/views/DemoFondesa/TableroControl?iframeSizedToWindow=true&:toolbar=no&:embed=y&:showAppBanner=false&order=contentTypeOrder:asc,name:asc&:display_count=no&:showVizHome=no&:origin=viz_share_link";
}

if($_GET["reporte"]=="ventas"){
  $url = "https://tableau.tenebit.co/trusted/$data/views/Informedeventas/Informedeventas?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&order=contentTypeOrder:asc,name:asc&:display_count=no&:showVizHome=no&:origin=viz_share_link";
}
if($_GET["reporte"]=="pqrs"){
  $url = "https://tableau.tenebit.co/trusted/$data/views/InformePQRS/InformePQRS?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&order=contentTypeOrder:asc,name:asc&:display_count=no&:showVizHome=no&:origin=viz_share_link";
}

if($_GET["reporte"]=="efectividad"){
  $url = "https://tableau.tenebit.co/trusted/$data/views/Informeefectividad/Informemedicindeefectividad?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&order=contentTypeOrder:asc,name:asc&:display_count=no&:showVizHome=no&:origin=viz_share_link";
}
if($_GET["reporte"]=="pqrs_nps"){
  $url = "https://tableau.tenebit.co/trusted/$data/views/PQRSyneps/InformacinPQRSyNPS?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&order=contentTypeOrder:asc,name:asc&:display_count=no&:showVizHome=no&:origin=viz_share_link";
}
if($_GET["reporte"]=="auditoria_clientes"){
  $url = "https://tableau.tenebit.co/trusted/$data/views/InformeAuditoriav3/Informeauditoriav3?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&order=contentTypeOrder:asc,name:asc&:display_count=no&:showVizHome=no&:origin=viz_share_link";
}

header("Location: $url");
die();