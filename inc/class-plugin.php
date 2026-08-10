<?php
/**
 * Plugin bootstrap: loads each enabled example file.
 *
 * @package HtmlApiExamples
 */

namespace HtmlApiExamples;

defined( 'ABSPATH' ) || exit;

class Plugin {

	/**
	 * The eight examples in chapter order.
	 *
	 * Each entry: slug, filename, human label, one-line description, blog chapter number.
	 *
	 * @return array<int, array<string, string|int>>
	 */
	public static function examples() {
		return array(
			array(
				'slug'        => 'nofollow-external',
				'file'        => '01-nofollow-external.php',
				'label'       => 'nofollow on external links',
				'description' => 'Adds rel="nofollow ugc noopener" to links whose host differs from home_url().',
				'chapter'     => 1,
			),
			array(
				'slug'        => 'image-lazy-load',
				'file'        => '02-image-lazy-load.php',
				'label'       => 'Image lazy-loading (skip LCP)',
				'description' => 'Eager-loads the first content image, lazy-loads the rest.',
				'chapter'     => 2,
			),
			array(
				'slug'        => 'auto-toc',
				'file'        => '03-auto-toc.php',
				'label'       => 'Auto TOC heading IDs',
				'description' => 'Generates deep-linkable IDs for h2/h3/h4 headings without existing anchors.',
				'chapter'     => 3,
			),
			array(
				'slug'        => 'cdn-rewrite',
				'file'        => '04-cdn-rewrite.php',
				'label'       => 'CDN URL rewrite',
				'description' => 'Rewrites image src/srcset/poster URLs to a CDN host. Inert until a CDN URL is set.',
				'chapter'     => 4,
			),
			array(
				'slug'        => 'lazy-iframes',
				'file'        => '05-lazy-iframes.php',
				'label'       => 'Click-to-load YouTube embeds',
				'description' => 'Replaces YouTube iframes with a thumbnail + button that loads the embed on click.',
				'chapter'     => 5,
			),
			array(
				'slug'        => 'block-upgrade-cli',
				'file'        => '06-block-upgrade-cli.php',
				'label'       => 'Block upgrade WP-CLI command',
				'description' => 'Registers wp html-api upgrade-blocks: rewrites attributes in stored blocks with --dry-run support.',
				'chapter'     => 6,
			),
			array(
				'slug'        => 'search-previews',
				'file'        => '07-search-previews.php',
				'label'       => 'Rich search-result previews',
				'description' => 'Precomputes first-image + first-heading + 40-word preview at save_post; stored in post meta.',
				'chapter'     => 7,
			),
			array(
				'slug'        => 'normalize-rss',
				'file'        => '08-normalize-rss.php',
				'label'       => 'Normalize inbound RSS/ActivityPub HTML',
				'description' => 'Enforces a tag + attribute allow-list on untrusted markup; rejects javascript:/data: URLs.',
				'chapter'     => 8,
			),
		);
	}

	/**
	 * Get enabled example slugs (option payload is a map of slug => bool).
	 *
	 * @return array<string, bool>
	 */
	public static function enabled_map() {
		$stored = get_option( HTML_API_EXAMPLES_OPTION, array() );
		return is_array( $stored ) ? $stored : array();
	}

	/**
	 * Load enabled example files.
	 */
	public static function boot() {
		$enabled = self::enabled_map();

		foreach ( self::examples() as $example ) {
			if ( ! empty( $enabled[ $example['slug'] ] ) ) {
				$path = HTML_API_EXAMPLES_DIR . 'inc/examples/' . $example['file'];
				if ( file_exists( $path ) ) {
					require_once $path;
				}
			}
		}

		Settings::boot();
	}
}
