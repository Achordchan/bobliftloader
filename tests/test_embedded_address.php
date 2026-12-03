<?php
declare(strict_types=1);
// php tests/test_embedded_address.php — the site's own address pasted onto the end of a page's (Search Console, 2026-11:
// "Redirect error" on /news/tt-payment/https://bobliftloader.com/news/tt-payment/) goes to that page in one 301, or 404s.
$_SERVER['REQUEST_URI'] = '/';
require __DIR__ . '/../inc/bootstrap.php';

$failures = [];
$check = static function (bool $ok, string $message) use (&$failures): void { if (!$ok) $failures[] = $message; };

$pages = ['/news/tt-payment/', '/es/news/mini-dump-truck/', '/', '/es/', '/sitemap.html', '/products/mini-dumpers/'];
$exists = static fn(string $path, string $query): ?string => in_array($path, $pages, true) ? $path . ($query !== '' ? '?' . $query : '') : null;
$home = 'https://bobliftloader.com/';
// The site path of the redirect, or the full address when it leaves the site (a test failure).
$target = static function (string $uri, string $site = 'https://bobliftloader.com/') use ($exists) {
    $found = bl_embedded_address_target($uri, $site, $exists);
    $origin = rtrim($site, '/');
    return is_string($found) && str_starts_with($found, $origin . '/') ? substr($found, strlen($origin)) : $found;
};

// The two addresses Search Console reported.
$check($target('/news/tt-payment/https://bobliftloader.com/news/tt-payment/') === '/news/tt-payment/', 'the English story');
$check($target('/es/news/mini-dump-truck/https://bobliftloader.com/es/news/mini-dump-truck/') === '/es/news/mini-dump-truck/', 'the Spanish story keeps its folder');
// The same with the slashes run together, encoded, without a scheme or the trailing slash, with www, and pasted twice.
foreach ([
    '/news/tt-payment/https:/bobliftloader.com/news/tt-payment/',
    '/news/tt-payment/https%3A%2F%2Fbobliftloader.com%2Fnews%2Ftt-payment%2F',
    '/news/tt-payment/bobliftloader.com/news/tt-payment',
    '/news/tt-payment/http://www.bobliftloader.com/news/tt-payment/',
    '/news/tt-payment/https://bobliftloader.com/news/tt-payment/https://bobliftloader.com/news/tt-payment/',
    '/products/https://BOBLIFTLOADER.COM//news//tt-payment/',
] as $uri) $check($target($uri) === '/news/tt-payment/', "one hop to the story from $uri: " . var_export($target($uri), true));
$check($target('/news/tt-payment/https://bobliftloader.com/news/tt-payment/?utm_source=x') === '/news/tt-payment/?utm_source=x', 'the query goes along');
$check($target('/news/tt-payment/https%3A%2F%2Fbobliftloader.com%2Fnews%2Ftt-payment%2F%3Fa%3D1%23top?b=2') === '/news/tt-payment/?a=1&b=2', 'an encoded copy keeps its own query, before the request\'s, and drops its fragment');
$check(bl_embedded_address_target('/about/https%3A%2F%2Fbobliftloader.com%2Fproducts%2F%3Fq%3Dloader', $home, 'bl_page_final_address') === 'https://bobliftloader.com/products/?q=loader', 'an encoded search stays a search');
$check(bl_embedded_address_target('/x/https%3A%2F%2Fbobliftloader.com%2Fproducts%2F%3Fq%3Dhttps%3A%2F%2Fbobliftloader.com%2Fabout%2F', $home, 'bl_page_final_address') === 'https://bobliftloader.com/products/?q=https://bobliftloader.com/about/', 'a site address inside the pasted query is a value, not the page');
$check($target('/x/https%3A%2F%2Fbobliftloader.com%2Fnews%2Ftt-payment%2F%23https%3A%2F%2Fbobliftloader.com%2Fabout%2F') === '/news/tt-payment/', 'nor inside its fragment');
$check($target('/about/https://bobliftloader.com') === '/', 'the bare site address is the home page');
$check($target('/es/https://bobliftloader.com/es') === '/es/', 'the Spanish home page');
$check($target('/x/https://bobliftloader.com/sitemap.html') === '/sitemap.html', 'the address with a file ending keeps it');
// A page that is not there answers 404 rather than a redirect to a 404.
$check($target('/dumpers/https://bobliftloader.com/dumpers/') === false, 'a missing page is a 404, not a redirect');
$check($target('/news/tt-payment/https://bobliftloader.com/news/no-such-story/') === false, 'a missing story is a 404');
// Anything else is left alone.
foreach (['/news/tt-payment/', '/', '/es/news/mini-dump-truck/', '/news/bobliftloader-com-guide/', '/wp-content/uploads/bobliftloader.com.png', '/news/https://example.com/news/x/', '/?u=https://bobliftloader.com/news/tt-payment/'] as $uri) {
    $check($target($uri) === null, "left alone: $uri");
}
$check(bl_embedded_address_target('/news/x/https://bobliftloader.com/news/x/', '', $exists) === null, 'no host, no match');
// A site on its own port: the pasted address carries it, and the redirect keeps it; another port is another service.
$check(bl_embedded_address_target('/a/https://example.com:8443/news/tt-payment/', 'https://example.com:8443/', $exists) === 'https://example.com:8443/news/tt-payment/', 'port kept: ' . var_export(bl_embedded_address_target('/a/https://example.com:8443/news/tt-payment/', 'https://example.com:8443/', $exists), true));
$check(bl_embedded_address_target('/a/https://example.com:9000/news/tt-payment/', 'https://example.com:8443/', $exists) === null, 'another port is left alone');
$check($target('/a/https://bobliftloader.com:443/news/tt-payment/') === '/news/tt-payment/', 'the default port is the site');
$check($target('/a/https://bobliftloader.com:8080/news/tt-payment/') === null, 'a non-default port on a site without one is left alone');
// A site in a folder: the pasted address names the folder, the theme's paths start below it, the redirect puts it back.
$check(bl_embedded_address_target('/sub/news/tt-payment/https://example.com/sub/news/tt-payment/', 'https://example.com/sub/', $exists) === 'https://example.com/sub/news/tt-payment/', 'installation folder handled');
$check(bl_embedded_address_target('/sub/es/news/mini-dump-truck/https://example.com/sub/es/news/mini-dump-truck/', 'https://example.com/sub/', $exists) === 'https://example.com/sub/es/news/mini-dump-truck/', 'folder and language');
$check(bl_embedded_address_target('/sub/x/https://example.com/sub', 'https://example.com/sub/', $exists) === 'https://example.com/sub/', 'the folder alone is the home page');
$check(bl_embedded_address_target('/sub/x/https://example.com/other/news/tt-payment/', 'https://example.com/sub/', $exists) === false, 'outside the installation is a 404');

// Where the page finally answers: a language folder, then the English page it translates (the theme's own content).
$check(bl_page_final_address('/') === '/' && bl_page_final_address('/about/') === '/about/' && bl_page_final_address('/products/mini-dumpers/') === '/products/mini-dumpers/', 'pages in English');
$check(bl_page_final_address('/dumpers/') === null && bl_page_final_address('/news/no-such-story/') === null, 'missing pages');
$story = bl_articles()[0]['slug'] ?? '';
$check($story !== '' && bl_page_final_address('/news/' . $story . '/') === '/news/' . $story . '/', 'a story');
$check(bl_page_final_address('/es/') === '/es/' && bl_page_final_address('/es/products/mini-dumpers/') === '/es/products/mini-dumpers/', 'pages in Spanish');
$check(bl_page_final_address('/es/privacy/') === null || bl_has_language('/privacy/', 'es'), 'a page Spanish does not have');
$check(bl_page_final_address('/about/', 'utm_source=x') === '/about/?utm_source=x', 'the query goes along');
// /products/ goes on to the loaders (index.php) unless it carries a search, so the pasted address still takes one hop.
$check(bl_page_final_address('/products/') === '/products/skid-steer-loaders/', '/products/ goes straight to the loaders');
$check(bl_page_final_address('/products/', 'utm_source=x') === '/products/skid-steer-loaders/', 'without a search, other parameters do not keep it');
$check(bl_page_final_address('/es/products/') === null, '/es/products/ is not a Spanish page (it answers 404 on the site)');
$check(bl_page_final_address('/products/', 'q=t360') === '/products/?q=t360', 'a search stays on /products/');
$check(bl_page_final_address('/products/', 'q[]=x') === '/products/skid-steer-loaders/', 'a malformed search is no search');
$check(bl_embedded_address_target('/x/https://bobliftloader.com/products/', $home, 'bl_page_final_address') === 'https://bobliftloader.com/products/skid-steer-loaders/', 'the pasted /products/ in one hop');

if ($failures) { fwrite(STDERR, implode("\n", $failures) . "\n"); exit(1); }
echo "embedded address: ok\n";
