<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Low Stock | Pharmacy Portal 2.0</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>
    <header>
        <h1>Low Stock</h1>
        <?php include __DIR__ . '/nav.php'; ?>
        <form method="get" action="index.php"><input type="hidden" name="action" value="lowStock">
            <label>Threshold <input type="number" name="threshold" min="0" required
                    value="<?= e($thresholdInput ?? '10') ?>"></label><button
                type="submit">Show</button>
        </form>

        <?php if (is_array($rows ?? null)): ?>
            <h3>Medications with <?= e($threshold) ?> or fewer units in stock</h3>
            <?php if (empty($rows)): ?>
                <p>No medications are at or below <?= e($threshold) ?> units.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr><th>Medication ID</th><th>Medication</th><th>Dosage</th><th>Manufacturer</th><th>Quantity available</th><th>Last updated</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td><?= e($r['medicationId']) ?></td>
                                <td><?= e($r['medicationName']) ?></td>
                                <td><?= e($r['dosage']) ?></td>
                                <td><?= e($r['manufacturer']) ?></td>
                                <td class="low"><?= e($r['quantityAvailable']) ?></td>
                                <td><?= e($r['lastUpdated'] ?? 'no inventory record') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>

</html>
