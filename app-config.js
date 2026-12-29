(function (global) {
  'use strict';

  const APP_VERSION = '3.2.9';
  const APP_VERSION_LABEL = 'v' + APP_VERSION;

  const config = Object.freeze({
    version: APP_VERSION,
    versionLabel: APP_VERSION_LABEL,
    assetVersion: APP_VERSION,
    cacheName: 'markdown-viewer-cache-v' + APP_VERSION,
    footerCredit: 'Developed with 💜 by Web Premium'
  });

  global.MARK_APP_CONFIG = config;

  if (!global.document) return;

  function versionedUrl(path) {
    const separator = path.includes('?') ? '&' : '?';
    return path + separator + 'v=' + encodeURIComponent(config.assetVersion);
  }

  function applyStaticConfig() {
    const footer = document.getElementById('app-footer');
    if (footer) {
      footer.textContent = config.footerCredit;
    }

    const versionMeta = document.querySelector('meta[name="app-version"]');
    if (versionMeta) {
      versionMeta.setAttribute('content', config.version);
    }

    document.documentElement.setAttribute('data-app-version', config.version);

    document.querySelectorAll('script[type="application/ld+json"]').forEach(function (script) {
      try {
        const data = JSON.parse(script.textContent);
        if (data && data['@type'] === 'WebApplication') {
          data.softwareVersion = config.version;
          script.textContent = JSON.stringify(data, null, 2);
        }
      } catch (err) {
        // Leave non-JSON-LD script content untouched.
      }
    });
  }

  function loadVersionedStylesheet() {
    if (document.querySelector('link[data-app-style="main"]')) return;

    const href = versionedUrl('styles.css');
    const preload = document.createElement('link');
    preload.rel = 'preload';
    preload.href = href;
    preload.as = 'style';
    preload.setAttribute('data-app-style', 'preload');
    document.head.appendChild(preload);

    const stylesheet = document.createElement('link');
    stylesheet.rel = 'stylesheet';
    stylesheet.href = href;
    stylesheet.setAttribute('data-app-style', 'main');
    document.head.appendChild(stylesheet);
  }

  function preloadVersionedScript() {
    if (document.querySelector('link[data-app-script-preload="main"]')) return;

    const preload = document.createElement('link');
    preload.rel = 'preload';
    preload.href = versionedUrl('script.js');
    preload.as = 'script';
    preload.setAttribute('data-app-script-preload', 'main');
    document.head.appendChild(preload);
  }

  function loadVersionedAppScript() {
    if (document.querySelector('script[data-app-script="main"]')) return;

    const script = document.createElement('script');
    script.src = versionedUrl('script.js');
    script.defer = true;
    script.setAttribute('data-app-script', 'main');
    document.body.appendChild(script);
  }

  loadVersionedStylesheet();
  const notifications = document.createElement('link');
  notifications.rel = 'stylesheet';
  notifications.href = versionedUrl('assets/ui-handler.min.css');
  document.head.appendChild(notifications);
  preloadVersionedScript();

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
      applyStaticConfig();
      loadVersionedAppScript();
    }, { once: true });
  } else {
    applyStaticConfig();
    loadVersionedAppScript();
  }
})(typeof self !== 'undefined' ? self : window);
