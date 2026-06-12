from datetime import datetime
import evdev
import json
import urllib.error
import urllib.request
import urllib.parse
 
# -----------------------------------------------
# SUPABASE (REST API)
# -----------------------------------------------
SUPABASE_URL = "https://your-project.supabase.co"
SUPABASE_KEY = "your-anon-key"
SUPABASE_TABLE = "rfid"

# -----------------------------------------------
# TOUCHES RFID USB (clavier HID)
# -----------------------------------------------
TOUCHES = {
    2: "1", 3: "2", 4: "3", 5: "4", 6: "5",
    7: "6", 8: "7", 9: "8", 10: "9", 11: "0",
}
 
# -----------------------------------------------
# ENVOI SUPABASE
# -----------------------------------------------
def inserer_supabase(payload):
    if not SUPABASE_URL or not SUPABASE_KEY or not SUPABASE_TABLE:
        return {"success": False, "message": "Supabase non configure"}

    endpoint = SUPABASE_URL.rstrip("/") + "/rest/v1/" + SUPABASE_TABLE
    body = json.dumps(payload, ensure_ascii=False).encode("utf-8")
    req = urllib.request.Request(
        endpoint,
        data=body,
        headers={
            "Content-Type": "application/json",
            "Accept": "application/json",
            "apikey": SUPABASE_KEY,
            "Authorization": "Bearer " + SUPABASE_KEY,
            "Prefer": "return=minimal",
        },
        method="POST",
    )

    try:
        with urllib.request.urlopen(req, timeout=6) as resp:
            _ = resp.read()
        return {"success": True}
    except urllib.error.HTTPError as e:
        body = e.read().decode("utf-8", errors="replace")
        return {"success": False, "message": f"HTTP {e.code}", "details": body}
    except Exception as e:
        return {"success": False, "message": str(e)}


def _charger_dernier_statut(code_rfid):
    if not SUPABASE_URL or not SUPABASE_KEY or not SUPABASE_TABLE:
        return None

    today = datetime.now().strftime("%Y-%m-%d")
    query = (
        "select=statut,dateactivation"
        f"&coderfid=eq.{urllib.parse.quote(code_rfid)}"
        f"&dateactivation=gte.{today}T00:00:00"
        f"&dateactivation=lt.{today}T23:59:59"
        "&order=dateactivation.desc"
        "&limit=1"
    )
    endpoint = SUPABASE_URL.rstrip("/") + "/rest/v1/" + SUPABASE_TABLE + "?" + query
    req = urllib.request.Request(
        endpoint,
        headers={
            "Accept": "application/json",
            "apikey": SUPABASE_KEY,
            "Authorization": "Bearer " + SUPABASE_KEY,
        },
        method="GET",
    )

    try:
        with urllib.request.urlopen(req, timeout=6) as resp:
            body = resp.read().decode("utf-8", errors="replace")
        rows = json.loads(body) if body else []
        if not rows:
            return None
        return rows[0].get("statut")
    except Exception:
        return None


def _uid_exists(code_rfid):
    if not SUPABASE_URL or not SUPABASE_KEY or not SUPABASE_TABLE:
        return False

    query = "select=coderfid&limit=1" + f"&coderfid=eq.{urllib.parse.quote(code_rfid)}"
    endpoint = SUPABASE_URL.rstrip("/") + "/rest/v1/" + SUPABASE_TABLE + "?" + query
    req = urllib.request.Request(
        endpoint,
        headers={
            "Accept": "application/json",
            "apikey": SUPABASE_KEY,
            "Authorization": "Bearer " + SUPABASE_KEY,
        },
        method="GET",
    )

    try:
        with urllib.request.urlopen(req, timeout=6) as resp:
            body = resp.read().decode("utf-8", errors="replace")
        rows = json.loads(body) if body else []
        return bool(rows)
    except Exception:
        return False


def _get_student_info(code_rfid):
    if not SUPABASE_URL or not SUPABASE_KEY or not SUPABASE_TABLE:
        return None

    # First attempt: select ideleve and student_name
    query = "select=ideleve,student_name" + f"&coderfid=eq.{urllib.parse.quote(code_rfid)}"
    endpoint = SUPABASE_URL.rstrip("/") + "/rest/v1/" + SUPABASE_TABLE + "?" + query
    req = urllib.request.Request(
        endpoint,
        headers={
            "Accept": "application/json",
            "apikey": SUPABASE_KEY,
            "Authorization": "Bearer " + SUPABASE_KEY,
        },
        method="GET",
    )

    try:
        with urllib.request.urlopen(req, timeout=6) as resp:
            body = resp.read().decode("utf-8", errors="replace")
        rows = json.loads(body) if body else []
        if rows:
            return rows[0]
    except Exception:
        # Second attempt: fallback to just ideleve (if student_name column doesn't exist)
        query = "select=ideleve" + f"&coderfid=eq.{urllib.parse.quote(code_rfid)}"
        endpoint = SUPABASE_URL.rstrip("/") + "/rest/v1/" + SUPABASE_TABLE + "?" + query
        req = urllib.request.Request(
            endpoint,
            headers={
                "Accept": "application/json",
                "apikey": SUPABASE_KEY,
                "Authorization": "Bearer " + SUPABASE_KEY,
            },
            method="GET",
        )
        try:
            with urllib.request.urlopen(req, timeout=6) as resp:
                body = resp.read().decode("utf-8", errors="replace")
            rows = json.loads(body) if body else []
            return rows[0] if rows else None
        except Exception:
            return None
    return None


def trigger_server_sync():
    """Trigger the local PHP server to sync from Supabase and perform auto-assignments."""
    try:
        # Use a local URL to trigger the sync logic in api/presence.php
        url = "http://localhost/edubus-admin/api/presence.php?source=supabase"
        req = urllib.request.Request(url)
        with urllib.request.urlopen(req, timeout=5) as resp:
            resp.read()
    except Exception:
        pass


def envoyer_presence_supabase(code_rfid):
    now_str = datetime.now().strftime("%Y-%m-%d %H:%M:%S")
    info = _get_student_info(code_rfid)

    if not info:
        # New card
        supa_payload = {
            "coderfid": code_rfid,
            "dateactivation": now_str,
            "statut": "pending",
        }
        result = inserer_supabase(supa_payload)
        if result.get("success"):
            result["statut"] = "Nouveau Badge (en attente d'affectation)"
            result["name"] = "Inconnu"
            # Trigger sync so the server can auto-assign this new badge to a student
            trigger_server_sync()
        return result

    # Existing card, toggle status
    last_status = _charger_dernier_statut(code_rfid)
    statut = "descente" if last_status == "montee" else "montee"

    supa_payload = {
        "coderfid": code_rfid,
        "dateactivation": now_str,
        "statut": statut,
        "ideleve": info.get("ideleve")
    }
    result = inserer_supabase(supa_payload)
    if result.get("success"):
        result["statut"] = statut
        # Return name if found, else fallback to ID
        name = info.get("student_name")
        if not name:
            name = f"Eleve ID: {info.get('ideleve')}"
        result["name"] = name
    return result
 
# -----------------------------------------------
# TROUVER LE LECTEUR RFID USB
# -----------------------------------------------
def trouver_lecteur():
    for path in evdev.list_devices():
        device = evdev.InputDevice(path)
        name = device.name.upper()
        if "HID" in name or "USB" in name or "RFID" in name:
            return device
    appareils = evdev.list_devices()
    if appareils:
        return evdev.InputDevice(appareils[0])
    return None
 
# -----------------------------------------------
# PROGRAMME PRINCIPAL
# -----------------------------------------------
lecteur = trouver_lecteur()
if not lecteur:
    print("Lecteur USB non trouve !")
    raise SystemExit(1)
 
lecteur.grab()
print("Lecteur  : " + lecteur.name)
print("Supabase : " + SUPABASE_URL)
print("")
print("Approchez votre badge...")
print("")
 
uid = ""
 
try:
    for event in lecteur.read_loop():
        if event.type == evdev.ecodes.EV_KEY:
            data = evdev.categorize(event)
            if data.keystate == 1:
                if data.scancode in TOUCHES:
                    uid += TOUCHES[data.scancode]
                elif data.scancode == 28:
                    if uid:
                        result = envoyer_presence_supabase(uid)
                        if result.get("success"):
                            print("UID    : " + uid)
                            print("Eleve  : " + result.get("name", "Inconnu"))
                            print("Statut : " + result.get("statut", "montee"))
                            print("Heure  : " + datetime.now().strftime("%H:%M:%S"))
                        else:
                            print("UID    : " + uid)
                            print("Erreur : " + result.get("message", "erreur inconnue"))
                            print("Details: " + result.get("details", ""))
                        print("")
                        uid = ""
    
except KeyboardInterrupt:
    lecteur.ungrab()
    print("Arret.")