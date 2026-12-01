<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Pharmacy Portal 2.0 | Pharmacy Portal 2.0</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>
    <header>
        <h1>Pharmacy Portal 2.0</h1>
        <?php include __DIR__ . '/nav.php'; ?>
        <p>CIS 344 final project. Manage users, prescriptions, inventory, and sales. All data is fictional.</p>
        <ul>
            <li><a href="index.php?action=addUser">Add User</a>: create a patient or pharmacist</li>
            <li><a href="index.php?action=addPrescription">Add Prescription</a>: prescribe a medication to a patient</li>
            <li><a href="index.php?action=viewPrescription">View Prescriptions</a>: all prescriptions, newest first</li>
            <li><a href="index.php?action=viewInventory">View Inventory</a>: current stock from MedicationInventoryView</li>
            <li><a href="index.php?action=patientHistory">Patient History</a>: one patient's prescriptions</li>
            <li><a href="index.php?action=lowStock">Low Stock</a>: medications at or below a threshold</li>
            <li><a href="index.php?action=processSale">Process Sale</a>: transactional sale via the ProcessSale procedure</li>
        </ul>
    </main>
</body>

</html>
