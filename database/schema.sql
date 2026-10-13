CREATE DATABASE IF NOT EXISTS game_hosting CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE game_hosting;

-- WAMP crée les tables en MyISAM par défaut (my.ini) : InnoDB est indispensable pour les transactions et les clés étrangères.

DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS verification_codes;
DROP TABLE IF EXISTS rentals;
DROP TABLE IF EXISTS servers;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    email_verified_at DATETIME NULL,
    two_factor_enabled BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB;

CREATE TABLE verification_codes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    purpose ENUM('register', 'login', 'reset_password') NOT NULL,
    code_hash VARCHAR(255) NOT NULL,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE = InnoDB;

-- Échecs de connexion, pour freiner les attaques par force brute.
-- L'e-mail est stocké sous forme d'empreinte SHA-256 : longueur fixe et pas d'adresse en clair.
CREATE TABLE login_attempts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email_hash CHAR(64) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (email_hash, created_at),
    INDEX (ip_address, created_at)
) ENGINE = InnoDB;

CREATE TABLE servers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    game VARCHAR(100) NOT NULL,
    icon VARCHAR(50) NOT NULL,
    description TEXT NOT NULL,
    cpu VARCHAR(100) NOT NULL,
    ram_gb INT UNSIGNED NOT NULL,
    storage_gb INT UNSIGNED NOT NULL,
    datacenter VARCHAR(100) NOT NULL,
    port SMALLINT UNSIGNED NOT NULL,
    slots SMALLINT UNSIGNED NOT NULL,
    price_per_month DECIMAL(8, 2) NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 1
) ENGINE = InnoDB;

CREATE TABLE rentals (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    server_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    total_price DECIMAL(8, 2) NOT NULL,
    status ENUM('active', 'cancelled') NOT NULL DEFAULT 'active',
    cancelled_at DATETIME NULL,
    FOREIGN KEY (server_id) REFERENCES servers (id),
    FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE = InnoDB;

INSERT INTO servers (name, game, icon, description, cpu, ram_gb, storage_gb, datacenter, port, slots, price_per_month, stock) VALUES
('Minecraft Survie', 'Minecraft', 'forest', 'Serveur Java compatible plugins et mods, idéal pour jouer entre amis. Sauvegardes quotidiennes incluses.', '2 vCPU Intel Xeon', 4, 40, 'Paris', 25565, 20, 9.90, 10),
('Valheim Viking', 'Valheim', 'shield', 'Serveur dédié Valheim avec sauvegarde automatique et mise à jour en un clic.', '2 vCPU AMD EPYC', 8, 30, 'Francfort', 2456, 10, 14.90, 5),
('Rust Hardcore', 'Rust', 'build', 'Serveur Rust haute performance, wipe mensuel configurable et panneau de gestion.', '4 vCPU AMD EPYC', 16, 60, 'Londres', 28015, 100, 24.90, 3),
('Counter-Strike 2', 'Counter-Strike 2', 'sports_esports', 'Serveur CS2 à faible latence, idéal pour les entraînements et les matchs personnalisés.', '2 vCPU Intel Xeon', 8, 50, 'Paris', 27015, 24, 19.90, 8),
('ARK Survival', 'ARK: Survival Evolved', 'pets', 'Serveur ARK avec support des clusters et gestion des mods en un clic.', '4 vCPU AMD EPYC', 16, 100, 'Amsterdam', 7777, 70, 29.90, 2),
('Palworld Ranch', 'Palworld', 'bolt', 'Serveur Palworld dédié pour 32 joueurs maximum, avec sauvegardes automatiques.', '2 vCPU Intel Xeon', 8, 40, 'Francfort', 8211, 32, 17.90, 6);
