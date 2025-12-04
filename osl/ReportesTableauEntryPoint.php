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

//https://tableau.tenebit.co/#/views/InformeTapxp/Dashboard1?:iid=2

if($_GET["reporte"]=="tapxp"){
    $url = "https://tableau.tenebit.co/trusted/$data/views/InformeTapxp/Dashboard1?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&order=contentTypeOrder:asc,name:asc&:display_count=no&:showVizHome=no&:origin=viz_share_link";
}
if($_GET["reporte"]=="OSL3cx"){
    $url = "https://tableau.tenebit.co/trusted/$data/views/OSL3cx/Dashboard1?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&order=contentTypeOrder:asc,name:asc&:display_count=no&:showVizHome=no&:origin=viz_share_link";
}
if($_GET["reporte"]=="3cx"){
  $url = "https://tableau.tenebit.co/trusted/$data/views/Informe3cxOSL/Informellamadas3cx?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&order=contentTypeOrder:asc,name:asc&:display_count=no&:showVizHome=no&:origin=viz_share_link";
}
if($_GET["reporte"]=="Gestiones"){
  $url = "https://tableau.tenebit.co/trusted/$data/views/InfGestionesOSL/Gestiones?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&order=contentTypeOrder:asc,name:asc&:display_count=no&:showVizHome=no&:origin=viz_share_link";
}
if($_GET["reporte"]=="pqrs"){
  $url = "https://tableau.tenebit.co/trusted/$data/views/OSLPQRS/Dashboard1?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&order=contentTypeOrder:asc,name:asc&:display_count=no&:showVizHome=no&:origin=viz_share_link";
}
if($_GET["reporte"]=="encuestas"){
  $url = "https://tableau.tenebit.co/trusted/$data/views/InformeEncuestasOSL/DashboardSatisfaccion?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&order=contentTypeOrder:asc,name:asc&:display_count=no&:showVizHome=no&:origin=viz_share_link";
}
if($_GET["reporte"]=="facturacion"){
  $url = "https://tableau.tenebit.co/trusted/$data/views/OSL_Facturasv2/Facturacin?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&order=contentTypeOrder:asc,name:asc&:display_count=no&:showVizHome=no&:origin=viz_share_link";
}
if($_GET["reporte"]=="mercadeo"){
  $url = "https://tableau.tenebit.co/trusted/$data/views/OSL_Facturasv2/Re-marketing?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&order=contentTypeOrder:asc,name:asc&:display_count=no&:showVizHome=no&:origin=viz_share_link";
}
if($_GET["reporte"]=="terceros"){
  $url = "https://tableau.tenebit.co/trusted/$data/views/OSL_Facturasv2/DashboardTerceros?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&order=contentTypeOrder:asc,name:asc&:display_count=no&:showVizHome=no&:origin=viz_share_link";
}
if($_GET["reporte"]=="presupuestos"){
  $url = "https://tableau.tenebit.co/trusted/$data/views/PresupuestosOSL/Dashboard1?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&order=contentTypeOrder:asc,name:asc&:display_count=no&:showVizHome=no&:origin=viz_share_link";
}
if($_GET["reporte"]=="reporteConfirmaciones"){
  $url = "https://tableau.tenebit.co/trusted/$data/views/ReporteConfirmaciones/Confirmaciones?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&order=contentTypeOrder:asc,name:asc&:display_count=no&:showVizHome=no&:origin=viz_share_link";
}
if($_GET["reporte"]=="informeSatisfaccionSura"){
  $url = "https://tableau.tenebit.co/trusted/$data/views/EncuestasequiposSandra/DashboardSatisfaccionSandra?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&order=contentTypeOrder:asc,name:asc&:display_count=no&:showVizHome=no&:origin=viz_share_link";
}
if($_GET["reporte"]=="informeSatisfaccionParticular"){
  $url = "https://tableau.tenebit.co/trusted/$data/views/EncuestasequiposLuisa/DashboardSatisfaccionLuisa?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&order=contentTypeOrder:asc,name:asc&:display_count=no&:showVizHome=no&:origin=viz_share_link";
}
if($_GET["reporte"]=="remarketing"){
  $url = "https://tableau.tenebit.co/trusted/$data/views/Facturacionv2YRemarketingOSL/Re-marketing?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&order=contentTypeOrder:asc,name:asc&:display_count=no&:showVizHome=no&:origin=viz_share_link";
}

header("Location: $url");
die();