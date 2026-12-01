<?php
require_once __DIR__ . '/includes/auth.php';
redirect_if_logged();
$errors = []; $name = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim(post_str('name'));
    $email = strtolower(trim(post_str('email')));
    $pass = post_str('password');
    $conf = post_str('confirm');
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors['name'] = 'Le nom doit contenir 2 à 100 caractères.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) $errors['email'] = 'Adresse email invalide.';
    if (strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) $errors['password'] = 'Minimum 8 caractères, avec des lettres et des chiffres.';
    if ($pass !== $conf) $errors['confirm'] = 'Les mots de passe ne correspondent pas.';
    if (!$errors) {
        $s = db()->prepare('SELECT 1 FROM users WHERE email=?'); $s->execute([$email]);
        if ($s->fetch()) $errors['email'] = 'Cet email est déjà utilisé.';
    }
    if (!$errors) {
        try {
            db()->prepare("INSERT INTO users (name,email,password,role,status) VALUES (?,?,?,'user','active')")
                ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            login_user((int)db()->lastInsertId());
            flash('success', 'Bienvenue sur ExpenseTrack ! Ajoutez votre première transaction.');
            redirect('dashboard.php');
        } catch (PDOException $ex) {
            $errors['email'] = 'Cet email est déjà utilisé.';
        }
    }
}
$title = 'Inscription'; include __DIR__ . '/includes/auth_head.php';
$err = fn($k) => isset($errors[$k]) ? '<small class="field-error">' . e($errors[$k]) . '</small>' : '';
?>
<h2>Créer un compte</h2>
<p class="muted">Commencez à suivre vos finances en quelques secondes.</p>
<form method="post" novalidate>
  <?= csrf_field() ?>
  <label>Nom complet<input name="name" value="<?= e($name) ?>" required maxlength="100" autocomplete="name"><?= $err('name') ?></label>
  <label>Email<input type="email" name="email" value="<?= e($email) ?>" required autocomplete="email"><?= $err('email') ?></label>
  <label>Mot de passe<input type="password" name="password" required minlength="8" autocomplete="new-password"><?= $err('password') ?></label>
  <label>Confirmer le mot de passe<input type="password" name="confirm" required autocomplete="new-password"><?= $err('confirm') ?></label>
  <button class="btn btn-primary btn-block" type="submit">Créer mon compte</button>
</form>
<p class="muted center">Déjà inscrit ? <a href="login.php">Se connecter</a></p>
<?php include __DIR__ . '/includes/auth_foot.php'; ?>
