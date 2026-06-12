<div class="overlay" id="modal-geo">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Nouvelle Zone Géofencing</div>
      <button class="modal-close" onclick="document.getElementById('modal-geo').classList.remove('show')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body">
      <div class="form-group"><label class="form-label">Nom du lieu</label><input class="form-control" placeholder="Ex: Musée du Bardo"></div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Latitude</label><input class="form-control" placeholder="36.8065"></div>
        <div class="form-group"><label class="form-label">Longitude</label><input class="form-control" placeholder="10.1815"></div>
      </div>
      <div class="form-group"><label class="form-label">Rayon de déclenchement (mètres)</label><input class="form-control" type="number" value="200"></div>
      <div class="form-group"><label class="form-label">Type de contenu associé</label>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:8px">
          <label style="display:flex;align-items:center;gap:8px;font-size:.875rem;cursor:pointer"><input type="checkbox" checked> Audio descriptif</label>
          <label style="display:flex;align-items:center;gap:8px;font-size:.875rem;cursor:pointer"><input type="checkbox" checked> Quiz interactif</label>
          <label style="display:flex;align-items:center;gap:8px;font-size:.875rem;cursor:pointer"><input type="checkbox"> Vidéo pédagogique</label>
          <label style="display:flex;align-items:center;gap:8px;font-size:.875rem;cursor:pointer"><input type="checkbox" checked> Fiche PDF</label>
        </div>
      </div>
      <div class="form-group"><label class="form-label">Description pédagogique</label><textarea class="form-control" rows="3" placeholder="Description du contenu qui sera envoyé aux élèves..."></textarea></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="document.getElementById('modal-geo').classList.remove('show')">Annuler</button>
      <button class="btn btn-primary"><i class="fas fa-save"></i> Créer la zone</button>
    </div>
  </div>
</div>