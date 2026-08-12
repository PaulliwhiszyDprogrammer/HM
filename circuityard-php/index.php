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

$q = trim($_GET['q'] ?? '');
$category = $_GET['category'] ?? '';
$condition = $_GET['condition'] ?? '';
$location = trim($_GET['location'] ?? '');
$maxPrice = $_GET['max_price'] ?? '';

$where = ['l.status = "available"'];
$params = [];

if ($q !== '') {
    $where[] = '(l.title LIKE ? OR l.description LIKE ? OR l.brand LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($category !== '' && in_array($category, CATEGORIES, true)) {
    $where[] = 'l.category = ?';
    $params[] = $category;
}
if ($condition !== '' && in_array($condition, CONDITIONS, true)) {
    $where[] = 'l.condition_type = ?';
    $params[] = $condition;
}
if ($location !== '') {
    $where[] = 'l.location LIKE ?';
    $params[] = "%$location%";
}
if ($maxPrice !== '' && is_numeric($maxPrice)) {
    $where[] = 'l.price <= ?';
    $params[] = $maxPrice;
}

$whereSql = implode(' AND ', $where);

$stmt = getDb()->prepare("
    SELECT l.*, u.is_verified AS seller_verified
    FROM listings l
    JOIN users u ON u.id = l.seller_id
    WHERE $whereSql
    ORDER BY l.created_at DESC
    LIMIT 100
");
$stmt->execute($params);
$listings = $stmt->fetchAll();

$hasFilters = $q || $category || $condition || $location || $maxPrice;

// Featured strip only shows on the unfiltered homepage.
$featured = [];
if (!$hasFilters) {
    $featuredStmt = getDb()->prepare("
        SELECT l.*, u.is_verified AS seller_verified
        FROM listings l
        JOIN users u ON u.id = l.seller_id
        WHERE l.status = 'available' AND l.is_featured = 1
        ORDER BY l.created_at DESC
        LIMIT 4
    ");
    $featuredStmt->execute();
    $featured = $featuredStmt->fetchAll();
}

$pageTitle = 'CircuitYard — Local Electronics Marketplace';
require __DIR__ . '/includes/header.php';
?>

<section class="cy-hero cy-yard-texture">
    <div class="container">
        <p class="cy-eyebrow mb-3">Local &middot; No middleman fees &middot; Chat before you buy</p>
        <h1 class="mb-3">Electronics, sold by<br>people near you.</h1>
        <p class="text-muted mb-4" style="max-width: 480px;">
            Phones, laptops, appliances and accessories — browse listings from sellers
            in your area and deal with them directly.
        </p>

        <form method="get" class="d-flex flex-column flex-sm-row gap-2" style="max-width: 520px;">
            <input type="text" name="q" value="<?= e($q) ?>" class="form-control form-control-lg"
                   placeholder="Search e.g. iPhone 12, HP laptop...">
            <button type="submit" class="btn cy-btn-ink btn-lg px-4">Search</button>
        </form>
    </div>
</section>

<div class="container py-4">

    <form method="get" id="filterForm">
        <input type="hidden" name="q" value="<?= e($q) ?>">
        <div class="d-flex flex-wrap gap-2 mb-3">
            <?php foreach (CATEGORIES as $cat): ?>
                <button type="submit" name="category" value="<?= $category === $cat ? '' : e($cat) ?>"
                        class="cy-chip-filter <?= $category === $cat ? 'active' : '' ?>">
                    <?= e($cat) ?>
                </button>
            <?php endforeach; ?>
        </div>

        <div class="row g-2 mb-4 align-items-center">
            <div class="col-6 col-sm-3">
                <select name="condition" class="form-select form-select-sm" onchange="document.getElementById('filterForm').submit()">
                    <option value="">Any condition</option>
                    <?php foreach (CONDITIONS as $cond): ?>
                        <option value="<?= e($cond) ?>" <?= $condition === $cond ? 'selected' : '' ?>><?= e($cond) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-sm-3">
                <input type="text" name="location" value="<?= e($location) ?>" class="form-control form-control-sm" placeholder="Location">
            </div>
            <div class="col-6 col-sm-3">
                <input type="number" name="max_price" value="<?= e($maxPrice) ?>" class="form-control form-control-sm" placeholder="Max price (₦)">
            </div>
            <div class="col-6 col-sm-3 d-flex gap-2">
                <button type="submit" class="btn cy-btn-outline btn-sm">Apply</button>
                <?php if ($hasFilters): ?>
                    <a href="<?= BASE_URL ?>/index.php" class="btn btn-link btn-sm text-muted">Clear</a>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <?php if (!empty($featured)): ?>
        <div class="mb-5">
            <h2 class="h5 fw-semibold mb-3"><i class="bi bi-star-fill text-warning"></i> Featured listings</h2>
            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
                <?php foreach ($featured as $listing): ?>
                    <div class="col"><?php include __DIR__ . '/includes/product-card.php'; ?></div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if (empty($listings)): ?>
        <div class="cy-empty-state">
            <p class="h5 mb-1">No listings match yet.</p>
            <p class="text-muted small mb-0">Try a different search, or check back soon.</p>
        </div>
    <?php else: ?>
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
            <?php foreach ($listings as $listing): ?>
                <div class="col"><?php include __DIR__ . '/includes/product-card.php'; ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

</body>
</html>