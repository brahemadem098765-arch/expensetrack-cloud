<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login(); $uid = (int)$user['id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post_str('action');
    if ($action === 'info') {
        $name = trim(post_str('name')); $email = strtolower(trim(post_str('email')));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors['name'] = 'Le nom doit contenir 2 à 100 caractères.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) $errors['email'] = 'Adresse email invalide.';
        if (!$errors) {
            $s = db()->prepare('SELECT 1 FROM users WHERE email=? AND id<>?'); $s->execute([$email, $uid]);
            if ($s->fetch()) $errors['email'] = 'Cet email est déjà utilisé.';
        }
        if (!$errors) {
            db()->prepare('UPDATE users SET name=?, email=? WHERE id=?')->execute([$name, $email, $uid]);
            flash('success', 'Informations mises à jour.'); redirect('profile.php');
        }
        $user['name'] = $name; $user['email'] = $email;
    } elseif ($action === 'password') {
        $cur = post_str('current'); $new = post_str('new'); $conf = post_str('confirm');
        $s = db()->prepare('SELECT password FROM users WHERE id=?'); $s->execute([$uid]);
        if (!password_verify($cur, (string)$s->fetchColumn())) $errors['current'] = 'Mot de passe actuel incorrect.';
        if (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) $errors['new'] = 'Minimum 8 caractères, avec des lettres et des chiffres.';
        if ($new !== $conf) $errors['confirm'] = 'Les mots de passe ne correspondent pas.';
        if (!$errors) {
            db()->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
            session_regenerate_id(true);
            flash('success', 'Mot de passe modifié.'); redirect('profile.php');
        }
    }
}
$s = db()->prepare('SELECT (SELECT COUNT(*) FROM transactions WHERE user_id=?) tx, (SELECT COUNT(*) FROM budgets WHERE user_id=?) bg');
$s->execute([$uid, $uid]); $cnt = $s->fetch();
$err = fn($k) => isset($errors[$k]) ? '<small class="field-error">' . e($errors[$k]) . '</small>' : '';
$pageTitle = 'Profil'; $active = 'profile';
include __DIR__ . '/includes/header.php';
?>
<section class="grid two">
  <div class="card">
    <div class="card-head"><h3>Informations du compte</h3></div>
    <div class="info-list">
      <div><small>Membre depuis</small><strong><?= e(date('d/m/Y', strtotime($user['created_at']))) ?></strong></div>
      <div><small>Transactions</small><strong><?= (int)$cnt['tx'] ?></strong></div>
      <div><small>Budgets</small><strong><?= (int)$cnt['bg'] ?></strong></div>
    </div>
    <form method="post" novalidate>
      <?= csrf_field() ?><input type="hidden" name="action" value="info">
      <label>Nom complet<input name="name" value="<?= e($user['name']) ?>" required maxlength="100"><?= $err('name') ?></label>
      <label>Email<input type="email" name="email" value="<?= e($user['email']) ?>" required><?= $err('email') ?></label>
      <button class="btn btn-primary" type="submit">Enregistrer</button>
    </form>
  </div>
  <div class="card">
    <div class="card-head"><h3>Changer le mot de passe</h3></div>
    <form method="post" novalidate>
      <?= csrf_field() ?><input type="hidden" name="action" value="password">
      <label>Mot de passe actuel<input type="password" name="current" required autocomplete="current-password"><?= $err('current') ?></label>
      <label>Nouveau mot de passe<input type="password" name="new" required minlength="8" autocomplete="new-password"><?= $err('new') ?></label>
      <label>Confirmer<input type="password" name="confirm" required autocomplete="new-password"><?= $err('confirm') ?></label>
      <button class="btn btn-primary" type="submit">Mettre à jour</button>
    </form>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
