<?php
// Crée le compte de démonstration + données (CLI uniquement) :  php database/seed_demo.php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI uniquement.'); }
require __DIR__ . '/../config/database.php';
$pdo = db();
$email = 'demo@expensetrack.tn';
$password = 'Demo@2026!';
if ($pdo->query("SELECT 1 FROM users WHERE email=" . $pdo->quote($email))->fetch()) { exit("Le compte démo existe déjà.\n"); }
$pdo->beginTransaction();
$pdo->prepare('INSERT INTO users (name,email,password) VALUES (?,?,?)')
    ->execute(['Utilisateur Démo', $email, password_hash($password, PASSWORD_DEFAULT)]);
$uid = (int)$pdo->lastInsertId();
$cat = [];
foreach ($pdo->query('SELECT id,name FROM categories WHERE user_id IS NULL') as $r) $cat[$r['name']] = (int)$r['id'];
$ins = $pdo->prepare('INSERT INTO transactions (user_id,category_id,title,amount,type,transaction_date,description) VALUES (?,?,?,?,?,?,?)');
mt_srand(42);
for ($m = 5; $m >= 0; $m--) {
    $base = new DateTime('first day of this month'); $base->modify("-$m month");
    $d = fn(int $day) => (clone $base)->setDate((int)$base->format('Y'), (int)$base->format('n'), min($day, 28))->format('Y-m-d');
    $ins->execute([$uid,$cat['Salary'],'Salaire mensuel',2400,'income',$d(1),'Virement employeur']);
    if ($m % 2 == 0) $ins->execute([$uid,$cat['Freelance'],'Mission freelance',mt_rand(300,700),'income',$d(15),null]);
    $ins->execute([$uid,$cat['Bills'],'Loyer',700,'expense',$d(3),null]);
    $ins->execute([$uid,$cat['Bills'],'STEG / SONEDE',mt_rand(90,140),'expense',$d(8),null]);
    $ins->execute([$uid,$cat['Food'],'Courses supermarché',mt_rand(120,200),'expense',$d(6),null]);
    $ins->execute([$uid,$cat['Food'],'Restaurant',mt_rand(40,90),'expense',$d(18),null]);
    $ins->execute([$uid,$cat['Transport'],'Carburant',mt_rand(80,130),'expense',$d(10),null]);
    $ins->execute([$uid,$cat['Shopping'],'Vêtements',mt_rand(60,220),'expense',$d(20),null]);
    $ins->execute([$uid,$cat['Entertainment'],'Cinéma & sorties',mt_rand(30,90),'expense',$d(22),null]);
    if ($m % 3 == 0) $ins->execute([$uid,$cat['Health'],'Pharmacie',mt_rand(25,80),'expense',$d(12),null]);
    if ($m % 2 == 1) $ins->execute([$uid,$cat['Education'],'Cours en ligne',mt_rand(50,120),'expense',$d(14),null]);
}
$b = $pdo->prepare('INSERT INTO budgets (user_id,category_id,amount,month,year) VALUES (?,?,?,?,?)');
foreach (['Food'=>300,'Transport'=>120,'Shopping'=>150,'Entertainment'=>80,'Bills'=>850] as $n=>$a)
    $b->execute([$uid,$cat[$n],$a,(int)date('n'),(int)date('Y')]);
$pdo->commit();
echo "Compte démo créé.\nEmail : $email\nMot de passe : $password\n";
