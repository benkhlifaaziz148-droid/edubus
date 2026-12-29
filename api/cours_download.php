<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/pdf.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    echo "ID du cours manquant ou invalide.";
    exit;
}

$id = (int) $_GET['id'];

$mimeMap = [
    'pdf'  => 'application/pdf',
    'mp3'  => 'audio/mpeg',
    'wav'  => 'audio/wav',
    'mp4'  => 'video/mp4',
    'mov'  => 'video/quicktime',
    'avi'  => 'video/x-msvideo',
    'doc'  => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'ppt'  => 'application/vnd.ms-powerpoint',
    'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
];

try {
    $stmt = $pdo->prepare("SELECT titre, description, typeContenu, fichier FROM cours WHERE idCours = ?");
    $stmt->execute([$id]);
    $cours = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cours) {
        http_response_code(404);
        echo "Cours introuvable.";
        exit;
    }

    if (empty($cours['fichier'])) {
        http_response_code(404);
        echo "Aucun fichier associé à ce cours.";
        exit;
    }

    $uploadDir = __DIR__ . '/../uploads/cours/';
    $filename = basename($cours['fichier']);
    $filePath = $uploadDir . $filename;

    // Certains cours générés par l'ancien script ont perdu leur fichier : on recrée un PDF avec le texte conservé.
    if (!is_file($filePath) && strncmp((string)$cours['fichier'], '%PDF', 4) === 0) {
        $pdf = eb_course_pdf($cours['titre'], '', (string)$cours['description']);
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="cours_' . $id . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
        exit;
    }

    if (!is_file($filePath)) {
        http_response_code(404);
        echo "Fichier introuvable sur le serveur.";
        exit;
    }

    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $titreClean = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $cours['titre']);
    $downloadName = 'cours_' . $titreClean . ($ext ? '.' . $ext : '');
    $mime = $mimeMap[$ext] ?? 'application/octet-stream';
    $inline = ($cours['typeContenu'] === 'pdf' || $ext === 'pdf');

    header('Content-Description: File Transfer');
    header('X-Content-Type-Options: nosniff');
    header('Content-Type: ' . $mime);
    header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $downloadName . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($filePath));
    readfile($filePath);
    exit;

} catch (PDOException $e) {
    http_response_code(500);
    echo "Erreur serveur.";
    error_log("Download error: " . $e->getMessage());
}
