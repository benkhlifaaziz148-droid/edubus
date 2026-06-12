<!-- report export modal -->
<div class="overlay" id="modal-rapport">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Exporter Rapport</div>
      <button class="modal-close" onclick="document.getElementById('modal-rapport').classList.remove('show')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body">
      <div class="form-group"><label class="form-label">Type de rapport</label>
        <select class="form-control"><option>Présence journalière</option><option>Éco-conduite</option><option>Engagement pédagogique</option><option>Rapport complet</option></select>
      </div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Date début</label><input type="date" class="form-control" value="2026-02-01"></div>
        <div class="form-group"><label class="form-label">Date fin</label><input type="date" class="form-control" value="2026-02-18"></div>
      </div>
      <div class="form-group"><label class="form-label">Format</label>
        <div style="display:flex;gap:12px;margin-top:8px">
          <label style="display:flex;align-items:center;gap:8px;font-size:.875rem;cursor:pointer"><input type="radio" name="fmt" checked> PDF</label>
          <label style="display:flex;align-items:center;gap:8px;font-size:.875rem;cursor:pointer"><input type="radio" name="fmt"> Excel</label>
          <label style="display:flex;align-items:center;gap:8px;font-size:.875rem;cursor:pointer"><input type="radio" name="fmt"> CSV</label>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="document.getElementById('modal-rapport').classList.remove('show')">Annuler</button>
      <button class="btn btn-primary"><i class="fas fa-download"></i> Générer & Télécharger</button>
    </div>
  </div>
</div>
