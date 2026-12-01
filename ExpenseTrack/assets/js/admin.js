(function () {
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const nf = new Intl.NumberFormat('fr-FR');
  const store = { get: (k, d) => { try { const v = localStorage.getItem(k); return v === null ? d : v; } catch (e) { return d; } }, set: (k, v) => { try { localStorage.setItem(k, v); } catch (e) {} } };
  const prefs = { anim: store.get('et_admin_anim', '1') !== '0' };
  const openM = m => { m.classList.add('open'); m.setAttribute('aria-hidden', 'false'); };
  const el = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text != null) n.textContent = text; return n; };
  async function api(name, params) {
    const r = await fetch('api/' + name + '.php' + (params ? '?' + new URLSearchParams(params) : ''), { credentials: 'same-origin', headers: { Accept: 'application/json' } });
    if (!r.ok) throw new Error('HTTP ' + r.status);
    return r.json();
  }

  /* ---------- Préférences (page Settings) ---------- */
  const pa = $('#prefAnim'), pc = $('#prefCompact');
  if (pa) { pa.checked = prefs.anim; pa.addEventListener('change', () => store.set('et_admin_anim', pa.checked ? '1' : '0')); }
  if (pc) {
    pc.checked = document.documentElement.classList.contains('compact');
    pc.addEventListener('change', () => { document.documentElement.classList.toggle('compact', pc.checked); store.set('et_admin_compact', pc.checked ? '1' : '0'); });
  }

  /* ---------- Modale de confirmation générique ---------- */
  const cm = $('#confirmModal');
  let pendingForm = null;
  $$('form[data-confirm-modal]').forEach(f => f.addEventListener('submit', e => {
    if (f.dataset.ok === '1') return;
    e.preventDefault(); pendingForm = f; showConfirm(f);
  }));
  function showConfirm(f) {
    const v = f.dataset.variant || 'danger';
    $('#confirmTitle').textContent = f.dataset.confirmTitle || 'Confirmer';
    $('#confirmText').textContent = f.dataset.confirmModal || 'Êtes-vous sûr ?';
    const ok = $('#confirmOk'); ok.textContent = f.dataset.confirmLabel || 'Confirmer';
    ok.className = 'btn ' + (v === 'danger' ? 'btn-danger' : 'btn-primary');
    $('#confirmIcon').className = 'confirm-icon ' + (v === 'danger' ? '' : v);
    openM(cm); ok.focus();
  }
  $('#confirmOk')?.addEventListener('click', () => { if (pendingForm) { pendingForm.dataset.ok = '1'; pendingForm.submit(); } });

  /* ---------- Users : fiche utilisateur ---------- */
  const um = $('#userModal');
  if (um) {
    const fmt = v => v ? new Date(String(v).replace(' ', 'T')).toLocaleString('fr-FR', { dateStyle: 'medium', timeStyle: 'short' }) : '—';
    $$('.view-user').forEach(b => b.addEventListener('click', async () => {
      const state = $('#userState'), dl = $('#userDl');
      dl.hidden = true; state.hidden = false; state.textContent = 'Chargement…'; openM(um);
      try {
        const u = await api('users-data', { id: b.dataset.id });
        const map = { role: u.role === 'admin' ? 'Admin' : 'User', status: u.status === 'active' ? 'Actif' : 'Désactivé', created_at: fmt(u.created_at), last_login_at: fmt(u.last_login_at) };
        $$('[data-f]', dl).forEach(n => { const k = n.dataset.f; n.textContent = map[k] ?? u[k] ?? '—'; });
        state.hidden = true; dl.hidden = false;
      } catch (e) { state.textContent = 'Impossible de charger les informations.'; }
    }));
  }

  /* ---------- Categories ---------- */
  const catM = $('#catModal');
  if (catM) {
    const set = (id, name, type, color, title) => { $('#cat_id').value = id; $('#cat_name').value = name; $('#cat_type').value = type; $('#cat_color').value = color; $('#catModalTitle').textContent = title; openM(catM); $('#cat_name').focus(); };
    $('#addCat')?.addEventListener('click', () => set(0, '', 'expense', '#2563eb', 'Nouvelle catégorie'));
    $$('.edit-cat').forEach(b => b.addEventListener('click', () => set(b.dataset.id, b.dataset.name, b.dataset.type, b.dataset.color, 'Modifier la catégorie')));
    const dm = $('#catDeleteModal'), simple = $('#catDeleteSimple');
    $$('.del-cat').forEach(b => b.addEventListener('click', () => {
      const uses = +b.dataset.uses, budgets = +b.dataset.budgets;
      if (uses === 0) {
        $('#cds_id').value = b.dataset.id; simple.dataset.ok = '0';
        simple.dataset.confirmModal = 'Supprimer la catégorie « ' + b.dataset.name + ' » ?' + (budgets ? ' ' + budgets + ' budget(s) associé(s) seront aussi supprimés.' : '') + ' Cette action est irréversible.';
        pendingForm = simple; showConfirm(simple); return;
      }
      $('#cdm_id').value = b.dataset.id; $('#cdm_name').textContent = b.dataset.name;
      $('#cdm_info').textContent = uses + ' transaction(s) utilisent cette catégorie. Elles seront réaffectées pour rester cohérentes.' + (budgets ? ' ' + budgets + ' budget(s) lié(s) seront supprimés.' : '');
      const used = b.dataset.type === 'both' ? ['income', 'expense'] : [b.dataset.type];   // types possibles des transactions concernées
      let first = null;
      $$('#cdm_target option').forEach(o => {
        const ok = o.value !== b.dataset.id && (o.dataset.type === 'both' || used.every(t => t === o.dataset.type));
        o.hidden = o.disabled = !ok; if (ok && !first) first = o;
      });
      if (first) $('#cdm_target').value = first.value;
      openM(dm);
    }));
  }

  /* ---------- Dashboard : cartes de stats ---------- */
  const cards = $('#statCards');
  const delta = (pct, label) => {
    const d = el('span', 'delta ' + (pct === null ? 'flat' : pct > 0 ? 'up' : pct < 0 ? 'down' : 'flat'));
    d.textContent = pct === null ? '—' : (pct > 0 ? '▲ +' : pct < 0 ? '▼ ' : '● ') + String(pct).replace('.', ',') + ' %';
    const w = document.createDocumentFragment(); w.append(d, document.createTextNode(label)); return w;
  };
  function fillCard(key, value, buildSub) {
    const c = $(`[data-card="${key}"]`, cards); if (!c) return;
    const v = $('strong', c), s = $('.stat-sub', c);
    v.classList.remove('skeleton', 'sk-value'); v.textContent = nf.format(value);
    s.classList.remove('skeleton', 'sk-line'); s.textContent = ''; s.append(buildSub());
  }
  if (cards) {
    api('dashboard-stats').then(d => {
      fillCard('total', d.total_users, () => { const f = delta(d.total_users_change, ' vs fin du mois dernier'); return f; });
      fillCard('active', d.active_users, () => {
        const f = document.createDocumentFragment(); f.append(document.createTextNode(String(d.active_pct).replace('.', ',') + ' % des comptes'));
        const b = el('div', 'mini-bar'), i = el('span'); i.style.width = d.active_pct + '%'; b.append(i); f.append(b); return f;
      });
      fillCard('new', d.new_month, () => delta(d.new_change, ' vs mois dernier (' + nf.format(d.new_prev) + ')'));
      fillCard('tx', d.tx_total, () => { const f = delta(d.tx_change, ' ce mois : ' + nf.format(d.tx_month)); return f; });
      const n = $('#notifs'); if (n) d.notifications.forEach(x => n.append(el('span', 'notif ' + x.type, x.text)));
    }).catch(() => $$('[data-card] strong', cards).forEach(s => { s.classList.remove('skeleton', 'sk-value'); s.textContent = '—'; }));
  }

  /* ---------- Graphiques ---------- */
  if (!$('#chGrowth') || !window.Chart) return;
  const C = { navy: '#0f1f3d', blue: '#2563eb', green: '#16a34a', violet: '#7c3aed', orange: '#f97316', red: '#dc2626' };
  Chart.defaults.font.family = 'Inter, system-ui, sans-serif'; Chart.defaults.color = '#64748b';
  Chart.defaults.animation = prefs.anim ? { duration: 800, easing: 'easeOutQuart' } : false;
  const tooltip = { backgroundColor: '#0f1f3d', padding: 12, cornerRadius: 10, titleFont: { weight: '600' }, boxPadding: 4, usePointStyle: true };
  const legend = { position: 'top', align: 'end', labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, padding: 16 } };
  const grid = { color: '#eef2f7', drawBorder: false };
  const ticksInt = { precision: 0 };
  const grad = (ctx, color) => { const g = ctx.chart.ctx.createLinearGradient(0, 0, 0, ctx.chart.height); g.addColorStop(0, color + '55'); g.addColorStop(1, color + '00'); return g; };
  const mk = (id, cfg, empty) => {
    const cv = document.getElementById(id), box = cv.parentElement;
    Chart.getChart(cv)?.destroy(); box.classList.remove('loading'); $$('.chart-empty,.chart-error', box).forEach(n => n.remove());
    if (empty) { cv.style.display = 'none'; const m = el('div', 'chart-empty'); m.append(el('strong', null, 'Pas encore de données'), el('span', null, 'Les données apparaîtront ici dès les premières activités.')); box.append(m); return; }
    cv.style.display = ''; new Chart(cv, cfg);
  };
  const centerText = { id: 'centerText', afterDraw(ch) {
    if (ch.config.type !== 'doughnut') return;
    const { ctx, chartArea: a } = ch, total = ch.data.datasets[0].data.reduce((x, y) => x + y, 0);
    ctx.save(); ctx.textAlign = 'center'; ctx.fillStyle = '#0f1f3d'; ctx.font = '700 28px Inter, sans-serif';
    ctx.fillText(nf.format(total), (a.left + a.right) / 2, (a.top + a.bottom) / 2 + 6);
    ctx.fillStyle = '#64748b'; ctx.font = '500 12px Inter, sans-serif'; ctx.fillText('utilisateurs', (a.left + a.right) / 2, (a.top + a.bottom) / 2 + 26); ctx.restore();
  } };
  const any = a => a.some(v => v > 0);

  api('charts-data', { months: (window.ADMIN && ADMIN.months) || 6 }).then(d => {
    mk('chGrowth', { type: 'bar', data: { labels: d.growth.labels, datasets: [
      { type: 'bar', label: 'Nouvelles inscriptions', data: d.growth.new, backgroundColor: C.violet, borderRadius: 6, maxBarThickness: 28, yAxisID: 'y' },
      { type: 'line', label: 'Total utilisateurs', data: d.growth.total, borderColor: C.blue, backgroundColor: ctx => grad(ctx, C.blue), fill: true, tension: .38, pointRadius: 4, pointBackgroundColor: '#fff', pointBorderWidth: 2, yAxisID: 'y1' } ] },
      options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, plugins: { legend, tooltip },
        scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid, ticks: ticksInt }, y1: { position: 'right', beginAtZero: true, grid: { display: false }, ticks: ticksInt } } } }, !any(d.growth.total));

    mk('chTx', { type: 'bar', data: { labels: d.tx.labels, datasets: [
      { label: 'Revenus', data: d.tx.income, backgroundColor: C.green, borderRadius: 6, maxBarThickness: 26 },
      { label: 'Dépenses', data: d.tx.expense, backgroundColor: C.red, borderRadius: 6, maxBarThickness: 26 } ] },
      options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, plugins: { legend, tooltip }, scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid, ticks: ticksInt } } } }, !any(d.tx.income) && !any(d.tx.expense));

    mk('chDist', { type: 'doughnut', plugins: [centerText], data: { labels: d.distribution.labels, datasets: [{ data: d.distribution.data, backgroundColor: [C.green, C.orange], borderWidth: 3, borderColor: '#fff', hoverOffset: 8 }] },
      options: { maintainAspectRatio: false, cutout: '68%', plugins: { legend: { position: 'bottom', labels: legend.labels }, tooltip } } }, !any(d.distribution.data));

    mk('chCats', { type: 'bar', data: { labels: d.categories.labels, datasets: [{ label: 'Utilisations', data: d.categories.data, backgroundColor: d.categories.colors, borderRadius: 6, maxBarThickness: 22 }] },
      options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip }, scales: { x: { beginAtZero: true, grid, ticks: ticksInt }, y: { grid: { display: false } } } } }, !d.categories.data.length);

    mk('chActivity', { type: 'bar', data: { labels: d.activity.labels, datasets: [
      { type: 'bar', label: 'Utilisateurs actifs', data: d.activity.users, backgroundColor: C.violet + 'cc', borderRadius: 6, maxBarThickness: 34, yAxisID: 'y' },
      { type: 'line', label: 'Transactions', data: d.activity.transactions, borderColor: C.orange, backgroundColor: C.orange, tension: .38, pointRadius: 4, borderWidth: 3, yAxisID: 'y1' } ] },
      options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, plugins: { legend, tooltip },
        scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid, ticks: ticksInt, title: { display: true, text: 'Utilisateurs' } }, y1: { position: 'right', beginAtZero: true, grid: { display: false }, ticks: ticksInt, title: { display: true, text: 'Transactions' } } } } }, !any(d.activity.transactions));
  }).catch(() => $$('.chart-box.loading').forEach(b => { b.classList.remove('loading'); b.append(el('div', 'chart-error', 'Impossible de charger les données.')); }));
})();
