-- ============================================================
-- SABY: Smart IoT Audio Baby Monitor System with Web Dashboard
-- MySQL 8.0.16+ schema
-- ============================================================

CREATE DATABASE IF NOT EXISTS saby
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE saby;

-- ------------------------------------------------------------
-- users: parents and admins
-- ------------------------------------------------------------
CREATE TABLE users (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name           VARCHAR(100) NOT NULL,
  email          VARCHAR(255) NOT NULL,
  password       VARCHAR(255) NOT NULL,
  role           ENUM('parent','admin') NOT NULL DEFAULT 'parent',
  status         ENUM('active','suspended') NOT NULL DEFAULT 'active',
  remember_token VARCHAR(100) NULL,
  created_at     TIMESTAMP NULL,
  updated_at     TIMESTAMP NULL,
  PRIMARY KEY (id),
  UNIQUE KEY users_email_unique (email)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Laravel infrastructure tables (SESSION_DRIVER=database, the default
-- in Laravel 11+). Skip them if you set SESSION_DRIVER=file.
-- ------------------------------------------------------------
CREATE TABLE password_reset_tokens (
  email      VARCHAR(255) NOT NULL,
  token      VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NULL,
  PRIMARY KEY (email)
) ENGINE=InnoDB;

CREATE TABLE sessions (
  id            VARCHAR(255) NOT NULL,
  user_id       BIGINT UNSIGNED NULL,
  ip_address    VARCHAR(45) NULL,
  user_agent    TEXT NULL,
  payload       LONGTEXT NOT NULL,
  last_activity INT NOT NULL,
  PRIMARY KEY (id),
  KEY sessions_user_id_index (user_id),
  KEY sessions_last_activity_index (last_activity)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- children: each child belongs to exactly one parent
-- ------------------------------------------------------------
CREATE TABLE children (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    BIGINT UNSIGNED NOT NULL,
  name       VARCHAR(100) NOT NULL,
  birth_date DATE NOT NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  PRIMARY KEY (id),
  KEY children_user_id_index (user_id),
  CONSTRAINT children_user_id_fk FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- devices: ESP32-C3 sensor units, pre-registered.
-- last_seen_at      = last authenticated clip received
-- last_classified_at = last clip successfully classified (last_label/last_confidence)
-- ------------------------------------------------------------
CREATE TABLE devices (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  device_code     VARCHAR(32) NOT NULL,
  device_key_hash CHAR(64) NOT NULL,
  child_id        BIGINT UNSIGNED NULL,
  last_seen_at    TIMESTAMP NULL,
  last_label      ENUM('normal','abnormal') NULL,
  last_confidence DECIMAL(4,3) NULL,
  last_classified_at TIMESTAMP NULL,
  created_at      TIMESTAMP NULL,
  updated_at      TIMESTAMP NULL,
  PRIMARY KEY (id),
  UNIQUE KEY devices_device_code_unique (device_code),
  UNIQUE KEY devices_child_id_unique (child_id),
  KEY devices_last_seen_at_index (last_seen_at),
  CONSTRAINT devices_child_id_fk FOREIGN KEY (child_id)
    REFERENCES children (id) ON DELETE SET NULL,
  CONSTRAINT devices_last_confidence_chk
    CHECK (last_confidence IS NULL OR last_confidence BETWEEN 0 AND 1)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- seizure_events: only abnormal clips with confidence >= 0.70
-- (no raw audio is stored)
-- ------------------------------------------------------------
CREATE TABLE seizure_events (
  id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  child_id         BIGINT UNSIGNED NOT NULL,
  device_id        BIGINT UNSIGNED NULL,
  detected_at      TIMESTAMP NOT NULL,
  confidence_score DECIMAL(4,3) NOT NULL,
  note             VARCHAR(500) NULL,
  created_at       TIMESTAMP NULL,
  updated_at       TIMESTAMP NULL,
  PRIMARY KEY (id),
  KEY seizure_events_child_detected_index (child_id, detected_at),
  KEY seizure_events_device_id_index (device_id),
  CONSTRAINT seizure_events_child_id_fk FOREIGN KEY (child_id)
    REFERENCES children (id) ON DELETE CASCADE,
  CONSTRAINT seizure_events_device_id_fk FOREIGN KEY (device_id)
    REFERENCES devices (id) ON DELETE SET NULL,
  CONSTRAINT seizure_events_confidence_chk
    CHECK (confidence_score >= 0.700 AND confidence_score <= 1.000)
) ENGINE=InnoDB;
