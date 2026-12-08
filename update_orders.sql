PRAGMA foreign_keys = OFF;
BEGIN TRANSACTION;

CREATE TABLE orders_new (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    client_id INTEGER,
    user_id INTEGER,
    total INTEGER NOT NULL CHECK (total >= 0),
    mode_achat TEXT NOT NULL CHECK (mode_achat IN ('en_ligne', 'sur_place')),
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

INSERT INTO orders_new (id, client_id, user_id, total, mode_achat, date_creation) 
SELECT id, client_id, user_id, total, mode_achat, date_creation FROM orders;

DROP TABLE orders;
ALTER TABLE orders_new RENAME TO orders;

COMMIT;
PRAGMA foreign_keys = ON;
