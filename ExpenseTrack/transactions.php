<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login(); $uid = (int)$user['id'];
$cats = user_categories($uid);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post_str('action');
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'delete') {
        $s = db()->prepare('DELETE FROM transactions WHERE id=? AND user_id=?'); $s->execute([$id, $uid]);
        flash($s->rowCount() ? 'success' : 'error', $s->rowCount() ? 'Transaction supprimée.' : 'Transaction introuvable.');
        redirect('transactions.php');
    }
    if ($action === 'save') {
        $title = trim(post_str('title'));
        $amount = parse_amount($_POST['amount'] ?? '');
        $type = $_POST['type'] ?? '';
        $cid = (int)($_POST['category_id'] ?? 0);
        $date = post_str('transaction_date');
        $desc = trim(post_str('description'));
        $cat = get_category($uid, $cid);
        $err = null;
        if ($title === '' || mb_strlen($title) > 120) $err = 'Le titre est obligatoire (120 caractères max).';
        elseif ($amount === null) $err = 'Montant invalide (nombre positif, 3 décimales max).';
        elseif (!in_array($type, ['income', 'expense'], true)) $err = 'Type invalide.';
        elseif (!$cat || ($cat['type'] !== 'both' && $cat['type'] !== $type)) $err = 'Catégorie invalide pour ce type de transaction.';
        elseif (!valid_date($date)) $err = 'Date invalide.';
        elseif (mb_strlen($desc) > 1000) $err = 'Description trop longue (1000 max).';
        if ($err) { flash('error', $err); redirect('transactions.php'); }
        $desc = $desc === '' ? null : $desc;
        if ($id > 0) {
            $s = db()->prepare('UPDATE transactions SET title=?,amount=?,type=?,category_id=?,transaction_date=?,description=? WHERE id=? AND user_id=?');
            $s->execute([$title, $amount, $type, $cid, $date, $desc, $id, $uid]);
            flash('success', 'Transaction modifiée.');
        } else {
            db()->prepare('INSERT INTO transactions (user_id,category_id,title,amount,type,transaction_date,description) VALUES (?,?,?,?,?,?,?)')
                ->execute([$uid, $cid, $title, $amount, $type, $date, $desc]);
            flash('success', 'Transaction ajoutée.');
        }
        redirect('transactions.php');
    }
    redirect('transactions.php');
}

// Filtres
$q = trim(get_str('q')); $ftype = get_str('type') ?: ''; $fcat = (int)($_GET['category'] ?? 0);
$fromD = get_str('from') ?: ''; $toD = get_str('to') ?: '';
$where = ['t.user_id = ?']; $p = [$uid];
if ($q !== '') { $where[] = '(t.title LIKE ? OR t.description LIKE ?)'; $like = '%' . addcslashes($q, '%_\\') . '%'; array_push($p, $like, $like); }
if (in_array($ftype, ['income', 'expense'], true)) { $where[] = 't.type = ?'; $p[] = $ftype; } else $ftype = '';
if ($fcat > 0) { $where[] = 't.category_id = ?'; $p[] = $fcat; }
if ($fromD !== '' && valid_date($fromD)) { $where[] = 't.transaction_date >= ?'; $p[] = $fromD; } else $fromD = '';
if ($toD !== '' && valid_date($toD)) { $where[] = 't.transaction_date <= ?'; $p[] = $toD; } else $toD = '';
$W = implode(' AND ', $where);

$per = 15; $page = max(1, (int)($_GET['page'] ?? 1));
$s = db()->prepare("SELECT COUNT(*) FROM transactions t WHERE $W"); $s->execute($p);
$total = (int)$s->fetchColumn(); $pages = max(1, (int)ceil($total / $per)); $page = min($page, $pages);
$s = db()->prepare("SELECT t.*, c.name cat, c.color FROM transactions t JOIN categories c ON c.id=t.category_id WHERE $W
    ORDER BY t.transaction_date DESC, t.id DESC LIMIT $per OFFSET " . (($page - 1) * $per));
$s->execute($p); $rows = $s->fetchAll();
$s = db()->prepare("SELECT COALESCE(SUM(CASE WHEN t.type='income' THEN t.amount END),0) i, COALESCE(SUM(CASE WHEN t.type='expense' THEN t.amount END),0) x FROM transactions t WHERE $W");
$s->execute($p); $sum = $s->fetch();

$qs = fn(array $o = []) => http_build_query(array_filter(array_merge(['q' => $q, 'type' => $ftype, 'category' => $fcat ?: '', 'from' => $fromD, 'to' => $toD], $o), fn($v) => $v !== '' && $v !== null));
$pageTitle = 'Transactions'; $active = 'transactions';
include __DIR__ . '/includes/header.php';
?>
<div class="page-actions">
  <form class="filters card" method="get">
    <input type="search" name="q" placeholder="Rechercher…" value="<?= e($q) ?>">
    <select name="type"><option value="">Tous types</option><option value="income" <?= $ftype === 'income' ? 'selected' : '' ?>>Revenus</option><option value="expense" <?= $ftype === 'expense' ? 'selected' : '' ?>>Dépenses</option></select>
    <select name="category"><option value="0">Toutes catégories</option>
      <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $fcat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select>
    <input type="date" name="from" value="<?= e($fromD) ?>" title="Du"><input type="date" name="to" value="<?= e($toD) ?>" title="Au">
    <button class="btn btn-primary" type="submit">Filtrer</button>
    <a class="btn btn-ghost" href="transactions.php">Réinitialiser</a>
  </form>
  <button class="btn btn-primary" id="addTx" type="button"><i data-lucide="plus"></i>Nouvelle transaction</button>
</div>

<div class="grid kpis small">
  <div class="card kpi"><small>Résultats</small><strong><?= $total ?></strong></div>
  <div class="card kpi"><small>Revenus (filtre)</small><strong class="pos"><?= money($sum['i']) ?></strong></div>
  <div class="card kpi"><small>Dépenses (filtre)</small><strong class="neg"><?= money($sum['x']) ?></strong></div>
</div>

<div class="card table-card">
<?php if ($rows): ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Date</th><th>Titre</th><th>Catégorie</th><th>Type</th><th class="r">Montant</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e(date('d/m/Y', strtotime($r['transaction_date']))) ?></td>
        <td><strong><?= e($r['title']) ?></strong><?php if ($r['description']): ?><small class="block muted"><?= e(mb_strimwidth($r['description'], 0, 70, '…')) ?></small><?php endif; ?></td>
        <td><span class="dot" style="background:<?= e($r['color']) ?>"></span> <?= e($r['cat']) ?></td>
        <td><span class="badge <?= $r['type'] ?>"><?= $r['type'] === 'income' ? 'Revenu' : 'Dépense' ?></span></td>
        <td class="r amount <?= $r['type'] === 'income' ? 'pos' : 'neg' ?>"><?= $r['type'] === 'income' ? '+' : '−' ?><?= money($r['amount']) ?></td>
        <td class="r actions">
          <button class="icon-btn edit-tx" type="button" title="Modifier"
            data-id="<?= (int)$r['id'] ?>" data-title="<?= e($r['title']) ?>" data-amount="<?= e(rtrim(rtrim($r['amount'], '0'), '.')) ?>"
            data-type="<?= e($r['type']) ?>" data-category="<?= (int)$r['category_id'] ?>" data-date="<?= e($r['transaction_date']) ?>" data-description="<?= e($r['description'] ?? '') ?>"><i data-lucide="pencil"></i></button>
          <form method="post" class="inline" data-confirm="Supprimer cette transaction ?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="icon-btn danger" title="Supprimer"><i data-lucide="trash-2"></i></button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php if ($pages > 1): ?>
  <div class="pager">
    <?php if ($page > 1): ?><a class="btn btn-ghost" href="?<?= e($qs(['page' => $page - 1])) ?>">← Précédent</a><?php endif; ?>
    <span>Page <?= $page ?> / <?= $pages ?></span>
    <?php if ($page < $pages): ?><a class="btn btn-ghost" href="?<?= e($qs(['page' => $page + 1])) ?>">Suivant →</a><?php endif; ?>
  </div>
  <?php endif; ?>
<?php else: ?>
  <div class="empty"><i data-lucide="inbox"></i><p><?= ($q || $ftype || $fcat || $fromD || $toD) ? 'Aucune transaction ne correspond à vos filtres.' : 'Vous n\'avez pas encore de transactions.' ?></p></div>
<?php endif; ?>
</div>

<div class="modal" id="txModal" aria-hidden="true">
  <div class="modal-box">
    <div class="modal-head"><h3 id="txModalTitle">Nouvelle transaction</h3><button class="icon-btn" type="button" data-close><i data-lucide="x"></i></button></div>
    <form method="post" id="txForm">
      <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" id="tx_id" value="0">
      <div class="seg" id="typeSeg">
        <label><input type="radio" name="type" value="expense" checked><span>Dépense</span></label>
        <label><input type="radio" name="type" value="income"><span>Revenu</span></label>
      </div>
      <label>Titre<input name="title" id="tx_title" required maxlength="120"></label>
      <div class="row2">
        <label>Montant (DT)<input name="amount" id="tx_amount" inputmode="decimal" required placeholder="0.000"></label>
        <label>Date<input type="date" name="transaction_date" id="tx_date" required value="<?= date('Y-m-d') ?>"></label>
      </div>
      <label>Catégorie<select name="category_id" id="tx_category" required>
        <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" data-type="<?= e($c['type']) ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></label>
      <label>Description (facultatif)<textarea name="description" id="tx_description" rows="3" maxlength="1000"></textarea></label>
      <div class="modal-foot"><button class="btn btn-ghost" type="button" data-close>Annuler</button><button class="btn btn-primary" type="submit">Enregistrer</button></div>
    </form>
  </div>
</div>
<script>window.ET_OPEN_NEW = <?= isset($_GET['new']) ? 'true' : 'false' ?>;</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
