import paho.mqtt.client as mqtt
import mysql.connector
from google import genai
import json
import time
import os
import sys
import traceback
import threading
from fpdf import FPDF
from math import radians, cos, sin, asin, sqrt
import random

processing_done = threading.Event()

# ==========================================
# CONFIGURATION
# ==========================================

GEMINI_API_KEY = "AIzaSyAdjlOknUMfx5I8puh-_jlml1HfATggnKU" 
gemini_client = genai.Client(api_key=GEMINI_API_KEY)

MQTT_BROKER = "a05c8e8ddfae4f6a9a1c5e7def46a809.s1.eu.hivemq.cloud"
MQTT_PORT = 8883
MQTT_USER = "hivemq.webclient.1779383190983" 
MQTT_PASSWORD = "Cly<*aAF76BS?b>Xv30s"
MQTT_TOPIC = "edubus/location"

DB_CONFIG = {
    'host': 'localhost',
    'user': 'root',
    'password': '',
    'database': 'edubus'
}

# ==========================================
# FONCTIONS UTILITAIRES
# ==========================================

def distance_haversine(lon1, lat1, lon2, lat2):
    lon1, lat1, lon2, lat2 = map(radians, [lon1, lat1, lon2, lat2])
    dlon = lon2 - lon1 
    dlat = lat2 - lat1 
    a = sin(dlat/2)**2 + cos(lat1) * cos(lat2) * sin(dlon/2)**2
    c = 2 * asin(sqrt(a)) 
    r = 6371 
    return c * r

def generer_cours_et_quiz(db_conn, monument_id, monument_nom):
    cursor = db_conn.cursor()
    print(f"[*] Appel de Gemini pour générer le cours sur: {monument_nom}...")

    prompt_cours = f"""
    Agis comme un professeur d'histoire géographie tunisien.
    Génère un cours éducatif détaillé sur le monument {monument_nom} en Tunisie.
    Inclus une URL directe (terminant obligatoirement par .jpg ou .png) d'une belle photo publique de ce monument.
    Format attendu (respecte EXACTEMENT ce format, sans aucun autre markdown) :
    Titre: [Titre du cours]
    Image: [L'URL directe de l'image jpg/png]
    Description: [Un résumé court]
    Contenu: [Le contenu détaillé]
    """
    reponse_cours = gemini_client.models.generate_content(
        model='gemini-2.5-flash',
        contents=prompt_cours,
    )
    texte_cours = reponse_cours.text
    
    # Extraction de l'URL de l'image
    image_url = None
    lignes = texte_cours.split('\n')
    texte_filtre = []
    titre = monument_nom
    description = f"Cours sur {monument_nom}"

    for ligne in lignes:
        if ligne.startswith('Image:'):
            image_url = ligne.replace('Image:', '').strip()
        elif ligne.startswith('Titre:'):
            titre = ligne.replace('Titre:', '').strip()
        elif ligne.startswith('Description:'):
            description = ligne.replace('Description:', '').strip()
        else:
            texte_filtre.append(ligne)
            
    texte_propre = '\n'.join(texte_filtre).strip()
    
    print(f"[*] Génération du PDF pour {monument_nom}...")
    pdf = FPDF()
    pdf.add_page()
    
    pdf.set_font("helvetica", style="B", size=16)
    pdf.cell(0, 10, txt=f"Cours : {titre}", new_x="LMARGIN", new_y="NEXT", align="C")
    pdf.cell(0, 10, txt="", new_x="LMARGIN", new_y="NEXT")

    # Tentative d'ajout de l'image si on a une URL
    if image_url and (image_url.startswith('http') and (image_url.endswith('.jpg') or image_url.endswith('.png'))):
        try:
            import urllib.request
            import tempfile
            img_path, _ = urllib.request.urlretrieve(image_url)
            pdf.image(img_path, w=170)
            os.remove(img_path)
            pdf.cell(0, 10, txt="", new_x="LMARGIN", new_y="NEXT") # Espace après l'image
        except Exception as e:
            print(f"[!] Impossible de télécharger/afficher l'image ({image_url}): {e}")
    
    pdf.set_font("helvetica", size=12)
    # FIX 5: Clean unicode characters that break latin-1 FPDF encoding
    texte_clean = texte_propre.replace('**', '').replace('*', '')
    texte_safe = texte_clean.encode('latin-1', errors='replace').decode('latin-1')
    
    pdf.multi_cell(0, 8, txt=texte_safe)
    
    # FIX 1: output() returns bytearray, MySQL needs bytes
    pdf_bytes = bytes(pdf.output())
    
    sql_cours = """INSERT INTO cours (titre, description, typeContenu, fichier, dateAjout) 
                   VALUES (%s, %s, %s, %s, NOW())"""
    cursor.execute(sql_cours, (titre, description, 'pdf', pdf_bytes))
    id_cours = cursor.lastrowid
    print(f"[+] PDF de {len(pdf_bytes)} bytes injecté directement dans la base de données.")
    
    print(f"[*] Génération du quiz pour le cours ID: {id_cours}...")
    prompt_quiz = f"""
    En te basant sur le monument {monument_nom}, génère un quiz QCM de 9 questions.
    Tu dois UNIQUEMENT renvoyer un tableau JSON valide (sans markdown, sans commentaires) avec ce format exact :
    [
      {{
        "question": "Quelle est...",
        "options": ["A", "B", "C", "D"],
        "reponse_correcte": "A"
      }}
    ]
    """
    reponse_quiz = gemini_client.models.generate_content(
        model='gemini-2.5-flash',
        contents=prompt_quiz,
    )
    texte_quiz = reponse_quiz.text.strip()
    if texte_quiz.startswith('```json'):
        texte_quiz = texte_quiz[7:-3].strip()
    elif texte_quiz.startswith('```'):
        texte_quiz = texte_quiz[3:-3].strip()
        
    titre_quiz = f"Quiz: {monument_nom}"
    desc_quiz = f"Testez vos connaissances sur {monument_nom}"
    
    sql_quiz = """INSERT INTO quiz (idCours, titre, description, questions_json, status, created_at) 
                  VALUES (%s, %s, %s, %s, 'published', NOW())"""
    cursor.execute(sql_quiz, (id_cours, titre_quiz, desc_quiz, texte_quiz))
    id_quiz = cursor.lastrowid
    print("[+] Quiz généré et injecté dans la base de données (table quiz).")
    
    # Assigner ce quiz à TOUS les élèves (ou aux élèves du bus concerné)
    cursor.execute("SELECT idEleve FROM eleve")
    eleves = cursor.fetchall()
    if eleves:
        sql_assign = "INSERT INTO quiz_assignments (idQuiz, idEleve, status, assigned_at) VALUES (%s, %s, 'assigned', NOW())"
        for eleve in eleves:
            # On utilise un dictionnaire car fetchall renvoie { 'idEleve': X }
            cursor.execute(sql_assign, (id_quiz, eleve['idEleve'] if isinstance(eleve, dict) else eleve[0]))
        print(f"[+] Quiz (ID: {id_quiz}) assigné automatiquement à {len(eleves)} élèves !")
    
    cursor.execute("UPDATE monument_tunisie SET cours_genere = 1 WHERE id = %s", (monument_id,))
    
    db_conn.commit()
    cursor.close()
    print(f"[+] Cours et Quiz générés avec succès pour {monument_nom} ! (Cours ID: {id_cours})")

# ==========================================
# CLIENT MQTT & LOGIQUE METIER
# ==========================================

def on_connect(client, userdata, flags, rc):
    print(f"Connecté au cluster HiveMQ (Code: {rc})")
    client.subscribe(MQTT_TOPIC)

def on_message(client, userdata, msg):
    global processing_done
    payload = msg.payload.decode('utf-8')
    print(f"\n[GPS REÇU] Topic: {msg.topic} | Payload: {payload}")
    
    db = None
    try:
        data = json.loads(payload)
        
        # FIX 6: Safe extraction for keys 'latitude' or 'lat'
        bus_lat = data.get('latitude') if data.get('latitude') is not None else data.get('lat')
        bus_lon = data.get('longitude') if data.get('longitude') is not None else data.get('lon')
        
        if bus_lat is None or bus_lon is None:
            print("[ERREUR] Coordonnées GPS manquantes dans le payload!")
            return
            
        bus_lat = float(bus_lat)
        bus_lon = float(bus_lon)
        
        db = mysql.connector.connect(**DB_CONFIG)
        cursor = db.cursor(dictionary=True)
        
        cursor.execute("SELECT id, nom, latitude, longitude, rayon_detection_km FROM monument_tunisie WHERE cours_genere = 0")
        monuments = cursor.fetchall()
        
        # FIX 2: Close the cursor before calling another function that creates a cursor
        cursor.close()
        
        found = False
        for monument in monuments:
            dist = distance_haversine(bus_lon, bus_lat, float(monument['longitude']), float(monument['latitude']))
            
            if dist <= float(monument['rayon_detection_km']):
                found = True
                print(f"[ALERTE] Bus à proximité de {monument['nom']} ! (Distance: {dist:.2f} km)")
                generer_cours_et_quiz(db, monument['id'], monument['nom'])
                break
                
        if not found:
            print("[INFO] Aucun monument non généré à proximité.")
            
    except Exception as e:
        # FIX 3: Print full traceback instead of swallowing the error
        print(f"[ERREUR] Impossible de traiter le message: {e}")
        traceback.print_exc()
    finally:
        if db and db.is_connected():
            db.close()
        # FIX 4: Signal event that processing is done
        processing_done.set()

# ==========================================
# LANCEMENT (Simulation manuelle)
# ==========================================

if __name__ == '__main__':
    client_id = f"edubus-backend-simulator-{random.randint(1000, 9999)}"
    client = mqtt.Client(client_id=client_id)
    if MQTT_USER != "votre_utilisateur_hivemq":
        client.username_pw_set(MQTT_USER, MQTT_PASSWORD)
    client.tls_set() 
    
    client.on_connect = on_connect
    client.on_message = on_message
    
    print("Connexion au broker MQTT...")
    try:
        client.connect(MQTT_BROKER, MQTT_PORT, 60)
        client.loop_start()
        
        if len(sys.argv) == 3:
            time.sleep(2) # Wait for connect
            lat = sys.argv[1]
            lon = sys.argv[2]
            print(f"\n--- ENVOI AUTOMATIQUE ({lat}, {lon}) ---")
            
            payload_data = {
                "busId": "bus-01",
                "latitude": float(lat),
                "longitude": float(lon),
                "speed": 0.26,
                "utc": "20260520124249.000",
                "source": "sim808",
                "sent_at": int(time.time())
            }
            msg = json.dumps(payload_data)
            
            processing_done.clear()
            client.publish(MQTT_TOPIC, msg)
            print(f"> PUBLIÉ : {msg}")
            
            # FIX 4: Wait on event instead of hardcoded sleep
            print("[*] En attente de l'IA (max 60s)...")
            processing_done.wait(timeout=60)
            print("[*] Traitement terminé.")
            
        else:
            while True:
                print("\n--- SIMULATION MANUELLE ---")
                rep = input("Voulez-vous envoyer une coordonnée GPS manuelle (o/n) ? ")
                if rep.lower() == 'o':
                    lat = input("Latitude du Bus: ")
                    lon = input("Longitude du Bus: ")
                    
                    payload_data = {
                        "busId": "bus-01",
                        "latitude": float(lat),
                        "longitude": float(lon),
                        "speed": 0.26,
                        "utc": "20260520124249.000",
                        "source": "sim808",
                        "sent_at": int(time.time())
                    }
                    msg = json.dumps(payload_data)
                    
                    processing_done.clear()
                    client.publish(MQTT_TOPIC, msg)
                    print(f"> PUBLIÉ : {msg}")
                    processing_done.wait(timeout=60)
                else:
                    break
                
        client.loop_stop()
        client.disconnect()
        
    except Exception as e:
        print(f"Erreur de connexion : {e}")