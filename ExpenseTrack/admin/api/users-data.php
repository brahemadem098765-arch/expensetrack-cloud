<?php
// Informations générales d'un utilisateur (jamais de mot de passe, de montants ni de transactions).
require_once __DIR__ . '/../includes/auth.php';
require_admin_api();
$id = (int)($_GET['id'] ?? 0);
$s = db()->prepare('SELECT id,name,email,role,status,created_at,last_login_at,
    (SELECT COUNT(*) FROM transactions t WHERE t.user_id=u.id) AS transactions_count,
    (SELECT COUNT(*) FROM budgets b WHERE b.user_id=u.id) AS budgets_count,
    (SELECT COUNT(*) FROM categories c WHERE c.user_id=u.id) AS categories_count
    FROM users u WHERE u.id=?');
$s->execute([$id]);
$u = $s->fetch();
if (!$u) json_out(['error' => 'Utilisateur introuvable'], 404);
json_out($u);
