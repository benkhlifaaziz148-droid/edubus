<?php
// Geofencing page
?>
<div class="content<?= (isset($currentPage) && $currentPage==='geofencing') ? ' active' : '' ?>" id="page-geofencing">
    <div class="section-header">
      <div><div class="section-title">Géofencing Éducatif</div><div class="section-subtitle">Zones d'intérêt pédagogique configurées</div></div>
      <button class="btn btn-primary" onclick="document.getElementById('modal-geo').classList.add('show')"><i class="fas fa-plus"></i> Nouvelle Zone</button>
    </div>
    <div class="grid-2">
      <div>
        <!-- Ajout du panneau Simulateur GPS -->
        <div class="card" style="margin-bottom: 2rem;">
            <div class="card-header">
                <div class="card-title"><i class="fas fa-satellite-dish"></i> Simulateur GPS Manuel (Déclencheur IA)</div>
            </div>
            <div class="card-body">
                <p style="margin-bottom:1rem;color:#6b7280;font-size:0.9rem;">
                    Saisissez des coordonnées GPS (à proximité d'un monument) pour déclencher la génération automatique du cours en PDF et du Quiz via Gemini.
                </p>
                <form id="form-simulation-gps" style="display:flex;gap:1rem;align-items:flex-end;">
                    <div style="flex:1;">
                        <label style="display:block;margin-bottom:0.3rem;font-size:0.8rem;color:#4b5563;">Latitude :</label>
                        <input type="text" id="sim-lat" placeholder="ex: 36.8524" class="form-control" required style="width:100%;padding:0.5rem;border:1px solid #d1d5db;border-radius:4px;">
                    </div>
                    <div style="flex:1;">
                        <label style="display:block;margin-bottom:0.3rem;font-size:0.8rem;color:#4b5563;">Longitude :</label>
                        <input type="text" id="sim-lon" placeholder="ex: 10.3233" class="form-control" required style="width:100%;padding:0.5rem;border:1px solid #d1d5db;border-radius:4px;">
                    </div>
                    <div>
                        <button type="submit" class="btn btn-primary" id="btn-simuler" style="padding:0.6rem 1rem;">
                            <i class="fas fa-paper-plane"></i> Simuler
                        </button>
                    </div>
                </form>
                <div id="sim-msg" style="margin-top:1rem;padding:0.5rem;border-radius:4px;display:none;font-size:0.9rem;"></div>
            </div>
        </div>

        <div id="geo-list"></div>
      </div>
      <div class="card">
        <div class="card-header"><div class="card-title"><i class="fas fa-map"></i> Aperçu des zones</div></div>
        <div class="map-container" style="height:360px">
          <div class="map-grid"></div>
          <div class="map-road h" style="top:35%"></div>
          <div class="map-road h" style="top:65%"></div>
          <div class="map-road v" style="left:35%"></div>
          <div class="map-road v" style="left:65%"></div>
          <!-- Geo zones circles -->
          <div style="position:absolute;top:28%;left:22%;width:80px;height:80px;border-radius:50%;background:rgba(139,92,246,.15);border:2px dashed rgba(139,92,246,.4);display:flex;align-items:center;justify-content:center;font-size:1.2rem;transform:translate(-50%,-50%)">🏛️</div>
          <div style="position:absolute;top:58%;left:68%;width:100px;height:100px;border-radius:50%;background:rgba(6,182,212,.1);border:2px dashed rgba(6,182,212,.4);display:flex;align-items:center;justify-content:center;font-size:1.2rem;transform:translate(-50%,-50%)">🌳</div>
          <div style="position:absolute;top:72%;left:38%;width:70px;height:70px;border-radius:50%;background:rgba(245,158,11,.1);border:2px dashed rgba(245,158,11,.4);display:flex;align-items:center;justify-content:center;font-size:1.2rem;transform:translate(-50%,-50%)">🎨</div>
          <div style="position:absolute;top:30%;left:75%;width:90px;height:90px;border-radius:50%;background:rgba(16,185,129,.1);border:2px dashed rgba(16,185,129,.4);display:flex;align-items:center;justify-content:center;font-size:1.2rem;transform:translate(-50%,-50%)">🔭</div>
        </div>
      </div>
    </div>
  </div>\n\n
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const formSim = document.getElementById('form-simulation-gps');
        if (formSim) {
            formSim.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const lat = document.getElementById('sim-lat').value;
                const lon = document.getElementById('sim-lon').value;
                const btn = document.getElementById('btn-simuler');
                const msgBox = document.getElementById('sim-msg');
                
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Envoi...';
                
                fetch('api/simulate_gps.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ lat: lat, lon: lon })
                })
                .then(response => response.json())
                .then(data => {
                    msgBox.style.display = 'block';
                    if (data.success) {
                        msgBox.style.backgroundColor = '#d1fae5';
                        msgBox.style.color = '#065f46';
                        msgBox.innerHTML = '<i class="fas fa-check-circle"></i> ' + data.message;
                    } else {
                        msgBox.style.backgroundColor = '#fee2e2';
                        msgBox.style.color = '#991b1b';
                        msgBox.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + data.message;
                    }
                    setTimeout(() => { btn.disabled = false; btn.innerHTML = '<i class="fas fa-paper-plane"></i> Simuler'; }, 3000);
                })
                .catch(err => {
                    msgBox.style.display = 'block';
                    msgBox.style.backgroundColor = '#fee2e2';
                    msgBox.style.color = '#991b1b';
                    msgBox.innerHTML = '<i class="fas fa-exclamation-circle"></i> Erreur lors de l\'envoi.';
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-paper-plane"></i> Simuler';
                });
            });
        }
    });
</script>
