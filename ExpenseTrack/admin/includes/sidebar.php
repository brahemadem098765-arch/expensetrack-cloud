<?php $nav = [
  'overview' => ['index.php', 'layout-dashboard', 'Overview'],
  'analytics' => ['analytics.php', 'chart-no-axes-combined', 'Analytics'],
  'users' => ['users.php', 'users', 'Users Management'],
  'categories' => ['categories.php', 'tags', 'Categories Management'],
  'settings' => ['settings.php', 'settings', 'Settings'],
]; ?>
<aside class="sidebar" id="sidebar">
  <a class="logo" href="index.php"><span class="logo-mark"><i data-lucide="trending-up"></i></span>ExpenseTrack<span class="admin-tag">ADMIN</span></a>
  <nav>
    <?php foreach ($nav as $key => [$href, $icon, $label]): ?>
      <a href="<?= $href ?>" class="<?= $active === $key ? 'active' : '' ?>"><i data-lucide="<?= $icon ?>"></i><?= $label ?></a>
    <?php endforeach; ?>
  </nav>
  <a href="../dashboard.php"><i data-lucide="arrow-left-right"></i>Back to User Dashboard</a>
  <a class="logout" href="../logout.php"><i data-lucide="log-out"></i>Logout</a>
</aside>
<div class="scrim" id="scrim"></div>
