<?php
// Categories and conditions used in dropdowns and filters.
define('CATEGORIES', ['Phones', 'Laptops', 'Accessories', 'Home Appliances', 'Tablets', 'Others']);
define('CONDITIONS', ['New', 'Used']);

// Spam-limiting rules (see README for rationale).
define('MAX_ACTIVE_LISTINGS_PER_SELLER', 15);
define('LISTING_COOLDOWN_SECONDS', 120);

define('MIN_LISTING_IMAGES', 3);
define('MAX_LISTING_IMAGES', 5);
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png']);
define('MAX_IMAGE_SIZE_BYTES', 5 * 1024 * 1024); // 5MB per image

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function formatPrice($amount): string {
    return '₦' . number_format((float) $amount, 0);
}

function timeAgo(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'just now';
    $units = [
        31536000 => 'year',
        2592000 => 'month',
        86400 => 'day',
        3600 => 'hour',
        60 => 'minute',
    ];
    foreach ($units as $secs => $label) {
        $value = floor($diff / $secs);
        if ($value >= 1) {
            return $value . ' ' . $label . ($value > 1 ? 's' : '') . ' ago';
        }
    }
    return 'just now';
}

function redirect(string $path): void {
    header('Location: ' . $path);
    exit;
}

function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function jsonResponse(array $data, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
