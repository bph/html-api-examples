<?php
/**
 * Example 2 — Image lazy-loading, skip the first (likely LCP) image.
 *
 * Scenario:     Take control of which image is eagerly loaded (the first, presumed
 *               above-the-fold), and lazy-load the rest with decoding="async".
 * Teaches:      Maintaining state across the walk — a simple counter converts a
 *               stateless filter into a context-aware one.
 * Hooked into:  the_content, priority 20 (after core's own lazy-loading filter).
 * Blog chapter: 2.
 *
 * @package HtmlApiExamples
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'the_content', 'html_api_examples_image_lazy_load', 20 );

function html_api_examples_image_lazy_load( $content ) {
	if ( '' === trim( (string) $content ) ) {
		return $content;
	}

	$processor = new WP_HTML_Tag_Processor( $content );
	$seen      = 0;

	while ( $processor->next_tag( 'img' ) ) {
		if ( 0 === $seen ) {
			$processor->set_attribute( 'loading', 'eager' );
			$processor->set_attribute( 'fetchpriority', 'high' );
			$processor->remove_attribute( 'decoding' );
		} else {
			$processor->set_attribute( 'loading', 'lazy' );
			$processor->set_attribute( 'decoding', 'async' );
			$processor->remove_attribute( 'fetchpriority' );
		}
		++$seen;
	}

	return $processor->get_updated_html();
}
