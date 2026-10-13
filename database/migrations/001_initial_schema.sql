-- État du schéma au jalon J1. IF NOT EXISTS : sans effet sur une base déjà créée par l'ancien schema.sql.
-- WAMP crée les tables en MyISAM par défaut (my.ini) : InnoDB est indispensable pour les transactions et les clés étrangères.

-- migrate:up
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    email_verified_at DATETIME NULL,
    two_factor_enabled BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS verification_codes (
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
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email_hash CHAR(64) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (email_hash, created_at),
    INDEX (ip_address, created_at)
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS servers (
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

CREATE TABLE IF NOT EXISTS rentals (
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

-- migrate:down
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS verification_codes;
DROP TABLE IF EXISTS rentals;
DROP TABLE IF EXISTS servers;
DROP TABLE IF EXISTS users;
