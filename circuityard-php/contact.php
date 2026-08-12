<?php
require_once __DIR__ . '/includes/init.php';
$user = currentUser();
$errors = [];
$old = [
    'name' => $user['name'] ?? '',
    'email' => $user['email'] ?? '',
    'subject' => '',
    'message' => '',
];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['name'] = trim($_POST['name'] ?? '');
    $old['email'] = trim($_POST['email'] ?? '');
    $old['subject'] = trim($_POST['subject'] ?? '');
    $old['message'] = trim($_POST['message'] ?? '');
    if ($old['name'] === '') $errors[] = 'Please enter your name.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if ($old['subject'] === '') $errors[] = 'Please add a subject.';
    if ($old['message'] === '') $errors[] = 'Please write a message.';
    if (mb_strlen($old['message']) > 3000) $errors[] = 'Message is too long (max 3000 characters).';
    if (empty($errors)) {
        $stmt = getDb()->prepare('
            INSERT INTO contact_messages (name, email, subject, message, user_id)
            VALUES (?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $old['name'],
            $old['email'],
            $old['subject'],
            $old['message'],
            $user['id'] ?? null,
        ]);
        setFlash('success', "Thanks — we've received your message and will get back to you soon.");
        redirect(BASE_URL . '/contact.php');
    }
}
$pageTitle = 'Contact us — CircuitYard';
require __DIR__ . '/includes/header.php';
?>
<div class="container" style="max-width: 560px;">
    <div class="py-4">
        <h1 class="h3 fw-semibold">Contact us</h1>
        <p class="text-muted small">
            Question about an order, a listing, or something that doesn't look right?
            Send us a message and we'll get back to you.
        </p>
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <form method="post" class="mt-3">
            <div class="row g-3 mb-3">
                <div class="col-sm-6">
                    <label class="cy-form-label d-block mb-1">Your name</label>
                    <input type="text" name="name" class="form-control" value="<?= e($old['name']) ?>" required>
                </div>
                <div class="col-sm-6">
                    <label class="cy-form-label d-block mb-1">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= e($old['email']) ?>" required>
                </div>
            </div>
            <div class="mb-3">
                <label class="cy-form-label d-block mb-1">Subject</label>
                <select name="subject" class="form-select" required>
                    <option value="">Select a topic</option>
                    <?php foreach (['General question', 'Report a problem', 'Account or login issue', 'Partnership / business', 'Other'] as $topic): ?>
                        <option value="<?= e($topic) ?>" <?= $old['subject'] === $topic ? 'selected' : '' ?>><?= e($topic) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-4">
                <label class="cy-form-label d-block mb-1">Message</label>
                <textarea name="message" class="form-control" rows="6" maxlength="3000" required><?= e($old['message']) ?></textarea>
            </div>
            <button type="submit" class="btn cy-btn-signal w-100 py-2">Send message</button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>