<?php
declare(strict_types=1);
// php tests/test_content_insert.php — bl_content_insert adds a paragraph or a sentence to a stored body without sending the
// whole body, and bl_i18n_patch merges translation entries into _bl_i18n instead of replacing the table.
defined('ABSPATH') || define('ABSPATH', __DIR__ . '/');
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/wp-content-insert.php';

$failures = [];
$check = static function (bool $ok, string $message) use (&$failures): void { if (!$ok) $failures[] = $message; };
$refused = static function (callable $run): string { try { $run(); } catch (InvalidArgumentException $error) { return $error->getMessage(); } return ''; };

$body = "<p>Intro with a <a href=\"/x/\">link</a>. Buyers use several names.</p>\n<h2>Sizes</h2>\n<ul>\n<li><strong>Mini skid steers</strong>, also called mini loaders.</li>\n<li>Small-frame skid steers.</li>\n</ul>\n<!-- wp:paragraph -->\n<p>We do not publish a price list.</p>\n<!-- /wp:paragraph -->\n<figure><table><tr><td>FY30 cell</td></tr></table><figcaption>Caption.</figcaption></figure>\n<p>End.</p>";

// "at": a sentence right after the snippet, inside the paragraph; sending it again changes nothing.
$link = ' Our <a href="/news/compact-utility-loader/">compact utility loader guide</a> compares them.';
$once = bl_content_insert_apply($body, ['at' => 'Buyers use several names.', 'html' => $link]);
$check(str_contains($once, 'Buyers use several names.' . $link . '</p>'), 'at: sentence not placed at the end of the paragraph');
$check(bl_content_insert_apply($once, ['at' => 'Buyers use several names.', 'html' => $link]) === $once, 'at: a repeat inserted twice');

// "after": a new paragraph after the paragraph, after the block's closing comment, after the whole list or figure.
$para = '<p>Our <a href="/news/mini-dumper-price/">price guide</a> lists the factors.</p>';
$after = bl_content_insert_apply($body, ['after' => 'publish a price list', 'html' => $para]);
$check(str_contains($after, "<!-- /wp:paragraph -->\n" . $para), 'after: not placed after the block comment');
$check(bl_content_insert_apply($after, ['after' => 'publish a price list', 'html' => $para]) === $after, 'after: a repeat inserted twice');
$inList = bl_content_insert_apply($body, ['after' => 'also called mini loaders', 'html' => $para]);
$check(str_contains($inList, "</ul>\n" . $para), 'after: inside a list it must go after the whole list');
$inFigure = bl_content_insert_apply($body, ['after' => 'FY30 cell', 'html' => $para]);
$check(str_contains($inFigure, "</figure>\n" . $para), 'after: inside a table in a figure it must go after the figure');
$heading = bl_content_insert_apply($body, ['after' => 'Sizes', 'html' => $para]);
$check(str_contains($heading, "<h2>Sizes</h2>\n" . $para), 'after: not placed after the heading');

// The same paragraph after another section does not count as already done; only the HTML right after this element does.
$cta = '<p>Ask us for a quotation.</p>';
$twice = bl_content_insert_apply($body, ['after' => 'Buyers use several names.', 'html' => $cta]);
$twice = bl_content_insert_apply($twice, ['after' => 'publish a price list', 'html' => $cta]);
$check(substr_count($twice, $cta) === 2, 'after: an identical paragraph elsewhere blocked the insertion');
$check(bl_content_insert_apply($twice, ['after' => 'publish a price list', 'html' => $cta]) === $twice, 'after: a repeat after the block comment inserted again');

// Two items at one snippet are refused: they would land in reverse order and a retry could not recognise them.
$check(str_contains($refused(fn() => bl_content_insert_apply($body, [['after' => 'End.', 'html' => $para], ['after' => 'End.', 'html' => $cta]])), 'same snippet'), 'two after items at one snippet accepted');
$check(str_contains($refused(fn() => bl_content_insert_apply($body, [['at' => 'End.', 'html' => ' A.'], ['at' => 'End.', 'html' => ' B.']])), 'same snippet'), 'two at items at one snippet accepted');

// A list of items applies in order.
$both = bl_content_insert_apply($body, [['at' => 'Buyers use several names.', 'html' => $link], ['after' => 'End.', 'html' => $para]]);
$check(str_contains($both, $link) && str_ends_with($both, $para), 'a list of items was not applied in order');

// Refusals: missing or repeated snippet, a snippet ending inside a tag, a snippet outside any paragraph, bad items.
$check(str_contains($refused(fn() => bl_content_insert_apply($body, ['after' => 'not there', 'html' => $para])), 'occurs 0 times'), 'missing snippet accepted');
$check(str_contains($refused(fn() => bl_content_insert_apply($body . '<p>End.</p>', ['after' => 'End.', 'html' => $para])), 'occurs 2 times'), 'repeated snippet accepted');
$check($refused(fn() => bl_content_insert_apply($body, ['at' => 'Intro with a <a href="/x', 'html' => $link])) !== '', 'snippet ending inside a tag accepted');
$check($refused(fn() => bl_content_insert_apply('Loose text only.', ['after' => 'Loose', 'html' => $para])) !== '', 'snippet outside any element accepted');
$check($refused(fn() => bl_content_insert_apply($body, ['after' => 'End.', 'at' => 'End.', 'html' => $para])) !== '', 'after and at together accepted');
$check($refused(fn() => bl_content_insert_apply($body, ['after' => 'End.'])) !== '', 'missing html accepted');
$check($refused(fn() => bl_content_insert_apply($body, [])) !== '', 'empty request accepted');
// A failing item refuses the whole list, so nothing is half-applied.
$check($refused(fn() => bl_content_insert_apply($body, [['at' => 'Buyers use several names.', 'html' => $link], ['after' => 'nope', 'html' => $para]])) !== '', 'a list with a bad item was accepted');

// bl_i18n_patch: unset then set, other languages and entries untouched, keys matched after cleaning.
$saved = ['es' => ['Old sentence <t0>link</t0>.' => 'Frase vieja <t0>enlace</t0>.', 'Keep me' => 'Consérvame']];
$patched = bl_i18n_patch_apply($saved, ['es' => ['unset' => ['Old sentence <t0>link</t0>.'], 'set' => ['Old sentence <t0>link</t0>. New <t1>guide</t1>.' => 'Frase vieja <t0>enlace</t0>. Nueva <t1>guía</t1>.']]], ['es']);
$check(!isset($patched['es']['Old sentence <t0>link</t0>.']), 'patch: old key not removed');
$check(($patched['es']['Old sentence <t0>link</t0>. New <t1>guide</t1>.'] ?? '') === 'Frase vieja <t0>enlace</t0>. Nueva <t1>guía</t1>.', 'patch: new key not set');
$check(($patched['es']['Keep me'] ?? '') === 'Consérvame', 'patch: an untouched entry was lost');
$check(bl_i18n_patch_apply($patched, ['es' => ['unset' => ['Not there']]], ['es']) === $patched, 'patch: unsetting a missing key changed the table');
$check(isset(bl_i18n_patch_apply([], ['es' => ['set' => ['Newer' => 'Más reciente']]], ['es'])['es']['Newer']), 'patch: set on an empty table failed');
$check($refused(fn() => bl_i18n_patch_apply($saved, ['fr' => ['set' => ['a' => 'b']]], ['es'])) !== '', 'patch: unknown language accepted');
$check($refused(fn() => bl_i18n_patch_apply($saved, ['es' => ['replace' => []]], ['es'])) !== '', 'patch: unknown operation accepted');
$check($refused(fn() => bl_i18n_patch_apply($saved, ['es' => ['set' => ['a' => '']]], ['es'])) !== '', 'patch: empty translation accepted');
$check($refused(fn() => bl_i18n_patch_apply($saved, ['es' => ['unset' => 'a']], ['es'])) !== '', 'patch: unset as a string accepted');
$check($refused(fn() => bl_i18n_patch_apply($saved, [], ['es'])) !== '', 'patch: empty patch accepted');

if ($failures) { fwrite(STDERR, implode("\n", $failures) . "\n"); exit(1); }
echo "content insert ok\n";
