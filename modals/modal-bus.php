<!-- bus modal -->
<div class="overlay" id="modal-bus">
  <div class="modal">
    <form method="post">
    <div class="modal-header">
      <div class="modal-title"><?php echo !empty($editBus) ? "Modifier un Bus" : "Ajouter un Bus"; ?></div>
      <button type="button" class="modal-close" onclick="document.getElementById('modal-bus').classList.remove('show')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body">
      <?php if (!empty($editBus)): ?>
        <input type="hidden" name="update_bus" value="<?= htmlspecialchars($editBus['idBus']) ?>">
      <?php endif; ?>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Numéro de bus</label><input type="number" name="numbus" class="form-control" placeholder="Ex: 01" value="<?= htmlspecialchars($editBus['numbus'] ?? '') ?>" required></div>
        <div class="form-group"><label class="form-label">Immatriculation</label><input name="immatriculation" class="form-control" placeholder="Ex: TN-1234-AB" value="<?= htmlspecialchars($editBus['immatriculation'] ?? '') ?>" required></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Capacité (places)</label><input type="number" name="capacite" class="form-control" value="<?= htmlspecialchars($editBus['capacite'] ?? '45') ?>"></div>
        <div class="form-group"><label class="form-label">Modèle du véhicule</label><input name="modele" class="form-control" placeholder="Ex: Mercedes Sprinter" value="<?= htmlspecialchars($editBus['modele'] ?? '') ?>"></div>
      </div>
      <div class="form-group"><label class="form-label">Chauffeur assigné</label>
        <select name="driver" class="form-control">
          <option value="">-- Sélectionner --</option>
        </select>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" onclick="document.getElementById('modal-bus').classList.remove('show')">Annuler</button>
      <?php if (!empty($editBus)): ?>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Mettre à jour</button>
      <?php else: ?>
        <button type="submit" name="add_bus" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
      <?php endif; ?>
    </div>
    </form>
  </div>
</div>

<script>
// populate driver dropdown from window.drivers set by page
document.addEventListener('DOMContentLoaded', function() {
  const driverSelect = document.querySelector('#modal-bus select[name="driver"]');
  if (driverSelect && window.drivers && Array.isArray(window.drivers)) {
    window.drivers.forEach(d => {
      const opt = document.createElement('option');
      opt.value = d.idchauffeur;
      // Support both formats: fullname or prenomchauffeur/nomchauffeur
      opt.textContent = d.fullname || ((d.prenomchauffeur || '') + ' ' + (d.nomchauffeur || ''));
      <?php if (!empty($editBus)): ?>
      if (d.idchauffeur == <?= intval($editBus['idchauffeur'] ?? 0) ?>) {
        opt.selected = true;
      }
      <?php endif; ?>
      driverSelect.appendChild(opt);
    });
  }
});
</script>
