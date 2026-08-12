<?php
require_once __DIR__ . '/../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
}

$listingId = (int) ($_POST['listing_id'] ?? 0);
$reason = trim($_POST['reason'] ?? '');

if (!$listingId || $reason === '') {
    jsonResponse(['success' => false, 'message' => 'Please choose a reason.'], 400);
}

$db = getDb();
$listingCheck = $db->prepare('SELECT id FROM listings WHERE id = ?');
$listingCheck->execute([$listingId]);
if (!$listingCheck->fetch()) {
    jsonResponse(['success' => false, 'message' => 'Listing not found.'], 404);
}

$user = currentUser();
$reporterId = $user ? $user['id'] : null;

$insert = $db->prepare('INSERT INTO reports (listing_id, reporter_id, reason) VALUES (?, ?, ?)');
$insert->execute([$listingId, $reporterId, $reason]);

jsonResponse(['success' => true, 'message' => "Thanks — we've received your report."]);
