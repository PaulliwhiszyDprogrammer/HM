<?php
require_once __DIR__ . '/../includes/init.php';
requireSeller();

$user = currentUser();
$id = (int) ($_POST['id'] ?? 0);

$stmt = getDb()->prepare('SELECT * FROM listings WHERE id = ?');
$stmt->execute([$id]);
$listing = $stmt->fetch();

if (!$listing || (int) $listing['seller_id'] !== (int) $user['id']) {
    setFlash('error', 'You can only manage your own listings.');
    redirect(BASE_URL . '/seller/dashboard.php');
}

$newStatus = $listing['status'] === 'sold' ? 'available' : 'sold';
getDb()->prepare('UPDATE listings SET status = ? WHERE id = ?')->execute([$newStatus, $id]);

setFlash('success', 'Listing marked as ' . $newStatus . '.');
redirect(BASE_URL . '/seller/dashboard.php');
