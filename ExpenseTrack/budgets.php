<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login(); $uid = (int)$user['id'];

$m = (int)($_GET['month'] ?? date('n')); $y = (int)($_GET['year'] ?? date('Y'));
if ($m < 1 || $m > 12) $m = (int)date('n');
if ($y < 2000 || $y > 2100) $y = (int)date('Y');
$back = "budgets.php?month=$m&year=$y";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post_str('action'); $id = (int)($_POST['id'] ?? 0);
    if ($action === 'delete') {
        $s = db()->prepare('DELETE FROM budgets WHERE id=? AND user_id=?'); $s->execute([$id, $uid]);
        flash($s->rowCount() ? 'success' : 'error', $s->rowCount() ? 'Budget supprimé.' : 'Budget introuvable.');
        redirect($back);
    }
    if ($action === 'save') {
        $cid = (int)($_POST['category_id'] ?? 0);
        $amount = parse_amount($_POST['amount'] ?? '');
        $bm = (int)($_POST['month'] ?? 0); $by = (int)($_POST['year'] ?? 0);
        $cat = get_category($uid, $cid);
        $err = null;
        if (!$cat || $cat['type'] === 'income') $err = 'Choisissez une catégorie de dépenses valide.';
        elseif ($amount === null) $err = 'Limite invalide (nombre positif).';
        elseif ($bm < 1 || $bm > 12 || $by < 2000 || $by > 2100) $err = 'Période invalide.';
        if ($err) { flash('error', $err); redirect($back); }
        try {
            if ($id > 0) {
                db()->prepare('UPDATE budgets SET category_id=?, amount=?, month=?, year=? WHERE id=? AND user_id=?')->execute([$cid, $amount, $bm, $by, $id, $uid]);
                flash('success', 'Budget modifié.');
            } else {
                db()->prepare('INSERT INTO budgets (user_id,category_id,amount,month,year) VALUES (?,?,?,?,?)')->execute([$uid, $cid, $amount, $bm, $by]);
                flash('success', 'Budget créé.');
            }
        } catch (PDOException $ex) {
            flash('error', 'Un budget existe déjà pour cette catégorie et cette période.');
        }
        redirect("budgets.php?month=$bm&year=$by");
    }
    redirect($back);
}

$from = sprintf('%04d-%02d-01', $y, $m); $to = date('Y-m-t', strtotime($from));
$s = db()->prepare("SELECT b.*, c.name cat, c.color,
    (SELECT COALESCE(SUM(t.amount),0) FROM transactions t WHERE t.user_id=b.user_id AND t.category_id=b.category_id AND t.type='expense' AND t.transaction_date BETWEEN ? AND ?) AS spent
    FROM budgets b JOIN categories c ON c.id=b.category_id WHERE b.user_id=? AND b.month=? AND b.year=? ORDER BY c.name");
$s->execute([$from, $to, $uid, $m, $y]); $budgets = $s->fetchAll();
$cats = array_values(array_filter(user_categories($uid), fn($c) => $c['type'] !== 'income'));

$pageTitle = 'Budgets'; $active = 'budgets';
include __DIR__ . '/includes/header.php';
?>
<div class="page-actions">
  <form class="filters card" method="get">
    <select name="month"><?php for ($i = 1; $i <= 12; $i++): ?><option value="<?= $i ?>" <?= $i === $m ? 'selected' : '' ?>><?= MONTHS_FR[$i] ?></option><?php endfor; ?></select>
    <select name="year"><?php for ($i = (int)date('Y') - 3; $i <= (int)date('Y') + 2; $i++): ?><option <?= $i === $y ? 'selected' : '' ?>><?= $i ?></option><?php endfor; ?></select>
    <button class="btn btn-primary" type="submit">Afficher</button>
  </form>
  <button class="btn btn-primary" id="addBudget" type="button"><i data-lucide="plus"></i>Nouveau budget</button>
</div>

<?php if ($budgets): ?>
<div class="grid budgets">
<?php foreach ($budgets as $b):
  $spent = (float)$b['spent']; $amt = (float)$b['amount']; $pct = $amt > 0 ? $spent / $amt * 100 : 0;
  $cls = $pct > 100 ? 'over' : ($pct >= 80 ? 'warn' : 'ok'); $left = $amt - $spent; ?>
  <div class="card budget">
    <div class="card-head"><h3><span class="dot" style="background:<?= e($b['color']) ?>"></span> <?= e($b['cat']) ?></h3>
      <div class="actions">
        <button class="icon-btn edit-budget" type="button" title="Modifier" data-id="<?= (int)$b['id'] ?>" data-category="<?= (int)$b['category_id'] ?>" data-amount="<?= e(rtrim(rtrim($b['amount'], '0'), '.')) ?>" data-month="<?= (int)$b['month'] ?>" data-year="<?= (int)$b['year'] ?>"><i data-lucide="pencil"></i></button>
        <form method="post" class="inline" data-confirm="Supprimer ce budget ?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><button class="icon-btn danger" title="Supprimer"><i data-lucide="trash-2"></i></button></form>
      </div></div>
    <?php if ($pct > 100): ?><div class="alert alert-error mini"><i data-lucide="octagon-alert"></i> Budget dépassé de <?= money($spent - $amt) ?></div>
    <?php elseif ($pct >= 80): ?><div class="alert alert-warn mini"><i data-lucide="triangle-alert"></i> Attention : <?= round($pct) ?> % du budget atteint</div><?php endif; ?>
    <div class="progress"><span class="<?= $cls ?>" style="width:<?= min(100, round($pct, 1)) ?>%"></span></div>
    <div class="budget-meta"><span><?= round($pct, 1) ?> %</span><span class="muted">Limite : <?= money($amt) ?></span></div>
    <div class="budget-nums"><div><small>Dépensé</small><strong class="neg"><?= money($spent) ?></strong></div><div><small>Restant</small><strong class="<?= $left >= 0 ? 'pos' : 'neg' ?>"><?= money($left) ?></strong></div></div>
  </div>
<?php endforeach; ?>
</div>
<?php else: ?>
<div class="card empty"><i data-lucide="wallet"></i><p>Aucun budget pour <?= e(MONTHS_FR[$m]) ?> <?= $y ?>.</p><button class="btn btn-primary" type="button" id="addBudget2">Créer un budget</button></div>
<?php endif; ?>

<div class="modal" id="budgetModal" aria-hidden="true">
  <div class="modal-box">
    <div class="modal-head"><h3 id="budgetModalTitle">Nouveau budget</h3><button class="icon-btn" type="button" data-close><i data-lucide="x"></i></button></div>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" id="b_id" value="0">
      <label>Catégorie<select name="category_id" id="b_category" required>
        <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></label>
      <label>Limite de dépenses (DT)<input name="amount" id="b_amount" inputmode="decimal" required placeholder="0.000"></label>
      <div class="row2">
        <label>Mois<select name="month" id="b_month"><?php for ($i = 1; $i <= 12; $i++): ?><option value="<?= $i ?>" <?= $i === $m ? 'selected' : '' ?>><?= MONTHS_FR[$i] ?></option><?php endfor; ?></select></label>
        <label>Année<select name="year" id="b_year"><?php for ($i = (int)date('Y') - 3; $i <= (int)date('Y') + 2; $i++): ?><option <?= $i === $y ? 'selected' : '' ?>><?= $i ?></option><?php endfor; ?></select></label>
      </div>
      <div class="modal-foot"><button class="btn btn-ghost" type="button" data-close>Annuler</button><button class="btn btn-primary" type="submit">Enregistrer</button></div>
    </form>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
