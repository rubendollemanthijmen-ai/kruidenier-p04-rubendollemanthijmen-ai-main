-- Noodzakelijke updates voor de bestaande database p04_kruiden.
-- Importeer dit alleen als je de oude database al hebt staan.

ALTER TABLE product
    ADD COLUMN IF NOT EXISTS minimumvoorraad INT NOT NULL DEFAULT 6 AFTER aantal;

ALTER TABLE bestelling
    MODIFY COLUMN prijs DECIMAL(8,2) NOT NULL;

ALTER TABLE transactie
    ADD COLUMN IF NOT EXISTS medewerker_id INT NULL AFTER datum,
    ADD COLUMN IF NOT EXISTS betaalmethode VARCHAR(20) NULL AFTER medewerker_id,
    ADD COLUMN IF NOT EXISTS totaalbedrag DECIMAL(8,2) NOT NULL DEFAULT 0 AFTER betaalmethode;

CREATE TABLE IF NOT EXISTS afschrijving (
    id INT NOT NULL AUTO_INCREMENT,
    product_id INT NOT NULL,
    medewerker_id INT NULL,
    aantal INT NOT NULL,
    reden VARCHAR(50) NOT NULL,
    opmerking TEXT NULL,
    datum DATETIME NOT NULL,
    create_time TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    update_time TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS voorraad_mutatie (
    id INT NOT NULL AUTO_INCREMENT,
    product_id INT NOT NULL,
    medewerker_id INT NULL,
    type VARCHAR(30) NOT NULL,
    aantal INT NOT NULL,
    oude_voorraad INT NOT NULL,
    nieuwe_voorraad INT NOT NULL,
    notitie VARCHAR(255) NULL,
    create_time TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS bestellijst (
    id INT NOT NULL AUTO_INCREMENT,
    product_id INT NOT NULL,
    aantal_te_bestellen INT UNSIGNED NOT NULL DEFAULT 6,
    status VARCHAR(20) NOT NULL DEFAULT 'open',
    aangemaakt_door INT NULL,
    opmerking VARCHAR(255) NULL,
    create_time TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE bestellijst
    ADD COLUMN IF NOT EXISTS aantal_te_bestellen INT UNSIGNED NOT NULL DEFAULT 6,
    ADD COLUMN IF NOT EXISTS status VARCHAR(20) NOT NULL DEFAULT 'open',
    ADD COLUMN IF NOT EXISTS aangemaakt_door INT NULL,
    ADD COLUMN IF NOT EXISTS opmerking VARCHAR(255) NULL;

INSERT INTO rol (id, naam) VALUES
(1, 'bedrijfsleider'),
(2, 'kassamedewerker'),
(3, 'filiaalmanager'),
(4, 'magazijnchef'),
(5, 'magazijnmedewerker')
ON DUPLICATE KEY UPDATE naam = VALUES(naam);

UPDATE medewerker SET rol_id = 1 WHERE inlognaam = 'bob';
UPDATE medewerker SET rol_id = 2 WHERE inlognaam = 'toos';
UPDATE medewerker SET wachtwoord = '$2y$10$3RwsddLtbHhJtuFhj6LZO.a4BNAemDbw6g3My9Om06bI69DUG2Eu2' WHERE inlognaam IN ('bob', 'toos');

INSERT INTO medewerker (inlognaam, wachtwoord, rol_id) VALUES
('filiaal', '$2y$10$3RwsddLtbHhJtuFhj6LZO.a4BNAemDbw6g3My9Om06bI69DUG2Eu2', 3),
('magazijn', '$2y$10$3RwsddLtbHhJtuFhj6LZO.a4BNAemDbw6g3My9Om06bI69DUG2Eu2', 4),
('medewerker', '$2y$10$3RwsddLtbHhJtuFhj6LZO.a4BNAemDbw6g3My9Om06bI69DUG2Eu2', 5)
ON DUPLICATE KEY UPDATE wachtwoord = VALUES(wachtwoord), rol_id = VALUES(rol_id);
