<?php
require_once __DIR__ . '/../includes/init.php';
requireSeller();

$user = currentUser();
$stmt = getDb()->prepare('SELECT * FROM listings WHERE seller_id = ? ORDER BY created_at DESC');
$stmt->execute([$user['id']]);
$listings = $stmt->fetchAll();

$pageTitle = 'My Listings — CircuitYard';
require __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-semibold mb-1">My listings</h1>
            <p class="text-muted small mb-0">Manage the electronics you've posted.</p>
        </div>
        <a href="<?= BASE_URL ?>/seller/create-listing.php" class="btn cy-btn-signal"><i class="bi bi-plus-lg"></i> Post an ad</a>
    </div>

    <?php if (empty($listings)): ?>
        <div class="cy-empty-state">
            <p class="h5 mb-1">You haven't posted anything yet.</p>
            <a href="<?= BASE_URL ?>/seller/create-listing.php" class="text-decoration-none" style="color: var(--signal-dark);">Post your first ad &rarr;</a>
        </div>
    <?php else: ?>
        <div class="d-flex flex-column gap-2">
            <?php foreach ($listings as $listing):
                $images = json_decode($listing['images'], true) ?: [];
                $cover = $images[0] ?? null;
            ?>
                <div class="cy-conversation-row p-3 d-flex align-items-center gap-3 flex-wrap">
                    <a href="<?= BASE_URL ?>/listing.php?id=<?= $listing['id'] ?>" class="flex-shrink-0">
                        <div style="width:64px; height:64px; border-radius:8px; overflow:hidden; background: rgba(228,225,216,0.4);">
                            <?php if ($cover): ?>
                                <img src="<?= BASE_URL ?>/<?= e($cover) ?>" alt="" style="width:100%; height:100%; object-fit:cover;">
                            <?php endif; ?>
                        </div>
                    </a>
                    <div class="flex-grow-1" style="min-width: 180px;">
                        <a href="<?= BASE_URL ?>/listing.php?id=<?= $listing['id'] ?>" class="fw-medium text-dark text-decoration-none d-block text-truncate" style="max-width: 320px;">
                            <?= e($listing['title']) ?>
                        </a>
                        <span class="cy-mono" style="color: var(--signal-dark);"><?= formatPrice($listing['price']) ?></span>
                        <?php if ($listing['is_featured']): ?>
                            <span class="badge text-bg-warning ms-1">Featured</span>
                        <?php endif; ?>
                        <span class="text-muted small ms-1"><?= (int) $listing['views'] ?> views</span>
                    </div>
                    <span class="cy-mono text-uppercase small px-2 py-1 rounded" style="background: <?= $listing['status'] === 'sold' ? 'var(--ink); color: white;' : 'var(--signal-light); color: var(--signal-dark);' ?>">
                        <?= e($listing['status']) ?>
                    </span>
                    <div class="d-flex gap-2">
                        <a href="<?= BASE_URL ?>/seller/edit-listing.php?id=<?= $listing['id'] ?>" class="btn btn-sm cy-btn-outline">Edit</a>
                        <form method="post" action="<?= BASE_URL ?>/seller/toggle-status.php" class="d-inline">
                            <input type="hidden" name="id" value="<?= $listing['id'] ?>">
                            <button type="submit" class="btn btn-sm cy-btn-outline">
                                Mark <?= $listing['status'] === 'sold' ? 'available' : 'sold' ?>
                            </button>
                        </form>
                        <form method="post" action="<?= BASE_URL ?>/seller/delete-listing.php" class="d-inline"
                              onsubmit="return confirm('Delete this listing? This can\'t be undone.');">
                            <input type="hidden" name="id" value="<?= $listing['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-link text-danger">Delete</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
