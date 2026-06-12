<?php
// Charger les cours disponibles pour les associer à un trajet
$trajetCours = [];
$trajetBuses = [];
if (isset($pdo)) {
    try {
        $stmt = $pdo->query("SELECT idCours, titre FROM cours ORDER BY titre");
        $trajetCours = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Failed loading cours for trajet: ' . $e->getMessage());
    }
    try {
        $stmt = $pdo->query("SELECT idBus, numbus, immatriculation FROM bus ORDER BY numbus");
        $trajetBuses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Failed loading bus for trajet: ' . $e->getMessage());
    }
}

// Check if we're editing a trajet
$isEditTrajet = false;
$editTrajetId = null;
if (isset($editTrajet) && !empty($editTrajet)) {
    $isEditTrajet = true;
    $editTrajetId = $editTrajet['idTrajet'];
}
?>
<div class="overlay" id="modal-plan-trajet">
  <div class="modal" style="max-width:600px">
    <div class="modal-header">
      <div class="modal-title"><i class="fas fa-route"></i> <?php echo $isEditTrajet ? "Modifier le Trajet" : "Planifier un Trajet"; ?></div>
      <button type="button" class="modal-close" onclick="document.getElementById('modal-plan-trajet').classList.remove('show'); if(window.cancelRoutePlanning) window.cancelRoutePlanning();">
        <i class="fas fa-times"></i>
      </button>
    </div>
    <form method="post" id="route-form">
    <div class="modal-body">
      <div id="route-instruction" style="padding:12px;background:var(--surface2);border-radius:8px;margin-bottom:16px;font-size:.9rem;color:var(--text2);text-align:center"></div>

      <div class="form-group" style="margin-bottom:16px">
        <label class="form-label" style="display:flex;align-items:center;gap:8px">
          <i class="fas fa-tag" style="color:var(--accent)"></i>
          Nom du trajet
        </label>
        <input type="text" id="trajet-nom" name="trajet_nom" class="form-control" placeholder="Ex: Trajet matin — École Centrale" required>
      </div>

      <div class="form-group" style="margin-bottom:16px">
        <label class="form-label" style="display:flex;align-items:center;gap:8px">
          <i class="fas fa-bus" style="color:var(--accent2)"></i>
          Bus assigné
        </label>
        <select id="trajet-bus" name="id_bus" class="form-control" required>
          <option value="">Sélectionner un bus</option>
          <?php if (!empty($trajetBuses)): ?>
            <?php foreach ($trajetBuses as $b): ?>
              <option value="<?= htmlspecialchars((string)$b['idBus']) ?>">Bus <?= htmlspecialchars((string)$b['numbus']) ?> · <?= htmlspecialchars((string)$b['immatriculation']) ?></option>
            <?php endforeach; ?>
          <?php else: ?>
            <option disabled>Aucun bus disponible</option>
          <?php endif; ?>
        </select>
      </div>

      <div class="form-group" style="margin-bottom:16px">
        <label class="form-label" style="display:flex;align-items:center;gap:8px">
          <i class="fas fa-calendar-alt" style="color:var(--success)"></i>
          Date et heure
        </label>
        <input type="datetime-local" id="trajet-date" name="date_trajet" class="form-control" required>
      </div>
      
      <div class="form-group" style="margin-bottom:16px">
        <label class="form-label" style="display:flex;align-items:center;gap:8px">
          <i class="fas fa-map-marker-alt" style="color:var(--success)"></i>
          Point de départ
        </label>
        <div style="display:flex;gap:8px;align-items:center">
          <input type="text" id="depart-coords" class="form-control" value="Non sélectionné" readonly style="flex:1;background:var(--surface2);color:var(--text2)">
          <button type="button" class="btn btn-secondary btn-sm" onclick="if(window.startRoutePlanning) window.startRoutePlanning('depart')">
            <i class="fas fa-crosshairs"></i> Sélectionner
          </button>
        </div>
      </div>
      
      <div class="form-group" style="margin-bottom:16px">
        <label class="form-label" style="display:flex;align-items:center;gap:8px">
          <i class="fas fa-flag-checkered" style="color:var(--danger)"></i>
          Point d'arrivée
        </label>
        <div style="display:flex;gap:8px;align-items:center">
          <input type="text" id="arrivee-coords" class="form-control" value="Non sélectionné" readonly style="flex:1;background:var(--surface2);color:var(--text2)">
          <button type="button" class="btn btn-secondary btn-sm" onclick="if(window.startRoutePlanning) window.startRoutePlanning('arrivee')">
            <i class="fas fa-crosshairs"></i> Sélectionner
          </button>
        </div>
      </div>

      <div class="form-group" style="margin-bottom:16px">
        <label class="form-label" style="display:flex;align-items:center;gap:8px">
          <i class="fas fa-grip-lines-vertical" style="color:#0ea5e9"></i>
          Points intermédiaires (B, C, ...)
        </label>
        <div style="display:flex;gap:8px;align-items:center;margin-bottom:8px">
          <button type="button" class="btn btn-secondary btn-sm" onclick="if(window.startRoutePlanning) window.startRoutePlanning('waypoint')">
            <i class="fas fa-plus"></i> Ajouter un point
          </button>
        </div>
        <ul id="waypoints-list" style="list-style:none;margin:0;padding:0;font-size:.85rem;color:var(--text2)">
          <li style="color:var(--text2)">Aucun point intermédiaire</li>
        </ul>
      </div>
      
      <div id="route-distance" style="padding:12px;background:var(--surface2);border-radius:8px;margin-bottom:16px;display:none">
        <div style="font-weight:600;color:var(--accent);display:flex;align-items:center;gap:8px">
          <i class="fas fa-route"></i>
          Distance estimée: <span id="route-distance-value"></span>
        </div>
      </div>
      
      <div class="form-group" style="margin-bottom:16px">
        <label class="form-label" style="display:flex;align-items:center;gap:8px">
          <i class="fas fa-book-open" style="color:var(--accent)"></i>
          Cours à diffuser pendant ce trajet
        </label>
        <select id="cours-select" class="form-control" name="cours_ids[]" multiple size="4">
          <?php if (!empty($trajetCours)): ?>
            <?php foreach ($trajetCours as $c): ?>
              <option value="<?= htmlspecialchars((string)$c['idCours']) ?>"><?= htmlspecialchars($c['titre']) ?></option>
            <?php endforeach; ?>
          <?php else: ?>
            <option disabled>Aucun cours disponible</option>
          <?php endif; ?>
        </select>
        <small style="font-size:.75rem;color:var(--text3)">Astuce : maintenez Ctrl (ou ⌘ sur Mac) pour sélectionner plusieurs cours.</small>
      </div>

      <div style="padding:12px;background:var(--surface3);border-radius:8px;font-size:.85rem;color:var(--text2)">
        <strong>Instructions:</strong> Cliquez sur « Sélectionner » pour le point de départ ou d'arrivée (A et Z), puis utilisez « Ajouter un point » pour définir les points intermédiaires (B, C, ...). Sélectionnez ensuite les cours à diffuser pendant ce trajet.
      </div>

      <?php if ($isEditTrajet): ?>
        <input type="hidden" name="update_trajet" value="1">
        <input type="hidden" name="id_trajet" value="<?= $editTrajetId ?>">
      <?php else: ?>
        <input type="hidden" name="save_trajet" value="1">
      <?php endif; ?>
      <input type="hidden" name="depart_lat" id="depart-lat">
      <input type="hidden" name="depart_lng" id="depart-lng">
      <input type="hidden" name="arrivee_lat" id="arrivee-lat">
      <input type="hidden" name="arrivee_lng" id="arrivee-lng">
      <input type="hidden" name="waypoints_json" id="waypoints-json">
      <input type="hidden" name="distance_km" id="distance-km">
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" onclick="if(window.clearRoute) window.clearRoute();">
        <i class="fas fa-trash"></i> Effacer
      </button>
      <button type="button" class="btn btn-secondary" onclick="document.getElementById('modal-plan-trajet').classList.remove('show'); if(window.cancelRoutePlanning) window.cancelRoutePlanning();">
        Fermer
      </button>
      <button type="button" class="btn btn-primary" onclick="saveRoute()" id="save-route-btn" disabled>
        <i class="fas fa-save"></i> <?php echo $isEditTrajet ? "Mettre à jour le Trajet" : "Enregistrer le Trajet"; ?>
      </button>
    </div>
    </form>
  </div>
</div>

<script>
function saveRoute() {
  if (!window.routePlanning || !window.routePlanning.depart || !window.routePlanning.arrivee) {
    alert('Veuillez sélectionner les points de départ et d\'arrivée');
    return;
  }

  var trajetNom = document.getElementById('trajet-nom');
  var trajetBus = document.getElementById('trajet-bus');
  var trajetDate = document.getElementById('trajet-date');
  if (!trajetNom || !trajetNom.value.trim() || !trajetBus || !trajetBus.value || !trajetDate || !trajetDate.value) {
    alert('Veuillez renseigner le nom du trajet, le bus et la date/heure.');
    return;
  }

  var selectedCours = [];
  var coursSelect = document.getElementById('cours-select');
  if (coursSelect) {
    Array.prototype.forEach.call(coursSelect.options, function(opt) {
      if (opt.selected && !opt.disabled) {
        selectedCours.push({
          id: opt.value,
          titre: opt.textContent
        });
      }
    });
  }

  var distanceText = document.getElementById('route-distance-value') ? document.getElementById('route-distance-value').textContent : '0';
  var distanceValue = parseFloat(String(distanceText).replace('km','').replace(',', '.')) || 0;

  document.getElementById('depart-lat').value = window.routePlanning.depart.lat;
  document.getElementById('depart-lng').value = window.routePlanning.depart.lng;
  document.getElementById('arrivee-lat').value = window.routePlanning.arrivee.lat;
  document.getElementById('arrivee-lng').value = window.routePlanning.arrivee.lng;
  document.getElementById('waypoints-json').value = JSON.stringify((window.routePlanning.waypoints || []).map(function(pt) {
    return { lat: pt.lat, lng: pt.lng };
  }));
  document.getElementById('distance-km').value = distanceValue.toFixed(2);

  var form = document.getElementById('route-form');
  if (form) {
    form.submit();
  }
}

// Le calcul de distance et l'activation du bouton \"Enregistrer\" sont gérés dans le script de la page GPS.
</script>
