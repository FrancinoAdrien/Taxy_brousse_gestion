-- Migration niveau 3 pour une base SQLite deja existante (creee avant le niveau 3).
-- Pour une nouvelle base, utiliser simplement : php database/migrate.php
-- (schema.sql contient deja toutes ces modifications).
--
-- Justification des modifications (regle : reutiliser l'existant d'abord) :
--  * users : nouvelles colonnes plutot qu'une nouvelle table pour la verification
--    de l'e-mail et les preferences (une seule valeur par utilisateur).
--  * customers / categories / products / orders : colonne deleted_at pour la
--    suppression logique (corbeille), aucune table de remplacement.
--  * order_status_history : aucune table existante ne conserve les statuts passes
--    (orders.status ne garde que le statut courant).
--  * audit_logs : aucune table existante ne trace les actions sensibles.
--
-- Usage : sqlite3 database/database.sqlite < database/migrations/niveau3.sql

PRAGMA foreign_keys = ON;

ALTER TABLE users ADD COLUMN email_verified_at TEXT NULL;
ALTER TABLE users ADD COLUMN pending_email TEXT NULL;
ALTER TABLE users ADD COLUMN email_token_hash TEXT NULL;
ALTER TABLE users ADD COLUMN email_token_expires_at TEXT NULL;
ALTER TABLE users ADD COLUMN locale TEXT NOT NULL DEFAULT 'fr' CHECK (locale IN ('fr', 'en'));
ALTER TABLE users ADD COLUMN notifications_enabled INTEGER NOT NULL DEFAULT 1 CHECK (notifications_enabled IN (0, 1));
-- Les comptes existants sont consideres comme verifies (crees avant la fonctionnalite).
UPDATE users SET email_verified_at = CURRENT_TIMESTAMP WHERE email_verified_at IS NULL;

ALTER TABLE customers ADD COLUMN deleted_at TEXT NULL;
ALTER TABLE categories ADD COLUMN deleted_at TEXT NULL;
ALTER TABLE products ADD COLUMN deleted_at TEXT NULL;
ALTER TABLE orders ADD COLUMN deleted_at TEXT NULL;

CREATE TABLE IF NOT EXISTS order_status_history (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id        INTEGER NOT NULL,
    old_status      TEXT    NULL,
    new_status      TEXT    NOT NULL,
    user_id         INTEGER NULL,
    created_at      TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_osh_order FOREIGN KEY (order_id) REFERENCES orders (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_osh_user FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_osh_order ON order_status_history (order_id, created_at);
-- Statut actuel des reservations existantes repris comme premiere entree d'historique.
INSERT INTO order_status_history (order_id, old_status, new_status, user_id, created_at)
SELECT id, NULL, status, user_id, created_at FROM orders;

CREATE TABLE IF NOT EXISTS audit_logs (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id         INTEGER NULL,
    action          TEXT    NOT NULL,
    entity_type     TEXT    NULL,
    entity_id       INTEGER NULL,
    details         TEXT    NULL,
    ip_address      TEXT    NULL,
    created_at      TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_audit_action ON audit_logs (action);
CREATE INDEX IF NOT EXISTS idx_audit_user ON audit_logs (user_id);
CREATE INDEX IF NOT EXISTS idx_audit_created ON audit_logs (created_at);
