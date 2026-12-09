CREATE DATABASE IF NOT EXISTS mindwell
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE mindwell;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(60) NOT NULL UNIQUE,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'counsellor', 'client') NOT NULL DEFAULT 'client',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS counsellors (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL UNIQUE,
    full_name VARCHAR(120) NOT NULL,
    specialization VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    CONSTRAINT fk_counsellors_user FOREIGN KEY (user_id) REFERENCES users(id)
      ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS clients (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL UNIQUE,
    full_name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    CONSTRAINT fk_clients_user FOREIGN KEY (user_id) REFERENCES users(id)
      ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sessions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    counsellor_id BIGINT UNSIGNED NOT NULL,
    client_id BIGINT UNSIGNED NOT NULL,
    session_date DATETIME NOT NULL,
    mode ENUM('in_person', 'video', 'phone') NOT NULL,
    status ENUM('requested', 'confirmed', 'denied', 'completed', 'cancelled') NOT NULL DEFAULT 'requested',
    notes TEXT NULL,
    decision_reason VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_sessions_counsellor FOREIGN KEY (counsellor_id) REFERENCES counsellors(id)
      ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_sessions_client FOREIGN KEY (client_id) REFERENCES clients(id)
      ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_sessions_counsellor_date (counsellor_id, session_date),
    INDEX idx_sessions_client_date (client_id, session_date)
) ENGINE=InnoDB;
