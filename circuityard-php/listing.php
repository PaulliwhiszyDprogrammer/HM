<?php
require_once __DIR__ . '/includes/init.php';

$id = (int) ($_GET['id'] ?? 0);

$stmt = getDb()->prepare('
    SELECT l.*, u.name AS seller_name, u.phone AS seller_phone, u.location AS seller_location,
           u.is_verified AS seller_verified, u.created_at AS seller_since
    FROM listings l
    JOIN users u ON u.id = l.seller_id
    WHERE l.id = ?
');
$stmt->execute([$id]);
$listing = $stmt->fetch();

if (!$listing) {
    http_response_code(404);
    $pageTitle = 'Listing not found — CircuitYard';
    require __DIR__ . '/includes/header.php';
    echo '<div class="container py-5 text-center"><p class="h5">This listing doesn\'t exist or was removed.</p>';
    echo '<a href="' . BASE_URL . '/index.php" class="text-decoration-none">&larr; Back to browse</a></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

// Count a view (best-effort, not shown to the seller as analytics in this build).
getDb()->prepare('UPDATE listings SET views = views + 1 WHERE id = ?')->execute([$id]);

$images = json_decode($listing['images'], true) ?: [];
$user = currentUser();
$isOwner = $user && (int) $user['id'] === (int) $listing['seller_id'];

$pageTitle = e($listing['title']) . ' — CircuitYard';
require __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <a href="<?= BASE_URL ?>/index.php" class="text-muted small text-decoration-none"><i class="bi bi-arrow-left"></i> Back to browse</a>

    <div class="row mt-3 g-4">
        <div class="col-lg-6">
            <div class="cy-gallery-main mb-2" id="galleryMain">
                <?php if (!empty($images)): ?>
                    <img src="<?= BASE_URL ?>/<?= e($images[0]) ?>" alt="<?= e($listing['title']) ?>" id="galleryMainImg">
                <?php else: ?>
                    <div class="cy-no-image" style="height:100%;"><i class="bi bi-image" style="font-size:2rem;"></i></div>
                <?php endif; ?>
                <?php if ($listing['status'] === 'sold'): ?>
                    <span class="cy-tag cy-tag-sold" style="position:absolute; top:0.75rem; left:0.75rem;">Sold</span>
                <?php endif; ?>
            </div>
            <?php if (count($images) > 1): ?>
                <div class="d-flex gap-2 flex-wrap">
                    <?php foreach ($images as $i => $img): ?>
                        <div class="cy-thumb <?= $i === 0 ? 'active' : '' ?>" data-src="<?= BASE_URL ?>/<?= e($img) ?>">
                            <img src="<?= BASE_URL ?>/<?= e($img) ?>" alt="Thumbnail <?= $i + 1 ?>">
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-6">
            <span class="cy-chip"><?= e($listing['category']) ?></span>
            <h1 class="h3 fw-semibold mt-2 mb-1"><?= e($listing['title']) ?></h1>
            <p class="cy-detail-price mb-2"><?= formatPrice($listing['price']) ?></p>

            <div class="d-flex flex-wrap gap-2 text-muted small mb-3">
                <span><?= e($listing['condition_type']) ?></span>
                <?php if ($listing['brand']): ?><span>&middot; <?= e($listing['brand']) ?></span><?php endif; ?>
                <span>&middot; <i class="bi bi-geo-alt"></i> <?= e($listing['location']) ?></span>
                <span>&middot; Posted <?= timeAgo($listing['created_at']) ?></span>
            </div>

            <p class="mb-4" style="white-space: pre-line;"><?= e($listing['description']) ?></p>

            <?php if ($isOwner): ?>
                <div class="d-flex gap-2 mb-4">
                    <a href="<?= BASE_URL ?>/seller/edit-listing.php?id=<?= $listing['id'] ?>" class="btn cy-btn-ink btn-sm">
                        <i class="bi bi-pencil"></i> Edit listing
                    </a>
                    <a href="<?= BASE_URL ?>/seller/dashboard.php" class="btn cy-btn-outline btn-sm">Manage listings</a>
                </div>
            <?php else: ?>
                <div class="cy-seller-box mb-3">
                    <p class="cy-form-label mb-1">Seller</p>
                    <p class="fw-medium mb-0">
                        <?= e($listing['seller_name']) ?>
                        <?php if ($listing['seller_verified']): ?>
                            <span class="cy-verified-badge" title="Verified seller"><i class="bi bi-patch-check-fill"></i></span>
                        <?php endif; ?>
                    </p>
                    <p class="text-muted small mb-3"><?= e($listing['seller_location'] ?? '') ?></p>

                    <?php if ($listing['status'] === 'sold'): ?>
                        <p class="text-muted small mb-0">This item has already been sold.</p>
                    <?php elseif ($user): ?>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="<?= BASE_URL ?>/chat.php?listing_id=<?= $listing['id'] ?>&seller_id=<?= $listing['seller_id'] ?>"
                               class="btn cy-btn-ink btn-sm"><i class="bi bi-chat-dots"></i> Message seller</a>
                            <?php if ($listing['seller_phone']): ?>
                                <button type="button" class="btn cy-btn-outline btn-sm" id="showPhoneBtn"
                                        data-phone="<?= e($listing['seller_phone']) ?>">Show phone number</button>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>/auth/login.php?redirect=<?= urlencode(BASE_URL . '/listing.php?id=' . $listing['id']) ?>"
                           class="btn cy-btn-ink btn-sm">Sign in to contact seller</a>
                    <?php endif; ?>

                    <p class="text-muted mt-3 mb-0" style="font-size: 0.75rem;">
                        Meet in a public place and inspect the item before paying. CircuitYard doesn't
                        process payments between buyers and sellers.
                    </p>
                </div>

                <a href="<?= BASE_URL ?>/seller/public-profile.php?id=<?= $listing['seller_id'] ?>" class="small text-muted text-decoration-none">
                    View all listings from this seller &rarr;
                </a>

                <div class="mt-4">
                    <button type="button" class="btn btn-link btn-sm text-danger p-0" data-bs-toggle="modal" data-bs-target="#reportModal">
                        <i class="bi bi-flag"></i> Report this listing
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Report modal -->
<div class="modal fade" id="reportModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="reportForm">
                <div class="modal-header">
                    <h5 class="modal-title">Report this listing</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="listing_id" value="<?= $listing['id'] ?>">
                    <label class="cy-form-label d-block mb-2">Why are you reporting this?</label>
                    <select name="reason" class="form-select mb-2" required>
                        <option value="">Select a reason</option>
                        <option>Suspected scam or fraud</option>
                        <option>Prohibited or fake item</option>
                        <option>Misleading price or details</option>
                        <option>Spam or duplicate listing</option>
                        <option>Other</option>
                    </select>
                    <div id="reportStatus" class="small"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn cy-btn-ink btn-sm">Submit report</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.cy-thumb').forEach(function (thumb) {
    thumb.addEventListener('click', function () {
        document.getElementById('galleryMainImg').src = thumb.dataset.src;
        document.querySelectorAll('.cy-thumb').forEach(function (t) { t.classList.remove('active'); });
        thumb.classList.add('active');
    });
});

var showPhoneBtn = document.getElementById('showPhoneBtn');
if (showPhoneBtn) {
    showPhoneBtn.addEventListener('click', function () {
        showPhoneBtn.textContent = showPhoneBtn.dataset.phone;
        showPhoneBtn.classList.remove('cy-btn-outline');
        showPhoneBtn.classList.add('cy-btn-signal');
    });
}

var reportForm = document.getElementById('reportForm');
if (reportForm) {
    reportForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var status = document.getElementById('reportStatus');
        status.textContent = 'Submitting…';
        fetch('<?= BASE_URL ?>/api/report-listing.php', {
            method: 'POST',
            body: new FormData(reportForm),
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            status.textContent = data.message || '';
            status.className = 'small ' + (data.success ? 'text-success' : 'text-danger');
            if (data.success) {
                reportForm.querySelector('button[type="submit"]').disabled = true;
            }
        })
        .catch(function () {
            status.textContent = 'Something went wrong. Please try again.';
            status.className = 'small text-danger';
        });
    });
}
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
