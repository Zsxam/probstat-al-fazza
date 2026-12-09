self.addEventListener('install', (event) => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('push', (event) => {
    let payload = {
        title: 'AL-FAZZA BAKERY',
        body: 'Status pesanan Anda telah diperbarui.',
        icon: '/assets/img/logo.png',
        badge: '/assets/img/logo.png',
        tag: 'alfazza-order-update',
        url: '/'
    };

    if (event.data) {
        try {
            const parsed = event.data.json();
            payload = Object.assign(payload, parsed || {});
        } catch (_) {
            payload.body = event.data.text() || payload.body;
        }
    }

    const targetUrl = new URL(payload.url || '/', self.location.origin).href;

    const options = {
        body: payload.body,
        icon: new URL(payload.icon || '/assets/img/logo.png', self.location.origin).href,
        badge: new URL(payload.badge || '/assets/img/logo.png', self.location.origin).href,
        tag: payload.tag || 'alfazza-order-update',
        renotify: true,
        silent: false,
        vibrate: [200, 100, 200],
        data: {
            url: targetUrl
        }
    };

    event.waitUntil(
        self.registration.showNotification(payload.title || 'AL-FAZZA BAKERY', options)
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const rawUrl = (event.notification.data && event.notification.data.url) ? event.notification.data.url : '/';
    const targetUrl = new URL(rawUrl, self.location.origin).href;
    const targetPath = new URL(targetUrl).pathname;

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windowClients) => {
            for (const client of windowClients) {
                try {
                    const clientUrl = new URL(client.url);
                    if (clientUrl.origin === self.location.origin && clientUrl.pathname === targetPath) {
                        return client.navigate(targetUrl).then((c) => (c ? c.focus() : client.focus()));
                    }
                } catch (_) {
                    // Abaikan URL client yang tidak valid
                }
            }
            if (self.clients.openWindow) {
                return self.clients.openWindow(targetUrl);
            }
            return null;
        })
    );
});
