<?php
require_once __DIR__ . '/includes/init.php';
requireLogin();

$user = currentUser();
$db = getDb();

$conversationId = (int) ($_GET['conversation_id'] ?? 0);

if (!$conversationId) {
    // Starting fresh from a listing page: find or create the conversation.
    $listingId = (int) ($_GET['listing_id'] ?? 0) ?: null;
    $sellerId = (int) ($_GET['seller_id'] ?? 0);

    if (!$sellerId || $sellerId === (int) $user['id']) {
        setFlash('error', 'Unable to start that conversation.');
        redirect(BASE_URL . '/index.php');
    }

    $sellerCheck = $db->prepare('SELECT id FROM users WHERE id = ?');
    $sellerCheck->execute([$sellerId]);
    if (!$sellerCheck->fetch()) {
        setFlash('error', 'That seller could not be found.');
        redirect(BASE_URL . '/index.php');
    }

    $find = $db->prepare('SELECT id FROM conversations WHERE buyer_id = ? AND seller_id = ? AND listing_id <=> ?');
    $find->execute([$user['id'], $sellerId, $listingId]);
    $existing = $find->fetch();

    if ($existing) {
        $conversationId = (int) $existing['id'];
    } else {
        $insert = $db->prepare('INSERT INTO conversations (listing_id, buyer_id, seller_id) VALUES (?, ?, ?)');
        $insert->execute([$listingId, $user['id'], $sellerId]);
        $conversationId = (int) $db->lastInsertId();
    }

    redirect(BASE_URL . '/chat.php?conversation_id=' . $conversationId);
}

$stmt = $db->prepare('
    SELECT c.*, l.title AS listing_title
    FROM conversations c
    LEFT JOIN listings l ON l.id = c.listing_id
    WHERE c.id = ?
');
$stmt->execute([$conversationId]);
$conversation = $stmt->fetch();

if (!$conversation || ((int) $conversation['buyer_id'] !== (int) $user['id'] && (int) $conversation['seller_id'] !== (int) $user['id'])) {
    setFlash('error', "You don't have access to that conversation.");
    redirect(BASE_URL . '/messages.php');
}

$otherUserId = (int) $conversation['buyer_id'] === (int) $user['id'] ? $conversation['seller_id'] : $conversation['buyer_id'];
$otherUserStmt = $db->prepare('SELECT id, name FROM users WHERE id = ?');
$otherUserStmt->execute([$otherUserId]);
$otherUser = $otherUserStmt->fetch();

// Mark incoming messages as read.
$db->prepare("UPDATE messages SET read_at = NOW() WHERE conversation_id = ? AND sender_id != ? AND read_at IS NULL")
   ->execute([$conversationId, $user['id']]);

$messagesStmt = $db->prepare('SELECT * FROM messages WHERE conversation_id = ? ORDER BY created_at ASC');
$messagesStmt->execute([$conversationId]);
$messages = $messagesStmt->fetchAll();

$pageTitle = 'Chat with ' . e($otherUser['name']) . ' — CircuitYard';
require __DIR__ . '/includes/header.php';
?>

<div class="container py-3" style="max-width: 640px;">
    <div class="d-flex align-items-center gap-3 pb-3 border-bottom" style="border-color: var(--line) !important;">
        <a href="<?= BASE_URL ?>/messages.php" class="text-muted"><i class="bi bi-arrow-left"></i></a>
        <div class="cy-avatar-btn"><?= e(strtoupper(substr($otherUser['name'], 0, 1))) ?></div>
        <div>
            <p class="fw-medium mb-0"><?= e($otherUser['name']) ?></p>
            <?php if ($conversation['listing_title']): ?>
                <a href="<?= BASE_URL ?>/listing.php?id=<?= $conversation['listing_id'] ?>" class="small text-decoration-none" style="color: var(--signal-dark);">
                    <?= e($conversation['listing_title']) ?>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="cy-chat-window" id="chatWindow" data-conversation-id="<?= $conversationId ?>" data-user-id="<?= $user['id'] ?>">
        <?php if (empty($messages)): ?>
            <p class="text-center text-muted small mt-4" id="emptyState">
                Say hello — ask about condition, price, or arrange a time to meet.
            </p>
        <?php endif; ?>
        <?php foreach ($messages as $m): ?>
            <div class="cy-msg-row <?= (int) $m['sender_id'] === (int) $user['id'] ? 'mine' : 'theirs' ?>" data-id="<?= $m['id'] ?>">
                <div class="cy-msg-bubble">
                    <div><?= nl2br(e($m['body'])) ?></div>
                    <div class="cy-msg-time"><?= date('g:i A', strtotime($m['created_at'])) ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <form id="chatForm" class="d-flex gap-2 pt-2 border-top" style="border-color: var(--line) !important;">
        <input type="text" id="chatInput" class="form-control" placeholder="Type a message…" autocomplete="off" required>
        <button type="submit" class="btn cy-btn-signal">Send</button>
    </form>
</div>

<?php $extraScripts = ['assets/js/chat.js']; require __DIR__ . '/includes/footer.php'; ?>
