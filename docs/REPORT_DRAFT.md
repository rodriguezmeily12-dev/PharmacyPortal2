# PharmacyPortal 2.0: Final Project Report

**Course:** CIS 344 Database Design and Programming, Fall 2026
**Instructor:** Prof. Yanilda Peralta Ramos, Lehman College
**Student:** _Your name_
**GitHub:** _https://github.com/your-username/PharmacyPortal2_

> Draft: replace each **[SCREENSHOT]** with your own screenshot, fill in the *Actual* column after running each test, then export to PDF (Word or Google Docs: File → Download → PDF) and save it as `docs/Report.pdf`.

---

## 1. Overview

PharmacyPortal 2.0 is a PHP and MySQL web application, run locally on XAMPP. It manages patients and pharmacists, medications, prescriptions, inventory and sales. The database enforces data integrity with keys, `UNIQUE`, `NOT NULL` and `CHECK` constraints, and with triggers. Sales are processed by a transactional stored procedure, so a sale and its inventory deduction either both happen or neither does. All data is fictional.

## 2. ER diagram

![ER diagram](er_diagram.png)

Relationships:
- A user (patient) has many prescriptions (1:N).
- A medication appears in many prescriptions (1:N).
- A medication has one inventory row (1:1, enforced by `UNIQUE(medicationId)`).
- A prescription can be filled by many sales (1:N), for example refills.

## 3. Schema and constraints

| Table | Key constraints |
|---|---|
| Users | PK `userId` AUTO_INCREMENT; `userName` UNIQUE NOT NULL; `userType` ENUM('patient','pharmacist') NOT NULL |
| Medications | PK `medicationId`; UNIQUE(`medicationName`,`dosage`); `unitPrice` DECIMAL(10,2) CHECK ≥ 0 (added for pricing) |
| Prescriptions | PK `prescriptionId`; FK `userId` → Users; FK `medicationId` → Medications; `quantity` CHECK > 0; `refillCount` CHECK ≥ 0 |
| Inventory | PK `inventoryId`; FK `medicationId` UNIQUE; `quantityAvailable` CHECK ≥ 0; `lastUpdated` auto-updates |
| Sales | PK `saleId`; FK `prescriptionId` → Prescriptions; `quantitySold` CHECK > 0; `saleAmount` CHECK ≥ 0 |

Foreign keys use `ON DELETE RESTRICT`, so you cannot delete a user, medication or prescription that still has dependent records.

**[SCREENSHOT: phpMyAdmin structure of pharmacy_portal_db showing the 5 tables and 2 views]**

## 4. SQL objects and transaction design

### ProcessSale(prescriptionId, quantitySold)
1. Rejects `quantitySold ≤ 0`.
2. `START TRANSACTION`. Looks up the prescription and fails if it does not exist.
3. Reads the stock and price with `SELECT … FOR UPDATE`. This locks the inventory row, so two simultaneous sales cannot both use the same stock.
4. Fails if the stock is less than the quantity requested.
5. Inserts into `Sales` with `saleAmount = quantitySold × unitPrice`, then deducts the stock **once** with `UPDATE Inventory`.
6. `COMMIT` and return the sale ID, the amount and the remaining stock.
7. An `EXIT HANDLER FOR SQLEXCEPTION` runs `ROLLBACK` and then `RESIGNAL`, so any failure undoes every change and returns a clear message.

### AddOrUpdateUser(userId, userName, contactInfo, userType)
- `userId` NULL or 0 inserts a new user. An existing `userId` updates that user.
- Validates that `userName` is not empty, that `userType` is 'patient' or 'pharmacist', and that `userName` is not used by another user.
- Returns `userId` and `action` ('inserted' or 'updated').
- Example: `CALL AddOrUpdateUser(NULL, 'tnguyen_demo', 'tnguyen.demo@example.com', 'patient');`

### Views
- **MedicationInventoryView** joins Medications with Inventory (LEFT JOIN) and returns id, name, dosage, manufacturer and quantityAvailable. It is used by `medicationInventory()`.
- **PatientPrescriptionSummaryView** joins Users, Prescriptions and Medications and returns username, medication name, prescribed date, quantity and refill count. It is readable without needing raw IDs.

### Triggers
- `trg_inventory_before_insert` and `trg_inventory_before_update` reject any negative `quantityAvailable` with the message *"Inventory error: quantityAvailable cannot be negative."* The update trigger also refreshes `lastUpdated`.
- Rule: stock is deducted only when a sale is processed, never when a prescription is created.

**[SCREENSHOT: SHOW TRIGGERS / procedure list in phpMyAdmin]**

## 5. PHP methods (PharmacyDatabase.php)

The starter's working examples (`getAllPrescriptions()` and `findPatientByUsername()`) and its method signatures were kept unchanged.

| Method | How it works |
|---|---|
| `addPrescription(string, int, string, int): int` | Rejects a quantity or medication ID below 1 and a blank username. Uses the starter's `findPatientByUsername()` to confirm the user exists **and is a patient**, then checks that the medication exists. Inserts with a prepared statement using `NOW()` for `prescribedDate` and returns `insert_id`. Inventory is not touched. |
| `addUser(string, string, string): int` | Allows only `patient` or `pharmacist`. Rejects blank usernames and invalid formats. Checks for a duplicate username with a prepared SELECT (error 1062 is a backup if two inserts happen at once). Uses a prepared INSERT and returns the new userId. |
| `medicationInventory(): array` | `SELECT … FROM MedicationInventoryView`. Returns associative rows. |
| `getPatientPrescriptionHistory(int): array` | Confirms the ID belongs to a patient. Runs a prepared JOIN of Prescriptions, Users and Medications `WHERE p.userId = ?`, ordered by `prescribedDate DESC`. |
| `getLowStockMedications(int): array` | Rejects a threshold below 0. Runs a prepared LEFT JOIN of Medications and Inventory `WHERE quantityAvailable <= ?`. |
| `processSale(int, int): void` | Validates both values as positive. Runs a prepared `CALL ProcessSale(?, ?)` and drains the extra result sets to avoid "Commands out of sync". Error 1644 (our SIGNAL) becomes a user-facing message. Any other database error is logged and replaced with a generic one. |

All database errors are converted to a `PharmacyException` with a safe message. The real error is written to the PHP error log only.

**Controller (PharmacyServer.php):**
- `viewInventory()` passes the view rows to the template.
- `addUser()` shows the form on GET. On POST it validates the input, calls `addUser()` and redirects with a success message. If there is an error, it shows the form again with the message.
- `patientHistory()` validates `patient_id` with `FILTER_VALIDATE_INT` (minimum 1) and shows the history or a "not found" message.
- `lowStock()` validates `threshold` (minimum 0) and shows the matching rows.
- `processSale()` validates the input and records the medication's stock and the Sales row count **before** the sale. It then calls `processSale()` and records both **after**, showing the change. On success it redirects (Post/Redirect/Get), so a page refresh can't repeat the sale. On failure it shows the rollback message.

The partial `addPrescription()` route was also finished. Validation errors now show the form again with a message instead of plain text, and a successful insert redirects to the prescription list.

All output is escaped with `e()` (`htmlspecialchars`).

## 6. Screenshots

**[SCREENSHOT: Home page]**
**[SCREENSHOT: All prescriptions]**
**[SCREENSHOT: Patient history for patient ID 1]**
**[SCREENSHOT: Inventory]**
**[SCREENSHOT: Low stock, threshold 10]**
**[SCREENSHOT: Successful sale: message + before/after table (stock -10, Sales +1)]**
**[SCREENSHOT: Failed sale: insufficient-stock message + before/after table (no change)]**
**[SCREENSHOT: Add user success and duplicate rejection]**

## 7. Test cases

Start from a fresh `seed.sql`.

| # | Input | Expected result | Actual result | Evidence |
|---|---|---|---|---|
| 1 | Add User: `tnguyen_demo`, Patient | "User "tnguyen_demo" (patient) was created with ID 6." | | Screenshot |
| 2 | Add User: `tnguyen_demo` again | "The username "tnguyen_demo" is already taken." No new row. | | Screenshot |
| 3 | Add Prescription: `tnguyen_demo`, medication 2, quantity 30 | Redirect to the list with "Prescription #6 was added…" | | Screenshot |
| 4 | Add Prescription: patient `nobody` | "No patient found with username "nobody"." | | Screenshot |
| 5 | Add Prescription: medication ID 99 | "Medication ID 99 does not exist." | | Screenshot |
| 6 | View Prescriptions | All prescriptions, newest first | | Screenshot |
| 7 | Patient History: patient ID 1 | jdoe_demo: Lisinopril (2026-11-05), then Amoxicillin (2026-10-01) | | Screenshot |
| 8 | Patient History: patient ID 4 (a pharmacist) | "No patient found with ID 4." | | Screenshot |
| 9 | View Inventory | 5 medications with their stock levels | | Screenshot |
| 10 | Low Stock: threshold 10 | Albuterol (2), Atorvastatin (8) | | Screenshot |
| 11 | Process Sale: Rx 1, quantity 10 | "Sale completed: 10 unit(s) of Amoxicillin for $4.50." Stock 500 → 490 (−10), Sales rows 3 → 4 (+1). | | Screenshot |
| 12 | Process Sale: Rx 5, quantity 5 | "Sale failed: insufficient stock. Requested 5, available 2…" Stock 2 → 2 and Sales rows unchanged. | | Screenshot |
| 13 | SQL: `UPDATE Inventory SET quantityAvailable = -5 WHERE medicationId = 2;` | Trigger error "Inventory error: quantityAvailable cannot be negative." Stock stays 300. | | Screenshot |

## 8. Challenges

_Write 3–5 sentences in your own words. Ideas: running `DELIMITER` scripts in phpMyAdmin; clearing the extra result sets mysqli returns after `CALL` ("Commands out of sync"); deciding how to price sales; proving a failed sale leaves no partial changes (before/after table); preventing a page refresh from repeating a sale._

## 9. Conclusions

_Write 3–5 sentences in your own words about what you learned about constraints, transactions, views and triggers, and about keeping a PHP app safe with prepared statements and escaping._
