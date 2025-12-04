<?php
$handle = curl_init();

$url = "https://tableau.tenebit.co/trusted";

// Array with the fields names and values.
// The field names should match the field names in the form.

$postData = array(
    'username' => 'admin',
    'client_ip' => $_SERVER['REMOTE_ADDR'] // $_SERVER['HTTP_X_FORWARDED_FOR']
);

curl_setopt_array(
    $handle,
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


if (isset($_GET["reporte"])) {

    switch ($_GET["reporte"]) {
        case "medios":
            //$url = "http://tableau.tenebit.co/trusted/$data/views/ReporteAdquirir/MEDIOS?iframeSizedToWindow=true&:toolbar=no&:embed=y&:showAppBanner=false&:display_count=no&:showVizHome=no&:origin=viz_share_link";
            $url = "https://tableau.tenebit.co/trusted/$data/views/ReporteAdquirir/MEDIOS?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&:display_count=no&:showVizHome=no&:origin=viz_share_link";
            break;
        case "indicadores":
            $url = "https://tableau.tenebit.co/trusted/$data/views/ReporteAdquirir/INDICADORES?iframeSizedToWindow=true&:toolbar=no&:embed=y&:showAppBanner=false&:display_count=no&:showVizHome=no&:origin=viz_share_link";

            break;
        case "seguimiento":
            $url = "https://tableau.tenebit.co/trusted/$data/views/ReporteAdquirir/SEGUIMIENTO?iframeSizedToWindow=true&:toolbar=no&:embed=y&:showAppBanner=false&:display_count=no&:showVizHome=no&:origin=viz_share_link";

            break;
        case "actividades":
            $url = "https://tableau.tenebit.co/trusted/$data/views/ReporteActividades/Actividades?iframeSizedToWindow=true&:toolbar=no&:embed=y&:showAppBanner=false&:display_count=no&:showVizHome=no&:origin=viz_share_link";
            break;
        case "precios":
            $url = "https://tableau.tenebit.co/trusted/$data/views/CompetenciaAdquirir/Precios?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&:display_count=no&:showVizHome=no&:origin=viz_share_link";
            break;
        case "competencia":
            $url = "https://tableau.tenebit.co/trusted/$data/views/CompetenciaAdquirir/Paneldecompetencia?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&:display_count=no&:showVizHome=no&:origin=viz_share_link";
            break;
        case "tarea_sin_fecha_vencimiento":
            $url = "https://tableau.tenebit.co/trusted/$data/views/ReporteActividades/Tareassinfechavencimiento?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&:display_count=no&:showVizHome=no&:origin=viz_share_link";
            break;
        case  "indicadores_mercadeo":
            $url = "https://tableau.tenebit.co/trusted/$data/views/ReporteIndicadoresMercadeo/IndicadoresMercadeo?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&:display_count=no&:showVizHome=no&:origin=viz_share_link";
            break;
        case  "top_3":
            $url = "https://tableau.tenebit.co/trusted/$data/views/ReporteIndicadoresMercadeo/Top3?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&:display_count=no&:showVizHome=no&:origin=viz_share_link";
            break;
        case  "cuadros":
            $url = "https://tableau.tenebit.co/trusted/$data/views/ReporteIndicadoresMercadeo/Cuadros?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&:display_count=no&:showVizHome=no&:origin=viz_share_link";
            break;
        case "indicadores_comercial":
            $url = "https://tableau.tenebit.co/trusted/$data/views/Reporteindicadorescomercial/IndicadoresComercial?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&:display_count=no&:showVizHome=no&:origin=viz_share_link";
            break;
        case "gerencia_proyectos":
            //      $url= "https://tableau.tenebit.co/trusted/$data/views/GerenciayCartera/DashboardCarteraVentas?iframeSizedToWindow=true&:embed=y&:showAppBanner=true&:display_count=no&:showVizHome=no&:origin=viz_share_link";
            $url = "https://tableau.tenebit.co/trusted/$data/views/GerenciayCarteraSINDISPONIBILIDADES/DashboardCarteraVentas?iframeSizedToWindow=true&:embed=y&:showAppBanner=true&:display_count=no&:showVizHome=no&:origin=viz_share_link";
            break;
        case "informes_cartera":
            $url = "https://tableau.tenebit.co/trusted/$data/views/InformesCartera/Dashboard1?iframeSizedToWindow=true&:embed=y&:showAppBanner=false&:display_count=no&:showVizHome=no&:origin=viz_share_link";
            break;
    }
}

header("Location: $url");
die();
