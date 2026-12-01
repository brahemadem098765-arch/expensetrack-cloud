<?php
require_once __DIR__ . '/includes/auth.php';
$admin = require_admin();
$pageTitle = 'Overview'; $active = 'overview'; $withCharts = true;
include __DIR__ . '/includes/header.php';
$cards = [
  ['total', 'Total Users', 'users', 'blue'],
  ['active', 'Active Users', 'user-check', 'green'],
  ['new', 'New Registrations', 'user-plus', 'violet'],
  ['tx', 'Total Transactions', 'receipt', 'orange'],
];
?>
<section class="welcome">
  <div>
    <h2>Welcome back, <?= e(explode(' ', trim($admin['name']))[0]) ?>! 👋</h2>
    <p>Voici un aperçu en temps réel de la plateforme ExpenseTrack : utilisateurs, activité et catégories.</p>
    <div id="notifs" class="notifs"></div>
  </div>
  <div class="welcome-actions">
    <a class="btn btn-light" href="users.php"><i data-lucide="users"></i>Gérer les utilisateurs</a>
    <a class="btn btn-ghost-light" href="analytics.php"><i data-lucide="chart-no-axes-combined"></i>Analytics</a>
  </div>
</section>

<section class="grid kpis stats" id="statCards">
  <?php foreach ($cards as [$k, $t, $ic, $col]): ?>
  <div class="card stat hoverable" data-card="<?= $k ?>">
    <span class="stat-icon ic-<?= $col ?>"><i data-lucide="<?= $ic ?>"></i></span>
    <small><?= e($t) ?></small>
    <strong class="skeleton sk-value">&nbsp;</strong>
    <div class="stat-sub skeleton sk-line">&nbsp;</div>
  </div>
  <?php endforeach; ?>
</section>

<?php include __DIR__ . '/includes/chart_grid.php'; ?>
<script>window.ADMIN = { months: 6 };</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
