# HTML API Examples

Companion plugin to the tutorial **"Eight ways to use the HTML API in WordPress"** on the WordPress Developer Blog.

Eight self-contained examples that use `WP_HTML_Tag_Processor` and `WP_HTML_Processor` to solve common content-manipulation problems. Each example lives in its own file and is toggled from a settings page built with `@wordpress/dataviews` and `@wordpress/components`.

> **Not for production.** This is teaching code. It skips error handling, capability gating beyond WP defaults, and edge-case options that a shipping plugin would need.

## The eight examples

| # | File | What it teaches |
|---|---|---|
| 1 | `01-nofollow-external.php` | `WP_HTML_Tag_Processor`: walk, read, write attributes |
| 2 | `02-image-lazy-load.php` | Maintaining state across the walk |
| 3 | `03-auto-toc.php` | Multiple tag types; extracting text via bookmarks; slugifying |
| 4 | `04-cdn-rewrite.php` | Compound attributes (`srcset` parsing) |
| 5 | `05-lazy-iframes.php` | Tag Processor can't insert markup → bookmarks + string splicing + JS partner |
| 6 | `06-block-upgrade-cli.php` | The API in a pipeline (block parser + Tag Processor + persistence) |
| 7 | `07-search-previews.php` | Precompute at save-time; multiple extractions in one walk |
| 8 | `08-normalize-rss.php` | Tag + attribute allow-lists; URL-scheme safety |

## Install

Clone the repo into `wp-content/plugins/`, run `npm install && npm run build` to compile the settings page, then activate in wp-admin. Visit **Tools → HTML API Examples** to toggle individual examples on and off.

Requires PHP 7.4+ and WordPress 6.6+.

## License

GPL-2.0-or-later.
