<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login(); $uid = (int)$user['id'];
$from = date('Y-m-01'); $to = date('Y-m-t');
$m = (int)date('n'); $y = (int)date('Y');

$t = totals($uid, $from, $to);
$income = $t['income']; $expense = $t['expense'];

// Solde disponible = tous les revenus - toutes les dépenses (jusqu'à aujourd'hui)
$s = db()->prepare("SELECT COALESCE(SUM(CASE WHEN type='income' THEN amount ELSE -amount END),0) FROM transactions WHERE user_id=? AND transaction_date <= ?");
$s->execute([$uid, date('Y-m-d')]);
$balance = (float)$s->fetchColumn();

// Budgets du mois : total alloué et dépensé dans les catégories budgétées
$s = db()->prepare("SELECT b.amount,
    (SELECT COALESCE(SUM(t.amount),0) FROM transactions t WHERE t.user_id=b.user_id AND t.category_id=b.category_id AND t.type='expense' AND t.transaction_date BETWEEN ? AND ?) AS spent
    FROM budgets b WHERE b.user_id=? AND b.month=? AND b.year=?");
$s->execute([$from, $to, $uid, $m, $y]);
$budgetTotal = 0.0; $budgetSpent = 0.0;
foreach ($s->fetchAll() as $row) { $budgetTotal += (float)$row['amount']; $budgetSpent += (float)$row['spent']; }
$budgetLeft = $budgetTotal - $budgetSpent;
$budgetPct = $budgetTotal > 0 ? round($budgetSpent / $budgetTotal * 100, 1) : 0;

$cats = expenses_by_category($uid, $from, $to);
$top = $cats[0] ?? null;
$series = monthly_series($uid, new DateTime('first day of -5 months'), new DateTime($to));

$s = db()->prepare("SELECT t.*, c.name cat, c.color FROM transactions t JOIN categories c ON c.id=t.category_id
    WHERE t.user_id=? ORDER BY t.transaction_date DESC, t.id DESC LIMIT 6");
$s->execute([$uid]); $recent = $s->fetchAll();

$pageTitle = 'Dashboard'; $active = 'dashboard'; $withCharts = true;
include __DIR__ . '/includes/header.php';
?>
<p class="muted"><?= e(MONTHS_FR[$m]) ?> <?= $y ?></p>
<section class="grid kpis">
  <div class="card kpi"><span class="kpi-icon green"><i data-lucide="arrow-down-left"></i></span><small>Revenus du mois</small><strong class="pos"><?= money($income) ?></strong></div>
  <div class="card kpi"><span class="kpi-icon red"><i data-lucide="arrow-up-right"></i></span><small>Dépenses du mois</small><strong class="neg"><?= money($expense) ?></strong></div>
  <div class="card kpi"><span class="kpi-icon navy"><i data-lucide="landmark"></i></span><small>Solde disponible</small><strong class="<?= $balance >= 0 ? 'pos' : 'neg' ?>"><?= money($balance) ?></strong></div>
  <div class="card kpi"><span class="kpi-icon amber"><i data-lucide="piggy-bank"></i></span><small>Budget restant</small>
    <?php if ($budgetTotal > 0): ?><strong class="<?= $budgetLeft >= 0 ? 'pos' : 'neg' ?>"><?= money($budgetLeft) ?></strong>
    <?php else: ?><strong class="muted">—</strong><?php endif; ?></div>
</section>

<section class="grid two">
  <div class="card">
    <div class="card-head"><h3>Budget utilisé</h3><a href="budgets.php" class="link">Gérer</a></div>
    <?php if ($budgetTotal > 0): $cls = $budgetPct > 100 ? 'over' : ($budgetPct >= 80 ? 'warn' : 'ok'); ?>
      <div class="big-pct <?= $cls ?>"><?= $budgetPct ?> %</div>
      <div class="progress"><span class="<?= $cls ?>" style="width:<?= min(100, $budgetPct) ?>%"></span></div>
      <p class="muted"><?= money($budgetSpent) ?> dépensés sur <?= money($budgetTotal) ?></p>
    <?php else: ?><div class="empty small"><p>Aucun budget défini pour ce mois.</p><a class="btn btn-primary" href="budgets.php">Créer un budget</a></div><?php endif; ?>
  </div>
  <div class="card">
    <div class="card-head"><h3>Catégorie la plus coûteuse</h3></div>
    <?php if ($top): ?>
      <div class="top-cat"><span class="dot lg" style="background:<?= e($top['color']) ?>"></span><div><strong><?= e($top['name']) ?></strong><div class="muted"><?= money($top['total']) ?> ce mois-ci<?= $expense > 0 ? ' · ' . round($top['total'] / $expense * 100) . ' % des dépenses' : '' ?></div></div></div>
    <?php else: ?><div class="empty small"><p>Pas encore de dépenses ce mois-ci.</p></div><?php endif; ?>
  </div>
</section>

<section class="grid two">
  <div class="card"><div class="card-head"><h3>Dépenses par catégorie</h3></div>
    <?php if ($cats): ?><div class="chart-box"><canvas id="catChart"></canvas></div>
    <?php else: ?><div class="empty small"><p>Aucune dépense à afficher.</p></div><?php endif; ?></div>
  <div class="card"><div class="card-head"><h3>Revenus & dépenses · 6 derniers mois</h3></div>
    <div class="chart-box"><canvas id="monthChart"></canvas></div></div>
</section>

<section class="card">
  <div class="card-head"><h3>Transactions récentes</h3><a href="transactions.php" class="link">Tout voir</a></div>
  <?php if ($recent): ?>
  <ul class="tx-list">
    <?php foreach ($recent as $r): ?>
      <li><span class="dot" style="background:<?= e($r['color']) ?>"></span>
        <div class="tx-main"><strong><?= e($r['title']) ?></strong><small><?= e($r['cat']) ?> · <?= e(date('d/m/Y', strtotime($r['transaction_date']))) ?></small></div>
        <span class="amount <?= $r['type'] === 'income' ? 'pos' : 'neg' ?>"><?= $r['type'] === 'income' ? '+' : '−' ?><?= money($r['amount']) ?></span></li>
    <?php endforeach; ?>
  </ul>
  <?php else: ?><div class="empty"><p>Aucune transaction pour le moment.</p><a class="btn btn-primary" href="transactions.php?new=1">Ajouter une transaction</a></div><?php endif; ?>
</section>
<script>window.ET = <?= json_encode(['cat' => ['labels' => array_column($cats, 'name'), 'data' => array_map('floatval', array_column($cats, 'total')), 'colors' => array_column($cats, 'color')], 'month' => $series], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
