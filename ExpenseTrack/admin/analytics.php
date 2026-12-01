<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/stats.php';
$admin = require_admin();
$months = (int)get_str('months'); if (!in_array($months, [3, 6, 12, 24], true)) $months = 6;
$d = admin_charts($months); $k = $d['kpis'];
$pageTitle = 'Analytics'; $active = 'analytics'; $withCharts = true;
include __DIR__ . '/includes/header.php';
$sumCats = array_sum($d['categories']['data']);
?>
<form class="filters card" method="get">
  <i data-lucide="calendar-range"></i>
  <select name="months" onchange="this.form.submit()">
    <?php foreach ([3 => '3 derniers mois', 6 => '6 derniers mois', 12 => '12 derniers mois', 24 => '24 derniers mois'] as $v => $l): ?>
      <option value="<?= $v ?>" <?= $months === $v ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
  </select>
  <noscript><button class="btn btn-primary" type="submit">Appliquer</button></noscript>
  <span class="muted">Données agrégées et anonymes — aucun montant individuel n'est affiché.</span>
</form>

<section class="grid kpis stats">
  <div class="card stat hoverable"><span class="stat-icon ic-blue"><i data-lucide="receipt"></i></span><small>Transactions (période)</small><strong><?= number_format($k['tx_period'], 0, ',', ' ') ?></strong><div class="stat-sub"><?= (int)$k['income_n'] ?> revenus · <?= (int)$k['expense_n'] ?> dépenses</div></div>
  <div class="card stat hoverable"><span class="stat-icon ic-green"><i data-lucide="activity"></i></span><small>Utilisateurs actifs (période)</small><strong><?= (int)$k['active_period'] ?></strong><div class="stat-sub">ont enregistré au moins 1 transaction</div></div>
  <div class="card stat hoverable"><span class="stat-icon ic-violet"><i data-lucide="user-plus"></i></span><small>Nouvelles inscriptions</small><strong><?= (int)$k['new_period'] ?></strong><div class="stat-sub">sur <?= $months ?> mois</div></div>
  <div class="card stat hoverable"><span class="stat-icon ic-orange"><i data-lucide="gauge"></i></span><small>Moyenne / utilisateur actif</small><strong><?= number_format($k['avg_per_user'], 1, ',', ' ') ?></strong><div class="stat-sub"><?= $k['peak_month'] ? 'Pic d\'activité : ' . e($k['peak_month']) : 'Pas encore d\'activité' ?></div></div>
</section>

<?php include __DIR__ . '/includes/chart_grid.php'; ?>

<section class="card">
  <div class="card-head"><h3>Classement des catégories de dépenses</h3><small class="muted">Par nombre d'utilisations</small></div>
  <?php if ($d['categories']['labels']): ?>
  <div class="table-wrap"><table>
    <thead><tr><th>#</th><th>Catégorie</th><th class="r">Utilisations</th><th style="width:38%">Part</th></tr></thead>
    <tbody>
    <?php foreach ($d['categories']['labels'] as $i => $name): $n = $d['categories']['data'][$i]; $p = $sumCats ? $n / $sumCats * 100 : 0; ?>
      <tr><td><?= $i + 1 ?></td><td><span class="dot" style="background:<?= e($d['categories']['colors'][$i]) ?>"></span> <strong><?= e($name) ?></strong></td>
        <td class="r"><?= (int)$n ?></td>
        <td><div class="progress thin"><span style="width:<?= round($p, 1) ?>%;background:<?= e($d['categories']['colors'][$i]) ?>"></span></div><small class="muted"><?= round($p, 1) ?> %</small></td></tr>
    <?php endforeach; ?></tbody></table></div>
  <?php else: ?><div class="empty small"><i data-lucide="inbox"></i><p>Aucune dépense enregistrée sur cette période.</p></div><?php endif; ?>
</section>
<script>window.ADMIN = { months: <?= $months ?> };</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
