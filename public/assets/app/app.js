/* The Alora phone app. Plain JavaScript, no build step. Text from customers only ever goes in as text, never as HTML. */
const view = document.getElementById('view'), tabs = document.getElementById('tabs'), toastBox = document.getElementById('toast');
let me = { csrf: '', cats: [], prefs: {} }, sendCount = 0, screen = 0;

// ---- Small helpers ----------------------------------------------------------

function h(tag, props = {}, ...kids) {
  const el = document.createElement(tag);
  for (const [k, v] of Object.entries(props || {})) {
    if (v == null || v === false) continue;
    if (k.startsWith('on')) el.addEventListener(k.slice(2), v);
    else if (k in el && !['list', 'form', 'role'].includes(k) && !k.includes('-')) el[k] = v;
    else el.setAttribute(k, v === true ? '' : v);
  }
  el.append(...kids.flat(9).filter((x) => x != null && x !== false).map((x) => (x instanceof Node ? x : String(x))));
  return el;
}
const ICONS = {
  today: 'M4 11l8-7 8 7v9h-5v-6H9v6H4z', orders: 'M4 8l8-4 8 4v9l-8 4-8-4zM4 8l8 4 8-4M12 12v9', add: 'M12 4v16M4 12h16',
  products: 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z', more: 'M4 7h16M4 12h16M4 17h16', back: 'M15 5l-7 7 7 7',
  events: 'M12 4a8 8 0 1 0 0 16c1.5 0 2-1 1.5-2-.6-1.4.1-2.5 1.5-2.5h2c2 0 3-1.3 3-3C20 7.5 16.5 4 12 4zM7.8 11.5h.01M10.5 7.8h.01M15 8.5h.01',
  calendar: 'M4 6h16v14H4zM4 10.5h16M8.5 3.5V8M15.5 3.5V8', next: 'M9 5l7 7-7 7',
  camera: 'M4 8h4l2-3h4l2 3h4v11H4zM12 16.5a3.2 3.2 0 1 0 0-6.4 3.2 3.2 0 0 0 0 6.4z', image: 'M4 5h16v14H4zM4 16l5-5 4 4 3-3 4 4',
};
function icon(name) {
  const s = document.createElementNS('http://www.w3.org/2000/svg', 'svg'), p = document.createElementNS('http://www.w3.org/2000/svg', 'path');
  s.setAttribute('viewBox', '0 0 24 24'); s.setAttribute('aria-hidden', 'true'); p.setAttribute('d', ICONS[name]); s.append(p);
  return s;
}
const rand = (c) => 'R' + (c / 100).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
const pic = (path) => (path ? h('img', { className: 'pic', src: `/media/${path}-600.webp`, alt: '', loading: 'lazy' }) : h('span', { className: 'pic' }));
const when = (t) => {
  if (!t) return '';
  const d = new Date(t), day = (x) => new Date(x.getFullYear(), x.getMonth(), x.getDate()), n = Math.round((day(new Date()) - day(d)) / 864e5);
  const time = d.toLocaleTimeString('en-ZA', { hour: '2-digit', minute: '2-digit' });
  return n === 0 ? `Today ${time}` : n === 1 ? `Yesterday ${time}` : `${d.toLocaleDateString('en-ZA', { day: 'numeric', month: 'short' })}, ${time}`;
};
let toastTimer;
function toast(text, bad = false) {
  toastBox.textContent = text; toastBox.className = 'on' + (bad ? ' bad' : '');
  clearTimeout(toastTimer); toastTimer = setTimeout(() => { toastBox.className = ''; }, bad ? 6000 : 3000);
}

/** Talk to the shop. A GET when there is no body. Errors come back as a plain sentence to show. */
async function api(path, body, again = true) {
  let form = null;
  if (body) { form = new FormData(); for (const [k, v] of Object.entries(body)) if (v != null) form.append(k, v === true ? '1' : v === false ? '' : v); }
  let res;
  const [where, query] = path.split('?'), url = `/admin/app/api/${where}/${query ? '?' + query : ''}`;   // the shop redirects addresses without the last slash, which would lose a POST
  try { res = await fetch(url, form ? { method: 'POST', body: form, headers: { 'X-CSRF-Token': me.csrf } } : {}); }
  catch { throw Object.assign(new Error('No internet. Check your connection and try again.'), { offline: true }); }
  const data = await res.json().catch(() => ({ error: 'The shop did not answer properly. Please try again.' }));
  if (res.status === 419 && again) { me.csrf = data.csrf; return api(path, body, false); }
  if (res.status === 401) { location.href = '/admin/login/'; throw new Error('Please sign in again.'); }
  if (!res.ok || data.error) throw new Error(data.error || 'Something went wrong. Please try again.');
  return data;
}

/** A button that shows it is working and cannot be pressed twice. */
function act(label, fn, cls = '') {
  const b = h('button', { type: 'button', className: 'btn ' + cls, onclick: async () => {
    b.disabled = true;
    try { await fn(); } catch (e) { toast(e.message, true); } finally { b.disabled = false; }
  } }, label);
  return b;
}

// ---- Screens ----------------------------------------------------------------

const TABS = [['', 'Today', 'today'], ['orders', 'Orders', 'orders'], ['events', 'Events calendar', 'events'], ['add', 'Add product', 'add'], ['products', 'Products', 'products'], ['calendar', 'Selling calendar', 'calendar'], ['more', 'More', 'more']];
function drawTabs(cur) {
  tabs.replaceChildren(...TABS.map(([k, label, ic]) => h('a', { href: '#/' + k, className: k === 'add' ? 'add' : '', 'aria-current': cur === k ? 'page' : null },
    icon(ic), h('span', {}, label), k === 'orders' && sendCount ? h('b', { 'aria-label': `${sendCount} to send out` }, sendCount) : k === 'events' && eventCount ? h('b', { 'aria-label': `${eventCount} new requests` }, eventCount) : null)));
}

async function go() {
  const [, tab = '', id] = (location.hash.slice(1) || '/').split('/'), mine = ++screen;
  document.querySelectorAll('.sheet').forEach((s) => s.close());
  drawTabs(tab); scrollTo(0, 0);
  const show = (...nodes) => { if (mine === screen) { view.replaceChildren(...nodes.flat().filter(Boolean)); } };
  show(h('p', { className: 'wait' }, 'Loading…'));
  try {
    await ({ '': today, orders: id ? order : orders, add, products: id ? editProduct : products, calendar, events, more }[tab] || today)(show, +id);
  } catch (e) {
    show(h('p', { className: 'wait' }, e.message), h('p', { style: 'text-align:center' }, h('button', { className: 'btn light', onclick: go }, 'Try again')));
  }
}

const orderRow = (o) => h('li', {}, h('a', { className: 'row', href: `#/orders/${o.id}` },
  h('span', { className: 'pics' }, o.images.length ? o.images.map(pic) : pic()),
  h('span', { className: 'grow' }, h('strong', { className: 't' }, o.name), h('small', {}, `${o.number}, ${o.pieces} ${o.pieces === 1 ? 'item' : 'items'}`, h('br'), when(o.time))),
  h('span', { className: 'right' }, h('strong', { className: 'num' }, o.total), h('br'), h('span', { className: 'tag ' + o.status }, o.digital && o.status === 'paid' ? 'PDF sent' : o.label))));

async function today(show) {
  const d = await api('home');
  sendCount = d.send_count; eventCount = d.event_new; drawTabs('');
  const hour = new Date().getHours();
  show(
    h('h1', {}, `Good ${hour < 12 ? 'morning' : hour < 18 ? 'afternoon' : 'evening'}${me.name ? ', ' + me.name.split(' ')[0] : ''}`),
    installCard(), notifyCard(),
    d.sandbox && h('div', { className: 'tell' }, h('p', {}, 'Payments are in test mode. No real money comes in yet.')),
    h('div', { className: 'sum' }, h('div', {}, h('small', {}, 'Sales today'), h('strong', {}, d.today), h('small', {}, d.today_orders === 1 ? '1 paid order' : `${d.today_orders} paid orders`)),
      h('div', {}, h('small', {}, 'This month'), h('strong', {}, d.month), d.unpaid ? h('small', {}, `${d.unpaid} not paid yet`) : null)),
    h('h2', {}, 'To send out'),
    d.send.length ? h('ul', { className: 'list' }, d.send.map(orderRow)) : h('p', { className: 'soft' }, 'Nothing is waiting. New paid orders show up here.'),
    d.event_new || d.events.length ? [h('h2', {}, 'Events'), d.event_new ? h('p', {}, h('a', { href: '#/events', className: 'link' }, d.event_new === 1 ? '1 new request to answer' : `${d.event_new} new requests to answer`)) : null,
      d.events.length ? h('ul', { className: 'list' }, d.events.map((e) => eventRow(e))) : null] : null,
    d.promos.length ? [h('h2', {}, 'Promote now'), h('ul', { className: 'list' }, d.promos.slice(0, 4).map((p) => promoRow(p))),
      h('a', { href: '#/calendar', className: 'link', onclick: () => { calShow = 'now'; } }, d.promos.length > 4 ? `See all ${d.promos.length} in the calendar` : 'Open the calendar')] : null,
    d.low.length ? [h('h2', {}, 'Running low'), h('ul', { className: 'list' }, d.low.map(productRow)), h('a', { href: '#/products', className: 'link', onclick: () => { filter = { show: 'low', q: '', cat: 0 }; } }, 'See all low stock')] : null,
  );
}

let orderShow = 'send', orderQ = '';
async function orders(show) {
  const list = h('div', {}), load = async () => {
    const d = await api(`orders?show=${orderShow}&q=${encodeURIComponent(orderQ)}`);
    if (orderShow === 'send' && !orderQ) { sendCount = d.orders.length; drawTabs('orders'); }
    list.replaceChildren(d.orders.length ? h('ul', { className: 'list' }, d.orders.map(orderRow)) : h('p', { className: 'wait' }, orderQ ? 'No order matches that.' : 'No orders here.'));
  };
  const chips = h('div', { className: 'chips scroll' });
  const draw = () => chips.replaceChildren(...[['send', 'To send out'], ['all', 'All'], ['unpaid', 'Not paid'], ['sent', 'Sent'], ['cancelled', 'Cancelled']].map(([k, l]) =>
    h('button', { className: 'chip', 'aria-pressed': String(orderShow === k), onclick: () => { orderShow = k; draw(); load().catch((e) => toast(e.message, true)); } }, l)));
  draw(); await load();
  show(h('h1', {}, 'Orders'), searchBox('Name, phone or order number', orderQ, (v) => { orderQ = v; return load(); }), chips, list);
}

function searchBox(label, value, fn) {
  let t;
  return h('input', { type: 'search', placeholder: label, 'aria-label': label, value, enterKeyHint: 'search',
    oninput: (e) => { clearTimeout(t); t = setTimeout(() => fn(e.target.value.trim()).catch((x) => toast(x.message, true)), 300); } });
}

async function order(show, id, given) {
  const o = given || (await api(`orders/${id}`)).order;
  const step = (status, title) => orderStep(o, status, title, (fresh) => order(show, id, fresh));
  const open = !['cancelled', 'completed'].includes(o.status);
  const copy = [o.name, o.phone, o.address].filter(Boolean).join('\n');
  show(
    h('a', { className: 'back', href: '#/orders' }, icon('back'), 'Orders'),
    h('h1', {}, `Order ${o.number}`),
    h('p', { className: 'pay' + (o.paid ? '' : ' no') }, o.status === 'cancelled' ? 'Cancelled' : o.paid ? `Paid ${o.total}` : 'Not paid yet',
      h('small', {}, o.paid ? `${when(o.paid_at)}${o.payfast ? `, Payfast payment ${o.payfast}` : ''}` : `Placed ${when(o.placed_at)}. This changes by itself when Payfast confirms the payment.`)),
    h('p', { style: 'margin-top:12px' }, h('span', { className: 'tag ' + o.status }, o.label), o.tracking ? ` Tracking ${o.tracking}` : ''),
    o.status === 'paid' && !o.digital ? h('div', { className: 'btns' }, act('Mark as packed', () => step('packed', 'Mark as packed')), act('Mark as sent', () => step('shipped', 'Mark as sent'), 'light')) : null,
    o.status === 'packed' ? h('div', { className: 'btns' }, act('Mark as sent', () => step('shipped', 'Mark as sent'))) : null,
    o.status === 'shipped' || (o.status === 'paid' && o.digital) ? h('div', { className: 'btns' }, act('Mark as completed', () => step('completed', 'Mark as completed'), 'light')) : null,
    h('h2', {}, 'What they ordered'),
    h('ul', { className: 'list' }, o.items.map((i) => h('li', {}, h(i.product ? 'a' : 'div', { className: 'row', ...(i.product ? { href: `#/products/${i.product}` } : {}) },
      pic(i.image), h('span', { className: 'grow' }, h('strong', {}, i.name), h('br'), h('small', {}, `Quantity ${i.qty}`)), h('span', { className: 'num' }, i.line))))),
    h('table', { className: 'sums num' }, h('tbody', {}, [['Items', o.subtotal], o.discount && ['Discount', '-' + o.discount], [o.ship, o.shipping], ['Total', o.total]].filter(Boolean).map(([a, b]) => h('tr', {}, h('td', {}, a), h('td', {}, b))))),
    h('h2', {}, 'Customer'),
    h('p', { className: 'where' }, h('strong', {}, o.name), '\n', o.phone, '\n', o.email),
    h('div', { className: 'btns' }, h('a', { className: 'btn light', href: `https://wa.me/${o.wa}?text=${encodeURIComponent(`Hi ${o.name.split(' ')[0]}, this is Alora about your order ${o.number}.`)}`, target: '_blank', rel: 'noopener' }, 'WhatsApp'),
      h('a', { className: 'btn light', href: 'tel:' + o.phone.replace(/[^\d+]/g, '') }, 'Call')),
    h('h2', {}, o.digital ? 'Delivery' : 'Send to'),
    h('p', { className: 'where' }, o.ship, o.address ? '\n' + o.address.split(', ').join('\n') : ''),
    o.address ? act('Copy name, number and address', async () => { await navigator.clipboard.writeText(copy); toast('Copied.'); }, 'light wide') : null,
    o.note ? [h('h2', {}, 'Note from the customer'), h('p', { className: 'where' }, noteText(o.note))] : null,
    h('h2', {}, 'History'),
    h('ul', { className: 'log' }, o.events.map((e) => h('li', {}, h('strong', {}, e.label), ' ', h('small', {}, [when(e.time), e.by, e.emailed && 'customer emailed'].filter(Boolean).join(', ')), e.note ? h('div', { className: 'soft' }, e.note) : null))),
    h('div', { className: 'btns' }, h('a', { className: 'btn light', href: `/admin/orders/${o.id}/packing/`, target: '_blank' }, 'Packing slip'), act('Add a note', () => step('note', 'Add a note'), 'light')),
    open ? act('Cancel this order', () => step('cancelled', 'Cancel this order'), 'red wide') : null,
  );
}

/** Customer note, with Teachers Box pictures as links staff can open. */
const noteText = (t) => t.split(/(\S*\/admin\/uploads\/\d{8}-[a-f0-9]{16}\.(?:jpg|png|webp|heic)\/?)/).map((x) => {
  const m = x.match(/\/admin\/uploads\/[\w.-]+/);
  return m ? h('a', { href: m[0], target: '_blank' }, 'open picture') : x;
});

function orderStep(o, status, title, done) {
  const err = h('p', { className: 'err', role: 'alert' }), note = h('textarea', {}), track = h('input', { value: o.tracking || '', autocomplete: 'off' });
  const tick = (label, on) => { const i = h('input', { type: 'checkbox', checked: on }); return [i, h('label', { className: 'tick' }, i, label)]; };
  const [none, noneRow] = tick('There is no tracking number', false), [mail, mailRow] = tick('Email the customer', true), [stock, stockRow] = tick('Put the items back in stock', true);
  const s = sheet(title,
    status === 'shipped' ? [h('label', { className: 'f' }, 'PUDO tracking number', track), noneRow] : null,
    status === 'cancelled' && o.paid ? [h('p', {}, 'This does not pay the money back. Do that in Payfast.'), stockRow] : null,
    h('label', { className: 'f' }, 'Note ', h('small', {}, status === 'note' ? 'only you see this' : 'optional, the customer sees it in the email'), note),
    status !== 'note' && o.paid ? mailRow : null, err,
    h('div', { className: 'btns' }, act(status === 'note' ? 'Save note' : title, async () => {
      err.textContent = '';
      try {
        const r = await api(`orders/${o.id}`, { status, note: note.value, tracking: track.value, no_tracking: none.checked, restock: status === 'cancelled' && stock.checked, email_customer: mail.checked });
        s.close(); toast(r.message); done(r.order);
      } catch (e) { err.textContent = e.message; }
    }, status === 'cancelled' ? 'red' : '')));
}

// ---- Selling calendar -------------------------------------------------------

const STATUS = { todo: 'To do', stock: 'Preparing stock', promoting: 'Promoting', done: 'Done', skipped: 'Skipped' };
const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const dayOf = (t) => { const [y, m, d] = t.split('-').map(Number); return new Date(y, m - 1, d); };
const nice = (t, year = false) => dayOf(t).toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short', ...(year ? { year: 'numeric' } : {}) }).replace(',', '');
const monthName = (t) => dayOf(t + '-01').toLocaleDateString('en-ZA', { month: 'long', year: 'numeric' });
const closed = (p) => p.status === 'done' || p.status === 'skipped';
const over = (p) => (p.end || p.day) < iso(new Date());
let calShow = 'now', calMonth = iso(new Date()).slice(0, 7), calDay = null, promoTypes = [];

/** One date: tick it off on the left, open it on the right. `changed` runs after anything in it was changed. */
function promoRow(p, changed = () => {}) {
  const li = h('li', {}), today = iso(new Date());
  const draw = () => {
    li.className = closed(p) ? 'off' : '';
    const box = h('input', { type: 'checkbox', checked: p.status === 'done', 'aria-label': `${p.event} is done`, onchange: async () => {
      const was = p.status; p.status = box.checked ? 'done' : 'todo'; draw();
      try { await api(`calendar/${p.id}`, { status: p.status }); toast(p.status === 'done' ? 'Ticked off.' : 'Back on the list.'); changed(); } catch (e) { p.status = was; draw(); toast(e.message, true); }
    } });
    li.replaceChildren(h('div', { className: 'row promo' }, h('label', { className: 'tickbox' }, box),
      h('button', { type: 'button', className: 'grow', onclick: () => promoSheet(p, () => { draw(); changed(); }) },
        h('strong', {}, p.event), h('span', { className: 'num' }, nice(p.day) + (p.end ? ` to ${nice(p.end)}` : '')), h('small', {}, p.type + (p.unsure ? ', date not confirmed yet' : '')),
        closed(p) ? null : h('span', { className: 'from num' + (p.start <= today && !over(p) ? ' now' : '') }, p.start > today || over(p) ? `Start promoting ${nice(p.start)}` : p.status === 'promoting' ? `Promoting, planned from ${nice(p.start)}` : `Start promoting now (from ${nice(p.start)})`),
        p.idea ? h('small', { className: 'idea' }, p.idea) : null,
        ['stock', 'promoting', 'skipped'].includes(p.status) ? h('span', { className: 'tag ' + (p.status === 'promoting' ? 'shipped' : p.status === 'stock' ? 'paid' : '') }, STATUS[p.status]) : null)));
  };
  draw();
  return li;
}

/** One month as a grid. mark(day) says what is on it: { event, own, gone, dot, label }. */
function monthGrid(month, picked, mark, toMonth, pick) {
  const first = dayOf(month + '-01'), lead = (first.getDay() + 6) % 7, days = new Date(first.getFullYear(), first.getMonth() + 1, 0).getDate(), today = iso(new Date());
  const move = (n) => toMonth(iso(new Date(first.getFullYear(), first.getMonth() + n, 1)).slice(0, 7));
  const cells = Array.from({ length: days }, (_, i) => {
    const t = `${month}-${String(i + 1).padStart(2, '0')}`, m = mark(t);
    return h('button', { type: 'button', className: (t === today ? 'today ' : '') + (m.event ? 'event ' : '') + (m.own ? 'own ' : '') + (m.both ? 'both ' : '') + (m.event && m.gone ? 'gone' : ''), 'aria-pressed': String(picked === t),
      'aria-label': [nice(t), ...m.label].filter(Boolean).join(': '), onclick: () => pick(t) }, h('span', {}, i + 1), m.dot ? h('i') : null);
  });
  return [h('div', { className: 'month' }, h('button', { type: 'button', 'aria-label': 'Previous month', onclick: () => move(-1) }, icon('back')), h('h2', {}, monthName(month)), h('button', { type: 'button', 'aria-label': 'Next month', onclick: () => move(1) }, icon('next'))),
    h('div', { className: 'grid' }, ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'].map((d) => h('small', {}, d)), Array.from({ length: lead }, () => h('span')), cells)];
}

async function calendar(show) {
  const all = (await api('calendar')).promos, today = iso(new Date()), body = h('div', {}), chips = h('div', { className: 'chips scroll' });
  promoTypes = [...new Set(all.map((p) => p.type).filter(Boolean))].sort();
  const list = (ps, none) => (ps.length ? h('ul', { className: 'list' }, ps.map((p) => promoRow(p, refresh))) : h('p', { className: 'soft' }, none));
  const byStart = (a, b) => (a.start < b.start ? -1 : a.start > b.start ? 1 : 0);
  const refresh = () => { if (calShow === 'month') draw(); };          // ticked rows stay where they are, so a slip is easy to undo
  const views = {
    now() {
      const soon = iso(new Date(Date.now() + 21 * 864e5)), open = all.filter((p) => !closed(p) && !over(p));
      return [h('h2', {}, 'Promote now'), list(open.filter((p) => p.start <= today), 'Nothing to promote today.'),
        h('h2', {}, 'Starting in the next 3 weeks'), list(open.filter((p) => p.start > today && p.start <= soon).sort(byStart), 'Nothing starts in the next 3 weeks.')];
    },
    month() {
      const grid = monthGrid(calMonth, calDay, (t) => {
        const on = all.filter((p) => p.day === t), from = all.filter((p) => p.start === t && !closed(p));
        return { event: on.length, gone: on.every(closed), dot: from.length, label: [on.length && on.map((p) => p.event).join(', '), from.length && 'start promoting ' + from.map((p) => p.event).join(', ')] };
      }, (m) => { calMonth = m; calDay = null; draw(); }, (t) => { calDay = calDay === t ? null : t; draw(); });
      const hits = all.filter((p) => (calDay ? p.day === calDay || p.start === calDay || (p.end && p.day <= calDay && p.end >= calDay) : p.day.startsWith(calMonth) || p.start.startsWith(calMonth)));
      const dates = hits.filter((p) => (calDay ? p.start !== calDay || p.day === calDay : p.day.startsWith(calMonth))), starts = hits.filter((p) => !dates.includes(p)).sort(byStart);
      return [grid,
        h('p', { className: 'key soft' }, h('b', {}, '1'), ' special date', h('i'), ' start promoting'),
        h('h2', {}, calDay ? nice(calDay) : 'Dates this month'), list(dates, calDay ? 'No special date on this day.' : 'No special dates this month.'),
        starts.length ? [h('h2', {}, calDay ? 'Start promoting on this day' : 'Start promoting this month, for later'), list(starts)] : null];
    },
    all() {
      const open = all.filter((p) => !over(p)), months = [...new Set(open.map((p) => p.day.slice(0, 7)))];
      return months.length ? months.map((m) => [h('h2', {}, monthName(m)), list(open.filter((p) => p.day.startsWith(m)))]) : h('p', { className: 'wait' }, 'No dates coming up. Tap Add a date.');
    },
    done: () => list(all.filter((p) => closed(p) || over(p)).reverse(), 'Nothing here yet.'),
  };
  const draw = () => {
    chips.replaceChildren(...[['now', 'To do'], ['month', 'Month'], ['all', 'All dates'], ['done', 'Done and past']].map(([k, l]) =>
      h('button', { className: 'chip', 'aria-pressed': String(calShow === k), onclick: () => { calShow = k; draw(); } }, l)));
    body.replaceChildren(...[views[calShow]()].flat(9).filter(Boolean));
  };
  draw();
  show(h('h1', {}, 'Selling calendar'), chips, body, h('div', { className: 'btns' }, h('button', { type: 'button', className: 'btn light', onclick: () => promoForm(null) }, 'Add a date')));
}

/** Everything about one date, with its status and her own notes. */
function promoSheet(p, changed) {
  const row = (label, text) => (text ? h('p', { className: 'fact' }, h('small', {}, label), text) : null);
  const chips = h('div', { className: 'chips' }), note = h('textarea', { value: p.mine });
  const draw = () => chips.replaceChildren(...Object.entries(STATUS).map(([k, l]) => h('button', { type: 'button', className: 'chip', 'aria-pressed': String(p.status === k), onclick: async () => {
    const was = p.status; p.status = k; draw();
    try { await api(`calendar/${p.id}`, { status: k }); changed(); } catch (e) { p.status = was; draw(); toast(e.message, true); }
  } }, l)));
  draw();
  const s = sheet(p.event,
    row('Date', nice(p.day, true) + (p.end ? ` to ${nice(p.end, true)}` : '') + (p.unsure ? ' (not confirmed yet)' : '')), row('Type', p.type), row('Start promoting', nice(p.start, true)), row('Product idea', p.idea), row('Good to know', p.notes),
    h('div', { className: 'f' }, 'Where are you with it?', chips),
    h('label', { className: 'f' }, 'My notes', note),
    act('Save my notes', async () => { await api(`calendar/${p.id}`, { mine: note.value }); p.mine = note.value.trim(); toast('Saved.'); s.close(); }, 'wide'),
    h('div', { className: 'btns' }, h('button', { type: 'button', className: 'btn light', onclick: () => { s.close(); promoForm(p); } }, 'Change this date'),
      act('Delete', async () => { if (!confirm(`Delete "${p.event}" from the calendar? To keep it but leave it out this year, choose Skipped.`)) return; await api(`calendar/${p.id}/delete`, {}); s.close(); toast('Deleted.'); go(); }, 'red')));
}

/** Add a date, or change one. */
function promoForm(p) {
  const v = { event: p?.event || '', day: p?.day || '', end: p?.end || '', start: p?.start || '', type: p?.type || '', idea: p?.idea || '' }, err = h('p', { className: 'err', role: 'alert' });
  const field = (k, label, props = {}, extra = null) => h('label', { className: 'f' }, label, extra ? h('small', {}, extra) : null, h(props.tag || 'input', { value: v[k], ...props, tag: null, oninput: (e) => { v[k] = e.target.value; } }));
  const s = sheet(p ? 'Change this date' : 'Add a date', field('event', 'Event', { maxLength: 160, autocapitalize: 'sentences' }), field('day', 'Date', { type: 'date' }), field('end', 'Last day ', { type: 'date' }, 'only when it lasts longer'),
    field('start', 'Start promoting', { type: 'date' }), field('type', 'Type', { list: 'promo-types', maxLength: 60 }), h('datalist', { id: 'promo-types' }, promoTypes.map((t) => h('option', { value: t }))),
    field('idea', 'Product idea', { tag: 'textarea' }), err,
    act('Save', async () => {
      err.textContent = '';
      try { await api(p ? `calendar/${p.id}` : 'calendar', v); s.close(); toast('Saved.'); go(); } catch (e) { err.textContent = e.message; }
    }, 'wide'));
}

// ---- Events calendar --------------------------------------------------------

const EV = { new: 'New request', confirmed: 'Confirmed', done: 'Done', cancelled: 'Cancelled' }, evOpen = (e) => e.status === 'new' || e.status === 'confirmed';
let eventCount = 0, evMonth = iso(new Date()).slice(0, 7), evDay = null, evTypes = [], evPay = '';

function eventRow(e) {
  return h('li', { className: evOpen(e) ? '' : 'off' }, h('button', { type: 'button', className: 'row evrow' + (e.own ? ' own' : ''), onclick: () => eventSheet(e) },
    h('span', { className: 'grow' }, h('strong', { className: 't' }, e.type), h('span', { className: 'num' }, nice(e.day) + (e.time ? ` at ${e.time}` : '')), h('br'),
      h('small', {}, [e.own ? 'My own event' : e.name, e.own && e.name !== 'Alora' && e.name, e.place, e.people && `${e.own ? 'about ' : ''}${e.people} people`].filter(Boolean).join(', '))),
    h('span', { className: 'tag ' + ({ new: 'paid', confirmed: 'shipped', cancelled: 'cancelled' }[e.status] || '') }, EV[e.status])));
}

async function events(show) {
  const d = await api('events'), all = d.events, today = iso(new Date()), body = h('div', {});
  evTypes = d.types; evPay = d.pay || ''; eventCount = all.filter((e) => e.status === 'new').length; drawTabs('events');
  const list = (es, none) => (es.length ? h('ul', { className: 'list' }, es.map(eventRow)) : h('p', { className: 'soft' }, none));
  const draw = () => {
    const fresh = all.filter((e) => e.status === 'new'), coming = all.filter((e) => evOpen(e) && e.day >= today), rest = all.filter((e) => !coming.includes(e) && e.status !== 'new').reverse();
    const billed = all.filter((e) => e.invoice).sort((a, b) => (a.invoice.paid >= a.invoice.total) - (b.invoice.paid >= b.invoice.total));
    body.replaceChildren(...[
      monthGrid(evMonth, evDay, (t) => {
        const on = all.filter((e) => e.day === t && e.status !== 'cancelled');
        return { event: on.some((e) => e.status !== 'new'), own: on.some((e) => e.own), both: on.some((e) => e.own) && on.some((e) => !e.own && e.status !== 'new'), gone: on.every((e) => e.status === 'done'), dot: on.some((e) => e.status === 'new'), label: on.map((e) => `${e.own ? 'my own event, ' : ''}${e.type}, ${EV[e.status]}`) };
      }, (m) => { evMonth = m; evDay = null; draw(); }, (t) => { evDay = evDay === t ? null : t; draw(); }),
      h('p', { className: 'key soft' }, h('b', { className: 'own' }), ' my own event', h('b', {}, '1'), ' customer', h('i'), ' new request'),
      evDay ? [h('h2', {}, nice(evDay)), list(all.filter((e) => e.day === evDay), 'Nothing on this day.')]
        : [fresh.length ? [h('h2', {}, 'New requests'), list(fresh)] : null, h('h2', {}, 'Coming up'), list(coming.filter((e) => e.status !== 'new'), 'No events booked yet.'),
          h('h2', {}, 'Invoices'), billed.length ? h('ul', { className: 'list' }, billed.map(invoiceRow)) : h('p', { className: 'soft' }, 'No invoices yet. Tap a customer\'s event, then Make an invoice.'),
          rest.length ? [h('h2', {}, 'Past and cancelled'), list(rest)] : null],
    ].flat(9).filter(Boolean));
  };
  draw();
  show(h('h1', {}, 'Events calendar'), body, h('div', { className: 'btns' }, h('button', { type: 'button', className: 'btn light', onclick: () => eventForm(null) }, 'Add an event')));
}

function eventSheet(e) {
  const row = (label, text) => (text ? h('p', { className: 'fact' }, h('small', {}, label), text) : null), note = h('textarea', { value: e.mine });
  const step = (status, text) => async () => { await api(`events/${e.id}`, { status }); s.close(); toast(text); go(); };
  const s = sheet(e.type,
    h('p', {}, h('span', { className: 'tag ' + ({ new: 'paid', confirmed: 'shipped', cancelled: 'cancelled' }[e.status] || '') }, EV[e.status])),
    row('Date', nice(e.day, true) + (e.time ? ` at ${e.time}` : '')), row(e.own ? 'My own event' : 'Name', e.name), row('Phone', e.phone), row('Email', e.email), row('Place', e.place), e.own ? row('Estimated number of people', e.people && `About ${e.people}`) : row('How many people', e.people), row('Message', e.message),
    e.wa || e.email ? h('div', { className: 'btns' }, e.wa ? h('a', { className: 'btn', target: '_blank', href: `https://wa.me/${e.wa}?text=${encodeURIComponent(`Hi ${e.name.split(' ')[0]}! This is Alora, about your ${e.type} on ${nice(e.day)}.`)}` }, 'WhatsApp') : null,
      e.wa ? h('a', { className: 'btn light', href: `tel:+${e.wa}` }, 'Call') : null, e.email ? h('a', { className: 'btn light', href: `mailto:${e.email}` }, 'Email') : null) : null,
    h('div', { className: 'btns' }, e.status !== 'confirmed' ? act('Confirm this event', step('confirmed', 'Confirmed.'), e.status === 'new' ? '' : 'light') : act('Mark as done', step('done', 'Done.'), 'light'),
      evOpen(e) ? act('Cancel this event', async () => { if (confirm(e.own ? 'Cancel this event?' : 'Cancel this event? The customer is not told automatically.')) await step('cancelled', 'Cancelled.')(); }, 'light') : null),
    e.own ? null : h('div', { className: 'btns' }, h('button', { type: 'button', className: 'btn' + (e.invoice ? '' : ' light'), onclick: () => { s.close(); invoiceSheet(e); } }, e.invoice ? `Invoice ${e.invoice.number}: ${invState(e)[0]}` : 'Make an invoice')),
    h('label', { className: 'f' }, 'My notes ', h('small', {}, 'price, deposit, what to bring'), note),
    act('Save my notes', async () => { await api(`events/${e.id}`, { mine: note.value }); e.mine = note.value.trim(); toast('Saved.'); s.close(); }, 'wide'),
    h('div', { className: 'btns' }, h('button', { type: 'button', className: 'btn light', onclick: () => { s.close(); eventForm(e); } }, 'Change'),
      act('Delete', async () => { if (!confirm('Delete this event for good?')) return; await api(`events/${e.id}/delete`, {}); s.close(); toast('Deleted.'); go(); }, 'red')));
}

// ---- Event invoices ---------------------------------------------------------

function invState(e) {
  const i = e.invoice;
  return e.status === 'cancelled' ? ['Cancelled', 'cancelled'] : i.paid >= i.total ? ['Paid in full', 'shipped'] : i.paid >= i.deposit ? ['Deposit paid', 'packed'] : ['Not paid', 'paid'];
}

function invoiceRow(e) {
  const [label, cls] = invState(e), i = e.invoice;
  return h('li', {}, h('button', { type: 'button', className: 'row evrow', onclick: () => invoiceSheet(e) },
    h('span', { className: 'grow' }, h('strong', { className: 't' }, `${i.number}, ${e.name}`), h('span', { className: 'num' }, rand(i.total)), h('br'), h('small', {}, `${e.type}, ${nice(e.day)}` + (i.paid && i.paid < i.total ? `, ${rand(i.total - i.paid)} to pay` : ''))),
    h('span', { className: 'tag ' + cls }, label)));
}

/** Make, change and send an event's invoice. The deposit follows the total at 25% until she types her own. */
function invoiceSheet(e) {
  const i = e.invoice, plain = (c) => (c / 100).toFixed(2).replace(/\.00$/, '').replace('.', ','), cents = (t) => Math.round(parseFloat(String(t).replace(/[R\s]/gi, '').replace(',', '.')) * 100) || 0;
  const lines = i ? i.items.map((l) => ({ name: l.name, qty: String(l.qty), price: plain(l.unit) })) : [{ name: `${e.type}, per person`, qty: String(e.people || 1), price: '' }];
  const total = () => lines.reduce((t, l) => t + (parseInt(l.qty, 10) || 0) * cents(l.price), 0), quarter = () => Math.ceil(total() / 400) * 100;
  const box = h('div', {}), sum = h('p', { className: 'fact num' }), err = h('p', { className: 'err', role: 'alert' });
  let own = i && i.deposit !== quarter(), changed = !i;
  const deposit = h('input', { inputMode: 'decimal', value: i ? plain(i.deposit) : '', oninput: () => { own = true; changed = true; } });
  const paid = h('input', { inputMode: 'decimal', value: i?.paid ? plain(i.paid) : '', placeholder: '0', oninput: () => { changed = true; } });
  const note = h('textarea', { value: i?.note || '', maxLength: 1000, oninput: () => { changed = true; } }), pay = h('textarea', { value: evPay, maxLength: 600, oninput: () => { changed = true; } });
  const count = () => { sum.replaceChildren(h('small', {}, 'Total'), h('strong', {}, rand(total()))); if (!own) deposit.value = total() ? plain(quarter()) : ''; };
  const draw = () => {
    box.replaceChildren(...lines.map((l, n) => {
      const input = (k, label, props) => h('label', { className: 'f' }, label, h('input', { value: l[k], ...props, oninput: (x) => { l[k] = x.target.value; changed = true; count(); } }));
      return h('div', { className: 'invline' }, input('name', 'What it is for', { list: 'inv-things', maxLength: 160, autocapitalize: 'sentences' }),
        h('div', { className: 'two' }, input('qty', 'How many', { inputMode: 'numeric' }), input('price', 'Price each', { inputMode: 'decimal', placeholder: 'R' })),
        lines.length > 1 ? h('button', { type: 'button', className: 'btn light', 'aria-label': `Take out ${l.name || 'this line'}`, onclick: () => { lines.splice(n, 1); changed = true; draw(); } }, 'Take out') : null);
    }));
    count();
  };
  const save = async () => {
    err.textContent = '';
    try {
      const d = await api(`events/${e.id}/invoice`, { items: JSON.stringify(lines), deposit: deposit.value, paid: paid.value, note: note.value, pay: pay.value });
      evPay = pay.value.trim(); return d.event;
    } catch (x) { err.textContent = x.message; err.scrollIntoView({ block: 'center' }); return null; }
  };
  const text = i && `Hi ${e.name.split(' ')[0]}! Here is your Alora invoice ${i.number} for your ${e.type} on ${nice(e.day, true)}.\n\nTotal: ${rand(i.total)}\n${i.paid >= i.total ? 'Paid in full, thank you!' : i.paid >= i.deposit ? `Received: ${rand(i.paid)}\nStill to pay: ${rand(i.total - i.paid)}` : `Deposit to book your date: ${rand(i.deposit)}`}\n\n${i.link}`;
  // What is sent is what was saved, so changes must be saved first.
  const ready = (x) => { if (changed) { x.preventDefault(); toast('Save your changes first, then send it.', true); } };
  const s = sheet(i ? `Invoice ${i.number}` : 'Make an invoice',
    h('p', {}, i ? h('span', { className: 'tag ' + invState(e)[1] }, invState(e)[0]) : null, i ? ' ' : null, `${e.name}, ${e.type}, ${nice(e.day, true)}`),
    i ? h('div', { className: 'btns' }, e.wa ? h('a', { className: 'btn', target: '_blank', href: `https://wa.me/${e.wa}?text=${encodeURIComponent(text)}`, onclick: ready }, 'Send on WhatsApp') : null,
      e.email ? h('a', { className: 'btn light', href: `mailto:${e.email}?subject=${encodeURIComponent(`Alora invoice ${i.number}`)}&body=${encodeURIComponent(text)}`, onclick: ready }, 'Email') : null,
      h('a', { className: 'btn light', target: '_blank', href: i.link, onclick: ready }, 'See it or save as PDF')) : null,
    i && !e.wa && !e.email ? h('p', { className: 'soft' }, 'To send it from here, add their phone number: open the event and tap Change.') : null,
    h('h2', {}, 'What you are charging for'), box, h('datalist', { id: 'inv-things' }, ['Canvas painting, per person', 'Glass painting, per person', 'Paint and brushes', 'Decorations', 'Snacks and drinks', 'Set-up and packing up', 'Travel'].map((t) => h('option', { value: t }))),
    h('div', { className: 'btns' }, h('button', { type: 'button', className: 'btn light', onclick: () => { lines.push({ name: '', qty: '1', price: '' }); changed = true; draw(); box.lastElementChild.querySelector('input').focus(); } }, 'Add another line')), sum,
    h('div', { className: 'two' }, h('label', { className: 'f' }, 'Deposit ', h('small', {}, 'at least 25%'), deposit), h('label', { className: 'f' }, 'Received ', h('small', {}, 'so far'), paid)),
    h('div', { className: 'btns' }, h('button', { type: 'button', className: 'btn light', onclick: () => { paid.value = deposit.value; changed = true; } }, 'Deposit was paid'), h('button', { type: 'button', className: 'btn light', onclick: () => { paid.value = plain(total()); changed = true; } }, 'All of it was paid')),
    h('label', { className: 'f' }, 'Note for the customer ', h('small', {}, 'only if you want one'), note),
    h('label', { className: 'f' }, 'How they pay you ', h('small', {}, 'your bank details; used on every invoice'), pay), err,
    act(i ? 'Save changes' : 'Save invoice', async () => { const d = await save(); if (!d) return; s.close(); toast('Saved.'); await go(); invoiceSheet(d); }, 'wide'));
  draw();
}

function eventForm(e) {
  const v = { type: e?.type || '', day: e?.day || evDay || '', time: e?.time || '', name: e?.name || '', phone: e?.phone || '', email: e?.email || '', place: e?.place || '', people: e?.people || '', own: !e || e.own ? '1' : '' }, err = h('p', { className: 'err', role: 'alert' });
  const howMany = () => (v.own ? 'Estimated number of people' : 'How many people'), count = h('span', {}, howMany());   // an estimate is only for her own events
  const own = h('label', { className: 'tick' }, h('input', { type: 'checkbox', checked: !!v.own, onchange: (x) => { v.own = x.target.checked ? '1' : ''; count.textContent = howMany(); } }), 'This is my own Alora event');
  const field = (k, label, props = {}) => h('label', { className: 'f' }, label, h('input', { value: v[k], ...props, oninput: (x) => { v[k] = x.target.value; } }));
  const s = sheet(e ? 'Change this event' : 'Add an event', own, h('p', { className: 'soft' }, 'Take the tick away when it is for a customer.'), field('type', 'What kind of event', { list: 'event-types', maxLength: 80 }), h('datalist', { id: 'event-types' }, evTypes.map((t) => h('option', { value: t }))),
    h('div', { className: 'two' }, field('day', 'Date', { type: 'date' }), field('time', 'Time', { type: 'time' })), field('name', 'Who is it for', { maxLength: 120, autocapitalize: 'words' }),
    field('phone', 'Phone', { type: 'tel' }), field('email', 'Email', { type: 'email' }), field('place', 'Place', { maxLength: 200 }), field('people', count, { inputMode: 'numeric' }), err,
    act('Save', async () => { err.textContent = ''; try { await api(e ? `events/${e.id}` : 'events', v); s.close(); toast('Saved.'); go(); } catch (x) { err.textContent = x.message; } }, 'wide'));
}

// ---- Products ---------------------------------------------------------------

let filter = { show: 'active', q: '', cat: 0 };
function productRow(p) {
  const li = h('li', { className: p.active ? '' : 'off' });
  const setStock = async (body, box) => { try { p.stock = (await api(`products/${p.id}/stock`, body)).product.stock; } catch (e) { toast(e.message, true); } if (box) box.value = p.stock ?? ''; draw(); };
  const draw = () => {
    const num = p.stock === null ? null : h('input', { inputMode: 'numeric', value: p.stock, 'aria-label': `Stock of ${p.name}`, onfocus: (e) => e.target.select(),
      onchange: (e) => (/^\d+$/.test(e.target.value) ? setStock({ stock: e.target.value }) : draw()) });
    li.replaceChildren(h('div', { className: 'row' },
      h('a', { href: `#/products/${p.id}`, className: 'row grow', style: 'padding:0' }, pic(p.image),
        h('span', { className: 'grow' }, h('strong', { className: 't' }, p.name), h('span', { className: 'num soft' }, rand(p.price)), ' ',
          !p.active ? h('span', { className: 'tag' }, 'Hidden') : p.stock === 0 ? h('span', { className: 'tag none' }, 'Sold out') : null)),
      num ? h('span', { className: 'step num' }, h('button', { 'aria-label': `One less ${p.name}`, onclick: () => setStock({ add: -1 }) }, '−'), num, h('button', { 'aria-label': `One more ${p.name}`, onclick: () => setStock({ add: 1 }) }, '+'))
        : h('small', { className: 'right' }, p.digital ? 'PDF' : 'Not counted')));
  };
  draw();
  return li;
}

async function products(show) {
  const list = h('ul', { className: 'list' }), more = h('div', { className: 'btns' }), chips = h('div', { className: 'chips scroll' });
  let from = 0, turn = 0;
  const load = async (fresh = true) => {
    const mine = ++turn; if (fresh) from = 0;
    const d = await api(`products?show=${filter.show}&cat=${filter.cat}&from=${from}&q=${encodeURIComponent(filter.q)}`);
    if (mine !== turn) return;
    if (fresh) list.replaceChildren();
    list.append(...d.products.map(productRow)); from += d.products.length;
    if (!from) list.replaceChildren(h('li', { className: 'wait' }, 'No products here.'));
    more.replaceChildren(...(d.more ? [act('Show more', () => load(false), 'light')] : []));
  };
  const draw = () => chips.replaceChildren(...[['active', 'In the shop'], ['low', 'Low stock'], ['hidden', 'Hidden']].map(([k, l]) =>
    h('button', { className: 'chip', 'aria-pressed': String(filter.show === k), onclick: () => { filter.show = k; draw(); load().catch((e) => toast(e.message, true)); } }, l)));
  const cat = h('select', { 'aria-label': 'Category', onchange: (e) => { filter.cat = +e.target.value; load().catch((x) => toast(x.message, true)); } },
    h('option', { value: 0 }, 'All categories'), me.cats.map((c) => h('option', { value: c.id, selected: c.id === filter.cat }, c.name)));
  draw(); await load();
  show(h('h1', {}, 'Products'), searchBox('Search products', filter.q, (v) => { filter.q = v; return load(); }), cat, chips, list, more);
}

/** The fields shared by "add" and "edit". `v` is filled in as she types. */
function productFields(v, changed = () => {}) {
  const set = (k) => (e) => { v[k] = e.target.value; changed(); };
  const chips = h('div', { className: 'chips', role: 'group', 'aria-label': 'Categories' });
  const draw = () => chips.replaceChildren(...me.cats.map((c) => h('button', { type: 'button', className: 'chip', 'aria-pressed': String(v.cats.includes(c.id)),
    onclick: () => { v.cats = v.cats.includes(c.id) ? v.cats.filter((x) => x !== c.id) : [...v.cats, c.id]; draw(); changed(); } }, c.name)));
  draw();
  const count = h('input', { inputMode: 'numeric', value: v.stock ?? 1, 'aria-label': 'How many in stock', onfocus: (e) => e.target.select(), oninput: () => put() });
  const always = h('input', { type: 'checkbox', checked: v.stock === null, onchange: () => put() });
  const bump = (n) => { count.value = Math.max(0, (parseInt(count.value, 10) || 0) + n); put(); };
  const stepper = h('span', { className: 'step num' }, h('button', { type: 'button', 'aria-label': 'One less', onclick: () => bump(-1) }, '−'), count, h('button', { type: 'button', 'aria-label': 'One more', onclick: () => bump(1) }, '+'));
  const put = () => { stepper.hidden = always.checked; v.stock = always.checked ? null : count.value.trim(); changed(); };
  stepper.hidden = always.checked;
  return [
    h('label', { className: 'f' }, 'Name', h('input', { value: v.name, maxLength: 160, autocapitalize: 'words', oninput: set('name') })),
    h('div', { className: 'two' },
      h('label', { className: 'f' }, 'Price (R)', h('input', { value: v.price, inputMode: 'decimal', placeholder: '120', oninput: set('price') })),
      h('label', { className: 'f' }, 'Old price ', h('small', {}, 'only for a sale'), h('input', { value: v.was, inputMode: 'decimal', oninput: set('was') }))),
    h('div', { className: 'f' }, 'Category', chips),
    v.digital ? null : h('div', { className: 'f' }, h('div', { style: 'margin-bottom:8px' }, 'How many in stock'), stepper, h('label', { className: 'tick', style: 'font-weight:400' }, always, 'Always available, do not count')),
    v.digital || v.special ? null : h('label', { className: 'f' }, 'Colours or designs to choose from ', h('small', {}, 'optional. Add a number to count each one'), h('input', { value: v.colours || '', placeholder: 'Pink 2, Green 4, Orange 2', maxLength: 600, oninput: set('colours') })),
    h('label', { className: 'f' }, 'Description ', h('small', {}, 'optional'), h('textarea', { value: v.desc, oninput: set('desc') })),
  ];
}

const fieldsOf = (v) => ({ name: v.name, price: v.price, was: v.was, cats: v.cats.join(','), desc: v.desc });

async function editProduct(show, id, given) {
  const p = given || (await api(`products/${id}`)).product, redraw = (x) => editProduct(show, id, x);
  const money = (c) => (c / 100).toFixed(2).replace(/\.00$/, '');
  const v = { name: p.name, price: money(p.price), was: p.was > p.price ? money(p.was) : '', cats: [...p.cats], stock: p.stock, desc: p.desc, colours: p.colours, digital: p.digital, special: p.special };
  const did = (path, body, text) => async () => { const r = await api(`products/${id}/${path}`, body); toast(text); redraw(r.product); };
  const fresh = newPhotos, shots = h('div', {});
  fresh.watch(shots);
  const err = h('p', { className: 'err', role: 'alert' });
  show(
    h('a', { className: 'back', href: '#/products' }, icon('back'), 'Products'),
    h('h1', {}, p.name),
    h('p', { className: 'soft' }, [p.active ? 'In the shop' : 'Hidden from the shop', `${p.sold} sold`].join(', ')),
    h('div', { className: 'shots' }, p.images.map((im, i) => h('button', { type: 'button', className: 'shot', 'aria-label': `Photo ${i + 1}`, onclick: () => {
      const s = sheet(i ? `Photo ${i + 1}` : 'Main photo', h('img', { className: 'studio-pic', src: `/media/${im.path}-1200.webp`, alt: '' }),
        h('div', { className: 'btns' }, i ? act('Make this the main photo', async () => { await did('image-main', { image: im.id }, 'Main photo changed.')(); s.close(); }) : null,
          act('Remove photo', async () => { if (confirm('Remove this photo from the product?')) { await did('image-delete', { image: im.id }, 'Photo removed.')(); s.close(); } }, 'red')));
    } }, h('img', { src: `/media/${im.path}-600.webp`, alt: '' }), i ? null : h('span', { className: 'cap' }, 'Main photo')))),
    h('div', { className: 'f' }, 'Add photos', shots, photoButtons(fresh)),
    productFields(v), err,
    act('Save changes', async () => {
      err.textContent = '';
      if (fresh.busy()) throw new Error('A photo is still being prepared. One moment.');
      if (!uncutOk(fresh.items)) throw new Error(UNCUT);
      try {
        const body = fieldsOf(v);
        if (!p.digital && String(v.stock ?? '') !== String(p.stock ?? '')) body.stock = v.stock ?? '';
        if ((v.colours || '') !== (p.colours || '')) body.colours = v.colours;
        let r = await api(`products/${id}`, body);
        for (const x of [...fresh.items]) if (x.blob) { toast('Sending photo…'); r = { product: await sendPhoto(id, x) }; fresh.remove(x); }
        toast('Saved.'); scrollTo(0, 0); redraw(r.product);
      } catch (e) { err.textContent = e.message; }
    }, 'wide'),
    h('div', { className: 'btns' }, h('a', { className: 'btn light', href: `/product/${p.slug}/`, target: '_blank' }, 'View in shop'),
      act(p.active ? 'Hide from shop' : 'Show in shop', did(p.active ? 'hide' : 'show', {}, p.active ? 'Hidden from the shop.' : 'Back in the shop.'), 'light')),
    h('a', { className: 'link', href: `/admin/products/${id}/` }, 'Gift bundles, PDFs and other extras'),
    p.special ? null : act('Delete this product', async () => {
      if (!confirm(`Delete "${p.name}" for good? This cannot be undone. To take it off the shop for a while, use "Hide from shop".`)) return;
      await api(`products/${id}/delete`, {}); toast('Product deleted.'); location.hash = '#/products';
    }, 'red wide'),
  );
}

// ---- Photos: the studio runs in a worker so the app stays smooth --------------

let worker, jobNo = 0;
const jobs = new Map(), stepOf = new Map(); let onDownload = () => {};
function studio(what, data = {}) {
  if (!worker) {
    worker = new Worker(document.body.dataset.worker, { type: 'module' });
    worker.onmessage = ({ data: m }) => {
      if (m.type === 'download') onDownload(m.part);
      else if (m.type === 'step') stepOf.get(m.id)?.(m.text);
      else { const j = jobs.get(m.job); jobs.delete(m.job); m.error ? j?.no(new Error(m.error)) : j?.yes(m.result); }
    };
    worker.onerror = (e) => { e.preventDefault(); worker?.terminate(); worker = null; for (const j of jobs.values()) j.no(new Error('The photo studio stopped. Please try that photo again.')); jobs.clear(); };
  }
  return new Promise((yes, no) => { jobs.set(++jobNo, { yes, no }); worker.postMessage({ do: what, job: jobNo, ...data }); });
}

/** A set of photos being prepared, and the tiles that show them. */
function photoSet() {
  const items = []; let box = null, extra = () => {}, line = Promise.resolve();
  const draw = () => {
    extra();
    if (!box) return;
    box.className = 'shots'; box.hidden = !items.length;
    box.replaceChildren(...items.map((x, i) => h('button', { type: 'button', className: 'shot', 'aria-label': `New photo ${i + 1}`, disabled: x.state === 'busy', onclick: () => studioSheet(x, set) },
      x.url ? h('img', { src: x.url, alt: '' }) : null,
      x.state === 'busy' ? h('span', { className: 'busy' }, h('span', { className: 'spin' }), x.step) : null,
      x.state === 'bad' ? h('span', { className: 'busy err' }, x.error) : null,
      x.state === 'ok' ? h('span', { className: 'cap' }, x.notes.length ? 'Check this photo' : 'Tap to adjust') : null)));
  };
  const set = {
    items, draw,
    watch(el, fn = () => {}) { box = el; extra = fn; draw(); },
    busy: () => items.some((x) => x.state === 'busy'),
    remove(x) { items.splice(items.indexOf(x), 1); if (x.url) URL.revokeObjectURL(x.url); studio('close', { id: x.id }).catch(() => {}); draw(); },
    first(x) { items.splice(items.indexOf(x), 1); items.unshift(x); draw(); },
    clear() { [...items].forEach(set.remove); },
    async add(files) {
      const fresh = [...files].map((file) => ({ id: crypto.randomUUID(), file, state: 'busy', step: 'Waiting', notes: [], look: { plain: false, bright: 0, turn: 0, size: 1 } }));
      items.push(...fresh); draw();
      // One after the other, so the first photo is ready as soon as possible.
      for (const x of fresh) line = line.then(async () => {
        if (!items.includes(x)) return;                      // removed while it was waiting
        stepOf.set(x.id, (t) => { x.step = t; draw(); });
        try {
          const r = await studio('open', { id: x.id, file: x.file });
          x.notes = r.notes; x.found = r.found; x.board = r.board; x.chip = r.chip; x.look.plain = !r.found;
          await set.render(x);
        } catch (e) { x.state = 'bad'; x.error = e.message; }
        x.file = null; stepOf.delete(x.id); draw();
      });
      await line;
    },
    async render(x) {
      const { blob } = await studio('compose', { id: x.id, look: { ...x.look } });
      if (x.url) URL.revokeObjectURL(x.url);
      x.blob = blob; x.url = URL.createObjectURL(blob); x.state = 'ok'; x.key = null; draw();
    },
  };
  return set;
}
const newPhotos = photoSet(), draftPhotos = photoSet();

/** A photo the studio could not cut out never goes into the shop unnoticed. */
const UNCUT = 'Take the photo again on a plain, light surface, or remove it.';
function uncutOk(list) {
  const n = list.filter((x) => x.blob && !x.sent && !x.found).length;
  return !n || confirm(`The product could not be cut out of ${n === 1 ? 'one photo' : n + ' photos'}, so the real background will show in the shop. Use it anyway?`);
}

function photoButtons(set) {
  const pickers = (camera) => h('span', { className: 'btn pick ' + (camera ? '' : 'light') }, icon(camera ? 'camera' : 'image'), camera ? 'Take photo' : 'Choose photos',
    h('input', { type: 'file', accept: 'image/*', multiple: !camera, ...(camera ? { capture: 'environment' } : {}), 'aria-label': camera ? 'Take photo' : 'Choose photos',
      onchange: (e) => { set.add(e.target.files); e.target.value = ''; } }));
  const bar = h('i'), wait = h('div', { hidden: true }, h('p', { className: 'soft' }, 'Getting the photo studio ready. This happens once (about 46 MB, best on Wi-Fi).'), h('div', { className: 'bar' }, bar));
  onDownload = (part) => { wait.hidden = part >= 1; bar.style.transform = `scaleX(${part})`; };
  return [h('div', { className: 'btns' }, pickers(true), pickers(false)), wait];
}

/** Look at one photo big, and adjust it. */
function studioSheet(x, set) {
  if (x.state === 'bad') { if (confirm(`${x.error}\n\nRemove this photo?`)) set.remove(x); return; }
  const img = h('img', { className: 'studio-pic', src: x.url, alt: 'The photo as it will look in the shop' });
  let running = false, again = false;
  const render = async () => {
    if (running) { again = true; return; }
    running = true; img.classList.add('busy');
    try { do { again = false; await set.render(x); } while (again); img.src = x.url; } catch (e) { toast(e.message, true); }
    running = false; img.classList.remove('busy');
  };
  const slide = (label, key, min, max, step) => h('label', { className: 'slide' }, label, h('input', { type: 'range', min, max, step, value: key === 'tilt' ? tilt : x.look[key],
    onchange: (e) => { if (key === 'tilt') { tilt = +e.target.value; x.look.turn = quarter + tilt; } else x.look[key] = +e.target.value; render(); } }));
  let quarter = Math.round(x.look.turn / 90) * 90, tilt = x.look.turn - quarter;
  const plain = h('input', { type: 'checkbox', checked: x.look.plain, disabled: !x.found, onchange: () => { x.look.plain = plain.checked; touch.disabled = clear.disabled = plain.checked; render(); } });
  const touch = h('button', { type: 'button', className: 'btn light', disabled: x.look.plain, onclick: () => brushSheet(x, render) }, 'Touch up the edges');
  const clear = h('input', { type: 'checkbox', checked: !!x.clear, disabled: x.look.plain, onchange: async () => {
    clear.disabled = true; img.classList.add('busy');
    try { await studio('clear', { id: x.id, on: clear.checked }); x.clear = clear.checked; await render(); } catch (e) { clear.checked = !!x.clear; img.classList.remove('busy'); toast(e.message, true); }
    clear.disabled = plain.checked;
  } });
  const board = h('input', { type: 'checkbox', checked: !!x.board, onchange: async () => {
    board.disabled = true; img.classList.add('busy');
    try { await studio('board', { id: x.id, off: board.checked }); x.board = board.checked; x.clear = clear.checked = false; await render(); } catch (e) { board.checked = !!x.board; img.classList.remove('busy'); toast(e.message, true); }
    board.disabled = false;
  } });
  const s = sheet('Photo studio', img, x.notes.map((n) => h('p', { className: 'note' }, n)),
    h('div', { style: 'margin-top:12px' }, slide('Light', 'bright', -1, 1, 0.1), slide('Size', 'size', 0.6, 1.25, 0.05), slide('Straighten', 'tilt', -20, 20, 1)),
    h('div', { className: 'btns' }, h('button', { type: 'button', className: 'btn light', onclick: () => { quarter = (quarter + 90) % 360; x.look.turn = quarter + tilt; render(); } }, 'Turn'), touch),
    x.board == null ? null : h('label', { className: 'tick' }, board, 'It lies on a board or card: take the board away'),
    h('label', { className: 'tick' }, clear, 'Clear item: keep everything inside the outline'),
    h('label', { className: 'tick' }, plain, 'Keep the real background'),
    h('p', { className: 'soft' }, x.chip ? 'Made on the graphics chip.' : 'Made on the processor.'),
    h('div', { className: 'btns' }, set.items[0] !== x ? h('button', { type: 'button', className: 'btn light', onclick: () => { set.first(x); s.close(); } }, 'Make main photo') : null,
      h('button', { type: 'button', className: 'btn red', onclick: () => { set.remove(x); s.close(); } }, 'Remove')));
}

/** Rub away leftovers (a shadow, a hand), or bring back a piece that went missing. */
async function brushSheet(x, done) {
  const { photo, mask } = await studio('forBrush', { id: x.id });
  const c = h('canvas', { width: photo.width, height: photo.height }), g = c.getContext('2d');
  const m = h('canvas', { width: photo.width, height: photo.height }), mg = m.getContext('2d');
  const cut = h('canvas', { width: photo.width, height: photo.height }), cg = cut.getContext('2d');
  let strokes = [], wiped = false, erase = true, size = 0.07, live = null;
  const stroke = (s) => {
    mg.lineCap = mg.lineJoin = 'round'; mg.globalCompositeOperation = s.erase ? 'destination-out' : 'source-over'; mg.lineWidth = s.size * c.width;
    mg.beginPath(); s.points.forEach(([px, py], i) => (i ? mg.lineTo(px * c.width, py * c.height) : mg.moveTo(px * c.width, py * c.height)));
    if (s.points.length === 1) mg.lineTo(s.points[0][0] * c.width + 0.1, s.points[0][1] * c.height);
    mg.stroke(); mg.globalCompositeOperation = 'source-over';
  };
  const paint = () => {
    cg.globalCompositeOperation = 'source-over'; cg.clearRect(0, 0, c.width, c.height); cg.drawImage(photo, 0, 0);
    cg.globalCompositeOperation = 'destination-in'; cg.drawImage(m, 0, 0);
    g.globalAlpha = 1; g.fillStyle = '#f8f4ec'; g.fillRect(0, 0, c.width, c.height);
    g.globalAlpha = 0.22; g.drawImage(photo, 0, 0); g.globalAlpha = 1; g.drawImage(cut, 0, 0);
  };
  const replay = () => { mg.clearRect(0, 0, c.width, c.height); mg.drawImage(mask, 0, 0); strokes.forEach(stroke); paint(); };
  const at = (e) => { const r = c.getBoundingClientRect(); return [(e.clientX - r.left) / r.width, (e.clientY - r.top) / r.height]; };
  c.addEventListener('pointerdown', (e) => { if (live) return; c.setPointerCapture(e.pointerId); live = { erase, size, points: [at(e)], pointer: e.pointerId }; stroke(live); paint(); });
  c.addEventListener('pointermove', (e) => { if (live?.pointer !== e.pointerId) return; live.points.push(at(e)); stroke({ ...live, points: live.points.slice(-2) }); paint(); });
  const up = (e) => { if (live?.pointer !== e.pointerId) return; strokes.push(live); live = null; };
  c.addEventListener('pointerup', up); c.addEventListener('pointercancel', up);
  const modes = h('div', { className: 'chips' });
  const drawModes = () => modes.replaceChildren(...[[true, 'Rub away'], [false, 'Bring back']].map(([k, l]) => h('button', { type: 'button', className: 'chip', 'aria-pressed': String(erase === k), onclick: () => { erase = k; drawModes(); } }, l)));
  drawModes(); replay();
  const ratio = photo.width / photo.height;
  const s = sheet('Touch up', h('p', { className: 'soft' }, 'Bright parts stay, faded parts go. Rub with your finger.'),
    h('div', { className: 'paint', style: `aspect-ratio:${ratio};width:min(100%, calc(58vh * ${ratio}))` }, c), modes,
    h('label', { className: 'slide' }, 'Brush', h('input', { type: 'range', min: 0.015, max: 0.2, step: 0.005, value: size, oninput: (e) => { size = +e.target.value; } })),
    h('div', { className: 'btns' }, h('button', { type: 'button', className: 'btn light', onclick: () => { strokes.pop(); replay(); } }, 'Undo'),
      act('Use this', async () => { if (strokes.length) await studio('brush', { id: x.id, strokes: strokes.map(({ erase: er, size: sz, points }) => ({ erase: er, size: sz, points })) }); s.close(); if (strokes.length || wiped) done(); })),
    act('Start over', async () => { await studio('resetBrush', { id: x.id }); const f = await studio('forBrush', { id: x.id }); mg.clearRect(0, 0, c.width, c.height); mg.drawImage(f.mask, 0, 0); strokes = []; wiped = true; s.close(); done(); }, 'light wide'));
}

/** Send one finished photo in small pieces (the server refuses big ones). A dropped line carries on where it stopped. */
async function sendPhoto(productId, x, progress = () => {}) {
  x.key ??= [...crypto.getRandomValues(new Uint8Array(16))].map((b) => b.toString(16).padStart(2, '0')).join('');
  let at = 0, tries = 0;
  for (;;) {
    try {
      const r = await api('upload', { product: productId, key: x.key, at, size: x.blob.size, part: x.blob.slice(at, at + 400000) });
      if (r.done) { progress(1); return r.product; }
      if (r.at <= at && ++tries > 5) throw new Error('The photo could not be sent. Please try again.');
      at = r.at; progress(at / x.blob.size);
    } catch (e) {
      if (!e.offline || ++tries > 5) throw e;
      await new Promise((ok) => setTimeout(ok, 1500 * tries));
    }
  }
}

// ---- Add a product ----------------------------------------------------------

const EMPTY = { name: '', price: '', was: '', cats: [], stock: 1, desc: '', colours: '', id: null };
let draft = { ...EMPTY };
try { draft = { ...EMPTY, ...JSON.parse(localStorage.getItem('alora-draft') || '{}') }; } catch { /* start empty */ }
const keepDraft = () => localStorage.setItem('alora-draft', JSON.stringify(draft));

async function add(show) {
  const shots = h('div', {}), err = h('p', { className: 'err', role: 'alert' }), bar = h('i', { style: 'transform:scaleX(0)' }), sending = h('div', { hidden: true }, h('p', { className: 'soft' }, 'Putting it in the shop…'), h('div', { className: 'bar' }, bar));
  const tips = h('details', {}, h('summary', { style: 'padding:10px 0' }, 'For the best photos'), h('p', { className: 'soft' }, 'Stand near a window in daylight and switch the flash off: a flash leaves a dark shadow next to the product. Use plain paper or a plain table, fill most of the screen with the product, and tap it so it is sharp.'));
  const publish = async () => {
    err.textContent = '';
    const fail = (t) => { err.textContent = t; err.scrollIntoView({ block: 'center' }); };
    const ready = draftPhotos.items.filter((x) => x.blob);
    if (draftPhotos.busy()) return fail('A photo is still being prepared. One moment.');
    if (!ready.length) return fail('Add at least one photo.');
    if (!uncutOk(ready)) return fail(UNCUT);
    sending.hidden = false; bar.style.transform = 'scaleX(0)';
    try {
      // The product stays hidden until all its photos are in, so shoppers never see half of it.
      const made = await api(draft.id ? `products/${draft.id}` : 'products', { ...fieldsOf(draft), stock: draft.stock ?? '', colours: draft.colours || '' });
      draft.id = made.product.id; keepDraft();
      let n = 0;
      for (const x of ready) { if (!x.sent) { await sendPhoto(draft.id, x, (p) => { bar.style.transform = `scaleX(${(n + p) / ready.length})`; }); x.sent = true; } n++; }
      const { product } = await api(`products/${draft.id}/show`, {});
      draft = { ...EMPTY, cats: draft.cats }; keepDraft(); draftPhotos.clear();
      show(h('h1', {}, 'It is in the shop'), h('img', { className: 'studio-pic', src: `/media/${product.image}-1200.webp`, alt: '' }), h('p', { style: 'margin-top:14px' }, h('strong', {}, product.name), h('br'), h('span', { className: 'num' }, rand(product.price))),
        h('div', { className: 'btns' }, h('button', { className: 'btn', onclick: go }, 'Add another'), h('a', { className: 'btn light', href: `/product/${product.slug}/`, target: '_blank' }, 'View in shop')));
      scrollTo(0, 0);
    } catch (e) { sending.hidden = true; if (/no longer exists/.test(e.message)) { draft.id = null; keepDraft(); } fail(e.message); }
  };
  show(h('h1', {}, 'Add a product'), h('div', { className: 'f' }, 'Photos ', h('small', {}, 'the first one is the main photo'), shots, photoButtons(draftPhotos), tips),
    productFields(draft, keepDraft), err, sending, act('Put in the shop', publish, 'wide'));
  draftPhotos.watch(shots);
}

// ---- More: notifications, phones, the full admin ----------------------------

let installEvent = null;
addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); installEvent = e; if (/^#?\/?$/.test(location.hash)) go(); });
const installed = () => matchMedia('(display-mode: standalone)').matches;
const installCard = () => (installEvent && !installed() ? h('div', { className: 'tell' }, h('p', {}, 'Put Alora on your home screen.'),
  act('Install', async () => { installEvent.prompt(); await installEvent.userChoice; installEvent = null; go(); })) : null);

const canPush = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
async function pushOn() {
  if (!canPush) throw new Error('This browser cannot show notifications. Open the app in Chrome.');
  if (await Notification.requestPermission() !== 'granted') throw new Error('Notifications are blocked. Allow them for Alora in your phone settings, then try again.');
  const reg = await navigator.serviceWorker.ready, key = Uint8Array.from(atob(me.push_key.replace(/-/g, '+').replace(/_/g, '/')), (c) => c.charCodeAt(0));
  let sub = await reg.pushManager.getSubscription();
  if (sub && String(new Uint8Array(sub.options.applicationServerKey || [])) !== String(key)) { await sub.unsubscribe(); sub = null; }
  sub ??= await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: key });
  const { endpoint, keys } = sub.toJSON();
  await api('push/on', { endpoint, p256dh: keys.p256dh, auth: keys.auth });
  me.push_on = true;
}
const notifyCard = () => (canPush && !me.push_on ? h('div', { className: 'tell' }, h('p', {}, 'Get a message on this phone when an order comes in.'),
  act('Switch on', async () => { await pushOn(); toast('Notifications are on.'); go(); })) : null);

async function more(show) {
  const { devices } = await api('devices');
  const pref = (k, label) => h('label', { className: 'tick' }, h('input', { type: 'checkbox', checked: me.prefs[k], onchange: async (e) => {
    me.prefs[k] = e.target.checked;
    try { await api('push/prefs', me.prefs); } catch (x) { me.prefs[k] = !me.prefs[k]; e.target.checked = me.prefs[k]; toast(x.message, true); }
  } }), label);
  const pages = [['', 'Dashboard'], ['orders/', 'Orders, invoices'], ['pdf-orders/', 'PDF orders'], ['products/', 'Products, bundles'], ['categories/', 'Categories'], ['coupons/', 'Discount codes'], ['shipping/', 'Delivery prices'],
    ...(me.owner ? [['about/', 'About page'], ['settings/', 'Shop settings and Payfast'], ['staff/', 'Staff']] : [])];
  show(h('h1', {}, 'More'), installCard(),
    h('h2', {}, 'Notifications'),
    me.push_on ? [pref('placed', 'A new order is placed, before it is paid'), pref('paid', 'An order is paid and must be packed'), pref('remind', 'Every morning: orders still to send out'), pref('promo', 'When it is time to start a promotion'), pref('event', 'Somebody asks to book an event'),
      h('div', { className: 'btns' }, act('Send me a test', async () => { await api('push/test', {}); toast('Sent. It should show in a few seconds.'); }, 'light'),
        act('Switch off', async () => { await api('push/off', {}); me.push_on = false; go(); }, 'light'))]
      : [h('p', { className: 'soft' }, 'Notifications are off on this phone.'), act('Switch on', async () => { await pushOn(); toast('Notifications are on.'); go(); })],
    h('h2', {}, 'Full admin'),
    h('ul', { className: 'list' }, pages.map(([k, l]) => h('li', {}, h('a', { className: 'row', style: 'min-height:52px', href: '/admin/' + k }, l)))),
    h('h2', {}, 'Phones that are signed in'),
    h('ul', { className: 'list' }, devices.map((d) => h('li', {}, h('div', { className: 'row' }, h('span', { className: 'grow' }, h('strong', {}, d.label + (d.this ? ' (this one)' : '')), h('br'), h('small', {}, `Last used ${when(d.seen).toLowerCase()}`)),
      d.this ? null : act('Remove', async () => { await api(`devices/${d.id}`, {}); go(); }, 'light'))))),
    h('div', { className: 'btns' }, act('Sign out', signOut, 'light')));
}

async function signOut() {
  await api('push/off', {}).catch(() => {});
  const f = h('form', { method: 'post', action: '/admin/logout/', hidden: true }, h('input', { type: 'hidden', name: 'csrf', value: me.csrf }));
  document.body.append(f); f.submit();
}

// ---- Full-screen sheets; the phone's back button closes the top one ----------

const sheets = [];
function sheet(title, ...kids) {
  const before = document.activeElement;
  const el = h('section', { className: 'sheet', role: 'dialog', 'aria-modal': 'true', 'aria-label': title, tabIndex: -1 },
    h('header', {}, h('h1', {}, title), h('button', { type: 'button', className: 'btn light', onclick: () => el.close() }, 'Done')), kids);
  el.close = () => { if (!el.isConnected) return; el.remove(); sheets.splice(sheets.indexOf(el), 1); if (history.state?.sheet) { skip++; history.back(); } tidy(); before?.focus?.(); };
  document.body.append(el); sheets.push(el); history.pushState({ sheet: sheets.length }, ''); tidy(); el.focus();
  return el;
}
let skip = 0;
function tidy() {                                            // only the top sheet can be reached
  const top = sheets.at(-1); view.inert = tabs.inert = !!top; document.body.style.overflow = top ? 'hidden' : ''; sheets.forEach((s) => { s.inert = s !== top; });
}
addEventListener('popstate', () => {
  if (skip) { skip--; return; }
  const top = sheets.pop(); if (top) { top.remove(); tidy(); }
});

// ---- Start ------------------------------------------------------------------

addEventListener('hashchange', go);
document.addEventListener('visibilitychange', () => { if (!document.hidden && !sheets.length && /^#?\/?(orders\/?)?$/.test(location.hash)) go(); });
navigator.serviceWorker?.register('/admin/app/sw.js', { scope: '/admin/app/' }).catch(() => {});
navigator.serviceWorker?.addEventListener('message', (e) => { if (e.data?.go) location.hash = '#' + e.data.go; });
try {
  me = await api('me');
  // The phone may have dropped its notification address (after an update or cleared data): renew it quietly.
  if (me.push_on && canPush && Notification.permission === 'granted') pushOn().catch(() => {});
  else if (me.push_on) me.push_on = false;
  await go();
} catch (e) { view.replaceChildren(h('p', { className: 'wait' }, e.message), h('p', { style: 'text-align:center' }, h('button', { className: 'btn', onclick: () => location.reload() }, 'Try again'))); }
