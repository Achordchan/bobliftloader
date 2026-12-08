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
// $body holds a paragraph block, so it is a block-editor body: a new paragraph goes in as its own HTML block.
$block = "<!-- wp:html -->\n" . $para . "\n<!-- /wp:html -->";
$after = bl_content_insert_apply($body, ['after' => 'publish a price list', 'html' => $para]);
$check(str_contains($after, "<!-- /wp:paragraph -->\n" . $block), 'after: not placed after the block comment');
$check(bl_content_insert_apply($after, ['after' => 'publish a price list', 'html' => $para]) === $after, 'after: a repeat inserted twice');
$inList = bl_content_insert_apply($body, ['after' => 'also called mini loaders', 'html' => $para]);
$check(str_contains($inList, "</ul>\n" . $block), 'after: inside a list it must go after the whole list');
$inFigure = bl_content_insert_apply($body, ['after' => 'FY30 cell', 'html' => $para]);
$check(str_contains($inFigure, "</figure>\n" . $block), 'after: inside a table in a figure it must go after the figure');
$heading = bl_content_insert_apply($body, ['after' => 'Sizes', 'html' => $para]);
$check(str_contains($heading, "<h2>Sizes</h2>\n" . $block), 'after: not placed after the heading');

// The same paragraph after another section does not count as already done; only the HTML right after this element does.
$cta = '<p>Ask us for a quotation.</p>';
$twice = bl_content_insert_apply($body, ['after' => 'Buyers use several names.', 'html' => $cta]);
$twice = bl_content_insert_apply($twice, ['after' => 'publish a price list', 'html' => $cta]);
$check(substr_count($twice, $cta) === 2, 'after: an identical paragraph elsewhere blocked the insertion');
$check(bl_content_insert_apply($twice, ['after' => 'publish a price list', 'html' => $cta]) === $twice, 'after: a repeat after the block comment inserted again');

// One item per request: a list of one is accepted, a list of two is refused.
$check(bl_content_insert_apply($body, [['after' => 'End.', 'html' => $para]]) === bl_content_insert_apply($body, ['after' => 'End.', 'html' => $para]), 'a list of one item differs from the item');
$check(str_contains($refused(fn() => bl_content_insert_apply($body, [['after' => 'End.', 'html' => $para], ['after' => 'Sizes', 'html' => $cta]])), 'one item per request'), 'two items in one request accepted');

// A ">" inside a quoted attribute does not end the tag: a snippet in the attribute is refused, the text after it is fine.
$attr = '<p title="Capacity > 500 kg">Text here.</p>';
$check($refused(fn() => bl_content_insert_apply($attr, ['at' => '500 kg', 'html' => ' X.'])) !== '', 'a snippet inside a quoted attribute accepted');
$check(bl_content_insert_apply($attr, ['at' => 'Text here.', 'html' => ' X.']) === '<p title="Capacity > 500 kg">Text here. X.</p>', 'text after an attribute holding ">" was not accepted');
$check(str_ends_with(bl_content_insert_apply($attr, ['after' => 'Text here.', 'html' => '<p>Y.</p>']), "</p>\n<p>Y.</p>"), 'after: attribute holding ">" broke element matching');
$check($refused(fn() => bl_content_insert_apply('<!-- note > x --><p>A.</p>', ['at' => 'x', 'html' => ' X.'])) !== '', 'a snippet inside a comment accepted');

// "replace": the snippet itself is swapped; a retry finds only the new text and changes nothing; tags and repeats are refused.
$swapped = bl_content_insert_apply($body, ['replace' => 'Buyers use several names.', 'html' => 'Buyers use 36 names.']);
$check(str_contains($swapped, '<p>Intro with a <a href="/x/">link</a>. Buyers use 36 names.</p>') && !str_contains($swapped, 'several names'), 'replace: snippet not swapped');
$check(bl_content_insert_apply($swapped, ['replace' => 'Buyers use several names.', 'html' => 'Buyers use 36 names.']) === $swapped, 'replace: a retry changed the body');
$check(str_contains($refused(fn() => bl_content_insert_apply($body, ['replace' => 'skid steers', 'html' => 'loaders'])), 'occurs'), 'replace: a snippet that occurs twice accepted');
$check(str_contains($refused(fn() => bl_content_insert_apply($body, ['replace' => 'not in the body', 'html' => 'a new phrase'])), 'occurs 0 times'), 'replace: a missing snippet accepted');
$check($refused(fn() => bl_content_insert_apply($attr, ['replace' => '500 kg', 'html' => '600 kg'])) !== '', 'replace: a snippet inside an attribute accepted');
$check($refused(fn() => bl_content_insert_apply($body, ['replace' => 'End.', 'at' => 'End.', 'html' => 'x'])) !== '', 'replace: two modes in one item accepted');
$check($refused(fn() => bl_content_insert_apply($body, ['replace' => 'End.', 'html' => 'End.'])) !== '', 'replace: a no-op item accepted');
$check(str_contains($refused(fn() => bl_content_insert_apply('<p>26 tools</p>', ['replace' => '26', 'html' => '126'])), 'twice'), 'replace: HTML holding the snippet accepted (a retry would give 1126)');
$check(bl_content_insert_apply('<p>26 tools</p>', ['replace' => '26 tools', 'html' => '36 tools']) === '<p>36 tools</p>', 'replace: a widened snippet was not swapped');
$check($refused(fn() => bl_content_insert_apply('<p>A very very old loader.</p>', ['replace' => 'very old', 'html' => 'old'])) !== '', 'replace: a swap that recreates the snippet across its edge accepted');
$check($refused(fn() => bl_content_insert_apply('<p>36 tools here; 26 tools there.</p>', ['replace' => '26 tools', 'html' => '36 tools'])) !== '', 'replace: new text that already occurs elsewhere accepted');
$check($refused(fn() => bl_content_insert_apply($body, ['replace' => 'End.', 'html' => '<!-- x --> End.'])) !== '', 'replace: a comment in the HTML accepted');
// "remove": whole elements go, with their block comments; a repeat is refused (nothing to take out), as are partial elements.
$priceBlock = "<!-- wp:paragraph -->\n<p>We do not publish a price list.</p>\n<!-- /wp:paragraph -->";
$removed = bl_content_insert_apply($body, ['remove' => $priceBlock]);
$check(!str_contains($removed, 'price list') && str_contains($removed, "</ul>\n<figure>"), 'remove: block not taken out cleanly: ' . json_encode($removed));
$check(str_contains($refused(fn() => bl_content_insert_apply($removed, ['remove' => $priceBlock])), 'occurs 0 times'), 'remove: a repeat was not refused');
$check(bl_content_insert_apply($body, ['remove' => "<p>End.</p>"]) === substr($body, 0, -strlen("<p>End.</p>")), 'remove: last paragraph not taken out');
$check($refused(fn() => bl_content_insert_apply($body, ['remove' => '<p>We do not publish a price list.</p>' . "\n<!-- /wp:paragraph -->"])) !== '', 'remove: an unopened block comment accepted');
$check($refused(fn() => bl_content_insert_apply($body, ['remove' => '<li>Small-frame skid steers.</li>' . "\n</ul>"])) !== '', 'remove: a closing tag it did not open accepted');
$check($refused(fn() => bl_content_insert_apply($body, ['remove' => '<h2>Sizes</h2>' . "\n<ul>"])) !== '', 'remove: an element left open accepted');
$check($refused(fn() => bl_content_insert_apply($body, ['remove' => 'link">link</a>'])) !== '', 'remove: a snippet starting inside a tag accepted');
$check($refused(fn() => bl_content_insert_apply($body, ['remove' => '<p>End.</p>', 'html' => 'x'])) !== '', 'remove: an item with html accepted');
$check(str_contains(bl_content_insert_apply($body, ['remove' => '<h2>Sizes</h2>']), "</p>\n<ul>"), 'remove: heading not taken out with its line break');
$check(str_contains($refused(fn() => bl_content_insert_apply('<p>Load xxyy here.</p>', ['remove' => 'xy'])), 'recreate'), 'remove: a removal that recreates the snippet accepted');
// A ">" inside block attributes still marks the comment as a block, so half a block is refused and the whole block goes.
$groupOpen = '<!-- wp:group {"metadata":{"name":"Capacity > 500 kg"}} -->';
$grouped = "<p>Intro.</p>\n" . $groupOpen . "\n<div class=\"wp-block-group\"><p>Heavy.</p></div>\n<!-- /wp:group -->\n<p>Outro.</p>";
$check($refused(fn() => bl_content_insert_apply($grouped, ['remove' => $groupOpen])) !== '', 'remove: an opening block comment with ">" in its attributes taken out alone');
$check(bl_content_insert_apply($grouped, ['remove' => $groupOpen . "\n<div class=\"wp-block-group\"><p>Heavy.</p></div>\n<!-- /wp:group -->"]) === "<p>Intro.</p>\n<p>Outro.</p>", 'remove: a block with ">" in its attributes not taken out');

// A snippet given as a whole top-level element is placed after that element.
$check(bl_content_insert_apply($body, ['after' => '<p>End.</p>', 'html' => $para]) === $body . "\n" . $block, 'after: a whole "<p>…</p>" snippet was not placed');

// The inserted HTML may repeat the snippet: a retry is still recognised in both modes, and a real second copy still fails.
$echo = ' More <a href="/news/x/">mini loaders</a> here.';
$first = bl_content_insert_apply($body, ['at' => 'also called mini loaders', 'html' => $echo]);
$check(bl_content_insert_apply($first, ['at' => 'also called mini loaders', 'html' => $echo]) === $first, 'at: retry failed when the HTML repeats the snippet');
$echoPara = '<p>Read about the price list here.</p>';
$firstAfter = bl_content_insert_apply($body, ['after' => 'price list', 'html' => $echoPara]);
$check(bl_content_insert_apply($firstAfter, ['after' => 'price list', 'html' => $echoPara]) === $firstAfter, 'after: retry failed when the HTML repeats the snippet');
$check($refused(fn() => bl_content_insert_apply($firstAfter, ['after' => 'price list', 'html' => '<p>Another price list note.</p>'])) !== '', 'a snippet made ambiguous by an earlier insertion was accepted');

// Block-editor bodies: a top-level paragraph block gets the new paragraph as its own HTML block (retry recognised);
// a paragraph inside a group block is refused for "after" but still takes an "at" sentence.
$blocks = "<!-- wp:paragraph -->\n<p>Top level.</p>\n<!-- /wp:paragraph -->\n<!-- wp:group -->\n<div class=\"wp-block-group\"><!-- wp:paragraph -->\n<p>Inside group.</p>\n<!-- /wp:paragraph --></div>\n<!-- /wp:group -->";
$top = bl_content_insert_apply($blocks, ['after' => 'Top level.', 'html' => '<p>New.</p>']);
$check(str_contains($top, "<!-- /wp:paragraph -->\n<!-- wp:html -->\n<p>New.</p>\n<!-- /wp:html -->\n<!-- wp:group -->"), 'blocks: top-level paragraph not added as an HTML block');
$check(bl_content_insert_apply($top, ['after' => 'Top level.', 'html' => '<p>New.</p>']) === $top, 'blocks: retry inserted again');
$check(str_contains($refused(fn() => bl_content_insert_apply($blocks, ['after' => 'Inside group.', 'html' => '<p>New.</p>'])), 'nested block'), 'blocks: after inside a group accepted');
$check(str_contains(bl_content_insert_apply($blocks, ['at' => 'Inside group.', 'html' => ' More.']), '<p>Inside group. More.</p>'), 'blocks: at inside a group refused');
$check(bl_content_insert_block_depth('<!-- wp:image {"id":1} /--><!-- wp:group --><!-- wp:paragraph --><p>x</p><!-- /wp:paragraph -->') === 1, 'block depth miscounted');

$check(str_contains($refused(fn() => bl_content_insert_apply('<p>Classic.</p>', ['after' => 'Classic.', 'html' => '<!-- wp:paragraph --><p>X.</p><!-- /wp:paragraph -->'])), 'must not contain'), 'block comments in the inserted HTML accepted');

// A snippet running from one paragraph into the next is refused instead of landing inside the matched text.
$check(str_contains($refused(fn() => bl_content_insert_apply("<p>Repeated.</p><p>Unique continuation.</p>", ['after' => 'Repeated.</p><p>Unique', 'html' => '<p>X.</p>'])), 'runs past'), 'a cross-paragraph snippet accepted');
$check(str_contains(bl_content_insert_apply("<ul><li>One.</li><li>Two.</li></ul>", ['after' => 'One.</li><li>Two', 'html' => '<p>X.</p>']), "</ul>\n<p>X.</p>"), 'a snippet across two items of one list was refused');

// Refusals: missing or repeated snippet, a snippet ending inside a tag, a snippet outside any paragraph, bad items.
$check(str_contains($refused(fn() => bl_content_insert_apply($body, ['after' => 'not there', 'html' => $para])), 'occurs 0 times'), 'missing snippet accepted');
$check(str_contains($refused(fn() => bl_content_insert_apply($body . '<p>End.</p>', ['after' => 'End.', 'html' => $para])), 'occurs 2 times'), 'repeated snippet accepted');
$check($refused(fn() => bl_content_insert_apply($body, ['at' => 'Intro with a <a href="/x', 'html' => $link])) !== '', 'snippet ending inside a tag accepted');
$check($refused(fn() => bl_content_insert_apply('Loose text only.', ['after' => 'Loose', 'html' => $para])) !== '', 'snippet outside any element accepted');
$check($refused(fn() => bl_content_insert_apply($body, ['after' => 'End.', 'at' => 'End.', 'html' => $para])) !== '', 'after and at together accepted');
$check($refused(fn() => bl_content_insert_apply($body, ['after' => 'End.'])) !== '', 'missing html accepted');
$check($refused(fn() => bl_content_insert_apply($body, [])) !== '', 'empty request accepted');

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
