"""Fonctions partagées par les scripts du Raspberry Pi. Réglages : ai/config.json (voir config.example.json)."""
import json
import os
import ssl
import urllib.error
import urllib.request

DOSSIER = os.path.dirname(os.path.abspath(__file__))


def charger_config():
    chemin = os.path.join(DOSSIER, "config.json")
    if not os.path.exists(chemin):
        raise SystemExit("ai/config.json manquant : copiez config.example.json et remplissez-le.")
    with open(chemin, encoding="utf-8") as f:
        return json.load(f)


def poster(config, chemin, donnees, timeout=6):
    """POST JSON vers le serveur EduBus. Retourne (code HTTP, réponse) ; code 0 = serveur injoignable."""
    req = urllib.request.Request(
        config["server_url"].rstrip("/") + "/" + chemin,
        data=json.dumps(donnees, ensure_ascii=False).encode("utf-8"),
        headers={"Content-Type": "application/json", "X-Device-Key": config.get("device_key", "")},
        method="POST",
    )
    try:
        with urllib.request.urlopen(req, timeout=timeout) as r:
            code, corps = r.status, r.read()
    except urllib.error.HTTPError as e:
        code, corps = e.code, e.read()
    except (OSError, ValueError) as e:
        return 0, {"success": False, "message": str(e)}
    try:
        return code, json.loads(corps)
    except ValueError:
        return code, {"success": False, "message": "Réponse illisible du serveur"}


def connecter_mqtt(reglages, client_id):
    """Connexion TLS avec reconnexion automatique ; fonctionne avec paho-mqtt 1.x et 2.x."""
    import paho.mqtt.client as mqtt

    if hasattr(mqtt, "CallbackAPIVersion"):
        client = mqtt.Client(mqtt.CallbackAPIVersion.VERSION2, client_id=client_id)
    else:
        client = mqtt.Client(client_id=client_id)
    if reglages.get("username"):
        client.username_pw_set(reglages["username"], reglages.get("password"))
    client.tls_set(cert_reqs=ssl.CERT_REQUIRED)
    client.reconnect_delay_set(1, 30)
    # connect_async : le script démarre même si le réseau du bus n'est pas encore disponible
    client.connect_async(reglages["host"], int(reglages.get("port", 8883)), 60)
    client.loop_start()
    return client
