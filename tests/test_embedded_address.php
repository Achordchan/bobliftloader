<?php
declare(strict_types=1);
// php tests/test_embedded_address.php — the site's own address pasted onto the end of a page's (Search Console, 2026-11:
// "Redirect error" on /news/tt-payment/https://bobliftloader.com/news/tt-payment/) goes to that page in one 301, or 404s.
$_SERVER['REQUEST_URI'] = '/';
require __DIR__ . '/../inc/bootstrap.php';

$failures = [];
$check = static function (bool $ok, string $message) use (&$failures): void { if (!$ok) $failures[] = $message; };

$pages = ['/news/tt-payment/', '/es/news/mini-dump-truck/', '/', '/es/', '/sitemap.html', '/products/mini-dumpers/'];
$exists = static fn(string $path): bool => in_array($path, $pages, true);
$host = 'bobliftloader.com';
$target = static fn(string $uri) => bl_embedded_address_target($uri, $host, $exists);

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

// The page check: a language folder, then the English page it translates (the theme's own content, outside WordPress).
$check(bl_page_exists('/') && bl_page_exists('/about/') && bl_page_exists('/products/mini-dumpers/'), 'pages in English');
$check(!bl_page_exists('/dumpers/') && !bl_page_exists('/news/no-such-story/'), 'missing pages');
$story = bl_articles()[0]['slug'] ?? '';
$check($story !== '' && bl_page_exists('/news/' . $story . '/'), 'a story');
$check(bl_page_exists('/es/') && bl_page_exists('/es/products/mini-dumpers/'), 'pages in Spanish');
$check(!bl_page_exists('/es/privacy/') || bl_has_language('/privacy/', 'es'), 'a page Spanish does not have');

if ($failures) { fwrite(STDERR, implode("\n", $failures) . "\n"); exit(1); }
echo "embedded address: ok\n";
