/**
 * PAK BATTLE ARENA - Service Worker
 * Professional PWA with Offline Support
 */

const CACHE_NAME = 'pak-battle-arena-v2';
const STATIC_CACHE = 'pak-battles-static-v2';
const DYNAMIC_CACHE = 'pak-battles-dynamic-v2';
const OFFLINE_URL = '/tournament_system/index.php';

// Assets to cache immediately on install
const STATIC_ASSETS = [
    '/tournament_system/',
    '/tournament_system/index.php',
    '/tournament_system/auth/login.php',
    '/tournament_system/auth/signup.php',
    '/tournament_system/assets/css/style.css',
    '/tournament_system/manifest.json',
    '/tournament_system/assets/uploads/banners/1772847477_logo.png'
];

// Install Event - Cache static assets
self.addEventListener('install', (event) => {
    console.log('[Service Worker] Installing PAK BATTLE ARENA Service Worker...');
    
    event.waitUntil(
        caches.open(STATIC_CACHE)
            .then((cache) => {
                console.log('[Service Worker] Caching static assets');
                return cache.addAll(STATIC_ASSETS);
            })
            .then(() => {
                console.log('[Service Worker] Installation complete');
                return self.skipWaiting();
            })
            .catch((err) => console.log('[Service Worker] Cache install failed:', err))
    );
});

// Activate Event - Clean up old caches
self.addEventListener('activate', (event) => {
    console.log('[Service Worker] Activating...');
    
    event.waitUntil(
        caches.keys()
            .then((keys) => {
                return Promise.all(
                    keys.filter((key) => 
                        key !== STATIC_CACHE && 
                        key !== DYNAMIC_CACHE &&
                        key !== CACHE_NAME
                    )
                    .map((key) => {
                        console.log('[Service Worker] Removing old cache:', key);
                        return caches.delete(key);
                    })
                );
            })
            .then(() => {
                console.log('[Service Worker] Activation complete');
                return self.clients.claim();
            })
    );
});

// Fetch Event - Network first with cache fallback
self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    // Skip non-GET requests
    if (request.method !== 'GET') {
        return;
    }

    // Skip Chrome extensions and other non-http requests
    if (!url.protocol.startsWith('http')) {
        return;
    }

    // Skip external requests (CDN, Google Fonts, etc.)
    if (url.origin !== location.origin) {
        return;
    }

    // For HTML pages - Network first, fallback to cache
    if (request.headers.get('accept').includes('text/html')) {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    // Clone and cache the response
                    const responseClone = response.clone();
                    caches.open(DYNAMIC_CACHE).then((cache) => {
                        cache.put(request, responseClone);
                    });
                    return response;
                })
                .catch(() => {
                    // Try cache first
                    return caches.match(request).then((cachedResponse) => {
                        if (cachedResponse) {
                            return cachedResponse;
                        }
                        // Return offline page or homepage
                        return caches.match(OFFLINE_URL).catch(() => {
                            return new Response('Offline - PAK BATTLE ARENA', {
                                status: 503,
                                statusText: 'Service Unavailable'
                            });
                        });
                    });
                })
        );
        return;
    }

    // For images - Cache first, network second
    if (request.headers.get('accept').includes('image')) {
        event.respondWith(
            caches.match(request).then((cachedResponse) => {
                if (cachedResponse) {
                    // Return cached version and update in background
                    fetch(request).then((response) => {
                        caches.open(DYNAMIC_CACHE).then((cache) => {
                            cache.put(request, response);
                        });
                    }).catch(() => {});
                    return cachedResponse;
                }

                // Fetch from network and cache
                return fetch(request).then((response) => {
                    // Skip invalid responses
                    if (!response || response.status !== 200) {
                        return response;
                    }

                    // Clone and cache
                    const responseClone = response.clone();
                    caches.open(DYNAMIC_CACHE).then((cache) => {
                        cache.put(request, responseClone);
                    });

                    return response;
                }).catch(() => {
                    // Return placeholder for images
                    return new Response('', { status: 404 });
                });
            })
        );
        return;
    }

    // For other assets (CSS, JS, Fonts) - Cache first, network second
    event.respondWith(
        caches.match(request).then((cachedResponse) => {
            if (cachedResponse) {
                // Return cached version and update in background
                fetch(request).then((response) => {
                    if (response && response.status === 200) {
                        caches.open(STATIC_CACHE).then((cache) => {
                            cache.put(request, response);
                        });
                    }
                }).catch(() => {});
                return cachedResponse;
            }

            // Fetch from network and cache
            return fetch(request).then((response) => {
                // Skip invalid responses
                if (!response || response.status !== 200) {
                    return response;
                }

                // Clone and cache
                const responseClone = response.clone();
                caches.open(DYNAMIC_CACHE).then((cache) => {
                    cache.put(request, responseClone);
                });

                return response;
            }).catch(() => {
                // Return fallback for CSS/JS
                return new Response('', { status: 503 });
            });
        })
    );
});

// Handle push notifications (for future use)
self.addEventListener('push', (event) => {
    const data = event.data ? event.data.json() : {};
    const title = data.title || 'PAK BATTLE ARENA';
    const options = {
        body: data.body || 'New update available!',
        icon: '/tournament_system/assets/uploads/banners/1772847477_logo.png',
        badge: '/tournament_system/assets/uploads/banners/1772847477_logo.png',
        vibrate: [100, 50, 100],
        data: {
            dateOfArrival: Date.now(),
            primaryKey: 1,
            url: data.url || '/tournament_system/index.php'
        },
        actions: [
            { action: 'open', title: 'Open App' },
            { action: 'close', title: 'Close' }
        ]
    };

    event.waitUntil(
        self.registration.showNotification(title, options)
    );
});

// Handle notification clicks
self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    
    const urlToOpen = event.notification.data?.url || '/tournament_system/index.php';
    
    if (event.action === 'close') {
        return;
    }

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true })
            .then((windowClients) => {
                // Check if there is already a window open
                for (const client of windowClients) {
                    if (client.url.includes(self.location.origin) && 'focus' in client) {
                        client.navigate(urlToOpen);
                        return client.focus();
                    }
                }
                // Open new window if none exists
                if (clients.openWindow) {
                    return clients.openWindow(urlToOpen);
                }
            })
    );
});

// Background sync for offline actions (future enhancement)
self.addEventListener('sync', (event) => {
    if (event.tag === 'sync-data') {
        console.log('[Service Worker] Background sync triggered');
    }
});

console.log('[Service Worker] PAK BATTLE ARENA loaded successfully');

