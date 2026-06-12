from __future__ import annotations
import json
import os
from RPLCD.i2c import CharLCD
import time


from dataclasses import dataclass
from typing import Optional
import paho.mqtt.client as mqtt
import serial
 
try:
    from RPLCD.i2c import CharLCD
    LCD_AVAILABLE = True
except ImportError:
    LCD_AVAILABLE = False
 
# -----------------------------------------------
# MOT DE PASSE MQTT - reconstruit avec chr()
# Mot de passe reel : <by&kBEuISmTU$6>j502
# -----------------------------------------------
_P1 = chr(60)   # <
_P2 = chr(38)   # &
_P3 = chr(36)   # $
_P4 = chr(62)   # >
_MQTT_PASS = _P1 + "by" + _P2 + "kBEuISmTU" + _P3 + "6" + _P4 + "j502"
 
# -----------------------------------------------
# CONFIGURATION MQTT
# -----------------------------------------------
MQTT_HOST      = "a05c8e8ddfae4f6a9a1c5e7def46a809.s1.eu.hivemq.cloud"
MQTT_PORT      = 8883
MQTT_USERNAME  = "hivemq.webclient.1778927949531"
MQTT_PASSWORD  = _MQTT_PASS
MQTT_CLIENT_ID = "edubus-sim808-gps"
MQTT_KEEPALIVE = 60
MQTT_QOS       = 1
MQTT_RETAIN    = True
MQTT_TOPIC     = "edubus/location"
 
# -----------------------------------------------
# CONFIGURATION SIM808
# -----------------------------------------------
SIM_PORT = "/dev/ttyS0"
SIM_BAUD = 9600
SIM_POLL = 2.0
BUS_ID   = "bus-01"
 
# -----------------------------------------------
# CONFIGURATION LCD I2C
# Changer 0x27 par 0x3F si besoin
# Verifier avec : sudo i2cdetect -y 1
# -----------------------------------------------
LCD_ADDR = 0x27
LCD_COLS = 16
LCD_ROWS = 2
 
 
# -----------------------------------------------
# DATACLASS GPS
# -----------------------------------------------
@dataclass
class Sim808Fix:
    utc: str
    lat: float
    lng: float
    speed_kmh: Optional[float]
 
 
# -----------------------------------------------
# CLASSE LCD I2C
# Cablage :
#   VCC -> PIN 4  (5V)
#   GND -> PIN 14 (GND)
#   SDA -> PIN 3  (GPIO2)
#   SCL -> PIN 5  (GPIO3)
# -----------------------------------------------
class LCDManager:
    def __init__(self, address=0x27):
        self.address = address
        self.lcd = None
        self.ok = False

    def init(self):
        try:
            self.lcd = CharLCD(
                'PCF8574',
                self.address,
                port=1,
                cols=16,
                rows=2
            )

            self.lcd.backlight_enabled = True
            self.lcd.clear()

            self.lcd.write_string("Smart Bus GPS")
            self.lcd.cursor_pos = (1, 0)
            self.lcd.write_string("Initialisation")

            self.ok = True
            time.sleep(2)
            return True

        except Exception as e:
            print("[lcd] init error:", e)
            self.ok = False
            return False

    def afficher_gps(self, fix):
        if not self.ok:
            return

        self.lcd.clear()

        if fix:
            line1 = f"{round(fix.lat,4)} {round(fix.lng,4)}"
            self.lcd.write_string(line1[:16])

            self.lcd.cursor_pos = (1, 0)

            if fix.speed_kmh is not None:
                line2 = f"Vit:{round(fix.speed_kmh,1)} km/h"
            else:
                line2 = "Vit: --"

            self.lcd.write_string(line2[:16])

        else:
            self.lcd.write_string("GPS recherche...")
            self.lcd.cursor_pos = (1, 0)
            self.lcd.write_string("Pas de signal")

    def message(self, l1, l2=""):
        if not self.ok:
            return

        self.lcd.clear()
        self.lcd.write_string(l1[:16])

        if l2:
            self.lcd.cursor_pos = (1, 0)
            self.lcd.write_string(l2[:16])

    def eteindre(self):
        if self.lcd:
            self.lcd.clear()
            self.lcd.backlight_enabled = False
   
    

    def afficher_gps(self, fix):
        if not self.ok:
            return

        self.lcd.clear()

        if fix:
            self.lcd.write_string(str(round(fix.lat, 4)) + " " + str(round(fix.lng, 4)))
            self.lcd.cursor_pos = (1, 0)
            if fix.speed_kmh:
                self.lcd.write_string("Vit:" + str(round(fix.speed_kmh, 1)))
            else:
                self.lcd.write_string("Vit: --")
        else:
            self.lcd.write_string("GPS search...")
 
    def afficher_gps(self, fix):
        if not self.ok or self.lcd is None:
            return
        try:
            self.lcd.clear()
            if fix is not None:
                lat_str = str(round(fix.lat, 4))
                lng_str = str(round(fix.lng, 4))
                ligne1  = (lat_str + " " + lng_str)[:LCD_COLS]
            else:
                ligne1 = "GPS: Recherche.."
            self.lcd.write_string(ligne1.ljust(LCD_COLS)[:LCD_COLS])
            self.lcd.cursor_pos = (1, 0)
            if fix is not None and fix.speed_kmh is not None:
                vit    = str(round(fix.speed_kmh, 1))
                ligne2 = "Vit: " + vit + " km/h"
            elif fix is not None:
                ligne2 = "Vit: -- km/h"
            else:
                ligne2 = "Pas de signal  "
            self.lcd.write_string(ligne2.ljust(LCD_COLS)[:LCD_COLS])
        except Exception as e:
            print("[lcd] Erreur affichage : " + str(e))
 
    def message(self, ligne1, ligne2=""):
        if not self.ok or self.lcd is None:
            return
        try:
            self.lcd.clear()
            self.lcd.write_string(ligne1.ljust(LCD_COLS)[:LCD_COLS])
            if ligne2:
                self.lcd.cursor_pos = (1, 0)
                self.lcd.write_string(ligne2.ljust(LCD_COLS)[:LCD_COLS])
        except Exception as e:
            print("[lcd] Erreur message : " + str(e))
 
    def eteindre(self):
        if not self.ok or self.lcd is None:
            return
        try:
            self.lcd.clear()
            self.lcd.backlight_enabled = False
        except Exception:
            pass
 
 
# -----------------------------------------------
# CLASSE SIM808
# -----------------------------------------------
class Sim808:
    def __init__(self, port, baud):
        self.port = port
        self.baud = baud
        self.ser  = None
 
    def open(self):
        self.ser = serial.Serial(
            self.port,
            self.baud,
            timeout=1.2,
            write_timeout=1.2,
            rtscts=False,
            dsrdtr=False,
        )
        try:
            self.ser.reset_input_buffer()
            self.ser.reset_output_buffer()
        except Exception:
            pass
        print("[sim808] Port serie ouvert : " + self.port)
 
    def close(self):
        if self.ser is not None:
            try:
                self.ser.close()
            except Exception:
                pass
            self.ser = None
 
    def _read_lines(self, timeout_s):
        if self.ser is None:
            return []
        end   = time.time() + timeout_s
        lines = []
        while time.time() < end:
            try:
                raw = self.ser.readline()
            except Exception:
                break
            if not raw:
                continue
            try:
                line = raw.decode("utf-8", errors="ignore").strip()
            except Exception:
                continue
            if line:
                lines.append(line)
                if line == "OK" or line.startswith("ERROR"):
                    break
        return lines
 
    def at(self, cmd, timeout_s=1.5):
        if self.ser is None:
            raise RuntimeError("SIM808 non connecte")
        data = (cmd.strip() + "\r\n").encode("ascii", errors="ignore")
        self.ser.write(data)
        self.ser.flush()
        return self._read_lines(timeout_s)
 
    def init_gnss(self):
        print("[sim808] Initialisation GPS...")
        for _ in range(3):
            lines = self.at("AT", timeout_s=1.2)
            if any(l == "OK" for l in lines):
                print("[sim808] Module repond OK")
                break
            time.sleep(0.4)
        self.at("ATE0", timeout_s=1.2)
        lines = self.at("AT+CGNSPWR=1", timeout_s=2.0)
        if any(l == "OK" for l in lines):
            print("[sim808] Moteur GPS allume")
        else:
            self.at("AT+CGPSPWR=1", timeout_s=2.0)
        print("[sim808] Attente fix GPS (30-90s en exterieur)...")
 
    def read_fix(self):
        lines = self.at("AT+CGNSINF", timeout_s=2.0)
        inf   = None
        for l in lines:
            if l.startswith("+CGNSINF:"):
                inf = l
                break
        if not inf:
            return None
        try:
            _, rest    = inf.split(":", 1)
            parts      = [p.strip() for p in rest.split(",")]
            fix_status = parts[1] if len(parts) > 1 else "0"
            if fix_status != "1":
                return None
            utc     = parts[2] if len(parts) > 2 else ""
            lat_s   = parts[3] if len(parts) > 3 else ""
            lng_s   = parts[4] if len(parts) > 4 else ""
            speed_s = parts[6] if len(parts) > 6 else ""
            lat = float(lat_s)
            lng = float(lng_s)
            if lat == 0.0 and lng == 0.0:
                return None
            speed = None
            try:
                speed = float(speed_s)
            except Exception:
                pass
            return Sim808Fix(utc=utc, lat=lat, lng=lng, speed_kmh=speed)
        except Exception as e:
            print("[sim808] Erreur parsing : " + str(e))
            return None
 
 
# -----------------------------------------------
# MQTT
# -----------------------------------------------
def connect_mqtt():
    client = mqtt.Client(
        mqtt.CallbackAPIVersion.VERSION2,
        client_id=MQTT_CLIENT_ID,
        clean_session=True
    )
    client.username_pw_set(MQTT_USERNAME, MQTT_PASSWORD)
    client.tls_set()
    print("[mqtt] Connexion a " + MQTT_HOST + ":" + str(MQTT_PORT))
    client.connect(MQTT_HOST, MQTT_PORT, keepalive=MQTT_KEEPALIVE)
    client.loop_start()
    print("[mqtt] Connecte a HiveMQ")
    return client
 
 
def publish_fix(client, fix):
    payload = {
        "busId":     BUS_ID,
        "latitude":  fix.lat,
        "longitude": fix.lng,
        "speed":     fix.speed_kmh,
        "utc":       fix.utc,
        "source":    "sim808",
        "sent_at":   int(time.time()),
    }
    client.publish(
        MQTT_TOPIC,
        json.dumps(payload, ensure_ascii=False).encode("utf-8"),
        qos=MQTT_QOS,
        retain=MQTT_RETAIN
    )
    print(
        "[gps] lat=" + str(fix.lat) +
        " lng=" + str(fix.lng) +
        " speed=" + str(fix.speed_kmh)
    )
 
 
# -----------------------------------------------
# PROGRAMME PRINCIPAL
# -----------------------------------------------
def main():
    lcd = LCDManager(address=LCD_ADDR)
    lcd.init()
    lcd.message("Smart Bus GPS", "Demarrage...")
 
    sim         = Sim808(port=SIM_PORT, baud=SIM_BAUD)
    mqtt_client = None
 
    try:
        sim.open()
        sim.init_gnss()
        lcd.message("GPS OK", "Attente signal..")
 
        mqtt_client = connect_mqtt()
        lcd.message("MQTT connecte", "Bus: " + BUS_ID)
        time.sleep(1)
 
        print("[main] Lecture GPS toutes les " + str(SIM_POLL) + "s")
 
        while True:
            fix = sim.read_fix()
            lcd.afficher_gps(fix)
            if fix is not None:
                publish_fix(mqtt_client, fix)
            else:
                print("[gps] Pas de fix - recherche en cours...")
            time.sleep(max(0.5, SIM_POLL))
 
    except KeyboardInterrupt:
        print("[main] Arret demande")
        lcd.message("Systeme arrete", "Au revoir")
        time.sleep(1)
 
    finally:
        if mqtt_client is not None:
            try:
                mqtt_client.loop_stop()
                mqtt_client.disconnect()
                print("[mqtt] Deconnecte")
            except Exception:
                pass
        sim.close()
        lcd.eteindre()
 
    return 0
 
 
if __name__ == "__main__":
    raise SystemExit(main())