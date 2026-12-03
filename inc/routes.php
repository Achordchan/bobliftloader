<?php
declare(strict_types=1);

/**
 * Resolve an allowlisted page template; request paths never become file paths. Given a path, it names that page instead of
 * the current request (the enquiry notifications use it for the page an enquiry came from); WordPress's own query, an
 * editor's preview and the 404 state belong to the current request and are then left out.
 */
function bl_resolve_route(?string $requestPath = null): array
{
    $current = $requestPath === null;
    $rawPath = parse_url($current ? ($_SERVER['REQUEST_URI'] ?? '/') : $requestPath, PHP_URL_PATH) ?: '/';
    $basePath = bl_is_wordpress() ? rtrim((string) parse_url(home_url('/'), PHP_URL_PATH), '/') : '';
    $path = $basePath && str_starts_with($rawPath, $basePath . '/') ? substr($rawPath, strlen($basePath)) : $rawPath;
    $path = '/' . trim(rawurldecode($path), '/') . '/';
    if ($path === '//') $path = '/';
    $pages = [
        '/' => ['home', bl_editable('home')['seo']['title'], bl_editable('home')['seo']['description']],
        '/about/' => ['about', bl_editable('about')['seo']['title'], bl_editable('about')['seo']['description']],
        '/products/' => ['products', 'Skid Steer Loaders & Mini Dumpers', 'Explore BOB-LIFT compact equipment. Compare skid steer loader and mini dumper specifications side by side, then discuss your configuration with our team.'],
        '/products/skid-steer-loaders/' => ['products', bl_editable('loaders')['seo']['title'], bl_editable('loaders')['seo']['description']],
        '/products/mini-dumpers/' => ['products', bl_editable('dumpers')['seo']['title'], bl_editable('dumpers')['seo']['description']],
        '/applications/' => ['applications', bl_editable('applications')['seo']['title'], bl_editable('applications')['seo']['description']],
        '/support/' => ['support', bl_editable('support')['seo']['title'], bl_editable('support')['seo']['description']],
        '/dealers/' => ['dealers', bl_editable('dealers')['seo']['title'], bl_editable('dealers')['seo']['description']],
        BL_PROMO_PATH => ['promo', bl_editable('promo')['seo']['title'], bl_editable('promo')['seo']['description']],
        '/news/' => ['news', bl_editable('news')['seo']['title'], bl_editable('news')['seo']['description']],
        '/contact/' => ['contact', bl_editable('contact')['seo']['title'], bl_editable('contact')['seo']['description']],
        '/thank-you/' => ['thanks', bl_editable('thanks')['seo']['title'], bl_editable('thanks')['seo']['description']],
        '/privacy/' => ['privacy', bl_editable('privacy')['seo']['title'], bl_editable('privacy')['seo']['description']],
        BL_SHOWCASE_PATH => ['showcase', 'BL-T360-H & BL-T460-H Stand-On Skid Steers in 3D', 'Explore the BL-T360-H and BL-T460-H stand-on mini skid steer loaders in 3D: exploded view, components, hydraulics in motion and full specifications side by side.'],
        '/sitemap.html/' => ['sitemap', 'Sitemap', 'Every page of the BOB-LIFT skid steer loader and mini dumper website in one list: machines, applications, support, news and contact.'],
    ];
    $route = ['type' => '404', 'title' => 'Page not found', 'description' => 'The requested page could not be found.', 'path' => $path, 'status' => 404, 'category' => '', 'record' => null];
    if (isset($pages[$path])) {
        [$type, $title, $description] = $pages[$path];
        $route = array_replace($route, compact('type', 'title', 'description'), ['status' => 200]);
        if ($type === 'products' && $path !== '/products/') $route['category'] = explode('/', trim($path, '/'))[1];
        // The one address with a file ending: no trailing slash in the canonical link or the structured data.
        if ($type === 'sitemap') $route['path'] = '/sitemap.html';
        if ($type === 'showcase' && !bl_showcase_products()) $route = array_replace($route, ['type' => '404', 'title' => 'Page not found', 'description' => 'The requested page could not be found.', 'status' => 404]);
    } elseif (preg_match('~^/product/([a-z0-9-]+)/$~', $path, $matches)) {
        $product = bl_find_record(bl_products(), $matches[1]);
        if ($product) $route = array_replace($route, ['type' => 'product', 'title' => bl_product_page_title($product), 'description' => bl_product_description($product), 'record' => $product, 'status' => 200]);
    } elseif (preg_match('~^/news/([a-z0-9-]+)/$~', $path, $matches)) {
        $article = bl_find_record(bl_articles(), $matches[1]);
        if ($article) $route = array_replace($route, ['type' => 'article', 'title' => $article['title'], 'description' => $article['excerpt'], 'record' => $article, 'status' => 200]);
    } elseif (preg_match('~^/application/([^/]+)/$~', $path, $matches)) {
        // WordPress slugs can hold non-ASCII letters (stored percent-encoded) and underscores; the request path is already decoded.
        $case = null;
        foreach (bl_application_cases() as $candidate) if (rawurldecode($candidate['slug']) === $matches[1]) { $case = $candidate; break; }
        if ($case) {
            $case['content_html'] = bl_application_case_content($case);
            $route = array_replace($route, ['type' => 'application_case', 'title' => $case['title'], 'description' => $case['excerpt'], 'record' => $case, 'status' => 200]);
        }
    } elseif (preg_match('~^/applications/([a-z0-9-]+)/$~', $path, $matches)) {
        global $applications;
        foreach ($applications as $application) {
            if (bl_application_slug($application) === $matches[1]) $route = array_replace($route, ['type' => 'application', 'title' => $application['title'] . ' Equipment', 'description' => $application['description'], 'record' => $application, 'status' => 200]);
        }
    }
    // Scenario paths are owned by the option, including hidden records and virtual pages.
    if (preg_match('~^/applications/([a-z0-9-]+)/$~', $path, $matches) && isset(bl_editable('applications')['jobs'][$matches[1]])) {
        return $route;
    }
    if (!$current) return $route;
    // An editor's preview (draft, or unsaved changes to a published post) arrives at the site root with the post id.
    if (bl_is_wordpress() && ($preview = bl_wp_preview())) {
        $route = array_replace($route, ['type' => $preview['type'], 'title' => $preview['title'], 'description' => $preview['type'] === 'product' ? bl_product_description($preview['record']) : $preview['record']['excerpt'], 'record' => $preview['record'], 'status' => 200, 'preview' => true, 'path' => $preview['path']]);
    }
    if (bl_is_wordpress() && !is_404() && $route['type'] === '404' && is_singular(['page', 'post'])) {
        $post = get_queried_object();
        $route = array_replace($route, ['type' => 'page', 'title' => bl_plain_title(get_the_title($post)), 'description' => $post->post_excerpt ?: wp_trim_words(wp_strip_all_tags($post->post_content), 35), 'status' => 200]);
    }
    // WordPress finds no post at the showcase or offers address (the theme's own pages, not WordPress pages), so its 404 does not apply there.
    if (bl_is_wordpress() && is_404() && !in_array($route['type'], ['showcase', 'promo'], true)) $route['status'] = 404;
    // Under a language folder only the pages translated into that language exist (inc/i18n.php).
    if ($route['status'] === 200 && !bl_has_language($route['path'], bl_lang()) && empty($route['preview'])) $route['status'] = 404;
    if ($route['status'] === 404) $route['type'] = '404';
    return $route;
}

function bl_indexable(): bool
{
    if (bl_is_wordpress()) return (bool) get_option('blog_public');
    return getenv('BL_ENV') === 'production';
}

function bl_public_base(): string
{
    return bl_is_wordpress() ? rtrim(home_url('/'), '/') : rtrim(getenv('BL_SITE_URL') ?: 'https://bobliftloader.com', '/');
}

function bl_sitemap_paths(): array
{
    $paths = ['/', '/about/', '/products/skid-steer-loaders/', '/products/mini-dumpers/', '/applications/', '/support/', '/dealers/', '/news/', '/contact/', '/privacy/'];
    // Resolved here rather than read from the template's global: WordPress answers /sitemap.xml before any template runs.
    foreach (bl_apply_application_content($GLOBALS['bl_application_base'] ?? []) as $app) $paths[] = '/applications/' . bl_application_slug($app) . '/';
    foreach (bl_products() as $product) $paths[] = '/product/' . $product['slug'] . '/';
    if (bl_showcase_products()) $paths[] = BL_SHOWCASE_PATH;
    // The offers page while they run; after the last day it is noindex, so it leaves the list.
    if (!bl_promo_ended()) $paths[] = BL_PROMO_PATH;
    foreach (bl_application_cases() as $case) $paths[] = '/application/' . $case['slug'] . '/';
    foreach (bl_articles() as $article) $paths[] = '/news/' . $article['slug'] . '/';
    // Each page translated into another language, at its address in that language's folder.
    foreach (array_keys(BL_I18N_LANGUAGES) as $code) {
        if ($code === 'en') continue;
        foreach ($paths as $path) if (bl_has_language($path, $code)) $paths[] = bl_lang_path($path, $code);
    }
    return $paths;
}

function bl_serve_discovery(): void
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    bl_serve_llms_txt((string) $path);
    if ($path === '/robots.txt') {
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\n" . (bl_indexable() ? "Allow: /\nSitemap: " . bl_public_base() . "/sitemap.xml\n" : "Disallow: /\n");
        exit;
    }
    bl_serve_sitemap((string) $path);
}

/** The XML sitemap of every public page; the same list in local runs and in WordPress. */
function bl_sitemap_xml(): string
{
    $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach (bl_sitemap_paths() as $page) $xml .= '<url><loc>' . bl_escape(bl_public_base() . $page) . '</loc></url>';
    return $xml . '</urlset>';
}

/**
 * Answers /sitemap.xml and stops; any other path, or a site that is not public yet, is left to the normal routing. The platform's
 * own sitemap (wp-sitemap.xml) only knows WordPress posts, not the theme's product, range and application addresses, so it is
 * switched off in functions.php and its address points here.
 */
function bl_serve_sitemap(string $path): void
{
    if ($path !== '/sitemap.xml' || !bl_indexable()) return;
    if (bl_is_wordpress()) status_header(200);
    header('Content-Type: application/xml; charset=utf-8');
    header('X-Robots-Tag: noindex');
    // Built for every request, never stored. The WordPress.com edge keeps a copy per compression (br, gzip, none) and,
    // once a copy is five minutes old, answers the next request with it while fetching a fresh one; a sitemap is asked
    // for every few hours or days, so each visit got the one before. On 2026-11-17 a copy listed 109 of 171 pages
    // (no Spanish pages, no /dealers/, none of the newest articles). Batcache would keep a copy in front of PHP too.
    if (function_exists('batcache_cancel')) batcache_cancel();
    // A copy Batcache stored before this rule kept being served (still on 2026-11-17, 90 minutes after the deploy and an
    // edge purge), because a request that would replace it now stores nothing. Retire it: any request that reaches here,
    // such as /sitemap.xml?any=1 or the plain URL once that copy is gone, bumps the URL's version so Batcache drops it.
    if (function_exists('batcache_clear_url')) batcache_clear_url(home_url('/sitemap.xml'));
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') echo bl_sitemap_xml();
    exit;
}

/** /sitemap.html is not a WordPress post; WordPress calls it a 404, so keep it from guessing a redirect and answer 200 (index.php draws the page). */
function bl_wp_sitemap_page(): void
{
    if (trim((string) ($GLOBALS['wp']->request ?? ''), '/') !== 'sitemap.html') return;
    remove_action('template_redirect', 'redirect_canonical');
    remove_action('template_redirect', 'wp_old_slug_redirect');
    $GLOBALS['wp_query']->is_404 = false;
    status_header(200);
}

/** Resolve virtual scenario URLs before canonical redirects; no post or rewrite-rule writes are needed. */
function bl_wp_application_route(): void
{
    $path = '/' . trim((string) ($GLOBALS['wp']->request ?? ''), '/') . '/';
    if (!preg_match('~^/applications/[a-z0-9-]+/$~', $path)) return;
    if (!isset(bl_editable('applications')['jobs'][basename($path)])) return;
    remove_action('template_redirect', 'redirect_canonical');
    remove_action('template_redirect', 'wp_old_slug_redirect');
    $visible = bl_apply_application_content($GLOBALS['bl_application_base']);
    $slug = basename($path);
    $found = false;
    foreach ($visible as $app) if (bl_application_slug($app) === $slug) $found = true;
    if ($found) {
        $GLOBALS['wp_query']->is_404 = false;
        status_header(200);
    } else {
        $GLOBALS['wp_query']->set_404();
        status_header(404);
    }
}

/**
 * An address with this site's own address pasted onto its end, as a broken link elsewhere can make of a page's address
 * (/news/tt-payment/https://bobliftloader.com/news/tt-payment/, or with the slashes run together or percent-encoded).
 * $home is the site's address (WordPress's home URL: scheme, host, any port and installation folder). Returns null for any
 * other address; for this kind, the full address where the page it ends with finally answers, as $resolve finds it (one
 * 301 straight there), else false (a plain 404). Where the site's address appears more than once, the last copy counts.
 * $resolve takes the page's site path as visited (language folder included, installation folder taken off) and the query,
 * and returns the site path and query where that page finally answers (after the theme's own redirects), or null.
 */
function bl_embedded_address_target(string $uri, string $home, callable $resolve): string|false|null
{
    $site = parse_url($home);
    $host = strtolower((string) ($site['host'] ?? ''));
    if ($host === '') return null;
    $port = isset($site['port']) ? (int) $site['port'] : null;
    $base = rtrim((string) ($site['path'] ?? ''), '/');
    $path = rawurldecode((string) (parse_url('http://x' . (str_starts_with($uri, '/') ? '' : '/') . $uri, PHP_URL_PATH) ?: '/'));
    $pattern = '~/(?:https?:/+)?(?:www\.)?' . preg_quote(preg_replace('/^www\./', '', $host), '~') . '(?::(\d+))?(?=[/?#]|$)~i';
    if (!preg_match($pattern, $path, $first, PREG_OFFSET_CAPTURE)) return null;
    // A percent-encoded copy brings its own query (and maybe a fragment) along once decoded: only the path part before them
    // can name the page (a site address inside a query value is a value), and the query goes before the request's own.
    $pasted = (string) preg_replace('~#.*$~s', '', substr($path, $first[0][1]));
    [$pasted, $innerQuery] = array_pad(explode('?', $pasted, 2), 2, '');
    preg_match_all($pattern, $pasted, $found, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
    $last = end($found);
    // Only this site: its own port, or none (or the scheme's default) where the site gives none.
    $portGiven = isset($last[1]) && $last[1][1] !== -1 ? (int) $last[1][0] : null;
    if ($port !== null ? $portGiven !== $port : $portGiven !== null && !in_array($portGiven, [80, 443], true)) return null;
    $inner = substr($pasted, $last[0][1] + strlen($last[0][0]));
    $inner = (string) preg_replace('~/{2,}~', '/', '/' . $inner);
    // The pasted address names the installation folder; the theme's paths start below it.
    if ($base !== '') {
        if ($inner !== $base && $inner !== $base . '/' && !str_starts_with($inner, $base . '/')) return false;
        $inner = substr($inner, strlen($base)) ?: '/';
    }
    $query = implode('&', array_filter([$innerQuery, (string) parse_url('http://x/' . ltrim($uri, '/'), PHP_URL_QUERY)], 'strlen'));
    $final = $resolve(bl_i18n_normalize_path($inner), $query);
    if ($final === null) return false;
    return ($site['scheme'] ?? 'https') . '://' . $site['host'] . ($port !== null ? ':' . $port : '') . $base . $final;
}

/**
 * Where a page at this path as visited (a language folder, then the English page it translates) finally answers, with the
 * query, or null when there is none. /products/ without a search goes on to the loaders, as index.php sends it.
 */
function bl_page_final_address(string $path, string $query = ''): ?string
{
    $lang = 'en';
    foreach (array_keys(BL_I18N_LANGUAGES) as $code) {
        if ($code !== 'en' && ($path === '/' . $code . '/' || str_starts_with($path, '/' . $code . '/'))) {
            $lang = $code;
            $path = substr($path, strlen($code) + 1);
            break;
        }
    }
    $route = bl_resolve_route($path);
    if ($route['status'] !== 200 || !bl_has_language($route['path'], $lang)) return null;
    parse_str($query, $params);
    if ($route['type'] === 'products' && $route['category'] === '' && trim(is_string($params['q'] ?? null) ? $params['q'] : '') === '') {
        // Where the language has /products/ but not the loaders' page, that page would 404: answer 404 straight away instead.
        return bl_has_language('/products/skid-steer-loaders/', $lang) ? bl_lang_path('/products/skid-steer-loaders/', $lang) : null;
    }
    return bl_lang_path($route['path'], $lang) . ($query !== '' ? '?' . $query : '');
}

/**
 * Search Console found two such addresses (2026-11, "Redirect error"): WordPress answered them with a guess of its own, which
 * could take more than one hop or land on a 404. They now go to the page they end with in one 301, or answer 404 directly.
 */
function bl_embedded_address_redirect(): void
{
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) return;
    $uri = (string) ($GLOBALS['bl_i18n_original_uri'] ?? $_SERVER['REQUEST_URI'] ?? '/');
    $path = (string) parse_url($uri, PHP_URL_PATH);
    $base = bl_i18n_base();
    if ($base !== '' && str_starts_with($path, $base . '/')) $path = substr($path, strlen($base));
    if (preg_match('~^/(wp-|xmlrpc)~', $path)) return;
    $target = bl_embedded_address_target($uri, home_url('/'), 'bl_page_final_address');
    if ($target === null) return;
    remove_action('template_redirect', 'redirect_canonical');
    remove_action('template_redirect', 'wp_old_slug_redirect');
    if ($target === false) return; // no page by that address: the theme answers 404 (bl_resolve_route)
    wp_redirect($target, 301, 'BOB-LIFT');
    exit;
}
