// Agenda: where to find Zoet Gebaar. Two sources are combined:
// - api/agenda.php: the moments the team enters in the portal at /admin (the usual way);
// - data/agenda.csv on GitHub, with the columns datum, einddatum (optioneel), uur, wat, waar.
//   A comma or a semicolon (as Excel saves it in Belgium) both work. tests/agenda.test.cjs checks
//   the file with the same functions, so a broken file never goes live.
// Past dates disappear automatically. With more than three moments, the list shows three, fades the
// fourth and puts an arrow on it to fold the rest open or closed.
(() => {
  const COLUMNS = ['datum', 'einddatum', 'uur', 'wat', 'waar'];
  const SHOWN = 3;

  function parseDate(value) {
    const text = String(value ?? '').trim();
    let y, m, d, match = text.match(/^(\d{4})-(\d{1,2})-(\d{1,2})$/);
    if (match) [, y, m, d] = match.map(Number);
    else if ((match = text.match(/^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$/))) [, d, m, y] = match.map(Number);
    else return null;
    const date = new Date(y, m - 1, d);
    return date.getFullYear() === y && date.getMonth() === m - 1 && date.getDate() === d ? date : null;
  }

  /** Splits CSV text into rows of cells. Quotes allow a comma inside a cell ("Markt, Gent"). */
  function csvRows(text) {
    const source = String(text ?? '').replace(/^\uFEFF/, '');
    const firstLine = source.split('\n', 1)[0];
    const sep = firstLine.split(';').length > firstLine.split(',').length ? ';' : ',';
    const rows = [];
    let row = [], field = '', quoted = false;
    for (let i = 0; i < source.length; i++) {
      const c = source[i];
      if (quoted) {
        if (c === '"' && source[i + 1] === '"') { field += '"'; i++; }
        else if (c === '"') quoted = false;
        else field += c;
      } else if (c === '"') quoted = true;
      else if (c === sep) { row.push(field); field = ''; }
      else if (c === '\n') { row.push(field); rows.push(row); row = []; field = ''; }
      else if (c !== '\r') field += c;
    }
    if (field || row.length) { row.push(field); rows.push(row); }
    return rows.filter(cells => cells.some(cell => cell.trim() !== ''));
  }

  function parseCsv(text) {
    const [head = [], ...body] = csvRows(text);
    const keys = head.map(h => h.trim().toLowerCase());
    return body.map(cells => Object.fromEntries(keys.map((k, i) => [k, (cells[i] ?? '').trim()])));
  }

  function normalise(raw) {
    const start = parseDate(raw.datum ?? raw.date);
    if (!start) return null;
    const end = parseDate(raw.einddatum ?? raw.end) || start;
    const title = String(raw.wat ?? raw.title ?? '').trim();
    if (!title) return null;
    return {start, end, title, place: String(raw.waar ?? raw.place ?? '').trim(), time: String(raw.uur ?? raw.time ?? '').trim()};
  }

  function render(events) {
    const today = new Date(); today.setHours(0, 0, 0, 0);
    const upcoming = events.map(normalise).filter(e => e && e.end >= today).sort((a, b) => a.start - b.start)
      .filter((e, i, all) => !all.slice(0, i).some(o => +o.start === +e.start && o.title === e.title && o.place === e.place));
    list.replaceChildren();
    if (!upcoming.length) { list.hidden = true; empty.hidden = false; toggle.hidden = true; return; }
    const day = new Intl.DateTimeFormat('nl-BE', {day: 'numeric'});
    const month = new Intl.DateTimeFormat('nl-BE', {month: 'long'});
    const weekday = new Intl.DateTimeFormat('nl-BE', {weekday: 'long'});
    const full = new Intl.DateTimeFormat('nl-BE', {day: 'numeric', month: 'long'});
    for (const e of upcoming) {
      const li = document.createElement('li'); li.className = 'agenda-item';
      const date = document.createElement('div'); date.className = 'agenda-date';
      const d = document.createElement('span'); d.className = 'agenda-day'; d.textContent = day.format(e.start);
      const m = document.createElement('span'); m.className = 'agenda-month';
      const wd = document.createElement('span'); wd.textContent = weekday.format(e.start);
      const strong = document.createElement('strong'); strong.textContent = month.format(e.start);
      m.append(wd, strong);
      date.append(d, m);
      const info = document.createElement('div');
      const h = document.createElement('h3'); h.textContent = e.title;
      info.append(h);
      if (e.place) { const p = document.createElement('p'); p.className = 'agenda-place'; p.textContent = e.place; info.append(p); }
      const time = document.createElement('p'); time.className = 'agenda-time';
      const multi = e.end > e.start;
      time.textContent = [multi ? `Tot en met ${full.format(e.end)}` : '', e.time].filter(Boolean).join(', ');
      li.append(date, info, time);
      list.append(li);
    }
    list.hidden = false; empty.hidden = true;
    toggle.hidden = upcoming.length <= SHOWN;
    fold(upcoming.length > SHOWN);
    window.ZoetMotion?.reveal([...list.children].slice(0, SHOWN + 1));
  }

  /** Shows the first three moments and the faded fourth (folded), or all of them. */
  function fold(folded) {
    const items = [...list.children];
    list.classList.toggle('is-folded', folded);
    items.forEach((li, i) => {
      li.hidden = folded && i > SHOWN;
      li.classList.toggle('is-peek', folded && i === SHOWN);
      if (folded && i === SHOWN) li.setAttribute('aria-hidden', 'true'); else li.removeAttribute('aria-hidden');
    });
    toggle.setAttribute('aria-expanded', String(!folded));
    toggle.querySelector('.sr-only').textContent = folded ? `Toon alle ${items.length} verkoopmomenten` : 'Toon minder verkoopmomenten';
    toggle.title = folded ? 'Toon alle verkoopmomenten' : 'Toon minder';
  }

  if (typeof window !== 'undefined') window.ZoetAgenda = {COLUMNS, parseDate, csvRows, parseCsv, normalise};

  const list = typeof document !== 'undefined' ? document.getElementById('agenda-list') : null;
  const empty = typeof document !== 'undefined' ? document.getElementById('agenda-empty') : null;
  const toggle = typeof document !== 'undefined' ? document.getElementById('agenda-toggle') : null;
  if (!list || !empty || !toggle) return;

  toggle.addEventListener('click', () => {
    const open = toggle.getAttribute('aria-expanded') !== 'true';
    fold(!open);
    if (open) window.ZoetMotion?.reveal([...list.children].slice(SHOWN + 1));
    else if (list.getBoundingClientRect().top < 0) list.scrollIntoView({block: 'start'});
    window.ScrollTrigger?.refresh();
  });
  // A click on the faded fourth moment opens the list too.
  list.addEventListener('click', event => {
    if (list.classList.contains('is-folded') && event.target.closest('.is-peek')) toggle.click();
  });

  const portal = fetch('api/agenda.php', {cache: 'no-cache', headers: {Accept: 'application/json'}})
    .then(r => (r.ok ? r.json() : []))
    .then(data => (Array.isArray(data) ? data : []))
    .catch(() => []);
  const csv = fetch('data/agenda.csv', {cache: 'no-cache'})
    .then(r => (r.ok ? r.text() : ''))
    .then(parseCsv)
    .catch(() => []);
  Promise.all([portal, csv]).then(([a, b]) => render([...a, ...b]));
})();
