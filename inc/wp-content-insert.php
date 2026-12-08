<?php
declare(strict_types=1);
defined('ABSPATH') || exit;

/**
 * Small edits to a story without sending the whole story back. Adding an internal link to an old article used to mean
 * reading the full body and the full _bl_i18n table through the connector and writing both back (tens of KB each, easy
 * to get wrong). Two write-only REST fields on bl_news (and bl_application for the body) do the same in a few lines:
 *
 * bl_content_insert: one item per request, applied to the stored body (raw HTML).
 *   {"after": snippet, "html": "<p>…</p>"}  adds the HTML after the element that holds the snippet: its paragraph or
 *       heading, or the whole outermost list, table, blockquote, figure or details element when the snippet sits inside
 *       one, and after a block's closing comment when one follows. In a block-editor body the paragraph goes in as its
 *       own HTML block, and a snippet inside a nested block (group, columns) is refused.
 *   {"at": snippet, "html": " Our <a href=…>guide</a> …"}  adds the HTML right after the snippet, inside its paragraph
 *       (an extra sentence at the end of a paragraph). The snippet must not end inside a tag.
 *   {"replace": snippet, "html": text}  swaps the snippet itself for the HTML (a figure or a phrase that went out of date).
 *       Neither end of the snippet may sit inside a tag. When the snippet is gone and the HTML occurs exactly once, the
 *       item counts as already done, so a retry is safe; use a snippet long enough to be unique before and after. HTML
 *       that still contains the snippet is refused, and so is any swap whose result still holds the snippet or holds the
 *       new text more than once, since a retry could not tell it was already applied.
 *   {"remove": snippet}  takes out whole elements, such as a paragraph that repeats the page's own contents list, with
 *       their block comments when the snippet includes them. The snippet must start and end outside a tag, and every tag
 *       and block comment it opens must close inside it, so the body around it stays well formed. A snippet that no
 *       longer occurs is refused rather than taken as done (a mistyped one would otherwise pass silently); nothing changes.
 *   The snippet is matched against the raw body (straight quotes, &amp; as stored) and must occur exactly once. An item
 *   whose HTML is already in place is skipped, so the same request can be sent twice. If the item cannot be placed the
 *   whole request is refused before anything is saved. A request that also sends "content" is refused.
 *
 * bl_i18n_patch: {"es": {"set": {English: translation, …}, "unset": [English, …]}} merges into _bl_i18n instead of
 *   replacing it: "unset" removes entries (a missing one is skipped), then "set" adds or overwrites. Keys are cleaned the
 *   same way the full meta write cleans them. A request that also sends meta._bl_i18n is refused. When a paragraph gets
 *   an extra sentence, unset its old English key and set the new one; when an "after" item adds a paragraph, set its key.
 *
 * Both are saved through the normal post and meta APIs, so KSES, revisions and the meta sanitizer apply as usual.
 */

const BL_CONTENT_INSERT_TYPES = ['bl_news', 'bl_application'];

/** Elements an "after" item goes after as a whole when the snippet sits anywhere inside them. */
const BL_CONTENT_INSERT_CONTAINERS = ['ul', 'ol', 'table', 'blockquote', 'figure', 'details', 'dl'];

/** Elements an "after" item goes after when no container holds the snippet. */
const BL_CONTENT_INSERT_BLOCKS = ['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'pre'];

/**
 * Applies insert items to a body and returns the new body. Throws InvalidArgumentException with a message for the
 * client when an item is malformed or cannot be placed.
 */
function bl_content_insert_apply(string $content, $items): string
{
    if (is_array($items) && $items !== [] && !array_is_list($items)) $items = [$items];
    if (!is_array($items) || $items === []) throw new InvalidArgumentException('bl_content_insert needs an item {"after"|"at"|"replace": snippet, "html": html} or {"remove": snippet}.');
    // One item per request: two insertions can resolve to the same place and land in reverse order, and a retry could
    // then not recognise them. Several links go in as several requests (each a few hundred bytes).
    if (count($items) !== 1) throw new InvalidArgumentException('bl_content_insert takes one item per request; send the others as separate requests.');
    foreach ($items as $n => $item) {
        $label = 'Item ' . ((int) $n + 1) . ': ';
        if (!is_array($item)) throw new InvalidArgumentException($label . 'not an object.');
        $modes = array_values(array_filter(['after', 'at', 'replace', 'remove'], static fn($key) => isset($item[$key])));
        if (count($modes) !== 1) throw new InvalidArgumentException($label . 'send exactly one of "after", "at", "replace" or "remove".');
        $mode = $modes[0];
        $snippet = $item[$mode];
        $html = $item['html'] ?? null;
        if (!is_string($snippet) || trim($snippet) === '') throw new InvalidArgumentException($label . '"' . $mode . '" must be a non-empty string.');
        if ($mode === 'remove') {
            if ($html !== null) throw new InvalidArgumentException($label . '"remove" takes no "html".');
            $content = bl_content_insert_remove($content, $snippet, $label);
            continue;
        }
        if (!is_string($html) || trim($html) === '') throw new InvalidArgumentException($label . '"html" must be a non-empty string.');
        // Block comments in the inserted HTML would change how the body is read (classic or block) between a first try and a
        // retry; the wrapper, when one is needed, is added here.
        if (str_contains($html, '<!--')) throw new InvalidArgumentException($label . '"html" must not contain HTML or block comments; send plain HTML.');
        $count = substr_count($content, $snippet);
        if ($mode === 'replace') {
            $content = bl_content_insert_replace($content, $snippet, $html, $count, $label);
            continue;
        }
        if ($count === 1) {
            $content = bl_content_insert_place($content, $mode, $snippet, $html, $label);
            continue;
        }
        // The inserted HTML may itself repeat the snippet. A retry is recognised when taking that one insertion out leaves a
        // body where the snippet is unique and placing the item again gives back exactly the current body.
        $inserted = $mode === 'at' ? $snippet . $html : "\n" . bl_content_insert_after_html($content, $html);
        if ($count > 1 && substr_count($content, $inserted) === 1) {
            $at = strpos($content, $inserted);
            $without = substr($content, 0, $at) . ($mode === 'at' ? $snippet : '') . substr($content, $at + strlen($inserted));
            if (substr_count($without, $snippet) === 1) {
                try {
                    if (bl_content_insert_place($without, $mode, $snippet, $html, $label) === $content) continue;
                } catch (InvalidArgumentException $ignored) {
                }
            }
        }
        throw new InvalidArgumentException($label . 'the snippet occurs ' . $count . ' times in the stored body; it must occur exactly once (match the raw HTML: straight quotes, &amp;, no text across a tag).');
    }
    return $content;
}

/** Takes out a snippet that occurs once and holds only whole elements (every tag and block comment it opens, it closes). */
function bl_content_insert_remove(string $content, string $snippet, string $label): string
{
    $count = substr_count($content, $snippet);
    if ($count !== 1) throw new InvalidArgumentException($label . 'the snippet occurs ' . $count . ' times in the stored body; it must occur exactly once (match the raw HTML: straight quotes, &amp;, no text across a tag).');
    $start = strpos($content, $snippet);
    $end = $start + strlen($snippet);
    if (bl_content_insert_inside_tag($content, $start) || bl_content_insert_inside_tag($content, $end)) throw new InvalidArgumentException($label . 'the snippet starts or ends inside a tag.');
    if (!bl_content_insert_balanced($snippet)) throw new InvalidArgumentException($label . 'the snippet must hold whole elements: every tag and block comment it opens must close inside it, and it must not close one it did not open.');
    // A removed block leaves the line break before it; drop one so the blocks around it keep their usual spacing.
    if ($end < strlen($content) && $content[$end] === "\n" && ($start === 0 || $content[$start - 1] === "\n")) $end++;
    $result = substr($content, 0, $start) . substr($content, $end);
    // A retry is refused because the snippet is gone, so the removal must not recreate it across its edges (very very old
    // old → very old); otherwise a second request would take out more text.
    if (str_contains($result, $snippet)) throw new InvalidArgumentException($label . 'removing the snippet would recreate it across its edges, so a retry would remove more; send a wider snippet.');
    return $result;
}

/** Whether every element opened in $html closes in it, in order, and nothing closes that was not opened there. */
function bl_content_insert_balanced(string $html): bool
{
    $void = ['area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr'];
    preg_match_all(BL_CONTENT_INSERT_TAG, $html, $tags, PREG_SET_ORDER);
    $stack = [];
    foreach ($tags as $tag) {
        if (!isset($tag[2]) || $tag[2] === '') {
            // A block comment opens or closes a block like a tag; a self-closing one (<!-- wp:x /-->) and other comments do neither.
            if (!preg_match('~^<!--\s*(/?)wp:([a-z0-9/_-]+)(?:\s(?:(?!-->).)*?)?\s*(/?)-->$~is', $tag[0], $block) || $block[3] === '/') continue;
            $name = 'wp:' . strtolower($block[2]);
            if ($block[1] === '/') {
                if (array_pop($stack) !== $name) return false;
            } else {
                $stack[] = $name;
            }
            continue;
        }
        $name = strtolower($tag[2]);
        if ($tag[1] === '/') {
            if (array_pop($stack) !== $name) return false;
        } elseif (($tag[3] ?? '') !== '/' && !in_array($name, $void, true)) {
            $stack[] = $name;
        }
    }
    return $stack === [];
}

/** Swaps a snippet that occurs once for the HTML; a body where only the HTML remains, once, is taken as already done. */
function bl_content_insert_replace(string $content, string $snippet, string $html, int $count, string $label): string
{
    // When the new text still holds the snippet, a retry would find the snippet again and apply the edit twice
    // (26 → 126 → 1126); such an item cannot be told apart from a first try, so it is refused. Widen the snippet.
    if (str_contains($html, $snippet)) throw new InvalidArgumentException($label . '"html" contains the "replace" snippet, so a retry would apply it twice; send a wider snippet.');
    if ($count === 0 && substr_count($content, $html) === 1) return $content;
    if ($count !== 1) throw new InvalidArgumentException($label . 'the snippet occurs ' . $count . ' times in the stored body; it must occur exactly once (match the raw HTML: straight quotes, &amp;, no text across a tag).');
    $start = strpos($content, $snippet);
    $end = $start + strlen($snippet);
    if (bl_content_insert_inside_tag($content, $start) || bl_content_insert_inside_tag($content, $end)) throw new InvalidArgumentException($label . 'the snippet starts or ends inside a tag.');
    $result = substr($content, 0, $start) . $html . substr($content, $end);
    // A retry is recognised by "snippet gone, new text once", so only a result in that state is accepted: the swap must
    // not recreate the snippet across its edges (very very old → very old) or repeat text already in the body.
    if (substr_count($result, $snippet) !== 0 || substr_count($result, $html) !== 1) throw new InvalidArgumentException($label . 'after the swap the snippet would still occur or the new text would occur more than once, so a retry could not be recognised; send a wider snippet or wider new text.');
    return $result;
}

/** Places one item whose snippet occurs once; returns the body unchanged when the item is already in place. */
function bl_content_insert_place(string $content, string $mode, string $snippet, string $html, string $label): string
{
    $start = strpos($content, $snippet);
    $end = $start + strlen($snippet);
    if (bl_content_insert_inside_tag($content, $start) || bl_content_insert_inside_tag($content, $end)) throw new InvalidArgumentException($label . 'the snippet starts or ends inside a tag.');
    if ($mode === 'at') {
        if (substr($content, $end, strlen($html)) === $html) return $content;
        return substr($content, 0, $end) . $html . substr($content, $end);
    }
    $close = bl_content_insert_element_end($content, $start);
    if ($close === null) throw new InvalidArgumentException($label . 'the snippet is not inside a paragraph, heading, list, table, blockquote or figure.');
    if ($end > $close) throw new InvalidArgumentException($label . 'the snippet runs past the end of its paragraph or container; use a snippet inside one element.');
    if (preg_match('/\G\s*<!--\s*\/wp:[^>]*-->/', $content, $comment, 0, $close)) $close += strlen($comment[0]);
    // Inside a Group, Columns or other parent block a bare paragraph would not be one of its inner blocks, and the editor
    // could drop it or mark the parent invalid: refuse, and leave such a story to the editor.
    if (bl_content_insert_block_depth(substr($content, 0, $close)) > 0) throw new InvalidArgumentException($label . 'the snippet is inside a nested block (group, columns…); "after" can only add a paragraph at the top level. Use "at" or the editor.');
    $insertion = bl_content_insert_after_html($content, $html);
    // Already done only when this exact HTML follows this element; the same paragraph elsewhere in the story does not count.
    if (preg_match('/\G\s*/', $content, $space, 0, $close) && substr($content, $close + strlen($space[0]), strlen($insertion)) === $insertion) return $content;
    return substr($content, 0, $close) . "\n" . $insertion . substr($content, $close);
}

/** How many block comments (<!-- wp:name -->) are still open at the end of $html; self-closing ones do not count. */
function bl_content_insert_block_depth(string $html): int
{
    preg_match_all('~<!--\s*(/?)wp:[a-z0-9/_-]+(?:\s(?:(?!-->).)*?)?\s*(/?)-->~is', $html, $comments, PREG_SET_ORDER);
    $depth = 0;
    foreach ($comments as $comment) {
        if ($comment[2] === '/') continue;
        $depth += $comment[1] === '/' ? -1 : 1;
    }
    return max(0, $depth);
}

/** The HTML an "after" item adds: as written in a classic body, wrapped as its own HTML block in a block-editor body. */
function bl_content_insert_after_html(string $content, string $html): string
{
    $html = trim($html);
    return str_contains($content, '<!-- wp:') ? "<!-- wp:html -->\n" . $html . "\n<!-- /wp:html -->" : $html;
}

/** A tag or comment, with quoted attribute values (which may hold ">") kept inside the tag. */
const BL_CONTENT_INSERT_TAG = '~<!--.*?-->|<(/?)([a-zA-Z][a-zA-Z0-9]*)\\b(?:[^"\'>]|"[^"]*"|\'[^\']*\')*?(/?)>~s';

/** Whether a byte offset falls inside a tag or comment (after its "<" and before its closing ">"). */
function bl_content_insert_inside_tag(string $content, int $offset): bool
{
    preg_match_all(BL_CONTENT_INSERT_TAG, $content, $tags, PREG_OFFSET_CAPTURE);
    foreach ($tags[0] as [$text, $start]) {
        if ($start >= $offset) return false;
        if ($offset < $start + strlen($text)) return true;
    }
    return false;
}

/**
 * The offset just past the closing tag of the element an "after" item goes after, for the snippet at $offset: the
 * outermost container holding it, else the innermost paragraph-like block. Null when neither holds it.
 */
function bl_content_insert_element_end(string $content, int $offset): ?int
{
    $tracked = array_merge(BL_CONTENT_INSERT_CONTAINERS, BL_CONTENT_INSERT_BLOCKS);
    preg_match_all(BL_CONTENT_INSERT_TAG, $content, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
    $stack = [];
    $target = null;
    // The target is chosen at the first tag after the snippet's start, so an element that opens exactly at the start (a
    // snippet given as a whole "<p>…</p>") is already on the stack.
    foreach ($tags as $tag) {
        $at = $tag[0][1];
        if ($target === null && $at > $offset) {
            $containers = array_values(array_filter($stack, static fn($open) => in_array($open[0], BL_CONTENT_INSERT_CONTAINERS, true)));
            if ($containers) $target = $containers[0];
            else {
                $blocks = array_values(array_filter($stack, static fn($open) => in_array($open[0], BL_CONTENT_INSERT_BLOCKS, true)));
                if (!$blocks) return null;
                $target = end($blocks);
            }
        }
        if (!isset($tag[2]) || $tag[2][0] === '') continue;
        $name = strtolower($tag[2][0]);
        if (!in_array($name, $tracked, true) || ($tag[3][0] ?? '') === '/') continue;
        if ($tag[1][0] === '') {
            $stack[] = [$name, count($stack)];
            continue;
        }
        // A closing tag pops back to its opener, forgiving unclosed inner elements.
        for ($i = count($stack) - 1; $i >= 0 && $stack[$i][0] !== $name; $i--);
        if ($i < 0) continue;
        if ($target !== null && $i === $target[1] && $stack[$i] === $target) return $at + strlen($tag[0][0]);
        array_splice($stack, $i);
    }
    return null;
}

/**
 * Merges a patch into a story's saved translations and returns the new table (not yet cleaned by the meta sanitizer).
 * Throws InvalidArgumentException when the patch is malformed or names a language the site does not have.
 */
function bl_i18n_patch_apply($saved, $patch, array $languages): array
{
    $saved = is_array($saved) ? $saved : [];
    if (!is_array($patch) || $patch === [] || array_is_list($patch)) throw new InvalidArgumentException('bl_i18n_patch needs {"es": {"set": {…}, "unset": […]}}.');
    $normalize = static fn($text): string => bl_i18n_key(bl_i18n_clean_markup((string) $text));
    foreach ($patch as $lang => $ops) {
        if (!in_array($lang, $languages, true)) throw new InvalidArgumentException('bl_i18n_patch: unknown language "' . $lang . '".');
        if (!is_array($ops) || array_diff(array_keys($ops), ['set', 'unset'])) throw new InvalidArgumentException('bl_i18n_patch.' . $lang . ' takes only "set" and "unset".');
        $table = is_array($saved[$lang] ?? null) ? $saved[$lang] : [];
        $unset = $ops['unset'] ?? [];
        if (!is_array($unset) || !array_is_list($unset)) throw new InvalidArgumentException('bl_i18n_patch.' . $lang . '.unset must be a list of English keys.');
        foreach ($unset as $key) {
            if (!is_string($key)) throw new InvalidArgumentException('bl_i18n_patch.' . $lang . '.unset holds a non-string.');
            $wanted = $normalize($key);
            foreach (array_keys($table) as $existing) if ($existing === $key || $normalize($existing) === $wanted) unset($table[$existing]);
        }
        $set = $ops['set'] ?? [];
        if (!is_array($set) || ($set !== [] && array_is_list($set))) throw new InvalidArgumentException('bl_i18n_patch.' . $lang . '.set must be an object {English: translation}.');
        foreach ($set as $key => $text) {
            if (!is_string($text) || trim($text) === '') throw new InvalidArgumentException('bl_i18n_patch.' . $lang . '.set has an empty translation for "' . $key . '".');
            $table[(string) $key] = $text;
        }
        $saved[$lang] = $table;
    }
    return $saved;
}

if (!function_exists('register_rest_field')) return;

/** Languages other than English, as _bl_i18n stores them. */
function bl_content_insert_languages(): array
{
    return array_values(array_filter(array_keys(BL_I18N_LANGUAGES), static fn($code) => $code !== 'en'));
}

/**
 * The per-story lock (bl_lock_acquire, the options-row lock the content editor uses) for a request that sends either
 * field. It is taken in rest_pre_insert, before core's own wp_update_post() reads the post, and held until the request's
 * callbacks are done, so two connector requests on one story run one after the other: neither can write back a body or
 * table it read before the other's change. Inside, the body and meta are read fresh. Limit: a save that sends neither
 * field (the editor, a whole-body REST write) does not take this lock, WordPress's usual last-save-wins between editors;
 * these fields exist so whole-body writes are no longer needed for small edits.
 */
function bl_content_insert_hold(int $postId = 0): bool
{
    static $held = [];
    if ($postId === 0) {
        foreach ($held as $id => $token) bl_lock_release('story_' . $id, $token);
        $held = [];
        return true;
    }
    if (isset($held[$postId])) return true;
    $token = bl_lock_acquire('story_' . $postId);
    if ($token === '') return false;
    $held[$postId] = $token;
    return true;
}
add_filter('rest_request_after_callbacks', static function ($response) { bl_content_insert_hold(0); return $response; });
add_action('shutdown', static fn() => bl_content_insert_hold(0));

/** Runs one read-modify-write of a story under its lock (already held when the request went through rest_pre_insert). */
function bl_content_insert_locked(int $postId, callable $edit)
{
    if (!bl_content_insert_hold($postId)) return new WP_Error('bl_content_busy', 'Another edit of this story is in progress; try again.', ['status' => 409]);
    return $edit();
}

/** Insert items with their HTML passed through the save filters that apply to this user (KSES), as it will be stored. */
function bl_content_insert_normalize($items)
{
    $one = is_array($items) && $items !== [] && !array_is_list($items);
    $list = $one ? [$items] : $items;
    if (!is_array($list)) return $items;
    foreach ($list as &$item) if (is_array($item) && is_string($item['html'] ?? null)) $item['html'] = wp_unslash(apply_filters('content_save_pre', wp_slash($item['html'])));
    unset($item);
    return $one ? $list[0] : $list;
}

/** Whether a news story's page is drawn from its body; an imported story still drawn from its old sections is not. */
function bl_content_insert_body_owned(int $postId): bool
{
    $post = get_post($postId);
    if (!$post instanceof WP_Post || $post->post_type !== 'bl_news') return true;
    $record = get_post_meta($postId, '_bl_record', true);
    return bl_news_body_managed($post, is_array($record) ? $record : []);
}

add_action('rest_api_init', static function (): void {
    register_rest_field(BL_CONTENT_INSERT_TYPES, 'bl_content_insert', [
        'get_callback' => null,
        // The insertion is applied in rest_pre_insert, to the body core is about to save (bl_content_insert_pre_insert),
        // so it is part of the request's one save; nothing is left to do once that save is done.
        'update_callback' => static fn($value, WP_Post $post) => true,
        'schema' => [
            'description' => '只写：{"after": 原文片段, "html": "<p>…</p>"} 在片段所在段落/标题（或最外层列表、表格、figure）之后加一段；{"at": 原文片段, "html": " 一句话…"} 紧接片段插入（段末加一句）；{"replace": 原文片段, "html": 新文字} 把片段本身换掉（改过时的数字或短语）；{"remove": 原文片段} 删掉整段元素（可连同区块注释），片段里开的标签必须在片段里关。片段按原始 HTML 匹配，全文只能出现一次。每次只发一项；已插入的会跳过。',
            'type' => ['object', 'array'],
            'context' => ['edit'],
        ],
    ]);
    register_rest_field('bl_news', 'bl_i18n_patch', [
        'get_callback' => null,
        'update_callback' => static function ($value, WP_Post $post) {
            return bl_content_insert_locked($post->ID, static function () use ($value, $post) {
                wp_cache_delete($post->ID, 'post_meta');
                try {
                    $merged = bl_i18n_patch_apply(get_post_meta($post->ID, BL_I18N_NEWS_META, true), $value, bl_content_insert_languages());
                } catch (InvalidArgumentException $error) {
                    return new WP_Error('bl_i18n_patch', $error->getMessage(), ['status' => 400]);
                }
                // update_post_meta() unslashes, so slash the whole table: stored entries and new ones keep their backslashes.
                $written = update_post_meta($post->ID, BL_I18N_NEWS_META, wp_slash($merged));
                if ($written === false) {
                    // False also means "unchanged"; only a table that differs from what was asked for is a failure.
                    wp_cache_delete($post->ID, 'post_meta');
                    $expected = sanitize_meta(BL_I18N_NEWS_META, $merged, 'post', 'bl_news');
                    if (get_post_meta($post->ID, BL_I18N_NEWS_META, true) !== $expected) return new WP_Error('bl_i18n_patch_failed', 'The translations could not be saved.', ['status' => 500]);
                }
                return true;
            });
        },
        'schema' => [
            'description' => '只写：{"es": {"set": {英文: 译文}, "unset": [英文…]}} 合并进 _bl_i18n，不整表替换。先删 unset 再写 set。',
            'type' => 'object',
            'context' => ['edit'],
        ],
    ]);
});

/** Refuses a request that sends a field together with the whole value it edits, and checks insertions before any save. */
function bl_content_insert_pre_insert($prepared, WP_REST_Request $request)
{
    if (is_wp_error($prepared)) return $prepared;
    $insert = $request['bl_content_insert'];
    if ($insert !== null) {
        if ($request['content'] !== null) return new WP_Error('bl_content_insert', 'Send either "content" or "bl_content_insert", not both.', ['status' => 400]);
        $id = (int) ($prepared->ID ?? 0);
        if ($id > 0 && !bl_content_insert_body_owned($id)) return new WP_Error('bl_content_insert_unmanaged', 'This story is still drawn from its imported sections, not its body; save the whole body once before inserting into it.', ['status' => 400]);
        if ($id > 0) {
            if (!bl_content_insert_hold($id)) return new WP_Error('bl_content_busy', 'Another edit of this story is in progress; try again.', ['status' => 409]);
            // Core's own update runs next and reads the post: drop any copy loaded before the lock was held.
            clean_post_cache($id);
        }
        // Applied here, under the lock, to the body as stored, and handed to core's own save: the request makes one save, so
        // an item that cannot be placed refuses the whole request before anything (a title sent alongside included) is written.
        try {
            $stored = $id > 0 ? (string) get_post_field('post_content', $id, 'raw') : '';
            $content = bl_content_insert_apply($stored, bl_content_insert_normalize($insert));
        } catch (InvalidArgumentException $error) {
            return new WP_Error('bl_content_insert', $error->getMessage(), ['status' => 400]);
        }
        if ($content !== $stored) {
            $prepared->post_content = $content;
            // The marker keeps the story's body authoritative (inc/wp-news-body.php); only such stories get here.
            if (($prepared->post_type ?? get_post_type($id)) === 'bl_news') $prepared->post_content_filtered = 'bl-body-managed';
        }
    }
    $patch = $request['bl_i18n_patch'];
    if ($patch !== null) {
        $meta = $request['meta'];
        if (is_array($meta) && array_key_exists(BL_I18N_NEWS_META, $meta)) return new WP_Error('bl_i18n_patch', 'Send either meta._bl_i18n or "bl_i18n_patch", not both.', ['status' => 400]);
        $id = (int) ($prepared->ID ?? 0);
        if ($id > 0) {
            if (!bl_content_insert_hold($id)) return new WP_Error('bl_content_busy', 'Another edit of this story is in progress; try again.', ['status' => 409]);
            // Core's own update runs next and merges with the post it reads: drop any copy cached before the lock was held.
            clean_post_cache($id);
        }
        try {
            bl_i18n_patch_apply([], $patch, bl_content_insert_languages());
        } catch (InvalidArgumentException $error) {
            return new WP_Error('bl_i18n_patch', $error->getMessage(), ['status' => 400]);
        }
    }
    return $prepared;
}
foreach (BL_CONTENT_INSERT_TYPES as $bl_insert_type) add_filter('rest_pre_insert_' . $bl_insert_type, 'bl_content_insert_pre_insert', 10, 2);
unset($bl_insert_type);
