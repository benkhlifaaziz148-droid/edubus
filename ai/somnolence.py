"""Règle de détection de somnolence, séparée de la caméra pour pouvoir être testée."""

SEUIL = 3.0          # secondes yeux fermés avant l'alarme
PERTE_VISAGE = 1.0   # tolérance quand le visage n'est plus détecté
RAPPEL = 10.0        # délai entre deux messages MQTT pendant la même alerte


class Detecteur:
    def __init__(self):
        self.debut = None
        self.dernier_visage = None
        self.dernier_envoi = None

    def mettre_a_jour(self, visage, yeux_ouverts, t):
        """Retourne (durée yeux fermés, alarme active, message à envoyer)."""
        if visage:
            self.dernier_visage = t
        elif self.dernier_visage is None or t - self.dernier_visage > PERTE_VISAGE:
            # Sans visage on ne sait rien des yeux : ce n'est pas une somnolence.
            self.debut = self.dernier_envoi = None
            return 0.0, False, False
        if visage and yeux_ouverts:
            self.debut = self.dernier_envoi = None
            return 0.0, False, False
        if self.debut is None:
            self.debut = t
        duree = t - self.debut
        alarme = duree >= SEUIL
        envoyer = alarme and (self.dernier_envoi is None or t - self.dernier_envoi >= RAPPEL)
        if envoyer:
            self.dernier_envoi = t
        return duree, alarme, envoyer
