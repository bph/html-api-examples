/**
 * Click-to-load YouTube embeds.
 * Partner script for inc/examples/05-lazy-iframes.php.
 */
( function () {
	document.addEventListener( 'click', function ( event ) {
		const button = event.target.closest( '.hae-lazy-embed' );
		if ( ! button ) {
			return;
		}
		event.preventDefault();
		const videoId = button.getAttribute( 'data-video-id' );
		if ( ! videoId ) {
			return;
		}
		const iframe = document.createElement( 'iframe' );
		iframe.setAttribute(
			'src',
			'https://www.youtube-nocookie.com/embed/' + encodeURIComponent( videoId ) + '?autoplay=1&rel=0'
		);
		iframe.setAttribute( 'allow', 'accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture' );
		iframe.setAttribute( 'allowfullscreen', '' );
		iframe.setAttribute( 'loading', 'eager' );
		iframe.style.width = '100%';
		iframe.style.aspectRatio = '16 / 9';
		iframe.style.border = '0';
		button.replaceWith( iframe );
	} );
} )();
