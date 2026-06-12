<?php
// Settings page markup from design
?>
<div class="content<?= (isset($currentPage) && $currentPage==='settings') ? ' active' : '' ?>" id="page-settings">
    <div class="section-header">
      <div><div class="section-title">Paramètres Système</div><div class="section-subtitle">Configuration et sécurité du système EduBus</div></div>
    </div>
    <div class="grid-2">
      <div>
        <div class="card" style="margin-bottom:20px">
          <div class="card-header"><div class="card-title"><i class="fas fa-school"></i> Informations École</div></div>
          <div class="form-group"><label class="form-label">Nom de l'établissement</label><input class="form-control" value="École Primaire Al-Mansour"></div>
          <div class="form-group"><label class="form-label">Adresse</label><input class="form-control" value="12 Rue Ibn Battouta, Tunis"></div>
          <div class="form-row">
            <div class="form-group"><label class="form-label">Téléphone</label><input class="form-control" value="+216 71 234 567"></div>
            <div class="form-group"><label class="form-label">Email</label><input class="form-control" value="admin@almansour.edu.tn"></div>
          </div>
          <div style="display:flex;gap:10px">
            <button class="btn btn-primary"><i class="fas fa-save"></i> Sauvegarder</button>
          </div>
        </div>
        <div class="card">
          <div class="card-header"><div class="card-title"><i class="fas fa-shield-alt"></i> Sécurité</div></div>
          <div class="form-group"><label class="form-label">Durée session (minutes)</label><input class="form-control" type="number" value="60"></div>
          <div class="form-group"><label class="form-label">Double authentification</label>
            <div style="display:flex;gap:12px;margin-top:8px">
              <label style="display:flex;align-items:center;gap:8px;font-size:.875rem;cursor:pointer"><input type="radio" name="2fa" checked> Activée</label>
              <label style="display:flex;align-items:center;gap:8px;font-size:.875rem;cursor:pointer"><input type="radio" name="2fa"> Désactivée</label>
            </div>
          </div>
          <div class="form-group"><label class="form-label">Nouveau mot de passe admin</label><input class="form-control" type="password" placeholder="••••••••"></div>
          <button class="btn btn-primary"><i class="fas fa-save"></i> Mettre à jour</button>
        </div>
      </div>
      <div>
        <div class="card" style="margin-bottom:20px">
          <div class="card-header"><div class="card-title"><i class="fas fa-bell"></i> Notifications</div></div>
          <div style="display:flex;flex-direction:column;gap:14px">
            <div style="display:flex;align-items:center;justify-content:space-between">
              <div><div style="font-size:.875rem;font-weight:600">Alertes sécurité</div><div style="font-size:.75rem;color:var(--text2)">Enfant oublié, comportement dangereux</div></div>
              <div class="toggle on" id="t1" onclick="this.classList.toggle('on')" style="width:44px;height:24px;border-radius:12px;background:var(--success);cursor:pointer;position:relative;transition:background .2s"><div style="position:absolute;top:3px;right:3px;width:18px;height:18px;border-radius:50%;background:#fff;transition:right .2s"></div></div>
            </div>
            <div style="display:flex;align-items:center;justify-content:space-between">
              <div><div style="font-size:.875rem;font-weight:600">Retards de bus</div><div style="font-size:.75rem;color:var(--text2)">Notification automatique aux parents</div></div>
              <div style="width:44px;height:24px;border-radius:12px;background:var(--success);cursor:pointer;position:relative"><div style="position:absolute;top:3px;right:3px;width:18px;height:18px;border-radius:50%;background:#fff"></div></div>
            </div>
            <div style="display:flex;align-items:center;justify-content:space-between">
              <div><div style="font-size:.875rem;font-weight:600">Absences élèves</div><div style="font-size:.75rem;color:var(--text2)">SMS aux parents concernés</div></div>
              <div style="width:44px;height:24px;border-radius:12px;background:var(--success);cursor:pointer;position:relative"><div style="position:absolute;top:3px;right:3px;width:18px;height:18px;border-radius:50%;background:#fff"></div></div>
            </div>
            <div style="display:flex;align-items:center;justify-content:space-between">
              <div><div style="font-size:.875rem;font-weight:600">Rapports hebdomadaires</div><div style="font-size:.75rem;color:var(--text2)">Email résumé chaque lundi</div></div>
              <div style="width:44px;height:24px;border-radius:12px;background:var(--surface3);cursor:pointer;position:relative"><div style="position:absolute;top:3px;left:3px;width:18px;height:18px;border-radius:50%;background:#fff"></div></div>
            </div>
          </div>
        </div>
        <div class="card">
          <div class="card-header"><div class="card-title"><i class="fas fa-satellite-dish"></i> Connexion IoT</div></div>
          <div class="form-group"><label class="form-label">URL Serveur MQTT</label><input class="form-control" value="mqtt://iot.edubus.school:1883"></div>
          <div class="form-group"><label class="form-label">Clé API WebSocket</label><input class="form-control" type="password" value="ws_key_abc123xyz"></div>
          <div class="form-group"><label class="form-label">Intervalle GPS (secondes)</label><input class="form-control" type="number" value="5"></div>
          <div style="display:flex;align-items:center;gap:8px;font-size:.82rem;color:var(--success);background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.2);border-radius:8px;padding:10px 14px;margin-bottom:14px">
            <i class="fas fa-circle" style="font-size:.6rem"></i> Connexion IoT active — 8 passerelles connectées
          </div>
          <button class="btn btn-primary"><i class="fas fa-save"></i> Sauvegarder</button>
        </div>
      </div>
    </div>
  </div>
