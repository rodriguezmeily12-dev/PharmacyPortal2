-- =====================================================================
-- PharmacyPortal 2.0 - procedures_views_triggers.sql
-- Stored procedures, views and triggers.
-- Run AFTER schema.sql and BEFORE seed.sql.
--
-- phpMyAdmin note: this file uses DELIMITER. If you paste it into the
-- phpMyAdmin SQL tab, it works as-is (phpMyAdmin understands DELIMITER).
-- =====================================================================

USE pharmacy_portal_db;

-- =====================================================================
-- VIEWS
-- =====================================================================

-- MedicationInventoryView
-- Purpose: one row per medication with its current stock level.
-- LEFT JOIN so a medication with no Inventory row still appears (with 0).
-- Used by PharmacyDatabase::medicationInventory().
CREATE OR REPLACE VIEW MedicationInventoryView AS
SELECT  m.medicationId,
        m.medicationName,
        m.dosage,
        m.manufacturer,
        COALESCE(i.quantityAvailable, 0) AS quantityAvailable
FROM    Medications m
LEFT JOIN Inventory i ON i.medicationId = m.medicationId;

-- PatientPrescriptionSummaryView
-- Purpose: readable prescription list (patient username + medication name
-- instead of raw IDs) built with joins across Users, Prescriptions and
-- Medications. Only rows for patients are shown.
CREATE OR REPLACE VIEW PatientPrescriptionSummaryView AS
SELECT  p.prescriptionId,
        u.userId,
        u.userName,
        m.medicationName,
        m.dosage,
        p.prescribedDate,
        p.quantity,
        p.refillCount,
        p.dosageInstructions
FROM    Prescriptions p
JOIN    Users u       ON u.userId = p.userId
JOIN    Medications m ON m.medicationId = p.medicationId
WHERE   u.userType = 'patient';

-- =====================================================================
-- TRIGGERS
-- Inventory integrity rule (documented):
--   quantityAvailable may never be negative. Any INSERT or UPDATE on
--   Inventory that would produce a negative value is rejected with a
--   clear error. Stock is only deducted by ProcessSale, never by
--   creating a prescription. (The CHECK constraint in schema.sql is a
--   second line of defense; the trigger gives a readable message.)
-- =====================================================================

DROP TRIGGER IF EXISTS trg_inventory_before_insert;
DROP TRIGGER IF EXISTS trg_inventory_before_update;

DELIMITER $$

CREATE TRIGGER trg_inventory_before_insert
BEFORE INSERT ON Inventory
FOR EACH ROW
BEGIN
    IF NEW.quantityAvailable IS NULL OR NEW.quantityAvailable < 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Inventory error: quantityAvailable cannot be negative.';
    END IF;
END$$

CREATE TRIGGER trg_inventory_before_update
BEFORE UPDATE ON Inventory
FOR EACH ROW
BEGIN
    IF NEW.quantityAvailable IS NULL OR NEW.quantityAvailable < 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Inventory error: quantityAvailable cannot be negative.';
    END IF;
    SET NEW.lastUpdated = CURRENT_TIMESTAMP;
END$$

DELIMITER ;

-- =====================================================================
-- STORED PROCEDURES
-- =====================================================================

DROP PROCEDURE IF EXISTS ProcessSale;
DROP PROCEDURE IF EXISTS AddOrUpdateUser;

DELIMITER $$

-- ---------------------------------------------------------------------
-- ProcessSale(prescriptionId, quantitySold)
--   1. Validates quantitySold > 0 and that the prescription exists.
--   2. Locks the medication's Inventory row (SELECT ... FOR UPDATE) and
--      checks there is enough stock.
--   3. In ONE transaction: inserts a Sales row and decreases Inventory
--      exactly once.
--   4. Any failure -> ROLLBACK and the error is re-raised (RESIGNAL)
--      with a clear message (SQLSTATE 45000).
-- Pricing: saleAmount = quantitySold * Medications.unitPrice
-- Returns one row: saleId, prescriptionId, medicationId, quantitySold,
--                  saleAmount, remainingStock
-- ---------------------------------------------------------------------
CREATE PROCEDURE ProcessSale(
    IN p_prescriptionId INT,
    IN p_quantitySold   INT
)
BEGIN
    DECLARE v_medicationId INT DEFAULT NULL;
    DECLARE v_available    INT DEFAULT NULL;
    DECLARE v_unitPrice    DECIMAL(10,2) DEFAULT NULL;
    DECLARE v_saleAmount   DECIMAL(10,2);
    DECLARE v_saleId       INT;
    DECLARE v_msg          VARCHAR(255);

    -- Any error after START TRANSACTION: undo everything, re-raise.
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_quantitySold IS NULL OR p_quantitySold <= 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Sale failed: quantity sold must be a positive number.';
    END IF;

    START TRANSACTION;

    -- 1) Prescription must exist
    SELECT medicationId INTO v_medicationId
    FROM   Prescriptions
    WHERE  prescriptionId = p_prescriptionId;

    IF v_medicationId IS NULL THEN
        SET v_msg = CONCAT('Sale failed: prescription #', COALESCE(p_prescriptionId, 'NULL'), ' does not exist.');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;

    -- 2) Lock the stock row and read the price
    SELECT i.quantityAvailable, m.unitPrice
    INTO   v_available, v_unitPrice
    FROM   Inventory i
    JOIN   Medications m ON m.medicationId = i.medicationId
    WHERE  i.medicationId = v_medicationId
    FOR UPDATE;

    IF v_available IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Sale failed: no inventory record exists for this medication.';
    END IF;

    IF v_available < p_quantitySold THEN
        SET v_msg = CONCAT('Sale failed: insufficient stock. Requested ', p_quantitySold,
                           ', available ', v_available, '.');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;

    -- 3) Record the sale and deduct stock exactly once
    SET v_saleAmount = p_quantitySold * v_unitPrice;

    INSERT INTO Sales (prescriptionId, saleDate, quantitySold, saleAmount)
    VALUES (p_prescriptionId, NOW(), p_quantitySold, v_saleAmount);
    SET v_saleId = LAST_INSERT_ID();

    UPDATE Inventory
    SET    quantityAvailable = quantityAvailable - p_quantitySold
    WHERE  medicationId = v_medicationId;

    COMMIT;

    SELECT v_saleId                       AS saleId,
           p_prescriptionId               AS prescriptionId,
           v_medicationId                 AS medicationId,
           p_quantitySold                 AS quantitySold,
           v_saleAmount                   AS saleAmount,
           v_available - p_quantitySold   AS remainingStock;
END$$

-- ---------------------------------------------------------------------
-- AddOrUpdateUser(userId, userName, contactInfo, userType)
-- Parameters:
--   p_userId      NULL or 0  -> INSERT a new user
--                 existing id -> UPDATE that user
--   p_userName    required, must be unique across all users
--   p_contactInfo optional (email / phone)
--   p_userType    'patient' or 'pharmacist' (anything else is rejected)
-- Returns one row: userId, action ('inserted' or 'updated')
-- ---------------------------------------------------------------------
CREATE PROCEDURE AddOrUpdateUser(
    IN p_userId      INT,
    IN p_userName    VARCHAR(45),
    IN p_contactInfo VARCHAR(200),
    IN p_userType    VARCHAR(20)
)
BEGIN
    DECLARE v_cleanName VARCHAR(45);
    DECLARE v_type      VARCHAR(20);

    SET v_cleanName = TRIM(p_userName);
    SET v_type      = LOWER(TRIM(p_userType));

    IF v_cleanName IS NULL OR v_cleanName = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'User error: userName is required.';
    END IF;

    IF v_type IS NULL OR v_type NOT IN ('patient', 'pharmacist') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'User error: userType must be patient or pharmacist.';
    END IF;

    IF p_userId IS NULL OR p_userId = 0 THEN
        -- INSERT path
        IF EXISTS (SELECT 1 FROM Users WHERE userName = v_cleanName) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'User error: that userName is already taken.';
        END IF;

        INSERT INTO Users (userName, contactInfo, userType)
        VALUES (v_cleanName, NULLIF(TRIM(p_contactInfo), ''), v_type);

        SELECT LAST_INSERT_ID() AS userId, 'inserted' AS action;
    ELSE
        -- UPDATE path
        IF NOT EXISTS (SELECT 1 FROM Users WHERE userId = p_userId) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'User error: no user exists with that userId.';
        END IF;

        IF EXISTS (SELECT 1 FROM Users WHERE userName = v_cleanName AND userId <> p_userId) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'User error: that userName is already taken.';
        END IF;

        UPDATE Users
        SET    userName    = v_cleanName,
               contactInfo = NULLIF(TRIM(p_contactInfo), ''),
               userType    = v_type
        WHERE  userId = p_userId;

        SELECT p_userId AS userId, 'updated' AS action;
    END IF;
END$$

DELIMITER ;
