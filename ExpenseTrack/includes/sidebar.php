<?php $nav = [
  'dashboard' => ['dashboard.php', 'layout-dashboard', 'Dashboard'],
  'transactions' => ['transactions.php', 'arrow-left-right', 'Transactions'],
  'budgets' => ['budgets.php', 'wallet', 'Budgets'],
  'statistics' => ['statistics.php', 'chart-pie', 'Statistiques'],
  'profile' => ['profile.php', 'user', 'Profil'],
]; ?>
<aside class="sidebar" id="sidebar">
  <a class="logo" href="dashboard.php"><span class="logo-mark"><i data-lucide="trending-up"></i></span>ExpenseTrack</a>
  <nav>
    <?php foreach ($nav as $key => [$href, $icon, $label]): ?>
      <a href="<?= $href ?>" class="<?= $active === $key ? 'active' : '' ?>"><i data-lucide="<?= $icon ?>"></i><?= $label ?></a>
    <?php endforeach; ?>
  </nav>
  <?php if (($user['role'] ?? '') === 'admin'): ?><a href="admin/index.php"><i data-lucide="shield-check"></i>Administration</a><?php endif; ?>
  <a class="logout" href="logout.php"><i data-lucide="log-out"></i>Déconnexion</a>
</aside>
<div class="scrim" id="scrim"></div>
