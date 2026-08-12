<?php
$user = currentUser();
$currentPage = basename($_SERVER['SCRIPT_NAME']);

$unreadCount = 0;
if ($user) {
    $stmt = getDb()->prepare('
        SELECT COUNT(*) AS c
        FROM messages m
        JOIN conversations c ON c.id = m.conversation_id
        WHERE (c.buyer_id = ? OR c.seller_id = ?) AND m.sender_id != ? AND m.read_at IS NULL
    ');
    $stmt->execute([$user['id'], $user['id'], $user['id']]);
    $unreadCount = (int) $stmt->fetch()['c'];
}
?>
<nav class="navbar navbar-expand-lg cy-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand cy-brand" href="<?= BASE_URL ?>/index.php">
            <span class="cy-brand-mark"></span>
            Circuit<span class="cy-brand-accent">Yard</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#cyNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="cyNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 cy-nav-links">
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/index.php">Browse</a>
                </li>
                <?php if ($user): ?>
                    <?php if ($user['role'] === 'seller'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>/seller/dashboard.php">My Listings</a>
                        </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a class="nav-link position-relative" href="<?= BASE_URL ?>/messages.php">
                            Messages
                            <?php if ($unreadCount > 0): ?>
                                <span class="badge rounded-pill cy-badge"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <?php if ($user): ?>
                    <?php if ($user['role'] === 'seller'): ?>
                        <a href="<?= BASE_URL ?>/seller/create-listing.php" class="btn cy-btn-signal btn-sm d-none d-lg-inline-flex">
                            <i class="bi bi-plus-lg"></i> Post an ad
                        </a>
                    <?php endif; ?>
                    <div class="dropdown">
                        <button class="btn cy-avatar-btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <?= e(strtoupper(substr($user['name'], 0, 1))) ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><h6 class="dropdown-header"><?= e($user['name']) ?></h6></li>
                            <li><a class="dropdown-item" href="<?= BASE_URL ?>/profile.php">My profile</a></li>
                            <?php if ($user['role'] === 'seller'): ?>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/seller/dashboard.php">My listings</a></li>
                            <?php endif; ?>
                            <li><a class="dropdown-item" href="<?= BASE_URL ?>/messages.php">Messages</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?= BASE_URL ?>/auth/logout.php">Sign out</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-link btn-sm text-decoration-none">Sign in</a>
                    <a href="<?= BASE_URL ?>/auth/register.php" class="btn cy-btn-ink btn-sm">Create account</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
