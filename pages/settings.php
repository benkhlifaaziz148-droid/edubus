<?php
// Settings page - admin profile management
require_once __DIR__ . '/../db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$admin = null;
$adminCount = 0;
try {
    $adminCount = (int)$pdo->query('SELECT COUNT(*) FROM admin')->fetchColumn();
    $stmt = $pdo->prepare('SELECT * FROM admin WHERE idAdmin = :id');
    $stmt->execute([':id' => (int)$_SESSION['admin_id']]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Failed loading admin: ' . $e->getMessage());
}

$successMessage = $_SESSION['flash_success'] ?? null;
$errorMessage = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>
<div class="content<?= (isset($currentPage) && $currentPage==='settings') ? ' active' : '' ?>" id="page-settings">
    <?php if ($successMessage): ?>
      <div class="alert-item success" style="border-left-color:var(--success);margin-bottom:16px">
        <div style="flex:1;color:var(--success);font-weight:600"><?= htmlspecialchars($successMessage) ?></div>
      </div>
    <?php endif; ?>
    <?php if ($errorMessage): ?>
      <div class="alert-item error" style="border-left-color:var(--danger);margin-bottom:16px">
        <div style="flex:1;color:var(--danger);font-weight:600"><?= htmlspecialchars($errorMessage) ?></div>
      </div>
    <?php endif; ?>
    <div class="section-header">
      <div><div class="section-title">Paramètres Système</div><div class="section-subtitle">Configuration et sécurité du système EduBus</div></div>
    </div>
    <div class="grid-2">
      <div>
        <div class="card" style="margin-bottom:20px">
          <div class="card-header"><div class="card-title"><i class="fas fa-user-shield"></i> Compte Administrateur</div></div>
            <form method="post">
              <input type="hidden" name="update_admin" value="1">
              <div class="form-group"><label class="form-label">Nom</label><input class="form-control" name="nomadmin" value="<?= htmlspecialchars($admin['nomadmin'] ?? $_SESSION['admin_name'] ?? '') ?>"></div>
              <div class="form-group"><label class="form-label">Email</label><input class="form-control" name="email" type="email" value="<?= htmlspecialchars($admin['email'] ?? $_SESSION['admin_email'] ?? '') ?>"></div>
              <div class="form-group"><label class="form-label">Mot de passe actuel</label><input class="form-control" name="current_password" type="password" placeholder="Requis pour changer le mot de passe"></div>
              <div class="form-group"><label class="form-label">Nouveau mot de passe</label><input class="form-control" name="password" type="password" placeholder="Laisser vide pour conserver"></div>
              <button class="btn btn-primary" type="submit"><i class="fas fa-save"></i> Mettre à jour</button>
            </form>
        </div>
      </div>
      <div>
        <div class="card" style="margin-bottom:20px">
          <div class="card-header"><div class="card-title"><i class="fas fa-database"></i> Base de données</div></div>
          <p style="font-size:.875rem;color:var(--text2);margin-bottom:12px">
            Schéma auto-vérifié au démarrage. Tables supportées : admin, chauffeur, bus, parent, eleve, cours, gps, rfid, messages, monument_tunisie, quiz, quiz_assignments.
          </p>
          <div style="font-size:.82rem;color:var(--success)">
            <i class="fas fa-check-circle"></i> <?= $adminCount ?> compte(s) admin · migrations appliquées automatiquement
          </div>
        </div>
        <div class="card">
          <div class="card-header"><div class="card-title"><i class="fas fa-satellite-dish"></i> Connexion IoT</div></div>
          <?php foreach (['gps' => 'Position des bus', 'alerts' => 'Alertes conducteur', 'chat' => 'Messagerie'] as $key => $label): $m = eb_mqtt_config($key); ?>
            <div style="display:flex;justify-content:space-between;gap:12px;padding:10px 0;border-bottom:1px solid var(--border);font-size:.85rem">
              <span><?= $label ?><br><small style="color:var(--text3);word-break:break-all"><?= eb_h($m['host'] ?: 'non configuré') ?></small></span>
              <code style="color:var(--text2);white-space:nowrap"><?= eb_h($m['topic']) ?></code>
            </div>
          <?php endforeach; ?>
          <?php $sup = eb_config('supabase'); $dev = eb_config('device'); $llm = eb_config('llm'); ?>
          <?php foreach (['Supabase (badges RFID)' => !empty($sup['url']) && !empty($sup['key']), 'Clé du Raspberry Pi' => !empty($dev['key']), 'IA Gemini' => !empty($llm['apiKey'])] as $label => $ok): ?>
            <div style="display:flex;justify-content:space-between;padding:10px 0;font-size:.85rem"><span><?= $label ?></span>
              <span style="color:var(--<?= $ok ? 'success' : 'warning' ?>)"><?= $ok ? 'Configuré' : 'À configurer' ?></span></div>
          <?php endforeach; ?>
          <p style="font-size:.8rem;color:var(--text3);margin-top:8px">Ces réglages se trouvent dans le dossier <code>config/</code> du serveur.</p>
        </div>
      </div>
    </div>
  </div>
