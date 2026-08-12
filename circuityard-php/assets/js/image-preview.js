// Handles: multi-image selection with live thumbnail previews, drag-and-drop,
// client-side type/size/count validation, and keeping the live listing
// preview card's main image in sync. Used on both create-listing.php and
// edit-listing.php. Keep MIN_IMAGES/MAX_IMAGES in sync with
// includes/functions.php (MIN_LISTING_IMAGES / MAX_LISTING_IMAGES).
(function () {
    var MIN_IMAGES = 3;
    var MAX_IMAGES = 5;

    var dropZone = document.getElementById('dropZone');
    if (!dropZone) return; // Not on a page with image upload.

    var imageInput = document.getElementById('imageInput');
    var previewList = document.getElementById('previewList');
    var photoCountEl = document.getElementById('photoCount');
    var imageError = document.getElementById('imageError');
    var previewImageBox = document.getElementById('previewImageBox');
    var form = document.getElementById('listingForm');

    var selectedFiles = [];
    var existingCount = parseInt(previewList.dataset.existingCount || '0', 10);

    function updateCount() {
        photoCountEl.textContent = existingCount + selectedFiles.length;
    }

    function syncInputFiles() {
        var dt = new DataTransfer();
        selectedFiles.forEach(function (file) { dt.items.add(file); });
        imageInput.files = dt.files;
    }

    function updateMainPreviewImage() {
        if (!previewImageBox || selectedFiles.length === 0) return;
        var reader = new FileReader();
        reader.onload = function (e) {
            var placeholder = previewImageBox.querySelector('.cy-no-image');
            if (placeholder) placeholder.remove();
            var img = previewImageBox.querySelector('img.cy-preview-main-img');
            if (!img) {
                img = document.createElement('img');
                img.className = 'cy-preview-main-img';
                img.style.width = '100%';
                img.style.height = '100%';
                img.style.objectFit = 'cover';
                previewImageBox.prepend(img);
            }
            img.src = e.target.result;
        };
        reader.readAsDataURL(selectedFiles[0]);
    }

    function renderPreviews() {
        var existingNew = previewList.querySelectorAll('.cy-new-preview');
        existingNew.forEach(function (el) { el.remove(); });

        selectedFiles.forEach(function (file, index) {
            var reader = new FileReader();
            reader.onload = function (e) {
                var thumb = document.createElement('div');
                thumb.className = 'cy-preview-thumb cy-new-preview';
                var img = document.createElement('img');
                img.src = e.target.result;
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'cy-preview-remove';
                btn.innerHTML = '&times;';
                btn.addEventListener('click', function () {
                    selectedFiles.splice(index, 1);
                    syncInputFiles();
                    renderPreviews();
                    updateMainPreviewImage();
                });
                thumb.appendChild(img);
                thumb.appendChild(btn);
                previewList.appendChild(thumb);
            };
            reader.readAsDataURL(file);
        });
        updateCount();
    }

    function addFiles(fileList) {
        imageError.textContent = '';
        Array.prototype.slice.call(fileList).forEach(function (file) {
            if (file.type !== 'image/jpeg' && file.type !== 'image/png') {
                imageError.textContent = 'Only JPG and PNG images are allowed.';
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                imageError.textContent = 'Each image must be smaller than 5MB.';
                return;
            }
            if (existingCount + selectedFiles.length >= MAX_IMAGES) {
                imageError.textContent = 'You can have up to ' + MAX_IMAGES + ' photos total.';
                return;
            }
            selectedFiles.push(file);
        });
        syncInputFiles();
        renderPreviews();
        updateMainPreviewImage();
    }

    dropZone.addEventListener('click', function () { imageInput.click(); });
    imageInput.addEventListener('change', function () { addFiles(imageInput.files); });

    ['dragover', 'dragenter'].forEach(function (evt) {
        dropZone.addEventListener(evt, function (e) {
            e.preventDefault();
            dropZone.style.borderColor = 'var(--signal)';
        });
    });
    ['dragleave', 'drop'].forEach(function (evt) {
        dropZone.addEventListener(evt, function (e) {
            e.preventDefault();
            dropZone.style.borderColor = '';
        });
    });
    dropZone.addEventListener('drop', function (e) {
        if (e.dataTransfer && e.dataTransfer.files) addFiles(e.dataTransfer.files);
    });

    // Existing-image remove buttons (edit page only). Disabling the hidden
    // "keep" input excludes that image's path from the submitted form data,
    // which is how the server knows to drop it.
    document.querySelectorAll('.cy-existing-remove').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var wrapper = btn.closest('.cy-preview-thumb');
            var keepInput = wrapper.querySelector('input[type="hidden"]');
            if (keepInput) keepInput.disabled = true;
            wrapper.remove();
            existingCount -= 1;
            updateCount();
        });
    });

    if (form) {
        form.addEventListener('submit', function (e) {
            var total = existingCount + selectedFiles.length;
            if (total < MIN_IMAGES) {
                e.preventDefault();
                imageError.textContent = 'Please add at least ' + MIN_IMAGES + ' photos before publishing.';
                window.scrollTo({ top: dropZone.offsetTop - 100, behavior: 'smooth' });
            }
        });
    }

    updateCount();
})();
