# Changelog

All notable changes to this plugin are documented here. Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versions follow [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Changed
- Requires PHP 8.5.
- The inside is one namespaced class, `Kaupang\FaqSchemaBlock\Faq`, loaded only where a page may have an FAQ.

### Fixed
- A password-protected page no longer shows its answers in the source.
- A translated page gives its FAQ in its own language.
- An FAQ inside a synced pattern is found, and two paragraphs in an answer no longer run into each other.

### Removed
- The attempt to take away core's accordion stylesheet. It never worked, and the page looks as it did.

## [1.2.0] - 2026-12-18

### Added
- Filter `faq_schema_block/schema` (`$schema, $post`): return null to suppress the FAQPage JSON-LD when an SEO plugin owns it, or edit it. Checked in `tests/check.php` (#1).

### Fixed
- Questions no longer point `isPartOf`/`mainEntityOfPage` at `#webpage`/`#product` nodes that nothing on the page emits (validator errors on product pages, where `#product` is a ProductGroup). The FAQPage carries its own `@id` and `url` instead (#1).

## [1.1.1] - 2026-11-19

### Security
- check.php runs the load budget audit.
- FAQPage JSON-LD is encoded with `JSON_HEX_TAG | JSON_HEX_AMP`, so answer text containing `</script>` (e.g. typed as `&lt;/script&gt;`) can no longer close the script tag (stored XSS). Regression check: `tests/check.php` (`wp eval-file`).

### Changed
- Editor assets load only in post editors (screen base `post`), no longer in the site editor or widgets screen, where FAQ content would produce no JSON-LD. `tests/check.php` now also proves JSON-LD only on singular posts with the variation and the editor gate. README `## Load map`.
- Adopted suite kit v2: `FAQ_SCHEMA_BLOCK_VERSION` constant synced from the header, generated readme.txt, `tools/release`; standard header (GitHub Plugin URI, License GPL-2.0-or-later, Requires at least 6.9, Requires PHP 7.2) and a Description of what the plugin is now.

## [1.1.0] - 2026-05-21

### Changed
- Rewritten as a `core/accordion` block variation ("FAQ Schema Accordion", marker class `faq-schema-accordion`) instead of a custom block; FAQPage JSON-LD is built from its accordion items. Requires WordPress 6.9.
- Core's accordion stylesheet is dequeued on pages with the FAQ variation (the theme styles it); other accordions keep it.

### Removed
- The custom block's webpack build and npm package files.

## [1.0.1] - 2025-06-02

### Added
- Smart schema detection for WooCommerce products, with product schema relationships.

### Changed
- Improved accordion animation performance.
- Removed unnecessary styling.

### Fixed
- Schema is output in the head.

## [1.0.0] - 2025-06-02

### Added
- Initial release.
