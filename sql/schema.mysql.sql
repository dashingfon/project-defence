-- ContentDesk database schema (MySQL / MariaDB)
-- Matches Chapter Three, Section 3.10 (USERS, CONTENT_PILLARS, CONTENTS)
-- install.php runs this automatically. You can also import it in phpMyAdmin.

CREATE TABLE IF NOT EXISTS users (
    user_id       INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('user','admin') NOT NULL DEFAULT 'user',
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS content_pillars (
    pillar_id   INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    pillar_name VARCHAR(80) NOT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_pillar_user_name (user_id, pillar_name),
    CONSTRAINT fk_pillar_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS contents (
    content_id   INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL,
    pillar_id    INT UNSIGNED NULL,
    title        VARCHAR(200) NOT NULL,
    platform     VARCHAR(30)  NOT NULL,
    caption      TEXT NULL,
    description  TEXT NULL,
    planned_date DATE NULL,
    status       ENUM('Planned','Pending','Published') NOT NULL DEFAULT 'Planned',
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_content_user_date (user_id, planned_date),
    KEY idx_content_user_status (user_id, status),
    CONSTRAINT fk_content_user   FOREIGN KEY (user_id)   REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_content_pillar FOREIGN KEY (pillar_id) REFERENCES content_pillars(pillar_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
