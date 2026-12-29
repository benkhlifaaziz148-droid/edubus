<div class="overlay" id="modal-cours">
  <div class="modal">
    <form method="post" enctype="multipart/form-data">
    <div class="modal-header">
      <div class="modal-title">
        <?php echo !empty($editCours) ? "Modifier un cours" : "Ajouter un cours"; ?>
      </div>
      <button type="button" class="modal-close" onclick="document.getElementById('modal-cours').classList.remove('show')">
        <i class="fas fa-times"></i>
      </button>
    </div>
    <div class="modal-body">
      <?php if (!empty($editCours) && !empty($coursPkField) && isset($editCours[$coursPkField])): ?>
        <input type="hidden" name="update_cours" value="<?= htmlspecialchars((string)$editCours[$coursPkField]) ?>">
      <?php endif; ?>

      <?php if (isset($coursColumns) && !empty($coursColumns)): ?>
        <?php foreach ($coursColumns as $col): ?>
          <?php
            $field = $col['Field'];
            $extra = $col['Extra'] ?? '';
            $type = strtolower($col['Type'] ?? '');
            
            // skip auto-increment primary key
            if (!empty($coursPkField) && $field === $coursPkField && stripos($extra, 'auto_increment') !== false) {
                continue;
            }
            
            // skip dateAjout - sera automatique
            if ($field === 'dateAjout') {
                continue;
            }
            
            // skip idAdmin si présent (peut être géré via session)
            if ($field === 'idAdmin') {
                continue;
            }
            
            $isText = (strpos($type, 'text') !== false);
            $isEnum = (strpos($type, 'enum') !== false);
            $isFile = ($field === 'fichier');
            
            // Extraire les valeurs enum
            $enumValues = [];
            if ($isEnum) {
                preg_match("/enum\('(.+)'\)/", $type, $matches);
                if (!empty($matches[1])) {
                    $enumValues = explode("','", $matches[1]);
                }
            }
          ?>
          <div class="form-group">
            <label class="form-label">
              <?php 
                $labels = [
                  'titre' => 'Titre du cours',
                  'description' => 'Description',
                  'typeContenu' => 'Type de contenu',
                  'fichier' => 'Fichier'
                ];
                echo htmlspecialchars($labels[$field] ?? ucfirst($field));
              ?>
              <?php if ($isFile && empty($editCours)): ?>
                <span style="color:var(--danger);font-size:.8rem">*</span>
              <?php endif; ?>
            </label>
            
            <?php if ($isFile): ?>
              <input type="file" name="<?= htmlspecialchars($field) ?>" class="form-control" accept=".pdf,.mp3,.mp4,.wav,.avi,.mov,.doc,.docx,.ppt,.pptx" <?= empty($editCours) ? 'required' : '' ?>>
              <?php if (!empty($editCours[$field])): ?>
                <small style="color:var(--text2);font-size:.8rem;margin-top:4px;display:block">
                  Fichier actuel : <strong><?= htmlspecialchars(strlen($editCours[$field]) < 200 ? $editCours[$field] : 'PDF généré') ?></strong>
                  <br>Laisser vide pour conserver le fichier existant.
                </small>
              <?php endif; ?>
            <?php elseif ($isEnum && !empty($enumValues)): ?>
              <select name="<?= htmlspecialchars($field) ?>" class="form-control" required>
                <option value="">-- Sélectionner --</option>
                <?php foreach ($enumValues as $val): ?>
                  <option value="<?= htmlspecialchars($val) ?>" <?= (isset($editCours[$field]) && $editCours[$field] === $val) ? 'selected' : '' ?>>
                    <?= htmlspecialchars(ucfirst($val)) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            <?php elseif ($isText): ?>
              <textarea name="<?= htmlspecialchars($field) ?>" class="form-control" rows="3" <?= $field === 'titre' ? 'required' : '' ?>><?= htmlspecialchars(isset($editCours[$field]) ? (string)$editCours[$field] : '') ?></textarea>
            <?php else: ?>
              <input type="text" name="<?= htmlspecialchars($field) ?>" class="form-control" value="<?= htmlspecialchars(isset($editCours[$field]) ? (string)$editCours[$field] : '') ?>" <?= $field === 'titre' ? 'required' : '' ?>>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div style="padding:12px;color:var(--text2);font-size:.85rem">
          Impossible de générer le formulaire : la structure de la table <code>cours</code> n'a pas pu être lue.
        </div>
      <?php endif; ?>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" onclick="document.getElementById('modal-cours').classList.remove('show')">Annuler</button>
      <?php if (!empty($editCours)): ?>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Mettre à jour</button>
      <?php else: ?>
        <button type="submit" name="add_cours" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
      <?php endif; ?>
    </div>
    </form>
  </div>
</div>

