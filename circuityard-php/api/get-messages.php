<?php
require_once __DIR__ . '/../includes/init.php';

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Please sign in.'], 401);
}

$user = currentUser();
$conversationId = (int) ($_GET['conversation_id'] ?? 0);
$afterId = (int) ($_GET['after_id'] ?? 0);

$db = getDb();
$stmt = $db->prepare('SELECT * FROM conversations WHERE id = ?');
$stmt->execute([$conversationId]);
$conversation = $stmt->fetch();

if (!$conversation || ((int) $conversation['buyer_id'] !== (int) $user['id'] && (int) $conversation['seller_id'] !== (int) $user['id'])) {
    jsonResponse(['success' => false, 'message' => "You don't have access to this conversation."], 403);
}

$messagesStmt = $db->prepare('SELECT * FROM messages WHERE conversation_id = ? AND id > ? ORDER BY created_at ASC');
$messagesStmt->execute([$conversationId, $afterId]);
$messages = $messagesStmt->fetchAll();

// Mark anything from the other person as read now that we're polling this thread.
$db->prepare("UPDATE messages SET read_at = NOW() WHERE conversation_id = ? AND sender_id != ? AND read_at IS NULL")
   ->execute([$conversationId, $user['id']]);

jsonResponse(['success' => true, 'messages' => $messages]);
