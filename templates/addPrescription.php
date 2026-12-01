<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Add Prescription | Pharmacy Portal 2.0</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>
    <header>
        <h1>Add Prescription</h1>
        <?php include __DIR__ . '/nav.php'; ?>
        <form method="post" action="index.php?action=addPrescription">
            <label>Patient username <input name="patient_username" required maxlength="45" list="patientList"
                    value="<?= e($_POST['patient_username'] ?? '') ?>"></label>
            <datalist id="patientList">
                <?php foreach (($patients ?? []) as $pt): ?>
                    <option value="<?= e($pt['userName']) ?>"></option>
                <?php endforeach; ?>
            </datalist>
            <p></p>
            <label>Medication ID <input type="number" name="medication_id" min="1" required
                    value="<?= e($_POST['medication_id'] ?? '') ?>"></label>
            <p></p>
            <label>Dosage instructions <textarea name="dosage_instructions" maxlength="200"><?= e($_POST['dosage_instructions'] ?? '') ?></textarea></label>
            <p></p>
            <label>Quantity <input type="number" name="quantity" min="1" required
                    value="<?= e($_POST['quantity'] ?? '') ?>"></label>
            <p></p>
            <button type="submit">Add Prescription</button>
        </form>
        <p class="muted">Adding a prescription does not change inventory. Stock is deducted only when a sale is processed.</p>

        <details open>
            <summary>Reference: patients and medications</summary>
            <h3>Patients</h3>
            <table>
                <thead><tr><th>Patient ID</th><th>Username</th></tr></thead>
                <tbody>
                    <?php foreach (($patients ?? []) as $pt): ?>
                        <tr><td><?= e($pt['userId']) ?></td><td><?= e($pt['userName']) ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <h3>Medications</h3>
            <table>
                <thead><tr><th>Medication ID</th><th>Name</th><th>Dosage</th><th>Unit price</th></tr></thead>
                <tbody>
                    <?php foreach (($medications ?? []) as $m): ?>
                        <tr>
                            <td><?= e($m['medicationId']) ?></td>
                            <td><?= e($m['medicationName']) ?></td>
                            <td><?= e($m['dosage']) ?></td>
                            <td>$<?= e(number_format((float) $m['unitPrice'], 2)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </details>
    </main>
</body>

</html>
