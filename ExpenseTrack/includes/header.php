<?php /** @var array $user */ /** @var string $pageTitle */ /** @var string $active */
$flash = flash();
$initial = mb_strtoupper(mb_substr($user['name'], 0, 1));
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> · ExpenseTrack</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="app">
<?php include __DIR__ . '/sidebar.php'; ?>
<div class="main">
  <header class="topbar">
    <button class="icon-btn menu-btn" id="menuBtn" aria-label="Menu"><i data-lucide="menu"></i></button>
    <h1><?= e($pageTitle) ?></h1>
    <form class="search" action="transactions.php" method="get" role="search">
      <i data-lucide="search"></i>
      <input type="search" name="q" placeholder="Rechercher une transaction…" value="<?= e(get_str('q')) ?>" maxlength="100">
    </form>
    <a class="user-chip" href="profile.php"><span class="avatar"><?= e($initial) ?></span><span class="uname"><?= e($user['name']) ?></span></a>
  </header>
  <main class="content">
  <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" data-autohide><?= e($flash['msg']) ?></div>
  <?php endif; ?>
