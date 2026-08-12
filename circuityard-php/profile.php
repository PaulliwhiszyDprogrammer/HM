<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="assets\css\style.css">

</head>
<body>
    <?php
require_once __DIR__ . '/includes/init.php';
requireLogin();

$user = currentUser();
$errors = [];
$saved = false;

$old = ['name' => $user['name'], 'phone' => $user['phone'], 'location' => $user['location']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['name'] = trim($_POST['name'] ?? '');
    $old['phone'] = trim($_POST['phone'] ?? '');
    $old['location'] = trim($_POST['location'] ?? '');

    if ($old['name'] === '') $errors[] = 'Name cannot be empty.';

    if (empty($errors)) {
        $stmt = getDb()->prepare('UPDATE users SET name = ?, phone = ?, location = ? WHERE id = ?');
        $stmt->execute([$old['name'], $old['phone'] ?: null, $old['location'] ?: null, $user['id']]);
        $saved = true;
    }
}

$pageTitle = 'Your profile — CircuitYard';
require __DIR__ . '/includes/header.php';
?>

<div class="container" style="max-width: 420px;">
    <div class="py-4">
        <h1 class="h3 fw-semibold">Your profile</h1>
        <p class="text-muted small"><?= e($user['email']) ?> &middot; <?= e(ucfirst($user['role'])) ?> account</p>

        <?php if ($user['role'] === 'seller'): ?>
            <div class="cy-seller-box mb-4 d-flex align-items-center justify-content-between">
                <span class="small">Seller verification</span>
                <span class="cy-mono text-uppercase small px-2 py-1 rounded" style="background: <?= $user['is_verified'] ? 'var(--signal-light); color: var(--signal-dark);' : 'var(--amber-light); color: var(--amber-dark);' ?>">
                    <?= $user['is_verified'] ? 'Verified' : 'Not verified' ?>
                </span>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if ($saved): ?>
            <div class="alert alert-success">Profile updated.</div>
        <?php endif; ?>

        <form method="post">
            <div class="mb-3">
                <label class="cy-form-label d-block mb-1">Full name</label>
                <input type="text" name="name" class="form-control" value="<?= e($old['name']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="cy-form-label d-block mb-1">Phone</label>
                <input type="text" name="phone" class="form-control" value="<?= e($old['phone']) ?>" placeholder="+234 8xx xxx xxxx">
                <div class="form-text">Shown to buyers if you're a seller.</div>
            </div>
            <div class="mb-4">
                <label class="cy-form-label d-block mb-1">Location</label>
                <input type="text" name="location" class="form-control" value="<?= e($old['location']) ?>">
            </div>
            <button type="submit" class="btn cy-btn-ink w-100 py-2">Save changes</button>
        </form>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

</body>
</html>