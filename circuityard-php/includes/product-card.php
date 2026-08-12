<?php
// Expects $listing (assoc array from a query with joined seller name/is_verified)
// and decodes its images JSON. Include this inside a loop.
$images = json_decode($listing['images'] ?? '[]', true) ?: [];
$cover = $images[0] ?? null;
?>
<a href="<?= BASE_URL ?>/listing.php?id=<?= (int) $listing['id'] ?>" class="cy-card-link">
    <div class="card cy-product-card h-100">
        <div class="cy-card-image">
            <?php if ($cover): ?>
                <img src="<?= BASE_URL ?>/<?= e($cover) ?>" alt="<?= e($listing['title']) ?>" loading="lazy">
            <?php else: ?>
                <div class="cy-no-image"><i class="bi bi-image"></i></div>
            <?php endif; ?>
            <?php if (!empty($listing['is_featured'])): ?>
                <span class="cy-tag cy-tag-featured">Featured</span>
            <?php endif; ?>
            <?php if (($listing['status'] ?? 'available') === 'sold'): ?>
                <span class="cy-tag cy-tag-sold">Sold</span>
            <?php endif; ?>
            <span class="cy-price-tag"><?= formatPrice($listing['price']) ?></span>
        </div>
        <div class="card-body">
            <h3 class="cy-card-title"><?= e($listing['title']) ?></h3>
            <div class="cy-card-meta">
                <span class="cy-chip"><?= e($listing['category']) ?></span>
                <span>&middot;</span>
                <span><?= e($listing['condition_type']) ?></span>
            </div>
            <p class="cy-card-location">
                <i class="bi bi-geo-alt"></i> <?= e($listing['location']) ?>
                <?php if (!empty($listing['seller_verified'])): ?>
                    <span class="cy-verified-badge" title="Verified seller"><i class="bi bi-patch-check-fill"></i></span>
                <?php endif; ?>
            </p>
        </div>
    </div>
</a>
