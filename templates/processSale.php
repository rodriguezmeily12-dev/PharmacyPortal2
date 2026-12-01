<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Process Sale | Pharmacy Portal 2.0</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>
    <header>
        <h1>Process Sale</h1>
        <?php include __DIR__ . '/nav.php'; ?>
        <p class="muted">Calls the <code>ProcessSale</code> stored procedure. The Sales insert and the inventory
            deduction run in one transaction: both happen or neither does. Sale amount = quantity sold &times; medication unit price.</p>

        <?php if (!empty($check)): ?>
            <h3>Verification for the last attempt: <?= $check['ok'] ? 'SUCCESS' : 'FAILED (rolled back)' ?></h3>
            <table>
                <thead><tr><th></th><th>Before</th><th>After</th><th>Change</th></tr></thead>
                <tbody>
                    <tr>
                        <td>Stock of <?= e($check['medication']) ?> (Rx #<?= e($check['prescriptionId']) ?>)</td>
                        <td><?= e($check['stockBefore'] ?? 'n/a') ?></td>
                        <td><?= e($check['stockAfter'] ?? 'n/a') ?></td>
                        <td><?= ($check['stockBefore'] === null) ? 'n/a' : e((int) $check['stockAfter'] - (int) $check['stockBefore']) ?></td>
                    </tr>
                    <tr>
                        <td>Rows in Sales</td>
                        <td><?= e($check['salesBefore']) ?></td>
                        <td><?= e($check['salesAfter']) ?></td>
                        <td><?= e($check['salesAfter'] - $check['salesBefore']) ?></td>
                    </tr>
                </tbody>
            </table>
        <?php endif; ?>

        <form method="post" action="index.php?action=processSale">
            <label>Prescription ID <input type="number" name="prescription_id" min="1" required
                    value="<?= e($_POST['prescription_id'] ?? '') ?>"></label>
            <p></p>
            <label>Quantity sold <input type="number" name="quantity_sold" min="1" required
                    value="<?= e($_POST['quantity_sold'] ?? '') ?>"></label>
            <p></p>
            <button type="submit">Process Sale</button>
        </form>

        <h3>Current stock</h3>
        <table>
            <thead><tr><th>Medication ID</th><th>Medication</th><th>Dosage</th><th>Quantity available</th></tr></thead>
            <tbody>
                <?php foreach (($inventory ?? []) as $row): ?>
                    <tr>
                        <td><?= e($row['medicationId']) ?></td>
                        <td><?= e($row['medicationName']) ?></td>
                        <td><?= e($row['dosage']) ?></td>
                        <td class="<?= (int) $row['quantityAvailable'] <= 10 ? 'low' : '' ?>"><?= e($row['quantityAvailable']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <h3>Prescriptions</h3>
        <table>
            <thead><tr><th>Rx ID</th><th>Patient ID</th><th>Medication</th><th>Quantity prescribed</th></tr></thead>
            <tbody>
                <?php foreach (($prescriptions ?? []) as $p): ?>
                    <tr>
                        <td><?= e($p['prescriptionId']) ?></td>
                        <td><?= e($p['userId']) ?></td>
                        <td><?= e($p['medicationName']) ?></td>
                        <td><?= e($p['quantity']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <h3>Recent sales</h3>
        <?php if (empty($sales)): ?>
            <p>No sales yet.</p>
        <?php else: ?>
            <table>
                <thead><tr><th>Sale ID</th><th>Rx ID</th><th>Patient</th><th>Medication</th><th>Date</th><th>Qty</th><th>Amount</th></tr></thead>
                <tbody>
                    <?php foreach ($sales as $s): ?>
                        <tr>
                            <td><?= e($s['saleId']) ?></td>
                            <td><?= e($s['prescriptionId']) ?></td>
                            <td><?= e($s['userName']) ?></td>
                            <td><?= e($s['medicationName']) ?></td>
                            <td><?= e($s['saleDate']) ?></td>
                            <td><?= e($s['quantitySold']) ?></td>
                            <td>$<?= e(number_format((float) $s['saleAmount'], 2)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>
</body>

</html>
