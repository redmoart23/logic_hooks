<?php
if(!defined('sugarEntry') || !sugarEntry) die('Not A Valid Entry Point');

/**
 * Lógica hooks para incluir botón de reportes en el Home de SuiteCRM
 * Este archivo debe ser incluido en la configuración de SuiteCRM
 */

// Hook para incluir el botón de reportes en el Home
$hook_array['after_ui_frame'] = array();
$hook_array['after_ui_frame'][] = array(
    1, // Prioridad
    'Incluir botón de reportes en Home', // Descripción
    'custom/modules/Home/ReportesButtonHook.php', // Archivo a ejecutar
    'ReportesButtonHook', // Clase
    'includeReportesButton' // Método
);

// Hook alternativo para el dashboard
$hook_array['after_ui_frame'][] = array(
    2, // Prioridad
    'Incluir botón de reportes en Dashboard', // Descripción
    'custom/modules/Home/ReportesButtonHook.php', // Archivo a ejecutar
    'ReportesButtonHook', // Clase
    'includeReportesButtonDashboard' // Método
);
?>

