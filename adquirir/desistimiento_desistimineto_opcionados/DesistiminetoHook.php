<?php
if (!defined('sugarEntry') || !sugarEntry) die('Not A Valid Entry Point');

class DesistimientoHook
{
    public function updateEtapaInmuebles($bean, $event, $arguments)
    {
        // Ejecutar solo si el campo desistimiento_c es igual a 'validacion_dir_proyecto'
        if ($bean->desistimiento == 'validacion_dir_proyecto') {

            // Paso 1: obtener oportunidades relacionadas
            $bean->load_relationship('opportunities_tb11_desistimiento_1');
            $relatedOpportunities = $bean->opportunities_tb11_desistimiento_1->getBeans();

            foreach ($relatedOpportunities as $opportunity) {

                // Paso 2: obtener opcionados relacionados a la oportunidad
                $opportunity->load_relationship('tb11_opcionados_opportunities');
                $opcionados = $opportunity->tb11_opcionados_opportunities->getBeans();

                foreach ($opcionados as $opcionado) {

                    // Paso 3: obtener inmuebles relacionados al opcionado
                    $opcionado->load_relationship('tb11_opcionados_tb11_inmuebles');
                    $inmuebles = $opcionado->tb11_opcionados_tb11_inmuebles->getBeans();

                    // Paso 4: actualizar el estado de los opcionados

                    if ($opcionado->estado_opcion != 'disponible') {
                        $opcionado->estado_opcion = 'disponible';
                        $opcionado->save();
                    }

                    // Paso 5: actualizar el estado de los inmuebles

                    foreach ($inmuebles as $inmueble) {

                        // Solo actualizar si aún no está en 'completado2'
                        if ($inmueble->estado_inmueble_c != 'disponible') {
                            $inmueble->estado_inmueble_c = 'disponible';
                            $inmueble->save();
                        }
                    }
                }
            }
        }
    }
}