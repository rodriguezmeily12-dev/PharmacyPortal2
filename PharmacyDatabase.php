<?php
/**
 * CIS 344 — Pharmacy Portal 2.0
 * Database access layer. All six student TODO methods are completed below.
 * Expected tables: Users, Medications, Prescriptions, Inventory, Sales.
 * Expected view: MedicationInventoryView.
 * Uses the schema from the project handout; no real patient information.
 */

/**
 * An error whose message is safe to show to the user (validation problems,
 * business-rule failures). Raw database errors are logged, never shown.
 */
class PharmacyException extends RuntimeException
{
}

class PharmacyDatabase
{
    private mysqli $connection;

    public function __construct()
    {
        // Set these environment variables, or replace the defaults locally.
        // Never commit real credentials to a public repository.
        $host = getenv('PHARMACY_DB_HOST') ?: 'localhost';
        $port = (int) (getenv('PHARMACY_DB_PORT') ?: 3306);
        $name = getenv('PHARMACY_DB_NAME') ?: 'pharmacy_portal_db';
        $user = getenv('PHARMACY_DB_USER') ?: 'root';
        $password = getenv('PHARMACY_DB_PASSWORD') ?: '';

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            $this->connection = new mysqli($host, $user, $password, $name, $port);
            $this->connection->set_charset('utf8mb4');
        } catch (mysqli_sql_exception $e) {
            // Log the real reason; never echo host/user/password to the browser.
            error_log('PharmacyPortal DB connection failed: ' . $e->getMessage());
            throw new PharmacyException(
                'Could not connect to the database. Make sure MySQL is running in XAMPP '
                . 'and that pharmacy_portal_db has been created.'
            );
        }
    }

    /** WORKING EXAMPLE: retrieve prescriptions and medication names with a JOIN. */
    public function getAllPrescriptions(): array
    {
        $sql = 'SELECT p.prescriptionId, p.userId, p.medicationId,
                       m.medicationName, p.prescribedDate,
                       p.dosageInstructions, p.quantity, p.refillCount
                FROM Prescriptions AS p
                INNER JOIN Medications AS m ON m.medicationId = p.medicationId
                ORDER BY p.prescribedDate DESC';
        return $this->connection->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    /** WORKING EXAMPLE: look up a patient safely using a prepared statement. */
    public function findPatientByUsername(string $userName): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT userId, userName, contactInfo, userType
             FROM Users WHERE userName = ? AND userType = 'patient'"
        );
        $stmt->bind_param('s', $userName);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    /** STUDENT TASK 1: complete prescription creation. */
    public function addPrescription(
        string $patientUserName,
        int $medicationId,
        string $dosageInstructions,
        int $quantity
    ): int {
        $patientUserName = trim($patientUserName);
        $dosageInstructions = trim($dosageInstructions);

        // Validate positive quantity and valid medication ID.
        if ($quantity < 1) {
            throw new PharmacyException('Quantity must be a positive whole number.');
        }
        if ($medicationId < 1) {
            throw new PharmacyException('Medication ID must be a positive whole number.');
        }
        if ($patientUserName === '') {
            throw new PharmacyException('Patient username is required.');
        }
        if (strlen($dosageInstructions) > 255) {
            throw new PharmacyException('Dosage instructions must be 255 characters or fewer.');
        }

        try {
            // Use findPatientByUsername() to locate an existing patient.
            $patient = $this->findPatientByUsername($patientUserName);
            if ($patient === null) {
                throw new PharmacyException("No patient found with username \"$patientUserName\".");
            }

            // Check that the medication exists.
            if ($this->findMedicationById($medicationId) === null) {
                throw new PharmacyException("Medication ID $medicationId does not exist.");
            }

            // Insert using a prepared statement, with prescribedDate = NOW().
            // Inventory is NOT changed here; stock only moves when a sale is processed.
            $userId = (int) $patient['userId'];
            $stmt = $this->connection->prepare(
                'INSERT INTO Prescriptions
                     (userId, medicationId, prescribedDate, dosageInstructions, quantity, refillCount)
                 VALUES (?, ?, NOW(), ?, ?, 0)'
            );
            $stmt->bind_param('iisi', $userId, $medicationId, $dosageInstructions, $quantity);
            $stmt->execute();
            $newId = (int) $this->connection->insert_id;
            $stmt->close();

            // Return the new prescriptionId.
            return $newId;
        } catch (mysqli_sql_exception $e) {
            $this->logAndFail($e, 'The prescription could not be saved. Please check the values and try again.');
        }
    }

    /** STUDENT TASK 2: add a user, validating the user type and duplicates. */
    public function addUser(string $userName, string $contactInfo, string $userType): int
    {
        $userName = trim($userName);
        $contactInfo = trim($contactInfo);
        $userType = strtolower(trim($userType));

        // Allow only 'patient' or 'pharmacist'.
        if (!in_array($userType, ['patient', 'pharmacist'], true)) {
            throw new PharmacyException('User type must be either patient or pharmacist.');
        }
        // Reject blank usernames (and anything that will not fit the column).
        if ($userName === '') {
            throw new PharmacyException('Username is required.');
        }
        if (!preg_match('/^[A-Za-z0-9_.-]{3,45}$/', $userName)) {
            throw new PharmacyException(
                'Username must be 3–45 characters using letters, numbers, dot, dash or underscore.'
            );
        }
        if (strlen($contactInfo) > 200) {
            throw new PharmacyException('Contact info must be 200 characters or fewer.');
        }

        try {
            // Handle duplicate usernames before inserting.
            $stmt = $this->connection->prepare('SELECT userId FROM Users WHERE userName = ?');
            $stmt->bind_param('s', $userName);
            $stmt->execute();
            $exists = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($exists) {
                throw new PharmacyException("The username \"$userName\" is already taken.");
            }

            // Prepared INSERT; return the new userId.
            $contact = $contactInfo === '' ? null : $contactInfo;
            $stmt = $this->connection->prepare(
                'INSERT INTO Users (userName, contactInfo, userType) VALUES (?, ?, ?)'
            );
            $stmt->bind_param('sss', $userName, $contact, $userType);
            $stmt->execute();
            $newId = (int) $this->connection->insert_id;
            $stmt->close();
            return $newId;
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) { // UNIQUE key backup check (two inserts at once)
                throw new PharmacyException("The username \"$userName\" is already taken.");
            }
            $this->logAndFail($e, 'The user could not be saved.');
        }
    }

    /** STUDENT TASK 3: query the required database view. */
    public function medicationInventory(): array
    {
        try {
            $sql = 'SELECT medicationId, medicationName, dosage, manufacturer, quantityAvailable
                    FROM MedicationInventoryView
                    ORDER BY medicationName, dosage';
            return $this->connection->query($sql)->fetch_all(MYSQLI_ASSOC);
        } catch (mysqli_sql_exception $e) {
            $this->logAndFail($e, 'Could not load the medication inventory.');
        }
    }

    /** STUDENT TASK 4: patient-specific prescription history using JOINs. */
    public function getPatientPrescriptionHistory(int $patientId): array
    {
        if ($patientId < 1) {
            throw new PharmacyException('Patient ID must be a positive whole number.');
        }

        try {
            if ($this->findPatientById($patientId) === null) {
                throw new PharmacyException("No patient found with ID $patientId.");
            }

            $stmt = $this->connection->prepare(
                "SELECT p.prescriptionId, u.userId, u.userName,
                        m.medicationId, m.medicationName, m.dosage,
                        p.prescribedDate, p.dosageInstructions, p.quantity, p.refillCount
                 FROM Prescriptions AS p
                 INNER JOIN Users AS u       ON u.userId = p.userId
                 INNER JOIN Medications AS m ON m.medicationId = p.medicationId
                 WHERE p.userId = ? AND u.userType = 'patient'
                 ORDER BY p.prescribedDate DESC, p.prescriptionId DESC"
            );
            $stmt->bind_param('i', $patientId);
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            return $rows;
        } catch (mysqli_sql_exception $e) {
            $this->logAndFail($e, 'Could not load the prescription history.');
        }
    }

    /** STUDENT TASK 5: low-stock report with a configurable threshold. */
    public function getLowStockMedications(int $threshold): array
    {
        // Validate threshold >= 0.
        if ($threshold < 0) {
            throw new PharmacyException('Threshold must be 0 or greater.');
        }

        try {
            // Join Medications with Inventory; "low stock" = at or below the threshold.
            // LEFT JOIN so a medication with no inventory row counts as 0 in stock.
            $stmt = $this->connection->prepare(
                'SELECT m.medicationId, m.medicationName, m.dosage, m.manufacturer,
                        COALESCE(i.quantityAvailable, 0) AS quantityAvailable,
                        i.lastUpdated
                 FROM Medications AS m
                 LEFT JOIN Inventory AS i ON i.medicationId = m.medicationId
                 WHERE COALESCE(i.quantityAvailable, 0) <= ?
                 ORDER BY quantityAvailable ASC, m.medicationName'
            );
            $stmt->bind_param('i', $threshold);
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            return $rows;
        } catch (mysqli_sql_exception $e) {
            $this->logAndFail($e, 'Could not load the low-stock report.');
        }
    }

    /** STUDENT TASK 6: call a transactional MySQL ProcessSale procedure. */
    public function processSale(int $prescriptionId, int $quantitySold): void
    {
        // Validate inputs.
        if ($prescriptionId < 1) {
            throw new PharmacyException('Prescription ID must be a positive whole number.');
        }
        if ($quantitySold < 1) {
            throw new PharmacyException('Quantity sold must be a positive whole number.');
        }

        try {
            // ProcessSale records the sale and decrements inventory in ONE
            // transaction; on any failure it rolls back and raises an error.
            $stmt = $this->connection->prepare('CALL ProcessSale(?, ?)');
            $stmt->bind_param('ii', $prescriptionId, $quantitySold);
            $stmt->execute();
            // A CALL returns extra result sets; drain them so the connection
            // can run more queries (avoids "Commands out of sync").
            do {
                $result = $stmt->get_result();
                if ($result instanceof mysqli_result) {
                    $result->free();
                }
            } while ($stmt->more_results() && $stmt->next_result());
            $stmt->close();
        } catch (mysqli_sql_exception $e) {
            // 1644 = SIGNAL SQLSTATE '45000' raised by our procedure/trigger.
            // Those messages were written to be user-friendly, so pass them on.
            if ($e->getCode() === 1644) {
                throw new PharmacyException($e->getMessage());
            }
            $this->logAndFail($e, 'The sale could not be processed. No changes were made.');
        }
    }

    // =====================================================================
    // Additional helper methods (used by the controller and templates)
    // =====================================================================

    /** Look up a medication by ID (prepared statement). */
    public function findMedicationById(int $medicationId): ?array
    {
        $stmt = $this->connection->prepare(
            'SELECT medicationId, medicationName, dosage, manufacturer, unitPrice
             FROM Medications WHERE medicationId = ?'
        );
        $stmt->bind_param('i', $medicationId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    /** Look up a patient by ID (prepared statement). */
    public function findPatientById(int $patientId): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT userId, userName, contactInfo, userType
             FROM Users WHERE userId = ? AND userType = 'patient'"
        );
        $stmt->bind_param('i', $patientId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    /** All patients (for reference lists on the forms). */
    public function getPatients(): array
    {
        return $this->safeQuery(
            "SELECT userId, userName FROM Users WHERE userType = 'patient' ORDER BY userId",
            'Could not load patients.'
        );
    }

    /** All users (shown on the Add User page). */
    public function getUsers(): array
    {
        return $this->safeQuery(
            'SELECT userId, userName, contactInfo, userType FROM Users ORDER BY userId',
            'Could not load users.'
        );
    }

    /** All medications with price (reference list on the forms). */
    public function getMedications(): array
    {
        return $this->safeQuery(
            'SELECT medicationId, medicationName, dosage, unitPrice FROM Medications ORDER BY medicationId',
            'Could not load medications.'
        );
    }

    /** Number of rows in Sales (to prove a sale did / did not add a row). */
    public function countSales(): int
    {
        $rows = $this->safeQuery('SELECT COUNT(*) AS total FROM Sales', 'Could not count sales.');
        return (int) $rows[0]['total'];
    }

    /** Medication + current stock for a prescription, or null if the prescription does not exist. */
    public function getStockForPrescription(int $prescriptionId): ?array
    {
        try {
            $stmt = $this->connection->prepare(
                'SELECT p.prescriptionId, m.medicationId, m.medicationName, m.unitPrice,
                        COALESCE(i.quantityAvailable, 0) AS quantityAvailable
                 FROM Prescriptions AS p
                 INNER JOIN Medications AS m ON m.medicationId = p.medicationId
                 LEFT JOIN Inventory AS i    ON i.medicationId = m.medicationId
                 WHERE p.prescriptionId = ?'
            );
            $stmt->bind_param('i', $prescriptionId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            return $row ?: null;
        } catch (mysqli_sql_exception $e) {
            $this->logAndFail($e, 'Could not read current stock.');
        }
    }

    /** Most recent sales with patient and medication names. */
    public function getRecentSales(int $limit = 10): array
    {
        $limit = max(1, min(100, $limit));
        try {
            $stmt = $this->connection->prepare(
                'SELECT s.saleId, s.prescriptionId, u.userName, m.medicationName,
                        s.saleDate, s.quantitySold, s.saleAmount
                 FROM Sales AS s
                 INNER JOIN Prescriptions AS p ON p.prescriptionId = s.prescriptionId
                 INNER JOIN Users AS u         ON u.userId = p.userId
                 INNER JOIN Medications AS m   ON m.medicationId = p.medicationId
                 ORDER BY s.saleId DESC
                 LIMIT ?'
            );
            $stmt->bind_param('i', $limit);
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            return $rows;
        } catch (mysqli_sql_exception $e) {
            $this->logAndFail($e, 'Could not load recent sales.');
        }
    }

    /** Run a fixed (no user input) query, converting DB errors to a safe message. */
    private function safeQuery(string $sql, string $userMessage): array
    {
        try {
            return $this->connection->query($sql)->fetch_all(MYSQLI_ASSOC);
        } catch (mysqli_sql_exception $e) {
            $this->logAndFail($e, $userMessage);
        }
    }

    /** Log the real database error server-side and throw a safe message instead. */
    private function logAndFail(mysqli_sql_exception $e, string $userMessage): void
    {
        // Always throws (return type kept as void for PHP 8.0 compatibility).
        error_log('PharmacyPortal DB error [' . $e->getCode() . ']: ' . $e->getMessage());
        throw new PharmacyException($userMessage);
    }
}
