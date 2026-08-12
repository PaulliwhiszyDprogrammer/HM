</main>
<footer class="cy-footer">
    <div class="container py-5 d-flex flex-column flex-md-row justify-content-between gap-3">
        <div>
            <div class="fw-semibold cy-font-display">CircuitYard</div>
            <p class="text-muted small mb-0 mt-1" style="max-width: 380px;">
                A local marketplace for electronics — phones, laptops, appliances and accessories.
                No warehouses, just your neighborhood.
            </p>
        </div>
        <p class="text-muted small text-uppercase cy-mono mb-0 align-self-md-center">
            Buy local &middot; Sell local &middot; Meet safely
            &middot; <a href="<?= BASE_URL ?>/contact.php" class="text-muted">Contact us</a>
        </p>
    </div>
</footer>
<script>window.CY_BASE_URL = <?= json_encode(BASE_URL) ?>;</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<?php if (!empty($extraScripts)): foreach ($extraScripts as $src): ?>
<script src="<?= BASE_URL ?>/<?= e($src) ?>"></script>
<?php endforeach; endif; ?>
</body>
</html>
