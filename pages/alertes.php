<?php
// Alertes page markup from design
?>
<div class="content<?= (isset($currentPage) && $currentPage==='alertes') ? ' active' : '' ?>" id="page-alertes">
    <div class="section-header">
      <div><div class="section-title">Centre d'Alertes</div><div class="section-subtitle">Alertes de conducteurs</div></div>
      <div style="display:flex;gap:14px;align-items:center"><label style="font-size:.85rem;color:var(--text2);cursor:pointer"><input type="checkbox" id="alerts-all"> Afficher les alertes traitées</label>
      <button class="btn btn-secondary" id="alerts-read"><i class="fas fa-check-double"></i> Tout marquer comme traité</button></div>
    </div>
    <div class="card">
      <div class="card-header">
        <div class="card-title"><i class="fas fa-exclamation-triangle"></i> Alertes en temps réel</div>
        <div id="mqtt-alert-status" style="font-size:.85rem;color:var(--warning)">Connexion en cours...</div>
      </div>
      <div id="all-alerts" style="padding:16px;"></div>
    </div>
  </div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const box = document.getElementById('all-alerts');
  const post = data => { const f = new FormData(); Object.entries(data).forEach(([k, v]) => f.append(k, v)); return fetch('api/alerts.php', { method: 'POST', body: f }).then(r => r.json()); };
  async function load() {
    try {
      const d = await post({ action: 'get_alerts', limit: 100, includeRead: document.getElementById('alerts-all').checked ? 1 : 0 });
      if (!d.success) throw new Error();
      box.innerHTML = d.alerts.map(a => `<div class="alert-item" style="border-left:3px solid var(--${a.level === 'critical' || a.level === 'danger' ? 'danger' : 'warning'});opacity:${a.read_at ? .6 : 1}">
        <div style="flex:1"><div class="alert-title">${EB.esc(a.message)}</div>
        <div class="alert-time">${new Date(a.created_at.replace(' ', 'T')).toLocaleString('fr-FR')} · ${a.read_at ? 'Traitée' : 'Non traitée'}</div></div></div>`).join('')
        || '<div style="text-align:center;color:var(--text2);padding:20px"><i class="fas fa-check-circle" style="font-size:2rem;margin-bottom:10px;display:block;color:var(--success)"></i>Aucune alerte à traiter</div>';
    } catch (e) { box.innerHTML = '<div style="color:var(--danger)">Impossible de charger les alertes.</div>'; }
  }
  document.getElementById('alerts-all').addEventListener('change', load);
  document.getElementById('alerts-read').addEventListener('click', async () => {
    await post({ action: 'mark_read' });
    document.querySelector('.nav-item[href*="page=alertes"] .nav-badge')?.remove();
    load();
  });
  document.addEventListener('edubus:alert', load);
  load();
});
</script>
