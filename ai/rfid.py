"""Lecteur RFID USB : chaque badge est envoyé au serveur EduBus, qui décide montée ou descente."""
import json
import os
import threading
import time
from datetime import datetime

from commun import DOSSIER, charger_config, poster

TOUCHES = {2: "1", 3: "2", 4: "3", 5: "4", 6: "5", 7: "6", 8: "7", 9: "8", 10: "9", 11: "0"}
COOLDOWN = 20  # secondes entre deux lectures du même badge
FICHIER = os.path.join(DOSSIER, "badges_en_attente.json")


class FileBadges:
    """Badges gardés sur disque quand le réseau est coupé, renvoyés dans l'ordre avec leur heure réelle."""

    def __init__(self, envoyer, fichier=FICHIER):
        self.envoyer = envoyer
        self.fichier = fichier
        self.verrou = threading.Lock()      # protège la liste
        self.envoi = threading.Lock()       # un seul envoi à la fois : l'ordre compte
        self.attente = []
        try:
            with open(fichier, encoding="utf-8") as f:
                self.attente = json.load(f)
        except (OSError, ValueError):
            pass

    def _sauver(self):
        tmp = self.fichier + ".tmp"
        with open(tmp, "w", encoding="utf-8") as f:
            json.dump(self.attente, f)
        os.replace(tmp, self.fichier)

    def ajouter(self, code):
        with self.verrou:
            self.attente.append({"code": code, "timestamp": datetime.now().strftime("%Y-%m-%d %H:%M:%S")})
            self._sauver()

    def vider(self):
        with self.envoi:
            while self.attente:
                badge = self.attente[0]
                code, rep = self.envoyer(badge)
                if code == 0 or code >= 500 or code in (401, 403, 429):
                    print(f"[rfid] {len(self.attente)} badge(s) en attente : {rep.get('message', code)}")
                    return
                if rep.get("success"):
                    print(f"[rfid] {badge['code']} · {rep.get('name')} · {rep.get('statut')} · {badge['timestamp'][11:]}")
                else:
                    print(f"[rfid] {badge['code']} refusé : {rep.get('message')}")
                with self.verrou:
                    self.attente.pop(0)
                    self._sauver()


def trouver_lecteur(evdev):
    appareils = [evdev.InputDevice(p) for p in evdev.list_devices()]
    for mots in (("RFID",), ("HID", "USB")):
        for a in appareils:
            if any(m in a.name.upper() for m in mots):
                return a
    return None


def main():
    import evdev

    config = charger_config()
    file = FileBadges(lambda b: poster(config, "api/rfid_scan.php", b))
    lecteur = trouver_lecteur(evdev)
    if not lecteur:
        raise SystemExit("Lecteur USB non trouvé !")

    def renvoyer():
        while True:
            time.sleep(15)
            file.vider()

    threading.Thread(target=renvoyer, daemon=True).start()
    lecteur.grab()
    print("Lecteur : " + lecteur.name + "\nServeur : " + config["server_url"] + "\nApprochez votre badge...")
    uid, derniers = "", {}
    try:
        for event in lecteur.read_loop():
            if event.type != evdev.ecodes.EV_KEY or event.value != 1:
                continue
            if event.code in TOUCHES:
                uid += TOUCHES[event.code]
            elif event.code == evdev.ecodes.KEY_ENTER and uid:
                t = time.monotonic()
                if t - derniers.get(uid, -COOLDOWN) < COOLDOWN:
                    print(f"[rfid] {uid} : déjà lu, patientez.")
                else:
                    derniers[uid] = t
                    file.ajouter(uid)
                    threading.Thread(target=file.vider, daemon=True).start()
                uid = ""
    except KeyboardInterrupt:
        print("Arrêt.")
    finally:
        lecteur.ungrab()


if __name__ == "__main__":
    main()
