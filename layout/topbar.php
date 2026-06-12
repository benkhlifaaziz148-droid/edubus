<!-- header bar shown at top of .main -->
<header class="header">
    <div id="header-title">
        <div class="header-title">Tableau de Bord</div>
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
                $stmtActiveBuses = $pdo->query("SELECT COUNT(*) FROM bus");
                $activeBusesCount = $stmtActiveBuses->fetchColumn();
            } catch (PDOException $e) { }
        }
        ?>
        <div class="status-bar">
            <div class="pulse"></div>
            Système en ligne · <?= (int)$activeBusesCount ?> bus actifs
        </div>
        <button class="icon-btn" onclick="document.getElementById('modal-messagerie').classList.add('show')" title="Messagerie">
            <i class="fas fa-comments"></i>
        </button>
        <a href="?page=alertes" class="icon-btn">
            <i class="fas fa-bell"></i>
            <span class="notif-dot"></span>
        </a>
        <div class="icon-btn">
            <i class="fas fa-sync-alt"></i>
        </div>
    </div>
</header>
