/* Dashboard: user data real API theke ashe, baki numbers demo -- module banale replace korba. */
(async function () {
  if (!Auth.token) return location.replace('/admin/login');

  const $ = s => document.querySelector(s);
  const NS = 'http://www.w3.org/2000/svg';

  /* ---------- theme / mobile menu ---------- */
  const setThemeIcon = () => {
    const dark = document.documentElement.dataset.theme === 'dark';
    $('#themeBtn').innerHTML = `<svg class="i"><use href="#i-${dark ? 'sun' : 'moon'}"/></svg>`;
  };
  setThemeIcon();
  $('#themeBtn').addEventListener('click', () => {
    const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = next;
    localStorage.setItem('theme', next);
    setThemeIcon();
  });
  const side = $('#side'), scrim = $('#scrim');
  const toggleMenu = open => { side.classList.toggle('open', open); scrim.classList.toggle('on', open); };
  $('#menuBtn').addEventListener('click', () => toggleMenu(true));
  scrim.addEventListener('click', () => toggleMenu(false));

  /* ---------- auth ---------- */
  let user;
  try {
    ({ data: user } = await api('/auth/me'));
  } catch (e) {
    if (e.status !== 401) toast(e.message, 'bad');
    return;
  }

  $('#uName').textContent = user.name.split(' ')[0];
  $('#meName').textContent = user.name;
  $('#meEmail').textContent = user.email;
  $('#meAv').textContent = user.name.trim()[0].toUpperCase();
  const h = new Date().getHours();
  $('#greet').textContent = h < 12 ? 'Good morning' : h < 17 ? 'Good afternoon' : 'Good evening';
  $('#today').textContent = new Date().toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });

  $('#logoutBtn').addEventListener('click', async () => {
    try { await api('/auth/logout', { method: 'POST' }); } catch {}
    Auth.clear();
    location.href = '/admin/login';
  });

  document.body.classList.remove('is-loading');

  /* ---------- helpers ---------- */
  const smooth = pts => {
    let d = `M${pts[0][0]},${pts[0][1]}`;
    for (let i = 1; i < pts.length; i++) {
      const [x0, y0] = pts[i - 1], [x1, y1] = pts[i], cx = (x0 + x1) / 2;
      d += ` C${cx},${y0} ${cx},${y1} ${x1},${y1}`;
    }
    return d;
  };
  const gen = (n, seed, base, amp) => {
    let s = seed; const a = [];
    for (let i = 0; i < n; i++) {
      s = (s * 9301 + 49297) % 233280;
      a.push(Math.round(base + Math.sin(i / 2.2) * amp * 0.6 + (s / 233280) * amp + i * base * 0.012));
    }
    return a;
  };
  const money = v => '$' + v.toLocaleString('en-US');

  /* ---------- stat cards ---------- */
  const stats = [
    { label: 'Revenue',       value: '$48,260', delta: 12.4, data: gen(12, 3, 40, 30) },
    { label: 'Orders',        value: '1,284',   delta: 8.1,  data: gen(12, 7, 40, 25) },
    { label: 'New customers', value: '392',     delta: -2.3, data: gen(12, 11, 60, 30).reverse() },
    { label: 'Conversion',    value: '3.8%',    delta: 0.6,  data: gen(12, 5, 30, 20) },
  ];
  const spark = (vals, color) => {
    const w = 120, hh = 36, min = Math.min(...vals), max = Math.max(...vals);
    const pts = vals.map((v, i) => [i / (vals.length - 1) * w, hh - 4 - (v - min) / (max - min || 1) * (hh - 8)]);
    return `<svg viewBox="0 0 ${w} ${hh}" preserveAspectRatio="none" class="spark"><path d="${smooth(pts)}" fill="none" stroke="${color}" stroke-width="2" stroke-linecap="round"/></svg>`;
  };
  $('#stats').innerHTML = stats.map(s => {
    const up = s.delta >= 0;
    return `<article class="card stat">
      <div class="stat-top"><span class="muted">${s.label}</span>
        <span class="pill ${up ? 'ok' : 'bad'}"><svg class="i xs"><use href="#i-${up ? 'up' : 'down'}"/></svg>${Math.abs(s.delta)}%</span></div>
      <div class="stat-bot"><b class="num">${s.value}</b>${spark(s.data, up ? 'var(--mint)' : 'var(--rose)')}</div>
    </article>`;
  }).join('');

  /* ---------- revenue chart ---------- */
  const DATA = {
    7:  { cur: gen(7, 21, 5200, 2600),  prev: gen(7, 5, 4600, 2200),  labels: ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] },
    30: { cur: gen(30, 9, 4800, 2800),  prev: gen(30, 2, 4300, 2400), labels: Array.from({ length: 30 }, (_, i) => String(i + 1)) },
  };
  const W = 720, H = 290, L = 46, R = 12, T = 14, B = 30;

  function renderChart(range) {
    const d = DATA[range], n = d.cur.length;
    const max = Math.ceil(Math.max(...d.cur, ...d.prev) * 1.1 / 2000) * 2000;
    const x = i => L + i / (n - 1) * (W - L - R);
    const y = v => T + (1 - v / max) * (H - T - B);
    const cur = d.cur.map((v, i) => [x(i), y(v)]);
    const prev = d.prev.map((v, i) => [x(i), y(v)]);

    const grid = [0, 1, 2, 3, 4].map(k => {
      const v = max / 4 * k;
      return `<line x1="${L}" x2="${W - R}" y1="${y(v)}" y2="${y(v)}" class="grid"/>
              <text x="${L - 8}" y="${y(v) + 4}" text-anchor="end" class="axis">$${Math.round(v / 1000)}k</text>`;
    }).join('');
    const step = n > 10 ? 5 : 1;
    const xl = d.labels.map((t, i) => (i % step === 0 || i === n - 1) && !(n > 10 && n - 1 - i < 3 && i !== n - 1)
      ? `<text x="${x(i)}" y="${H - 8}" text-anchor="middle" class="axis">${t}</text>` : '').join('');

    $('#chart').innerHTML = `
      <svg viewBox="0 0 ${W} ${H}" role="img" aria-label="Revenue chart">
        <defs><linearGradient id="g" x1="0" x2="0" y1="0" y2="1">
          <stop offset="0" stop-color="var(--accent)" stop-opacity=".28"/><stop offset="1" stop-color="var(--accent)" stop-opacity="0"/>
        </linearGradient></defs>
        ${grid}${xl}
        <path d="${smooth(prev)}" class="prev"/>
        <path d="${smooth(cur)} L${x(n - 1)},${y(0)} L${x(0)},${y(0)} Z" fill="url(#g)"/>
        <path d="${smooth(cur)}" class="line"/>
        <line id="cx" y1="${T}" y2="${H - B}" class="cross" opacity="0"/>
        <circle id="cd" r="5.5" class="cdot" opacity="0"/>
      </svg>
      <div class="tip" id="tip"></div>`;

    const total = d.cur.reduce((a, b) => a + b, 0), ptotal = d.prev.reduce((a, b) => a + b, 0);
    const delta = ((total - ptotal) / ptotal * 100);
    $('#chartTotal').textContent = money(total);
    const pill = $('#chartDelta');
    pill.className = 'pill ' + (delta >= 0 ? 'ok' : 'bad');
    pill.textContent = (delta >= 0 ? '+' : '') + delta.toFixed(1) + '%';

    const svg = $('#chart svg'), cx = $('#cx'), cd = $('#cd'), tip = $('#tip');
    const show = i => {
      const r = svg.getBoundingClientRect(), sx = r.width / W, sy = r.height / H;
      cx.setAttribute('x1', x(i)); cx.setAttribute('x2', x(i)); cx.setAttribute('opacity', 1);
      cd.setAttribute('cx', x(i)); cd.setAttribute('cy', y(d.cur[i])); cd.setAttribute('opacity', 1);
      tip.style.left = x(i) * sx + 'px'; tip.style.top = y(d.cur[i]) * sy + 'px';
      tip.innerHTML = `<small>${range == 7 ? d.labels[i] : 'Day ' + d.labels[i]}</small><b>${money(d.cur[i])}</b>`;
      tip.style.opacity = 1;
    };
    svg.addEventListener('pointermove', e => {
      const r = svg.getBoundingClientRect();
      const px = (e.clientX - r.left) / r.width * W;
      show(Math.max(0, Math.min(n - 1, Math.round((px - L) / (W - L - R) * (n - 1)))));
    });
    svg.addEventListener('pointerleave', () => { cx.setAttribute('opacity', 0); cd.setAttribute('opacity', 0); tip.style.opacity = 0; });
  }
  renderChart(7);
  $('#range').addEventListener('click', e => {
    const b = e.target.closest('button'); if (!b) return;
    document.querySelectorAll('#range button').forEach(x => x.classList.toggle('on', x === b));
    renderChart(+b.dataset.r);
  });

  /* ---------- sources / donut ---------- */
  const src = [
    { n: 'Direct',   v: 38, c: 'var(--accent)' },
    { n: 'Search',   v: 29, c: 'var(--mint)' },
    { n: 'Social',   v: 21, c: 'var(--amber)' },
    { n: 'Referral', v: 12, c: 'var(--rose)' },
  ];
  let acc = 0;
  $('.donut').style.background = 'conic-gradient(' + src.map(s => { const a = acc; acc += s.v; return `${s.c} ${a}% ${acc}%`; }).join(',') + ')';
  $('#sources').innerHTML = src.map(s => `<li><i class="dot" style="background:${s.c}"></i><span>${s.n}</span><b>${s.v}%</b></li>`).join('');

  /* ---------- orders ---------- */
  const orders = [
    ['Nadia Rahman',  'ORD-1048', 'ok',   'Paid',      '$248.00'],
    ['Tanvir Hasan',  'ORD-1047', 'wait', 'Pending',   '$96.50'],
    ['Maya Chowdhury','ORD-1046', 'ok',   'Paid',      '$1,120.00'],
    ['Imran Kabir',   'ORD-1045', 'bad',  'Refunded',  '$74.20'],
    ['Sara Ahmed',    'ORD-1044', 'wait', 'Pending',   '$312.80'],
  ];
  $('#orders').innerHTML = orders.map(o => `<tr>
    <td><div class="who"><span class="av">${o[0][0]}</span>${o[0]}</div></td>
    <td class="muted">${o[1]}</td><td><span class="pill ${o[2]}">${o[3]}</span></td><td class="r"><b>${o[4]}</b></td></tr>`).join('');

  /* ---------- activity ---------- */
  const feed = [
    ['New order ORD-1048 was paid', '4 min ago', 'var(--mint)'],
    ['Imran Kabir requested a refund', '32 min ago', 'var(--rose)'],
    ['Stock is low on 3 products', '1 hour ago', 'var(--amber)'],
    ['12 new customers signed up', '3 hours ago', 'var(--accent)'],
    ['Weekly report is ready', 'Yesterday', 'var(--accent)'],
  ];
  $('#feed').innerHTML = feed.map(f => `<li><i class="dot" style="background:${f[2]}"></i><div><span>${f[0]}</span><small>${f[1]}</small></div></li>`).join('');
})();
