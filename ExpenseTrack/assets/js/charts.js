(function () {
  if (!window.Chart || !window.ET) return;
  Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
  Chart.defaults.color = '#64748b';
  const fmt = v => new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 3, maximumFractionDigits: 3 }).format(v) + ' DT';
  const tip = { callbacks: { label: c => ` ${c.dataset.label ? c.dataset.label + ' : ' : (c.label + ' : ')}${fmt(c.parsed.y ?? c.parsed)}` } };
  const grid = { color: '#eef2f7' };
  const $ = id => document.getElementById(id);

  const cat = $('catChart');
  if (cat && ET.cat.data.length) {
    new Chart(cat, {
      type: 'doughnut',
      data: { labels: ET.cat.labels, datasets: [{ data: ET.cat.data, backgroundColor: ET.cat.colors, borderWidth: 2, borderColor: '#fff' }] },
      options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'right', labels: { usePointStyle: true, boxWidth: 8 } }, tooltip: { callbacks: { label: c => ` ${c.label} : ${fmt(c.parsed)}` } } } }
    });
  }
  const m = $('monthChart');
  if (m) {
    new Chart(m, {
      type: 'bar',
      data: { labels: ET.month.labels, datasets: [
        { label: 'Revenus', data: ET.month.income, backgroundColor: '#16a34a', borderRadius: 6 },
        { label: 'Dépenses', data: ET.month.expense, backgroundColor: '#dc2626', borderRadius: 6 } ] },
      options: { maintainAspectRatio: false, plugins: { legend: { position: 'top', align: 'end', labels: { usePointStyle: true, boxWidth: 8 } }, tooltip: tip }, scales: { y: { beginAtZero: true, grid }, x: { grid: { display: false } } } }
    });
  }
  const n = $('netChart');
  if (n) {
    new Chart(n, {
      type: 'line',
      data: { labels: ET.month.labels, datasets: [{ label: 'Solde net', data: ET.month.net, borderColor: '#0f1f3d', backgroundColor: 'rgba(15,31,61,.08)', fill: true, tension: .35, pointRadius: 4 }] },
      options: { maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: tip }, scales: { y: { grid }, x: { grid: { display: false } } } }
    });
  }
})();
