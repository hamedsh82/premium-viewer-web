try {
  importScripts('./app-config.js');
} catch (err) {
  // Fall back to the bundled version below if the config file is unavailable.
}

const APP_CONFIG = self.MARK_APP_CONFIG || {};
const CACHE_NAME = APP_CONFIG.cacheName || 'markdown-viewer-cache-v1.0';

// PERF-011 / OFFLINE: Precache is split into two tiers.
// CRITICAL_ASSETS  -> required for the app shell to boot; install fails if any is missing.
// EXTENDED_ASSETS  -> lazy-loaded libraries + their sub-resources; cached best-effort so the
//                     whole app (math, diagrams, maps, export, emoji…) works fully offline.
const CRITICAL_ASSETS = [
  './',
  './index.html',
  './app-config.js',
  './script.js',
  './preview-worker.js',
  './styles.css',
  './sample.md',
  './manifest.json',
  './assets/premium.webp',
  './assets/favicon.svg',
  './assets/reader.js',
  './assets/brand.css',
  './assets/boot.js',
  './assets/icons.css',
  './assets/github.png',

  // Self-hosted UI libraries that load on every page view
  './vendor/bootstrap/bootstrap.min.css',
  './vendor/bootstrap/bootstrap.bundle.min.js',
  './vendor/github-markdown/github-markdown.min.css',
  './vendor/marked/marked.min.js',
  './vendor/highlight/highlight.min.js',
  './vendor/highlight/powershell.min.js',
  './vendor/dompurify/purify.min.js',
  './vendor/filesaver/FileSaver.min.js',
  './vendor/js-yaml/js-yaml.min.js',

  './assets/fonts/Estedad.woff2',
  './assets/ui-handler.min.css',
  './assets/viewer-toast.js'
];

const EXTENDED_ASSETS = [
  // Lazy-loaded feature libraries
  './vendor/mermaid/mermaid.min.js',
  './vendor/jspdf/jspdf.umd.min.js',
  './vendor/html2canvas/html2canvas.min.js',
  './vendor/pako/pako.min.js',
  './vendor/joypixels/joypixels.min.js',
  './vendor/joypixels/joypixels.min.css',
  './vendor/abcjs/abcjs-basic-min.js',
  './vendor/topojson/topojson.min.js',
  './vendor/three/three.min.js',
  './vendor/three/STLLoader.js',
  './vendor/three/OrbitControls.js',
  './vendor/d3/d3.min.js',
  './vendor/markmap/markmap-lib.iife.js',
  './vendor/markmap/markmap-view.js',
  './vendor/github-markdown/github-markdown-dark.min.css',

  // Leaflet (maps) + marker/layer images referenced by leaflet.css
  './vendor/leaflet/leaflet.css',
  './vendor/leaflet/leaflet.js',
  './vendor/leaflet/images/layers.png',
  './vendor/leaflet/images/layers-2x.png',
  './vendor/leaflet/images/marker-icon.png',
  './vendor/leaflet/images/marker-icon-2x.png',
  './vendor/leaflet/images/marker-shadow.png',

  // MathJax core + the boldsymbol extension it lazy-loads + its CHTML webfonts
  './vendor/mathjax/es5/tex-mml-chtml.js',
  './vendor/mathjax/es5/input/tex/extensions/boldsymbol.js',
  './vendor/mathjax/es5/output/chtml/fonts/woff-v2/MathJax_AMS-Regular.woff',
  './vendor/mathjax/es5/output/chtml/fonts/woff-v2/MathJax_Calligraphic-Bold.woff',
  './vendor/mathjax/es5/output/chtml/fonts/woff-v2/MathJax_Calligraphic-Regular.woff',
  './vendor/mathjax/es5/output/chtml/fonts/woff-v2/MathJax_Fraktur-Bold.woff',
  './vendor/mathjax/es5/output/chtml/fonts/woff-v2/MathJax_Fraktur-Regular.woff',
  './vendor/mathjax/es5/output/chtml/fonts/woff-v2/MathJax_Main-Bold.woff',
  './vendor/mathjax/es5/output/chtml/fonts/woff-v2/MathJax_Main-Italic.woff',
  './vendor/mathjax/es5/output/chtml/fonts/woff-v2/MathJax_Main-Regular.woff',
  './vendor/mathjax/es5/output/chtml/fonts/woff-v2/MathJax_Math-BoldItalic.woff',
  './vendor/mathjax/es5/output/chtml/fonts/woff-v2/MathJax_Math-Italic.woff',
  './vendor/mathjax/es5/output/chtml/fonts/woff-v2/MathJax_Math-Regular.woff',
  './vendor/mathjax/es5/output/chtml/fonts/woff-v2/MathJax_SansSerif-Bold.woff',
  './vendor/mathjax/es5/output/chtml/fonts/woff-v2/MathJax_SansSerif-Italic.woff',
  './vendor/mathjax/es5/output/chtml/fonts/woff-v2/MathJax_SansSerif-Regular.woff',
  './vendor/mathjax/es5/output/chtml/fonts/woff-v2/MathJax_Script-Regular.woff',
  './vendor/mathjax/es5/output/chtml/fonts/woff-v2/MathJax_Size1-Regular.woff',
  './vendor/mathjax/es5/output/chtml/fonts/woff-v2/MathJax_Size2-Regular.woff',
  './vendor/mathjax/es5/output/chtml/fonts/woff-v2/MathJax_Size3-Regular.woff',
  './vendor/mathjax/es5/output/chtml/fonts/woff-v2/MathJax_Size4-Regular.woff',
  './vendor/mathjax/es5/output/chtml/fonts/woff-v2/MathJax_Typewriter-Regular.woff',
  './vendor/mathjax/es5/output/chtml/fonts/woff-v2/MathJax_Vector-Bold.woff',
  './vendor/mathjax/es5/output/chtml/fonts/woff-v2/MathJax_Vector-Regular.woff',
  './vendor/mathjax/es5/output/chtml/fonts/woff-v2/MathJax_Zero.woff'
];

// Local code paths that should prefer fresh network (fall back to cache offline)
const NETWORK_FIRST_LOCAL_PATHS = new Set([
  '/',
  '/index.html',
  '/app-config.js',
  '/script.js',
  '/preview-worker.js',
  '/styles.css',
  '/assets/viewer-toast.js', '/assets/ui-handler.min.css', '/assets/brand.css',
  '/assets/reader.js', '/assets/boot.js', '/assets/icons.css',
  '/sw.js'
]);

self.addEventListener('install', event => {
  event.waitUntil((async () => {
    const cache = await caches.open(CACHE_NAME);
    // App shell must cache successfully for a valid install.
    await cache.addAll(CRITICAL_ASSETS);
    // Heavy lazy libraries are cached best-effort — a single failure must not abort install.
    await Promise.allSettled(EXTENDED_ASSETS.map(url => cache.add(url)));
    await self.skipWaiting();
  })());
});

self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(keys => Promise.all(
      keys.map(key => (key.startsWith('markdown-viewer-cache-v') && key !== CACHE_NAME ? caches.delete(key) : undefined))
    )).then(() => self.clients.claim())
  );
});

// Network-first for app code: always try the network, fall back to cache when offline.
async function networkFirst(request) {
  const cache = await caches.open(CACHE_NAME);
  try {
    // `cache: 'reload'` bypasses the browser's HTTP cache so app code (index.html,
    // app-config.js, script.js, sw.js…) is always fetched fresh from the server.
    // Without this, a stale HTTP-cached app-config.js keeps the old version alive.
    const networkResponse = await fetch(request, { cache: 'reload' });
    if (networkResponse && networkResponse.status === 200) {
      cache.put(request, networkResponse.clone());
    }
    return networkResponse;
  } catch (err) {
    const cached = await cache.match(request);
    if (cached) return cached;
    const cachedWithoutVersion = await cache.match(request, { ignoreSearch: true });
    if (cachedWithoutVersion) return cachedWithoutVersion;
    // For navigations, fall back to the cached app shell so the SPA still boots offline.
    if (request.mode === 'navigate') {
      const shell = await cache.match('./index.html');
      if (shell) return shell;
    }
    return Response.error();
  }
}

// Cache-first for static assets (local vendor files, fonts, images) and remote resources.
async function cacheFirst(request) {
  const cache = await caches.open(CACHE_NAME);
  const cached = await cache.match(request);
  if (cached) return cached;
  const cachedWithoutVersion = await cache.match(request, { ignoreSearch: true });
  if (cachedWithoutVersion) return cachedWithoutVersion;
  try {
    const networkResponse = await fetch(request);
    if (networkResponse && (networkResponse.status === 200 || networkResponse.type === 'opaque')) {
      cache.put(request, networkResponse.clone());
    }
    return networkResponse;
  } catch (err) {
    // Offline and not cached: resolve with a synthetic error response so respondWith()
    // never rejects (avoids "Uncaught (in promise) TypeError: Failed to fetch" noise).
    return new Response('', { status: 504, statusText: 'Offline' });
  }
}

self.addEventListener('fetch', event => {
  const request = event.request;

  // Only handle GET; let the browser deal with POST/PUT/etc. natively.
  if (request.method !== 'GET') return;

  let url;
  try {
    url = new URL(request.url);
  } catch (e) {
    return;
  }

  // Ignore non-http(s) schemes (chrome-extension:, data:, blob: are handled by the page).
  if (url.protocol !== 'http:' && url.protocol !== 'https:') return;

  const isLocal = url.origin === self.location.origin;

  if (isLocal) {
    if (!url.href.startsWith(self.registration.scope)) return;
    const localPath = '/' + url.pathname.slice(new URL(self.registration.scope).pathname.length);
    if (/^\/(api|panel|uploads|share-storage)(\/|$)/.test(localPath)) return;
    const useNetworkFirst = request.mode === 'navigate' || NETWORK_FIRST_LOCAL_PATHS.has(localPath);
    event.respondWith(useNetworkFirst ? networkFirst(request) : cacheFirst(request));
    return;
  }

  // Cross-origin (any remaining third-party request): cache-first, safe offline fallback.
  event.respondWith(cacheFirst(request));
});
