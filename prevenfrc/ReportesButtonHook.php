<?php
if(!defined('sugarEntry') || !sugarEntry) die('Not A Valid Entry Point');

/**
 * Clase para manejar el botón de reportes en el Home de SuiteCRM
 * Incluye lógica para redirigir según el grupo de seguridad del usuario
 */
class ReportesButtonHook
{
    /**
     * Incluye el botón de reportes en el Home principal
     */
    public function includeReportesButton()
    {
        // Solo ejecutar en la página del Home
        if ($this->isHomePage()) {
            $this->renderReportesButton();
        }
    }
    
    /**
     * Incluye el botón de reportes en el Dashboard
     */
    public function includeReportesButtonDashboard()
    {
        // Solo ejecutar en el Dashboard
        if ($this->isDashboardPage()) {
            $this->renderReportesButton();
        }
    }
    
    /**
     * Verifica si estamos en la página del Home
     */
    private function isHomePage()
    {
        global $current_user, $module, $action;
        return ($module == 'Home' && $action == 'index') || 
               ($module == 'Home' && empty($action));
    }
    
    /**
     * Verifica si estamos en la página del Dashboard
     */
    private function isDashboardPage()
    {
        global $current_user, $module, $action;
        return ($module == 'Home' && $action == 'dashboard') ||
               (isset($_REQUEST['action']) && $_REQUEST['action'] == 'dashboard');
    }
    
    /**
     * Renderiza el botón de reportes
     */
    private function renderReportesButton()
    {
        global $current_user;
        
        // Incluir la configuración
        require_once('custom/modules/Home/config_reportes.php');
        
        // Obtener la URL del reporte según el grupo de seguridad
        $reporteUrl = getReporteUrlBySecurityGroup($current_user);
        
        // Renderizar el botón
        echo $this->getReportesButtonHTML($reporteUrl);
    }
    
    /**
     * Genera el HTML del botón de reportes
     */
    private function getReportesButtonHTML($url)
    {
        return '
        <div class="row" style="margin-top: 20px;">
            <div class="col-xs-12 col-sm-6 col-md-4 col-lg-3">
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h3 class="panel-title">
                            <i class="fa fa-chart-bar"></i> Reportes Tableau
                        </h3>
                    </div>
                    <div class="panel-body text-center">
                        <p class="text-muted">Accede a los reportes de Tableau según tu perfil</p>
                        <a href="' . htmlspecialchars($url) . '" 
                           class="btn btn-primary btn-lg" 
                           target="_blank"
                           style="width: 100%; margin-bottom: 10px;">
                            <i class="fa fa-external-link-alt"></i> Ver Reportes
                        </a>
                        <small class="text-muted">
                            Se abrirá en una nueva ventana
                        </small>
                    </div>
                </div>
            </div>
        </div>
        
        <style>
        .panel-default {
            border-color: #ddd;
            box-shadow: 0 1px 3px rgba(0,0,0,0.12);
        }
        
        .panel-default .panel-heading {
            background-color: #f5f5f5;
            border-color: #ddd;
        }
        
        .panel-default .panel-heading .panel-title {
            color: #333;
            font-weight: 600;
        }
        
        .btn-primary {
            background-color: #337ab7;
            border-color: #2e6da4;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background-color: #286090;
            border-color: #204d74;
            transform: translateY(-1px);
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        
        .fa-chart-bar {
            color: #337ab7;
            margin-right: 5px;
        }
        </style>';
    }
}
?>

