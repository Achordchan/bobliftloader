// The theme's Meta pixel (inc/consent.php, bl_theme_pixels_markup). Until advertising is agreed the pixel is revoked and only
// holds what it is told, and a page that reloads because the visitor accepted (assets/js/consent.js) loses what it held. So an
// event reported while the pixel is not granted is also kept for the visit, and the first page that starts granted reports it
// (the head script in bl_theme_pixels_markup). It is dropped when this page grants the pixel in place (the pixel then sends
// what it held) or when advertising is refused.
const PENDING = 'bl_meta_pending';

export function trackMeta(name, params) {
  if (!window.blMetaPixel || typeof window.fbq !== 'function') return;
  window.fbq('track', name, params);
  if (window.blMetaGranted) return;
  try {
    const pending = JSON.parse(sessionStorage.getItem(PENDING) || '[]');
    sessionStorage.setItem(PENDING, JSON.stringify([...(Array.isArray(pending) ? pending : []), [name, params]].slice(-20)));
  } catch { /* storage blocked: the event stays with this page only */ }
}

// The pixel was just told a choice on this page: granted, it sends what it held; refused, nothing held may be sent later.
export function settleMeta(granted) {
  window.blMetaGranted = granted;
  try { sessionStorage.removeItem(PENDING); } catch { /* nothing was kept */ }
}
