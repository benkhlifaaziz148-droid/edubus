<aside class="sidebar" id="sidebar">
  <?php 
  $currentNav = $_GET['page'] ?? 'dashboard';
  $unreadAlertsCount = 0;
  $absentCount = 0;
  if (isset($pdo)) {
      try {
          $stmtUnread = $pdo->query("SELECT COUNT(*) FROM alerts WHERE read_at IS NULL");
          $unreadAlertsCount = (int)$stmtUnread->fetchColumn();
          require_once __DIR__ . '/../includes/presence.php';
          $absentCount = eb_presence_report($pdo, date('Y-m-d'))['summary']['absent'];
      } catch (PDOException $e) {
          // ignore
      }
  }
  ?>
  <a href="?page=dashboard" class="logo">
    <div class="logo-icon"><i class="fas fa-bus"></i></div>
    Edu<span>Bus</span>
  </a>
  <nav class="nav">
    <div class="nav-section">Principal</div>
    <a href="?page=dashboard" class="nav-item<?= $currentNav==='dashboard' ? ' active' : '' ?>">
      <i class="fas fa-th-large nav-icon"></i> Tableau de bord
    </a>
    <a href="?page=gps" class="nav-item<?= $currentNav==='gps' ? ' active' : '' ?>">
      <i class="fas fa-map-marked-alt nav-icon"></i> Carte GPS
    </a>
    <div class="nav-section">Gestion</div>
    <a href="?page=bus" class="nav-item<?= $currentNav==='bus' ? ' active' : '' ?>">
      <i class="fas fa-bus nav-icon"></i> Bus
    </a>
    <a href="?page=eleves" class="nav-item<?= $currentNav==='eleves' ? ' active' : '' ?>">
      <i class="fas fa-user-graduate nav-icon"></i> Élèves
    </a>
    <a href="?page=chauffeurs" class="nav-item<?= $currentNav==='chauffeurs' ? ' active' : '' ?>">
      <i class="fas fa-id-card nav-icon"></i> Chauffeurs
    </a>
    <a href="?page=trajets" class="nav-item<?= $currentNav==='trajets' ? ' active' : '' ?>">
      <i class="fas fa-route nav-icon"></i> Trajets
    </a>
    <a href="?page=presence" class="nav-item<?= $currentNav==='presence' ? ' active' : '' ?>">
      <i class="fas fa-clipboard-check nav-icon"></i> Présence
      <?php if ($absentCount > 0): ?>
      <span class="nav-badge" title="Absents aujourd'hui"><?= $absentCount ?></span>
      <?php endif; ?>
    </a>
    <a href="?page=rfid_assignments" class="nav-item<?= $currentNav==='rfid_assignments' ? ' active' : '' ?>">
      <i class="fas fa-id-badge nav-icon"></i> Affectation RFID
    </a>
    <div class="nav-section">Analytics</div>
    <a href="?page=eco" class="nav-item<?= $currentNav==='eco' ? ' active' : '' ?>">
      <i class="fas fa-leaf nav-icon"></i> Éco-Conduite
    </a>
    <a href="?page=education" class="nav-item<?= $currentNav==='education' ? ' active' : '' ?>">
      <i class="fas fa-graduation-cap nav-icon"></i> Éducation
    </a>
    <a href="?page=quiz" class="nav-item<?= $currentNav==='quiz' ? ' active' : '' ?>">
      <i class="fas fa-question-circle nav-icon"></i> Quiz
    </a>
    <a href="?page=quiz_results" class="nav-item<?= $currentNav==='quiz_results' ? ' active' : '' ?>">
      <i class="fas fa-poll nav-icon"></i> Résultats Quiz
    </a>
    <a href="?page=geofencing" class="nav-item<?= $currentNav==='geofencing' ? ' active' : '' ?>">
      <i class="fas fa-draw-polygon nav-icon"></i> Géofencing
    </a>
    <div class="nav-section">Système</div>
    <a href="?page=messagerie" class="nav-item<?= $currentNav==='messagerie' ? ' active' : '' ?>">
      <i class="fas fa-comments nav-icon"></i> Messagerie
    </a>
    <a href="?page=alertes" class="nav-item<?= $currentNav==='alertes' ? ' active' : '' ?>">
      <i class="fas fa-bell nav-icon"></i> Alertes
      <?php if ($unreadAlertsCount > 0): ?>
      <span class="nav-badge"><?= $unreadAlertsCount ?></span>
      <?php endif; ?>
    </a>
    <a href="?page=credentials" class="nav-item<?= $currentNav==='credentials' ? ' active' : '' ?>">
      <i class="fas fa-key nav-icon"></i> Identifiants
    </a>
    <a href="?page=stats" class="nav-item<?= $currentNav==='stats' ? ' active' : '' ?>">
      <i class="fas fa-chart-bar nav-icon"></i> Statistiques
    </a>
    <a href="?page=settings" class="nav-item<?= $currentNav==='settings' ? ' active' : '' ?>">
      <i class="fas fa-cog nav-icon"></i> Paramètres
    </a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-card">
      <div class="avatar"><?= eb_h(mb_strtoupper(mb_substr($_SESSION['admin_name'] ?? 'A', 0, 2))) ?></div>
      <a href="?page=settings" style="text-decoration:none;min-width:0;flex:1">
        <div style="font-size:.82rem;font-weight:600;color:var(--text);overflow:hidden;text-overflow:ellipsis"><?= eb_h($_SESSION['admin_name'] ?? '') ?></div>
        <div style="font-size:.72rem;color:var(--text3);overflow:hidden;text-overflow:ellipsis"><?= eb_h($_SESSION['admin_email'] ?? '') ?></div>
      </a>
      <form method="post" action="login.php?logout" style="margin-left:auto">
        <button class="icon-btn" title="Se déconnecter" aria-label="Se déconnecter"><i class="fas fa-sign-out-alt"></i></button>
      </form>
    </div>
  </div>
</aside>
