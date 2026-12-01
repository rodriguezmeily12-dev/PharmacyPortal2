<?php
/**
 * Shared navigation + message area, included by every template.
 * Shows $flash (one-time success message) and $error if the controller set them.
 */
$currentAction = $_GET['action'] ?? 'home';
$navLinks = [
    'home'             => 'Home',
    'addUser'          => 'Add User',
    'addPrescription'  => 'Add Prescription',
    'viewPrescription' => 'View Prescriptions',
    'patientHistory'   => 'Patient History',
    'viewInventory'    => 'Inventory',
    'lowStock'         => 'Low Stock',
    'processSale'      => 'Process Sale',
];
?>
<nav>
    <?php foreach ($navLinks as $navAction => $navLabel): ?>
        <a href="index.php<?= $navAction === 'home' ? '' : '?action=' . e($navAction) ?>"
           class="<?= $currentAction === $navAction ? 'active' : '' ?>"><?= e($navLabel) ?></a>
    <?php endforeach; ?>
</nav>
</header>
<main>
<?php if (!empty($flash['message'])): ?>
    <div class="msg ok" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="msg err" role="alert"><?= e($error) ?></div>
<?php endif; ?>
