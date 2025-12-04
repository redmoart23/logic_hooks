<?php
if(!defined('sugarEntry') || !sugarEntry) die('Not A Valid Entry Point');

/**
 * Configuración de enlaces de reportes por grupo de seguridad
 * Este archivo define qué enlace de reporte debe ver cada usuario según su grupo
 */
$config_reportes = array(
    // Grupo de seguridad: enlace correspondiente
    'admin' => 'https://prevenfrac-crm.tenebit.co/index.php?entryPoint=ReportesTableauEntryPoint&reporte=informeRems',
    'vendedores' => 'https://prevenfrac-crm.tenebit.co/index.php?entryPoint=ReportesTableauEntryPoint&reporte=informeRems',
    'gerentes' => 'https://prevenfrac-crm.tenebit.co/index.php?entryPoint=ReportesTableauEntryPoint&reporte=informeRems',
    'supervisores' => 'https://prevenfrac-crm.tenebit.co/index.php?entryPoint=ReportesTableauEntryPoint&reporte=informeRems',
    // Agregar más grupos según sea necesario
    'default' => 'https://prevenfrac-crm.tenebit.co/index.php?entryPoint=ReportesTableauEntryPoint&reporte=informeRems'
);

/**
 * Función para obtener el enlace según el grupo de seguridad del usuario
 * @param object $current_user Usuario actual de SuiteCRM
 * @return string URL del reporte correspondiente
 */
function getReporteUrlBySecurityGroup($current_user) {
    global $config_reportes;
    
    // Obtener grupos de seguridad del usuario
    $security_groups = array();
    
    // Intentar obtener grupos de seguridad (método puede variar según la versión)
    if (method_exists($current_user, 'get_linked_beans')) {
        $groups = $current_user->get_linked_beans('securitygroups', 'SecurityGroup');
        foreach ($groups as $group) {
            $security_groups[] = strtolower($group->name);
        }
    }
    
    // Si no hay grupos específicos, usar el rol del usuario
    if (empty($security_groups)) {
        $role = $current_user->getUserRole();
        if ($role) {
            $security_groups[] = strtolower($role->name);
        }
    }
    
    // Buscar coincidencia en la configuración
    foreach ($security_groups as $group) {
        if (isset($config_reportes[$group])) {
            return $config_reportes[$group];
        }
    }
    
    // Si no hay coincidencia, usar el enlace por defecto
    return $config_reportes['default'];
}
?>

