<?php

if ($modulo == "tb11_pacientes") {
    if (!empty($data['tipo_documento']) && !empty($data['documento_de_identidad'])) {
        $beanList = $dataBean->retrieve_by_string_fields([
            'tipo_documento_c' => $data['tipo_documento'],
            'numero_documento_c' => $data['documento_de_identidad']
        ]);
    }

    // Fallback por email si no hay documento
    if ((!isset($beanList) || !$beanList || empty($beanList->id)) && !empty($data['email'])) {
        $beanUser = $this->getDataCRM("tb11_pacientes", "email", $data['email']);
        if ($beanUser && !empty($beanUser->id)) {
            $beanList = BeanFactory::getBean("tb11_pacientes", $beanUser->id);
        }
    }
}