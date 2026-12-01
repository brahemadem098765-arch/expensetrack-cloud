document.addEventListener('DOMContentLoaded', () => {
  if (window.lucide) lucide.createIcons();
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];

  // Sidebar mobile
  const sb = $('#sidebar'), sc = $('#scrim');
  const toggle = (open) => { sb?.classList.toggle('open', open); sc?.classList.toggle('show', open); };
  $('#menuBtn')?.addEventListener('click', () => toggle(!sb.classList.contains('open')));
  sc?.addEventListener('click', () => toggle(false));

  // Messages flash
  $$('[data-autohide]').forEach(el => setTimeout(() => { el.style.transition = 'opacity .4s'; el.style.opacity = 0; setTimeout(() => el.remove(), 400); }, 5000));

  // Confirmation de suppression
  $$('form[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));

  // Modales
  const open = (m) => { m.classList.add('open'); m.setAttribute('aria-hidden', 'false'); };
  const close = (m) => { m.classList.remove('open'); m.setAttribute('aria-hidden', 'true'); };
  $$('.modal').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) close(m); });
    $$('[data-close]', m).forEach(b => b.addEventListener('click', () => close(m)));
  });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') $$('.modal.open').forEach(close); });

  // Transactions
  const txModal = $('#txModal');
  if (txModal) {
    const f = $('#txForm'), cat = $('#tx_category');
    const filterCats = () => {
      const type = f.querySelector('input[name=type]:checked').value;
      let firstOk = null;
      [...cat.options].forEach(o => { const ok = o.dataset.type === 'both' || o.dataset.type === type; o.hidden = o.disabled = !ok; if (ok && !firstOk) firstOk = o; });
      if (cat.selectedOptions[0]?.disabled) cat.value = firstOk ? firstOk.value : '';
    };
    $$('input[name=type]', f).forEach(r => r.addEventListener('change', filterCats));
    const openNew = () => {
      f.reset(); $('#tx_id').value = 0; $('#txModalTitle').textContent = 'Nouvelle transaction';
      $('#tx_date').value = new Date().toISOString().slice(0, 10); filterCats(); open(txModal); $('#tx_title').focus();
    };
    $('#addTx')?.addEventListener('click', openNew);
    if (window.ET_OPEN_NEW) openNew();
    $$('.edit-tx').forEach(b => b.addEventListener('click', () => {
      const d = b.dataset; f.reset();
      $('#tx_id').value = d.id; $('#txModalTitle').textContent = 'Modifier la transaction';
      f.querySelector(`input[name=type][value=${d.type}]`).checked = true; filterCats();
      $('#tx_title').value = d.title; $('#tx_amount').value = d.amount; $('#tx_date').value = d.date;
      cat.value = d.category; $('#tx_description').value = d.description; open(txModal);
    }));
  }

  // Budgets
  const bModal = $('#budgetModal');
  if (bModal) {
    const openNewB = () => { $('#b_id').value = 0; $('#b_amount').value = ''; $('#budgetModalTitle').textContent = 'Nouveau budget'; open(bModal); $('#b_amount').focus(); };
    $('#addBudget')?.addEventListener('click', openNewB); $('#addBudget2')?.addEventListener('click', openNewB);
    $$('.edit-budget').forEach(b => b.addEventListener('click', () => {
      const d = b.dataset; $('#b_id').value = d.id; $('#b_category').value = d.category; $('#b_amount').value = d.amount;
      $('#b_month').value = d.month; $('#b_year').value = d.year; $('#budgetModalTitle').textContent = 'Modifier le budget'; open(bModal);
    }));
  }

  // Statistiques : période personnalisée
  const ps = $('#periodSel');
  ps?.addEventListener('change', () => { const r = $('.custom-range'); if (r) r.hidden = ps.value !== 'custom'; });
});
