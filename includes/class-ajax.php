<?php

defined( 'ABSPATH' ) || exit;

/**
 * The Show more endpoint: one more page of an author's articles, rendered in
 * the layout that asked for them.
 */
class ABIO_Ajax {

	const ACTION = 'abio_more';

	public static function register() {
		add_action( 'wp_ajax_' . self::ACTION, array( __CLASS__, 'more' ) );
		add_action( 'wp_ajax_nopriv_' . self::ACTION, array( __CLASS__, 'more' ) );
	}

	/**
	 * Return one page of rows as HTML.
	 *
	 * No nonce is checked. This reads published posts and writes nothing — the
	 * same thing the ?abio_page=2 link beside the button does, and the same
	 * reasoning ABIO_Articles::current_page() already records: there is no
	 * submission to verify, and a nonce embedded in a cached page would go
	 * stale while the HTML carrying it did not.
	 *
	 * Everything the request names is therefore treated as untrusted and
	 * clamped to what the shortcode itself is allowed to ask for: a real user,
	 * 1-50 rows, publicly viewable post types, one of the ten layouts.
	 */
	public static function more() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$user_id = isset( $_REQUEST['user'] ) ? absint( $_REQUEST['user'] ) : 0;
		$page    = isset( $_REQUEST['page'] ) ? absint( $_REQUEST['page'] ) : 0;
		$count   = isset( $_REQUEST['count'] ) ? absint( $_REQUEST['count'] ) : 0;
		$layout  = isset( $_REQUEST['template'] ) ? absint( $_REQUEST['template'] ) : 1;
		$types   = isset( $_REQUEST['post_type'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['post_type'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( ! $user_id || ! get_userdata( $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Unknown author.', 'author-bio' ) ), 400 );
		}

		$count  = min( 50, max( 1, $count ? $count : (int) ABIO_Settings::get( 'default_count', 6 ) ) );
		$page   = max( 2, $page );
		$layout = ( $layout >= 1 && $layout <= 10 ) ? $layout : 1;
		$file   = ABIO_PATH . 'templates/partial-edits-' . $layout . '.php';

		if ( ! file_exists( $file ) ) {
			wp_send_json_error( array( 'message' => __( 'Unknown layout.', 'author-bio' ) ), 400 );
		}

		// WordPress registers this at PHP_INT_MAX for every admin request —
		// admin-ajax.php included — so the editor's excerpt-length control can
		// outrank a theme. It returns 101 words where the front end returns 55,
		// and a teaser is built by reading that filter: leaving it in place
		// gives a fetched row a longer summary than the row above it, in the
		// same list, for the same article. Lifted for the render and put back.
		$excerpt_override = has_filter( 'excerpt_length', 'block_core_post_excerpt_excerpt_length' );

		if ( false !== $excerpt_override ) {
			remove_filter( 'excerpt_length', 'block_core_post_excerpt_excerpt_length', $excerpt_override );
		}

		$edits = ABIO_Articles::page_for_user(
			$user_id,
			array(
				'count'     => $count,
				// Validated against what is publicly viewable, so a request
				// cannot point this at a private post type to read its titles.
				'post_type' => ABIO_Articles::post_types( $types ),
				'more'      => true,
				'page'      => $page,
			)
		);

		if ( false !== $excerpt_override ) {
			add_filter( 'excerpt_length', 'block_core_post_excerpt_excerpt_length', $excerpt_override );
		}

		// page_for_user() clamps a page past the end back to the last real one,
		// which is right for a link someone followed and wrong here: appending
		// rows the list is already showing would duplicate them. A page that no
		// longer exists returns nothing, and the button takes itself away.
		$abio_rows = ( (int) $edits['page'] === $page ) ? $edits['rows'] : array();

		ob_start();
		include $file;
		$html = ob_get_clean();

		wp_send_json_success(
			array(
				'html'    => $html,
				'rows'    => count( $abio_rows ),
				'page'    => $page,
				'hasMore' => $abio_rows ? ! empty( $edits['has_more'] ) : false,
			)
		);
	}
}
