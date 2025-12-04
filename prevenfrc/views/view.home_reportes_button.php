<?php
if(!defined('sugarEntry') || !sugarEntry) die('Not A Valid Entry Point');

/**
 * Vista personalizada para mostrar botón de reportes en el Home
 * Este archivo debe ser incluido en el Home de SuiteCRM
 */
?>

<div class="row">
    <div class="col-xs-12 col-sm-6 col-md-4 col-lg-3">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-chart-bar"></i> Reportes Tableau
                </h3>
            </div>
            <div class="panel-body text-center">
                <p class="text-muted">Accede a los reportes de Tableau según tu perfil</p>
                <a href="<?php echo getReporteUrlBySecurityGroup($current_user); ?>" 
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
</style>

