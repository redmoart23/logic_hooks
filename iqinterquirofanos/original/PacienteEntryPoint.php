<?php
if (!defined('sugarEntry') || !sugarEntry) die('Not A Valid Entry Point');

require_once('include/entryPoint.php');

class PacienteEntryPoint
{
    protected $requiredFields = [
        'primer_nombre',
        'primer_apellido',
        'tipo_documento',
        'numero_documento',
        'celular',
        'tipo_procedimiento',
        'descripcion_cirugia'
    ];

    public function run()
    {
        // Si es una petición AJAX para buscar médicos
        if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'buscar_medicos') {
            $this->buscarMedicos();
            return;
        }

        // Si es GET -> mostrar formulario HTML
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $this->renderForm();
            return;
        }

        // Si es POST -> procesar datos (acepta JSON o form-encoded)
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Determinar content-type
            $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
            if (stripos($contentType, 'application/json') !== false) {
                $input = json_decode(file_get_contents('php://input'), true);
                if (!is_array($input)) {
                    $this->respondError('JSON inválido.', 400);
                }
            } else {
                // Formularios normales
                $input = $_POST;
            }

            // Validar campos requeridos
            $errors = $this->validateRequired($input);
            if (!empty($errors)) {
                // Si fue JSON, devolver JSON con error; si fue form, volver a mostrar formulario con errores
                if (stripos($contentType, 'application/json') !== false) {
                    $this->respondError('Faltan campos requeridos: ' . implode(', ', $errors), 400);
                } else {
                    $this->renderForm($input, 'Faltan campos requeridos: ' . implode(', ', $errors));
                }
                return;
            }

            // Normalizar/limpiar datos
            $paciente = [
                'primer_nombre_c' => $this->clean($input['primer_nombre']),
                'segundo_nombre_c' => $this->clean($input['segundo_nombre'] ?? ''),
                'primer_apellido_c' => $this->clean($input['primer_apellido']),
                'segundo_apellido_c' => $this->clean($input['segundo_apellido'] ?? ''),
                'tipo_documento_c' => $this->clean($input['tipo_documento']),
                'numero_documento2_c' => $this->clean($input['numero_documento']),
                'phone_mobile' => $this->clean($input['celular']),
                'phone_work' => $this->clean($input['telefono_alternativo'] ?? ''),
                'email1' => $this->clean($input['email'] ?? ''),
            ];

            $requerimiento = [
                'tipo_procedimiento' => $this->clean($input['tipo_procedimiento']),
                'descripcion_cirugia' => $this->clean($input['descripcion_cirugia']),
                'medico_id' => $this->clean($input['medico_id'] ?? ''),
                'medico_nombre' => $this->clean($input['medico_nombre'] ?? ''),
                'medico_usuario_id' => $this->clean($input['medico_usuario_id'] ?? ''),
            ];

            // Intentar guardar en módulo personalizado 'Solicitudes_Cirugia'. Si no existe, usar Contacts.
            $savedInfo = $this->saveSolicitud($paciente, $requerimiento);

            // Agregar datos adicionales para la pantalla de éxito
            $savedInfo['paciente_tipo_doc'] = $paciente['tipo_documento_c'];
            $savedInfo['paciente_num_doc'] = $paciente['numero_documento2_c'];
            $savedInfo['paciente_celular'] = $paciente['phone_mobile'];
            $savedInfo['detalle_cirugia'] = $requerimiento['descripcion_cirugia'];
            $savedInfo['medico_nombre'] = $requerimiento['medico_nombre'];

            // Respuesta según tipo de petición (JSON o HTML)
            if (stripos($contentType, 'application/json') !== false) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Datos recibidos y guardados correctamente',
                    'saved' => $savedInfo
                ]);
            } else {
                // Mostrar pantalla de éxito y link de regreso
                $this->renderSuccess($savedInfo);
            }

            return;
        }

        // Otros métodos -> 405
        http_response_code(405);
        echo 'Método no permitido.';
    }

    protected function validateRequired($input)
    {
        $missing = [];
        foreach ($this->requiredFields as $f) {
            if (!isset($input[$f]) || trim($input[$f]) === '') {
                $missing[] = $f;
            }
        }
        return $missing;
    }

    protected function clean($value)
    {
        return is_string($value) ? trim($value) : $value;
    }

    /**
     * Convierte el código del tipo de procedimiento al nombre completo
     */
    protected function getTipoProcedimientoLabel($value)
    {
        $tipos = [
            'cirugia_plastica_estetica' => 'Cirugía Plástica Y Estética',
            'cirugia_urologia' => 'Cirugía Urología',
            'cirugia_bariatrica' => 'Cirugía Bariátrica',
            'cirugia_oral_maxilofacial' => 'Cirugía Oral Y Maxilofacial',
            'cirugia_otorrinolaringologia' => 'Cirugía Otorrinolaringología',
            'cirugia_ortopedica' => 'Cirugía Ortopédica',
            'cirugia_dermatologica' => 'Cirugía Dermatológica',
            'cirugia_mano' => 'Cirugía Mano',
            'cirugia_torax' => 'Cirugía Tórax',
            'cirugia_general' => 'Cirugía General',
            'cirugia_ginecologica' => 'Cirugía Ginecológica',
            'cirugia_oftalmologica' => 'Cirugía Oftalmológica',
            'cirugia_vascular_angiologia' => 'Cirugía Vascular Y Angiología',
        ];

        return $tipos[$value] ?? $value;
    }

    protected function respondError($message, $code = 400)
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'error', 'message' => $message]);
        exit;
    }

    /**
     * Busca médicos activos en el módulo Leads según el término de búsqueda
     */
    protected function buscarMedicos()
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            global $db;

            $searchTerm = $_GET['term'] ?? '';
            $searchTerm = trim($searchTerm);

            if (strlen($searchTerm) < 2) {
                echo json_encode([]);
                exit;
            }

            // Buscar en Leads con estado_c = 'Activo' y que coincida con nombre o apellido
            $query = "SELECT l.id, l.first_name, l.last_name, lc.estado_c, lc.idusuario_c
                      FROM leads l
                      INNER JOIN leads_cstm lc ON l.id = lc.id_c
                      WHERE lc.estado_c = 'Activo'
                      AND l.deleted = 0
                      AND (
                          CONCAT(l.first_name, ' ', l.last_name) LIKE " . $db->quoted('%' . $searchTerm . '%') . "
                          OR l.first_name LIKE " . $db->quoted('%' . $searchTerm . '%') . "
                          OR l.last_name LIKE " . $db->quoted('%' . $searchTerm . '%') . "
                      )
                      ORDER BY l.first_name, l.last_name
                      LIMIT 20";

            $result = $db->query($query);
            $medicos = [];

            while ($row = $db->fetchByAssoc($result)) {
                $nombreCompleto = trim($row['first_name'] . ' ' . $row['last_name']);
                $medicos[] = [
                    'id' => $row['id'],
                    'nombre' => $nombreCompleto,
                    'idusuario_c' => $row['idusuario_c'] ?? ''
                ];
            }

            echo json_encode($medicos);
        } catch (Exception $e) {
            error_log("ERROR en buscarMedicos: " . $e->getMessage());
            echo json_encode([]);
        }
        exit;
    }

    protected function saveSolicitud($paciente, $requerimiento)
    {
        try {
            error_log("====== INICIO saveSolicitud ======");
            error_log("Tipo documento: " . $paciente['tipo_documento_c']);
            error_log("Número documento: " . $paciente['numero_documento2_c']);

            // 1. Buscar o crear el contacto en Contacts
            $contact = $this->findOrCreateContact($paciente);

            if (!$contact || empty($contact->id)) {
                error_log("ERROR: No se pudo crear/encontrar el contacto");
                return [
                    'module' => 'error',
                    'message' => 'Error al crear o encontrar el contacto'
                ];
            }

            error_log("Contacto obtenido correctamente - ID: " . $contact->id);

            // 2. Crear SIEMPRE una nueva oportunidad asociada al contacto
            $opportunity = $this->createOpportunity($contact, $requerimiento);

            if (!$opportunity || empty($opportunity->id)) {
                error_log("ERROR: No se pudo crear la oportunidad");
                return [
                    'module' => 'error',
                    'message' => 'Error al crear la oportunidad'
                ];
            }

            error_log("====== FIN saveSolicitud - ÉXITO ======");

            return [
                'module' => 'Opportunities',
                'contact_id' => $contact->id,
                'contact_name' => $contact->first_name . ' ' . $contact->last_name,
                'opportunity_id' => $opportunity->id,
                'opportunity_name' => $opportunity->name,
                'message' => 'Solicitud registrada exitosamente'
            ];
        } catch (Exception $e) {
            error_log("ERROR CRÍTICO en saveSolicitud: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            return [
                'module' => 'error',
                'message' => 'Error guardando: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Busca un contacto por tipo y número de documento, si no existe lo crea
     */
    protected function findOrCreateContact($paciente)
    {
        global $db;

        try {
            $tipoDocumento = trim($paciente['tipo_documento_c']);
            $numeroDocumento = trim($paciente['numero_documento2_c']);

            error_log("=== BÚSQUEDA DE CONTACTO ===");
            error_log("Tipo documento a buscar: [{$tipoDocumento}]");
            error_log("Número documento a buscar: [{$numeroDocumento}]");

            // Usar BeanFactory para buscar con mejor manejo de campos custom
            $contactBean = BeanFactory::newBean('Contacts');

            // Método 1: Buscar usando retrieve_by_string_fields
            $contactFound = $contactBean->retrieve_by_string_fields([
                'tipo_documento_c' => $tipoDocumento,
                'numero_documento2_c' => $numeroDocumento,
                'deleted' => 0
            ]);

            if ($contactFound && !empty($contactFound->id)) {
                error_log("✓ Contacto ENCONTRADO con ID: " . $contactFound->id);
                error_log("  Nombre: " . $contactFound->first_name . " " . $contactFound->last_name);
                error_log("  Tipo Doc: " . $contactFound->tipo_documento_c);
                error_log("  Num Doc: " . $contactFound->numero_documento2_c);
                return $contactFound;
            }

            // Método 2 alternativo: Query directa en tabla custom
            $queryAlt = "SELECT c.id, c.first_name, c.last_name, cc.tipo_documento_c, cc.numero_documento2_c
                         FROM contacts c
                         INNER JOIN contacts_cstm cc ON c.id = cc.id_c
                         WHERE cc.tipo_documento_c = " . $db->quote($tipoDocumento) . "
                         AND cc.numero_documento2_c = " . $db->quote($numeroDocumento) . "
                         AND c.deleted = 0
                         LIMIT 1";

            error_log("Query alternativa: " . $queryAlt);

            $resultAlt = $db->query($queryAlt);
            $rowAlt = $db->fetchByAssoc($resultAlt);

            if ($rowAlt && !empty($rowAlt['id'])) {
                error_log("✓ Contacto ENCONTRADO (método alternativo) con ID: " . $rowAlt['id']);
                $contact = BeanFactory::getBean('Contacts', $rowAlt['id']);
                if ($contact && !empty($contact->id)) {
                    return $contact;
                }
            }

            // No existe, crear nuevo contacto
            error_log("✗ Contacto NO encontrado. Creando nuevo contacto...");
            $contact = BeanFactory::newBean('Contacts');

            // Asignar campos estándar
            $contact->first_name = $paciente['primer_nombre_c'];
            if (!empty($paciente['segundo_nombre_c'])) {
                $contact->first_name .= ' ' . $paciente['segundo_nombre_c'];
            }
            $contact->last_name = trim($paciente['primer_apellido_c'] . ' ' . $paciente['segundo_apellido_c']);
            $contact->phone_mobile = $paciente['phone_mobile'];
            $contact->phone_work = $paciente['phone_work'];

            // Email
            if (!empty($paciente['email1'])) {
                $contact->email1 = $paciente['email1'];
            }

            // Campos personalizados
            $contact->tipo_documento_c = $tipoDocumento;
            $contact->numero_documento2_c = $numeroDocumento;

            // Guardar campos personalizados adicionales
            $contact->primer_nombre_c = $paciente['primer_nombre_c'];
            $contact->segundo_nombre_c = $paciente['segundo_nombre_c'];
            $contact->primer_apellido_c = $paciente['primer_apellido_c'];
            $contact->segundo_apellido_c = $paciente['segundo_apellido_c'];

            $contact->save();

            error_log("✓ Nuevo contacto creado con ID: " . $contact->id);
            error_log("  Tipo Doc guardado: " . $contact->tipo_documento_c);
            error_log("  Num Doc guardado: " . $contact->numero_documento2_c);

            return $contact;
        } catch (Exception $e) {
            error_log("ERROR en findOrCreateContact: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            return null;
        }
    }

    /**
     * Crea una oportunidad asociada al contacto
     */
    protected function createOpportunity($contact, $requerimiento)
    {
        try {
            error_log("Creando nueva oportunidad para contacto ID: " . $contact->id);

            $opportunity = BeanFactory::newBean('Opportunities');

            // Nombre de la oportunidad = Tipo de procedimiento (nombre completo)
            $opportunity->name = $this->getTipoProcedimientoLabel($requerimiento['tipo_procedimiento']);

            // Descripción = Descripción de la cirugía
            $opportunity->description = $requerimiento['descripcion_cirugia'];

            // Campos adicionales recomendados
            $opportunity->sales_stage = 'Qualification'; // Estado inicial
            $opportunity->opportunity_type = 'New Business';
            $opportunity->lead_source = 'Web Site';
            $opportunity->date_closed = date('Y-m-d', strtotime('+30 days')); // Fecha estimada de cierre

            // Si se seleccionó un médico con usuario asociado, asignar la oportunidad a ese usuario
            if (!empty($requerimiento['medico_usuario_id'])) {
                $opportunity->assigned_user_id = $requerimiento['medico_usuario_id'];
                error_log("Asignando oportunidad al usuario ID: " . $requerimiento['medico_usuario_id']);
            }

            $opportunity->save();

            error_log("Oportunidad creada con ID: " . $opportunity->id . " - Nombre: " . $opportunity->name);

            // Asociar la oportunidad con el contacto
            $opportunity->load_relationship('contacts');
            $opportunity->contacts->add($contact->id);

            error_log("Oportunidad asociada al contacto ID: " . $contact->id);

            // Si se seleccionó un médico, asociarlo a la oportunidad
            if (!empty($requerimiento['medico_id'])) {
                $opportunity->load_relationship('leads');
                $opportunity->leads->add($requerimiento['medico_id']);
                error_log("Médico (Lead) asociado a la oportunidad. Lead ID: " . $requerimiento['medico_id']);
            }

            return $opportunity;
        } catch (Exception $e) {
            error_log("ERROR en createOpportunity: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            return null;
        }
    }

    protected function renderForm($values = [], $errorMessage = '')
    {
        // Imprime formulario HTML con diseño mejorado
        $v = function($k) use ($values) { return htmlspecialchars($values[$k] ?? '', ENT_QUOTES); };

        echo '<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Registro de solicitud de cirugía | IQ Interquirófanos</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: "Inter", sans-serif;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      min-height: 100vh;
      padding: 20px 0;
    }
    .form-container {
      max-width: 1100px;
      margin: 0 auto;
    }
    .card {
      border: none;
      border-radius: 20px;
      box-shadow: 0 20px 60px rgba(0,0,0,0.15);
      overflow: hidden;
    }
    .card-header-custom {
      background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
      padding: 20px 30px;
      text-align: center;
      border: none;
    }
    .logo-container {
      background: white;
      padding: 12px 20px;
      border-radius: 12px;
      display: inline-block;
      margin-bottom: 12px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
    .logo-container img {
      max-width: 180px;
      height: auto;
      display: block;
    }
    .card-header-custom h3 {
      color: white;
      font-weight: 600;
      margin: 0;
      font-size: 1.3rem;
    }
    .card-body {
      padding: 40px;
      background: #ffffff;
      position: relative;
      overflow: hidden;
    }

    /* Progress Indicator */
    .progress-container {
      display: flex;
      justify-content: space-between;
      margin-bottom: 40px;
      position: relative;
    }
    .progress-step {
      flex: 1;
      text-align: center;
      position: relative;
    }
    .progress-step::before {
      content: "";
      position: absolute;
      top: 20px;
      left: 50%;
      right: -50%;
      height: 3px;
      background: #e2e8f0;
      z-index: 0;
    }
    .progress-step:last-child::before {
      display: none;
    }
    .progress-circle {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background: #e2e8f0;
      color: #a0aec0;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-weight: 600;
      position: relative;
      z-index: 1;
      transition: all 0.3s ease;
    }
    .progress-step.active .progress-circle {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
    }
    .progress-step.completed .progress-circle {
      background: #48bb78;
      color: white;
    }
    .progress-step.completed::before {
      background: #48bb78;
    }
    .progress-label {
      margin-top: 8px;
      font-size: 0.85rem;
      color: #718096;
      font-weight: 500;
    }
    .progress-step.active .progress-label {
      color: #667eea;
      font-weight: 600;
    }

    /* Form Steps */
    .form-steps-wrapper {
      position: relative;
      overflow: hidden;
    }
    .form-steps-container {
      display: flex;
      transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .form-step {
      min-width: 100%;
      opacity: 0;
      transition: opacity 0.3s ease;
    }
    .form-step.active {
      opacity: 1;
    }

    .form-label {
      font-weight: 500;
      color: #2d3748;
      margin-bottom: 8px;
      font-size: 0.95rem;
    }
    .form-control, .form-select {
      border: 2px solid #e2e8f0;
      border-radius: 10px;
      padding: 12px 16px;
      font-size: 0.95rem;
      transition: all 0.3s ease;
    }
    .form-control:focus, .form-select:focus {
      border-color: #667eea;
      box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }
    textarea.form-control {
      resize: vertical;
      min-height: 120px;
    }

    /* Buttons */
    .form-navigation {
      display: flex;
      justify-content: space-between;
      margin-top: 30px;
      gap: 15px;
    }
    .btn-nav {
      padding: 14px 35px;
      font-weight: 600;
      font-size: 1rem;
      border-radius: 10px;
      transition: all 0.3s ease;
      border: none;
      cursor: pointer;
    }
    .btn-prev {
      background: #e2e8f0;
      color: #4a5568;
    }
    .btn-prev:hover {
      background: #cbd5e0;
      transform: translateY(-2px);
    }
    .btn-next, .btn-submit {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
    }
    .btn-next:hover, .btn-submit:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
    }

    .alert {
      border-radius: 10px;
      border: none;
      padding: 16px 20px;
      font-size: 0.95rem;
      margin-bottom: 20px;
    }
    .step-title {
      color: #2d3748;
      font-weight: 600;
      font-size: 1.3rem;
      margin-bottom: 25px;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    /* Autocomplete Styles */
    .autocomplete-suggestions {
      position: absolute;
      top: 100%;
      left: 0;
      right: 0;
      background: white;
      border: 2px solid #e2e8f0;
      border-top: none;
      border-radius: 0 0 10px 10px;
      max-height: 200px;
      overflow-y: auto;
      z-index: 1000;
      display: none;
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
    .autocomplete-suggestions.active {
      display: block;
    }
    .autocomplete-item {
      padding: 12px 16px;
      cursor: pointer;
      transition: background 0.2s ease;
      border-bottom: 1px solid #f7fafc;
    }
    .autocomplete-item:last-child {
      border-bottom: none;
    }
    .autocomplete-item:hover {
      background: #f7fafc;
      color: #667eea;
      font-weight: 500;
    }
    .autocomplete-item.loading {
      text-align: center;
      color: #a0aec0;
      cursor: default;
    }
    .autocomplete-item.no-results {
      text-align: center;
      color: #a0aec0;
      cursor: default;
      padding: 16px;
    }
  </style>
</head>
<body>
  <div class="container form-container">
    <div class="card">
      <div class="card-header-custom">
        <div class="logo-container">
          <img src="https://iqinterquirofanos.com/wp-content/uploads/2024/09/logo-iq-blck.png" alt="IQ Interquirófanos">
        </div>
        <h3>Formulario - Solicitud de cirugía</h3>
      </div>

      <div class="card-body">';

        if ($errorMessage) {
            echo '<div class="alert alert-danger">
                    <strong>⚠️ Error:</strong> '.htmlspecialchars($errorMessage, ENT_QUOTES).'
                  </div>';
        }

        echo '<!-- Progress Indicator -->
        <div class="progress-container">
          <div class="progress-step active" data-step="1">
            <div class="progress-circle">1</div>
            <div class="progress-label">Información Personal</div>
          </div>
          <div class="progress-step" data-step="2">
            <div class="progress-circle">2</div>
            <div class="progress-label">Contacto</div>
          </div>
          <div class="progress-step" data-step="3">
            <div class="progress-circle">3</div>
            <div class="progress-label">Procedimiento</div>
          </div>
        </div>

        <form method="post" action="' . htmlspecialchars($_SERVER["REQUEST_URI"]) . '" id="multiStepForm">
          <div class="form-steps-wrapper">
            <div class="form-steps-container">

              <!-- PASO 1: Información Personal -->
              <div class="form-step active" data-step="1">
                <h4 class="step-title">📋 Información Personal</h4>
                <div class="row g-4">

            <div class="col-md-6">
              <label class="form-label">Primer nombre <span class="text-danger">*</span></label>
              <input name="primer_nombre" class="form-control" required value="'.$v('primer_nombre').'" placeholder="Ej: Juan">
            </div>
            <div class="col-md-6">
              <label class="form-label">Segundo nombre</label>
              <input name="segundo_nombre" class="form-control" value="'.$v('segundo_nombre').'" placeholder="Ej: Carlos">
            </div>

            <div class="col-md-6">
              <label class="form-label">Primer apellido <span class="text-danger">*</span></label>
              <input name="primer_apellido" class="form-control" required value="'.$v('primer_apellido').'" placeholder="Ej: Pérez">
            </div>
            <div class="col-md-6">
              <label class="form-label">Segundo apellido</label>
              <input name="segundo_apellido" class="form-control" value="'.$v('segundo_apellido').'" placeholder="Ej: Gómez">
            </div>

            <div class="col-md-4">
              <label class="form-label">Tipo de documento <span class="text-danger">*</span></label>
              <select name="tipo_documento" class="form-control form-select" required>
                <option value="">Seleccione...</option>
                <option value="CC" '.($v("tipo_documento") === "CC" ? "selected" : "").'>Cédula de Ciudadanía</option>
                <option value="AS" '.($v("tipo_documento") === "AS" ? "selected" : "").'>Adulto Sin Identificación (AS)</option>
                <option value="CE" '.($v("tipo_documento") === "CE" ? "selected" : "").'>Cédula de Extranjería (CE)</option>
                <option value="TI" '.($v("tipo_documento") === "TI" ? "selected" : "").'>Tarjeta de Identidad (TI)</option>
                <option value="PA" '.($v("tipo_documento") === "PA" ? "selected" : "").'>Pasaporte (PA)</option>
                <option value="PE" '.($v("tipo_documento") === "PE" ? "selected" : "").'>Permiso Especial de Permanencia (PE)</option>
                <option value="RC" '.($v("tipo_documento") === "RC" ? "selected" : "").'>Registro Civil (RC)</option>
                <option value="MS" '.($v("tipo_documento") === "MS" ? "selected" : "").'>Menor Sin Identificación (MS)</option>
                <option value="NU" '.($v("tipo_documento") === "NU" ? "selected" : "").'>Número Único de Identificación (NU)</option>
                <option value="NIT" '.($v("tipo_documento") === "NIT" ? "selected" : "").'>Número de Identificación Tributaria (NIT)</option>
                <option value="PT" '.($v("tipo_documento") === "PT" ? "selected" : "").'>Permiso Temporal (PT)</option>
              </select>
            </div>
            <div class="col-md-8">
              <label class="form-label">Número de documento <span class="text-danger">*</span></label>
              <input name="numero_documento" class="form-control" required value="'.$v('numero_documento').'" placeholder="Ej: 1234567890">
            </div>
                </div>

                <!-- Botones de navegación Paso 1 -->
                <div class="form-navigation">
                  <div></div>
                  <button type="button" class="btn-nav btn-next" onclick="nextStep()">Siguiente →</button>
                </div>
              </div>

              <!-- PASO 2: Información de Contacto -->
              <div class="form-step" data-step="2">
                <h4 class="step-title">📞 Información de Contacto</h4>
                <div class="row g-4">

            <div class="col-md-6">
              <label class="form-label">Celular <span class="text-danger">*</span></label>
              <input name="celular" class="form-control" required value="'.$v('celular').'" placeholder="Ej: 3001234567" type="tel">
            </div>
            <div class="col-md-6">
              <label class="form-label">Teléfono alternativo</label>
              <input name="telefono_alternativo" class="form-control" value="'.$v('telefono_alternativo').'" placeholder="Ej: 6011234567" type="tel">
            </div>

            <div class="col-12">
              <label class="form-label">Email</label>
              <input name="email" class="form-control" type="email" value="'.$v('email').'" placeholder="ejemplo@correo.com">
            </div>
                </div>

                <!-- Botones de navegación Paso 2 -->
                <div class="form-navigation">
                  <button type="button" class="btn-nav btn-prev" onclick="prevStep()">← Anterior</button>
                  <button type="button" class="btn-nav btn-next" onclick="nextStep()">Siguiente →</button>
                </div>
              </div>

              <!-- PASO 3: Información del Procedimiento -->
              <div class="form-step" data-step="3">
                <h4 class="step-title">🏥 Información del Procedimiento</h4>
                <div class="row g-4">

            <div class="col-12">
              <label class="form-label">Tipo de procedimiento <span class="text-danger">*</span></label>
              <select name="tipo_procedimiento" id="tipo_procedimiento" class="form-control form-select" required>
                <option value="">Seleccione un tipo de procedimiento...</option>
                <option value="cirugia_plastica_estetica" '.($v('tipo_procedimiento') === 'cirugia_plastica_estetica' ? 'selected' : '').'>Cirugía Plástica Y Estética</option>
                <option value="cirugia_urologia" '.($v('tipo_procedimiento') === 'cirugia_urologia' ? 'selected' : '').'>Cirugía Urología</option>
                <option value="cirugia_bariatrica" '.($v('tipo_procedimiento') === 'cirugia_bariatrica' ? 'selected' : '').'>Cirugía Bariátrica</option>
                <option value="cirugia_oral_maxilofacial" '.($v('tipo_procedimiento') === 'cirugia_oral_maxilofacial' ? 'selected' : '').'>Cirugía Oral Y Maxilofacial</option>
                <option value="cirugia_otorrinolaringologia" '.($v('tipo_procedimiento') === 'cirugia_otorrinolaringologia' ? 'selected' : '').'>Cirugía Otorrinolaringología</option>
                <option value="cirugia_ortopedica" '.($v('tipo_procedimiento') === 'cirugia_ortopedica' ? 'selected' : '').'>Cirugía Ortopédica</option>
                <option value="cirugia_dermatologica" '.($v('tipo_procedimiento') === 'cirugia_dermatologica' ? 'selected' : '').'>Cirugía Dermatológica</option>
                <option value="cirugia_mano" '.($v('tipo_procedimiento') === 'cirugia_mano' ? 'selected' : '').'>Cirugía Mano</option>
                <option value="cirugia_torax" '.($v('tipo_procedimiento') === 'cirugia_torax' ? 'selected' : '').'>Cirugía Tórax</option>
                <option value="cirugia_general" '.($v('tipo_procedimiento') === 'cirugia_general' ? 'selected' : '').'>Cirugía General</option>
                <option value="cirugia_ginecologica" '.($v('tipo_procedimiento') === 'cirugia_ginecologica' ? 'selected' : '').'>Cirugía Ginecológica</option>
                <option value="cirugia_oftalmologica" '.($v('tipo_procedimiento') === 'cirugia_oftalmologica' ? 'selected' : '').'>Cirugía Oftalmológica</option>
                <option value="cirugia_vascular_angiologia" '.($v('tipo_procedimiento') === 'cirugia_vascular_angiologia' ? 'selected' : '').'>Cirugía Vascular Y Angiología</option>
              </select>
            </div>

            <div class="col-12">
              <div class="alert alert-info" style="background: #e6f3ff; border-left: 4px solid #667eea; padding: 15px; margin-bottom: 15px; border-radius: 10px;">
                <strong>ℹ️ Información:</strong> Si usted ya conoce al médico con el que desea operarse, por favor búsquelo y selecciónelo para asignarle la gestión de su solicitud.
              </div>
              <label class="form-label">Seleccione un médico</label>
              <div style="position: relative;">
                <input type="text"
                       id="medico_autocomplete"
                       class="form-control"
                       placeholder="Escriba para buscar médicos activos..."
                       value="'.$v('medico_nombre').'"
                       autocomplete="off">
                <input type="hidden" name="medico_id" id="medico_id" value="'.$v('medico_id').'">
                <input type="hidden" name="medico_nombre" id="medico_nombre" value="'.$v('medico_nombre').'">
                <input type="hidden" name="medico_usuario_id" id="medico_usuario_id" value="'.$v('medico_usuario_id').'">
                <div id="medico_suggestions" class="autocomplete-suggestions"></div>
              </div>
            </div>

            <div class="col-12">
              <label class="form-label">Descripción de la cirugía <span class="text-danger">*</span></label>
              <textarea name="descripcion_cirugia" class="form-control" required placeholder="Describa detalladamente el procedimiento quirúrgico solicitado...">'.htmlspecialchars($values['descripcion_cirugia']?? '', ENT_QUOTES).'</textarea>
            </div>
                </div>

                <!-- Botones de navegación Paso 3 -->
                <div class="form-navigation">
                  <button type="button" class="btn-nav btn-prev" onclick="prevStep()">← Anterior</button>
                  <button type="submit" class="btn-nav btn-submit">✉️ Enviar solicitud</button>
                </div>
              </div>

            </div>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script>
    let currentStep = 1;
    const totalSteps = 3;

    function updateProgress() {
      // Actualizar indicadores de progreso
      document.querySelectorAll(".progress-step").forEach((step, index) => {
        const stepNumber = index + 1;
        if (stepNumber < currentStep) {
          step.classList.add("completed");
          step.classList.remove("active");
        } else if (stepNumber === currentStep) {
          step.classList.add("active");
          step.classList.remove("completed");
        } else {
          step.classList.remove("active", "completed");
        }
      });

      // Actualizar pasos del formulario
      document.querySelectorAll(".form-step").forEach((step, index) => {
        const stepNumber = index + 1;
        step.classList.toggle("active", stepNumber === currentStep);
      });

      // Animar el contenedor
      const container = document.querySelector(".form-steps-container");
      const offset = -(currentStep - 1) * 100;
      container.style.transform = `translateX(${offset}%)`;
    }

    function validateStep(step) {
      const currentFormStep = document.querySelector(`.form-step[data-step="${step}"]`);
      const inputs = currentFormStep.querySelectorAll("input[required], select[required], textarea[required]");

      let isValid = true;
      inputs.forEach(input => {
        if (!input.value.trim()) {
          isValid = false;
          input.classList.add("is-invalid");
          // Agregar clase de Bootstrap para mostrar error
          if (!input.nextElementSibling || !input.nextElementSibling.classList.contains("invalid-feedback")) {
            const feedback = document.createElement("div");
            feedback.classList.add("invalid-feedback");
            feedback.style.display = "block";
            feedback.textContent = "Este campo es obligatorio";
            input.parentNode.appendChild(feedback);
          }
        } else {
          input.classList.remove("is-invalid");
          const feedback = input.parentNode.querySelector(".invalid-feedback");
          if (feedback) {
            feedback.remove();
          }
        }
      });

      return isValid;
    }

    function nextStep() {
      if (!validateStep(currentStep)) {
        return;
      }

      if (currentStep < totalSteps) {
        currentStep++;
        updateProgress();
        // Scroll suave al inicio del formulario
        document.querySelector(".card-body").scrollIntoView({ behavior: "smooth", block: "start" });
      }
    }

    function prevStep() {
      if (currentStep > 1) {
        currentStep--;
        updateProgress();
        // Scroll suave al inicio del formulario
        document.querySelector(".card-body").scrollIntoView({ behavior: "smooth", block: "start" });
      }
    }

    // Validación en tiempo real
    document.addEventListener("DOMContentLoaded", function() {
      const form = document.getElementById("multiStepForm");

      form.querySelectorAll("input[required], select[required], textarea[required]").forEach(input => {
        input.addEventListener("input", function() {
          if (this.value.trim()) {
            this.classList.remove("is-invalid");
            const feedback = this.parentNode.querySelector(".invalid-feedback");
            if (feedback) {
              feedback.remove();
            }
          }
        });
      });

      // Validar antes de enviar
      form.addEventListener("submit", function(e) {
        if (!validateStep(currentStep)) {
          e.preventDefault();
          return false;
        }
      });

      // ===== AUTOCOMPLETE DE MÉDICOS =====
      const medicoInput = document.getElementById("medico_autocomplete");
      const medicoIdInput = document.getElementById("medico_id");
      const medicoNombreInput = document.getElementById("medico_nombre");
      const medicoUsuarioIdInput = document.getElementById("medico_usuario_id");
      const suggestionsContainer = document.getElementById("medico_suggestions");

      let searchTimeout = null;
      let currentFocus = -1;

      // Función para buscar médicos
      function buscarMedicos(term) {
        if (term.length < 2) {
          suggestionsContainer.classList.remove("active");
          return;
        }

        // Mostrar loading
        suggestionsContainer.innerHTML = \'<div class="autocomplete-item loading">Buscando médicos...</div>\';
        suggestionsContainer.classList.add("active");

        // Hacer petición AJAX
        const currentUrl = new URL(window.location.href);
        currentUrl.searchParams.set("action", "buscar_medicos");
        currentUrl.searchParams.set("term", term);

        fetch(currentUrl.toString())
          .then(response => response.json())
          .then(medicos => {
            if (medicos.length === 0) {
              suggestionsContainer.innerHTML = \'<div class="autocomplete-item no-results">No se encontraron médicos activos</div>\';
            } else {
              suggestionsContainer.innerHTML = "";
              medicos.forEach(medico => {
                const div = document.createElement("div");
                div.className = "autocomplete-item";
                div.textContent = medico.nombre;
                div.dataset.id = medico.id;
                div.dataset.nombre = medico.nombre;
                div.dataset.usuarioId = medico.idusuario_c || "";

                div.addEventListener("click", function() {
                  seleccionarMedico(this.dataset.id, this.dataset.nombre, this.dataset.usuarioId);
                });

                suggestionsContainer.appendChild(div);
              });
            }
            suggestionsContainer.classList.add("active");
          })
          .catch(error => {
            console.error("Error buscando médicos:", error);
            suggestionsContainer.innerHTML = \'<div class="autocomplete-item no-results">Error al buscar médicos</div>\';
          });
      }

      // Función para seleccionar un médico
      function seleccionarMedico(id, nombre, usuarioId) {
        medicoInput.value = nombre;
        medicoIdInput.value = id;
        medicoNombreInput.value = nombre;
        medicoUsuarioIdInput.value = usuarioId || "";
        suggestionsContainer.classList.remove("active");
        currentFocus = -1;

        // Log para verificar
        console.log("Médico seleccionado:", {
          id: id,
          nombre: nombre,
          usuarioId: usuarioId
        });
      }

      // Event listener para el input
      medicoInput.addEventListener("input", function() {
        const term = this.value.trim();

        // Limpiar el ID si el usuario está escribiendo
        if (medicoIdInput.value && this.value !== medicoNombreInput.value) {
          medicoIdInput.value = "";
          medicoNombreInput.value = "";
          medicoUsuarioIdInput.value = "";
        }

        // Cancelar búsqueda anterior
        if (searchTimeout) {
          clearTimeout(searchTimeout);
        }

        // Debounce - esperar 300ms después de que el usuario deje de escribir
        searchTimeout = setTimeout(() => {
          buscarMedicos(term);
        }, 300);
      });

      // Cerrar sugerencias al hacer clic fuera
      document.addEventListener("click", function(e) {
        if (!medicoInput.contains(e.target) && !suggestionsContainer.contains(e.target)) {
          suggestionsContainer.classList.remove("active");
        }
      });

      // Navegación con teclado (flechas arriba/abajo y Enter)
      medicoInput.addEventListener("keydown", function(e) {
        const items = suggestionsContainer.querySelectorAll(".autocomplete-item:not(.loading):not(.no-results)");

        if (e.key === "ArrowDown") {
          e.preventDefault();
          currentFocus++;
          if (currentFocus >= items.length) currentFocus = 0;
          setActive(items);
        } else if (e.key === "ArrowUp") {
          e.preventDefault();
          currentFocus--;
          if (currentFocus < 0) currentFocus = items.length - 1;
          setActive(items);
        } else if (e.key === "Enter") {
          e.preventDefault();
          if (currentFocus > -1 && items[currentFocus]) {
            items[currentFocus].click();
          }
        } else if (e.key === "Escape") {
          suggestionsContainer.classList.remove("active");
          currentFocus = -1;
        }
      });

      function setActive(items) {
        if (!items || items.length === 0) return;

        // Remover clase active de todos
        items.forEach(item => item.style.background = "");

        // Agregar clase active al actual
        if (currentFocus >= 0 && currentFocus < items.length) {
          items[currentFocus].style.background = "#f7fafc";
          items[currentFocus].style.color = "#667eea";
          items[currentFocus].style.fontWeight = "500";
        }
      }
    });
  </script>
</body>
</html>';
    }

    protected function renderSuccess($savedInfo)
    {
        $html = '<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Solicitud enviada | IQ Interquirófanos</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: "Inter", sans-serif;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      min-height: 100vh;
      padding: 20px 0;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .success-container {
      max-width: 600px;
      margin: 0 auto;
    }
    .card {
      border: none;
      border-radius: 20px;
      box-shadow: 0 20px 60px rgba(0,0,0,0.15);
      overflow: hidden;
    }
    .card-header-custom {
      background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
      padding: 20px 30px;
      text-align: center;
      border: none;
    }
    .logo-container {
      background: white;
      padding: 12px 20px;
      border-radius: 12px;
      display: inline-block;
      margin-bottom: 0;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
    .logo-container img {
      max-width: 180px;
      height: auto;
      display: block;
    }
    .card-body {
      padding: 50px 40px;
      text-align: center;
      background: #ffffff;
    }
    .success-icon {
      width: 80px;
      height: 80px;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 30px;
      animation: scaleIn 0.5s ease-out;
    }
    .success-icon svg {
      width: 45px;
      height: 45px;
      color: white;
    }
    @keyframes scaleIn {
      0% { transform: scale(0); }
      50% { transform: scale(1.1); }
      100% { transform: scale(1); }
    }
    h3 {
      color: #2d3748;
      font-weight: 700;
      margin-bottom: 20px;
      font-size: 1.8rem;
    }
    .info-box {
      background: #f7fafc;
      border-radius: 15px;
      padding: 25px;
      margin: 30px 0;
      text-align: left;
      border-left: 4px solid #667eea;
    }
    .info-item {
      display: flex;
      justify-content: space-between;
      padding: 10px 0;
      border-bottom: 1px solid #e2e8f0;
    }
    .info-item:last-child {
      border-bottom: none;
    }
    .info-label {
      font-weight: 600;
      color: #4a5568;
    }
    .info-value {
      color: #2d3748;
      font-weight: 500;
    }
    .btn-back {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      border: none;
      padding: 14px 40px;
      font-weight: 600;
      font-size: 1rem;
      border-radius: 10px;
      color: white;
      text-decoration: none;
      display: inline-block;
      transition: all 0.3s ease;
      box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
      margin-top: 20px;
    }
    .btn-back:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
      color: white;
    }
    .success-message {
      color: #4a5568;
      font-size: 1.1rem;
      margin-bottom: 10px;
    }
  </style>
</head>
<body>
  <div class="container success-container">
    <div class="card">
      <div class="card-header-custom">
        <div class="logo-container">
          <img src="https://iqinterquirofanos.com/wp-content/uploads/2024/09/logo-iq-blck.png" alt="IQ Interquirófanos">
        </div>
      </div>

      <div class="card-body">
        <div class="success-icon">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
          </svg>
        </div>

        <h3>¡Solicitud enviada correctamente!</h3>
        <p class="success-message">
          Su solicitud de cirugía ha sido registrada exitosamente.<br>
          Nos contactaremos pronto al número '.htmlspecialchars($savedInfo['paciente_celular'] ?? '', ENT_QUOTES).'
        </p>

        <div class="info-box">
          <div class="info-item">
            <span class="info-label">👤 Nombre del paciente:</span>
            <span class="info-value">'.htmlspecialchars($savedInfo['contact_name'] ?? '', ENT_QUOTES).'</span>
          </div>
          <div class="info-item">
            <span class="info-label">📄 Tipo de documento:</span>
            <span class="info-value">'.htmlspecialchars($savedInfo['paciente_tipo_doc'] ?? '', ENT_QUOTES).'</span>
          </div>
          <div class="info-item">
            <span class="info-label">🔢 Número de documento:</span>
            <span class="info-value">'.htmlspecialchars($savedInfo['paciente_num_doc'] ?? '', ENT_QUOTES).'</span>
          </div>
          <div class="info-item">
            <span class="info-label">🏥 Solicitud:</span>
            <span class="info-value">'.html_entity_decode(htmlspecialchars($savedInfo['opportunity_name'] ?? '', ENT_QUOTES), ENT_QUOTES | ENT_HTML5, 'UTF-8').'</span>
          </div>';

          if (!empty($savedInfo['medico_nombre'])) {
            $html .= '
          <div class="info-item">
            <span class="info-label">👨‍⚕️ Médico asignado:</span>
            <span class="info-value">'.htmlspecialchars($savedInfo['medico_nombre'], ENT_QUOTES).'</span>
          </div>';
          }

          $html .= '
          <div class="info-item" style="display: block; padding: 15px 0;">
            <span class="info-label" style="display: block; margin-bottom: 8px;">📋 Detalle de solicitud:</span>
            <span class="info-value" style="display: block; color: #4a5568; line-height: 1.6;">'.nl2br(htmlspecialchars($savedInfo['detalle_cirugia'] ?? '', ENT_QUOTES)).'</span>
          </div>
        </div>

        <a href="'.htmlspecialchars($_SERVER["REQUEST_URI"]).'" class="btn-back">
          ← Registrar otra solicitud
        </a>
      </div>
    </div>
  </div>
</body>
</html>';
        echo $html;
    }
}

// Ejecutar EntryPoint
$entry = new PacienteEntryPoint();
$entry->run();