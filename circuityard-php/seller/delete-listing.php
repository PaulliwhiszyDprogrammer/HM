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

$images = json_decode($listing['images'], true) ?: [];
foreach ($images as $imagePath) {
    $fullPath = __DIR__ . '/../' . $imagePath;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

getDb()->prepare('DELETE FROM listings WHERE id = ?')->execute([$id]);

setFlash('success', 'Listing deleted.');
redirect(BASE_URL . '/seller/dashboard.php');
