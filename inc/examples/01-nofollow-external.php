<?php
/**
 * Example 1 — nofollow on external links.
 *
 * Scenario:     Add rel="nofollow ugc noopener" to <a> tags whose href points
 *               to an external host, for SEO hygiene and tab-nabbing protection.
 *               Preserve any rel tokens the author set intentionally
 *               (e.g. rel="sponsored" stays in place).
 * Teaches:      The "walk, read, write" mantra of WP_HTML_Tag_Processor,
 *               including the read-before-write pattern for attributes that
 *               hold a space-separated token list.
 * Hooked into:  the_content, priority 20.
 * Blog chapter: 1.
 *
 * @package HtmlApiExamples
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'the_content', 'html_api_examples_nofollow_external', 20 );

function html_api_examples_nofollow_external( $content ) {
	if ( '' === trim( (string) $content ) ) {
		return $content;
	}

	$processor = new WP_HTML_Tag_Processor( $content );
	$site_host = wp_parse_url( home_url(), PHP_URL_HOST );
	$add       = array( 'nofollow', 'ugc', 'noopener' );

	while ( $processor->next_tag( 'a' ) ) {
		$href = $processor->get_attribute( 'href' );
		if ( ! is_string( $href ) || '' === $href ) {
			continue;
		}

		$host = wp_parse_url( $href, PHP_URL_HOST );
		if ( ! $host || $host === $site_host ) {
			continue;
		}

		$current  = (string) $processor->get_attribute( 'rel' );
		$existing = preg_split( '/\s+/', strtolower( trim( $current ) ), -1, PREG_SPLIT_NO_EMPTY );

		$merged = $existing;
		foreach ( $add as $token ) {
			if ( ! in_array( $token, $merged, true ) ) {
				$merged[] = $token;
			}
		}

		// Only write if the value actually changed — a no-op set still
		// counts as a mutation in the updated HTML.
		$next = implode( ' ', $merged );
		if ( $next !== $current ) {
			$processor->set_attribute( 'rel', $next );
		}
	}

	return $processor->get_updated_html();
}
