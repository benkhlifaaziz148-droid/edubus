<!-- header bar shown at top of .main -->
<header class="header">
    <button class="icon-btn menu-btn" onclick="document.querySelector('.sidebar').classList.toggle('open')" title="Menu" aria-label="Menu"><i class="fas fa-bars"></i></button>
    <div id="header-title">
        <div class="header-title"><?= eb_h(['dashboard' => 'Tableau de bord', 'gps' => 'Carte GPS', 'bus' => 'Bus', 'eleves' => 'Élèves', 'chauffeurs' => 'Chauffeurs',
            'trajets' => 'Trajets', 'presence' => 'Présence', 'rfid_assignments' => 'Affectation RFID', 'eco' => 'Éco-conduite', 'education' => 'Éducation',
            'quiz' => 'Quiz', 'quiz_results' => 'Résultats quiz', 'geofencing' => 'Géofencing', 'messagerie' => 'Messagerie', 'alertes' => 'Alertes',
            'credentials' => 'Identifiants', 'stats' => 'Statistiques', 'settings' => 'Paramètres'][$page] ?? 'EduBus') ?></div>
        <div class="header-subtitle"></div>
    </div>
    <div class="search" onclick="openSearchModal()" style="cursor: pointer;">
        <i class="fas fa-search" style="font-size:.8rem"></i>
        Rechercher... <kbd style="background:var(--surface3);padding:2px 5px;border-radius:4px;font-size:.7rem;margin-left:8px;color:var(--text3)">⌘K</kbd>
    </div>
    <div class="header-actions">
        <?php
        $activeBusesCount = 0;
        if (isset($pdo)) {
            try {
                $stmtActiveBuses = $pdo->query("SELECT COUNT(DISTINCT idBus) FROM gps WHERE dateHeure >= NOW() - INTERVAL 10 MINUTE");
                $activeBusesCount = $stmtActiveBuses->fetchColumn();
            } catch (PDOException $e) { }
        }
        ?>
        <div class="status-bar">
            <div class="pulse"></div>
            Système en ligne · <?= (int)$activeBusesCount ?> bus en route
        </div>
        <button class="icon-btn" onclick="document.getElementById('modal-messagerie')?.classList.add('show')" title="Messagerie">
            <i class="fas fa-comments"></i>
        </button>
        <a href="?page=alertes" class="icon-btn">
            <i class="fas fa-bell"></i>
            <?php if (!empty($unreadAlertsCount)): ?><span class="notif-dot"></span><?php endif; ?>
        </a>
        <button class="icon-btn" onclick="location.reload()" title="Actualiser">
            <i class="fas fa-sync-alt"></i>
        </button>
    </div>
</header>
