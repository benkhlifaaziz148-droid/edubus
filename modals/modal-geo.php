<div class="overlay" id="modal-geo">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Nouvelle Zone Géofencing</div>
      <button type="button" class="modal-close" onclick="document.getElementById('modal-geo').classList.remove('show')"><i class="fas fa-times"></i></button>
    </div>
    <form id="form-monument">
    <input type="hidden" id="monument-id" value="">
    <div class="modal-body">
      <div class="form-group"><label class="form-label">Nom du lieu</label><input class="form-control" id="monument-nom" placeholder="Ex: Musée du Bardo" required></div>
      <div class="form-group"><label class="form-label">Gouvernorat</label><input class="form-control" id="monument-gouvernorat" placeholder="Ex: Tunis"></div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Latitude</label><input class="form-control" id="monument-latitude" placeholder="36.8065" inputmode="decimal" required></div>
        <div class="form-group"><label class="form-label">Longitude</label><input class="form-control" id="monument-longitude" placeholder="10.1815" inputmode="decimal" required></div>
      </div>
      <div class="form-group"><label class="form-label">Rayon de détection (kilomètres)</label><input class="form-control" id="monument-rayon" type="number" step="any" min="0.01" max="100" value="1.5" required></div>
      <div class="form-group"><label class="form-label">Description</label><textarea class="form-control" id="monument-description" rows="3" placeholder="Description du monument..."></textarea></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" onclick="closeMonumentModal()">Annuler</button>
      <button type="submit" class="btn btn-primary" id="btn-save-monument"><i class="fas fa-save"></i> Créer la zone</button>
    </div>
    </form>
  </div>
</div>