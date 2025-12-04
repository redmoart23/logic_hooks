<?php
if (!isset($_GET['id'])) {
    die("Documento no especificado");
}

$docId = $_GET['id'];

require_once 'modules/Documents/Document.php';

$doc = new Document();

if (!$doc->retrieve($docId)) {
    die("Documento no encontrado");
}

$file_location = "upload/{$doc->document_revision_id}";
if (!file_exists($file_location)) {
    die("Archivo no encontrado");
}

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $doc->document_name . '"');

readfile($file_location);
exit;
