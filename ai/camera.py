"""Surveillance du conducteur : yeux fermés plus de 3 s -> buzzer et alerte MQTT."""
import json
import os
import time

import cv2
from gpiozero import Buzzer

from commun import charger_config, connecter_mqtt
from somnolence import Detecteur

BUZZER_GPIO = 18
ECRAN = bool(os.environ.get("DISPLAY"))  # pas de fenêtre quand le Pi démarre sans écran

config = charger_config()
buzzer = Buzzer(BUZZER_GPIO)
face_cascade = cv2.CascadeClassifier(cv2.data.haarcascades + "haarcascade_frontalface_default.xml")
eye_cascade = cv2.CascadeClassifier(cv2.data.haarcascades + "haarcascade_eye.xml")

cap = cv2.VideoCapture(0, cv2.CAP_V4L2)
cap.set(cv2.CAP_PROP_FRAME_WIDTH, 640)
cap.set(cv2.CAP_PROP_FRAME_HEIGHT, 480)
cap.set(cv2.CAP_PROP_FPS, 30)

client = connecter_mqtt(config["alert_mqtt"], "edubus-camera-" + config["bus_id"])
detecteur = Detecteur()
alarme_active = False
echecs = 0

try:
    while True:
        ret, frame = cap.read()
        if not ret:
            echecs += 1
            if echecs > 50:
                print("[camera] Aucune image : vérifiez la caméra.")
                break
            time.sleep(0.1)
            continue
        echecs = 0

        gray = cv2.cvtColor(frame, cv2.COLOR_BGR2GRAY)
        faces = face_cascade.detectMultiScale(gray, 1.2, 5, minSize=(100, 100))
        yeux_ouverts = False
        if len(faces):
            # Le visage le plus grand est celui du conducteur, pas celui d'un passager.
            x, y, w, h = max(faces, key=lambda f: f[2] * f[3])
            eyes = eye_cascade.detectMultiScale(gray[y:y + h, x:x + w], 1.1, 10, minSize=(30, 30))
            yeux_ouverts = len(eyes) >= 2
            cv2.rectangle(frame, (x, y), (x + w, y + h), (255, 0, 0), 2)
            for ex, ey, ew, eh in eyes:
                cv2.rectangle(frame, (x + ex, y + ey), (x + ex + ew, y + ey + eh), (0, 255, 0), 2)

        duree, alarme, envoyer = detecteur.mettre_a_jour(len(faces) > 0, yeux_ouverts, time.monotonic())

        if alarme != alarme_active:
            alarme_active = alarme
            buzzer.beep(0.3, 0.3) if alarme else buzzer.off()
        if envoyer:
            client.publish(config["alert_mqtt"]["topic"], json.dumps({
                "status": "drowsy",
                "bus_id": config["bus_id"],
                "eyes_closed_time": round(duree, 1),
                "timestamp": time.strftime("%Y-%m-%d %H:%M:%S"),
            }), qos=1)
            print(f"[alerte] Yeux fermés depuis {duree:.1f} s")

        if ECRAN:
            texte = "NO FACE" if not len(faces) else ("EYES OPEN" if yeux_ouverts else f"EYES CLOSED: {duree:.1f}s")
            cv2.putText(frame, texte, (20, 50), cv2.FONT_HERSHEY_SIMPLEX, 1, (0, 255, 0) if yeux_ouverts else (0, 0, 255), 2)
            cv2.imshow("Driver Monitor", frame)
            if cv2.waitKey(1) == 27:
                break
except KeyboardInterrupt:
    pass
finally:
    buzzer.off()
    cap.release()
    if ECRAN:
        cv2.destroyAllWindows()
    client.loop_stop()
    client.disconnect()
