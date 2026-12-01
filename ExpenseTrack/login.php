<?php
require_once __DIR__ . '/includes/auth.php';
redirect_if_logged();
$error = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim(post_str('email')));
    $pass = post_str('password');
    $_SESSION['attempts'] = ($_SESSION['attempts'] ?? 0) + 1;
    if (($_SESSION['attempts'] > 5) && (time() - ($_SESSION['last_attempt'] ?? 0) < 60)) {
        $error = 'Trop de tentatives. Réessayez dans une minute.';
    } elseif ($email === '' || $pass === '') {
        $error = 'Veuillez renseigner votre email et votre mot de passe.';
    } else {
        $_SESSION['last_attempt'] = time();
        $s = db()->prepare('SELECT id,password,role,status FROM users WHERE email=?');
        $s->execute([$email]);
        $u = $s->fetch();
        if ($u && password_verify($pass, $u['password'])) {
            if ($u['status'] !== 'active') {
                $error = 'Ce compte est désactivé. Contactez l\'administrateur.';
            } else {
                if (password_needs_rehash($u['password'], PASSWORD_DEFAULT)) {
                    db()->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
                }
                login_user((int)$u['id']);
                $_SESSION['attempts'] = 0;
                redirect($u['role'] === 'admin' ? 'admin/index.php' : 'dashboard.php');
            }
        } else {
            $error = 'Email ou mot de passe incorrect.';
        }
    }
}
if (!$error && ($fl = flash())) $error = $fl['msg'];
$title = 'Connexion'; include __DIR__ . '/includes/auth_head.php';
?>
<h2>Bon retour 👋</h2>
<p class="muted">Connectez-vous pour accéder à vos finances.</p>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<form method="post" novalidate>
  <?= csrf_field() ?>
  <label>Email<input type="email" name="email" value="<?= e($email) ?>" required autocomplete="email" autofocus></label>
  <label>Mot de passe<input type="password" name="password" required autocomplete="current-password"></label>
  <button class="btn btn-primary btn-block" type="submit">Se connecter</button>
</form>
<p class="muted center">Pas encore de compte ? <a href="register.php">Créer un compte</a></p>
<?php include __DIR__ . '/includes/auth_foot.php'; ?>
