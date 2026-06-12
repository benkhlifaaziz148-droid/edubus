<?php
// Éco-conduite page
?>
<div class="content<?= (isset($currentPage) && $currentPage==='eco') ? ' active' : '' ?>" id="page-eco">
    <div class="section-header">
      <div><div class="section-title">Éco-Conduite</div><div class="section-subtitle">Analyse comportementale des conducteurs</div></div>
      <select class="form-control" style="max-width:160px"><option>Aujourd'hui</option><option>Cette semaine</option><option>Ce mois</option></select>
    </div>
    <div class="grid-3" style="margin-bottom:20px">
      <div class="stat-card">
        <div class="stat-glow" style="background:var(--accent)"></div>
        <div class="stat-icon" style="background:rgba(59,130,246,.15);color:var(--accent)"><i class="fas fa-tachometer-alt"></i></div>
        <div class="stat-num" id="eco-speed-current">0</div>
        <div class="stat-label">Vitesse actuelle (km/h)</div>
      </div>
      <div class="stat-card">
        <div class="stat-glow" style="background:var(--success)"></div>
        <div class="stat-icon" style="background:rgba(16,185,129,.15);color:var(--success)"><i class="fas fa-angle-double-down"></i></div>
        <div class="stat-num" id="eco-speed-min">0</div>
        <div class="stat-label">Vitesse minimum (km/h)</div>
      </div>
      <div class="stat-card">
        <div class="stat-glow" style="background:var(--warning)"></div>
        <div class="stat-icon" style="background:rgba(245,158,11,.15);color:var(--warning)"><i class="fas fa-angle-double-up"></i></div>
        <div class="stat-num" id="eco-speed-max">0</div>
        <div class="stat-label">Vitesse maximum (km/h)</div>
      </div>
    </div>

    <div class="grid-2" style="margin-bottom:20px">
      <div class="card">
        <div class="card-header"><div class="card-title"><i class="fas fa-chart-area"></i> Vitesse GPS — Temps réel</div></div>
        <div class="chart-wrap"><canvas id="chartDriving"></canvas></div>
      </div>
      <div class="card">
        <div class="card-header"><div class="card-title"><i class="fas fa-trophy"></i> Classement des Chauffeurs</div></div>
        <div id="eco-ranking"></div>
      </div>
    </div>

  </div>