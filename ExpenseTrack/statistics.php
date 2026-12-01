<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login(); $uid = (int)$user['id'];

$period = get_str('period') ?: '6m';
$today = new DateTime('today');
switch ($period) {
    case 'month': $from = new DateTime('first day of this month'); $to = new DateTime('last day of this month'); break;
    case '3m': $from = new DateTime('first day of -2 months'); $to = new DateTime('last day of this month'); break;
    case '12m': $from = new DateTime('first day of -11 months'); $to = new DateTime('last day of this month'); break;
    case 'year': $from = new DateTime(date('Y') . '-01-01'); $to = new DateTime(date('Y') . '-12-31'); break;
    case 'custom':
        $f = get_str('from') ?: ''; $t = get_str('to') ?: '';
        if (valid_date($f) && valid_date($t) && $f <= $t) { $from = new DateTime($f); $to = new DateTime($t); break; }
        // no break: période invalide → 6 mois
    default: $period = '6m'; $from = new DateTime('first day of -5 months'); $to = new DateTime('last day of this month');
}
$fs = $from->format('Y-m-d'); $ts = $to->format('Y-m-d');
$tot = totals($uid, $fs, $ts);
$cats = expenses_by_category($uid, $fs, $ts);
$series = monthly_series($uid, $from, $to);
$net = $tot['income'] - $tot['expense'];
$sumCats = array_sum(array_column($cats, 'total'));

$pageTitle = 'Statistiques'; $active = 'statistics'; $withCharts = true;
include __DIR__ . '/includes/header.php';
?>
<form class="filters card" method="get" id="periodForm">
  <select name="period" id="periodSel">
    <?php foreach (['month' => 'Ce mois', '3m' => '3 derniers mois', '6m' => '6 derniers mois', '12m' => '12 derniers mois', 'year' => 'Année en cours', 'custom' => 'Personnalisé'] as $k => $l): ?>
      <option value="<?= $k ?>" <?= $period === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
  </select>
  <span class="custom-range" <?= $period === 'custom' ? '' : 'hidden' ?>>
    <input type="date" name="from" value="<?= e($fs) ?>"><input type="date" name="to" value="<?= e($ts) ?>">
  </span>
  <button class="btn btn-primary" type="submit">Appliquer</button>
  <span class="muted">Du <?= e($from->format('d/m/Y')) ?> au <?= e($to->format('d/m/Y')) ?></span>
</form>

<section class="grid kpis small">
  <div class="card kpi"><small>Revenus</small><strong class="pos"><?= money($tot['income']) ?></strong></div>
  <div class="card kpi"><small>Dépenses</small><strong class="neg"><?= money($tot['expense']) ?></strong></div>
  <div class="card kpi"><small>Épargne nette</small><strong class="<?= $net >= 0 ? 'pos' : 'neg' ?>"><?= money($net) ?></strong></div>
</section>

<?php if (!$cats && !$tot['income']): ?>
  <div class="card empty"><i data-lucide="chart-pie"></i><p>Aucune donnée sur cette période.</p></div>
<?php else: ?>
<section class="grid two">
  <div class="card"><div class="card-head"><h3>Dépenses par catégorie</h3></div>
    <?php if ($cats): ?><div class="chart-box"><canvas id="catChart"></canvas></div><?php else: ?><div class="empty small"><p>Aucune dépense.</p></div><?php endif; ?></div>
  <div class="card"><div class="card-head"><h3>Revenus vs dépenses</h3></div><div class="chart-box"><canvas id="monthChart"></canvas></div></div>
</section>
<section class="grid two">
  <div class="card"><div class="card-head"><h3>Évolution mensuelle (solde net)</h3></div><div class="chart-box"><canvas id="netChart"></canvas></div></div>
  <div class="card"><div class="card-head"><h3>Catégories les plus coûteuses</h3></div>
    <?php if ($cats): ?><ol class="rank">
      <?php foreach (array_slice($cats, 0, 6) as $c): $p = $sumCats > 0 ? $c['total'] / $sumCats * 100 : 0; ?>
        <li><div class="rank-top"><span><span class="dot" style="background:<?= e($c['color']) ?>"></span> <?= e($c['name']) ?></span><strong><?= money($c['total']) ?></strong></div>
          <div class="progress thin"><span style="width:<?= round($p, 1) ?>%;background:<?= e($c['color']) ?>"></span></div><small class="muted"><?= round($p, 1) ?> % des dépenses</small></li>
      <?php endforeach; ?></ol>
    <?php else: ?><div class="empty small"><p>Aucune dépense.</p></div><?php endif; ?></div>
</section>
<?php endif; ?>
<script>window.ET = <?= json_encode(['cat' => ['labels' => array_column($cats, 'name'), 'data' => array_map('floatval', array_column($cats, 'total')), 'colors' => array_column($cats, 'color')], 'month' => $series], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
