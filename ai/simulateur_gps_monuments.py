"""Simule le passage du bus : python simulateur_gps_monuments.py [latitude longitude]
La position suit le même chemin qu'une vraie position du SIM808 (MQTT + serveur)."""
import json
import sys
import time

from commun import charger_config, connecter_mqtt, poster


def simuler(config, client, lat, lng):
    payload = {"busId": config["bus_id"], "latitude": float(str(lat).replace(",", ".")), "longitude": float(str(lng).replace(",", ".")),
               "speed": 30, "source": "simulateur", "sent_at": int(time.time())}
    client.publish(config["gps_mqtt"]["topic"], json.dumps(payload))
    code, rep = poster(config, "api/gps.php", payload, timeout=15)
    if not rep.get("success"):
        print(f"[ERREUR] {rep.get('message')} (HTTP {code})")
    elif rep.get("generation"):
        print(f"[OK] {rep['monument']} : cours et quiz en cours de création (jusqu'à 2 minutes).")
    elif rep.get("monument"):
        print(f"[OK] {rep['monument']} : le cours existe déjà.")
    else:
        print("[OK] Position enregistrée, aucun monument à proximité.")


def main():
    config = charger_config()
    client = connecter_mqtt(config["gps_mqtt"], f"edubus-simulateur-{int(time.time())}")
    try:
        if len(sys.argv) == 3:
            simuler(config, client, sys.argv[1], sys.argv[2])
            time.sleep(3)  # laisse partir le message MQTT
        else:
            while True:
                saisie = input("Latitude longitude (Entrée pour quitter) : ").split()
                if not saisie:
                    break
                if len(saisie) != 2:
                    print("Exemple : 35.2964 10.7069")
                    continue
                try:
                    simuler(config, client, *saisie)
                except ValueError:
                    print("Coordonnées invalides.")
    finally:
        client.loop_stop()
        client.disconnect()


if __name__ == "__main__":
    main()
