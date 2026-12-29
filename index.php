<?php
// index.php - main entry point and router

// load shared database connection early so pages can use it
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/core.php';
eb_start_session();
if (!eb_is_admin()) {
    header('Location: login.php');
    exit;
}

// simple page selector from query string
$page = $_GET['page'] ?? 'dashboard';
$allowed = ['dashboard','gps','bus','eleves','chauffeurs','presence','rfid_assignments','alertes','credentials','stats','settings','eco','education','geofencing','messagerie','quiz','quiz_results','trajets'];
if (!in_array($page, $allowed, true)) {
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
// settings handler
if ($page === 'settings' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/handlers/settings-handler.php';
}
// rfid handler
if ($page === 'rfid_assignments' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/handlers/rfid-handler.php';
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
// fenêtres propres à la page, puis fenêtres communes
$pageModals = ['bus' => ['bus'], 'dashboard' => ['rapport'], 'stats' => ['rapport'], 'eleves' => ['eleve'], 'chauffeurs' => ['chauffeur'],
               'geofencing' => ['geo'], 'education' => ['cours'], 'trajets' => ['plan-trajet']];
foreach ($pageModals[$page] ?? [] as $modal) {
    include __DIR__ . "/modals/modal-$modal.php";
}
if ($page !== 'messagerie') { // la page contient déjà la même discussion (mêmes identifiants HTML)
    include __DIR__ . '/modals/modal-messagerie.php';
}
include __DIR__ . '/modals/modal-search.php';
?>

<?php include __DIR__ . '/layout/footer.php'; ?>
</body>
</html>
