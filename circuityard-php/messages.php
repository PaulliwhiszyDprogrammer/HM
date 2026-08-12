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

$stmt = getDb()->prepare("
    SELECT
        c.*,
        l.title AS listing_title,
        bu.name AS buyer_name,
        su.name AS seller_name,
        (SELECT body FROM messages m WHERE m.conversation_id = c.id ORDER BY m.created_at DESC LIMIT 1) AS last_message,
        (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.sender_id != ? AND m.read_at IS NULL) AS unread_count
    FROM conversations c
    LEFT JOIN listings l ON l.id = c.listing_id
    JOIN users bu ON bu.id = c.buyer_id
    JOIN users su ON su.id = c.seller_id
    WHERE c.buyer_id = ? OR c.seller_id = ?
    ORDER BY COALESCE(c.last_message_at, c.created_at) DESC
");
$stmt->execute([$user['id'], $user['id'], $user['id']]);
$conversations = $stmt->fetchAll();

$pageTitle = 'Messages — CircuitYard';
require __DIR__ . '/includes/header.php';
?>

<div class="container py-4" style="max-width: 700px;">
    <h1 class="h3 fw-semibold">Messages</h1>
    <p class="text-muted small mb-4">Conversations with buyers and sellers.</p>

    <?php if (empty($conversations)): ?>
        <div class="cy-empty-state">
            <p class="h6 mb-1">No conversations yet.</p>
            <p class="text-muted small mb-0">Message a seller from a listing page to start one.</p>
        </div>
    <?php else: ?>
        <div class="d-flex flex-column gap-2">
            <?php foreach ($conversations as $c):
                $otherIsBuyer = (int) $c['buyer_id'] === (int) $user['id'];
                $otherName = $otherIsBuyer ? $c['seller_name'] : $c['buyer_name'];
            ?>
                <a href="<?= BASE_URL ?>/chat.php?conversation_id=<?= $c['id'] ?>" class="cy-conversation-row p-3 d-flex align-items-center gap-3 text-decoration-none text-dark">
                    <div class="cy-avatar-btn flex-shrink-0"><?= e(strtoupper(substr($otherName, 0, 1))) ?></div>
                    <div class="flex-grow-1" style="min-width: 0;">
                        <div class="d-flex align-items-center gap-2">
                            <span class="fw-medium"><?= e($otherName) ?></span>
                            <?php if ($c['listing_title']): ?>
                                <span class="text-muted small text-truncate">&middot; <?= e($c['listing_title']) ?></span>
                            <?php endif; ?>
                        </div>
                        <p class="text-muted small mb-0 text-truncate"><?= e($c['last_message'] ?: 'No messages yet') ?></p>
                    </div>
                    <?php if ($c['unread_count'] > 0): ?>
                        <span class="badge rounded-pill" style="background: var(--signal);"><?= $c['unread_count'] ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

</body>
</html>