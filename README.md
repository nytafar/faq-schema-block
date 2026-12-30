# FAQ Schema Block

## Description

A variation of WordPress core's Accordion block (`core/accordion`, WordPress 6.9+). Insert "FAQ Schema Accordion" (or
transform an existing accordion): each accordion item's heading is a question and its panel is the answer.

On singular pages that contain it, the plugin outputs one schema.org `FAQPage` JSON-LD script in `<head>`, collected from
every FAQ accordion on the page, also inside a synced pattern. It says what the visitor reads: in the page's language when
Kaupang Languages translates it, and nothing while the page asks for a password. The markup is core's own; the plugin only
adds the marker class `faq-schema-accordion`. The theme styles it, on top of core's accordion stylesheet.

## Installation

1. Upload to `/wp-content/plugins/faq-schema-block/`
2. Activate through WordPress plugins screen
3. Use in any post, page, or WooCommerce product

## Technical Details

### Schema Implementation
One `FAQPage` node per page, with its own `@id` (`<permalink>#faq`) and `url`; each Question has `@id`
`<permalink>#faq-N`. It references no other node: `#webpage` and `#product` exist only when an SEO plugin or Woo's own
markup emits them, so linking to them is left to the site (filter below).

### Filter
`faq_schema_block/schema` (`array $schema, WP_Post $post`) runs before the JSON-LD is printed. Return `null` to print
nothing, e.g. when an SEO plugin (Rank Math's FAQ block) already owns the page's FAQPage; return a changed array to add
links such as `isPartOf` to a WebPage node your site does emit.

```php
add_filter('faq_schema_block/schema', '__return_null'); // an SEO plugin owns FAQPage
```

## Load map

No options, no front-end assets of its own.

| Context | Files | Assets | Autoloaded options |
|---|---|---|---|
| Any guest page | main file (1); `includes/Faq.php` too on a singular post whose content has the FAQ variation or a synced pattern | none; the FAQPage JSON-LD in `<head>` where there is an FAQ | none |
| Post editor (screen base `post`, any post type) | main file | `faq-schema-block-editor` script + style (registers the variation) | none |
| Site editor, widgets, other admin screens | main file | none: the JSON-LD is built from post content only, so the variation isn't offered in templates | none |

No budget file: the default (2 files, no assets) holds on every page type. Check (read-only, exits non-zero on failure):
`gp wp <site> eval-file wp-content/plugins/faq-schema-block/tests/check.php`.

## Releasing

Suite kit: https://github.com/nytafar/kaupang-docs/tree/main/kit. The header `Version:` is the only version source; the
pre-commit hook syncs `FAQ_SCHEMA_BLOCK_VERSION` and regenerates readme.txt (never edit it). Add lines under
`## [Unreleased]` in CHANGELOG.md, then release with `sudo -u myrvann tools/release patch|minor|major [--push]`.

## License
GPL-2.0-or-later
