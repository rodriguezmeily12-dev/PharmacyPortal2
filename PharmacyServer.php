<?php
/**
 * CIS 344 — Pharmacy Portal 2.0
 * Controller / routing layer. All five student TODO actions are completed.
 * Each action validates input, calls PharmacyDatabase, and includes the
 * matching template from templates/. Templates escape output with e().
 */
require_once __DIR__ . '/PharmacyDatabase.php';

/** Escape any value for safe HTML output. Used for ALL displayed data. */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

class PharmacyPortal
{
    private PharmacyDatabase $db;

    public function __construct()
    {
        $this->db = new PharmacyDatabase();
    }

    public function handleRequest(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start(); // used only for one-time "success" messages after a redirect
        }

        $action = $_GET['action'] ?? 'home';
        try {
            switch ($action) {
                case 'addPrescription':
                    $this->addPrescription();
                    break;
                case 'viewPrescription':
                    $this->viewPrescriptions();
                    break;
                case 'viewInventory':
                    $this->viewInventory();
                    break;
                case 'addUser':
                    $this->addUser();
                    break;
                case 'patientHistory':
                    $this->patientHistory();
                    break;
                case 'lowStock':
                    $this->lowStock();
                    break;
                case 'processSale':
                    $this->processSale();
                    break;
                default:
                    $this->home();
            }
        } catch (PharmacyException $error) {
            // Safe, user-friendly message (no SQL, no credentials).
            http_response_code(500);
            $this->showError($error->getMessage());
        } catch (Throwable $error) {
            // Unexpected problem: log details, show a generic message only.
            http_response_code(500);
            error_log($error->getMessage());
            $this->showError('Unable to complete the request. Please try again or check the application log.');
        }
    }

    /** WORKING EXAMPLE: include the homepage template. */
    private function home(): void
    {
        $flash = $this->takeFlash();
        include __DIR__ . '/templates/home.php';
    }

    /** WORKING EXAMPLE: call a DB method and pass rows to a template. */
    private function viewPrescriptions(): void
    {
        $flash = $this->takeFlash();
        $prescriptions = $this->db->getAllPrescriptions();
        include __DIR__ . '/templates/viewPrescription.php';
    }

    /** PARTIAL EXAMPLE (now complete): validation + routing + DB insert. */
    private function addPrescription(): void
    {
        $patients = $this->db->getPatients();
        $medications = $this->db->getMedications();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            include __DIR__ . '/templates/addPrescription.php';
            return;
        }

        $patientUserName = trim((string) ($_POST['patient_username'] ?? ''));
        $medicationId = filter_var($_POST['medication_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
        $instructions = trim((string) ($_POST['dosage_instructions'] ?? ''));

        if ($patientUserName === '' || $medicationId === false || $medicationId < 1
            || $quantity === false || $quantity < 1) {
            http_response_code(400);
            $error = 'Provide a patient username, valid medication ID, and positive quantity.';
            include __DIR__ . '/templates/addPrescription.php';
            return;
        }

        try {
            $newId = $this->db->addPrescription($patientUserName, $medicationId, $instructions, $quantity);
        } catch (PharmacyException $ex) {
            // e.g. unknown patient or medication: redisplay the form with the reason
            http_response_code(400);
            $error = $ex->getMessage();
            include __DIR__ . '/templates/addPrescription.php';
            return;
        }

        $this->setFlash("Prescription #$newId was added for patient \"$patientUserName\".");
        header('Location: index.php?action=viewPrescription');
        exit;
    }

    /** STUDENT TASK: display MedicationInventoryView rows. */
    private function viewInventory(): void
    {
        $inventory = $this->db->medicationInventory();
        include __DIR__ . '/templates/viewInventory.php';
    }

    /** STUDENT TASK: GET form + POST validation + addUser() + redirect. */
    private function addUser(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $userName = trim((string) ($_POST['user_name'] ?? ''));
            $contactInfo = trim((string) ($_POST['contact_info'] ?? ''));
            $userType = (string) ($_POST['user_type'] ?? '');

            if ($userName === '') {
                $error = 'Username is required.';
            } elseif (!in_array($userType, ['patient', 'pharmacist'], true)) {
                $error = 'Role must be Patient or Pharmacist.';
            } else {
                try {
                    $newId = $this->db->addUser($userName, $contactInfo, $userType);
                    $this->setFlash("User \"$userName\" ($userType) was created with ID $newId.");
                    header('Location: index.php?action=addUser');
                    exit;
                } catch (PharmacyException $ex) {
                    $error = $ex->getMessage(); // e.g. duplicate username
                }
            }
            http_response_code(400);
        }

        $flash = $this->takeFlash();
        $users = $this->db->getUsers();
        include __DIR__ . '/templates/addUser.php';
    }

    /** STUDENT TASK: validate patient ID, call getPatientPrescriptionHistory(), display results. */
    private function patientHistory(): void
    {
        $patients = $this->db->getPatients();
        $patient = null;
        $history = null; // null = no search yet; [] = patient has no prescriptions

        if (isset($_GET['patient_id']) && $_GET['patient_id'] !== '') {
            $patientId = filter_var($_GET['patient_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($patientId === false) {
                http_response_code(400);
                $error = 'Patient ID must be a positive whole number.';
            } else {
                try {
                    $history = $this->db->getPatientPrescriptionHistory($patientId);
                    $patient = $this->db->findPatientById($patientId);
                } catch (PharmacyException $ex) {
                    http_response_code(404);
                    $error = $ex->getMessage();
                }
            }
        }

        include __DIR__ . '/templates/patientHistory.php';
    }

    /** STUDENT TASK: validate threshold, call getLowStockMedications(), display results. */
    private function lowStock(): void
    {
        $thresholdInput = $_GET['threshold'] ?? '10';
        $threshold = filter_var($thresholdInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $rows = null;

        if ($threshold === false) {
            http_response_code(400);
            $error = 'Threshold must be a whole number that is 0 or greater.';
        } else {
            $rows = $this->db->getLowStockMedications($threshold);
        }

        include __DIR__ . '/templates/lowStock.php';
    }

    /** STUDENT TASK: GET form + POST validation; call processSale(); show success/failure. */
    private function processSale(): void
    {
        $check = null; // before/after evidence for the last attempt

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $prescriptionId = filter_var($_POST['prescription_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $quantitySold = filter_var($_POST['quantity_sold'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

            if ($prescriptionId === false || $quantitySold === false) {
                http_response_code(400);
                $error = 'Enter a valid prescription ID and a positive quantity sold.';
            } else {
                // Snapshot BEFORE the sale (to prove what changed or did not change)
                $before = $this->db->getStockForPrescription($prescriptionId);
                $salesBefore = $this->db->countSales();

                try {
                    $this->db->processSale($prescriptionId, $quantitySold);
                    $ok = true;
                    $message = null;
                } catch (PharmacyException $ex) {
                    $ok = false;
                    $message = $ex->getMessage();
                }

                // Snapshot AFTER the attempt
                $after = $this->db->getStockForPrescription($prescriptionId);
                $check = [
                    'ok'             => $ok,
                    'prescriptionId' => $prescriptionId,
                    'quantitySold'   => $quantitySold,
                    'medication'     => $before['medicationName'] ?? '(prescription not found)',
                    'stockBefore'    => $before['quantityAvailable'] ?? null,
                    'stockAfter'     => $after['quantityAvailable'] ?? null,
                    'salesBefore'    => $salesBefore,
                    'salesAfter'     => $this->db->countSales(),
                ];

                if ($ok) {
                    $latest = $this->db->getRecentSales(1)[0] ?? null;
                    $amount = $latest ? number_format((float) $latest['saleAmount'], 2) : '0.00';
                    $check['saleId'] = $latest['saleId'] ?? null;
                    // Post/Redirect/Get: refreshing the page will not sell twice.
                    $this->setFlash("Sale completed: $quantitySold unit(s) of {$check['medication']} for \$$amount.", $check);
                    header('Location: index.php?action=processSale');
                    exit;
                }

                http_response_code(409);
                $error = $message . ' No sale was recorded and inventory was not changed (transaction rolled back).';
            }
        }

        $flash = $this->takeFlash();
        if ($flash && isset($flash['data'])) {
            $check = $flash['data'];
        }
        $prescriptions = $this->db->getAllPrescriptions();
        $inventory = $this->db->medicationInventory();
        $sales = $this->db->getRecentSales(10);
        include __DIR__ . '/templates/processSale.php';
    }

    // ---------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------

    /** Store a one-time success message to show after a redirect. */
    private function setFlash(string $message, ?array $data = null): void
    {
        $_SESSION['flash'] = ['message' => $message, 'data' => $data];
    }

    /** Read and clear the one-time message. */
    private function takeFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }

    /** Minimal error page that never exposes SQL or credentials. */
    private function showError(string $message): void
    {
        $error = $message;
        $pageTitle = 'Something went wrong';
        include __DIR__ . '/templates/error.php';
    }
}

try {
    $portal = new PharmacyPortal();
    $portal->handleRequest();
} catch (Throwable $startupError) {
    // e.g. the database is not reachable: friendly message, details only in the log
    http_response_code(500);
    error_log($startupError->getMessage());
    $error = $startupError instanceof PharmacyException
        ? $startupError->getMessage()
        : 'The application could not start. Please check the application log.';
    include __DIR__ . '/templates/error.php';
}
