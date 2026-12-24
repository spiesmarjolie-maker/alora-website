/* Alora app: shows notifications (also when the app is closed) and a friendly page when there is no internet. */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (e) => e.waitUntil(self.clients.claim()));

self.addEventListener('fetch', (e) => {
  if (e.request.mode !== 'navigate') return;
  e.respondWith(fetch(e.request).catch(() => new Response(
    '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Alora</title>'
    + '<body style="margin:0;display:grid;place-content:center;min-height:100vh;text-align:center;background:#f8f4ec;color:#1a1612;font:18px/1.5 system-ui;padding:24px">'
    + '<p>No internet right now.<br>The app opens again once you are connected.</p><p><a href="/admin/app/" style="color:#7a5c2c">Try again</a></p>',
    { headers: { 'Content-Type': 'text/html; charset=utf-8' } })));
});

self.addEventListener('push', (e) => {
  let m;
  try { m = e.data.json(); } catch { m = { title: 'Alora', body: 'There is news in the app.', url: '/admin/app/' }; }
  const actions = [{ action: 'open', title: 'Open order' }];
  if (m.wa) actions.push({ action: 'wa', title: 'WhatsApp customer' });
  e.waitUntil(self.registration.showNotification(m.title, {
    body: m.body, icon: '/assets/app/icon-192.png', badge: '/assets/app/badge.png', image: m.image || undefined,
    tag: m.tag, renotify: true, requireInteraction: true, vibrate: [120, 60, 120], timestamp: Date.now(),
    actions: m.wa ? actions : [], data: { url: m.url || '/admin/app/', wa: m.wa },
  }));
});

self.addEventListener('notificationclick', (e) => {
  e.notification.close();
  const { url, wa } = e.notification.data;
  if (e.action === 'wa' && wa) { e.waitUntil(self.clients.openWindow('https://wa.me/' + wa)); return; }
  e.waitUntil((async () => {
    const open = (await self.clients.matchAll({ type: 'window', includeUncontrolled: true })).find((c) => new URL(c.url).pathname === '/admin/app/');
    if (!open) return self.clients.openWindow(url);
    open.postMessage({ go: url.split('#')[1] || '/' });
    return open.focus();
  })());
});
