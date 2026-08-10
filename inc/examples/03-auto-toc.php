<?php
/**
 * Example 3 — Auto-generate heading IDs for a table of contents.
 *
 * Scenario:     Give h2/h3/h4 headings deep-linkable IDs (#getting-started) so a
 *               TOC generator (or a reader sharing an anchor) can target them.
 * Teaches:      Matching multiple tag types with next_token(), reading text
 *               content between opener and closer via #text tokens,
 *               slugifying with sanitize_title(), and mutating the same tag we
 *               just extracted text from — all in a single pass with
 *               WP_HTML_Processor.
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

	$processor = WP_HTML_Processor::create_fragment( $content );
	if ( ! $processor ) {
		return $content;
	}

	$seen_slugs      = array();
	$capturing       = null; // Name of the tag we're currently capturing text inside, or null.
	$capturing_depth = 0;
	$text_buffer     = '';
	$bookmark        = 'hae_toc_open';

	while ( $processor->next_token() ) {
		$type = $processor->get_token_type();

		if ( '#text' === $type && null !== $capturing ) {
			$text_buffer .= $processor->get_modifiable_text();
			continue;
		}

		if ( '#tag' !== $type ) {
			continue;
		}

		$tag = strtolower( (string) $processor->get_tag() );
		if ( ! in_array( $tag, array( 'h2', 'h3', 'h4' ), true ) ) {
			continue;
		}

		// Closer for a tag we're capturing → assign the id.
		if ( $processor->is_tag_closer() && $capturing === $tag ) {
			$text = trim( preg_replace( '/\s+/', ' ', $text_buffer ) );
			$capturing   = null;
			$text_buffer = '';

			$slug = '' !== $text ? sanitize_title( $text ) : '';
			if ( '' === $slug ) {
				$processor->release_bookmark( $bookmark );
				continue;
			}

			if ( isset( $seen_slugs[ $slug ] ) ) {
				++$seen_slugs[ $slug ];
				$slug .= '-' . $seen_slugs[ $slug ];
			} else {
				$seen_slugs[ $slug ] = 1;
			}

			if ( $processor->seek( $bookmark ) ) {
				$processor->set_attribute( 'id', $slug );
			}
			$processor->release_bookmark( $bookmark );
			continue;
		}

		// Opener for a heading with no existing id → start capturing.
		if ( ! $processor->is_tag_closer() && null === $capturing ) {
			if ( $processor->get_attribute( 'id' ) ) {
				continue;
			}
			$processor->set_bookmark( $bookmark );
			$capturing       = $tag;
			$capturing_depth = $processor->get_current_depth();
			$text_buffer     = '';
		}
	}

	// Silence static analysis: $capturing_depth is reserved for a future
	// improvement that skips over inline elements at deeper depths.
	unset( $capturing_depth );

	return $processor->get_updated_html();
}
