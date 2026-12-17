<?php
/**
 * Serves a generated prescription PDF inline (or for download) to authenticated staff.
 */
require_once __DIR__ . '/includes/session.php';
start_clinic_session();
require_once __DIR__ . '/config/prescriptions.php';

if (empty($_SESSION['lumina_admin'])) {
    http_response_code(403);
    exit('Staff login required to view prescription PDFs.');
}

$ref = trim((string) ($_GET['ref'] ?? ''));
$record = $ref !== '' ? get_prescription_by_reference($ref) : null;
$pdfPath = (string) ($record['pdf_path'] ?? '');
if ($record !== null && ($pdfPath === '' || !is_file($pdfPath)) && !empty($record['pdf_filename'])) {
    $portablePath = PRESCRIPTIONS_DIR . DIRECTORY_SEPARATOR . basename((string) $record['pdf_filename']);
    if (is_file($portablePath)) {
        $pdfPath = $portablePath;
    }
}

if ($record === null || $pdfPath === '' || !is_file($pdfPath)) {
    http_response_code(404);
    exit('Prescription PDF not found.');
}

$filename = basename((string) ($record['pdf_filename'] ?? 'Prescription.pdf'));
$download = isset($_GET['download']) && $_GET['download'] === '1';

header('Content-Type: application/pdf');
header('Content-Disposition: ' . ($download ? 'attachment' : 'inline') . '; filename="' . str_replace('"', '', $filename) . '"');
header('Content-Length: ' . (string) filesize($pdfPath));
header('Cache-Control: private, max-age=0, must-revalidate');
readfile($pdfPath);
exit;
