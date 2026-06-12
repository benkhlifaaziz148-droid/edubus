<?php
require_once __DIR__ . '/../db.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    echo "ID du cours manquant ou invalide.";
    exit;
}

$id = (int) $_GET['id'];

try {
    $stmt = $pdo->prepare("SELECT titre, typeContenu, fichier FROM cours WHERE idCours = ?");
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

    $titre_clean = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $cours['titre']);
    
    if ($cours['typeContenu'] === 'pdf') {
        header('Content-Description: File Transfer');
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="cours_' . $titre_clean . '.pdf"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . strlen($cours['fichier']));
        
        echo $cours['fichier']; // Affiche le contenu binaire (BLOB)
        exit;
    } else {
        // Fallback si c'est un autre type (audio/video, etc) au cas où ce serait stocké en base
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="document_' . $titre_clean . '"');
        echo $cours['fichier'];
        exit;
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo "Erreur serveur.";
    error_log("Download error: " . $e->getMessage());
}
