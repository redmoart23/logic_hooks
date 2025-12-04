<?php

if (!defined('sugarEntry') || !sugarEntry)
    die('Not A Valid Entry Point');

class CotizacionesProveedor
{

    private function getUserIdByUserName($user_name)
    {
        $user = BeanFactory::getBean('Users');
        $user->retrieve_by_string_fields(array('user_name' => $user_name));
        return !empty($user->id) ? $user->id : null;
    }

    function cambiarEstadoCotizacionProveedor($bean, $event, $arguments)
    {

        if (empty($bean->name))
            return;

        // Paso 1: Determinar tipo (co o usa) desde el campo name
        $tipo = strtolower(substr($bean->name, 0, 3));
        $tipo = trim($tipo);

        // Validar tipo
        if (!in_array($tipo, ['co', 'usa']))
            return;    


        if ($bean->estado_cotizacion_proveedor_c === 'anulado' || $bean->estado_cotizacion_proveed_c === 'anulada') {
            return;
        }

        // Cotizaciones proveedor 

        //1. Revision cotizaciones - Compras
        $estadoCotizacion = "revision_cotizaciones"; 
        // Asignar usuario 'compras' por defecto
        $idCompras = $this->getUserIdByUserName('compras');
        if ($idCompras) {
            $bean->assigned_user_id = $idCompras;
        }


        // 2. Revision productos - Director tecnico
        if ($bean->listo_para_revision_dt) { // check de revision del dt 
            $estadoCotizacion = "revision_productos";
            $idDT = $this->getUserIdByUserName('director.tecnico');
            if ($idDT) {
                $bean->assigned_user_id = $idDT;
            }
        }

        // 3. Costeo productos - Ventas
        if ($bean->listo_para_costeo && $bean->validacion_inicial_dt == "cumple") {
            $estadoCotizacion = "costeo_productos";
            if ($tipo == 'co') {
                $idVentas = $this->getUserIdByUserName('ventas.co');
                $bean->assigned_user_id = $idVentas;
            }
            elseif ($tipo == 'usa') {
                $idVentas = $this->getUserIdByUserName('ventas.usa');
                $bean->assigned_user_id = $idVentas;
            }
            else{
                return false;
            }
        }

        // 4. Efectividad cotizaciones - Ventas
        if ($bean->aprobacion_costeo_c && $bean->prorrateo_finalizado)
            $estadoCotizacion = "efectividad_cotizaciones";


        // 5. Orden de compra cliente - Compras   
        if ($bean->estado_cotizacion == "efectivo")
            $estadoCotizacion = "orden_compra_cliente";


        // 6. Validacion soporte cliente - Financiero
        if ($bean->listo_orden_compra_cliente) { 
            $estadoCotizacion = "validacion_soporte_cliente";
            $idCompras = $this->getUserIdByUserName('financiero');
            if ($idCompras) {
                $bean->assigned_user_id = $idCompras;
            }
        }


        // 6. Orden de compra proveedor - Compras
        if ($bean->soporte_pago_cliente_aprobad_c) { 
            $estadoCotizacion = "orden_compra_proveedor";
            if ($tipo == 'co') {
                $idCompras = $this->getUserIdByUserName('ventas.co');
                $bean->assigned_user_id = $idCompras;
            }
            elseif ($tipo == 'usa') {
                $idCompras = $this->getUserIdByUserName('ventas.usa');
                $bean->assigned_user_id = $idCompras;
            }
            else{
                return false;
            }
        }

        // 7. Soporte pago proveedor - Financiero
        if ($bean->listo_para_pago) {
            $estadoCotizacion = "soporte_pago_proveedor";
            $idFinanciero = $this->getUserIdByUserName('financiero');
            if ($idFinanciero) {
                $bean->assigned_user_id = $idFinanciero;
            }
        }

        // 8. Validacion soporte pago - Financiero
        if ($bean->envio_soporte_proveedor){
            $estadoCotizacion = "validacion_soporte_pago";
            if ($tipo == 'co') {
                $idCompras = $this->getUserIdByUserName('ventas.co');
                $bean->assigned_user_id = $idCompras;
            }
            elseif ($tipo == 'usa') {
                $idCompras = $this->getUserIdByUserName('ventas.usa');
                $bean->assigned_user_id = $idCompras;
            }
            else{
                return false;
            }
        }


        // 9. Despacho producto - Compras
        if ($bean->soporte_aprobado_c) {
            $estadoCotizacion = "despacho_producto";
            if ($tipo == 'co') {
                $idCompras = $this->getUserIdByUserName('ventas.co');
                $bean->assigned_user_id = $idCompras;
            }
            elseif ($tipo == 'usa') {
                $idCompras = $this->getUserIdByUserName('ventas.usa');
                $bean->assigned_user_id = $idCompras;
            }
            else{
                return false;
            }
        }

        // 10. Recepcion tecnica - Director tecnico
        if ($bean->enviado_a_bogota) {
            $estadoCotizacion = "recepcion_tecnica";
            $idDT = $this->getUserIdByUserName('director.tecnico');
            if ($idDT) {
                $bean->assigned_user_id = $idDT;
            }
        }

        // 11. Facturacion - Financiero
        if ($bean->producto_verificado) {
            $estadoCotizacion = "facturacion";
            if ($tipo == 'co') {
                $idFinanciero = $this->getUserIdByUserName('financiero');
                $bean->assigned_user_id = $idFinanciero;
            }
            elseif ($tipo == 'usa') {
                $idFinanciero = $this->getUserIdByUserName('logistica');
                $bean->assigned_user_id = $idFinanciero;
            }
            else{
                return false;
            }
        }

        // 12. Recepcion logistica - Logistica
        if ($bean->factura_generada_c) {
            $estadoCotizacion = "recepcion_logistica";
            $idLogistica = $this->getUserIdByUserName('logistica');
            if ($idLogistica) {
                $bean->assigned_user_id = $idLogistica;
            }
        }


        // 13. Finalizado
        if ($bean->factura_enviada_operaciones) {
            $estadoCotizacion = "finalizado";
            $bean->estado_cotizacion_proveed_c = "completado";
            $idVentas = $this->getUserIdByUserName('ventas');
            if ($idVentas) {
                $bean->assigned_user_id = $idVentas;
            }
        }



        $bean->estado_cotizacion_proveedor_c = $estadoCotizacion;
    }

    /* @Autor: Camilo Duquue
        Regla N°52
        TO DO
        Falta incluier la fecha de recepción que aun no se ha definido el campo
    */
    function cambiarNombreCotizacion($bean, $event, $arguments)
    {

        LoggerManager::getLogger()->error('LANZA LOGICHOOK');
        LoggerManager::getLogger()->error($arguments['related_module']);
        if (isset($bean->tb11_items_coti_venta_tb11_cotizaciones_proveedor_1_name) && isset($bean->tb11_proveedores_tb11_cotizaciones_proveedor_1_name)) {
            $bean->name = $bean->tb11_items_coti_venta_tb11_cotizaciones_proveedor_1_name . ":" . $bean->tb11_proveedores_tb11_cotizaciones_proveedor_1_name . " : " . $bean->fecha_hora_envio_a_cliente;
        }
    }

    function calcularFechaHoraCosteo($bean, $event, $arguments)
    {
        if ($bean->prorrateo_finalizado == 1 && empty($bean->fecha_hora_costeo)) {
            $bean->fecha_hora_costeo = date('Y-m-d H:i:s', strtotime('-5 hours'));
        }
    }

    function valoresEnCosteo($bean, $event, $arguments)
    {
        $bean->valor_unitario_medicamento_usd = $bean->valor_unitario_medicamento;
        $bean->incoterms_costeo_prod_c = $bean->incoterms;
    }

    //Regla general 26
    public function calcularFechaVerificacionDirectorTecnico($bean, $event, $arguments)
    {
        if ($bean->listo_para_costeo == 1 && empty($bean->fecha_verificacion_dt)) {
            $bean->fecha_verificacion_dt = date('Y-m-d H:i:s', strtotime('-5 hours'));
        }
    }

    /* @Autor: Ever Quinto
       Regla N°54
       Función para validar y crear fecha hora orden de compra proveedor
    */
    public function establecerFechaHoraOrdenCompraProvee($bean, $event, $arguments)
    {

        // Verifica si listo_para_pago es 1 y si fecha_hora_orden_compra_provee está vacía
        if ($bean->listo_para_pago == 1 && empty($bean->fecha_hora_orden_compra_provee)) {
            // Establece la fecha y hora actual en formato yyyy-mm-dd hh:mm, restando 5 horas
            $bean->fecha_hora_orden_compra_provee = date('Y-m-d H:i:s', strtotime('-5 hours'));
        }
    }


    /* @Autor: Ever Quinto
        Regla N°61
        Función para validar y crear fecha hora orden de compra proveedor
    */
    public function fechaHoraSolicitudPago($bean, $event, $arguments)
    {

        // Verifica si listo_para_pago es 1 y si fecha hora solicitud pago está vacía
        if ($bean->listo_para_pago == 1 && empty($bean->fecha_hora_solicitud_pago)) {
            // Establece la fecha y hora actual en formato yyyy-mm-dd hh:mm, restando 5 horas
            $bean->fecha_hora_solicitud_pago = date('Y-m-d H:i:s', strtotime('-5 hours'));
        }
    }

    /* @Autor: Ever Quinto
        Regla N°64
        Función para validar y crear fecha hora orden de compra proveedor
    */
    public function fechaHoraEnvioTransportador($bean, $event, $arguments)
    {
        // Verifica si enviado_a_bogota es 1 y si fecha hora envio transportador está vacía
        if ($bean->enviado_a_bogota == 1 && empty($bean->fecha_hora_envio_transportador)) {
            // Establece la fecha y hora actual en formato yyyy-mm-dd hh:mm:ss, restando 5 horas
            $bean->fecha_hora_envio_transportador = date('Y-m-d H:i:s', strtotime('-5 hours'));
        }
    }

    /* @Autor: Ever Quinto
        Regla N°49
        Función para validar y crear fecha hora orden de compra proveedor
    */
    public function fechaHoraCotizacionRecibida($bean, $event, $arguments)
    {

        // Verifica si listo_para_pago es 1 y si fecha hora solicitud pago está vacía
        if ($bean->prorrateo_finalizado == 1 && empty($bean->fecha_hora_cotizacion_recibida)) {
            // Establece la fecha y hora actual en formato yyyy-mm-dd hh:mm, restando 5 horas
            $bean->fecha_hora_cotizacion_recibida = date('Y-m-d H:i:s', strtotime('-5 hours'));
        }
    }
    /* @Autor: Ever Quinto
        Regla N°51
        Función para validar y crear fecha hora orden de compra proveedor
    */
    public function fechaHoraEnvioProformaCliente($bean, $event, $arguments)
    {

        // Verifica si listo_para_pago es 1 y si fecha hora solicitud pago está vacía
        if ($bean->prorrateo_finalizado == 1 && empty($bean->fecha_hora_envio_proforma_clie)) {
            // Establece la fecha y hora actual en formato yyyy-mm-dd hh:mm, restando 5 horas
            $bean->fecha_hora_envio_proforma_clie = date('Y-m-d H:i:s', strtotime('-5 hours'));
        }
    }


    public function calculoOrdenCompraCliente($bean, $event, $arguments)
    {

        // Verifica si listo_para_pago es 1 y si fecha hora solicitud pago está vacía
        if (is_numeric($bean->cantidad_vendida) && !empty($bean->cantidad_vendida) && is_numeric($bean->unidad_precio_venta) && !empty($bean->unidad_precio_venta)) {
            $valor_total_real_venta = $bean->cantidad_vendida * $bean->unidad_precio_venta;
            $bean->valor_total_real_venta = $valor_total_real_venta;
            $bean->cantidad_comprada_c = $bean->cantidad_vendida;
            $bean->cantidad_comprada_despacho_c = $bean->cantidad_vendida;
        }
        if (!empty($bean->cantidad_comprada_despacho_c) && !empty($bean->cantidades_recibidas_c)) {
            $restaCantidades = $bean->cantidades_recibidas_c - $bean->cantidad_comprada_despacho_c;
            $bean->cantidades_novedades = $restaCantidades;
        }

        // Extraer el número de orden de compra del campo name
        if (!empty($bean->name)) {
            $parts = explode(':', $bean->name);
            // Tomar solo la parte antes del primer dos puntos (ej: "co 47")
            $numero_orden = trim($parts[0]);
            // Asignar al campo numero_orden_compra_proveedor_c
            $bean->numero_orden_compra_proveedor = $numero_orden;
        }
    }
    // public function fechaSolicitudCotiProv($bean, $event, $arguments)
    // {

    //     // Verifica si listo_para_pago es 1 y si fecha hora solicitud pago está vacía
    //     if ($bean->estado_cotizacion_proveed_c == 'activa' && empty($bean->fecha_solicitud_coti_prov)) {
    //         $bean->fecha_solicitud_coti_prov = date('Y-m-d H:i:s', strtotime('-5 hours'));
    //     }

    // }

}
