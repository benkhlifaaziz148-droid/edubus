<!-- report export modal -->
<div class="overlay" id="modal-rapport">
  <form class="modal" method="get" action="export.php">
    <div class="modal-header">
      <div class="modal-title">Exporter un rapport</div>
      <button type="button" class="modal-close" onclick="document.getElementById('modal-rapport').classList.remove('show')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body">
      <div class="form-group"><label class="form-label" for="rapport-type">Type de rapport</label>
        <select class="form-control" id="rapport-type" name="type">
          <option value="presence">Présence</option>
          <option value="eco">Éco-conduite</option>
          <option value="education">Suivi pédagogique</option>
          <option value="complet">Rapport complet</option>
        </select>
      </div>
      <div class="form-row">
        <div class="form-group"><label class="form-label" for="rapport-from">Date début</label><input type="date" class="form-control" id="rapport-from" name="from" value="<?= date('Y-m-01') ?>" required></div>
        <div class="form-group"><label class="form-label" for="rapport-to">Date fin</label><input type="date" class="form-control" id="rapport-to" name="to" value="<?= date('Y-m-d') ?>" required></div>
      </div>
      <div class="form-group"><span class="form-label">Format</span>
        <div style="display:flex;gap:16px;margin-top:8px;font-size:.875rem">
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer"><input type="radio" name="format" value="pdf" checked> PDF</label>
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer"><input type="radio" name="format" value="csv"> CSV (Excel)</label>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" onclick="document.getElementById('modal-rapport').classList.remove('show')">Annuler</button>
      <button class="btn btn-primary"><i class="fas fa-download"></i> Télécharger</button>
    </div>
  </form>
</div>
