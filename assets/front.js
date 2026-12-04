/**
 * Avisos de Prova Social — front.
 * Pede os avisos da página, embaralha e mostra um por vez no canto da tela.
 */
(() => {
  const C = window.SPN;
  if (!C) return;

  const session = {
    get: (k) => { try { return sessionStorage.getItem(k); } catch { return null; } },
    set: (k, v) => { try { sessionStorage.setItem(k, v); } catch { /* sem storage */ } },
  };
  const local = {
    get: (k) => { try { return localStorage.getItem(k); } catch { return null; } },
    set: (k, v) => { try { localStorage.setItem(k, v); } catch { /* sem storage */ } },
  };

  // Conta a visualização do produto (uma por navegador por dia).
  if (C.track && C.id) {
    const today = new Date().toISOString().slice(0, 10);
    const key = `spn_v_${C.id}`;
    if (local.get(key) !== today) {
      local.set(key, today);
      fetch(`${C.rest}view`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: C.id }),
        keepalive: true,
      }).catch(() => {});
    }
  }

  const OFF = 'spn_off';
  if (C.closeSession && session.get(OFF)) return;

  const ICONS = {
    cart: '<path d="M5 8h14l-1 12H6L5 8z"/><path d="M9 8V6a3 3 0 016 0v2"/>',
    eye: '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/>',
    star: '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
    clock: '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
    box: '<path d="M4 8l8-4 8 4v8l-8 4-8-4z"/><path d="M4 8l8 4 8-4M12 12v8"/>',
    truck: '<path d="M3 6.5h11v9H3zM14 9.5h4l3 3v3h-7"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
    bell: '<path d="M6 16V11a6 6 0 0112 0v5l1.5 2h-15z"/><path d="M10 20.5a2 2 0 004 0"/>',
  };

  const el = (tag, cls, text) => {
    const node = document.createElement(tag);
    if (cls) node.className = cls;
    if (text) node.textContent = text;
    return node;
  };

  let root;
  let current;
  let hideTimer;

  const close = (byUser) => {
    clearTimeout(hideTimer);
    if (!current) return;
    const card = current;
    current = null;
    card.classList.remove('is-in');
    setTimeout(() => card.remove(), 400);
    if (byUser && C.closeSession) session.set(OFF, '1');
  };

  const show = (n) => {
    if (!root) {
      root = el('div', `spn spn--${C.position === 'right' ? 'right' : 'left'}`);
      root.setAttribute('role', 'status');
      root.setAttribute('aria-live', 'polite');
      document.body.append(root);
    }
    close(false);

    const card = el('div', 'spn__card');
    const body = el(n.url ? 'a' : 'div', 'spn__body');
    if (n.url) body.href = n.url;

    const media = el('span', 'spn__media');
    if (n.image) {
      const img = el('img');
      img.src = n.image;
      img.alt = '';
      img.loading = 'lazy';
      media.append(img);
    } else {
      media.classList.add('spn__media--icon');
      media.innerHTML = `<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">${ICONS[n.icon] || ICONS.bell}</svg>`;
    }

    const text = el('span', 'spn__text');
    if (n.title) text.append(el('strong', 'spn__title', n.title));
    if (n.text) text.append(el('span', 'spn__line', n.text));
    if (n.meta) text.append(el('span', 'spn__meta', n.meta));
    body.append(media, text);

    const btn = el('button', 'spn__close', '×');
    btn.type = 'button';
    btn.setAttribute('aria-label', 'Fechar aviso');
    btn.addEventListener('click', () => close(true));

    card.append(body, btn);
    root.append(card);
    current = card;
    requestAnimationFrame(() => requestAnimationFrame(() => card.classList.add('is-in')));

    // Pausa a contagem enquanto o mouse está em cima.
    let left = C.duration * 1000;
    let started = Date.now();
    const arm = () => { started = Date.now(); hideTimer = setTimeout(() => close(false), left); };
    card.addEventListener('mouseenter', () => { clearTimeout(hideTimer); left -= Date.now() - started; });
    card.addEventListener('mouseleave', arm);
    arm();
  };

  const shuffle = (list) => {
    for (let i = list.length - 1; i > 0; i--) {
      const j = Math.floor(Math.random() * (i + 1));
      [list[i], list[j]] = [list[j], list[i]];
    }
    return list;
  };

  const run = (notices) => {
    const list = shuffle(notices);
    const max = Math.min(C.max, list.length);
    let shown = 0;
    const next = () => {
      if (shown >= max || (C.closeSession && session.get(OFF))) return;
      if (document.hidden) { setTimeout(next, 3000); return; } // só conta com a aba visível
      show(list[shown]);
      shown += 1;
      setTimeout(next, C.interval * 1000);
    };
    setTimeout(next, C.delay * 1000);
  };

  const params = new URLSearchParams({ context: C.context, id: String(C.id || 0) });
  fetch(`${C.rest}notices?${params}`, { headers: { Accept: 'application/json' } })
    .then((r) => (r.ok ? r.json() : null))
    .then((data) => { if (data && Array.isArray(data.notices) && data.notices.length) run(data.notices); })
    .catch(() => {});
})();
