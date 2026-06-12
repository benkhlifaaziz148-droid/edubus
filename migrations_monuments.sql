CREATE TABLE IF NOT EXISTS monument_tunisie (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(255) NOT NULL,
    gouvernorat VARCHAR(100) DEFAULT NULL,
    latitude DECIMAL(10, 8) NOT NULL,
    longitude DECIMAL(11, 8) NOT NULL,
    description TEXT DEFAULT NULL,
    rayon_detection_km DECIMAL(5, 2) DEFAULT 1.5, -- Rayon en km pour déclencher la génération
    cours_genere TINYINT(1) DEFAULT 0, -- Indicateur si un cours a déjà été généré par Gemini
    date_ajout TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
