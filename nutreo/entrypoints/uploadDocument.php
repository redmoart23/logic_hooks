<?php
if (!defined('sugarEntry') || !sugarEntry) {
    define('sugarEntry', true);
}

// 🔑 Headers CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once 'modules/Documents/Document.php';
require_once 'modules/Notes/Note.php';
require_once 'include/upload_file.php';

global $current_user;
$current_user = BeanFactory::getBean('Users', '1'); // usuario asignado

// ⚡ Datos esperados en POST
$docName   = $_POST['doc_name'] ?? 'Documento sin nombre';
$fileName  = $_POST['filename'] ?? 'archivo_sin_nombre.txt';
$fileBase64 = $_POST['file_base64'] ?? null;

if (!$fileBase64) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'No se recibió el archivo en base64'
    ]);
    exit;
}

// 1. Crear Documento
$doc = BeanFactory::newBean('Documents');
$doc->name = $docName;
$doc->assigned_user_id = $current_user->id;
$doc->save();

// 2. Decodificar archivo base64 a temporal
$tempPath = sys_get_temp_dir() . '/' . uniqid() . '_' . $fileName;
file_put_contents($tempPath, base64_decode($fileBase64));

// 3. Usar UploadFile para moverlo
$upload = new UploadFile('filename');
$upload->temp_file_location = $tempPath;
$upload->stored_file_name = $upload->create_stored_filename();
$upload->final_move($upload->stored_file_name);

// 4. Crear la Note (donde vive el archivo físicamente)
$note = BeanFactory::newBean('Notes');
$note->name = $fileName;
$note->filename = $fileName;
$note->parent_type = 'Documents';
$note->parent_id = $doc->id;
$note->assigned_user_id = $current_user->id;
$note->save();

// 5. Subir archivo a la Note
$upload->upload_doc('Notes', $note->id, 'filename');

// 6. Respuesta
echo json_encode([
    'success' => true,
    'document_id' => $doc->id,
    'note_id' => $note->id,
    'filename' => $fileName
]);