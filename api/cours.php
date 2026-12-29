<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/core.php';

try {
    // Ne pas sélectionner la colonne 'fichier' (LONGBLOB) car ça casserait le JSON
    // A la place, on génère un lien de téléchargement
    $stmt = $pdo->query("SELECT idCours, titre, description, typeContenu, fichier AS nomFichier, dateAjout, idAdmin FROM cours ORDER BY dateAjout DESC");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $base_url = eb_base_url();

    foreach ($rows as &$row) {
        // L'application mobile s'attend sûrement à lire la clé 'fichier'
        // On remplace donc le blob binaire par l'URL complète de l'API de téléchargement
        $row['extension'] = strlen($row['nomFichier']) < 200 ? strtolower(pathinfo($row['nomFichier'], PATHINFO_EXTENSION)) : 'pdf';
        unset($row['nomFichier']);
        $row['fichier'] = $base_url . "/api/cours_download.php?id=" . $row['idCours'];
        $row['download_url'] = $row['fichier']; // On garde download_url au cas où
    }

    echo json_encode(['success' => true, 'cours' => $rows], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log('cours api error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur base de données']);
}
