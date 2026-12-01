<?php
require_once __DIR__ . '/includes/auth.php';
$logged = isset($_SESSION['user_id']);
$features = [
  ['arrow-left-right','Suivi des transactions','Ajoutez, modifiez, recherchez et filtrez revenus et dépenses en quelques clics.'],
  ['wallet','Budgets mensuels','Fixez des limites par catégorie et recevez des alertes à 80 % et en cas de dépassement.'],
  ['chart-pie','Statistiques claires','Graphiques interactifs : répartition par catégorie, évolution mensuelle, revenus vs dépenses.'],
  ['shield-check','Sécurisé','Mots de passe hachés, protection CSRF, requêtes préparées. Vos données restent privées.'],
  ['smartphone','Responsive','Une interface fluide sur ordinateur, tablette et téléphone.'],
  ['coins','Pensé pour le dinar','Tous vos montants en dinar tunisien (DT), avec trois décimales.'],
];
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ExpenseTrack · Gérez votre argent simplement</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="landing">
<header class="l-nav">
  <a class="logo dark" href="index.php"><span class="logo-mark"><i data-lucide="trending-up"></i></span>ExpenseTrack</a>
  <nav>
    <a href="#features">Fonctionnalités</a><a href="#how">Comment ça marche</a>
    <?php if ($logged): ?><a class="btn btn-primary" href="dashboard.php">Mon dashboard</a>
    <?php else: ?><a class="btn btn-ghost" href="login.php">Sign In</a><a class="btn btn-primary" href="register.php">Get Started</a><?php endif; ?>
  </nav>
</header>
<section class="hero">
  <span class="pill">Finances personnelles · TND</span>
  <h1>Maîtrisez votre argent,<br>dépense après dépense.</h1>
  <p>ExpenseTrack vous aide à enregistrer vos revenus et dépenses, définir des budgets et comprendre vos habitudes financières grâce à des graphiques clairs.</p>
  <div class="hero-cta">
    <a class="btn btn-primary btn-lg" href="<?= $logged ? 'dashboard.php' : 'register.php' ?>">Get Started</a>
    <a class="btn btn-ghost btn-lg" href="<?= $logged ? 'transactions.php' : 'login.php' ?>">Sign In</a>
  </div>
  <div class="hero-stats">
    <div><strong>100 %</strong><span>Vos données, privées</span></div>
    <div><strong>3 clics</strong><span>Pour ajouter une dépense</span></div>
    <div><strong>DT</strong><span>Dinar tunisien natif</span></div>
  </div>
</section>
<section id="features" class="l-section">
  <h2>Tout ce qu'il faut pour piloter vos finances</h2>
  <div class="feature-grid">
    <?php foreach ($features as [$i,$t,$d]): ?>
      <div class="card feature"><span class="f-icon"><i data-lucide="<?= $i ?>"></i></span><h3><?= e($t) ?></h3><p><?= e($d) ?></p></div>
    <?php endforeach; ?>
  </div>
</section>
<section id="how" class="l-section alt">
  <h2>Comment ça marche</h2>
  <div class="steps">
    <div><b>1</b><h3>Créez votre compte</h3><p>Inscription gratuite et rapide.</p></div>
    <div><b>2</b><h3>Enregistrez vos flux</h3><p>Revenus et dépenses par catégorie.</p></div>
    <div><b>3</b><h3>Pilotez vos budgets</h3><p>Visualisez, anticipez, économisez.</p></div>
  </div>
  <a class="btn btn-primary btn-lg" href="<?= $logged ? 'dashboard.php' : 'register.php' ?>">Commencer maintenant</a>
</section>
<footer class="l-footer">© <?= date('Y') ?> ExpenseTrack — Gestion personnelle des finances</footer>
<script src="https://unpkg.com/lucide@0.469.0/dist/umd/lucide.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
