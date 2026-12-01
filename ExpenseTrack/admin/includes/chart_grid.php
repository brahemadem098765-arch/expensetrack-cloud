<?php // Grille des 5 graphiques (remplis en JS depuis api/charts-data.php) ?>
<section class="chart-grid">
  <div class="card chart-card span-7"><div class="card-head"><div><h3>User Growth</h3><small class="muted">Inscriptions par mois et total cumulé</small></div></div><div class="chart-box loading"><canvas id="chGrowth"></canvas></div></div>
  <div class="card chart-card span-5"><div class="card-head"><div><h3>Users Distribution</h3><small class="muted">Comptes actifs vs désactivés</small></div></div><div class="chart-box loading"><canvas id="chDist"></canvas></div></div>
  <div class="card chart-card span-6"><div class="card-head"><div><h3>Transactions Overview</h3><small class="muted">Nombre de revenus et de dépenses par mois</small></div></div><div class="chart-box loading"><canvas id="chTx"></canvas></div></div>
  <div class="card chart-card span-6"><div class="card-head"><div><h3>Expense Categories</h3><small class="muted">Catégories de dépenses les plus utilisées</small></div></div><div class="chart-box loading"><canvas id="chCats"></canvas></div></div>
  <div class="card chart-card span-12"><div class="card-head"><div><h3>Monthly Activity</h3><small class="muted">Utilisateurs actifs et volume de transactions par mois</small></div></div><div class="chart-box loading"><canvas id="chActivity"></canvas></div></div>
</section>
