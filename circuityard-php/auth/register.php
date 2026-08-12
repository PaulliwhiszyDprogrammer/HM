<?php
require_once __DIR__ . '/../includes/init.php';

if (isLoggedIn()) {
    redirect(BASE_URL . '/index.php');
}

$errors = [];
$old = ['name' => '', 'email' => '', 'role' => 'buyer', 'phone' => '', 'location' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['name'] = trim($_POST['name'] ?? '');
    $old['email'] = trim($_POST['email'] ?? '');
    $old['role'] = ($_POST['role'] ?? 'buyer') === 'seller' ? 'seller' : 'buyer';
    $old['phone'] = trim($_POST['phone'] ?? '');
    $old['location'] = trim($_POST['location'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($old['name'] === '') $errors[] = 'Please enter your full name.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirmPassword) $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $db = getDb();
        $stmt = $db->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$old['email']]);
        if ($stmt->fetch()) {
            $errors[] = 'An account with this email already exists.';
        }
    }

    if (empty($errors)) {
        $stmt = getDb()->prepare('
            INSERT INTO users (name, email, password_hash, role, phone, location)
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $old['name'],
            $old['email'],
            password_hash($password, PASSWORD_DEFAULT),
            $old['role'],
            $old['phone'] ?: null,
            $old['location'] ?: null,
        ]);

        $_SESSION['user_id'] = (int) getDb()->lastInsertId();
        setFlash('success', 'Welcome to CircuitYard, ' . $old['name'] . '!');
        redirect(BASE_URL . '/index.php');
    }
}

$pageTitle = 'Create account — CircuitYard';
require __DIR__ . '/../includes/header.php';
?>

<div class="container" style="max-width: 460px;">
    <div class="py-5">
        <h1 class="h3 fw-semibold">Create your account</h1>
        <p class="text-muted small">Start buying and selling locally.</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" class="mt-3">
            <div class="mb-3">
                <label class="cy-form-label d-block mb-1">Full name</label>
                <input type="text" name="name" class="form-control" value="<?= e($old['name']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="cy-form-label d-block mb-1">Email</label>
                <input type="email" name="email" class="form-control" value="<?= e($old['email']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="cy-form-label d-block mb-1">Password</label>
                <input type="password" name="password" class="form-control" minlength="6" required>
                <div class="form-text">At least 6 characters.</div>
            </div>
            <div class="mb-3">
                <label class="cy-form-label d-block mb-1">Confirm password</label>
                <input type="password" name="confirm_password" class="form-control" minlength="6" required>
            </div>

            <div class="mb-3">
                <label class="cy-form-label d-block mb-2">I want to</label>
                <div class="btn-group w-100" role="group">
                    <input type="radio" class="btn-check" name="role" id="roleBuyer" value="buyer" <?= $old['role'] === 'buyer' ? 'checked' : '' ?>>
                    <label class="btn cy-btn-outline w-50" for="roleBuyer"><i class="bi bi-bag"></i> Buy items</label>

                    <input type="radio" class="btn-check" name="role" id="roleSeller" value="seller" <?= $old['role'] === 'seller' ? 'checked' : '' ?>>
                    <label class="btn cy-btn-outline w-50" for="roleSeller"><i class="bi bi-shop"></i> Sell items</label>
                </div>
                <div class="form-text">Sellers can post listings; buyers can browse and chat.</div>
            </div>

            <div class="mb-3">
                <label class="cy-form-label d-block mb-1">Phone <span class="text-muted">(shown to buyers if you sell)</span></label>
                <input type="text" name="phone" class="form-control" value="<?= e($old['phone']) ?>" placeholder="+234 8xx xxx xxxx">
            </div>
            <div class="mb-4">
                <label class="cy-form-label d-block mb-1">Location</label>
                <input type="text" name="location" class="form-control" value="<?= e($old['location']) ?>" placeholder="e.g. Ikeja, Lagos">
            </div>

            <button type="submit" class="btn cy-btn-signal w-100 py-2">Create account</button>
        </form>

        <p class="small text-muted mt-4">
            Already have an account? <a href="<?= BASE_URL ?>/auth/login.php" class="fw-semibold" style="color: var(--signal-dark);">Sign in</a>
        </p>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
