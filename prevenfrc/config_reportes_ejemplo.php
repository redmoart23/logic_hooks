<?php
if(!defined('sugarEntry') || !sugarEntry) die('Not A Valid Entry Point');

/**
 * EJEMPLO DE CONFIGURACIÓN - PERSONALIZAR SEGÚN TUS NECESIDADES
 * 
 * Este archivo muestra cómo configurar diferentes enlaces de reportes
 * según el grupo de seguridad del usuario en SuiteCRM
 */

// CONFIGURACIÓN ACTUAL (para Prevenfrc)
$config_reportes = array(
    // Grupo de seguridad: enlace correspondiente
    'admin' => 'https://prevenfrac-crm.tenebit.co/index.php?entryPoint=ReportesTableauEntryPoint&reporte=informeRems',
    'vendedores' => 'https://prevenfrac-crm.tenebit.co/index.php?entryPoint=ReportesTableauEntryPoint&reporte=informeRems',
    'gerentes' => 'https://prevenfrac-crm.tenebit.co/index.php?entryPoint=ReportesTableauEntryPoint&reporte=informeRems',
    'supervisores' => 'https://prevenfrac-crm.tenebit.co/index.php?entryPoint=ReportesTableauEntryPoint&reporte=informeRems',
    'default' => 'https://prevenfrac-crm.tenebit.co/index.php?entryPoint=ReportesTableauEntryPoint&reporte=informeRems'
);

// EJEMPLO DE CONFIGURACIÓN PARA DIFERENTES CLIENTES
// Descomenta y personaliza según tus necesidades

/*
// Ejemplo para múltiples clientes con diferentes enlaces
$config_reportes = array(
    // Cliente A - Grupo Admin
    'admin_cliente_a' => 'https://clientea-crm.com/index.php?entryPoint=ReportesTableauEntryPoint&reporte=admin',
    
    // Cliente A - Grupo Vendedores
    'vendedores_cliente_a' => 'https://clientea-crm.com/index.php?entryPoint=ReportesTableauEntryPoint&reporte=vendedores',
    
    // Cliente B - Grupo Admin
    'admin_cliente_b' => 'https://clienteb-crm.com/index.php?entryPoint=ReportesTableauEntryPoint&reporte=admin',
    
    // Cliente B - Grupo Vendedores
    'vendedores_cliente_b' => 'https://clienteb-crm.com/index.php?entryPoint=ReportesTableauEntryPoint&reporte=vendedores',
    
    // Enlace por defecto
    'default' => 'https://default-crm.com/index.php?entryPoint=ReportesTableauEntryPoint&reporte=general'
);
*/

/*
// Ejemplo para diferentes tipos de reportes por grupo
$config_reportes = array(
    // Administradores ven todos los reportes
    'admin' => 'https://crm.com/index.php?entryPoint=ReportesTableauEntryPoint&reporte=completo',
    
    // Vendedores ven reportes de ventas
    'vendedores' => 'https://crm.com/index.php?entryPoint=ReportesTableauEntryPoint&reporte=ventas',
    
    // Gerentes ven reportes gerenciales
    'gerentes' => 'https://crm.com/index.php?entryPoint=ReportesTableauEntryPoint&reporte=gerencial',
    
    // Supervisores ven reportes de supervisión
    'supervisores' => 'https://crm.com/index.php?entryPoint=ReportesTableauEntryPoint&reporte=supervision',
    
    // Enlace por defecto
    'default' => 'https://crm.com/index.php?entryPoint=ReportesTableauEntryPoint&reporte=basico'
);
*/

/**
 * Función para obtener el enlace según el grupo de seguridad del usuario
 * @param object $current_user Usuario actual de SuiteCRM
 * @return string URL del reporte correspondiente
 */
function getReporteUrlBySecurityGroup($current_user) {
    global $config_reportes;
    
    // Obtener grupos de seguridad del usuario
    $security_groups = array();
    
    // Método 1: Obtener grupos de seguridad (SuiteCRM 8)
    if (method_exists($current_user, 'get_linked_beans')) {
        $groups = $current_user->get_linked_beans('securitygroups', 'SecurityGroup');
        foreach ($groups as $group) {
            $security_groups[] = strtolower($group->name);
        }
    }
    
    // Método 2: Obtener rol del usuario (fallback)
    if (empty($security_groups)) {
        $role = $current_user->getUserRole();
        if ($role) {
            $security_groups[] = strtolower($role->name);
        }
    }
    
    // Método 3: Obtener tipo de usuario (fallback adicional)
    if (empty($security_groups)) {
        $user_type = $current_user->user_type;
        if ($user_type) {
            $security_groups[] = strtolower($user_type);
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

/**
 * Función para debug - mostrar información del usuario
 * Útil para configurar los grupos correctamente
 */
function debugUserInfo($current_user) {
    echo "<!-- DEBUG INFO:\n";
    echo "Usuario: " . $current_user->user_name . "\n";
    echo "Nombre: " . $current_user->first_name . " " . $current_user->last_name . "\n";
    
    // Grupos de seguridad
    if (method_exists($current_user, 'get_linked_beans')) {
        $groups = $current_user->get_linked_beans('securitygroups', 'SecurityGroup');
        echo "Grupos de Seguridad:\n";
        foreach ($groups as $group) {
            echo "  - " . $group->name . "\n";
        }
    }
    
    // Rol del usuario
    $role = $current_user->getUserRole();
    if ($role) {
        echo "Rol: " . $role->name . "\n";
    }
    
    // Tipo de usuario
    echo "Tipo: " . $current_user->user_type . "\n";
    echo "-->\n";
}

// Para debug, descomenta la siguiente línea:
// debugUserInfo($current_user);
?>





