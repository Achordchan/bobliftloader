import { t } from './i18n.js';
import { reportEnquiryCopied } from './contact-clicks.js';
import { openDialog } from './dialogs.js';
import { trackMeta } from './meta-pixel.js';

const SENT_KEY = 'bl-enquiry-sent';
// The parts & service message starts with these prompt lines (templates/pages/contact.php); with nothing written after them
// the message is still empty. The server reads them the same way (BL_ENQUIRY_PROMPT_LINES, inc/wp-inquiry.php).
const PROMPT_LINES = /^[ \t]*(?:Model|Serial number|What I need \(part, fault or question\)):/gim;
const saysNothing = (text) => !text.replace(PROMPT_LINES, '').trim();

// A message written for the model the visitor came from ("…a quotation for the FY-30") only fits that model's family:
// it clears when they choose another family and comes back if they return, unless they have written their own.
function syncPrefill(container, matches) {
  const message = container.querySelector('textarea[name="message"]');
  if (!message) return;
  if (message.dataset.prefill === undefined) message.dataset.prefill = message.defaultValue;
  const prefill = message.dataset.prefill;
  if (!prefill) return;
  if (!matches && message.value === prefill) message.value = '';
  else if (matches && message.value === '') message.value = prefill;
}

const TURNSTILE = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
const NETWORK_ERROR = 'The enquiry could not be sent. Please check your connection and try again, or email us directly.'; // shown through t()
let turnstileScript = null;

// Cloudflare's script, loaded once; a load that failed (an error, or nothing after 15 seconds) is forgotten, so the next
// try loads it again.
function loadTurnstile() {
  turnstileScript ??= new Promise((resolve, reject) => {
    const script = document.createElement('script');
    const timer = setTimeout(() => { script.remove(); reject(new Error('turnstile')); }, 15000);
    script.src = TURNSTILE;
    script.async = true;
    script.onload = () => { clearTimeout(timer); window.turnstile ? resolve(window.turnstile) : reject(new Error('turnstile')); };
    script.onerror = () => { clearTimeout(timer); script.remove(); reject(new Error('turnstile')); };
    document.head.append(script);
  }).catch((error) => {
    turnstileScript = null;
    throw error;
  });
  return turnstileScript;
}

// The check (when 设置 → 询盘设置 turns it on) is drawn when its form is first seen: the quick enquiry's stays unloaded
// until its panel opens. Cloudflare's script is tried twice, 1.5 seconds apart. If it cannot load in this browser (some
// in-app browsers, some networks), or Cloudflare says the browser is unsupported, the form goes without it: the box is
// hidden and bl_turnstile_unavailable is sent, which the inquiry plugin (0.6.0) accepts marked 未经人机验证, a few a day.
function initializeTurnstile(form) {
  const box = form.querySelector('[data-turnstile-widget]');
  if (!box) return null;
  const state = { id: null, drawing: null, unavailable: false };
  const giveUp = () => {
    if (state.unavailable) return;
    state.unavailable = true;
    (box.closest('.achord-inquiry-turnstile') || box).hidden = true;
    const flag = document.createElement('input');
    flag.type = 'hidden';
    flag.name = 'bl_turnstile_unavailable';
    flag.value = '1';
    form.append(flag);
  };
  state.draw = () => {
    if (state.id != null || state.unavailable) return Promise.resolve(state.id);
    state.drawing ??= loadTurnstile()
      .catch(() => new Promise((resolve) => { setTimeout(resolve, 1500); }).then(loadTurnstile))
      .then((turnstile) => {
        if (state.id == null) {
          state.id = turnstile.render(box, { sitekey: box.dataset.sitekey, theme: box.dataset.theme || 'light', 'unsupported-callback': giveUp });
        }
        return state.id;
      })
      .catch(() => { giveUp(); return null; })
      .finally(() => { state.drawing = null; });
    return state.drawing;
  };
  if (!('IntersectionObserver' in window)) {
    state.draw().catch(() => {});
    return state;
  }
  const observer = new IntersectionObserver((entries) => {
    if (!entries.some((entry) => entry.isIntersecting)) return;
    observer.disconnect();
    state.draw().catch(() => { /* drawn on the next send */ });
  });
  observer.observe(box);
  return state;
}

// A check drawn but without an answer yet when Send is pressed (still running, or waiting for a tap on its box, which
// Cloudflare asks of some in-app browsers and networks) used to go to the server empty, which turned it away with "Please
// complete the verification". Wait up to 3 seconds, run the check again, wait up to 6 more. Resolves true once there is
// an answer (or no check to wait for); false means the visitor still has to complete the box.
function awaitAnswer(form, check) {
  const answer = () => String(form.querySelector('input[name="cf-turnstile-response"]')?.value || '');
  if (!check || check.id == null || check.unavailable || answer()) return Promise.resolve(true);
  const waitFor = (ms) => new Promise((resolve) => {
    const started = Date.now();
    const poll = setInterval(() => {
      if (!answer() && Date.now() - started < ms) return;
      clearInterval(poll);
      resolve(!!answer());
    }, 250);
  });
  return waitFor(3000).then((ready) => {
    if (ready) return true;
    try { window.turnstile?.reset(check.id); } catch { return false; }
    return waitFor(6000);
  });
}

// Send the form to the inquiry plugin and read its JSON answer; a page the cache kept past its form key gets a fresh key
// (wp-inquiry.php, bl_wp_inquiry_fresh_nonce) and the same values, read when Send was pressed, are sent once more.
async function post(form, body = new FormData(form), retried = false) {
  // getAttribute: the plugin's hidden field named "action" hides the form's own action property.
  const response = await fetch(form.getAttribute('action'), { method: 'POST', body, credentials: 'same-origin', headers: { Accept: 'application/json' } });
  let answer = null;
  try { answer = await response.json(); } catch { /* not JSON: a server error page */ }
  if (response.status === 403 && !retried && form.dataset.nonceUrl) {
    try {
      const fresh = await (await fetch(form.dataset.nonceUrl, { credentials: 'same-origin', cache: 'no-store' })).json();
      const field = form.querySelector('input[name="bl_inquiry_nonce"]');
      if (fresh?.data?.nonce) {
        if (field) field.value = fresh.data.nonce;
        body.set('bl_inquiry_nonce', fresh.data.nonce);
        return post(form, body, true);
      }
    } catch { /* falls through to the message below */ }
  }
  return { ok: response.ok && answer?.success === true, data: answer?.data || {} };
}

// Enquiry sent to the inquiry plugin: the model the visitor came from only travels with their equipment choice.
function initializeSentInquiry(wrap) {
  const familyLabels = { loader: 'Skid steer loader', dumper: 'Mini dumper', service: 'Parts & service' };
  const form = wrap.querySelector('form.bl-inquiry-form');
  if (!form) return;
  const note = wrap.querySelector('.bl-selected-model');
  const model = form.querySelector('input[name="model"]');
  const pick = form.querySelector('.bl-model-pick');
  const status = form.querySelector('.bl-form-status');
  const button = form.querySelector('[type="submit"]');
  const sync = () => {
    const chosen = form.querySelector('input[name="product"]:checked')?.value;
    const matches = chosen === familyLabels[wrap.dataset.modelFamily];
    if (note) note.hidden = !matches;
    if (model) model.value = matches ? wrap.dataset.model : '';
    if (wrap.dataset.model) syncPrefill(wrap, matches);
    // A range page's list of models (optional) only fits that range: hidden, and not sent, while another equipment is chosen.
    if (pick) {
      pick.hidden = chosen !== pick.dataset.family;
      pick.querySelector('select').disabled = pick.hidden;
    }
  };
  form.querySelectorAll('input[name="product"]').forEach((radio) => radio.addEventListener('change', sync));
  sync();
  const check = initializeTurnstile(form);
  const say = (text, state) => {
    if (!status) return;
    status.textContent = text;
    status.dataset.state = state;
    status.hidden = !text;
  };
  // A required field left empty or wrong: the browser's own bubble is all a visitor got, and Clarity cannot see whether it
  // showed (2026-12-11: an Indonesian visitor filled name and email, pressed Send twice with the required message empty,
  // and left). The field is also marked red (aria-invalid, home.css) and the status line repeats the browser's own,
  // localized message for the first such field. Both clear as the visitor fixes it.
  form.addEventListener('invalid', (event) => {
    const field = event.target;
    field.setAttribute('aria-invalid', 'true');
    if (field === form.querySelector(':invalid')) say(field.validationMessage || t('Please enter a value, not only spaces.'), 'error');
  }, true);
  form.addEventListener('input', (event) => {
    const field = event.target;
    if (field.getAttribute?.('aria-invalid') !== 'true' || !field.checkValidity()) return;
    field.removeAttribute('aria-invalid');
    // The message follows the next field still marked, or goes once none is left.
    const next = form.querySelector('[aria-invalid="true"]');
    if (next) say(next.validationMessage || t('Please enter a value, not only spaces.'), 'error');
    else if (status?.dataset.state === 'error') say('', '');
  });
  const requiredText = [...form.querySelectorAll('input[required]:not([type="email"]), textarea[required]')];
  requiredText.forEach((input) => input.addEventListener('input', () => input.setCustomValidity('')));
  const ready = () => {
    delete form.dataset.sending;
    form.removeAttribute('aria-busy');
    if (button) button.disabled = false;
  };
  // Back from the thank-you page, a browser may show this page as it was left: ready to send again, with a fresh check.
  window.addEventListener('pageshow', (event) => {
    if (!event.persisted || !form.dataset.sending) return;
    ready();
    say('', '');
    if (check?.id != null) { try { window.turnstile?.reset(check.id); } catch { /* drawn again on the next try */ } }
  });

  // The ad source fields are added in the capture phase (attribution.js); this runs after, as the form is sent.
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (form.dataset.sending) return;
    for (const input of requiredText) {
      if (input.tagName === 'TEXTAREA' && input.value.trim() && saysNothing(input.value)) {
        input.setCustomValidity(t('Please tell us a little about what you need.'));
        input.reportValidity();
        return;
      }
      if (!input.value.trim()) {
        input.setCustomValidity(t('Please enter a value, not only spaces.'));
        input.reportValidity();
        return;
      }
    }
    // What was chosen, read now: the visitor may change the form while it is sending. A dealer application reports form 'dealer'.
    const sent = { form: wrap.dataset.form || 'enquiry', product: form.querySelector('input[name="product"]:checked')?.value || '', model: form.querySelector('[name="model"]:not(:disabled)')?.value || '' };
    form.dataset.sending = '1';
    form.setAttribute('aria-busy', 'true');
    if (button) button.disabled = true;
    say('', '');
    // A check that never appeared (still loading when the form came into view) is drawn now; then, like one drawn
    // earlier, it gets a few seconds to answer (awaitAnswer). If it cannot load here at all, the form is sent without it.
    // The values are read now, as they were checked above: the fields stay editable while the check is drawn and
    // answers, and only its answer (and the flag for a check that could not load) is taken from the form afterwards.
    const body = new FormData(form);
    if (check && check.id == null && !check.unavailable) await check.draw();
    if (!(await awaitAnswer(form, check))) {
      say(t('Please complete the verification and send again.'), 'error');
      ready();
      form.querySelector('[data-turnstile-widget]')?.scrollIntoView({ block: 'center', behavior: 'smooth' });
      return;
    }
    let result = { ok: false, data: {} };
    const token = form.querySelector('input[name="cf-turnstile-response"]')?.value;
    if (token) body.set('cf-turnstile-response', token);
    if (check?.unavailable) body.set('bl_turnstile_unavailable', '1');
    try { result = await post(form, body); } catch { /* network: the message below */ }
    if (result.ok) {
      // Once it is saved, the visitor goes on to the thank-you page, which reports the enquiry (see reportSentInquiry).
      // A blocked or bot enquiry is answered without an ID, so it is never counted.
      if (result.data.id) {
        try { sessionStorage.setItem(SENT_KEY, JSON.stringify(sent)); } catch { /* storage blocked: the page still loads */ }
      }
      say(result.data.message || '', 'sent');
      window.location.assign(result.data.redirect || wrap.dataset.thanks);
      return;
    }
    say(result.data.message || t(NETWORK_ERROR), 'error');
    ready();
    if (check?.id != null) { try { window.turnstile?.reset(check.id); } catch { /* drawn again on the next try */ } }
  });
}

// On the thank-you page: an enquiry this tab has just sent becomes one "generate_lead" event in the dataLayer, for whatever
// tracking code is added later (Google Ads, GA4, Tag Manager). A reload or a visit without sending reports nothing.
function reportSentInquiry() {
  let sent = null;
  try {
    sent = JSON.parse(sessionStorage.getItem(SENT_KEY) || 'null');
    sessionStorage.removeItem(SENT_KEY);
  } catch { return; }
  if (!sent) return;
  window.dataLayer = window.dataLayer || [];
  window.dataLayer.push({ event: 'generate_lead', form: sent.form || 'enquiry', enquiry_product: sent.product || '', enquiry_model: sent.model || '' });
  // The theme's Meta pixel (inc/consent.php) reports the same enquiry as its standard Lead event.
  trackMeta('Lead', { content_name: sent.model || sent.product || sent.form || 'enquiry' });
  // With the theme's own Google tag (inc/consent.php, bl_google_tag_markup, which sets blGoogleTag) the same enquiry is reported
  // to GA4 and, when a conversion is set, to Google Ads; Consent Mode decides whether that goes with cookies or as a cookieless
  // ping. A gtag from pasted code is left alone: that setup reports the dataLayer event above in its own way.
  if (!window.blGoogleTag || typeof window.gtag !== 'function') return;
  window.gtag('event', 'generate_lead', { form: sent.form || 'enquiry', enquiry_product: sent.product || '', enquiry_model: sent.model || '' });
  if (window.blGoogleConversion) window.gtag('event', 'conversion', { send_to: window.blGoogleConversion });
}

export function initializeInquiry() {
  if (document.body.classList.contains('bl-page-thanks')) reportSentInquiry();
  // The page's own form and the quick enquiry in the corner both go to the inquiry plugin.
  document.querySelectorAll('.bl-inquiry-live').forEach(initializeSentInquiry);
  const form = document.querySelector('#inquiry-form');
  if (!form) return;
  const dialog = document.querySelector('#inquiry-dialog');
  const summary = document.querySelector('#inquiry-summary');
  const emailLink = document.querySelector('#inquiry-email');
  const recipient = form.dataset.email ?? decodeURIComponent(document.querySelector('.bl-side-contact a[href^="mailto:"]').getAttribute('href').slice(7).split('?')[0]);
  const copyStatus = document.querySelector('#copy-status');
  const productLabels = { loader: 'Skid steer loader', dumper: 'Mini dumper', help: 'Help choosing equipment', service: 'Parts & service' };
  let emailBody = '';
  const modelNote = form.querySelector('.bl-selected-model');
  if (modelNote) {
    form.querySelectorAll('[name="product"]').forEach((radio) => radio.addEventListener('change', () => {
      modelNote.hidden = form.querySelector('[name="product"]:checked').value !== modelNote.dataset.modelFamily;
      syncPrefill(form, !modelNote.hidden);
    }));
  }

  const requiredText = [...form.querySelectorAll('input[required]:not([type="email"])')];
  requiredText.forEach((input) => input.addEventListener('input', () => input.setCustomValidity('')));

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    for (const input of requiredText) {
      if (!input.value.trim()) {
        input.setCustomValidity(t('Please enter a value, not only spaces.'));
        input.reportValidity();
        return;
      }
    }
    const fields = new FormData(form);
    const entries = [
      ['Equipment', productLabels[fields.get('product')]],
      ['Model', form.querySelector('[name="model"]')?.dataset.modelFamily === fields.get('product') ? fields.get('model') : ''],
      ['Name', fields.get('name').trim()],
      ['Email', fields.get('email').trim()],
      ['Country', fields.get('country').trim()],
      ['Company', fields.get('company').trim()],
      ['Project', fields.get('message').trim()],
    ].filter(([, value]) => value);

    summary.replaceChildren();
    entries.forEach(([label, value]) => {
      const row = document.createElement('div');
      const term = document.createElement('dt');
      const detail = document.createElement('dd');
      // The review shows the page's language; the email itself stays in English for the sales team.
      term.textContent = t(label);
      detail.textContent = label === 'Equipment' ? t(value) : value;
      row.append(term, detail);
      summary.append(row);
    });
    // An owner asking about parts or a fault gets a service request, not an equipment enquiry.
    const service = fields.get('product') === 'service';
    emailBody = `Hello BOB-LIFT team,\n\n${service ? 'I need help with a machine I already have.' : "I'd like to discuss the following equipment enquiry."}\n\n${entries.map(([label, value]) => `${label}: ${value}`).join('\n')}\n\n${service ? 'Please let me know how you can help.' : 'Please let me know about available models, specifications and quotation details.'}\n\nThank you.`;
    const subject = service ? 'Parts & service request' : `Equipment enquiry — ${productLabels[fields.get('product')]}`;
    // %, ?, # and & are URL syntax; the address itself may legitimately hold them.
    emailLink.href = `mailto:${recipient.replace(/[%?#&]/g, encodeURIComponent)}?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(emailBody)}`;
    copyStatus.textContent = '';
    openDialog(dialog, form.querySelector('[type="submit"]'));
  });

  document.querySelector('#copy-inquiry').addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(emailBody);
      reportEnquiryCopied();
      copyStatus.textContent = t('Enquiry copied. Paste it into an email to {email}.', { email: recipient });
    } catch {
      copyStatus.textContent = t('Your browser could not copy automatically. Select and copy the details above, then email {email}.', { email: recipient });
    }
  });
}
