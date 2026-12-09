CREATE TABLE guests (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    name             TEXT    NOT NULL,
    email            TEXT    NOT NULL,
    state            TEXT,
    marketing_opt_in INTEGER NOT NULL DEFAULT 0,
    photo            TEXT,
    photo_sent_at    TEXT,
    created_at       TEXT    NOT NULL
);
