<?php
require_once __DIR__ . '/../includes/init.php';
requireSeller();

$user = currentUser();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = getDb()->prepare('SELECT * FROM listings WHERE id = ?');
$stmt->execute([$id]);
$listing = $stmt->fetch();

if (!$listing || (int) $listing['seller_id'] !== (int) $user['id']) {
    setFlash('error', 'You can only edit your own listings.');
    redirect(BASE_URL . '/seller/dashboard.php');
}

$currentImages = json_decode($listing['images'], true) ?: [];
$errors = [];

$old = [
    'title' => $listing['title'],
    'price' => $listing['price'],
    'category' => $listing['category'],
    'condition' => $listing['condition_type'],
    'brand' => $listing['brand'],
    'description' => $listing['description'],
    'location' => $listing['location'],
    'featured' => (bool) $listing['is_featured'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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

    // Images the seller chose to keep (only enabled hidden inputs are submitted).
    $keepImages = array_values(array_intersect($_POST['keep_images'] ?? [], $currentImages));

    $newUploaded = [];
    $fileCount = isset($_FILES['images']) ? count(array_filter($_FILES['images']['name'])) : 0;
    $totalAfter = count($keepImages) + $fileCount;

    if ($totalAfter < MIN_LISTING_IMAGES) {
        $errors[] = 'Please keep at least ' . MIN_LISTING_IMAGES . ' photos.';
    } elseif ($totalAfter > MAX_LISTING_IMAGES) {
        $errors[] = 'You can have up to ' . MAX_LISTING_IMAGES . ' photos.';
    } elseif (empty($errors) && $fileCount > 0) {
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
                $newUploaded[] = 'assets/uploads/listings/' . $filename;
            } else {
                $errors[] = 'Could not save one of your images. Please try again.';
                break;
            }
        }
    }

    if (empty($errors)) {
        $finalImages = array_merge($keepImages, $newUploaded);

        // Delete files for any image the seller removed.
        $removed = array_diff($currentImages, $keepImages);
        foreach ($removed as $imagePath) {
            $fullPath = __DIR__ . '/../' . $imagePath;
            if (is_file($fullPath)) @unlink($fullPath);
        }

        $stmt = getDb()->prepare('
            UPDATE listings
            SET title = ?, price = ?, category = ?, condition_type = ?, brand = ?, description = ?, location = ?, images = ?, is_featured = ?
            WHERE id = ?
        ');
        $stmt->execute([
            $old['title'], $old['price'], $old['category'], $old['condition'],
            $old['brand'] ?: null, $old['description'], $old['location'],
            json_encode($finalImages), $old['featured'] ? 1 : 0, $id,
        ]);

        setFlash('success', 'Listing updated.');
        redirect(BASE_URL . '/listing.php?id=' . $id);
    }
}

$pageTitle = 'Edit listing — CircuitYard';
require __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h1 class="h3 fw-semibold mb-0">Edit listing</h1>
        <div class="d-flex gap-2">
            <form method="post" action="<?= BASE_URL ?>/seller/toggle-status.php">
                <input type="hidden" name="id" value="<?= $listing['id'] ?>">
                <button type="submit" class="btn cy-btn-outline btn-sm">
                    Mark <?= $listing['status'] === 'sold' ? 'available' : 'sold' ?>
                </button>
            </form>
            <form method="post" action="<?= BASE_URL ?>/seller/delete-listing.php"
                  onsubmit="return confirm('Delete this listing? This can\'t be undone.');">
                <input type="hidden" name="id" value="<?= $listing['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
            </form>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger mt-3">
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="row g-4 mt-1">
        <div class="col-lg-7">
            <form method="post" enctype="multipart/form-data" id="listingForm" novalidate>
                <input type="hidden" name="id" value="<?= $listing['id'] ?>">

                <div class="mb-3">
                    <label class="cy-form-label d-block mb-1">Title</label>
                    <input type="text" name="title" id="fTitle" class="form-control" value="<?= e($old['title']) ?>" required>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label class="cy-form-label d-block mb-1">Category</label>
                        <select name="category" id="fCategory" class="form-select" required>
                            <?php foreach (CATEGORIES as $cat): ?>
                                <option value="<?= e($cat) ?>" <?= $old['category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="cy-form-label d-block mb-1">Condition</label>
                        <select name="condition" id="fCondition" class="form-select" required>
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
                        <input type="text" name="brand" id="fBrand" class="form-control" value="<?= e($old['brand']) ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="cy-form-label d-block mb-1">Location</label>
                    <input type="text" name="location" id="fLocation" class="form-control" value="<?= e($old['location']) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="cy-form-label d-block mb-1">Description</label>
                    <textarea name="description" id="fDescription" class="form-control" rows="5" required><?= e($old['description']) ?></textarea>
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="featured" id="fFeatured" <?= $old['featured'] ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="fFeatured">Feature this listing</label>
                </div>

                <div class="mb-4">
                    <label class="cy-form-label d-block mb-2">Photos (<span id="photoCount">0</span>/<?= MAX_LISTING_IMAGES ?>)</label>
                    <div class="cy-image-drop" id="dropZone">
                        <i class="bi bi-cloud-upload" style="font-size: 1.5rem;"></i>
                        <p class="mb-0 small">Click to choose photos, or drag them here</p>
                        <p class="text-muted mb-0" style="font-size: 0.75rem;">JPG or PNG. At least <?= MIN_LISTING_IMAGES ?>, up to <?= MAX_LISTING_IMAGES ?> total.</p>
                        <input type="file" name="images[]" id="imageInput" accept="image/jpeg,image/png" multiple hidden>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-3" id="previewList" data-existing-count="<?= count($currentImages) ?>">
                        <?php foreach ($currentImages as $img): ?>
                            <div class="cy-preview-thumb">
                                <img src="<?= BASE_URL ?>/<?= e($img) ?>" alt="">
                                <input type="hidden" name="keep_images[]" value="<?= e($img) ?>">
                                <button type="button" class="cy-preview-remove cy-existing-remove">&times;</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div id="imageError" class="text-danger small mt-2"></div>
                </div>

                <button type="submit" class="btn cy-btn-signal px-4 py-2">Save changes</button>
            </form>
        </div>

        <div class="col-lg-5">
            <div class="cy-live-preview">
                <p class="cy-form-label mb-2">Live preview</p>
                <div class="card cy-product-card" style="max-width: 340px;">
                    <div class="cy-card-image" id="previewImageBox">
                        <?php if (!empty($currentImages)): ?>
                            <img src="<?= BASE_URL ?>/<?= e($currentImages[0]) ?>" alt="" class="cy-preview-main-img" style="width:100%; height:100%; object-fit:cover;">
                        <?php else: ?>
                            <div class="cy-no-image"><i class="bi bi-image"></i></div>
                        <?php endif; ?>
                        <span class="cy-price-tag" id="previewPrice"><?= formatPrice($old['price']) ?></span>
                    </div>
                    <div class="card-body">
                        <h3 class="cy-card-title" id="previewTitle"><?= e($old['title']) ?></h3>
                        <div class="cy-card-meta">
                            <span class="cy-chip" id="previewCategory"><?= e($old['category']) ?></span>
                            <span>&middot;</span>
                            <span id="previewCondition"><?= e($old['condition']) ?></span>
                        </div>
                        <p class="cy-card-location mb-0">
                            <i class="bi bi-geo-alt"></i> <span id="previewLocation"><?= e($old['location']) ?></span>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php $extraScripts = ['assets/js/image-preview.js']; require __DIR__ . '/../includes/footer.php'; ?>
