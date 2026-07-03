CREATE DATABASE IF NOT EXISTS p04_kruiden CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE p04_kruiden;

SET NAMES utf8mb4;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;

DROP TABLE IF EXISTS afschrijving;
DROP TABLE IF EXISTS voorraad_mutatie;
DROP TABLE IF EXISTS bestellijst;
DROP TABLE IF EXISTS bestelling;
DROP TABLE IF EXISTS transactie;
DROP TABLE IF EXISTS log_import;
DROP TABLE IF EXISTS medewerker;
DROP TABLE IF EXISTS rol;
DROP TABLE IF EXISTS product;

CREATE TABLE rol (
    id INT NOT NULL AUTO_INCREMENT,
    naam VARCHAR(50) NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE medewerker (
    id INT NOT NULL AUTO_INCREMENT,
    inlognaam VARCHAR(50) NOT NULL UNIQUE,
    wachtwoord VARCHAR(150) NOT NULL,
    rol_id INT NOT NULL,
    create_time TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    update_time TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE product (
    id INT NOT NULL AUTO_INCREMENT,
    artikelnummer INT NOT NULL,
    omschrijving VARCHAR(50) NOT NULL,
    leverancier VARCHAR(50) NOT NULL,
    artikelgroep VARCHAR(50) NOT NULL,
    eenheid VARCHAR(10) NOT NULL,
    prijs DECIMAL(8,2) NOT NULL,
    aantal INT NOT NULL,
    minimumvoorraad INT NOT NULL DEFAULT 6,
    create_time TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    update_time TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY artikelnummer_UNIQUE (artikelnummer)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE transactie (
    id INT NOT NULL AUTO_INCREMENT,
    datum DATETIME NOT NULL,
    medewerker_id INT NULL,
    betaalmethode VARCHAR(20) NULL,
    totaalbedrag DECIMAL(8,2) NOT NULL DEFAULT 0,
    create_time TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    update_time TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE bestelling (
    id INT NOT NULL AUTO_INCREMENT,
    transactie_id INT NOT NULL,
    product_id INT NOT NULL,
    omschrijving VARCHAR(60) NOT NULL,
    prijs DECIMAL(8,2) NOT NULL,
    aantal INT NOT NULL,
    create_time TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    update_time TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE afschrijving (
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

CREATE TABLE voorraad_mutatie (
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

CREATE TABLE bestellijst (
    id INT NOT NULL AUTO_INCREMENT,
    product_id INT NOT NULL,
    aantal_te_bestellen INT UNSIGNED NOT NULL DEFAULT 6,
    status VARCHAR(20) NOT NULL DEFAULT 'open',
    aangemaakt_door INT NULL,
    opmerking VARCHAR(255) NULL,
    create_time TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE log_import (
    id INT NOT NULL AUTO_INCREMENT,
    bestand VARCHAR(255) NULL,
    medewerker VARCHAR(45) NULL,
    datum_import TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `update` INT NULL,
    `new` INT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO rol (id, naam) VALUES
(1, 'bedrijfsleider'),
(2, 'kassamedewerker'),
(3, 'filiaalmanager'),
(4, 'magazijnchef'),
(5, 'magazijnmedewerker');

-- Wachtwoord voor alle testaccounts hieronder: geheim
INSERT INTO medewerker (id, inlognaam, wachtwoord, rol_id) VALUES
(1, 'bob', '$2y$10$3RwsddLtbHhJtuFhj6LZO.a4BNAemDbw6g3My9Om06bI69DUG2Eu2', 1),
(2, 'toos', '$2y$10$3RwsddLtbHhJtuFhj6LZO.a4BNAemDbw6g3My9Om06bI69DUG2Eu2', 2),
(3, 'filiaal', '$2y$10$3RwsddLtbHhJtuFhj6LZO.a4BNAemDbw6g3My9Om06bI69DUG2Eu2', 3),
(4, 'magazijn', '$2y$10$3RwsddLtbHhJtuFhj6LZO.a4BNAemDbw6g3My9Om06bI69DUG2Eu2', 4),
(5, 'medewerker', '$2y$10$3RwsddLtbHhJtuFhj6LZO.a4BNAemDbw6g3My9Om06bI69DUG2Eu2', 5);

INSERT INTO product (artikelnummer, omschrijving, leverancier, artikelgroep, eenheid, prijs, aantal, minimumvoorraad) VALUES
(123456, 'Broccoli', 'Boer Harms', 'Aardappels, groente en fruit', 'stuk', 1.99, 15, 6),
(123457, 'Bloemkool', 'Boer Harms', 'Aardappels, groente en fruit', 'stuk', 2.99, 50, 6),
(123458, 'Aubergine', 'Boer Harms', 'Aardappels, groente en fruit', 'stuk', 0.89, 75, 6),
(123459, 'Salade ui', 'Boer Harms', 'Aardappels, groente en fruit', 'bosje', 0.59, 50, 6),
(123460, 'Snoepgroente tomaat', 'Boer Harms', 'Aardappels, groente en fruit', '500g', 2.99, 75, 6),
(123461, 'Kruimige aardappel', 'Boer Harms', 'Aardappels, groente en fruit', '1kg', 1.09, 25, 6),
(123462, 'Kruimige aardappel', 'Boer Harms', 'Aardappels, groente en fruit', '5kg', 2.75, 25, 6),
(123463, 'Kaas geraspt mid 45+', 'De Zaanse Hoeve', 'Kaas,vleeswaren', '200g', 1.79, 45, 6),
(123464, 'Kaas Pittig 45+ geraspt', 'De Zaanse Hoeve', 'Kaas,vleeswaren', '200g', 1.89, 45, 6),
(123465, 'Kaas Jong 48+', 'De Zaanse Hoeve', 'Kaas,vleeswaren', '400g', 2.89, 45, 6),
(123466, 'Kipfilet', 'Meester & Zn.', 'Kaas,vleeswaren', '150g', 1.69, 40, 6),
(123467, 'Gerookte spekreepjes', 'Meester & Zn.', 'Kaas,vleeswaren', '300g', 2.69, 40, 6),
(123468, 'Gerookte schouderham', 'Meester & Zn.', 'Kaas,vleeswaren', '150g', 1.09, 40, 6),
(123469, 'Boterhamworst', 'Meester & Zn.', 'Kaas,vleeswaren', '150g', 0.99, 45, 6),
(123470, 'Pindakaas', 'Calve', 'Broodbeleg', '350g', 2.69, 65, 6),
(123471, 'Appelstroop', 'Rinse', 'Broodbeleg', '450g', 0.69, 65, 6),
(123472, 'Hazelnootpasta', 'Nutella', 'Broodbeleg', '630g', 4.99, 65, 6),
(123473, 'Vruchtenhagel', 'De Ruijter', 'Broodbeleg', '400g', 1.35, 65, 6),
(123474, 'Chocoladehagel puur', 'De Ruijter', 'Broodbeleg', '390g', 2.49, 56, 6),
(123475, 'Hagelslag melk', 'Venz', 'Broodbeleg', '400g', 1.69, 57, 6),
(123476, 'Rimboe kroko vlokken puur/vanille', 'Venz', 'Broodbeleg', '200g', 1.99, 35, 6),
(123477, 'Vlokken puur', 'De Ruijter', 'Broodbeleg', '300g', 1.99, 55, 6),
(123478, 'Cola Zero sugar', 'Coca-Cola', 'Frisdrank', '1l', 1.85, 100, 6),
(123479, 'Cola Regular', 'Coca-Cola', 'Frisdrank', '1l', 1.85, 150, 6),
(123480, 'Fanta Orange', 'Fanta', 'Frisdrank', '1,5l', 1.95, 125, 6),
(123481, 'Aroma rood filter koffie', 'Douwe Egberts', 'Koffie', '250g', 3.29, 250, 6),
(123482, 'Aroma rood filter koffie', 'Douwe Egberts', 'Koffie', '500g', 6.15, 125, 6),
(123483, 'Koffiemelk Halvamel', 'Friesche vlag', 'Koffie', '455ml', 1.25, 122, 6),
(123484, 'Senseo Classic Koffiepads', 'Douwe Egberts', 'Koffie', '36st', 3.69, 100, 6),
(123485, 'Opschuimmelk voor cappucino', 'Friesche vlag', 'Koffie', '1l', 1.35, 50, 6),
(123486, 'Huisblends Aroma snelfiltermaling', 'Perla', 'Koffie', '250g', 2.89, 75, 6),
(123487, 'Chips Naturel', 'Lay''s', 'Chips', '225g', 1.49, 75, 6),
(123488, 'Chips Paprika', 'Lay''s', 'Chips', '225g', 1.49, 85, 6),
(123489, 'Superchips paprika', 'Lay''s', 'Chips', '200g', 1.59, 10, 6),
(123490, 'Nibb-it sticks', 'Cheetos', 'Chips', '110g', 1.35, 5, 6),
(123491, 'Ontbijtkoek naturel gesneden', 'Peijnenburg', 'Koek', '485g', 1.75, 15, 6);

COMMIT;
