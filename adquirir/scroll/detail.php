<?php
$module_name = 'AOS_Contracts';
$viewdefs[$module_name] =
    array(
        'DetailView' =>
        array(
            'templateMeta' =>
            array(
                'form' =>
                array(
                    'buttons' =>
                    array(
                        'EDIT',
                        'DUPLICATE',
                        'DELETE',
                        'FIND_DUPLICATES',
                        array(
                            'customCode' => '<input type="button" class="button" onClick="showPopup(\'pdf\');" value="{$MOD.LBL_PRINT_AS_PDF}">',
                        ),
                        array(
                            'customCode' => '<input type="button" class="button" onClick="showPopup(\'emailpdf\');" value="{$MOD.LBL_EMAIL_PDF}">',
                        ),
                        array(
                            'customCode' => '<input type="button" class="button" onClick="location.replace(\'index.php?module=AOS_Contracts&action=sincronizarOportunidades&record={$fields.id.value}\');" value="Sincronizar contrato">',
                        ),
                    ),
                ),
                'maxColumns' => '2',
                'widths' =>
                array(
                    0 =>
                    array(
                        'label' => '10',
                        'field' => '30',
                    ),
                    1 =>
                    array(
                        'label' => '10',
                        'field' => '30',
                    ),
                ),
                'useTabs' => false,
                'syncDetailEditViews' => true,
                'tabDefs' =>
                array(
                    'DEFAULT' =>
                    array(
                        'newTab' => false,
                        'panelDefault' => 'expanded',
                    ),
                    'LBL_EDITVIEW_PANEL2' =>
                    array(
                        'newTab' => false,
                        'panelDefault' => 'expanded',
                    ),
                    'LBL_EDITVIEW_PANEL4' =>
                    array(
                        'newTab' => false,
                        'panelDefault' => 'expanded',
                    ),
                    'LBL_EDITVIEW_PANEL3' =>
                    array(
                        'newTab' => false,
                        'panelDefault' => 'expanded',
                    ),
                    'LBL_EDITVIEW_PANEL5' =>
                    array(
                        'newTab' => false,
                        'panelDefault' => 'expanded',
                    ),
                    'LBL_LINE_ITEMS' =>
                    array(
                        'newTab' => false,
                        'panelDefault' => 'collapsed',
                    ),
                ),
            ),
            'panels' =>
            array(
                'default' =>
                array(
                    0 =>
                    array(
                        0 => 'name',
                        1 =>
                        array(
                            'name' => 'total_contract_value',
                            'label' => 'LBL_TOTAL_CONTRACT_VALUE',
                        ),
                    ),
                    1 =>
                    array(
                        0 =>
                        array(
                            'name' => 'contract_type',
                            'studio' => 'visible',
                            'label' => 'LBL_CONTRACT_TYPE',
                        ),
                        1 =>
                        array(
                            'name' => 'status',
                            'studio' => 'visible',
                            'label' => 'LBL_STATUS',
                        ),
                    ),
                    2 =>
                    array(
                        0 =>
                        array(
                            'name' => 'fiducia_c',
                            'label' => 'LBL_FIDUCIA',
                        ),
                        1 =>
                        array(
                            'name' => 'nit_fiducia_c',
                            'label' => 'LBL_NIT_FIDUCIA',
                        ),
                    ),
                    3 =>
                    array(
                        0 =>
                        array(
                            'name' => 'start_date',
                            'label' => 'LBL_START_DATE',
                        ),
                        1 =>
                        array(
                            'name' => 'end_date',
                            'label' => 'LBL_END_DATE',
                        ),
                    ),
                    4 =>
                    array(
                        0 =>
                        array(
                            'name' => 'contact',
                            'studio' => 'visible',
                            'label' => 'LBL_CONTACT',
                        ),
                        1 =>
                        array(
                            'name' => 'opportunity',
                            'label' => 'LBL_OPPORTUNITY',
                        ),
                    ),
                    5 =>
                    array(
                        0 => 'description',
                    ),
                    6 =>
                    array(
                        0 =>
                        array(
                            'name' => 'proyecto_c',
                            'label' => 'LBL_PROYECTO_C',
                        ),
                        1 =>
                        array(
                            'name' => 'etapa_oportunidad_c',
                            'studio' => 'visible',
                            'label' => 'LBL_ETAPA_OPORTUNIDAD_C',
                        ),
                    ),
                    7 =>
                    array(
                        0 =>
                        array(
                            'name' => 'tramitadora_c',
                            'label' => 'LBL_TRAMITADORA_C',
                        ),
                        1 => '',
                    ),
                ),
                'lbl_editview_panel2' =>
                array(
                    0 =>
                    array(
                        0 =>
                        array(
                            'name' => 'nombre_comprador1_c',
                            'label' => 'LBL_NOMBRE_COMPRADOR1',
                        ),
                        1 =>
                        array(
                            'name' => 'apellido_comprador1_c',
                            'label' => 'LBL_APELLIDO_COMPRADOR1',
                        ),
                    ),
                    1 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'cc_comprador1_c',
                            'label' => 'LBL_CC_COMPRADOR1',
                        ),
                    ),
                    2 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'estado_civil_comprador1_c',
                            'label' => 'LBL_ESTADO_CIVIL_COMPRADOR1',
                        ),
                    ),
                    3 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'correo_comprador1_c',
                            'label' => 'LBL_CORREO_COMPRADOR1',
                        ),
                    ),
                    4 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'tel_comprador1_c',
                            'label' => 'LBL_TEL_COMPRADOR1',
                        ),
                    ),
                    5 =>
                    array(
                        0 =>
                        array(
                            'name' => 'nombre_comprador2_c',
                            'label' => 'LBL_NOMBRE_COMPRADOR2',
                        ),
                        1 =>
                        array(
                            'name' => 'apellido_comprador2_c',
                            'label' => 'LBL_APELLIDO_COMPRADOR2',
                        ),
                    ),
                    6 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'cc_comprador2_c',
                            'label' => 'LBL_CC_COMPRADOR2',
                        ),
                    ),
                    7 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'estado_civil_comprador2_c',
                            'label' => 'LBL_ESTADO_CIVIL_COMPRADOR2',
                        ),
                    ),
                    8 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'correo_comprador2_c',
                            'label' => 'LBL_CORREO_COMPRADOR2',
                        ),
                    ),
                    9 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'tel_comprador2_c',
                            'label' => 'LBL_TEL_COMPRADOR2',
                        ),
                    ),
                    10 =>
                    array(
                        0 =>
                        array(
                            'name' => 'nombre_comprador3_c',
                            'label' => 'LBL_NOMBRE_COMPRADOR3',
                        ),
                        1 =>
                        array(
                            'name' => 'apellido_comprador3_c',
                            'label' => 'LBL_APELLIDO_COMPRADOR3',
                        ),
                    ),
                    11 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'cc_comprador3_c',
                            'label' => 'LBL_CC_COMPRADOR3',
                        ),
                    ),
                    12 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'estado_civil_comprador3_c',
                            'label' => 'LBL_ESTADO_CIVIL_COMPRADOR3',
                        ),
                    ),
                    13 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'correo_comprador3_c',
                            'label' => 'LBL_CORREO_COMPRADOR3',
                        ),
                    ),
                    14 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'tel_comprador3_c',
                            'label' => 'LBL_TEL_COMPRADOR3',
                        ),
                    ),
                    15 =>
                    array(
                        0 =>
                        array(
                            'name' => 'nombre_comprador4_c',
                            'label' => 'LBL_NOMBRE_COMPRADOR4',
                        ),
                        1 =>
                        array(
                            'name' => 'apellido_comprador4_c',
                            'label' => 'LBL_APELLIDO_COMPRADOR4',
                        ),
                    ),
                    16 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'cc_comprador4_c',
                            'label' => 'LBL_CC_COMPRADOR4',
                        ),
                    ),
                    17 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'estado_civil_comprador4_c',
                            'label' => 'LBL_ESTADO_CIVIL_COMPRADOR4',
                        ),
                    ),
                    18 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'correo_comprador4_c',
                            'label' => 'LBL_CORREO_COMPRADOR4',
                        ),
                    ),
                    19 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'tel_comprador4_c',
                            'label' => 'LBL_TEL_COMPRADOR4',
                        ),
                    ),
                    20 =>
                    array(
                        0 =>
                        array(
                            'name' => 'nombre_comprador5_c',
                            'label' => 'LBL_NOMBRE_COMPRADOR5',
                        ),
                        1 =>
                        array(
                            'name' => 'apellido_comprador5_c',
                            'label' => 'LBL_APELLIDO_COMPRADOR5',
                        ),
                    ),
                    21 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'cc_comprador5_c',
                            'label' => 'LBL_CC_COMPRADOR5',
                        ),
                    ),
                    22 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'estado_civil_comprador5_c',
                            'label' => 'LBL_ESTADO_CIVIL_COMPRADOR5',
                        ),
                    ),
                    23 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'correo_comprador5_c',
                            'label' => 'LBL_CORREO_COMPRADOR5',
                        ),
                    ),
                    24 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'tel_comprador5_c',
                            'label' => 'LBL_TEL_COMPRADOR5',
                        ),
                    ),
                ),
                'lbl_editview_panel4' =>
                array(
                    0 =>
                    array(
                        0 =>
                        array(
                            'name' => 'nombre_inmueble1_c',
                            'label' => 'LBL_NOMBRE_INMUEBLE1',
                        ),
                        1 =>
                        array(
                            'name' => 'torre_inmueble1_c',
                            'label' => 'LBL_TORRE_INMUEBLE1',
                        ),
                    ),
                    1 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'tipo_inmueble1_c',
                            'label' => 'LBL_TIPO_INMUEBLE1',
                        ),
                    ),
                    2 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'area_construida_inmueble1_c',
                            'label' => 'LBL_AREA_CONSTRUIDA_INMUEBLE1',
                        ),
                    ),
                    3 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'nomenclatura_rph_c_1_c',
                            'label' => 'LBL_NOMENCLATURA_RPH_C_1',
                        ),
                    ),
                    4 =>
                    array(
                        0 =>
                        array(
                            'name' => 'nombre_inmueble2_c',
                            'label' => 'LBL_NOMBRE_INMUEBLE2',
                        ),
                        1 =>
                        array(
                            'name' => 'torre_inmueble2_c',
                            'label' => 'LBL_TORRE_INMUEBLE2',
                        ),
                    ),
                    5 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'tipo_inmueble2_c',
                            'label' => 'LBL_TIPO_INMUEBLE2',
                        ),
                    ),
                    6 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'area_construida_inmueble2_c',
                            'label' => 'LBL_AREA_CONSTRUIDA_INMUEBLE2',
                        ),
                    ),
                    7 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'nomenclatura_rph_c_2_c',
                            'label' => 'LBL_NOMENCLATURA_RPH_C_2',
                        ),
                    ),
                    8 =>
                    array(
                        0 =>
                        array(
                            'name' => 'nombre_inmueble3_c',
                            'label' => 'LBL_NOMBRE_INMUEBLE3',
                        ),
                        1 =>
                        array(
                            'name' => 'torre_inmueble3_c',
                            'label' => 'LBL_TORRE_INMUEBLE3',
                        ),
                    ),
                    9 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'tipo_inmueble3_c',
                            'label' => 'LBL_TIPO_INMUEBLE3',
                        ),
                    ),
                    10 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'area_construida_inmueble3_c',
                            'label' => 'LBL_AREA_CONSTRUIDA_INMUEBLE3',
                        ),
                    ),
                    11 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'nomenclatura_rph_c_3_c',
                            'label' => 'LBL_NOMENCLATURA_RPH_C_3',
                        ),
                    ),
                    12 =>
                    array(
                        0 =>
                        array(
                            'name' => 'nom_inmueble4_c',
                            'label' => 'LBL_NOM_INMUEBLE4',
                        ),
                        1 =>
                        array(
                            'name' => 'torre_inmueble4_c',
                            'label' => 'LBL_TORRE_INMUEBLE4',
                        ),
                    ),
                    13 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'tipo_inmueble4_c',
                            'label' => 'LBL_TIPO_INMUEBLE4',
                        ),
                    ),
                    14 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'area_construida_inmueble4_c',
                            'label' => 'LBL_AREA_CONSTRUIDA_INMUEBLE4',
                        ),
                    ),
                    15 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'nomenclatura_rph_c_4_c',
                            'label' => 'LBL_NOMENCLATURA_RPH_C_4',
                        ),
                    ),
                    16 =>
                    array(
                        0 =>
                        array(
                            'name' => 'nom_inmueble5_c',
                            'label' => 'LBL_NOM_INMUEBLE5',
                        ),
                        1 =>
                        array(
                            'name' => 'torre_inmueble5_c',
                            'label' => 'LBL_TORRE_INMUEBLE5',
                        ),
                    ),
                    17 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'tipo_inmueble5_c',
                            'label' => 'LBL_TIPO_INMUEBLE5',
                        ),
                    ),
                    18 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'area_construida_inmueble5__c',
                            'label' => 'LBL_AREA_CONSTRUIDA_INMUEBLE5_',
                        ),
                    ),
                    19 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'nomenclatura_rph_c_5_c',
                            'label' => 'LBL_NOMENCLATURA_RPH_C_5',
                        ),
                    ),
                ),
                'lbl_editview_panel3' =>
                array(
                    0 =>
                    array(
                        0 =>
                        array(
                            'name' => 'fecha_min_entrega_c',
                            'label' => 'LBL_FECHA_MIN_ENTREGA',
                        ),
                        1 =>
                        array(
                            'name' => 'fecha_max_entrega_c',
                            'label' => 'LBL_FECHA_MAX_ENTREGA',
                        ),
                    ),
                    1 =>
                    array(
                        0 =>
                        array(
                            'name' => 'fecha_max_envio_del_cliente_c',
                            'label' => 'LBL_FECHA_MAX_ENVIO_DEL_CLIENTE',
                        ),
                        1 =>
                        array(
                            'name' => 'fecha_notif_cred_hipotecario_c',
                            'label' => 'LBL_FECHA_NOTIF_CRED_HIPOTECARIO',
                        ),
                    ),
                    2 =>
                    array(
                        0 =>
                        array(
                            'name' => 'asesora_c',
                            'label' => 'LBL_ASESORA',
                        ),
                        1 =>
                        array(
                            'name' => 'tel_asesora_c',
                            'label' => 'LBL_TEL_ASESORA',
                        ),
                    ),
                    3 =>
                    array(
                        0 =>
                        array(
                            'name' => 'correo_asesor_c',
                            'studio' => 'visible',
                            'label' => 'LBL_CORREO_ASESOR',
                        ),
                        1 => '',
                    ),
                ),
                'lbl_editview_panel5' =>
                array(
                    0 =>
                    array(
                        0 => '',
                        1 =>
                        array(
                            'name' => 'valor_desafectacion_c',
                            'label' => 'LBL_VALOR_DESAFECTACION',
                        ),
                    ),
                    1 =>
                    array(
                        0 =>
                        array(
                            'name' => 'valor_transferencia_c',
                            'label' => 'LBL_VALOR_TRANSFERENCIA',
                        ),
                        1 =>
                        array(
                            'name' => 'valor_predial_c',
                            'label' => 'LBL_VALOR_PREDIAL',
                        ),
                    ),
                    2 =>
                    array(
                        0 =>
                        array(
                            'name' => 'valor_total_c',
                            'label' => 'LBL_VALOR_TOTAL',
                        ),
                    ),
                ),
                'lbl_line_items' =>
                array(
                    0 =>
                    array(
                        0 =>
                        array(
                            'name' => 'currency_id',
                            'studio' => 'visible',
                            'label' => 'LBL_CURRENCY',
                        ),
                    ),
                    1 =>
                    array(
                        0 =>
                        array(
                            'name' => 'line_items',
                            'label' => 'LBL_LINE_ITEMS',
                        ),
                    ),
                    2 =>
                    array(
                        0 =>
                        array(
                            'name' => 'total_amt',
                            'label' => 'LBL_TOTAL_AMT',
                        ),
                    ),
                    3 =>
                    array(
                        0 =>
                        array(
                            'name' => 'discount_amount',
                            'label' => 'LBL_DISCOUNT_AMOUNT',
                        ),
                    ),
                    4 =>
                    array(
                        0 =>
                        array(
                            'name' => 'subtotal_amount',
                            'label' => 'LBL_SUBTOTAL_AMOUNT',
                        ),
                    ),
                    5 =>
                    array(
                        0 =>
                        array(
                            'name' => 'shipping_amount',
                            'label' => 'LBL_SHIPPING_AMOUNT',
                        ),
                    ),
                    6 =>
                    array(
                        0 =>
                        array(
                            'name' => 'shipping_tax_amt',
                            'label' => 'LBL_SHIPPING_TAX_AMT',
                        ),
                    ),
                    7 =>
                    array(
                        0 =>
                        array(
                            'name' => 'tax_amount',
                            'label' => 'LBL_TAX_AMOUNT',
                        ),
                    ),
                    8 =>
                    array(
                        0 =>
                        array(
                            'name' => 'total_amount',
                            'label' => 'LBL_GRAND_TOTAL',
                        ),
                    ),
                    9 =>
                    array(
                        0 =>
                        array(
                            'name' => 'date_entered',
                            'customCode' => '{$fields.date_entered.value} {$APP.LBL_BY} {$fields.created_by_name.value}',
                        ),
                        1 => '',
                    ),
                ),
            ),
        ),
    );;
