// Live preview on the create/edit listing pages. Safe no-op on pages
// that don't have these fields.
document.addEventListener('DOMContentLoaded', function () {
    var titleInput = document.getElementById('fTitle');
    if (!titleInput) return; // Not on a listing form page.

    var priceInput = document.getElementById('fPrice');
    var categorySelect = document.getElementById('fCategory');
    var conditionSelect = document.getElementById('fCondition');
    var locationInput = document.getElementById('fLocation');

    var previewTitle = document.getElementById('previewTitle');
    var previewPrice = document.getElementById('previewPrice');
    var previewCategory = document.getElementById('previewCategory');
    var previewCondition = document.getElementById('previewCondition');
    var previewLocation = document.getElementById('previewLocation');

    function formatNaira(value) {
        var n = parseFloat(value);
        if (isNaN(n)) n = 0;
        return '₦' + Math.round(n).toLocaleString('en-NG');
    }

    function updatePreview() {
        previewTitle.textContent = titleInput.value.trim() || 'Your product title';
        previewPrice.textContent = formatNaira(priceInput.value);
        previewCategory.textContent = categorySelect.value || 'Category';
        previewCondition.textContent = conditionSelect.value || 'Condition';
        previewLocation.textContent = locationInput.value.trim() || 'Location';
    }

    [titleInput, priceInput, categorySelect, conditionSelect, locationInput].forEach(function (el) {
        el.addEventListener('input', updatePreview);
        el.addEventListener('change', updatePreview);
    });

    updatePreview();
});
