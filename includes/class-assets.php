<?php

defined( 'ABSPATH' ) || exit;

/**
 * Front-end assets. The stylesheet is registered always and enqueued only by
 * the shortcode, so pages without an author bio load nothing.
 */
class ABIO_Assets {

	const HANDLE = 'abio';

	/** The Show more script. Separate handle: most pages never need it. */
	const SCRIPT = 'abio-more';

	public static function register() {
		// The .min files are generated from the sources by bin/minify.php and
		// committed. SCRIPT_DEBUG serves the commented sources instead, as
		// core does with its own assets.
		$min = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';

		wp_register_style(
			self::HANDLE,
			ABIO_URL . 'assets/css/author-bio' . $min . '.css',
			array(),
			ABIO_VERSION
		);

		wp_register_script(
			self::SCRIPT,
			ABIO_URL . 'assets/js/author-bio' . $min . '.js',
			array(),
			ABIO_VERSION,
			true
		);

		// The endpoint and the two strings the script has to say out loud. No
		// nonce: this fetches published articles and changes nothing, exactly
		// as the page-number link beside it does, and a nonce baked into a
		// full-page cache would expire while the HTML holding it did not.
		wp_localize_script(
			self::SCRIPT,
			'abioMore',
			array(
				'endpoint' => admin_url( 'admin-ajax.php' ),
				'action'   => ABIO_Ajax::ACTION,
				// The page variable lives in one place in PHP; the script is
				// told it rather than knowing it.
				'pageVar'  => ABIO_Articles::PAGE_VAR,
				// Not a setting. The button's own text is the site's to choose;
				// what it says mid-request is a state, and one more settings
				// field for a string nobody reads twice is not worth the row.
				'loading'  => __( 'Loading…', 'author-bio' ),
				'loaded'   => __( 'More articles loaded.', 'author-bio' ),
				'failed'   => __( 'Those articles could not be loaded.', 'author-bio' ),
			)
		);
	}

	/**
	 * Called from the shortcode. Running during the_content means
	 * wp_enqueue_scripts has already fired, so WordPress prints this in the
	 * footer; the shortcode also inlines the palette so first paint is correct.
	 */
	public static function enqueue() {
		wp_enqueue_style( self::HANDLE );
	}

	/**
	 * Only for a page that actually rendered a Show more button.
	 */
	public static function enqueue_script() {
		wp_enqueue_script( self::SCRIPT );
	}
}
