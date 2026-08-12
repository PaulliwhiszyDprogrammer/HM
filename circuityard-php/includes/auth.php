<?php
function currentUser(): ?array {
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    $stmt = getDb()->prepare('SELECT id, name, email, role, phone, location, is_verified, created_at FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        // Session points to a user that no longer exists.
        session_destroy();
        return null;
    }
    $cached = $user;
    return $cached;
}

function isLoggedIn(): bool {
    return currentUser() !== null;
}

function isSeller(): bool {
    $user = currentUser();
    return $user !== null && $user['role'] === 'seller';
}

// Redirects to login if not authenticated. Call at the very top of a page.
function requireLogin(): void {
    if (!isLoggedIn()) {
        setFlash('error', 'Please sign in to continue.');
        redirect(BASE_URL . '/auth/login.php');
    }
}

// Redirects if the current user isn't registered as a seller.
function requireSeller(): void {
    requireLogin();
    if (!isSeller()) {
        setFlash('error', 'Only seller accounts can do that.');
        redirect(BASE_URL . '/index.php');
    }
}
