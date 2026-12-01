<?php
/** "Updated" shows only for a hand-set substantive update date, not for every save (bl_substantive_update()). */
declare(strict_types=1);
define('BL_TEST_REAL_PRODUCT_READER', true);
require __DIR__ . '/fixtures/wp-memory.php';
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/wordpress.php';
require __DIR__ . '/../inc/wp-news-body.php';
function get_the_date($format, $post) { return ['a' => '2026-10-20', 'b' => '2026-10-20', 'c' => '2026-11-02'][$post->post_name]; }
function get_the_title($post) { return 'Story ' . $post->post_name; }
function get_permalink($post) { return 'https://bobliftloader.com/news/' . $post->post_name . '/'; }
function apply_filters($hook, $value) { return $value; }
function wp_trim_words($text, $n) { return $text; }
function strip_shortcodes($text) { return $text; }
function get_the_post_thumbnail_url($post, $size) { return 'https://bobliftloader.com/wp-content/uploads/x.webp'; }
function get_post_thumbnail_id($post) { return 0; }
$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void { $checks++; if (!$ok) throw new RuntimeException($message); };

$a = new WP_Post(1, 'bl_news', 'a');
$b = new WP_Post(2, 'bl_news', 'b');
$c = new WP_Post(3, 'bl_application', 'c');
$GLOBALS['meta'][1]['_bl_substantive_update'] = '2026-11-23';
$GLOBALS['meta'][3]['_bl_substantive_update'] = '2026-11-02';

$check(bl_substantive_update($a) === '2026-11-23', 'a hand-set date after publishing is not shown');
$check(bl_substantive_update($b) === '', 'a story with no hand-set date shows an Updated date');
$check(bl_substantive_update($c) === '', 'a date on the publish day counts as an update');
$GLOBALS['meta'][1]['_bl_substantive_update'] = '23/11/2026';
$check(bl_substantive_update($a) === '', 'a malformed date is shown');
$check(bl_sanitize_substantive_update(' 2026-11-23 ') === '2026-11-23' && bl_sanitize_substantive_update('2026-02-30') === '' && bl_sanitize_substantive_update(['x']) === '', 'the date is not sanitised to Y-m-d');
$check(bl_sanitize_substantive_update("2026-11\0-23") === '' && bl_sanitize_substantive_update("2026-11-23\0x") === '' && bl_sanitize_substantive_update("2026-11-23\n") === '2026-11-23', 'a null byte throws or a value with one is kept');

foreach ([1, 2, 3] as $id) $GLOBALS['meta'][$id]['_bl_seo_title'] = '';
foreach ([$a, $b] as $story) $story->post_author = 0;
// Record level: an 'updated' stored in the record (imported seed data) is dropped unless the hand-set date says otherwise.
$GLOBALS['meta'][2]['_bl_record'] = ['updated' => '2026-11-05', '_bl_body_managed' => true];
$GLOBALS['meta'][3]['_bl_record'] = ['updated' => '2026-11-05'];
$GLOBALS['meta'][1]['_bl_substantive_update'] = '2026-11-23';
$GLOBALS['meta'][1]['_bl_record'] = ['updated' => '2026-11-05'];
$check(!array_key_exists('updated', bl_wp_article_record($b)), 'a stored legacy updated date still shows on a story');
$check(bl_wp_article_record($a)['updated'] === '2026-11-23', 'the hand-set date does not replace a stored one');
$check(!array_key_exists('updated', bl_wp_application_record($c)), 'a stored legacy updated date still shows on a case');
echo "substantive update: $checks checks passed\n";
