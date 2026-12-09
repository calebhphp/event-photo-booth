CREATE TABLE guests (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    code             TEXT    NOT NULL UNIQUE,
    name             TEXT    NOT NULL,
    email            TEXT    NOT NULL,
    state            TEXT,
    marketing_opt_in INTEGER NOT NULL DEFAULT 0,
    wall_opt_in      INTEGER NOT NULL DEFAULT 0,
    retakes          INTEGER NOT NULL DEFAULT 0,
    upload_token     TEXT,
    created_at       TEXT    NOT NULL
);

CREATE TABLE photos (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    guest_id          INTEGER NOT NULL REFERENCES guests(id),
    file              TEXT    NOT NULL UNIQUE,
    source            TEXT    NOT NULL,              -- kiosk | photographer
    wall_status       TEXT    NOT NULL DEFAULT 'none', -- none | pending | approved | rejected
    moderated_by      TEXT,                          -- claude | demo | human
    moderation_reason TEXT,
    emailed_at        TEXT,
    created_at        TEXT    NOT NULL
);

CREATE INDEX photos_wall ON photos (wall_status, id);

CREATE TABLE pin_attempts (
    ip         TEXT NOT NULL,
    created_at INTEGER NOT NULL
);
