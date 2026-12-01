<?php
require_once __DIR__ . '/functions.php';

function current_user(): ?array {
    static $u = null;
    if ($u === null && isset($_SESSION['user_id'])) {
        $s = db()->prepare('SELECT id,name,email,role,status,created_at,last_login_at FROM users WHERE id=?');
        $s->execute([$_SESSION['user_id']]);
        $u = $s->fetch() ?: null;
    }
    return $u;
}
function require_login(): array {
    $u = current_user();
    if (!$u) { unset($_SESSION['user_id']); redirect(app_url('login.php')); }
    if ($u['status'] !== 'active') {   // compte désactivé pendant la session
        unset($_SESSION['user_id']); session_regenerate_id(true);
        flash('error', 'Votre compte a été désactivé. Contactez l\'administrateur.');
        redirect(app_url('login.php'));
    }
    return $u;
}
function is_admin(?array $u): bool { return $u && ($u['role'] ?? '') === 'admin' && ($u['status'] ?? '') === 'active'; }
function login_user(int $id): void {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $id;
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id=?')->execute([$id]);
}
function redirect_if_logged(): void {
    $u = current_user();
    if ($u && $u['status'] === 'active') redirect($u['role'] === 'admin' ? 'admin/index.php' : 'dashboard.php');
}
