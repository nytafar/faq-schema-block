<?php
/**
 * Plugin Name: FAQ Schema Block
 * Plugin URI: https://github.com/nytafar/faq-schema-block
 * Description: A core/accordion block variation that outputs its questions and answers as schema.org FAQPage JSON-LD.
 * Version: 1.2.0
 * Author: Lasse Jellum
 * Author URI: https://jellum.net
 * Text Domain: faq-schema-block
 * Requires at least: 6.9
 * Requires PHP: 8.5
 * License: GPL-2.0-or-later
 *
 * @package FAQ_Schema_Block
 */

declare(strict_types=1);

namespace Kaupang\FaqSchemaBlock;

defined('ABSPATH') || exit;

define('FAQ_SCHEMA_BLOCK_VERSION', '1.2.0');

/** The JSON-LD, in <head> of a single page whose content may hold an FAQ. Every other page loads this file alone. */
\add_action('wp_head', static function (): void {
    $post = \is_singular() ? \get_post() : null;
    if ($post instanceof \WP_Post && \preg_match('~faq-schema-accordion|<!-- wp:block ~', $post->post_content) === 1) {
        require_once __DIR__ . '/includes/Faq.php';
        echo Faq::script($post); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON, encoded for a script tag
    }
}, 100);

/** The variation of core's accordion, in post editors only: the JSON-LD is made from post content, not from templates or widgets. */
\add_action('enqueue_block_editor_assets', static function (): void {
    if (!\function_exists('get_current_screen') || \get_current_screen()?->base !== 'post') {
        return;
    }
    \wp_enqueue_script('faq-schema-block-editor', \plugins_url('block/src/index.js', __FILE__), ['wp-blocks', 'wp-dom-ready', 'wp-i18n'], FAQ_SCHEMA_BLOCK_VERSION, true);
    \wp_set_script_translations('faq-schema-block-editor', 'faq-schema-block');
    \wp_enqueue_style('faq-schema-block-editor', \plugins_url('block/css/editor.css', __FILE__), [], FAQ_SCHEMA_BLOCK_VERSION);
});
