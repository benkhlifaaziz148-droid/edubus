<?php
// Trajet handler - processes all CRUD operations for trajects
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/core.php';
eb_require_admin_json();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// if edit_trajet is in POST, redirect with get param
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_trajet'])) {
    $trajetId = intval($_POST['edit_trajet']);
    header('Location: ?page=trajets&edit='.$trajetId);
    exit;
}

// handle DELETE traject
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_trajet'])) {
    $trajetId = intval($_POST['delete_trajet']);
    try {
        $stmt = $pdo->prepare('DELETE FROM trajet WHERE idTrajet = :id');
        $stmt->execute([':id' => $trajetId]);
        $_SESSION['flash_success'] = 'Trajet supprimé avec succès !';
    } catch (PDOException $e) {
        error_log('Failed deleting trajet: '.$e->getMessage());
        $_SESSION['flash_error'] = 'Erreur lors de la suppression du trajet.';
    }
    header('Location: ?page=trajets');
    exit;
}

// CREATE / UPDATE traject logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['save_trajet']) || isset($_POST['update_trajet']))) {
    $trajetNom = trim($_POST['trajet_nom'] ?? '');
    $idBus = isset($_POST['id_bus']) && $_POST['id_bus'] !== '' ? (int)$_POST['id_bus'] : null;
    $dateTrajet = $_POST['date_trajet'] ?? null;
    $departLat = eb_coord($_POST['depart_lat'] ?? null, 90);
    $departLng = eb_coord($_POST['depart_lng'] ?? null, 180);
    $arriveeLat = eb_coord($_POST['arrivee_lat'] ?? null, 90);
    $arriveeLng = eb_coord($_POST['arrivee_lng'] ?? null, 180);
    $distanceKm = isset($_POST['distance_km']) ? (float)$_POST['distance_km'] : null;
    $waypoints = [];
    foreach (json_decode($_POST['waypoints_json'] ?? '[]', true) ?: [] as $pt) {
        $la = eb_coord($pt['lat'] ?? null, 90);
        $ln = eb_coord($pt['lng'] ?? null, 180);
        if ($la !== null && $ln !== null) {
            $waypoints[] = ['lat' => $la, 'lng' => $ln];
        }
    }
    $waypointsJson = json_encode($waypoints);
    $trajetId = isset($_POST['id_trajet']) ? intval($_POST['id_trajet']) : null;
    $isUpdate = isset($_POST['update_trajet']);

    if ($trajetNom === '' || $departLat === null || $departLng === null || $arriveeLat === null || $arriveeLng === null) {
        $_SESSION['flash_error'] = "Veuillez compléter le nom du trajet et sélectionner les points sur la carte.";
        header('Location: ?page=trajets');
        exit;
    }

    $coursIds = [];
    if (!empty($_POST['cours_ids']) && is_array($_POST['cours_ids'])) {
        foreach ($_POST['cours_ids'] as $cid) {
            if ($cid !== '' && ctype_digit((string)$cid)) {
                $coursIds[] = (int)$cid;
            }
        }
    }
    $coursJson = json_encode($coursIds);

    try {
        if ($isUpdate && $trajetId) {
            // Update
            $stmt = $pdo->prepare(
                "UPDATE trajet SET nomTrajet = :nom, idBus = :idBus, depart_lat = :dlat, depart_lng = :dlng, 
                        arrivee_lat = :alat, arrivee_lng = :alng, waypoints_json = :wps, distance_km = :dist, 
                        cours_json = :cours, date_trajet = :dateTrajet WHERE idTrajet = :id"
            );
            $stmt->execute([
                ':nom' => $trajetNom,
                ':idBus' => $idBus,
                ':dlat' => $departLat,
                ':dlng' => $departLng,
                ':alat' => $arriveeLat,
                ':alng' => $arriveeLng,
                ':wps' => $waypointsJson,
                ':dist' => $distanceKm,
                ':cours' => $coursJson,
                ':dateTrajet' => $dateTrajet ? date('Y-m-d H:i:s', strtotime($dateTrajet)) : null,
                ':id' => $trajetId
            ]);
            $_SESSION['flash_success'] = "Trajet mis à jour avec succès.";
        } else {
            // Insert
            $stmt = $pdo->prepare(
                "INSERT INTO trajet (nomTrajet, idBus, depart_lat, depart_lng, arrivee_lat, arrivee_lng, waypoints_json, distance_km, cours_json, date_trajet)
                 VALUES (:nom, :idBus, :dlat, :dlng, :alat, :alng, :wps, :dist, :cours, :dateTrajet)"
            );
            $stmt->execute([
                ':nom' => $trajetNom,
                ':idBus' => $idBus,
                ':dlat' => $departLat,
                ':dlng' => $departLng,
                ':alat' => $arriveeLat,
                ':alng' => $arriveeLng,
                ':wps' => $waypointsJson,
                ':dist' => $distanceKm,
                ':cours' => $coursJson,
                ':dateTrajet' => $dateTrajet ? date('Y-m-d H:i:s', strtotime($dateTrajet)) : null
            ]);
            $_SESSION['flash_success'] = "Trajet enregistré avec succès.";
        }
    } catch (PDOException $e) {
        error_log('Failed saving trajet: ' . $e->getMessage());
        $_SESSION['flash_error'] = "Erreur lors de l'enregistrement du trajet.";
    }

    header('Location: ?page=trajets');
    exit;
}
