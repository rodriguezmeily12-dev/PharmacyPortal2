<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Medication Inventory | Pharmacy Portal 2.0</title>
        <link rel="stylesheet" href="assets/style.css">
    </head>
<body>
    <header><h1>Medication Inventory</h1>
        <?php include __DIR__ . '/nav.php'; ?>
    <?php /* Controller passes $inventory rows from medicationInventory() (MedicationInventoryView). */ ?>
        <p class="muted">Source: <code>MedicationInventoryView</code>. Rows with 10 or fewer units are highlighted.</p>
        <?php if (empty($inventory)): ?>
            <p>No medications found.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr><th>Medication ID</th><th>Medication</th><th>Dosage</th><th>Manufacturer</th><th>Quantity available</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($inventory as $row): ?>
                        <tr>
                            <td><?= e($row['medicationId']) ?></td>
                            <td><?= e($row['medicationName']) ?></td>
                            <td><?= e($row['dosage']) ?></td>
                            <td><?= e($row['manufacturer']) ?></td>
                            <td class="<?= (int) $row['quantityAvailable'] <= 10 ? 'low' : '' ?>"><?= e($row['quantityAvailable']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>
</body>
</html>
