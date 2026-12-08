(function () {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];

  /* ---------- toast ---------- */
  function toast(msg, type = '') {
    const el = document.createElement('div');
    el.className = 'toast ' + type;
    el.textContent = msg;
    $('#toasts').appendChild(el);
    setTimeout(() => el.remove(), 3500);
  }
  window.toast = toast;
  $$('[data-flash]').forEach(el => setTimeout(() => el.remove(), 3500));

  /* ---------- theme ---------- */
  const themeBtn = $('#themeBtn');
  const icon = () => {
    const dark = document.documentElement.dataset.theme === 'dark';
    themeBtn.innerHTML = `<svg class="i"><use href="#i-${dark ? 'sun' : 'moon'}"/></svg>`;
  };
  if (themeBtn) {
    icon();
    themeBtn.addEventListener('click', () => {
      const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
      document.documentElement.dataset.theme = next;
      try { localStorage.setItem('theme', next); } catch (e) {}
      icon();
    });
  }

  /* ---------- mobile menu ---------- */
  const side = $('#side'), scrim = $('#scrim');
  const menu = open => { side.classList.toggle('open', open); scrim.classList.toggle('on', open); };
  $('#menuBtn')?.addEventListener('click', () => menu(true));
  scrim?.addEventListener('click', () => menu(false));

  /* ---------- copy ---------- */
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-copy]');
    if (!b) return;
    navigator.clipboard.writeText(b.dataset.copy).then(() => toast('Copied to clipboard'));
  });

  /* ---------- confirm dialog (form[data-confirm]) ---------- */
  const dlg = $('#confirmDlg');
  document.addEventListener('submit', e => {
    const form = e.target, msg = form.dataset.confirm;
    if (!msg || !dlg) return;
    e.preventDefault();
    $('#dlgMsg').textContent = msg;
    dlg.showModal();
    $('#dlgYes').onclick = () => { dlg.close(); form.submit(); };
    $('#dlgNo').onclick = () => dlg.close();
  });

  /* ---------- slider form: image preview + live preview ---------- */
  const input = $('#imageInput');
  if (input) {
    const dropImg = $('#dropImg'), pvImg = $('#pvImg'), drop = $('#drop');
    input.addEventListener('change', () => {
      const f = input.files[0];
      if (!f) return;
      const url = URL.createObjectURL(f);
      [dropImg, pvImg].forEach(img => { img.src = url; img.hidden = false; });
      drop.classList.add('has');
    });
    ['dragenter', 'dragover'].forEach(t => drop.addEventListener(t, () => drop.classList.add('over')));
    ['dragleave', 'drop'].forEach(t => drop.addEventListener(t, () => drop.classList.remove('over')));

    const map = { title: ['#pvTitle', 'Your title'], subtitle: ['#pvSub', ''], button: ['#pvBtn', ''] };
    $$('[data-pv]').forEach(el => el.addEventListener('input', () => {
      const [sel, fallback] = map[el.dataset.pv];
      const target = $(sel);
      target.textContent = el.value || fallback;
      if (el.dataset.pv === 'button') target.hidden = !el.value;
    }));
  }

  /* ---------- slider list: drag & drop reorder ---------- */
  const list = $('#slideList');
  if (list) {
    let dragged = null;
    const csrf = $('meta[name="csrf-token"]').content;

    const after = y => $$('.slide-row:not(.dragging)', list).reduce((best, el) => {
      const box = el.getBoundingClientRect(), offset = y - box.top - box.height / 2;
      return offset < 0 && offset > best.offset ? { offset, el } : best;
    }, { offset: -Infinity }).el;

    list.addEventListener('dragstart', e => {
      dragged = e.target.closest('.slide-row');
      if (!dragged) return;
      dragged.classList.add('dragging');
      e.dataTransfer.effectAllowed = 'move';
    });
    list.addEventListener('dragover', e => {
      if (!dragged) return;
      e.preventDefault();
      const next = after(e.clientY);
      next ? list.insertBefore(dragged, next) : list.appendChild(dragged);
    });
    list.addEventListener('dragend', async () => {
      if (!dragged) return;
      dragged.classList.remove('dragging');
      dragged = null;
      try {
        const res = await fetch(list.dataset.reorderUrl, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
          body: JSON.stringify({ ids: $$('.slide-row', list).map(li => +li.dataset.id) }),
        });
        if (!res.ok) throw new Error();
        toast('Order saved');
      } catch (e) {
        toast('Could not save the order. Refresh and try again.', 'bad');
      }
    });
  }
})();
