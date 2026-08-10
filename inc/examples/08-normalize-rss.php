<?php
/**
 * Example 8 — Normalize inbound RSS / ActivityPub HTML (walk-and-emit sanitizer).
 *
 * Scenario:     When ingesting content from federated sources you cannot trust
 *               the markup. Enforce a tight tag + attribute allow-list, reject
 *               dangerous URL schemes on href/src, and drop disallowed subtrees
 *               (including their contents) entirely.
 * Teaches:      The "walk-and-emit" pattern. Rather than mutating the input in
 *               place, walk it once with WP_HTML_Processor::create_fragment()
 *               and build a new string containing only allowed content. This
 *               is the only reliable way to remove elements — the Tag Processor
 *               cannot delete markup.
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
 * Sanitize untrusted HTML against the allow-list.
 *
 * The important guarantee: disallowed elements (including <script>, <style>,
 * <iframe>, unknown tags) are dropped ENTIRELY — their opening tag, contents,
 * and closing tag are all removed from the output. This is what makes it a
 * real sanitizer rather than an attribute stripper.
 *
 * @param string $html Untrusted HTML.
 * @return string Sanitized HTML.
 */
function html_api_examples_normalize( $html ) {
	if ( '' === trim( (string) $html ) ) {
		return '';
	}

	$allow   = html_api_examples_normalize_allowlist();
	$schemes = html_api_examples_normalize_safe_schemes();

	$processor = WP_HTML_Processor::create_fragment( $html );
	if ( ! $processor ) {
		return '';
	}

	$out = '';

	while ( $processor->next_token() ) {
		// If any ancestor is a disallowed tag, drop this token. Skipped:
		// - 'html' / 'body' — synthetic root wrappers for fragment parses.
		// - anything starting with '#' — pseudo-node markers like '#text'
		//   that appear as the last breadcrumb entry for non-tag tokens.
		$inside_disallowed = false;
		foreach ( $processor->get_breadcrumbs() as $ancestor ) {
			if ( '' === $ancestor || '#' === $ancestor[0] ) {
				continue;
			}
			$ancestor_lc = strtolower( $ancestor );
			if ( 'html' === $ancestor_lc || 'body' === $ancestor_lc ) {
				continue;
			}
			if ( ! isset( $allow[ $ancestor_lc ] ) ) {
				$inside_disallowed = true;
				break;
			}
		}
		if ( $inside_disallowed ) {
			continue;
		}

		$type = $processor->get_token_type();

		if ( '#text' === $type ) {
			$out .= esc_html( $processor->get_modifiable_text() );
			continue;
		}

		if ( '#tag' !== $type ) {
			// Comments, doctype, funky insertion — drop.
			continue;
		}

		$tag = strtolower( (string) $processor->get_tag() );

		// Defensive: on a closer, breadcrumbs may already have popped the
		// element being closed. Filter here so we never emit a closer for a
		// disallowed tag.
		if ( ! isset( $allow[ $tag ] ) ) {
			continue;
		}

		if ( $processor->is_tag_closer() ) {
			$out .= '</' . $tag . '>';
			continue;
		}

		$out .= html_api_examples_normalize_render_opener( $processor, $tag, $allow[ $tag ], $schemes );
	}

	// Final well-formedness pass (WordPress 6.7+). Guarantees closed tags,
	// consistent attribute quoting, and encoded control characters — even
	// though we already emit only well-formed strings, this normalizes any
	// serialization edge cases (attribute quoting, entity handling).
	if ( method_exists( 'WP_HTML_Processor', 'normalize' ) ) {
		$normalized = WP_HTML_Processor::normalize( $out );
		if ( is_string( $normalized ) ) {
			return $normalized;
		}
	}

	return $out;
}

/**
 * Rebuild an allowed element's opening tag with only permitted, safe attributes.
 *
 * @param WP_HTML_Processor  $processor    Processor positioned on the opener.
 * @param string             $tag          Lowercase tag name.
 * @param array<int, string> $permitted    Permitted attribute names for this tag.
 * @param array<int, string> $safe_schemes URL schemes allowed on href/src.
 * @return string
 */
function html_api_examples_normalize_render_opener( $processor, $tag, $permitted, $safe_schemes ) {
	$attrs = '';
	foreach ( $processor->get_attribute_names_with_prefix( '' ) ?? array() as $attr ) {
		$attr_lc = strtolower( $attr );
		if ( ! in_array( $attr_lc, $permitted, true ) ) {
			continue;
		}
		$value = (string) $processor->get_attribute( $attr );
		if ( ( 'href' === $attr_lc || 'src' === $attr_lc )
			&& ! html_api_examples_normalize_is_safe_url( $value, $safe_schemes )
		) {
			continue;
		}
		$attrs .= ' ' . $attr_lc . '="' . esc_attr( $value ) . '"';
	}
	return '<' . $tag . $attrs . '>';
}

function html_api_examples_normalize_is_safe_url( $url, $safe_schemes ) {
	$url = trim( $url );
	if ( '' === $url ) {
		return false;
	}
	if ( 0 === strpos( $url, '//' ) ) {
		return true;
	}
	if ( '/' === $url[0] || '#' === $url[0] || '?' === $url[0] ) {
		return true;
	}
	$scheme = strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) );
	if ( '' === $scheme ) {
		return true;
	}
	return in_array( $scheme, $safe_schemes, true );
}
