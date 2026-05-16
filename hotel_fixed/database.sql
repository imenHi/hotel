-- ============================================================
-- BASE DE DONNÉES : hotel_paradise
-- Exécuter dans phpMyAdmin ou MySQL
-- ============================================================

CREATE DATABASE IF NOT EXISTS hotel_paradise CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hotel_paradise;

-- ── TABLE USERS ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    nom        VARCHAR(100) NOT NULL,
    email      VARCHAR(150) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    role       ENUM('client','admin') DEFAULT 'client',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ── TABLE CHAMBRES ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS chambres (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    type        VARCHAR(100) NOT NULL,
    description TEXT,
    prix        DECIMAL(10,2) NOT NULL,
    statut      ENUM('disponible','occupee') DEFAULT 'disponible',
    image       VARCHAR(255) DEFAULT '',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ── TABLE RESERVATIONS ───────────────────────────────────────
CREATE TABLE IF NOT EXISTS reservations (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    chambre_id   INT NOT NULL,
    user_id      INT DEFAULT NULL,
    nom          VARCHAR(100) NOT NULL,
    email        VARCHAR(150) NOT NULL,
    telephone    VARCHAR(20) DEFAULT '',
    date_arrivee DATE NOT NULL,
    date_depart  DATE NOT NULL,
    statut       ENUM('en attente','confirmee','annulee') DEFAULT 'en attente',
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (chambre_id) REFERENCES chambres(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE SET NULL
);

-- ── TABLE MESSAGES ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS messages (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    nom        VARCHAR(100) NOT NULL,
    email      VARCHAR(150) NOT NULL,
    sujet      VARCHAR(200) DEFAULT '',
    message    TEXT NOT NULL,
    lu         TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- DONNÉES DE TEST
-- ============================================================

-- Admin par défaut : email=admin@hotel.tn / mot de passe=admin123
INSERT IGNORE INTO users (nom, email, password, role) VALUES
('Administrateur', 'admin@hotel.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');
-- mot de passe hashé = "password" (exemple)
-- Pour utiliser admin123, changez le hash avec : password_hash('admin123', PASSWORD_DEFAULT)

-- Chambres de démonstration
INSERT IGNORE INTO chambres (type, description, prix, statut) VALUES
('Chambre Simple',        'Confort et sérénité pour une personne',          100.00, 'disponible'),
('Chambre Simple Vue Mer','Chambre simple avec vue panoramique sur la mer', 120.00, 'disponible'),
('Chambre Double',        'Idéale pour deux personnes avec grand lit',      180.00, 'disponible'),
('Chambre Double Vue Mer','Chambre double avec vue panoramique sur la mer', 200.00, 'disponible'),
('Suite Junior',          'Suite junior avec salon privé et terrasse',      250.00, 'disponible'),
('Suite Présidentielle',  'La suite la plus luxueuse de l\'hôtel',          500.00, 'disponible'),
('Chambre Familiale',     'Idéale pour les familles avec enfants',          280.00, 'disponible');
