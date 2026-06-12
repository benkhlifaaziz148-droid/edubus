<div class="overlay" id="modal-chauffeur">
  <div class="modal">
    <form method="post">
    <div class="modal-header">
      <div class="modal-title"><?php echo !empty($editDriver) ? "Modifier un Chauffeur" : "Ajouter un Chauffeur"; ?></div>
      <button type="button" class="modal-close" onclick="document.getElementById('modal-chauffeur').classList.remove('show')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body">
      <?php if (!empty($editDriver)): ?>
        <input type="hidden" name="update_chauffeur" value="<?= htmlspecialchars($editDriver['idchauffeur']) ?>">
      <?php endif; ?>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Prénom</label><input name="prenom" class="form-control" placeholder="Prénom" value="<?= htmlspecialchars($editDriver['prenomchauffeur'] ?? '') ?>" required></div>
        <div class="form-group"><label class="form-label">Nom</label><input name="nom" class="form-control" placeholder="Nom" value="<?= htmlspecialchars($editDriver['nomchauffeur'] ?? '') ?>" required></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Email</label><input name="email" class="form-control" type="email" placeholder="chauffeur@ecole.edu" value="<?= htmlspecialchars($editDriver['email_chauffeur'] ?? '') ?>"></div>
        <div class="form-group"><label class="form-label">Mot de passe</label><input name="password" class="form-control" type="password" placeholder="<?= !empty($editDriver) ? '(laisser vide pour conserver)' : '' ?>"></div>
      </div>
      <div class="form-group"><label class="form-label">Bus affecté</label><select name="bus" class="form-control">
          <option value="">-- Aucun --</option>
          <?php if (isset($buses) && !empty($buses)) : ?>
            <?php foreach ($buses as $b) : ?>
              <option value="<?= htmlspecialchars($b['idBus']) ?>" <?php if (!empty($driverBusId) && $driverBusId == $b['idBus']): ?>selected<?php endif; ?>>Bus <?= htmlspecialchars($b['numbus']) ?></option>
            <?php endforeach; ?>
          <?php endif; ?>
        </select></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" onclick="document.getElementById('modal-chauffeur').classList.remove('show')">Annuler</button>
      <?php if (!empty($editDriver)): ?>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Mettre à jour</button>
      <?php else: ?>
        <button type="submit" name="add_chauffeur" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
      <?php endif; ?>
    </div>
    </form>
  </div>
</div>