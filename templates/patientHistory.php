<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Patient History | Pharmacy Portal 2.0</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>
    <header>
        <h1>Patient History</h1>
        <?php include __DIR__ . '/nav.php'; ?>
        <form method="get" action="index.php"><input type="hidden" name="action" value="patientHistory">
            <label>Patient ID <input type="number" name="patient_id" min="1" required
                    value="<?= e($_GET['patient_id'] ?? '') ?>"></label><button
                type="submit">Search</button>
        </form>

        <?php if (is_array($history ?? null)): ?>
            <h3>Prescription history for <?= e($patient['userName'] ?? '') ?> (ID <?= e($patient['userId'] ?? '') ?>), newest first</h3>
            <?php if (empty($history)): ?>
                <p>This patient has no prescriptions yet.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr><th>Rx ID</th><th>Medication</th><th>Dosage</th><th>Prescribed</th><th>Instructions</th><th>Quantity</th><th>Refills</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($history as $h): ?>
                            <tr>
                                <td><?= e($h['prescriptionId']) ?></td>
                                <td><?= e($h['medicationName']) ?></td>
                                <td><?= e($h['dosage']) ?></td>
                                <td><?= e($h['prescribedDate']) ?></td>
                                <td><?= e($h['dosageInstructions']) ?></td>
                                <td><?= e($h['quantity']) ?></td>
                                <td><?= e($h['refillCount']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        <?php endif; ?>

        <h3>Patients</h3>
        <table>
            <thead><tr><th>Patient ID</th><th>Username</th><th></th></tr></thead>
            <tbody>
                <?php foreach (($patients ?? []) as $pt): ?>
                    <tr>
                        <td><?= e($pt['userId']) ?></td>
                        <td><?= e($pt['userName']) ?></td>
                        <td><a href="index.php?action=patientHistory&amp;patient_id=<?= e($pt['userId']) ?>">View history</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </main>
</body>

</html>
