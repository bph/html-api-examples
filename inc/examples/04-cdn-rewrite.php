<?php
/**
 * Example 4 — CDN URL rewrite for media.
 *
 * Scenario:     Rewrite image, video, and poster URLs to a CDN host without
 *               touching stored content. Handles srcset correctly (comma-
 *               separated URL+descriptor pairs).
 * Teaches:      Attributes are not always atomic — srcset must be split, each
 *               URL rewritten, then re-joined. Also demonstrates matching
 *               multiple tag types in one pass.
 * Hooked into:  the_content, priority 30 (after lazy-load).
 * Blog chapter: 4.
 *
 * NOTE: Inert until the "CDN URL" option is set from the settings page.
 *       Placeholder is https://cdn.example.com — nothing rewrites while empty.
 *
 * @package HtmlApiExamples
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'the_content', 'html_api_examples_cdn_rewrite', 30 );

function html_api_examples_cdn_rewrite( $content ) {
	$cdn_url = trim( (string) get_option( 'html_api_examples_cdn_url', '' ) );
	if ( '' === $cdn_url ) {
		return $content;
	}
	if ( '' === trim( (string) $content ) ) {
		return $content;
	}

	$site_url = untrailingslashit( home_url() );
	$cdn_url  = untrailingslashit( $cdn_url );

	$processor = new WP_HTML_Tag_Processor( $content );

	while ( $processor->next_tag() ) {
		$tag = strtolower( (string) $processor->get_tag() );
		if ( ! in_array( $tag, array( 'img', 'source', 'video' ), true ) ) {
			continue;
		}
		if ( $processor->is_tag_closer() ) {
			continue;
		}

		foreach ( array( 'src', 'poster' ) as $attr ) {
			$value = $processor->get_attribute( $attr );
			if ( is_string( $value ) && '' !== $value ) {
				$rewritten = html_api_examples_cdn_swap_url( $value, $site_url, $cdn_url );
				if ( $rewritten !== $value ) {
					$processor->set_attribute( $attr, $rewritten );
				}
			}
		}

		$srcset = $processor->get_attribute( 'srcset' );
		if ( is_string( $srcset ) && '' !== $srcset ) {
			$rewritten = html_api_examples_cdn_swap_srcset( $srcset, $site_url, $cdn_url );
			if ( $rewritten !== $srcset ) {
				$processor->set_attribute( 'srcset', $rewritten );
			}
		}
	}

	return $processor->get_updated_html();
}

function html_api_examples_cdn_swap_url( $url, $site_url, $cdn_url ) {
	if ( 0 === strpos( $url, $site_url ) ) {
		return $cdn_url . substr( $url, strlen( $site_url ) );
	}
	return $url;
}

function html_api_examples_cdn_swap_srcset( $srcset, $site_url, $cdn_url ) {
	$parts = array_map( 'trim', explode( ',', $srcset ) );
	foreach ( $parts as $i => $part ) {
		if ( '' === $part ) {
			continue;
		}
		// Split "URL descriptor" (descriptor is optional).
		$pieces = preg_split( '/\s+/', $part, 2 );
		$url    = $pieces[0];
		$desc   = isset( $pieces[1] ) ? ' ' . $pieces[1] : '';
		$parts[ $i ] = html_api_examples_cdn_swap_url( $url, $site_url, $cdn_url ) . $desc;
	}
	return implode( ', ', $parts );
}
