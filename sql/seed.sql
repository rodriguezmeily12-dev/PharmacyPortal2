-- =====================================================================
-- PharmacyPortal 2.0 - seed.sql
-- FICTIONAL demonstration data only. No real patients.
-- Run AFTER schema.sql and procedures_views_triggers.sql.
-- =====================================================================

USE pharmacy_portal_db;

-- Clear old data (child tables first) and restart IDs at 1, so the
-- script can be re-run any time to reset the demo data.
DELETE FROM Sales;
DELETE FROM Inventory;
DELETE FROM Prescriptions;
DELETE FROM Medications;
DELETE FROM Users;
ALTER TABLE Sales AUTO_INCREMENT = 1;
ALTER TABLE Inventory AUTO_INCREMENT = 1;
ALTER TABLE Prescriptions AUTO_INCREMENT = 1;
ALTER TABLE Medications AUTO_INCREMENT = 1;
ALTER TABLE Users AUTO_INCREMENT = 1;

-- Users (ids 1-5)
INSERT INTO Users (userName, contactInfo, userType) VALUES
('jdoe_demo',     'jdoe.demo@example.com | 555-0101',     'patient'),
('mlopez_demo',   'mlopez.demo@example.com | 555-0102',   'patient'),
('kchen_demo',    'kchen.demo@example.com | 555-0103',    'patient'),
('pharm_rivera',  'rivera.pharm@example.com | 555-0201',  'pharmacist'),
('pharm_okafor',  'okafor.pharm@example.com | 555-0202',  'pharmacist');

-- Medications (ids 1-5). unitPrice drives saleAmount.
INSERT INTO Medications (medicationName, dosage, manufacturer, unitPrice) VALUES
('Amoxicillin',  '500 mg capsule', 'Demo Pharma Labs',      0.45),
('Lisinopril',   '10 mg tablet',   'Fictional Generics Co', 0.30),
('Metformin',    '850 mg tablet',  'Sample Health Inc',     0.25),
('Atorvastatin', '20 mg tablet',   'Demo Pharma Labs',      0.60),
('Albuterol',    '90 mcg inhaler', 'Breathe Easy Demo',    25.00);

-- Inventory: plenty of stock for a successful sale, plus two low-stock
-- items (Atorvastatin = 8, Albuterol = 2) to demo low stock and the
-- insufficient-stock failure.
INSERT INTO Inventory (medicationId, quantityAvailable) VALUES
(1, 500),
(2, 300),
(3, 150),
(4, 8),
(5, 2);

-- Prescriptions (ids 1-5). Creating these does NOT touch Inventory.
INSERT INTO Prescriptions (userId, medicationId, prescribedDate, dosageInstructions, quantity, refillCount) VALUES
(1, 1, '2026-10-01 09:15:00', 'Take 1 capsule by mouth every 8 hours for 10 days', 30, 0),
(1, 2, '2026-11-05 10:30:00', 'Take 1 tablet by mouth once daily',                  30, 3),
(2, 3, '2026-10-20 14:00:00', 'Take 1 tablet by mouth twice daily with meals',      60, 2),
(3, 4, '2026-11-10 11:45:00', 'Take 1 tablet by mouth at bedtime',                  30, 1),
(3, 5, '2026-11-12 16:20:00', 'Inhale 2 puffs every 4-6 hours as needed',            1, 1);

-- Sales history (one earlier sale per row; amounts = qty * unitPrice).
-- Inserted directly as historical records; stock above is the stock
-- AFTER these sales. New sales must go through ProcessSale.
INSERT INTO Sales (prescriptionId, saleDate, quantitySold, saleAmount) VALUES
(1, '2026-10-01 12:00:00', 30, 13.50),
(3, '2026-10-21 09:30:00', 60, 15.00),
(2, '2026-11-05 15:10:00', 30,  9.00);
