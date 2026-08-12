<?php
require_once __DIR__ . '/../includes/init.php';

$id = (int) ($_GET['id'] ?? 0);

$stmt = getDb()->prepare('SELECT id, name, location, is_verified, created_at FROM users WHERE id = ? AND role = "seller"');
$stmt->execute([$id]);
$seller = $stmt->fetch();

if (!$seller) {
    http_response_code(404);
    $pageTitle = 'Seller not found — CircuitYard';
    require __DIR__ . '/../includes/header.php';
    echo '<div class="container py-5 text-center"><p class="h5">This seller could not be found.</p></div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$listingsStmt = getDb()->prepare("
    SELECT l.*, u.is_verified AS seller_verified
    FROM listings l
    JOIN users u ON u.id = l.seller_id
    WHERE l.seller_id = ? AND l.status = 'available'
    ORDER BY l.created_at DESC
");
$listingsStmt->execute([$id]);
$listings = $listingsStmt->fetchAll();

$pageTitle = e($seller['name']) . "'s listings — CircuitYard";
require __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex align-items-center gap-3 mb-4">
        <div class="cy-avatar-btn" style="width:56px; height:56px; font-size:1.25rem;">
            <?= e(strtoupper(substr($seller['name'], 0, 1))) ?>
        </div>
        <div>
            <h1 class="h4 fw-semibold mb-0">
                <?= e($seller['name']) ?>
                <?php if ($seller['is_verified']): ?>
                    <span class="cy-verified-badge" title="Verified seller"><i class="bi bi-patch-check-fill"></i></span>
                <?php endif; ?>
            </h1>
            <p class="text-muted small mb-0">
                <?= e($seller['location'] ?? '') ?> &middot; Selling since <?= date('M Y', strtotime($seller['created_at'])) ?>
            </p>
        </div>
    </div>

    <?php if (empty($listings)): ?>
        <div class="cy-empty-state">
            <p class="mb-0 text-muted">No active listings from this seller right now.</p>
        </div>
    <?php else: ?>
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
            <?php foreach ($listings as $listing): ?>
                <div class="col"><?php include __DIR__ . '/../includes/product-card.php'; ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
