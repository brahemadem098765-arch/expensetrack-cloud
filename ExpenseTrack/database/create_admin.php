<?php
/**
 * Création (ou promotion) du premier administrateur — CLI uniquement, mot de passe saisi à l'invite
 * (jamais écrit dans un fichier).   Usage :  php database/create_admin.php
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI uniquement.'); }
require __DIR__ . '/../config/database.php';

function ask(string $q, bool $hidden = false): string {
    echo $q;
    $tty = $hidden && DIRECTORY_SEPARATOR === '/' && function_exists('shell_exec');
    if ($tty) shell_exec('stty -echo 2>/dev/null');
    $v = trim((string)fgets(STDIN));
    if ($tty) { shell_exec('stty echo 2>/dev/null'); echo "\n"; }
    return $v;
}
$pdo = db();
echo "=== Création d'un administrateur ExpenseTrack ===\n";
$email = strtolower(ask('Email : '));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) exit("Email invalide.\n");

$s = $pdo->prepare('SELECT id,name,role FROM users WHERE email=?'); $s->execute([$email]); $u = $s->fetch();
if ($u) {
    if ($u['role'] === 'admin') exit("Ce compte est déjà administrateur.\n");
    if (strtolower(ask("Le compte « {$u['name']} » existe. Le promouvoir administrateur ? (oui/non) : ")) !== 'oui') exit("Annulé.\n");
    $pdo->prepare("UPDATE users SET role='admin', status='active' WHERE id=?")->execute([$u['id']]);
    exit("Compte promu administrateur.\n");
}
$name = ask('Nom complet : ');
if (mb_strlen($name) < 2 || mb_strlen($name) > 100) exit("Nom invalide.\n");
$p1 = ask('Mot de passe (12 caractères min., lettres + chiffres) : ', true);
$p2 = ask('Confirmer le mot de passe : ', true);
if ($p1 !== $p2) exit("Les mots de passe ne correspondent pas.\n");
if (strlen($p1) < 12 || !preg_match('/[A-Za-z]/', $p1) || !preg_match('/\d/', $p1)) exit("Mot de passe trop faible.\n");
$pdo->prepare("INSERT INTO users (name,email,password,role,status) VALUES (?,?,?,'admin','active')")
    ->execute([$name, $email, password_hash($p1, PASSWORD_DEFAULT)]);
echo "Administrateur créé. Connectez-vous sur login.php : vous serez redirigé vers /admin/.\n";
