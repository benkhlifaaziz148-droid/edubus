<?php
// index.php - main entry point and router

// load shared database connection early so pages can use it
require_once __DIR__ . '/db.php';
// start session for flash messages
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// simple page selector from query string
$page = $_GET['page'] ?? 'dashboard';
$allowed = ['dashboard','gps','bus','eleves','chauffeurs','presence','rfid_assignments','alertes','credentials','stats','settings','eco','education','geofencing','messagerie','quiz','quiz_results','trajets'];
if (!in_array($page, $allowed)) {
    $page = 'dashboard';
}

// Load handlers that need to process POST requests before HTML output
if ($page === 'credentials' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/handlers/credentials-handler.php';
}
// chauffeurs handler must run before any HTML when processing POST
if ($page === 'chauffeurs' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/handlers/chauffeurs-handler.php';
}
// eleves handler must run before any HTML when processing POST
if ($page === 'eleves' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/handlers/eleves-handler.php';
}
// bus handler must run before any HTML when processing POST
if ($page === 'bus' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/handlers/bus-handler.php';
}
// cours/education handler must run before any HTML when processing POST
if ($page === 'education' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/handlers/cours-handler.php';
}

// quiz handler must run before any HTML when processing POST
if ($page === 'quiz' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/handlers/quiz-handler.php';
}

// trajets handler must run before any HTML when processing POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['save_trajet']) || isset($_POST['update_trajet']) || isset($_POST['delete_trajet']) || isset($_POST['edit_trajet']))) {
    require_once __DIR__ . '/handlers/trajets-handler.php';
}
?>
<!DOCTYPE html>
<html lang="fr">
<?php include __DIR__ . '/layout/header.php'; ?>
<body>
<?php include __DIR__ . '/layout/sidebar.php'; ?>

<div class="main">
    <?php // the top header bar (inside .main) can also be part of header.php or a separate include
          // for simplicity it's included here
          include __DIR__ . '/layout/topbar.php'; ?>

    <div class="content-container">
        <?php
        // include only the requested page fragment; sidebar highlighting is handled by $currentPage
        $currentPage = $page;
        include __DIR__ . "/pages/{$page}.php";
        unset($currentPage);
        ?>
    </div>
</div>

<?php 
// global modals
include __DIR__ . '/modals/modal-bus.php';
include __DIR__ . '/modals/modal-rapport.php';
include __DIR__ . '/modals/modal-eleve.php';
include __DIR__ . '/modals/modal-chauffeur.php';
include __DIR__ . '/modals/modal-geo.php';
include __DIR__ . '/modals/modal-cours.php';
include __DIR__ . '/modals/modal-messagerie.php';
if ($page === 'gps' || $page === 'dashboard' || $page === 'trajets') {
    include __DIR__ . '/modals/modal-plan-trajet.php';
}
include __DIR__ . '/modals/modal-search.php';
?>

<?php include __DIR__ . '/layout/footer.php'; ?>
</body>
</html>
