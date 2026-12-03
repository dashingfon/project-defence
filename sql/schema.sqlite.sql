-- ContentDesk database schema (SQLite demo mode, same logical design as MySQL)

CREATE TABLE IF NOT EXISTS users (
    user_id       INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name     TEXT NOT NULL,
    email         TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role          TEXT NOT NULL DEFAULT 'user' CHECK (role IN ('user','admin')),
    created_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS content_pillars (
    pillar_id   INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id     INTEGER NOT NULL REFERENCES users(user_id) ON DELETE CASCADE,
    pillar_name TEXT NOT NULL,
    created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (user_id, pillar_name)
);

CREATE TABLE IF NOT EXISTS contents (
    content_id   INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id      INTEGER NOT NULL REFERENCES users(user_id) ON DELETE CASCADE,
    pillar_id    INTEGER NULL REFERENCES content_pillars(pillar_id) ON DELETE SET NULL,
    title        TEXT NOT NULL,
    platform     TEXT NOT NULL,
    caption      TEXT NULL,
    description  TEXT NULL,
    planned_date TEXT NULL,
    status       TEXT NOT NULL DEFAULT 'Planned' CHECK (status IN ('Planned','Pending','Published')),
    created_at   TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_content_user_date   ON contents (user_id, planned_date);
CREATE INDEX IF NOT EXISTS idx_content_user_status ON contents (user_id, status);
