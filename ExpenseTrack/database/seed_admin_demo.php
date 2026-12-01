<?php
/**
 * OPTIONNEL – génère des utilisateurs et transactions de DÉMONSTRATION (emails @example.test, mot de passe aléatoire
 * inutilisable) pour visualiser les graphiques admin. Supprimables ensuite depuis Users Management.
 * Usage : php database/seed_admin_demo.php
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI uniquement.'); }
require __DIR__ . '/../config/database.php';
$pdo = db();
if ($pdo->query("SELECT 1 FROM users WHERE email LIKE '%@example.test' LIMIT 1")->fetch()) exit("Données de démo admin déjà présentes.\n");
$cat = []; foreach ($pdo->query('SELECT id,name,type FROM categories WHERE user_id IS NULL') as $r) $cat[$r['type']][] = (int)$r['id'];
$exp = array_merge($cat['expense'] ?? [], $cat['both'] ?? []); $inc = array_merge($cat['income'] ?? [], $cat['both'] ?? []);
if (!$exp || !$inc) exit("Catégories prédéfinies manquantes : importez d'abord expensetrack.sql.\n");
$names = ['Amine','Sarra','Yassine','Mariem','Walid','Ines','Karim','Nour','Oussama','Hela','Fares','Rania','Bilel','Salma','Anis','Dorra','Mehdi','Asma','Hatem','Yosra','Skander','Lina','Zied','Meriem'];
mt_srand(7); $pdo->beginTransaction();
$u = $pdo->prepare('INSERT INTO users (name,email,password,role,status,created_at,last_login_at) VALUES (?,?,?,\'user\',?,?,?)');
$t = $pdo->prepare('INSERT INTO transactions (user_id,category_id,title,amount,type,transaction_date) VALUES (?,?,?,?,?,?)');
foreach ($names as $i => $n) {
    $created = new DateTime('today'); $created->modify('-' . mt_rand(0, 220) . ' days');   // ~7 mois d'historique
    $status = ($i % 8 === 7) ? 'disabled' : 'active';
    $u->execute([$n . ' Démo', strtolower($n) . $i . '@example.test', password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), $status, $created->format('Y-m-d H:i:s'), $created->format('Y-m-d H:i:s')]);
    $uid = (int)$pdo->lastInsertId();
    $days = (int)$created->diff(new DateTime('today'))->days;
    for ($k = 0, $max = mt_rand(5, 25); $k < $max; $k++) {
        $d = (clone $created)->modify('+' . mt_rand(0, $days) . ' days')->format('Y-m-d');
        if (mt_rand(1, 100) <= 25) $t->execute([$uid, $inc[array_rand($inc)], 'Revenu', mt_rand(200, 2500), 'income', $d]);
        else $t->execute([$uid, $exp[array_rand($exp)], 'Dépense', mt_rand(5, 300), 'expense', $d]);
    }
}
$pdo->commit();
echo count($names) . " utilisateurs de démonstration créés.\n";
