<?php
require_once __DIR__ . '/includes/auth.php';
$admin = require_admin(); $uid = (int)$admin['id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post_str('action');
    if ($action === 'info') {
        $name = trim(post_str('name')); $email = strtolower(trim(post_str('email')));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors['name'] = 'Le nom doit contenir 2 à 100 caractères.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) $errors['email'] = 'Adresse email invalide.';
        if (!$errors) { $s = db()->prepare('SELECT 1 FROM users WHERE email=? AND id<>?'); $s->execute([$email, $uid]); if ($s->fetch()) $errors['email'] = 'Cet email est déjà utilisé.'; }
        if (!$errors) {
            db()->prepare('UPDATE users SET name=?, email=? WHERE id=?')->execute([$name, $email, $uid]);   // jamais le rôle
            flash('success', 'Informations mises à jour.'); redirect('settings.php');
        }
        $admin['name'] = $name; $admin['email'] = $email;
    } elseif ($action === 'password') {
        $cur = post_str('current'); $new = post_str('new'); $conf = post_str('confirm');
        $s = db()->prepare('SELECT password FROM users WHERE id=?'); $s->execute([$uid]);
        if (!password_verify($cur, (string)$s->fetchColumn())) $errors['current'] = 'Mot de passe actuel incorrect.';
        if (strlen($new) < 10 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) $errors['new'] = 'Minimum 10 caractères, avec des lettres et des chiffres.';
        if ($new !== $conf) $errors['confirm'] = 'Les mots de passe ne correspondent pas.';
        if (!$errors) {
            db()->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
            session_regenerate_id(true);
            flash('success', 'Mot de passe modifié.'); redirect('settings.php');
        }
    }
}
$err = fn($k) => isset($errors[$k]) ? '<small class="field-error">' . e($errors[$k]) . '</small>' : '';
$info = [
    'Application' => 'ExpenseTrack 2.0 (admin)',
    'PHP' => PHP_VERSION,
    'Base de données' => (string)db()->query('SELECT VERSION()')->fetchColumn(),
    'Fuseau horaire' => date_default_timezone_get(),
    'Heure du serveur' => date('d/m/Y H:i'),
    'Utilisateurs' => (string)db()->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'Transactions' => (string)db()->query('SELECT COUNT(*) FROM transactions')->fetchColumn(),
    'Catégories' => (string)db()->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
];
$pageTitle = 'Settings'; $active = 'settings';
include __DIR__ . '/includes/header.php';
?>
<section class="grid two">
  <div class="card">
    <div class="card-head"><h3>Compte administrateur</h3><span class="badge role-admin">Admin</span></div>
    <div class="info-list">
      <div><small>Membre depuis</small><strong><?= e(date('d/m/Y', strtotime($admin['created_at']))) ?></strong></div>
      <div><small>Dernière connexion</small><strong><?= $admin['last_login_at'] ? e(date('d/m/Y H:i', strtotime($admin['last_login_at']))) : '—' ?></strong></div>
    </div>
    <form method="post" novalidate>
      <?= csrf_field() ?><input type="hidden" name="action" value="info">
      <label>Nom complet<input name="name" value="<?= e($admin['name']) ?>" required maxlength="100"><?= $err('name') ?></label>
      <label>Email<input type="email" name="email" value="<?= e($admin['email']) ?>" required><?= $err('email') ?></label>
      <button class="btn btn-primary" type="submit">Enregistrer</button>
    </form>
  </div>
  <div class="card">
    <div class="card-head"><h3>Mot de passe</h3></div>
    <form method="post" novalidate>
      <?= csrf_field() ?><input type="hidden" name="action" value="password">
      <label>Mot de passe actuel<input type="password" name="current" required autocomplete="current-password"><?= $err('current') ?></label>
      <label>Nouveau mot de passe<input type="password" name="new" required minlength="10" autocomplete="new-password"><?= $err('new') ?></label>
      <label>Confirmer<input type="password" name="confirm" required autocomplete="new-password"><?= $err('confirm') ?></label>
      <button class="btn btn-primary" type="submit">Mettre à jour</button>
    </form>
  </div>
</section>
<section class="grid two">
  <div class="card">
    <div class="card-head"><h3>Préférences d'affichage</h3></div>
    <p class="muted tiny">Enregistrées dans ce navigateur uniquement.</p>
    <label class="switch-row"><span><strong>Animations des graphiques</strong><small class="block muted">Transitions douces à l'affichage</small></span><input type="checkbox" class="switch" id="prefAnim"></label>
    <label class="switch-row"><span><strong>Tableaux compacts</strong><small class="block muted">Réduit les espacements pour afficher plus de lignes</small></span><input type="checkbox" class="switch" id="prefCompact"></label>
  </div>
  <div class="card">
    <div class="card-head"><h3>Informations de l'application</h3></div>
    <dl class="kv"><?php foreach ($info as $k => $v): ?><div><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd></div><?php endforeach; ?></dl>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
