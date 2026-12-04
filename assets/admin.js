/* Prova social — admin: adicionar/remover linhas de avisos escritos. */
(() => {
  const table = document.querySelector('#spn-messages tbody');
  const tpl = document.getElementById('spn-message-tpl');
  const add = document.getElementById('spn-add');
  if (!table || !tpl || !add) return;

  let next = table.rows.length;
  add.addEventListener('click', () => {
    const html = tpl.innerHTML.replaceAll('__i__', String(next++));
    table.insertAdjacentHTML('beforeend', html);
    table.lastElementChild.querySelector('input')?.focus();
  });

  table.addEventListener('click', (e) => {
    const btn = e.target.closest('.spn-remove');
    if (!btn) return;
    const row = btn.closest('tr');
    if (table.rows.length > 1) row.remove();
    else row.querySelectorAll('input').forEach((i) => { i.value = ''; });
  });
})();
