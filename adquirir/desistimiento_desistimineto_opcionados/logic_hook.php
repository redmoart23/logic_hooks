<?php
$hook_version = 1;
$hook_array = Array();

// Hook ejecutado antes de guardar
$hook_array['after_save'][] = array(
    1,
    'Actualizar etapa_c en inmuebles cuando se valide desistimiento',
    'custom/modules/tb11_desistimiento/DesistimientoHook.php',
    'DesistimientoHook',
    'updateEtapaInmuebles'
);
