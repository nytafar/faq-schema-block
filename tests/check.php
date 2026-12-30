<?php
/**
 * Runnable check: what the FAQPage JSON-LD of a page says, when there is none, and where the editor's files load.
 *
 *   sudo -u <siteuser> wp --path=<docroot> eval-file wp-content/plugins/faq-schema-block/tests/check.php
 *
 * Exits non-zero on failure. Fake posts in memory; writes nothing.
 */
declare(strict_types=1);

PHP_SAPI === 'cli' || exit;

use Kaupang\FaqSchemaBlock\Faq;

require_once dirname(__DIR__) . '/includes/Faq.php';

$GLOBALS['faq_fail'] = 0;
$check = static function (string $name, bool $ok, mixed $detail = ''): void {
    $GLOBALS['faq_fail'] += $ok ? 0 : 1;
    echo ($ok ? '  ok   ' : '  FAIL ') . $name . ($ok || $detail === '' ? '' : ' -- ' . wp_json_encode($detail, JSON_UNESCAPED_UNICODE)) . "\n";
};
$item = static fn(string $heading, string $panel): string => '<!-- wp:accordion-item --><div class="wp-block-accordion-item">' . $heading
    . '<!-- wp:accordion-panel --><div class="wp-block-accordion-panel">' . $panel . '</div><!-- /wp:accordion-panel --></div><!-- /wp:accordion-item -->';
$heading = static fn(string $title): string => '<!-- wp:accordion-heading --><h3 class="wp-block-accordion-heading"><button type="button" class="wp-block-accordion-heading__toggle">'
    . '<span class="wp-block-accordion-heading__toggle-title">' . $title . '</span><span class="wp-block-accordion-heading__toggle-icon" aria-hidden="true">+</span></button></h3><!-- /wp:accordion-heading -->';
$p    = static fn(string $text): string => '<!-- wp:paragraph --><p>' . $text . '</p><!-- /wp:paragraph -->';
$faq  = static fn(string $items, string $class = 'faq-schema-accordion'): string => '<!-- wp:accordion {"className":"' . $class . '"} --><div class="wp-block-accordion ' . $class . '">' . $items . '</div><!-- /wp:accordion -->';
$page = static fn(string $content, array $more = []): WP_Post => new WP_Post((object) ($more + ['ID' => 0, 'post_type' => 'page', 'post_status' => 'publish', 'post_password' => '', 'post_content' => $content, 'filter' => 'raw']));
$pairs = static fn(string $content): array => Faq::pairs(parse_blocks($content));

echo "questions and answers\n";
$check('a question is its title without the icon, tags or line breaks, whatever is marked up in it', ($r = $pairs($faq($item($heading("Hva er <strong>ekte <em>kakao</em></strong>\n &amp; <span>hvorfor</span>?"), $p('Svar')))))
    === [['Hva er ekte kakao & hvorfor?', 'Svar']], $r);
$check('a title kept in the block\'s attributes counts too', $pairs($faq($item('<!-- wp:accordion-heading {"title":"Q?"} /-->', $p('A')))) === [['Q?', 'A']]);
$check('two paragraphs do not run into each other', ($r = $pairs($faq($item($heading('Q'), $p('En.') . $p('To.')))))[0][1] === 'En. To.', $r);
$check('an item without an answer is left out', $pairs($faq($item($heading('Q'), '') . $item($heading('Q2'), $p('A2')))) === [['Q2', 'A2']]);
$check('inside a group, and two on a page in order', array_column($pairs('<!-- wp:group --><div class="wp-block-group">' . $faq($item($heading('1'), $p('a'))) . '</div><!-- /wp:group -->' . $faq($item($heading('2'), $p('b')))), 0) === ['1', '2']);
$check('another accordion is no FAQ', $pairs($faq($item($heading('Q'), $p('A')), 'my-faq-schema-accordion-look')) === []);
$pattern = $page($faq($item($heading('Mønster?'), $p('Ja'))) . '<!-- wp:block {"ref":987654321} /-->', ['ID' => 987654321, 'post_type' => 'wp_block']);
wp_cache_set(987654321, $pattern, 'posts');
$check('inside a synced pattern, also one that holds itself', ($r = $pairs('<!-- wp:block {"ref":987654321} /-->')) === [['Mønster?', 'Ja']], $r);
wp_cache_delete(987654321, 'posts');

echo "the page\n";
$content = $faq($item($heading('Q?'), $p('&lt;/script&gt;&lt;script&gt;alert(1)&lt;/script&gt; &amp; &lt;!-- x')));
$printed = static function (?WP_Post $on, bool $singular = true): string {
    global $post, $wp_query;
    [$had, $was] = [$post, $wp_query->is_singular];
    $post = $on;
    $wp_query->is_singular = $singular;
    ob_start();
    foreach ($GLOBALS['wp_filter']['wp_head']->callbacks[100] ?? [] as $cb) {
        if ($cb['function'] instanceof Closure && str_contains((string) (new ReflectionFunction($cb['function']))->getFileName(), 'faq-schema-block')) {
            $cb['function']();
        }
    }
    [$post, $wp_query->is_singular] = [$had, $was];
    return (string) ob_get_clean();
};
$out  = $printed($page($content));
$body = preg_match('#^<script type="application/ld\+json"[^>]*>(.*)</script>\s*$#s', $out, $m) ? $m[1] : '';
$data = json_decode($body, true);
$check('one FAQPage script, and an answer can neither close it nor open a comment', $body !== '' && stripos($body, '</script') === false && !str_contains($body, '<!--'), $out);
$check('... and says what was written', ($data['mainEntity'][0]['acceptedAnswer']['text'] ?? '') === '</script><script>alert(1)</script> & <!-- x', $data);
$check('it names no node that nobody prints, and has its own url', isset($data['url']) && !isset($data['mainEntity'][0]['isPartOf']) && !isset($data['mainEntity'][0]['mainEntityOfPage']));
$check('nothing without an FAQ, and nothing on a list of posts', $printed($page($p('Hei'))) === '' && $printed($page($content), false) === '' && $printed(null) === '');
$check('nothing while the page asks for a password', $printed($page($content, ['post_password' => 'hemmelig'])) === '');
$english = static fn(string $text, WP_Post $post, string $field): string => $field === 'content' ? str_replace('Q?', 'In English?', $text) : $text;
add_filter('kaupang/languages/text', $english, 10, 3);
$check('a translated page says its FAQ in its own language', str_contains($printed($page($content)), '"name":"In English?"'));
remove_filter('kaupang/languages/text', $english);
$seen = null;
$null = static function (mixed $schema, WP_Post $post) use (&$seen): null { $seen = $post; return null; };
add_filter('faq_schema_block/schema', $null, 10, 2);
$check('faq_schema_block/schema: null prints nothing, and it gets the post', $printed($page($content)) === '' && $seen instanceof WP_Post);
remove_filter('faq_schema_block/schema', $null);
$edit = static fn(array $schema): array => $schema + ['inLanguage' => 'nb-NO'];
add_filter('faq_schema_block/schema', $edit);
$check('... and what it changes is printed', str_contains($printed($page($content)), '"inLanguage":"nb-NO"'));
remove_filter('faq_schema_block/schema', $edit);

echo "the editor\n";
require_once ABSPATH . 'wp-admin/includes/class-wp-screen.php';
require_once ABSPATH . 'wp-admin/includes/screen.php';
$queued = static function (string $screen): bool {
    set_current_screen($screen);
    foreach ($GLOBALS['wp_filter']['enqueue_block_editor_assets']->callbacks ?? [] as $cbs) {
        foreach ($cbs as $cb) {
            if ($cb['function'] instanceof Closure && str_contains((string) (new ReflectionFunction($cb['function']))->getFileName(), 'faq-schema-block')) {
                $cb['function']();
            }
        }
    }
    return in_array('faq-schema-block-editor', wp_scripts()->queue, true) || in_array('faq-schema-block-editor', wp_styles()->queue, true);
};
$check('its files are not in the site editor, among the widgets or on the dashboard', array_filter(['site-editor', 'widgets', 'index'], $queued) === []);
$check('... but where a page is edited', $queued('page'));

echo "what loads\n";
if (class_exists('WP_CLI') && is_array(WP_CLI::get_runner()->find_command_to_run(['kaupang-assets', 'audit']))) {
    $audit = WP_CLI::runcommand('kaupang-assets audit --plugins=faq-schema-block --budget', ['return' => 'all', 'exit_error' => false]);
    $check('kaupang-assets audit --plugins=faq-schema-block --budget exits 0', $audit->return_code === 0 && $audit->stdout !== '', $audit->stdout . trim($audit->stderr));
} else {
    echo "  skip the budget: `wp kaupang-assets audit` is not here\n";
}

echo $GLOBALS['faq_fail'] === 0 ? "all passed\n" : "{$GLOBALS['faq_fail']} failed\n";
exit($GLOBALS['faq_fail'] === 0 ? 0 : 1);
