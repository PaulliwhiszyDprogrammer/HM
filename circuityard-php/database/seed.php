<?php
// Run this once after importing schema.sql:
//   php database/seed.php
// (from the project root, or from database/ - both work)
require_once __DIR__ . '/../config/database.php';

$db = getDb();

$existing = $db->query('SELECT COUNT(*) AS c FROM users')->fetch();
if ($existing['c'] > 0) {
    echo "Database already has data — skipping seed.\n";
    exit;
}

$passwordHash = password_hash('password123', PASSWORD_DEFAULT);

$insertUser = $db->prepare('
    INSERT INTO users (name, email, password_hash, role, phone, location, is_verified)
    VALUES (?, ?, ?, ?, ?, ?, ?)
');

$insertUser->execute(['Amaka Obi', 'amaka@example.com', $passwordHash, 'seller', '+234 801 234 5678', 'Ikeja, Lagos', 1]);
$sellerId = (int) $db->lastInsertId();

$insertUser->execute(['Tunde Bakare', 'tunde@example.com', $passwordHash, 'buyer', '+234 802 345 6789', 'Yaba, Lagos', 0]);

$insertListing = $db->prepare('
    INSERT INTO listings (seller_id, title, price, category, condition_type, brand, description, location, images, is_featured)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
');

$listings = [
    ['iPhone 12, 128GB', 185000, 'Phones', 'Used', 'Apple', 'Clean UK-used iPhone 12. Battery health 91%. No cracks, screen protector on since day one. Comes with charger.', 'Ikeja, Lagos', 1],
    ['HP EliteBook 840 G5', 210000, 'Laptops', 'Used', 'HP', 'Core i5, 8GB RAM, 256GB SSD. Fast, great for office work and browsing. Minor scuff on lid.', 'Yaba, Lagos', 0],
    ['LG 1.5HP Split Unit AC', 240000, 'Home Appliances', 'Used', 'LG', 'Barely used LG split AC, cools fast. Selling because we are relocating. Buyer arranges pickup.', 'Lekki, Lagos', 0],
    ['Original Dell 65W Type-C Charger', 12000, 'Accessories', 'Used', 'Dell', 'Genuine Dell charger, works with most Type-C Dell laptops. Barely used.', 'Ikeja, Lagos', 0],
];

foreach ($listings as $l) {
    $insertListing->execute([$sellerId, $l[0], $l[1], $l[2], $l[3], $l[4], $l[5], $l[6], '[]', $l[7]]);
}

echo "Seed complete.\n";
echo "Verified seller -> amaka@example.com / password123\n";
echo "Pending buyer   -> tunde@example.com / password123\n";
