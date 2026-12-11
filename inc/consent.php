<?php
declare(strict_types=1);

/**
 * Tracking codes by consent category. Analytics keeps the original three slots, so code saved before the categories
 * existed stays where it was; advertising has three of its own. Every code is held back until the visitor agrees to
 * its category (assets/js/consent.js), so nothing here loads on a first visit.
 */
const BL_TRACKING_SLOTS = [
    'analytics' => ['head' => 'head', 'body_open' => 'body_open', 'footer' => 'footer'],
    'advertising' => ['head' => 'ads_head', 'body_open' => 'ads_body_open', 'footer' => 'ads_footer'],
];

/**
 * One saved code, as printed in the page: an inert <template> holding the code, then a few lines that write it into the page
 * (while the page is still being read, so it behaves exactly as if it had been pasted there) only when the visitor's cookie
 * has agreed to the category (and noting in window.blConsentRan that the category's code is running on this page). Without agreement nothing in it runs. The cookie name and version are those of assets/js/consent.js.
 */
function bl_tracking_markup(string $category, string $code): string
{
    $gate = '(function(t,c){try{var m=document.cookie.match(/(?:^|; )bl_consent=([^;]*)/),v=m&&JSON.parse(decodeURIComponent(m[1]));if(v&&v.v===1&&v[c]===true){(window.blConsentRan=window.blConsentRan||{})[c]=true;document.write(t.innerHTML)}}catch(e){}})(document.currentScript.previousElementSibling,"' . $category . '")';
    return '<template data-bl-consent="' . $category . '">' . $code . '</template><script>' . $gate . '</script>';
}

/**
 * Whether a saved code loads an external script the browser must wait for (a <script src> with neither async nor defer, and not a
 * module or nomodule). Written into the page through document.write, Chrome may skip such a script on a very slow connection when it is not
 * cached, and its dependants would then fail. Nothing is changed for it (it runs in order, as pasted, on every ordinary connection);
 * the tracking screen only tells the editor which slot has one, so a tool that offers an async/defer form can use that.
 */
/** A script tag's attributes that make it harmless here: a module (deferred by the browser), or a type the browser does not run. */
function bl_tracking_script_is_deferred_or_inert(string $attributes): bool
{
    if (!preg_match('~(?:^|\s)type\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))~i', $attributes, $type)) return false;
    $value = strtolower(trim($type[1] . ($type[2] ?? '') . ($type[3] ?? '')));
    return $value === 'module' || ($value !== '' && !str_contains($value, 'javascript') && !str_contains($value, 'ecmascript'));
}

function bl_tracking_has_blocking_script(string $code): bool
{
    // Only real script elements count: a commented-out tag, or text inside a script that merely spells out "<script src", is not one.
    $code = preg_replace('~<!--.*?(?:-->|$)~s', '', $code);
    if (!preg_match_all('~<script\b([^>]*)>(?:.*?</script\s*>|.*$)~is', $code, $tags)) return false;
    foreach ($tags[1] as $attributes) {
        if (preg_match('~(?:^|\s)src\s*=~i', $attributes) && !preg_match('~(?:^|\s)(?:async|defer|nomodule)(?=[\s=/]|$)~i', $attributes) && !bl_tracking_script_is_deferred_or_inert($attributes)) return true;
    }
    return false;
}

/**
 * The raw code saved for one slot key ('head', 'ads_footer' …); empty outside WordPress or when nothing is saved. Code in the
 * three original slots predates the two groups, and nothing says whether it is analytics or advertising: it is held back
 * (not printed at all) until the tracking screen has been saved once, which marks it as checked ('grouped').
 */
function bl_tracking_code(string $key): string
{
    if (!function_exists('get_option')) return '';
    $saved = get_option('bl_content_tracking', []);
    if (!is_array($saved)) return '';
    if (in_array($key, BL_TRACKING_SLOTS['analytics'], true) && ($saved['grouped'] ?? '') !== '1') return '';
    return trim((string) ($saved[$key] ?? ''));
}

/** The categories that have any code saved, in banner order; the banner and the footer link exist only for these. */
function bl_consent_categories(): array
{
    $categories = [];
    $google = bl_theme_tag_categories();
    foreach (BL_TRACKING_SLOTS as $category => $slots) {
        if (isset($google[$category])) { $categories[] = $category; continue; }
        foreach ($slots as $key) if (bl_tracking_code($key) !== '') { $categories[] = $category; break; }
    }
    return $categories;
}

/**
 * Google's own tags (GA4 "G-…", Google Ads "AW-…") are not pasted as code: their IDs are saved on the tracking screen and the
 * theme loads the Google tag with Consent Mode v2. Once an administrator confirms that the banner and privacy texts say so
 * (bl_google_regional_confirmed), it loads on every page: until the visitor chooses, visitors in the EEA, the UK and
 * Switzerland start with everything denied (Google then sends only cookieless pings, from which it models conversions) and
 * everyone else starts granted; the banner's choice, kept in the bl_consent cookie, then updates both. Because these tags run
 * without waiting for the banner, the categories they serve are marked as running (window.blConsentRan) only when the cookie
 * agrees, exactly like the gated slots, so assets/js/consent.js reloads and cleans up in the same way.
 */
const BL_CONSENT_DENIED_REGIONS = ['AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL', 'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE', 'IS', 'LI', 'NO', 'GB', 'CH'];

/**
 * Whether the banner asks only visitors in BL_CONSENT_DENIED_REGIONS (assets/js/consent.js; the footer link still opens it for
 * anyone). That holds only while the Google tag's regional defaults are confirmed, so everyone else already starts granted,
 * and no code is pasted into the slots: pasted code waits for a yes from every visitor, and outside those regions nobody
 * would be asked for one.
 */
function bl_consent_regional_banner(): bool
{
    if (!bl_google_regional_confirmed() || !bl_google_tag_ids()) return false;
    foreach (BL_TRACKING_SLOTS as $slots) foreach ($slots as $key) if (bl_tracking_code($key) !== '') return false;
    return true;
}

/**
 * The valid Google tag IDs saved on the tracking screen (comma, space or newline separated), in order, without duplicates.
 * Only GA4 (G-) and Google Ads (AW-) IDs are accepted: a combined Google tag (GT-) or Floodlight (DC-) ID does not say which
 * consent category it serves, so it would get the wrong banner choice; such tools are pasted into the slots below instead.
 */
function bl_google_tag_ids(): array
{
    if (!function_exists('get_option')) return [];
    $saved = get_option('bl_content_tracking', []);
    $ids = preg_split('~[\s,;]+~', strtoupper((string) (is_array($saved) ? ($saved['google_tag'] ?? '') : '')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    return array_values(array_unique(array_filter($ids, static fn(string $id): bool => (bool) preg_match('~^(?:G|AW)-[A-Z0-9]{4,20}$~', $id))));
}

/**
 * A Google Ads conversion saved on the tracking screen ("AW-123456789/AbC-dEf"), or '' when none or malformed:
 * 'google_conversion' is reported by a sent enquiry, 'google_conversion_whatsapp' by a click on a WhatsApp link, 'google_conversion_email' by a click
 * on an email address or copying one (assets/js/contact-clicks.js).
 */
function bl_google_conversion(string $key = 'google_conversion'): string
{
    if (!function_exists('get_option')) return '';
    $saved = get_option('bl_content_tracking', []);
    $value = trim((string) (is_array($saved) ? ($saved[$key] ?? '') : ''));
    return preg_match('~^AW-\d{6,15}/[A-Za-z0-9_-]{4,64}$~', $value) ? $value : '';
}

/** The consent categories the saved Google tags serve: analytics for GA4, advertising for Google Ads. */
function bl_google_categories(): array
{
    $categories = [];
    foreach (bl_google_tag_ids() as $id) $categories[str_starts_with($id, 'G-') ? 'analytics' : 'advertising'] = true;
    return $categories;
}

/**
 * Whether an administrator has confirmed, on the tracking screen, that the banner and privacy texts describe the regional
 * defaults. Until then the Google tag is held back like any other tracking code (nothing at all runs before the visitor
 * agrees), because the texts in use may still promise that, in whatever words or language they were written.
 */
function bl_google_regional_confirmed(): bool
{
    if (!function_exists('get_option')) return false;
    $saved = get_option('bl_content_tracking', []);
    return is_array($saved) && ($saved['google_regional'] ?? '') === '1';
}

/** The Google tag with its consent defaults, for the top of <head>; '' when no Google tag ID is saved. */
function bl_google_tag_markup(): string
{
    $ids = bl_google_tag_ids();
    if (!$ids) return '';
    $categories = bl_google_categories();
    $denied = ['ad_storage' => 'denied', 'ad_user_data' => 'denied', 'ad_personalization' => 'denied', 'analytics_storage' => 'denied'];
    $granted = array_map(static fn() => 'granted', $denied);
    $json = static fn($value): string => (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    $script = 'window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}'
        . 'gtag("consent","default",' . $json($denied + ['region' => BL_CONSENT_DENIED_REGIONS, 'wait_for_update' => 500]) . ');'
        . 'gtag("consent","default",' . $json($granted) . ');'
        . '(function(c){try{var m=document.cookie.match(/(?:^|; )bl_consent=([^;]*)/),v=m&&JSON.parse(decodeURIComponent(m[1]));if(!v||v.v!==1)return;'
        . 'var r=window.blConsentRan=window.blConsentRan||{};c.forEach(function(k){if(v[k]===true)r[k]=true});'
        . 'var a=v.analytics===true?"granted":"denied",d=v.advertising===true?"granted":"denied";'
        . 'gtag("consent","update",{analytics_storage:a,ad_storage:d,ad_user_data:d,ad_personalization:d})}catch(e){}})(' . $json(array_keys($categories)) . ');'
        . 'gtag("set","ads_data_redaction",true);gtag("js",new Date());window.blGoogleTag=true;';
    // Confirmed, every tag is configured and Consent Mode decides what it may send. Not confirmed, a tag whose category the
    // visitor has not agreed to stays unconfigured, so it sends nothing at all (window.blConsentRan holds the agreed ones).
    $confirmed = bl_google_regional_confirmed();
    $allowed = static fn(string $category): string => $confirmed ? '' : 'if((window.blConsentRan||{})[' . $json($category) . '])';
    foreach ($ids as $id) $script .= $allowed(str_starts_with($id, 'G-') ? 'analytics' : 'advertising') . 'gtag("config",' . $json($id) . ');';
    $conversion = bl_google_conversion();
    if ($conversion !== '') $script .= $allowed('advertising') . 'window.blGoogleConversion=' . $json($conversion) . ';';
    $whatsapp = bl_google_conversion('google_conversion_whatsapp');
    if ($whatsapp !== '') $script .= $allowed('advertising') . 'window.blGoogleWhatsApp=' . $json($whatsapp) . ';';
    $email = bl_google_conversion('google_conversion_email');
    if ($email !== '') $script .= $allowed('advertising') . 'window.blGoogleEmail=' . $json($email) . ';';
    $markup = '<script>' . $script . '</script><script async src="https://www.googletagmanager.com/gtag/js?id=' . rawurlencode($ids[0]) . '"></script>';
    if ($confirmed) return $markup;
    // Not confirmed: inert until the visitor's cookie agrees to a category the tags serve, then written in as the page is read
    // (the same gate as bl_tracking_markup), with the cookie's choice applied over the defaults.
    $gate = '(function(t,c){try{var m=document.cookie.match(/(?:^|; )bl_consent=([^;]*)/),v=m&&JSON.parse(decodeURIComponent(m[1]));if(v&&v.v===1&&c.some(function(k){return v[k]===true}))document.write(t.innerHTML)}catch(e){}})(document.currentScript.previousElementSibling,' . $json(array_keys($categories)) . ')';
    return '<template data-bl-consent="google">' . $markup . '</template><script>' . $gate . '</script>';
}

/**
 * The Meta pixel (dataset) ID and the Microsoft Clarity project ID saved on the tracking screen, or '' when none or malformed.
 * Like the Google tag they are not pasted as code: the theme loads them with the banner's choice applied (bl_theme_pixels_markup),
 * so adding them does not make the banner ask visitors outside the regions it lists.
 */
function bl_meta_pixel_id(): string
{
    if (!function_exists('get_option')) return '';
    $saved = get_option('bl_content_tracking', []);
    $value = trim((string) (is_array($saved) ? ($saved['meta_pixel'] ?? '') : ''));
    return preg_match('~^\d{10,20}$~', $value) ? $value : '';
}

function bl_clarity_id(): string
{
    if (!function_exists('get_option')) return '';
    $saved = get_option('bl_content_tracking', []);
    $value = strtolower(trim((string) (is_array($saved) ? ($saved['clarity'] ?? '') : '')));
    return preg_match('~^[a-z0-9]{6,20}$~', $value) ? $value : '';
}

/** The consent categories the theme's own tags serve: the Google tag's, advertising for the Meta pixel, analytics for Clarity. */
function bl_theme_tag_categories(): array
{
    $categories = bl_google_categories();
    if (bl_meta_pixel_id() !== '') $categories['advertising'] = true;
    if (bl_clarity_id() !== '') $categories['analytics'] = true;
    return $categories;
}

/**
 * The Meta pixel and Clarity, for <head> right after the Google tag; '' when neither ID is saved. Confirmed regional defaults
 * (bl_google_regional_confirmed) load them on every page, like the Google tag: the visitor's saved choice decides; without one,
 * the pixel starts revoked (it sends nothing) unless this visitor is known to be outside the banner's regions (a time zone
 * outside Europe and a country, kept for the visit by assets/js/consent.js, not on the list), and the banner script grants
 * it once the country is known. Clarity is told a saved or known-free choice, and is denied until a choice when the banner asks
 * every visitor (pasted code, no region list); otherwise its own default applies (no cookies in the EEA, the UK and Switzerland). Not confirmed, both are held back like pasted code until the cookie agrees to their category.
 */
function bl_theme_pixels_markup(): string
{
    $meta = bl_meta_pixel_id();
    $clarity = bl_clarity_id();
    if ($meta === '' && $clarity === '') return '';
    $json = static fn($value): string => (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    $categories = [];
    if ($meta !== '') $categories[] = 'advertising';
    if ($clarity !== '') $categories[] = 'analytics';
    // The same test as assets/js/consent.js (EUROPE_ZONES).
    $europe = '/^(?:Europe\\/|Atlantic\\/(?:Reykjavik|Canary|Madeira|Azores|Faroe)$|Arctic\\/Longyearbyen$)/';
    $script = '(function(R,C){var v=null,free=false;try{var m=document.cookie.match(/(?:^|; )bl_consent=([^;]*)/);v=m&&JSON.parse(decodeURIComponent(m[1]));if(!v||v.v!==1)v=null}catch(e){v=null}'
        . 'if(!v&&R){try{free=!' . $europe . '.test(Intl.DateTimeFormat().resolvedOptions().timeZone||"")}catch(e){free=false}'
        . 'if(free){var c="";try{c=sessionStorage.getItem("bl_country")||""}catch(e){}free=/^[A-Z]{2}$/.test(c)&&R.indexOf(c)<0}}'
        . 'var ok=function(k){return v?v[k]===true:free},r=window.blConsentRan=window.blConsentRan||{};C.forEach(function(k){if(v&&v[k]===true)r[k]=true});';
    // Not confirmed, a tag runs only for a category the cookie agrees to (the gate below writes the script in for either).
    $confirmed = bl_google_regional_confirmed();
    $allowed = static fn(string $category): string => $confirmed ? '' : 'if(ok(' . $json($category) . '))';
    if ($meta !== '') {
        $script .= $allowed('advertising') . '!function(f,b,e,u,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version="2.0";n.queue=[];t=b.createElement(e);t.async=!0;t.src=u;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,"script","https://connect.facebook.net/en_US/fbevents.js");'
            . $allowed('advertising') . '{fbq("consent",ok("advertising")?"grant":"revoke");fbq("init",' . $json($meta) . ');fbq("track","PageView");window.blMetaPixel=true;window.blMetaGranted=ok("advertising");window.blMetaRefused=!!(v&&v.advertising===false);'
            // Events held by a revoked pixel on an earlier page of the visit (assets/js/meta-pixel.js), reported once granted.
            // Refused, nothing kept may be sent later.
            . 'if(window.blMetaGranted||window.blMetaRefused)try{var p=JSON.parse(sessionStorage.getItem("bl_meta_pending")||"[]");sessionStorage.removeItem("bl_meta_pending");if(window.blMetaGranted)p.forEach(function(e){fbq("track",e[0],e[1])})}catch(e){}}';
    }
    if ($clarity !== '') {
        $script .= $allowed('analytics') . '(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y)})(window,document,"clarity","script",' . $json($clarity) . ');'
            . $allowed('analytics') . '{if(v||free||!R)clarity("consentv2",{ad_Storage:ok("advertising")?"granted":"denied",analytics_Storage:ok("analytics")?"granted":"denied"});window.blClarity=true}';
    }
    $script .= '})(' . $json(bl_consent_regional_banner() ? BL_CONSENT_DENIED_REGIONS : null) . ',' . $json($categories) . ');';
    $markup = '<script>' . $script . '</script>';
    if ($confirmed) return $markup;
    // Not confirmed: the same gate as bl_tracking_markup, for whichever of the two categories the cookie agrees to.
    $gate = '(function(t,c){try{var m=document.cookie.match(/(?:^|; )bl_consent=([^;]*)/),v=m&&JSON.parse(decodeURIComponent(m[1]));if(v&&v.v===1&&c.some(function(k){return v[k]===true}))document.write(t.innerHTML)}catch(e){}})(document.currentScript.previousElementSibling,' . $json($categories) . ')';
    return '<template data-bl-consent="pixels">' . $markup . '</template><script>' . $gate . '</script>';
}
