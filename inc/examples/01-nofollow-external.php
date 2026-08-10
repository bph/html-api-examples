<?php
/**
 * Example 1 — nofollow on external links.
 *
 * Scenario:     Add rel="nofollow ugc noopener" to <a> tags whose href points
 *               to an external host, for SEO hygiene and tab-nabbing protection.
 * Teaches:      The absolute basics of WP_HTML_Tag_Processor — walk, read one
 *               attribute, write another.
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

	while ( $processor->next_tag( 'a' ) ) {
		$href = $processor->get_attribute( 'href' );
		if ( ! is_string( $href ) || '' === $href ) {
			continue;
		}

		$host = wp_parse_url( $href, PHP_URL_HOST );
		if ( ! $host || $host === $site_host ) {
			continue;
		}

		$processor->set_attribute( 'rel', 'nofollow ugc noopener' );
	}

	return $processor->get_updated_html();
}
