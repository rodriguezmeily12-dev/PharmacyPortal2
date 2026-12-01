-- =====================================================================
-- PharmacyPortal 2.0 - demo_tests.sql
-- Run AFTER seed.sql. Demonstrates every view, the trigger and both
-- stored procedures. Run one block at a time in phpMyAdmin and take a
-- screenshot of each result for the PDF report.
-- (Statements that are SUPPOSED to fail are marked EXPECTED ERROR.)
-- =====================================================================

USE pharmacy_portal_db;

-- ---------------------------------------------------------------------
-- 1. VIEWS
-- ---------------------------------------------------------------------
-- MedicationInventoryView: every medication with current stock
SELECT * FROM MedicationInventoryView ORDER BY medicationName;

-- PatientPrescriptionSummaryView: readable prescription list via joins
SELECT * FROM PatientPrescriptionSummaryView ORDER BY prescribedDate DESC;

-- One patient's history from the view
SELECT * FROM PatientPrescriptionSummaryView
WHERE userName = 'jdoe_demo'
ORDER BY prescribedDate DESC;

-- ---------------------------------------------------------------------
-- 2. ProcessSale - SUCCESS
--    Prescription 1 = Amoxicillin (stock 500, price 0.45)
--    Expected: new Sales row, saleAmount 4.50, stock 500 -> 490
-- ---------------------------------------------------------------------
SELECT quantityAvailable AS stockBefore FROM Inventory WHERE medicationId = 1;
SELECT COUNT(*) AS salesBefore FROM Sales;

CALL ProcessSale(1, 10);

SELECT quantityAvailable AS stockAfter FROM Inventory WHERE medicationId = 1;
SELECT COUNT(*) AS salesAfter FROM Sales;

-- ---------------------------------------------------------------------
-- 3. ProcessSale - INSUFFICIENT STOCK FAILURE
--    Prescription 5 = Albuterol (stock 2). Asking for 5.
--    EXPECTED ERROR: "Sale failed: insufficient stock. Requested 5, available 2."
--    Afterwards stock is still 2 and Sales count is unchanged.
-- ---------------------------------------------------------------------
SELECT quantityAvailable AS stockBefore FROM Inventory WHERE medicationId = 5;
SELECT COUNT(*) AS salesBefore FROM Sales;

CALL ProcessSale(5, 5);   -- EXPECTED ERROR

SELECT quantityAvailable AS stockAfter FROM Inventory WHERE medicationId = 5;
SELECT COUNT(*) AS salesAfter FROM Sales;

-- Other validation failures (each EXPECTED ERROR):
CALL ProcessSale(999, 1); -- prescription does not exist
CALL ProcessSale(1, 0);   -- quantity must be positive

-- ---------------------------------------------------------------------
-- 4. TRIGGER - reject an invalid inventory state
--    EXPECTED ERROR: "Inventory error: quantityAvailable cannot be negative."
-- ---------------------------------------------------------------------
UPDATE Inventory SET quantityAvailable = -5 WHERE medicationId = 2;  -- EXPECTED ERROR
SELECT medicationId, quantityAvailable FROM Inventory WHERE medicationId = 2; -- still 300

-- Creating a prescription does NOT deduct stock:
SELECT quantityAvailable AS before_rx FROM Inventory WHERE medicationId = 3;
INSERT INTO Prescriptions (userId, medicationId, dosageInstructions, quantity, refillCount)
VALUES (2, 3, 'Demo: 1 tablet daily', 20, 0);
SELECT quantityAvailable AS after_rx FROM Inventory WHERE medicationId = 3;  -- unchanged

-- ---------------------------------------------------------------------
-- 5. AddOrUpdateUser
-- ---------------------------------------------------------------------
-- Insert a new patient (successful call)
CALL AddOrUpdateUser(NULL, 'tnguyen_demo', 'tnguyen.demo@example.com', 'patient');

-- Update that user's contact info (use the userId returned above, 6 on a fresh seed)
CALL AddOrUpdateUser(6, 'tnguyen_demo', 'tnguyen.new@example.com | 555-0106', 'patient');
SELECT * FROM Users WHERE userName = 'tnguyen_demo';

-- Duplicate username            -- EXPECTED ERROR
CALL AddOrUpdateUser(NULL, 'jdoe_demo', 'x@example.com', 'patient');
-- Invalid user type             -- EXPECTED ERROR
CALL AddOrUpdateUser(NULL, 'someone_demo', 'x@example.com', 'doctor');

-- ---------------------------------------------------------------------
-- 6. Show the database objects (for screenshots)
-- ---------------------------------------------------------------------
SHOW FULL TABLES;
SHOW PROCEDURE STATUS WHERE Db = 'pharmacy_portal_db';
SHOW TRIGGERS;
