<?php
/**
 * Example 5 — Click-to-load lazy YouTube embeds.
 *
 * Scenario:     Replace <iframe> YouTube embeds with a lightweight thumbnail +
 *               play button. The real iframe is only loaded when the user clicks.
 *               Big performance and privacy win (no third-party JS or cookies
 *               until interaction).
 * Teaches:      The single most important limitation of WP_HTML_Tag_Processor:
 *               it cannot insert new markup, only mutate attributes. This example
 *               shows the workaround — walk once to identify targets and record
 *               their positions, then splice replacement HTML into the string
 *               in reverse order (so earlier offsets stay valid).
 * Hooked into:  the_content, priority 25; wp_enqueue_scripts for the vanilla JS.
 * Blog chapter: 5.
 *
 * Scope: YouTube only. Vimeo/Twitter would each need oEmbed round-trips for
 * thumbnails and would dilute the teaching point.
 *
 * @package HtmlApiExamples
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'the_content', 'html_api_examples_lazy_iframes', 25 );
add_action( 'wp_enqueue_scripts', 'html_api_examples_lazy_iframes_enqueue' );

function html_api_examples_lazy_iframes_enqueue() {
	if ( ! is_singular() ) {
		return;
	}
	wp_enqueue_script(
		'html-api-examples-lazy-iframe',
		HTML_API_EXAMPLES_URL . 'assets/lazy-iframe.js',
		array(),
		HTML_API_EXAMPLES_VERSION,
		true
	);
}

function html_api_examples_lazy_iframes( $content ) {
	if ( false === strpos( $content, '<iframe' ) ) {
		return $content;
	}

	$processor    = new WP_HTML_Tag_Processor( $content );
	$replacements = array();

	while ( $processor->next_tag( 'iframe' ) ) {
		$src = (string) $processor->get_attribute( 'src' );
		$id  = html_api_examples_youtube_id( $src );
		if ( '' === $id ) {
			continue;
		}

		// Mark the iframe with a data attribute so we can find it in the string.
		$marker = 'hae-lazy-' . wp_generate_uuid4();
		$processor->set_attribute( 'data-hae-marker', $marker );

		$replacements[ $marker ] = html_api_examples_lazy_iframe_html( $id );
	}

	$html = $processor->get_updated_html();

	if ( empty( $replacements ) ) {
		return $html;
	}

	// For each marker, replace the entire matching <iframe ...></iframe> with
	// the placeholder markup. iframes are never self-closing in HTML5.
	foreach ( $replacements as $marker => $replacement ) {
		$pattern = '/<iframe\b[^>]*data-hae-marker="' . preg_quote( $marker, '/' ) . '"[^>]*>\s*<\/iframe>/i';
		$html    = preg_replace( $pattern, $replacement, $html, 1 );
	}

	return $html;
}

function html_api_examples_youtube_id( $src ) {
	if ( '' === $src ) {
		return '';
	}
	if ( ! preg_match( '#^https?://(www\.)?(youtube(-nocookie)?\.com)/embed/([A-Za-z0-9_-]{6,})#', $src, $m ) ) {
		return '';
	}
	return $m[4];
}

function html_api_examples_lazy_iframe_html( $video_id ) {
	$thumb = esc_url( 'https://i.ytimg.com/vi/' . $video_id . '/hqdefault.jpg' );
	$alt   = esc_attr__( 'Play YouTube video', 'html-api-examples' );
	$label = esc_html__( 'Load YouTube video', 'html-api-examples' );

	return sprintf(
		'<button type="button" class="hae-lazy-embed" data-video-id="%1$s" aria-label="%2$s">' .
			'<img src="%3$s" alt="" loading="lazy" decoding="async" />' .
			'<span class="hae-lazy-embed__play" aria-hidden="true">&#9658;</span>' .
			'<span class="screen-reader-text">%4$s</span>' .
		'</button>',
		esc_attr( $video_id ),
		$alt,
		$thumb,
		$label
	);
}
