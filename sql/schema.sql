-- =====================================================================
-- PharmacyPortal 2.0 - schema.sql
-- CIS 344 Database Design and Programming - Final Project
-- Creates the pharmacy_portal_db database and its five tables.
-- Run this FIRST (in phpMyAdmin > SQL tab, or: mysql -u root < schema.sql)
-- Order to run: schema.sql -> procedures_views_triggers.sql -> seed.sql
-- =====================================================================

CREATE DATABASE IF NOT EXISTS pharmacy_portal_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_general_ci;

USE pharmacy_portal_db;

-- Drop in child-to-parent order so the script can be re-run safely.
DROP TABLE IF EXISTS Sales;
DROP TABLE IF EXISTS Inventory;
DROP TABLE IF EXISTS Prescriptions;
DROP TABLE IF EXISTS Medications;
DROP TABLE IF EXISTS Users;

-- ---------------------------------------------------------------------
-- Users: patients and pharmacists
-- ---------------------------------------------------------------------
CREATE TABLE Users (
    userId      INT          NOT NULL AUTO_INCREMENT,
    userName    VARCHAR(45)  NOT NULL,
    contactInfo VARCHAR(200) NULL,
    userType    ENUM('patient', 'pharmacist') NOT NULL,
    CONSTRAINT pk_users PRIMARY KEY (userId),
    CONSTRAINT uq_users_userName UNIQUE (userName)
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- Medications
-- unitPrice is the documented pricing mechanism used by ProcessSale:
--     saleAmount = quantitySold * unitPrice
-- ---------------------------------------------------------------------
CREATE TABLE Medications (
    medicationId   INT           NOT NULL AUTO_INCREMENT,
    medicationName VARCHAR(45)   NOT NULL,
    dosage         VARCHAR(45)   NOT NULL,
    manufacturer   VARCHAR(100)  NULL,
    unitPrice      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    CONSTRAINT pk_medications PRIMARY KEY (medicationId),
    CONSTRAINT uq_medications_name_dosage UNIQUE (medicationName, dosage),
    CONSTRAINT chk_medications_price CHECK (unitPrice >= 0)
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- Prescriptions: a patient (Users) is prescribed a medication.
-- Creating a prescription does NOT change inventory.
-- ---------------------------------------------------------------------
CREATE TABLE Prescriptions (
    prescriptionId     INT          NOT NULL AUTO_INCREMENT,
    userId             INT          NOT NULL,
    medicationId       INT          NOT NULL,
    prescribedDate     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    dosageInstructions VARCHAR(255) NULL,
    quantity           INT          NOT NULL,
    refillCount        INT          NOT NULL DEFAULT 0,
    CONSTRAINT pk_prescriptions PRIMARY KEY (prescriptionId),
    CONSTRAINT fk_prescriptions_user FOREIGN KEY (userId)
        REFERENCES Users (userId)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_prescriptions_medication FOREIGN KEY (medicationId)
        REFERENCES Medications (medicationId)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_prescriptions_quantity CHECK (quantity > 0),
    CONSTRAINT chk_prescriptions_refill CHECK (refillCount >= 0)
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- Inventory: one stock row per medication (medicationId is UNIQUE)
-- ---------------------------------------------------------------------
CREATE TABLE Inventory (
    inventoryId       INT      NOT NULL AUTO_INCREMENT,
    medicationId      INT      NOT NULL,
    quantityAvailable INT      NOT NULL DEFAULT 0,
    lastUpdated       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                               ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT pk_inventory PRIMARY KEY (inventoryId),
    CONSTRAINT uq_inventory_medication UNIQUE (medicationId),
    CONSTRAINT fk_inventory_medication FOREIGN KEY (medicationId)
        REFERENCES Medications (medicationId)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_inventory_nonnegative CHECK (quantityAvailable >= 0)
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- Sales: a sale fills (part of) a prescription
-- ---------------------------------------------------------------------
CREATE TABLE Sales (
    saleId         INT           NOT NULL AUTO_INCREMENT,
    prescriptionId INT           NOT NULL,
    saleDate       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    quantitySold   INT           NOT NULL,
    saleAmount     DECIMAL(10,2) NOT NULL,
    CONSTRAINT pk_sales PRIMARY KEY (saleId),
    CONSTRAINT fk_sales_prescription FOREIGN KEY (prescriptionId)
        REFERENCES Prescriptions (prescriptionId)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_sales_quantity CHECK (quantitySold > 0),
    CONSTRAINT chk_sales_amount CHECK (saleAmount >= 0)
) ENGINE = InnoDB;
