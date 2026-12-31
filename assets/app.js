(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];

  // Application installable : service worker, bouton d'installation
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js').catch(() => {});
    $$('form[action="/deconnexion"]').forEach(f => f.addEventListener('submit', () => { if (navigator.serviceWorker.controller) navigator.serviceWorker.controller.postMessage('logout'); }));
  }
  const standalone = matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
  const help = $('[data-install-help]');
  if (standalone) { $$('[data-installed]').forEach(x => { x.hidden = false; }); }
  else if (help && /iphone|ipad|ipod/i.test(navigator.userAgent)) help.textContent = "Sur iPhone ou iPad : ouvre Foody dans Safari, touche le bouton Partager, puis « Sur l'écran d'accueil ».";
  else if (help && !('onbeforeinstallprompt' in window)) help.textContent = "Dans Safari sur Mac : menu Fichier, puis « Ajouter au Dock ». Dans Chrome ou Edge : icône d'installation à droite de la barre d'adresse.";
  let deferred = null;
  window.addEventListener('beforeinstallprompt', e => { e.preventDefault(); deferred = e; $$('[data-install]').forEach(b => { b.hidden = false; }); });
  $$('[data-install]').forEach(b => b.addEventListener('click', async () => { if (!deferred) return; deferred.prompt(); await deferred.userChoice; deferred = null; $$('[data-install]').forEach(x => { x.hidden = true; }); }));
  window.addEventListener('appinstalled', () => { $$('[data-install]').forEach(x => { x.hidden = true; }); $$('[data-installed]').forEach(x => { x.hidden = false; }); });

  // Repas : filtrer et compter les recettes choisies
  const mf = $('[data-meal-form]');
  if (mf) {
    const items = $$('.pickr', mf), count = $('[data-count]', mf), filter = $('[data-filter]', mf);
    let cat = '';
    const upd = () => { const n = $$('input[type=checkbox]:checked', mf).length; count.textContent = n + (n > 1 ? ' choisies' : ' choisie'); };
    const apply = () => { const q = (filter.value || '').toLowerCase().trim(); items.forEach(it => { it.hidden = !(it.dataset.search.includes(q) && (!cat || it.dataset.cats.includes('|' + cat + '|'))); }); };
    mf.addEventListener('change', upd);
    filter.addEventListener('input', apply);
    $$('[data-cat]', mf).forEach(b => b.addEventListener('click', () => { cat = b.dataset.cat; $$('[data-cat]', mf).forEach(x => x.classList.toggle('solid', x === b)); apply(); }));
  }

  // Confirmation avant suppression
  $$('form[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));

  // Raccourci « / » pour la recherche
  const hot = $('[data-hotkey]');
  if (hot) document.addEventListener('keydown', e => {
    if (e.key === '/' && !/INPUT|TEXTAREA/.test(document.activeElement.tagName)) { e.preventDefault(); hot.focus(); }
  });

  // Formulaire de recette : lignes d'ingrédients et d'étapes
  $$('[data-add]').forEach(btn => btn.addEventListener('click', () => {
    const list = btn.parentElement.querySelector('[data-list]');
    const item = list.querySelector('[data-item]').cloneNode(true);
    $$('input,textarea', item).forEach(i => { i.value = ''; });
    list.appendChild(item);
    item.querySelector('input,textarea').focus();
  }));
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-remove]'); if (!b) return;
    const item = b.closest('[data-item]'), list = item.parentElement;
    if ($$('[data-item]', list).length > 1) item.remove(); else $$('input,textarea', item).forEach(i => { i.value = ''; });
  });

  // Aperçu de la photo choisie
  $$('[data-drop]').forEach(d => $('input[type=file]', d).addEventListener('change', e => {
    const f = e.target.files[0]; if (f) d.style.backgroundImage = `url(${URL.createObjectURL(f)})`;
  }));
  $$('[data-autosubmit]').forEach(i => i.addEventListener('change', () => i.form.submit()));

  // Courses : cocher sans recharger la page
  $$('form[data-check]').forEach(f => f.addEventListener('submit', async e => {
    e.preventDefault();
    const b = $('.check', f); b.classList.toggle('on'); b.setAttribute('aria-pressed', b.classList.contains('on'));
    const bar = $('[data-progress]'), done = $$('.check.on').length, total = +bar.dataset.total;
    bar.style.width = (total ? done / total * 100 : 0) + '%';
    $('[data-count]').textContent = `${done} / ${total}`;
    try { await fetch('/courses', { method: 'POST', body: new FormData(f), headers: { 'X-Requested-With': 'fetch' } }); }
    catch { b.classList.toggle('on'); }
  }));

  // Partager la liste de courses
  const share = $('[data-share]');
  if (share) share.addEventListener('click', async () => {
    const text = $$('.aisle').map(a => $('h2', a).textContent + '\n' + $$('.check:not(.on)', a).map(c => '- ' + $('.nm', c).textContent + ($('.qt', c).textContent.trim() ? ' : ' + $('.qt', c).textContent.trim() : '')).join('\n')).join('\n\n');
    if (navigator.share) { try { await navigator.share({ title: 'Liste de courses', text }); } catch {} }
    else { await navigator.clipboard.writeText(text); share.textContent = 'Liste copiée'; }
  });

  // Copier le lien d'invitation
  const cp = $('[data-copy-btn]');
  if (cp) cp.addEventListener('click', async () => { await navigator.clipboard.writeText($('[data-copy]').value); cp.textContent = 'Lien copié'; });

  // Lire la recette
  const cook = $('[data-cook]');
  if (cook) {
    const slides = $$('[data-slide]', cook), bars = $$('.cook-bar i', cook);
    const prev = $('[data-prev]', cook), next = $('[data-next]', cook), nav = $('.cook-nav', cook);
    let i = 0;
    const show = n => {
      i = Math.max(0, Math.min(slides.length - 1, n));
      slides.forEach((s, k) => { s.hidden = k !== i; });
      bars.forEach((b, k) => b.classList.toggle('on', k <= i));
      prev.style.visibility = i === 0 ? 'hidden' : 'visible';
      next.textContent = i === 0 ? 'Commencer →' : (i === slides.length - 2 ? 'Terminer →' : 'Suivant →');
      nav.style.display = i === slides.length - 1 ? 'none' : 'flex';
      window.scrollTo(0, 0);
    };
    prev.addEventListener('click', () => show(i - 1));
    next.addEventListener('click', () => show(i + 1));
    document.addEventListener('keydown', e => { if (e.key === 'ArrowRight') show(i + 1); if (e.key === 'ArrowLeft') show(i - 1); });
    let x0 = null;
    cook.addEventListener('touchstart', e => { x0 = e.touches[0].clientX; }, { passive: true });
    cook.addEventListener('touchend', e => {
      if (x0 === null) return; const dx = e.changedTouches[0].clientX - x0; x0 = null;
      if (Math.abs(dx) > 70 && i < slides.length - 1) show(i + (dx < 0 ? 1 : -1));
    });
    show(0);

    // Écran maintenu allumé
    if (cook.dataset.awake === '1' && 'wakeLock' in navigator) {
      const tag = $('[data-awake-tag]', cook);
      const lock = async () => { try { await navigator.wakeLock.request('screen'); tag.hidden = false; } catch { tag.hidden = true; } };
      lock(); document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') lock(); });
    }

    // Minuteurs
    const beep = () => { try {
      const ctx = new (window.AudioContext || window.webkitAudioContext)();
      [0, .35, .7].forEach(t => { const o = ctx.createOscillator(), g = ctx.createGain(); o.frequency.value = 880; o.connect(g); g.connect(ctx.destination); g.gain.setValueAtTime(.25, ctx.currentTime + t); g.gain.exponentialRampToValueAtTime(.001, ctx.currentTime + t + .3); o.start(ctx.currentTime + t); o.stop(ctx.currentTime + t + .3); });
    } catch {} };
    $$('[data-timer]', cook).forEach(t => {
      const total = +t.dataset.timer, clock = $('[data-clock]', t), btn = $('[data-timer-btn]', t);
      let left = total, id = null, end = 0;
      const draw = () => { clock.textContent = String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0'); };
      const stop = () => { clearInterval(id); id = null; };
      btn.addEventListener('click', () => {
        if (id) { stop(); btn.textContent = 'Reprendre'; return; }
        if (left <= 0) { left = total; t.classList.remove('done'); draw(); btn.textContent = 'Lancer'; return; }
        end = Date.now() + left * 1000; btn.textContent = 'Pause';
        id = setInterval(() => {
          left = Math.max(0, Math.round((end - Date.now()) / 1000)); draw();
          if (left <= 0) { stop(); t.classList.add('done'); btn.textContent = 'Relancer'; if (cook.dataset.sound === '1') beep(); if (navigator.vibrate) navigator.vibrate([200, 100, 200]); }
        }, 250);
      });
    });
  }
})();

// Grille des recettes : 2 ou 3 colonnes, choix gardé un an
document.querySelectorAll('[data-cols]').forEach(b => b.addEventListener('click', () => {
  const three = b.dataset.cols === '3';
  document.cookie = 'grille=' + (three ? '3' : '2') + ';path=/;max-age=31536000;samesite=lax';
  document.querySelectorAll('[data-grid]').forEach(g => g.classList.toggle('three', three));
  document.querySelectorAll('[data-cols]').forEach(x => { const on = x.dataset.cols === b.dataset.cols; x.classList.toggle('soft', !on); x.setAttribute('aria-pressed', on); });
}));

// Partager une recette : copie son lien
document.querySelectorAll('[data-copy-link]').forEach(b => b.addEventListener('click', async () => {
  const url = location.origin + b.dataset.copyLink, label = b.querySelector('span');
  let ok = false;
  try { await navigator.clipboard.writeText(url); ok = true; } catch {
    const t = document.createElement('textarea'); t.value = url; t.setAttribute('readonly', ''); t.style.position = 'fixed'; t.style.opacity = '0';
    document.body.appendChild(t); t.select(); try { ok = document.execCommand('copy'); } catch {} t.remove();
  }
  if (!ok) { window.prompt('Copie ce lien :', url); return; }
  label.textContent = 'Lien copié ✓'; clearTimeout(b._t); b._t = setTimeout(() => { label.textContent = 'Copier le lien'; }, 2200);
}));

// Nombre de personnes : mise à jour sur place, sans recharger la page
(() => {
  // Secours si la mise à jour sur place échoue : on recharge en gardant la position.
  const SK = 'foody-scroll';
  try {
    const sv = JSON.parse(sessionStorage.getItem(SK) || 'null');
    sessionStorage.removeItem(SK);
    if (sv && sv.p === location.pathname && Date.now() - sv.t < 10000) {
      if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
      const go = () => window.scrollTo(0, sv.y);
      go(); window.addEventListener('load', go, { once: true });
    }
  } catch {}
  const keep = () => { try { sessionStorage.setItem(SK, JSON.stringify({ p: location.pathname, y: window.scrollY, t: Date.now() })); } catch {} };

  // Recopie la nouvelle page dans l'ancienne, nœud par nœud : seuls les textes et attributs qui changent sont touchés.
  const sync = (a, b) => {
    if (a.nodeType !== b.nodeType || a.nodeName !== b.nodeName) { a.replaceWith(document.importNode(b, true)); return; }
    if (a.nodeType !== 1) { if (a.nodeValue !== b.nodeValue) a.nodeValue = b.nodeValue; return; }
    if (a.childNodes.length !== b.childNodes.length) { a.replaceWith(document.importNode(b, true)); return; }
    for (const at of [...a.attributes]) if (!b.hasAttribute(at.name)) a.removeAttribute(at.name);
    for (const at of [...b.attributes]) if (a.getAttribute(at.name) !== at.value) a.setAttribute(at.name, at.value);
    const x = [...a.childNodes], y = [...b.childNodes];
    x.forEach((n, k) => sync(n, y[k]));
  };
  let busy = false;
  const live = async (url, opts, fallback) => {
    if (busy) return;
    busy = true;
    try {
      const res = await fetch(url, Object.assign({ credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } }, opts));
      if (!res.ok || new URL(res.url).pathname !== location.pathname) throw new Error('page');
      const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
      const from = doc.querySelector('main'), to = document.querySelector('main');
      if (!from || !to) throw new Error('main');
      sync(to, from);
      if (!opts.method) history.replaceState(null, '', res.url);
    } catch { keep(); fallback(); }
    busy = false;
  };
  document.addEventListener('click', e => {
    const a = e.target.closest && e.target.closest('.stepper a[href]');
    if (!a || e.metaKey || e.ctrlKey || e.shiftKey || e.button) return;
    e.preventDefault();
    live(a.href, {}, () => { location.href = a.href; });
  });
  document.addEventListener('submit', e => {
    const f = e.target;
    if (!f.matches || !f.matches('form.stepper')) return;
    e.preventDefault();
    const data = new URLSearchParams(new FormData(f)), sub = e.submitter;
    if (sub && sub.name) data.set(sub.name, sub.value);
    live(f.action || location.href, { method: 'POST', body: data }, () => {
      if (sub && sub.name) { const h = document.createElement('input'); h.type = 'hidden'; h.name = sub.name; h.value = sub.value; f.appendChild(h); }
      f.submit();
    });
  });
})();
