<?php
declare(strict_types=1);
// php tests/test_embedded_address_saved_pages.php — a saved Spanish page list that has /products/ but not the loaders' page:
// the pasted /es/products/ answers 404 rather than a redirect to a page that 404s (inc/routes.php, bl_page_final_address).
$_SERVER['REQUEST_URI'] = '/';
function get_option(string $name, $default = false)
{
    return $name === 'bl_i18n_es_pages' ? ['/', '/products/', '/products/mini-dumpers/'] : $default;
}
require __DIR__ . '/../inc/bootstrap.php';

$failures = [];
$check = static function (bool $ok, string $message) use (&$failures): void { if (!$ok) $failures[] = $message; };
$check(bl_has_language('/products/', 'es') && !bl_has_language('/products/skid-steer-loaders/', 'es'), 'the saved list is read');
$check(bl_page_final_address('/es/products/') === null, '/es/products/ without the loaders in Spanish: 404, got ' . var_export(bl_page_final_address('/es/products/'), true));
$check(bl_page_final_address('/es/products/', 'q=t360') === '/es/products/?q=t360', 'a Spanish search stays on /es/products/');
$check(bl_page_final_address('/es/products/mini-dumpers/') === '/es/products/mini-dumpers/', 'a saved Spanish page');
if ($failures) { fwrite(STDERR, implode("\n", $failures) . "\n"); exit(1); }
echo "embedded address, saved pages: ok\n";
