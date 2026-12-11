<?php
/** The Meta pixel and Clarity are saved as IDs, not pasted code: the theme loads them under the banner's choice, and they keep the banner regional. */
declare(strict_types=1);
require __DIR__ . '/fixtures/wp-memory.php';
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/wp-admin.php';
require __DIR__ . '/../inc/wp-support.php';
require __DIR__ . '/../inc/wp-content-editor.php';
require __DIR__ . '/../inc/wp-tracking.php';
$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void { $checks++; if (!$ok) throw new RuntimeException($message); };
$capture = static function (callable $render): string { ob_start(); $render(); return ob_get_clean(); };
$save = static function (array $codes): void { $GLOBALS['options']['bl_content_tracking'] = $codes + ['grouped' => '1']; };
$google = ['google_tag' => 'G-ABC1234XYZ, AW-123456789', 'google_regional' => '1'];

$save($google);
$check(bl_theme_pixels_markup() === '', 'pixels printed with no ID');
$save($google + ['meta_pixel' => ' 1234567890123456 ', 'clarity' => ' AbCd1234Ef ']);
$check(bl_meta_pixel_id() === '1234567890123456' && bl_clarity_id() === 'abcd1234ef', 'valid IDs not read');
$markup = bl_theme_pixels_markup();
$check(str_contains($markup, 'fbq("init","1234567890123456")') && str_contains($markup, 'https://www.clarity.ms/tag/"+i') && str_contains($markup, '"clarity","script","abcd1234ef"'), 'pixels not loaded');
$check(!str_contains($markup, '<template'), 'confirmed pixels held back');
$check(bl_consent_regional_banner(), 'pixels made the banner ask everyone');
$check(str_contains($markup, '"' . implode('","', BL_CONSENT_DENIED_REGIONS) . '"'), 'regions missing from the pixel defaults');
$check(str_contains($capture(static fn() => run_hook('wp_head')), 'window.blMetaPixel=true'), 'pixels not printed in <head>');

// Malformed IDs print nothing and add no category.
$save(['meta_pixel' => '123"onload', 'clarity' => '<script>']);
$check(bl_theme_pixels_markup() === '' && bl_consent_categories() === [], 'malformed IDs printed');
$save(['meta_pixel' => '1234567890']);
$check(bl_consent_categories() === ['advertising'], 'Meta pixel does not count as advertising');
$save(['clarity' => 'abcd1234ef']);
$check(bl_consent_categories() === ['analytics'], 'Clarity does not count as analytics');

// Not confirmed: inert until the cookie agrees, then each tag only for its own category.
$save(['google_tag' => 'G-ABC1234XYZ', 'meta_pixel' => '1234567890', 'clarity' => 'abcd1234ef']);
$gated = bl_theme_pixels_markup();
$check(str_starts_with($gated, '<template data-bl-consent="pixels">') && str_contains($gated, 'if(ok("advertising"))!function') && str_contains($gated, 'if(ok("analytics"))(function(c,l,a,r,i,t,y)'), 'unconfirmed pixels not gated');
$check(str_contains($gated, '})(null,["advertising","analytics"]);'), 'unconfirmed pixels given regional defaults');

// Pasted code makes the banner ask everyone, so the pixels get no regional default either.
$save($google + ['meta_pixel' => '1234567890', 'ads_footer' => '<script>x()</script>']);
$check(str_contains(bl_theme_pixels_markup(), '})(null,["advertising"]);'), 'regional default kept while the banner asks everyone');

// Tracking screen and stored fields.
$GLOBALS['caps'] = ['manage_options' => true, 'unfiltered_html' => true];
$screen = $capture('bl_tracking_screen');
$check(str_contains($screen, 'name="bl_content[meta_pixel]"') && str_contains($screen, 'name="bl_content[clarity]"'), 'pixel fields missing from the tracking screen');
$GLOBALS['caps'] = [];
$check(array_key_exists('meta_pixel', bl_content_defaults('tracking')) && array_key_exists('clarity', bl_content_defaults('tracking')), 'pixel fields missing from defaults');

// Events: an enquiry is a Lead, every contact click a Contact.
$check(str_contains(file_get_contents(__DIR__ . '/../assets/js/inquiry.js'), "trackMeta('Lead'"), 'enquiry not reported to the Meta pixel');
$check(str_contains(file_get_contents(__DIR__ . '/../assets/js/contact-clicks.js'), "trackMeta('Contact'"), 'contact clicks not reported to the Meta pixel');

$check(str_contains(file_get_contents(__DIR__ . '/../assets/js/meta-pixel.js'), "window.fbq('track', name, params)"), 'trackMeta does not report to the Meta pixel');
$check(str_contains(bl_theme_pixels_markup(), 'sessionStorage.getItem("bl_meta_pending")'), 'held Meta events not reported once granted');
$check(str_contains(bl_theme_pixels_markup(), 'window.blMetaRefused=!!(v&&v.advertising===false)'), 'a refusal is not told apart from an open choice');

echo "ok ($checks checks)\n";
