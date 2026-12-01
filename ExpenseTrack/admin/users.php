<?php
require_once __DIR__ . '/includes/auth.php';
$admin = require_admin(); $aid = (int)$admin['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $back = preg_replace('/[^A-Za-z0-9_=&%.@+-]/', '', post_str('back'));
    $dest = 'users.php' . ($back !== '' ? '?' . $back : '');
    $action = post_str('action'); $id = (int)($_POST['id'] ?? 0);
    $s = db()->prepare('SELECT id,name,role,status FROM users WHERE id=?'); $s->execute([$id]); $t = $s->fetch();
    if (!$t) { flash('error', 'Utilisateur introuvable.'); redirect($dest); }
    if ($id === $aid) { flash('error', 'Vous ne pouvez pas modifier votre propre compte depuis cette page.'); redirect($dest); }
    if ($action === 'activate') {
        db()->prepare("UPDATE users SET status='active' WHERE id=?")->execute([$id]);
        flash('success', 'Compte de ' . $t['name'] . ' activé.');
    } elseif ($action === 'disable' || $action === 'delete') {
        if ($t['role'] === 'admin') { flash('error', 'Un compte administrateur ne peut pas être désactivé ou supprimé ici.'); redirect($dest); }
        if ($action === 'disable') {
            db()->prepare("UPDATE users SET status='disabled' WHERE id=?")->execute([$id]);
            flash('success', 'Compte de ' . $t['name'] . ' désactivé.');
        } else {
            $pdo = db(); $pdo->beginTransaction();
            try {
                foreach (['transactions', 'budgets', 'categories'] as $tbl) $pdo->prepare("DELETE FROM $tbl WHERE user_id=?")->execute([$id]);
                $pdo->prepare("DELETE FROM users WHERE id=? AND role='user'")->execute([$id]);
                $pdo->commit();
                flash('success', 'Compte de ' . $t['name'] . ' supprimé.');
            } catch (Throwable $ex) { $pdo->rollBack(); flash('error', 'Suppression impossible.'); }
        }
    }
    redirect($dest);
}

$q = trim(get_str('q')); $role = get_str('role'); $status = get_str('status');
$where = ['1=1']; $p = [];
if ($q !== '') { $like = '%' . addcslashes($q, '%_\\') . '%'; $where[] = '(name LIKE ? OR email LIKE ?)'; array_push($p, $like, $like); }
if (in_array($role, ['user', 'admin'], true)) { $where[] = 'role=?'; $p[] = $role; } else $role = '';
if (in_array($status, ['active', 'disabled'], true)) { $where[] = 'status=?'; $p[] = $status; } else $status = '';
$W = implode(' AND ', $where);
$per = 10; $page = max(1, (int)($_GET['page'] ?? 1));
$s = db()->prepare("SELECT COUNT(*) FROM users WHERE $W"); $s->execute($p); $total = (int)$s->fetchColumn();
$pages = max(1, (int)ceil($total / $per)); $page = min($page, $pages);
$s = db()->prepare("SELECT id,name,email,role,status,created_at FROM users WHERE $W ORDER BY created_at DESC, id DESC LIMIT $per OFFSET " . (($page - 1) * $per));
$s->execute($p); $rows = $s->fetchAll();
$counts = db()->query("SELECT COUNT(*) t, SUM(status='active') a, SUM(status='disabled') d FROM users")->fetch();
$qsBase = ['q' => $q, 'role' => $role, 'status' => $status];
$qs = fn(array $o = []) => http_build_query(array_filter(array_merge($qsBase, $o), fn($v) => $v !== '' && $v !== null));
$back = $qs(['page' => $page > 1 ? $page : '']);
$palette = ['#2563eb', '#7c3aed', '#f97316', '#16a34a', '#0f1f3d', '#db2777'];

$pageTitle = 'Users Management'; $active = 'users';
include __DIR__ . '/includes/header.php';
?>
<section class="grid kpis small">
  <div class="card stat mini"><small>Total</small><strong><?= (int)$counts['t'] ?></strong></div>
  <div class="card stat mini"><small>Actifs</small><strong class="pos"><?= (int)$counts['a'] ?></strong></div>
  <div class="card stat mini"><small>Désactivés</small><strong class="neg"><?= (int)$counts['d'] ?></strong></div>
</section>

<form class="filters card" method="get">
  <div class="search-inline"><i data-lucide="search"></i><input type="search" name="q" placeholder="Nom ou email…" value="<?= e($q) ?>" maxlength="100"></div>
  <select name="role"><option value="">Tous les rôles</option><option value="user" <?= $role === 'user' ? 'selected' : '' ?>>User</option><option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option></select>
  <select name="status"><option value="">Tous les statuts</option><option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Actif</option><option value="disabled" <?= $status === 'disabled' ? 'selected' : '' ?>>Désactivé</option></select>
  <button class="btn btn-primary" type="submit">Filtrer</button>
  <a class="btn btn-ghost" href="users.php">Réinitialiser</a>
</form>

<div class="card table-card">
<?php if ($rows): ?>
  <div class="table-wrap"><table class="users-table">
    <thead><tr><th>Utilisateur</th><th>Inscription</th><th>Rôle</th><th>Statut</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $self = (int)$r['id'] === $aid; $isAdm = $r['role'] === 'admin'; ?>
      <tr>
        <td><div class="u-cell"><span class="avatar" style="background:<?= $palette[$r['id'] % count($palette)] ?>"><?= e(mb_strtoupper(mb_substr($r['name'], 0, 1))) ?></span>
          <div><strong><?= e($r['name']) ?><?= $self ? ' <span class="you">Vous</span>' : '' ?></strong><small class="block muted"><?= e($r['email']) ?></small></div></div></td>
        <td><?= e(date('d/m/Y', strtotime($r['created_at']))) ?></td>
        <td><span class="badge role-<?= e($r['role']) ?>"><?= $isAdm ? 'Admin' : 'User' ?></span></td>
        <td><span class="badge st-<?= e($r['status']) ?>"><span class="bdot"></span><?= $r['status'] === 'active' ? 'Actif' : 'Désactivé' ?></span></td>
        <td class="r actions">
          <button class="icon-btn view-user" type="button" title="Voir les informations" data-id="<?= (int)$r['id'] ?>"><i data-lucide="eye"></i></button>
          <?php if (!$self): ?>
            <?php if ($r['status'] === 'disabled'): ?>
              <form method="post" class="inline" data-confirm-modal="Réactiver le compte de <?= e($r['name']) ?> ? L'utilisateur pourra à nouveau se connecter." data-confirm-title="Activer le compte" data-confirm-label="Activer" data-variant="ok">
                <?= csrf_field() ?><input type="hidden" name="action" value="activate"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
                <button class="icon-btn ok" title="Activer"><i data-lucide="user-check"></i></button></form>
            <?php elseif (!$isAdm): ?>
              <form method="post" class="inline" data-confirm-modal="Désactiver le compte de <?= e($r['name']) ?> ? Il ne pourra plus se connecter, ses données sont conservées." data-confirm-title="Désactiver le compte" data-confirm-label="Désactiver" data-variant="warn">
                <?= csrf_field() ?><input type="hidden" name="action" value="disable"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
                <button class="icon-btn warn" title="Désactiver"><i data-lucide="user-x"></i></button></form>
            <?php endif; ?>
            <?php if (!$isAdm): ?>
              <form method="post" class="inline" data-confirm-modal="Supprimer définitivement le compte de <?= e($r['name']) ?> ainsi que toutes ses données (transactions, budgets) ? Cette action est irréversible." data-confirm-title="Supprimer le compte" data-confirm-label="Supprimer" data-variant="danger">
                <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
                <button class="icon-btn danger" title="Supprimer"><i data-lucide="trash-2"></i></button></form>
            <?php endif; ?>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <div class="pager">
    <?php if ($page > 1): ?><a class="btn btn-ghost" href="?<?= e($qs(['page' => $page - 1])) ?>">← Précédent</a><?php endif; ?>
    <span><?= $total ?> utilisateur<?= $total > 1 ? 's' : '' ?> · Page <?= $page ?> / <?= $pages ?></span>
    <?php if ($page < $pages): ?><a class="btn btn-ghost" href="?<?= e($qs(['page' => $page + 1])) ?>">Suivant →</a><?php endif; ?>
  </div>
<?php else: ?>
  <div class="empty"><i data-lucide="users"></i><p>Aucun utilisateur ne correspond à votre recherche.</p><a class="btn btn-ghost" href="users.php">Réinitialiser les filtres</a></div>
<?php endif; ?>
</div>

<div class="modal" id="userModal" aria-hidden="true">
  <div class="modal-box">
    <div class="modal-head"><h3>Informations de l'utilisateur</h3><button class="icon-btn" type="button" data-close><i data-lucide="x"></i></button></div>
    <div id="userDetail" class="detail-list">
      <div class="detail-state muted" id="userState">Chargement…</div>
      <dl hidden id="userDl">
        <div><dt>Nom complet</dt><dd data-f="name"></dd></div>
        <div><dt>Email</dt><dd data-f="email"></dd></div>
        <div><dt>Rôle</dt><dd data-f="role"></dd></div>
        <div><dt>Statut</dt><dd data-f="status"></dd></div>
        <div><dt>Inscription</dt><dd data-f="created_at"></dd></div>
        <div><dt>Dernière connexion</dt><dd data-f="last_login_at"></dd></div>
        <div><dt>Transactions enregistrées</dt><dd data-f="transactions_count"></dd></div>
        <div><dt>Budgets</dt><dd data-f="budgets_count"></dd></div>
        <div><dt>Catégories personnelles</dt><dd data-f="categories_count"></dd></div>
      </dl>
    </div>
    <p class="muted tiny"><i data-lucide="lock"></i> Les montants et le détail des transactions sont privés et ne sont jamais affichés.</p>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
