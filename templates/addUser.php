<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Add User | Pharmacy Portal 2.0</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>
    <header>
        <h1>Add User</h1>
        <?php include __DIR__ . '/nav.php'; ?>
        <?php /* GET shows the form; POST is validated in PharmacyServer::addUser(), then redirects on success. */ ?>
        <form method="post" action="index.php?action=addUser">
            <label>Username <input name="user_name" required maxlength="45"
                    value="<?= e($_POST['user_name'] ?? '') ?>"></label>
            <p></p>
            <label>Contact <input name="contact_info" maxlength="200"
                    value="<?= e($_POST['contact_info'] ?? '') ?>"></label>
            <p></p>
            <?php $selectedType = $_POST['user_type'] ?? 'patient'; ?>
            <label>Role <select name="user_type">
                    <option value="patient" <?= $selectedType === 'patient' ? 'selected' : '' ?>>Patient</option>
                    <option value="pharmacist" <?= $selectedType === 'pharmacist' ? 'selected' : '' ?>>Pharmacist</option>
                </select></label>
            <p></p>
            <button type="submit">Create User</button>
        </form>

        <h3>Existing users</h3>
        <table>
            <thead><tr><th>User ID</th><th>Username</th><th>Contact</th><th>Role</th></tr></thead>
            <tbody>
                <?php foreach (($users ?? []) as $u): ?>
                    <tr>
                        <td><?= e($u['userId']) ?></td>
                        <td><?= e($u['userName']) ?></td>
                        <td><?= e($u['contactInfo']) ?></td>
                        <td><?= e($u['userType']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </main>
</body>

</html>
