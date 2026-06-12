import cv2
import time
import json
from gpiozero import Buzzer
import paho.mqtt.client as mqtt

# -----------------------------
# BUZZER
# -----------------------------
buzzer = Buzzer(18)

# -----------------------------
# CASCADES
# -----------------------------
face_cascade = cv2.CascadeClassifier(
    cv2.data.haarcascades + 'haarcascade_frontalface_default.xml'
)

eye_cascade = cv2.CascadeClassifier(
    cv2.data.haarcascades + 'haarcascade_eye.xml'
)

# -----------------------------
# CAMERA
# -----------------------------
cap = cv2.VideoCapture(0, cv2.CAP_V4L2)

cap.set(cv2.CAP_PROP_FRAME_WIDTH, 640)
cap.set(cv2.CAP_PROP_FRAME_HEIGHT, 480)
cap.set(cv2.CAP_PROP_FPS, 30)

# -----------------------------
# MQTT
# -----------------------------
MQTT_BROKER = "9a84492e2533406896b90f9d6b430a3b.s1.eu.hivemq.cloud"
MQTT_PORT = 8883
MQTT_USER = "hivemq.webclient.1778678865367"
MQTT_PASS = "ra327oL1&vEIb.>pG:VK"
MQTT_TOPIC = "driver/alert"

client = mqtt.Client()
client.username_pw_set(MQTT_USER, MQTT_PASS)
client.tls_set()
client.connect(MQTT_BROKER, MQTT_PORT)
client.loop_start()

# -----------------------------
# VARIABLES
# -----------------------------
eyes_closed_start = None

buzzer_state = False
last_toggle = 0

mqtt_active = False
last_mqtt_send = 0

# -----------------------------
# LOOP
# -----------------------------
while True:

    ret, frame = cap.read()
    if not ret:
        break

    gray = cv2.cvtColor(frame, cv2.COLOR_BGR2GRAY)

    faces = face_cascade.detectMultiScale(
        gray, 1.2, 5, minSize=(100, 100)
    )

    eyes_detected = False

    # -----------------------------
    # NO FACE
    # -----------------------------
    if len(faces) == 0:

        cv2.putText(frame, "NO FACE", (20, 50),
                    cv2.FONT_HERSHEY_SIMPLEX, 1, (0, 0, 255), 2)

        eyes_closed_start = None
        mqtt_active = False
        buzzer.off()

    # -----------------------------
    # FACE FOUND
    # ------------------------------
    for (x, y, w, h) in faces:

        # DRAW FACE BOX (FIXED)
        cv2.rectangle(frame, (x, y), (x+w, y+h), (255, 0, 0), 2)

        roi_gray = gray[y:y+h, x:x+w]
        roi_color = frame[y:y+h, x:x+w]

        eyes = eye_cascade.detectMultiScale(
            roi_gray, 1.1, 10, minSize=(30, 30)
        )

        # DRAW EYES BOX (FIXED)
        for (ex, ey, ew, eh) in eyes:
            cv2.rectangle(roi_color,
                          (ex, ey),
                          (ex+ew, ey+eh),
                          (0, 255, 0),
                          2)

        if len(eyes) >= 2:
            eyes_detected = True

    # -----------------------------
    # EYES OPEN
    # -----------------------------
    if eyes_detected:

        eyes_closed_start = None
        mqtt_active = False
        buzzer.off()

        cv2.putText(frame, "EYES OPEN", (20, 50),
                    cv2.FONT_HERSHEY_SIMPLEX, 1, (0, 255, 0), 2)

    # -----------------------------
    # EYES CLOSED
    # -----------------------------
    else:

        if eyes_closed_start is None:
            eyes_closed_start = time.time()

        elapsed = time.time() - eyes_closed_start

        cv2.putText(frame,
                    f"EYES CLOSED: {elapsed:.1f}s",
                    (20, 50),
                    cv2.FONT_HERSHEY_SIMPLEX,
                    1,
                    (0, 0, 255),
                    2)

        # -----------------------------
        # BUZZER AFTER 5s
        # -----------------------------
        if elapsed >= 5:

            now = time.time()

            if now - last_toggle > 0.3:
                buzzer_state = not buzzer_state
                buzzer.on() if buzzer_state else buzzer.off()
                last_toggle = now

        # -----------------------------
        # MQTT ONLY AFTER 10s (FIXED)
        # -----------------------------
        if elapsed >= 10:

            mqtt_active = True

            now = time.time()

            # send every 3 sec ONLY
            if now - last_mqtt_send > 3:

                payload = {
                    "status": "drowsy",
                    "eyes_closed_time": round(elapsed, 2),
                    "timestamp": time.strftime("%Y-%m-%d %H:%M:%S")
                }

                client.publish(MQTT_TOPIC, json.dumps(payload))

                last_mqtt_send = now

    # -----------------------------
    # SHOW FRAME
    # -----------------------------
    cv2.imshow("Driver Monitor", frame)

    if cv2.waitKey(1) == 27:
        break

# -----------------------------
# CLEANUP
# -----------------------------
cap.release()
cv2.destroyAllWindows()
buzzer.off()
client.loop_stop()
client.disconnect()