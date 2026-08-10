<?php
/**
 * Example 3 — Auto-generate heading IDs for a table of contents.
 *
 * Scenario:     Give h2/h3/h4 headings deep-linkable IDs (#getting-started) so a
 *               TOC generator (or a reader sharing an anchor) can target them.
 * Teaches:      Matching multiple tag types with next_tag() queries, extracting
 *               text content between opening and closing tags via
 *               WP_HTML_Processor's tree-aware walk, slugifying with
 *               sanitize_title(), and deduplicating slugs.
 * Hooked into:  the_content, priority 9 (before default TOC generators).
 * Blog chapter: 3.
 *
 * @package HtmlApiExamples
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'the_content', 'html_api_examples_auto_toc', 9 );

function html_api_examples_auto_toc( $content ) {
	if ( '' === trim( (string) $content ) ) {
		return $content;
	}

	// First pass: use WP_HTML_Processor (balanced-tree walk) to collect the plain
	// text of each h2/h3/h4 that has no id yet, keyed by a stable index.
	$headings = html_api_examples_collect_heading_texts( $content );
	if ( empty( $headings ) ) {
		return $content;
	}

	// Second pass: use WP_HTML_Tag_Processor to assign ids to those same headings
	// in document order.
	$processor  = new WP_HTML_Tag_Processor( $content );
	$seen_slugs = array();
	$index      = 0;

	while ( $processor->next_tag() ) {
		$tag = strtolower( (string) $processor->get_tag() );
		if ( ! in_array( $tag, array( 'h2', 'h3', 'h4' ), true ) ) {
			continue;
		}
		if ( $processor->is_tag_closer() ) {
			continue;
		}
		if ( $processor->get_attribute( 'id' ) ) {
			continue;
		}
		if ( ! isset( $headings[ $index ] ) ) {
			++$index;
			continue;
		}

		$slug = sanitize_title( $headings[ $index ] );
		++$index;

		if ( '' === $slug ) {
			continue;
		}

		if ( isset( $seen_slugs[ $slug ] ) ) {
			++$seen_slugs[ $slug ];
			$slug = $slug . '-' . $seen_slugs[ $slug ];
		} else {
			$seen_slugs[ $slug ] = 1;
		}

		$processor->set_attribute( 'id', $slug );
	}

	return $processor->get_updated_html();
}

/**
 * Walk the content with WP_HTML_Processor and return an ordered array of the
 * plain-text content of every h2/h3/h4 that has no id attribute.
 *
 * @param string $content HTML.
 * @return array<int, string>
 */
function html_api_examples_collect_heading_texts( $content ) {
	$processor = WP_HTML_Processor::create_fragment( $content );
	if ( ! $processor ) {
		return array();
	}

	$headings = array();

	while ( $processor->next_token() ) {
		if ( '#tag' !== $processor->get_token_type() ) {
			continue;
		}
		$tag = strtolower( (string) $processor->get_tag() );
		if ( ! in_array( $tag, array( 'H2', 'H3', 'H4' ), true )
			&& ! in_array( $tag, array( 'h2', 'h3', 'h4' ), true )
		) {
			continue;
		}
		if ( $processor->is_tag_closer() ) {
			continue;
		}
		if ( $processor->get_attribute( 'id' ) ) {
			// Preserve positional index by pushing an empty marker.
			$headings[] = '';
			continue;
		}

		$text = '';
		$depth_at_open = $processor->get_current_depth();
		while ( $processor->next_token() ) {
			$type = $processor->get_token_type();
			if ( '#text' === $type ) {
				$text .= $processor->get_modifiable_text();
			}
			if ( '#tag' === $type
				&& $processor->is_tag_closer()
				&& strtolower( (string) $processor->get_tag() ) === $tag
				&& $processor->get_current_depth() === $depth_at_open - 1
			) {
				break;
			}
		}

		$text       = preg_replace( '/\s+/', ' ', $text );
		$headings[] = trim( (string) $text );
	}

	return $headings;
}
