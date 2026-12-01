  </main>
</div>
<div class="modal" id="confirmModal" aria-hidden="true">
  <div class="modal-box small">
    <div class="confirm-icon" id="confirmIcon"><i data-lucide="triangle-alert"></i></div>
    <h3 id="confirmTitle">Confirmer</h3>
    <p class="muted" id="confirmText"></p>
    <div class="modal-foot center-foot"><button class="btn btn-ghost" type="button" data-close>Annuler</button><button class="btn btn-primary" type="button" id="confirmOk">Confirmer</button></div>
  </div>
</div>
<script src="https://unpkg.com/lucide@0.469.0/dist/umd/lucide.min.js"></script>
<?php if (!empty($withCharts)): ?><script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script><?php endif; ?>
<script src="../assets/js/app.js"></script>
<script src="../assets/js/admin.js"></script>
</body>
</html>
