<div class="overlay" id="modal-eleve">
  <div class="modal">
    <form method="post">
    <div class="modal-header">
      <div class="modal-title"><?php echo !empty($editEleve) ? "Modifier un Élève" : "Ajouter un Élève"; ?></div>
      <button type="button" class="modal-close" onclick="document.getElementById('modal-eleve').classList.remove('show')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body">
      <?php if (!empty($editEleve)): ?>
        <input type="hidden" name="update_eleve" value="<?= htmlspecialchars($editEleve['idEleve']) ?>">
      <?php endif; ?>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Prénom</label><input name="prenom" required class="form-control" placeholder="Prénom" value="<?= htmlspecialchars($editEleve['prenomeleve'] ?? '') ?>"></div>
        <div class="form-group"><label class="form-label">Nom</label><input name="nom" required class="form-control" placeholder="Nom de famille" value="<?= htmlspecialchars($editEleve['nomeleve'] ?? '') ?>"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Email élève</label><input name="email" class="form-control" type="email" placeholder="eleve@ecole.edu" value="<?= htmlspecialchars($editEleve['email_eleve'] ?? '') ?>"></div>
        <div class="form-group"><label class="form-label">Mot de passe</label><input name="password" class="form-control" type="password" placeholder="<?= !empty($editEleve) ? '(laisser vide pour conserver le mot de passe)' : '' ?>"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Classe</label><input name="classe" class="form-control" list="liste-classes" placeholder="Ex : 7B" value="<?= htmlspecialchars($editEleve['classe'] ?? '') ?>"><datalist id="liste-classes">
          <?php
          $defaultClasses = ['CP', 'CE1', 'CE2', 'CM1', 'CM2'];
          $allClasses = array_unique(array_merge($defaultClasses, $classes ?? []));
          sort($allClasses);
          foreach ($allClasses as $cl): ?>
            <option value="<?= htmlspecialchars($cl) ?>" <?php if (!empty($editEleve) && ($editEleve['classe'] ?? '') === $cl): ?>selected<?php endif; ?>><?= htmlspecialchars($cl) ?></option>
          <?php endforeach; ?>
        </datalist></div>
        <div class="form-group"><label class="form-label">Date de naissance</label><input type="date" name="birth" class="form-control" value="<?= htmlspecialchars($editEleve['datedenaissance'] ?? '') ?>"></div>
      </div>
      <div class="form-group"><label class="form-label">ID carte RFID</label>
        <select name="rfid" class="form-control">
          <option value="">-- Aucune --</option>
          <?php foreach ($availableRfids ?? [] as $code): ?>
            <option value="<?= htmlspecialchars($code) ?>" <?php if (!empty($editEleve) && $editEleve['rfidCode'] == $code): ?>selected<?php endif; ?>><?= htmlspecialchars($code) ?></option>
          <?php endforeach; ?>
          <?php if (!empty($editEleve) && $editEleve['rfidCode'] && !in_array($editEleve['rfidCode'], $availableRfids ?? [])): ?>
            <option value="<?= htmlspecialchars($editEleve['rfidCode']) ?>" selected><?= htmlspecialchars($editEleve['rfidCode']) ?></option>
          <?php endif; ?>
        </select>
      </div>
      <div class="form-group"><label class="form-label">Bus assigné</label><select name="bus" class="form-control">
          <option value="">-- Sélectionner --</option>
          <?php if (isset($buses) && !empty($buses)) : ?>
            <?php foreach ($buses as $b) : ?>
              <option value="<?= htmlspecialchars($b['idBus']) ?>" <?php if (!empty($editEleve) && $editEleve['idBus'] == $b['idBus']): ?>selected<?php endif; ?>>Bus <?= htmlspecialchars($b['numbus']) ?></option>
            <?php endforeach; ?>
          <?php endif; ?>
        </select></div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Nom du parent</label><input name="parent" class="form-control" placeholder="Nom complet" value="<?= htmlspecialchars(($editEleve['nomparent'] ?? '') . (isset($editEleve['prenomparent']) ? ' '.$editEleve['prenomparent'] : '')) ?>"></div>
        <div class="form-group"><label class="form-label">Téléphone parent</label><input name="parent_phone" class="form-control" placeholder="+216 XX XXX XXX" value="<?= htmlspecialchars($editEleve['parent_tel'] ?? '') ?>"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Email parent</label><input name="parent_email" class="form-control" type="email" placeholder="parent@ecole.edu" value="<?= htmlspecialchars($editEleve['email_parent'] ?? '') ?>"></div>
        <div class="form-group"><label class="form-label">Mot de passe parent</label><input name="parent_password" class="form-control" type="password" placeholder="<?= !empty($editEleve) ? '(laisser vide pour conserver)' : '' ?>"></div>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" onclick="document.getElementById('modal-eleve').classList.remove('show')">Annuler</button>
      <?php if (!empty($editEleve)): ?>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Mettre à jour</button>
      <?php else: ?>
        <button type="submit" name="add_eleve" value="1" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
      <?php endif; ?>
    </div>
    </form>
  </div>
</div>