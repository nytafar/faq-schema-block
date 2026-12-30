<?php
declare(strict_types=1);

namespace Kaupang\FaqSchemaBlock;

defined('ABSPATH') || exit;

/**
 * The questions and answers of a page as its visitor reads them, and the schema.org FAQPage made from them. An FAQ is a
 * core/accordion with the marker class: each item's heading is a question, its panel the answer.
 */
final class Faq {

    public const string MARK = 'faq-schema-accordion';

    /** The page's JSON-LD script; '' when it has no FAQ the visitor may read. */
    public static function script(\WP_Post $post): string {
        $pairs = self::of($post);
        if ($pairs === []) {
            return '';
        }
        $url = (string) \get_permalink($post);
        // No isPartOf or mainEntityOfPage: #webpage and #product exist only when an SEO plugin or WooCommerce prints them.
        // A site that has them adds the links in the filter.
        $schema = [
            '@context'   => 'https://schema.org',
            '@type'      => 'FAQPage',
            '@id'        => $url . '#faq',
            'url'        => $url,
            'mainEntity' => array_map(static fn(array $pair, int $i): array => [
                '@type'          => 'Question',
                '@id'            => $url . '#faq-' . ($i + 1),
                'name'           => $pair[0],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $pair[1]],
            ], $pairs, array_keys($pairs)),
        ];

        /**
         * The FAQPage before it is printed. Return null (or anything but an array) to print nothing, e.g. when an SEO plugin
         * already owns the page's FAQPage.
         *
         * @param array|null $schema FAQPage node.
         * @param \WP_Post   $post   The post being viewed.
         */
        $schema = \apply_filters('faq_schema_block/schema', $schema, $post);
        if (!is_array($schema) || empty($schema['mainEntity'])) {
            return '';
        }
        return '<script type="application/ld+json" id="faq-schema-block-json-ld">'
            . \wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . "</script>\n";
    }

    /** @return list<array{string, string}> what the visitor may read, in their language; nothing while a password is asked for */
    public static function of(\WP_Post $post): array {
        if (\post_password_required($post)) {
            return [];
        }
        // kaupang-languages answers with the page's own text; without it the filter gives the content back.
        return self::pairs(\parse_blocks((string) \apply_filters('kaupang/languages/text', $post->post_content, $post, 'content')));
    }

    /**
     * Question and answer of every item in every marked accordion, also inside groups and synced patterns.
     *
     * @param array<int,array<string,mixed>> $blocks parse_blocks()
     * @param list<int> $within the patterns these blocks stand in, so one that holds itself ends
     * @return list<array{string, string}>
     */
    public static function pairs(array $blocks, array $within = []): array {
        $pairs = [];
        foreach ($blocks as $block) {
            $inner = $block['innerBlocks'] ?? [];
            if ($block['blockName'] === 'core/accordion' && self::marked($block)) {
                foreach ($inner as $item) {
                    $question = self::question(self::child($item, 'core/accordion-heading'));
                    $answer   = self::answer(self::child($item, 'core/accordion-panel'));
                    if ($question !== '' && $answer !== '') {
                        $pairs[] = [$question, $answer];
                    }
                }
                continue;
            }
            $ref = $block['blockName'] === 'core/block' ? (int) ($block['attrs']['ref'] ?? 0) : 0;
            if ($ref > 0 && !in_array($ref, $within, true)) {
                $pattern = \get_post($ref);
                $open    = $pattern instanceof \WP_Post && $pattern->post_type === 'wp_block' && $pattern->post_status === 'publish' && $pattern->post_password === '';
                array_push($pairs, ...self::pairs($open ? \parse_blocks($pattern->post_content) : [], [...$within, $ref]));
            }
            array_push($pairs, ...self::pairs($inner, $within));
        }
        return $pairs;
    }

    /** The marker is in the block's attributes, or only in its markup when the block was written by hand. */
    private static function marked(array $block): bool {
        if (in_array(self::MARK, preg_split('/\s+/', (string) ($block['attrs']['className'] ?? '')) ?: [], true)) {
            return true;
        }
        $html = new \WP_HTML_Tag_Processor((string) ($block['innerHTML'] ?? ''));
        return $html->next_tag() && $html->has_class(self::MARK) === true;
    }

    private static function child(array $block, string $name): ?array {
        return array_find($block['innerBlocks'] ?? [], static fn(array $b): bool => $b['blockName'] === $name);
    }

    /** The heading's title; its open/close icon is no part of the question. */
    private static function question(?array $heading): string {
        $title = (string) ($heading['attrs']['title'] ?? '');
        if ($heading === null || $title !== '') {
            return self::text($title);
        }
        $html = (string) $heading['innerHTML'];
        $dom  = \WP_HTML_Processor::create_fragment($html);
        if ($dom === null || !$dom->next_tag(['class_name' => 'wp-block-accordion-heading__toggle-title'])) {
            return self::text($html);
        }
        $depth = $dom->get_current_depth();
        while ($dom->next_token() && $dom->get_current_depth() >= $depth) {
            $title .= $dom->get_token_name() === '#text' ? $dom->get_modifiable_text() : '';
        }
        return self::spaced($title);
    }

    /** The panel as it is drawn. */
    private static function answer(?array $panel): string {
        $inner = $panel['innerBlocks'] ?? [];
        return self::text($inner === [] ? (string) ($panel['innerHTML'] ?? '') : implode("\n", array_map(\render_block(...), $inner)));
    }

    private static function text(string $html): string {
        return self::spaced(html_entity_decode(\wp_strip_all_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private static function spaced(string $text): string {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
