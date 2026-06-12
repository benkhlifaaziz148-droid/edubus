<?php
// Statistics page markup from design
?>
<div class="content<?= (isset($currentPage) && $currentPage==='stats') ? ' active' : '' ?>" id="page-stats">
    <div class="section-header">
      <div><div class="section-title">Statistiques Globales</div><div class="section-subtitle">Analyse mensuelle — Février 2026</div></div>
      <div style="display:flex;gap:10px">
        <button class="btn btn-secondary">Semaine</button>
        <button class="btn btn-primary">Mois</button>
        <button class="btn btn-secondary">Année</button>
      </div>
    </div>
    <div class="grid-2" style="margin-bottom:20px">
      <div class="card"><div class="card-header"><div class="card-title"><i class="fas fa-chart-line"></i> Présence mensuelle</div></div><div class="chart-wrap"><canvas id="chartStatPresence"></canvas></div></div>
      <div class="card"><div class="card-header"><div class="card-title"><i class="fas fa-chart-bar"></i> Trajets par jour</div></div><div class="chart-wrap"><canvas id="chartTrajets"></canvas></div></div>
    </div>
    <div class="grid-3">
      <div class="card" style="text-align:center;padding:30px">
        <div style="font-size:2.5rem;margin-bottom:8px">🚌</div>
        <div class="stat-num">4,892</div>
        <div class="stat-label">km parcourus ce mois</div>
      </div>
      <div class="card" style="text-align:center;padding:30px">
        <div style="font-size:2.5rem;margin-bottom:8px">⛽</div>
        <div class="stat-num">€1,240</div>
        <div class="stat-label">Économies éco-conduite</div>
      </div>
      <div class="card" style="text-align:center;padding:30px">
        <div style="font-size:2.5rem;margin-bottom:8px">🎓</div>
        <div class="stat-num">92%</div>
        <div class="stat-label">Taux de présence moyen</div>
      </div>
    </div>
  </div>
