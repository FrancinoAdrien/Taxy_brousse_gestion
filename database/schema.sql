-- Schema SQLite (converti depuis MySQL/InnoDB).
PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS order_status_history;
DROP TABLE IF EXISTS order_lines;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id                      INTEGER PRIMARY KEY AUTOINCREMENT,
    name                    TEXT    NOT NULL,
    email                   TEXT    NOT NULL,
    password_hash           TEXT    NOT NULL,
    role                    TEXT    NOT NULL DEFAULT 'utilisateur'
                                CHECK (role IN ('utilisateur', 'gestionnaire', 'administrateur')),
    -- reset_token_hash : hash SHA-256 du jeton de reinitialisation en cours (jamais le jeton en clair)
    reset_token_hash        TEXT    NULL,
    -- reset_token_expires_at : expiration du jeton (1h apres la demande)
    reset_token_expires_at  TEXT    NULL,
    -- Niveau 3 : verification de l'adresse e-mail
    -- email_verified_at : date de verification (NULL = adresse non verifiee)
    email_verified_at       TEXT    NULL,
    -- pending_email : nouvelle adresse en attente de confirmation (l'ancienne reste dans email)
    pending_email           TEXT    NULL,
    -- email_token_hash : hash SHA-256 du jeton de verification en cours
    email_token_hash        TEXT    NULL,
    email_token_expires_at  TEXT    NULL,
    -- Niveau 3 : preferences de l'utilisateur (stockees cote serveur)
    locale                  TEXT    NOT NULL DEFAULT 'fr' CHECK (locale IN ('fr', 'en')),
    notifications_enabled   INTEGER NOT NULL DEFAULT 1 CHECK (notifications_enabled IN (0, 1)),
    created_at              TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at              TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (email)
);

-- customers : clients / passagers (distincts des comptes "users")
DROP TABLE IF EXISTS customers;
CREATE TABLE customers (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    first_name      TEXT    NOT NULL,
    last_name       TEXT    NOT NULL,
    email           TEXT    NULL,
    phone           TEXT    NOT NULL,
    -- cin : numero de carte d'identite nationale (optionnel)
    cin             TEXT    NULL,
    address         TEXT    NULL,
    created_at      TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    -- deleted_at : suppression logique (corbeille), NULL = element actif
    deleted_at      TEXT    NULL
);
CREATE INDEX idx_customers_name ON customers (last_name, first_name);

-- categories : compagnies de transport (regroupent les trajets qu'elles proposent)
DROP TABLE IF EXISTS categories;
CREATE TABLE categories (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    name            TEXT    NOT NULL,
    description     TEXT    NULL,
    created_at      TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at      TEXT    NULL,
    UNIQUE (name)
);

-- products : trajets proposes par une compagnie (ex: Antananarivo -> Toamasina)
DROP TABLE IF EXISTS products;
CREATE TABLE products (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id         INTEGER         NOT NULL,
    name                TEXT            NOT NULL,
    departure_city      TEXT            NOT NULL,
    arrival_city        TEXT            NOT NULL,
    price               NUMERIC(10,2)   NOT NULL,
    duration_minutes    INTEGER         NOT NULL,
    -- departure_time : heure habituelle de depart
    departure_time      TEXT            NOT NULL,
    -- seats_available : capacite du vehicule
    seats_available     INTEGER         NOT NULL DEFAULT 18,
    is_active           INTEGER         NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
    created_at          TEXT            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TEXT            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at          TEXT            NULL,
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
);
CREATE INDEX idx_products_category ON products (category_id);
CREATE INDEX idx_products_cities ON products (departure_city, arrival_city);

-- orders : reservations faites par un client, enregistrees par un agent (user)
DROP TABLE IF EXISTS orders;
CREATE TABLE orders (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id     INTEGER NOT NULL,
    user_id         INTEGER NOT NULL,
    -- travel_date : date du voyage reserve
    travel_date     TEXT    NOT NULL,
    status          TEXT    NOT NULL DEFAULT 'en_attente'
                        CHECK (status IN ('en_attente', 'confirmee', 'annulee', 'terminee')),
    created_at      TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at      TEXT    NULL,
    CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
);
CREATE INDEX idx_orders_customer ON orders (customer_id);
CREATE INDEX idx_orders_user ON orders (user_id);
CREATE INDEX idx_orders_travel_date ON orders (travel_date);
CREATE INDEX idx_orders_status ON orders (status);

DROP TABLE IF EXISTS order_lines;
CREATE TABLE order_lines (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id        INTEGER NOT NULL,
    product_id      INTEGER NOT NULL,
    -- quantity : nombre de places reservees
    quantity        INTEGER NOT NULL DEFAULT 1,
    unit_price      NUMERIC(10,2) NOT NULL,
    created_at      TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_lines_order FOREIGN KEY (order_id) REFERENCES orders (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_order_lines_product FOREIGN KEY (product_id) REFERENCES products (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
);
CREATE INDEX idx_order_lines_order ON order_lines (order_id);
CREATE INDEX idx_order_lines_product ON order_lines (product_id);

-- Niveau 3 : historique des changements de statut d'une reservation
-- (old_status NULL = creation de la reservation)
DROP TABLE IF EXISTS order_status_history;
CREATE TABLE order_status_history (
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
CREATE INDEX idx_osh_order ON order_status_history (order_id, created_at);

-- Niveau 3 : journal des actions sensibles (jamais de mot de passe ni de jeton)
-- user_id : auteur de l'action (NULL si non connecte, ex : connexion echouee)
DROP TABLE IF EXISTS audit_logs;
CREATE TABLE audit_logs (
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
CREATE INDEX idx_audit_action ON audit_logs (action);
CREATE INDEX idx_audit_user ON audit_logs (user_id);
CREATE INDEX idx_audit_created ON audit_logs (created_at);
