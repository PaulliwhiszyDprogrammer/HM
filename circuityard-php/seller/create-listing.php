<?php
require_once __DIR__ . '/../includes/init.php';
requireSeller();

$user = currentUser();
$errors = [];
$old = ['title' => '', 'price' => '', 'category' => '', 'condition' => '', 'brand' => '', 'description' => '', 'location' => $user['location'] ?? '', 'featured' => false];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- Spam limiting -----------------------------------------------------
    $activeCountStmt = getDb()->prepare("SELECT COUNT(*) AS c FROM listings WHERE seller_id = ? AND status = 'available'");
    $activeCountStmt->execute([$user['id']]);
    $activeCount = (int) $activeCountStmt->fetch()['c'];

    $lastListingStmt = getDb()->prepare('SELECT created_at FROM listings WHERE seller_id = ? ORDER BY created_at DESC LIMIT 1');
    $lastListingStmt->execute([$user['id']]);
    $lastListing = $lastListingStmt->fetch();

    if ($activeCount >= MAX_ACTIVE_LISTINGS_PER_SELLER) {
        $errors[] = 'You have reached the limit of ' . MAX_ACTIVE_LISTINGS_PER_SELLER . ' active listings. Mark an item as sold or delete one before posting another.';
    }
    if ($lastListing && (time() - strtotime($lastListing['created_at'])) < LISTING_COOLDOWN_SECONDS) {
        $wait = LISTING_COOLDOWN_SECONDS - (time() - strtotime($lastListing['created_at']));
        $errors[] = 'Please wait ' . $wait . ' more second(s) before posting another listing.';
    }

    // --- Field validation ----------------------------------------------------
    $old['title'] = trim($_POST['title'] ?? '');
    $old['price'] = trim($_POST['price'] ?? '');
    $old['category'] = $_POST['category'] ?? '';
    $old['condition'] = $_POST['condition'] ?? '';
    $old['brand'] = trim($_POST['brand'] ?? '');
    $old['description'] = trim($_POST['description'] ?? '');
    $old['location'] = trim($_POST['location'] ?? '');
    $old['featured'] = !empty($_POST['featured']);

    if ($old['title'] === '') $errors[] = 'Please enter a product title.';
    if (!is_numeric($old['price']) || (float) $old['price'] <= 0) $errors[] = 'Please enter a valid price.';
    if (!in_array($old['category'], CATEGORIES, true)) $errors[] = 'Please choose a valid category.';
    if (!in_array($old['condition'], CONDITIONS, true)) $errors[] = 'Please choose a valid condition.';
    if ($old['description'] === '') $errors[] = 'Please add a description.';
    if ($old['location'] === '') $errors[] = 'Please enter a location.';

    // --- Image validation ------------------------------------------------
    $uploadedImages = [];
    $fileCount = isset($_FILES['images']) ? count(array_filter($_FILES['images']['name'])) : 0;

    if ($fileCount < MIN_LISTING_IMAGES) {
        $errors[] = 'Please upload at least ' . MIN_LISTING_IMAGES . ' photos.';
    } elseif ($fileCount > MAX_LISTING_IMAGES) {
        $errors[] = 'You can upload up to ' . MAX_LISTING_IMAGES . ' photos.';
    } elseif (empty($errors)) {
        if (!is_dir(UPLOAD_DIR)) {
            mkdir(UPLOAD_DIR, 0755, true);
        }
        for ($i = 0; $i < $fileCount; $i++) {
            if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) {
                $errors[] = 'One of your images failed to upload. Please try again.';
                break;
            }
            $tmpPath = $_FILES['images']['tmp_name'][$i];
            $mime = mime_content_type($tmpPath);
            if (!in_array($mime, ALLOWED_IMAGE_TYPES, true)) {
                $errors[] = 'Only JPG and PNG images are allowed.';
                break;
            }
            if ($_FILES['images']['size'][$i] > MAX_IMAGE_SIZE_BYTES) {
                $errors[] = 'Each image must be smaller than 5MB.';
                break;
            }
            $ext = $mime === 'image/png' ? 'png' : 'jpg';
            $filename = bin2hex(random_bytes(12)) . '.' . $ext;
            $destination = UPLOAD_DIR . '/' . $filename;
            if (move_uploaded_file($tmpPath, $destination)) {
                $uploadedImages[] = 'assets/uploads/listings/' . $filename;
            } else {
                $errors[] = 'Could not save one of your images. Please try again.';
                break;
            }
        }
    }

    if (empty($errors)) {
        $stmt = getDb()->prepare('
            INSERT INTO listings (seller_id, title, price, category, condition_type, brand, description, location, images, is_featured)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $user['id'],
            $old['title'],
            $old['price'],
            $old['category'],
            $old['condition'],
            $old['brand'] ?: null,
            $old['description'],
            $old['location'],
            json_encode($uploadedImages),
            $old['featured'] ? 1 : 0,
        ]);
        $newId = getDb()->lastInsertId();
        setFlash('success', 'Your listing is live!');
        redirect(BASE_URL . '/listing.php?id=' . $newId);
    }
}

$pageTitle = 'Post an ad — CircuitYard';
require __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <h1 class="h3 fw-semibold">Post an ad</h1>
    <p class="text-muted small">List your gadget for buyers near you. Be honest about condition — it builds trust.</p>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="row g-4 mt-1">
        <div class="col-lg-7">
            <form method="post" enctype="multipart/form-data" id="listingForm" novalidate>
                <div class="mb-3">
                    <label class="cy-form-label d-block mb-1">Title</label>
                    <input type="text" name="title" id="fTitle" class="form-control" value="<?= e($old['title']) ?>" placeholder="e.g. iPhone 12, 128GB" required>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label class="cy-form-label d-block mb-1">Category</label>
                        <select name="category" id="fCategory" class="form-select" required>
                            <option value="" disabled <?= $old['category'] === '' ? 'selected' : '' ?>>Select category</option>
                            <?php foreach (CATEGORIES as $cat): ?>
                                <option value="<?= e($cat) ?>" <?= $old['category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="cy-form-label d-block mb-1">Condition</label>
                        <select name="condition" id="fCondition" class="form-select" required>
                            <option value="" disabled <?= $old['condition'] === '' ? 'selected' : '' ?>>Select condition</option>
                            <?php foreach (CONDITIONS as $cond): ?>
                                <option value="<?= e($cond) ?>" <?= $old['condition'] === $cond ? 'selected' : '' ?>><?= e($cond) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label class="cy-form-label d-block mb-1">Price (₦)</label>
                        <input type="number" name="price" id="fPrice" class="form-control" min="1" value="<?= e($old['price']) ?>" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="cy-form-label d-block mb-1">Brand <span class="text-muted">(optional)</span></label>
                        <input type="text" name="brand" id="fBrand" class="form-control" value="<?= e($old['brand']) ?>" placeholder="e.g. Apple, HP, Samsung">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="cy-form-label d-block mb-1">Location</label>
                    <input type="text" name="location" id="fLocation" class="form-control" value="<?= e($old['location']) ?>" placeholder="e.g. Ikeja, Lagos" required>
                </div>

                <div class="mb-3">
                    <label class="cy-form-label d-block mb-1">Description</label>
                    <textarea name="description" id="fDescription" class="form-control" rows="5" placeholder="Condition details, accessories included, reason for selling…" required><?= e($old['description']) ?></textarea>
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="featured" id="fFeatured" <?= $old['featured'] ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="fFeatured">
                        Feature this listing <span class="text-muted">(shown at the top of the homepage)</span>
                    </label>
                </div>

                <div class="mb-4">
                    <label class="cy-form-label d-block mb-2">Photos (<span id="photoCount">0</span>/<?= MAX_LISTING_IMAGES ?>)</label>
                    <div class="cy-image-drop" id="dropZone">
                        <i class="bi bi-cloud-upload" style="font-size: 1.5rem;"></i>
                        <p class="mb-0 small">Click to choose photos, or drag them here</p>
                        <p class="text-muted mb-0" style="font-size: 0.75rem;">JPG or PNG. At least <?= MIN_LISTING_IMAGES ?>, up to <?= MAX_LISTING_IMAGES ?>.</p>
                        <input type="file" name="images[]" id="imageInput" accept="image/jpeg,image/png" multiple hidden>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-3" id="previewList" data-existing-count="0"></div>
                    <div id="imageError" class="text-danger small mt-2"></div>
                </div>

                <button type="submit" class="btn cy-btn-signal px-4 py-2" id="submitBtn">Publish listing</button>
            </form>
        </div>

        <div class="col-lg-5">
            <div class="cy-live-preview">
                <p class="cy-form-label mb-2">Live preview</p>
                <div class="card cy-product-card" style="max-width: 340px;">
                    <div class="cy-card-image" id="previewImageBox">
                        <div class="cy-no-image"><i class="bi bi-image"></i></div>
                        <span class="cy-price-tag" id="previewPrice">₦0</span>
                    </div>
                    <div class="card-body">
                        <h3 class="cy-card-title" id="previewTitle">Your product title</h3>
                        <div class="cy-card-meta">
                            <span class="cy-chip" id="previewCategory">Category</span>
                            <span>&middot;</span>
                            <span id="previewCondition">Condition</span>
                        </div>
                        <p class="cy-card-location mb-0">
                            <i class="bi bi-geo-alt"></i> <span id="previewLocation">Location</span>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php $extraScripts = ['assets/js/image-preview.js']; require __DIR__ . '/../includes/footer.php'; ?>
