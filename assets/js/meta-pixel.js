// The theme's Meta pixel (inc/consent.php, bl_theme_pixels_markup). Before the visitor has answered for advertising the pixel
// is revoked and only holds what it is told, and a page that reloads because the visitor accepted (assets/js/consent.js), or
// that is left before the visitor's country is known, loses what it held. So an event reported while the answer is still
// open is also kept for the visit, marked with the page it came from, and reported once the pixel is granted: by the head
// script of the first page that starts granted, or here when a later page is granted in place (this page's own events are
// then sent by the pixel itself). An event reported after advertising was refused is never kept, and a refusal drops
// whatever was kept.
const PENDING = 'bl_meta_pending';
const PAGE = `${Date.now().toString(36)}${Math.random().toString(36).slice(2)}`;

function readPending() {
  try {
    const pending = JSON.parse(sessionStorage.getItem(PENDING) || '[]');
    return Array.isArray(pending) ? pending : [];
  } catch {
    return [];
  }
}

export function trackMeta(name, params) {
  if (!window.blMetaPixel || typeof window.fbq !== 'function') return;
  window.fbq('track', name, params);
  if (window.blMetaGranted || window.blMetaRefused) return;
  try {
    sessionStorage.setItem(PENDING, JSON.stringify([...readPending(), [name, params, PAGE]].slice(-20)));
  } catch { /* storage blocked: the event stays with this page only */ }
}

// The pixel was just told a choice on this page. Granted, it sends what it held on this page, and events kept from earlier
// pages of the visit are reported now; refused, nothing kept may be sent later.
export function settleMeta(granted) {
  const earlier = granted ? readPending().filter((entry) => Array.isArray(entry) && entry[2] !== PAGE) : [];
  window.blMetaGranted = granted;
  window.blMetaRefused = !granted;
  try { sessionStorage.removeItem(PENDING); } catch { /* nothing was kept */ }
  earlier.forEach(([name, params]) => window.fbq('track', name, params));
}
