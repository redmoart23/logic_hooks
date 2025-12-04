<?php
// ===============================
// PUBLIC DOWNLOAD DE NOTAS (sin login)
// ===============================

if (!isset($_GET['id'])) {
    die("Nota no especificada");
}

$noteId = $_GET['id'];

require_once 'include/entryPoint.php';
require_once 'modules/Notes/Note.php';

$note = new Note();
if (!$note->retrieve($noteId)) {
    die("Nota no encontrada");
}

$file_location = "upload/{$note->id}";

if (!file_exists($file_location)) {
    die("Archivo no encontrado");
}

// Cabeceras CORS (para Angular)
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type");

// Cabeceras de descarga
header('Content-Type: ' . ($note->file_mime_type ?: 'application/octet-stream'));
header('Content-Disposition: attachment; filename="' . $note->filename . '"');
header('Content-Length: ' . filesize($file_location));

readfile($file_location);
exit;
