<?php /** @var array $admin */ /** @var string $pageTitle */ /** @var string $active */
$flash = flash();
$jours = ['dimanche','lundi','mardi','mercredi','jeudi','vendredi','samedi'];
$today = $jours[(int)date('w')] . ' ' . date('j') . ' ' . mb_strtolower(MONTHS_FR[(int)date('n')]) . ' ' . date('Y');
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> · Admin · ExpenseTrack</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="../assets/css/admin.css">
<script>try{if(localStorage.getItem('et_admin_compact')==='1')document.documentElement.classList.add('compact')}catch(e){}</script>
</head>
<body class="app admin">
<?php include __DIR__ . '/sidebar.php'; ?>
<div class="main">
  <header class="topbar">
    <button class="icon-btn menu-btn" id="menuBtn" aria-label="Menu"><i data-lucide="menu"></i></button>
    <h1><?= e($pageTitle) ?></h1>
    <span class="date-chip"><i data-lucide="calendar"></i><?= e($today) ?></span>
    <a class="user-chip" href="settings.php"><span class="avatar admin-av"><?= e(mb_strtoupper(mb_substr($admin['name'], 0, 1))) ?></span><span class="uname"><?= e($admin['name']) ?></span></a>
  </header>
  <main class="content">
  <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>" data-autohide><?= e($flash['msg']) ?></div><?php endif; ?>
