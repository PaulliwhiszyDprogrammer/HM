<?php
require_once __DIR__ . '/../includes/init.php';

if (isLoggedIn()) {
    redirect(BASE_URL . '/index.php');
}

$errors = [];
$oldEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oldEmail = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = getDb()->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$oldEmail]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        $errors[] = 'Incorrect email or password.';
    } else {
        $_SESSION['user_id'] = (int) $user['id'];
        $redirectTo = $_GET['redirect'] ?? (BASE_URL . '/index.php');
        redirect($redirectTo);
    }
}

$pageTitle = 'Sign in — CircuitYard';
require __DIR__ . '/../includes/header.php';
?>

<div class="container" style="max-width: 400px;">
    <div class="py-5">
        <h1 class="h3 fw-semibold">Welcome back</h1>
        <p class="text-muted small">Sign in to manage your listings.</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?>
                    <div><?= e($error) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" class="mt-3">
            <div class="mb-3">
                <label class="cy-form-label d-block mb-1">Email</label>
                <input type="email" name="email" class="form-control" value="<?= e($oldEmail) ?>" required autofocus>
            </div>
            <div class="mb-4">
                <label class="cy-form-label d-block mb-1">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn cy-btn-ink w-100 py-2">Sign in</button>
        </form>

        <p class="small text-muted mt-4">
            New to CircuitYard? <a href="<?= BASE_URL ?>/auth/register.php" class="fw-semibold" style="color: var(--signal-dark);">Create an account</a>
        </p>

        <div class="alert alert-warning mt-4 small">
            <strong class="cy-mono text-uppercase" style="font-size: 0.7rem;">Demo login</strong><br>
            amaka@example.com / password123 (seller)<br>
            tunde@example.com / password123 (buyer)
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
