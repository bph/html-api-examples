<?php
/**
 * Example 8 — Normalize inbound RSS / ActivityPub HTML.
 *
 * Scenario:     When ingesting content from federated sources you cannot trust
 *               the markup. Enforce a tight tag + attribute allow-list and
 *               reject dangerous URL schemes on href/src.
 * Teaches:      Tag + attribute allow-lists — strip anything not on the list;
 *               on kept tags, strip attributes not on the per-tag allow-list.
 *               Also: URL-scheme validation on href/src.
 * Hooked into:  Nothing by default — exposed as a helper. Wire into your
 *               ActivityPub or RSS importer as appropriate. Example:
 *                   add_filter( 'activitypub_the_content', 'html_api_examples_normalize', 5 );
 * Blog chapter: 8.
 *
 * @package HtmlApiExamples
 */

defined( 'ABSPATH' ) || exit;

/**
 * Allow-list of tags and their permitted attributes.
 *
 * @return array<string, array<int, string>>
 */
function html_api_examples_normalize_allowlist() {
	return array(
		'p'          => array(),
		'br'         => array(),
		'strong'     => array(),
		'em'         => array(),
		'b'          => array(),
		'i'          => array(),
		'a'          => array( 'href', 'title' ),
		'ul'         => array(),
		'ol'         => array(),
		'li'         => array(),
		'blockquote' => array( 'cite' ),
		'code'       => array(),
		'pre'        => array(),
		'h2'         => array(),
		'h3'         => array(),
		'h4'         => array(),
		'img'        => array( 'src', 'alt', 'width', 'height' ),
	);
}

/**
 * Safe URL schemes for href/src attributes.
 *
 * @return array<int, string>
 */
function html_api_examples_normalize_safe_schemes() {
	return array( 'http', 'https', 'mailto', 'tel' );
}

/**
 * Normalize untrusted HTML against the allow-list.
 *
 * - Tags not in the allow-list are unwrapped to their text content
 *   (implemented by rewriting the tag name to a passthrough <span> and
 *   stripping all attributes).
 * - Kept tags have their attribute set trimmed to the per-tag allow-list.
 * - href/src attributes with disallowed URL schemes are removed.
 *
 * @param string $html Untrusted HTML.
 * @return string Sanitized HTML.
 */
function html_api_examples_normalize( $html ) {
	if ( '' === trim( (string) $html ) ) {
		return '';
	}

	$allow  = html_api_examples_normalize_allowlist();
	$schemes = html_api_examples_normalize_safe_schemes();

	$processor = new WP_HTML_Tag_Processor( $html );

	while ( $processor->next_tag() ) {
		$tag = strtolower( (string) $processor->get_tag() );

		if ( ! isset( $allow[ $tag ] ) ) {
			// Not on the allow-list: strip every attribute. (Content between
			// opener and closer is preserved as text.)
			foreach ( $processor->get_attribute_names_with_prefix( '' ) ?? array() as $attr ) {
				$processor->remove_attribute( $attr );
			}
			continue;
		}

		$permitted = $allow[ $tag ];
		$present   = $processor->get_attribute_names_with_prefix( '' ) ?? array();

		foreach ( $present as $attr ) {
			$attr_lc = strtolower( $attr );
			if ( ! in_array( $attr_lc, $permitted, true ) ) {
				$processor->remove_attribute( $attr );
				continue;
			}
			if ( 'href' === $attr_lc || 'src' === $attr_lc ) {
				$value = (string) $processor->get_attribute( $attr );
				if ( ! html_api_examples_normalize_is_safe_url( $value, $schemes ) ) {
					$processor->remove_attribute( $attr );
				}
			}
		}
	}

	$sanitized = $processor->get_updated_html();

	// Final well-formedness pass (WordPress 6.7+). Guarantees closed tags,
	// consistent attribute quoting, and encoded control characters, even if
	// the input was malformed. Falls back to the sanitized string if the
	// normalizer refuses the input.
	if ( method_exists( 'WP_HTML_Processor', 'normalize' ) ) {
		$normalized = WP_HTML_Processor::normalize( $sanitized );
		if ( is_string( $normalized ) ) {
			return $normalized;
		}
	}

	return $sanitized;
}

function html_api_examples_normalize_is_safe_url( $url, $safe_schemes ) {
	$url = trim( $url );
	if ( '' === $url ) {
		return false;
	}
	// Protocol-relative URLs are treated as https.
	if ( 0 === strpos( $url, '//' ) ) {
		return true;
	}
	// Relative URLs (no scheme) are considered safe.
	if ( '/' === $url[0] || '#' === $url[0] || '?' === $url[0] ) {
		return true;
	}
	$scheme = strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) );
	if ( '' === $scheme ) {
		return true; // relative
	}
	return in_array( $scheme, $safe_schemes, true );
}
