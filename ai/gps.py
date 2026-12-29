"""GPS SIM808 : publie la position du bus en MQTT (suivi en direct) et l'envoie au serveur,
qui l'enregistre et déclenche le cours et le quiz à proximité d'un monument."""
from __future__ import annotations
import json
import threading
import time
from dataclasses import dataclass
from typing import Optional

from commun import charger_config, connecter_mqtt, poster

try:
    import serial
except ImportError:
    serial = None
try:
    from RPLCD.i2c import CharLCD
    LCD_AVAILABLE = True
except ImportError:
    LCD_AVAILABLE = False

# -----------------------------------------------
# CONFIGURATION SIM808
# -----------------------------------------------
SIM_PORT = "/dev/ttyS0"
SIM_BAUD = 9600
SIM_POLL = 2.0
 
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
        if not LCD_AVAILABLE:
            return False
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
# ENVOI DES POSITIONS
# -----------------------------------------------
class Emetteur:
    def __init__(self, config):
        self.config = config
        self.client = connecter_mqtt(config["gps_mqtt"], "edubus-gps-" + config["bus_id"])
        self.en_cours = threading.Lock()

    def envoyer(self, fix):
        payload = {
            "busId": self.config["bus_id"],
            "latitude": fix.lat,
            "longitude": fix.lng,
            "speed": fix.speed_kmh,
            "utc": fix.utc,
            "source": "sim808",
            "sent_at": int(time.time()),
        }
        self.client.publish(self.config["gps_mqtt"]["topic"], json.dumps(payload), qos=0, retain=True)
        print(f"[gps] {fix.lat}, {fix.lng} · {fix.speed_kmh} km/h")
        # Un serveur lent ne doit pas retarder le direct : on saute l'envoi si le précédent n'est pas fini.
        if self.config.get("server_url") and self.en_cours.acquire(blocking=False):
            threading.Thread(target=self._serveur, args=(payload,), daemon=True).start()

    def _serveur(self, payload):
        try:
            code, rep = poster(self.config, "api/gps.php", payload)
            if not rep.get("success"):
                print("[serveur] " + str(rep.get("message", code)))
            elif rep.get("generation"):
                print("[serveur] Monument à proximité : " + rep["monument"] + ", cours en préparation")
        finally:
            self.en_cours.release()

    def fermer(self):
        self.client.loop_stop()
        self.client.disconnect()


# -----------------------------------------------
# PROGRAMME PRINCIPAL
# -----------------------------------------------
def main():
    if serial is None:
        raise SystemExit("Module manquant : pip install pyserial")
    config = charger_config()
    lcd = LCDManager(address=LCD_ADDR)
    lcd.init()
    lcd.message("Smart Bus GPS", "Demarrage...")
    sim = Sim808(port=SIM_PORT, baud=SIM_BAUD)
    emetteur = None
    try:
        sim.open()
        sim.init_gnss()
        lcd.message("GPS OK", "Attente signal..")
        emetteur = Emetteur(config)
        while True:
            fix = sim.read_fix()
            lcd.afficher_gps(fix)
            if fix is not None:
                emetteur.envoyer(fix)
            else:
                print("[gps] Pas de fix - recherche en cours...")
            time.sleep(SIM_POLL)
    except KeyboardInterrupt:
        lcd.message("Systeme arrete", "Au revoir")
        time.sleep(1)
    finally:
        if emetteur is not None:
            emetteur.fermer()
        sim.close()
        lcd.eteindre()


if __name__ == "__main__":
    main()
