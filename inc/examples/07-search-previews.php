<?php
/**
 * Example 7 — Rich search-result previews (cached post meta).
 *
 * Scenario:     Native the_excerpt() gives mangled truncations. Precompute a
 *               richer preview (first image + first h2 + first ~40 words) at
 *               save time, cache in post meta, and render it in search results
 *               with a small template tag.
 * Teaches:      Using the HTML API to precompute derived data at write-time
 *               instead of on every read. Also: extracting multiple different
 *               pieces of info in a single walk of the document.
 * Hooked into:  save_post (priority 20).
 * Blog chapter: 7.
 *
 * @package HtmlApiExamples
 */

defined( 'ABSPATH' ) || exit;

const HTML_API_EXAMPLES_PREVIEW_META = '_html_api_examples_preview';

add_action( 'save_post', 'html_api_examples_generate_preview', 20, 3 );

function html_api_examples_generate_preview( $post_id, $post, $update ) {
	unset( $update );
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	if ( ! in_array( $post->post_status, array( 'publish', 'private', 'future', 'draft', 'pending' ), true ) ) {
		return;
	}

	$preview = html_api_examples_build_preview( (string) $post->post_content );
	if ( empty( $preview ) ) {
		delete_post_meta( $post_id, HTML_API_EXAMPLES_PREVIEW_META );
		return;
	}

	update_post_meta( $post_id, HTML_API_EXAMPLES_PREVIEW_META, $preview );
}

/**
 * One-pass extraction: first image (src/alt), first h2 text, first N words of body text.
 *
 * @param string $content Raw post_content.
 * @return array{image?: array{src: string, alt: string}, heading?: string, excerpt?: string}
 */
function html_api_examples_build_preview( $content ) {
	if ( '' === trim( $content ) ) {
		return array();
	}

	$processor = WP_HTML_Processor::create_fragment( $content );
	if ( ! $processor ) {
		return array();
	}

	$preview           = array();
	$word_limit        = 40;
	$word_count        = 0;
	$excerpt_words     = array();
	$capturing_heading = false;
	$heading_text      = '';

	while ( $processor->next_token() ) {
		$type = $processor->get_token_type();

		if ( '#tag' === $type ) {
			$tag = strtolower( (string) $processor->get_tag() );

			if ( 'img' === $tag && ! $processor->is_tag_closer() && ! isset( $preview['image'] ) ) {
				$src = (string) $processor->get_attribute( 'src' );
				if ( '' !== $src ) {
					$preview['image'] = array(
						'src' => $src,
						'alt' => (string) $processor->get_attribute( 'alt' ),
					);
				}
			}

			if ( 'h2' === $tag && ! isset( $preview['heading'] ) ) {
				if ( ! $processor->is_tag_closer() ) {
					$capturing_heading = true;
					$heading_text      = '';
				} elseif ( $capturing_heading ) {
					$capturing_heading   = false;
					$preview['heading']  = trim( preg_replace( '/\s+/', ' ', $heading_text ) );
				}
			}

			continue;
		}

		if ( '#text' === $type ) {
			$text = $processor->get_modifiable_text();
			if ( $capturing_heading ) {
				$heading_text .= $text;
			}

			if ( $word_count < $word_limit ) {
				$words = preg_split( '/\s+/', trim( $text ), -1, PREG_SPLIT_NO_EMPTY );
				foreach ( $words as $word ) {
					if ( $word_count >= $word_limit ) {
						break;
					}
					$excerpt_words[] = $word;
					++$word_count;
				}
			}
		}
	}

	if ( ! empty( $excerpt_words ) ) {
		$preview['excerpt'] = implode( ' ', $excerpt_words ) . ( $word_count >= $word_limit ? '…' : '' );
	}

	return $preview;
}

/**
 * Template tag: render the preview card for a post.
 *
 * @param int $post_id Post ID.
 * @return string HTML for the search results template.
 */
function html_api_examples_render_preview( $post_id ) {
	$preview = get_post_meta( $post_id, HTML_API_EXAMPLES_PREVIEW_META, true );
	if ( empty( $preview ) || ! is_array( $preview ) ) {
		return '';
	}

	$out = '<div class="hae-preview">';
	if ( ! empty( $preview['image']['src'] ) ) {
		$out .= sprintf(
			'<img class="hae-preview__image" src="%s" alt="%s" loading="lazy" decoding="async" />',
			esc_url( $preview['image']['src'] ),
			esc_attr( $preview['image']['alt'] )
		);
	}
	if ( ! empty( $preview['heading'] ) ) {
		$out .= '<h3 class="hae-preview__heading">' . esc_html( $preview['heading'] ) . '</h3>';
	}
	if ( ! empty( $preview['excerpt'] ) ) {
		$out .= '<p class="hae-preview__excerpt">' . esc_html( $preview['excerpt'] ) . '</p>';
	}
	$out .= '</div>';
	return $out;
}
