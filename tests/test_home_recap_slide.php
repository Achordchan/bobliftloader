<?php
// The bauma CHINA 2026 recap slide on the home hero runs to 31 December 2026, Shanghai time, then drops out by itself.
require __DIR__ . '/fixtures/wp-memory.php';
require __DIR__ . '/../inc/bootstrap.php';
$failures = 0;
$check = static function (bool $ok, string $message) use (&$failures): void { if (!$ok) { $failures++; echo "FAIL: $message\n"; } };
// Without the show story published, the slide's button would lead nowhere, so the slide stays out.
$GLOBALS['posts'] = [];
$check(bl_home_recap_slide('2026-12-03 09:00') === null, 'no slide while the show story is missing');
$GLOBALS['posts'] = [749 => new WP_Post(749, 'bl_news', 'bauma-china-2026', 'bauma CHINA 2026', 'draft')];
$check(bl_home_recap_slide('2026-12-03 09:00') === null, 'no slide while the show story is a draft');
$GLOBALS['posts'][749]->post_status = 'publish';
$GLOBALS['posts'][749]->post_password = 'secret';
$check(bl_home_recap_slide('2026-12-03 09:00') === null, 'no slide while the show story is password protected');
$GLOBALS['posts'][749]->post_password = '';
$slide = bl_home_recap_slide('2026-12-03 09:00');
$check(is_array($slide) && $slide['key'] === 'recap', 'the recap slide shows in December 2026');
$check(str_ends_with($slide['url'] ?? '', '/news/bauma-china-2026/'), 'it links to the show story');
foreach (['wide', 'narrow', 'portrait'] as $size) $check(!empty($slide['images'][$size]), "it has its $size picture");
$check(bl_home_recap_slide('2026-12-31 23:59') !== null, 'it still shows on 31 December');
$check(bl_home_recap_slide('2027-01-01 00:00') === null, 'it is gone on 1 January 2027');
if ($failures) exit(1);
echo "home recap slide ok\n";
