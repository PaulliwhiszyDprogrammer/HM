<?php
require_once __DIR__ . '/../includes/init.php';

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Please sign in to send messages.'], 401);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
}

$user = currentUser();
$conversationId = (int) ($_POST['conversation_id'] ?? 0);
$body = trim($_POST['body'] ?? '');

if ($body === '') {
    jsonResponse(['success' => false, 'message' => "Message can't be empty."], 400);
}
if (mb_strlen($body) > 2000) {
    $body = mb_substr($body, 0, 2000);
}

$db = getDb();
$stmt = $db->prepare('SELECT * FROM conversations WHERE id = ?');
$stmt->execute([$conversationId]);
$conversation = $stmt->fetch();

if (!$conversation || ((int) $conversation['buyer_id'] !== (int) $user['id'] && (int) $conversation['seller_id'] !== (int) $user['id'])) {
    jsonResponse(['success' => false, 'message' => "You don't have access to this conversation."], 403);
}

$insert = $db->prepare('INSERT INTO messages (conversation_id, sender_id, body) VALUES (?, ?, ?)');
$insert->execute([$conversationId, $user['id'], $body]);
$messageId = (int) $db->lastInsertId();

$db->prepare('UPDATE conversations SET last_message_at = NOW() WHERE id = ?')->execute([$conversationId]);

$fetch = $db->prepare('SELECT * FROM messages WHERE id = ?');
$fetch->execute([$messageId]);
$message = $fetch->fetch();

jsonResponse(['success' => true, 'message' => $message]);
