<?php

defined( 'ABSPATH' ) || exit;

/**
 * [author_bio] — resolves an author, loads their profile, renders a template.
 */
class ABIO_Shortcode {

	const TAG = 'author_bio';

	/** Layout slugs, in template order. */
	const SLUGS = array(
		'classic-sidebar'    => 1,
		'resume'             => 2,
		'editorial-masthead' => 3,
		'bento'              => 4,
		'numbered-rail'      => 5,
		'dossier'            => 6,
		'sports-desk'        => 7,
		'fintech'            => 8,
		'research-note'      => 9,
		'brand-feature'      => 10,
	);

	public static function register() {
		add_shortcode( self::TAG, array( __CLASS__, 'render' ) );
	}

	/**
	 * @param array|string $atts
	 * @return string
	 */
	public static function render( $atts ) {
		$atts = shortcode_atts(
			array(
				'template'  => ABIO_Settings::get( 'default_template', '1' ),
				'user'      => '',
				'id'        => '',
				'count'     => '',
				'post_type' => '',
				'hide'      => '',
				'others'    => '2',
				'paginate'  => '',
				'nav'       => '',
			),
			is_array( $atts ) ? $atts : array(),
			self::TAG
		);

		$profile = self::resolve_profile( $atts );

		if ( ! $profile ) {
			return self::missing_notice( $atts );
		}

		$number = self::template_number( $atts['template'] );
		$file   = ABIO_PATH . 'templates/template-' . $number . '.php';

		if ( ! file_exists( $file ) ) {
			return '';
		}

		$hide = array_filter( array_map( 'sanitize_key', explode( ',', (string) $atts['hide'] ) ) );

		$count = '' === $atts['count'] ? (int) ABIO_Settings::get( 'default_count', 6 ) : absint( $atts['count'] );

		$nav = self::nav_mode( $atts );

		$d = $profile->to_array(
			array(
				// Mirrors the cap ABIO_Settings::sanitize() applies to the site-wide
				// default, so a shortcode attribute can't force an unbounded query.
				'count'     => min( 50, max( 1, $count ) ),
				'post_type' => ABIO_Articles::post_types( (string) $atts['post_type'] ),
				'others'    => absint( $atts['others'] ),
				'hide'      => $hide,
				'paginate'  => 'pager' === $nav,
				'more'      => 'more' === $nav,
				'template'  => $number,
				// One query variable for the page, so two [author_bio] blocks on
				// one page turn together. That is the trade for a readable URL.
				'page'      => ABIO_Articles::current_page(),
			)
		);

		ABIO_Assets::enqueue();

		// Only the Show more control needs scripting, and it is absent unless
		// there is another page to fetch — so a page that cannot use the script
		// never loads it.
		if ( ! empty( $d['edits_more'] ) ) {
			ABIO_Assets::enqueue_script();
		}

		ob_start();

		// The palette, plus the typeface when the site chose one. An empty stack
		// means "inherit the theme", which is the default, so nothing is emitted
		// and the CSS falls through to inherit.
		$vars  = ABIO_Palette::css_vars();
		$stack = ABIO_Settings::font_stack();

		if ( '' !== $stack ) {
			$vars .= ';--abio-font:' . $stack;
		}

		printf(
			'<div class="abio abio--t%d" style="%s">',
			$number,
			esc_attr( $vars )
		);

		include $file;

		echo '</div>';

		// Structured data last, outside the styled root: it describes the page
		// rather than belonging to the layout.
		echo ABIO_Schema::profile_page( $d, $profile ); // phpcs:ignore WordPress.Security.EscapeOutput

		return ob_get_clean();
	}

	/**
	 * Which control sits under the article list, for this one placement.
	 *
	 * Blank follows Authors → Settings, so a page can carry a bio with a Show
	 * more button and another with none. `paginate` predates the three modes
	 * and still means what it meant — the pager, or nothing — but an explicit
	 * `nav` outranks it.
	 *
	 * @param array $atts
	 * @return string One of ABIO_Settings::article_navs().
	 */
	private static function nav_mode( $atts ) {
		$nav = sanitize_key( (string) $atts['nav'] );

		if ( '' !== $nav ) {
			return array_key_exists( $nav, ABIO_Settings::article_navs() ) ? $nav : ABIO_Settings::articles_nav();
		}

		if ( '' !== (string) $atts['paginate'] ) {
			return '0' !== (string) $atts['paginate'] ? 'pager' : 'none';
		}

		return ABIO_Settings::articles_nav();
	}

	/**
	 * @param array $atts
	 * @return ABIO_Profile|null
	 */
	private static function resolve_profile( $atts ) {
		// An explicit profile post ID wins outright.
		if ( '' !== $atts['id'] && ABIO_Post_Type::SLUG === get_post_type( absint( $atts['id'] ) ) ) {
			return ABIO_Profile::for_post( absint( $atts['id'] ) );
		}

		$user_id = self::resolve_user( $atts );

		if ( ! $user_id ) {
			return null;
		}

		$profile = ABIO_Profile::for_user( $user_id );

		if ( $profile ) {
			return $profile;
		}

		// No Author Profile for this user. Rather than leave an author archive
		// blank, build the page from what WordPress already knows, unless the
		// site has asked us not to.
		if ( ABIO_Settings::get( 'fallback_profiles', 1 ) ) {
			return ABIO_Profile::fallback_for_user( $user_id );
		}

		return null;
	}

	/**
	 * Resolution order: explicit attribute, then the author archive's queried
	 * object, then the current post's author.
	 *
	 * @param array $atts
	 * @return int
	 */
	public static function resolve_user( $atts ) {
		$explicit = '' !== $atts['user'] ? $atts['user'] : $atts['id'];

		if ( '' !== $explicit ) {
			return self::user_from_token( $explicit );
		}

		if ( is_author() ) {
			$queried = get_queried_object();

			if ( $queried instanceof WP_User ) {
				return (int) $queried->ID;
			}
		}

		if ( is_singular() ) {
			$post_id = get_queried_object_id();

			if ( $post_id ) {
				return (int) get_post_field( 'post_author', $post_id );
			}
		}

		return 0;
	}

	/**
	 * One user reference — an ID, a login, or a nicename — as a user ID.
	 *
	 * Shared with the author index so both shortcodes accept the same forms.
	 *
	 * @param string|int $token
	 * @return int User ID, or 0 when nothing matches.
	 */
	public static function user_from_token( $token ) {
		$token = is_string( $token ) ? trim( $token ) : $token;

		if ( '' === $token || null === $token ) {
			return 0;
		}

		if ( is_numeric( $token ) ) {
			$id = absint( $token );

			return get_userdata( $id ) ? $id : 0;
		}

		$user = get_user_by( 'login', sanitize_user( $token ) );

		if ( ! $user ) {
			$user = get_user_by( 'slug', sanitize_title( $token ) );
		}

		return $user ? (int) $user->ID : 0;
	}

	/**
	 * @param string $value Number 1-10 or a layout slug.
	 * @return int
	 */
	public static function template_number( $value ) {
		$value = is_string( $value ) ? strtolower( trim( $value ) ) : $value;

		if ( isset( self::SLUGS[ $value ] ) ) {
			return self::SLUGS[ $value ];
		}

		$number = absint( $value );

		return ( $number >= 1 && $number <= 10 ) ? $number : 1;
	}

	/**
	 * Editors get a diagnosable blank, naming whichever author was resolved
	 * (or saying plainly that none was) so the blank is diagnosable; everyone
	 * else gets nothing.
	 *
	 * @param array $atts
	 * @return string
	 */
	private static function missing_notice( $atts ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return '';
		}

		$user_id = self::resolve_user( $atts );
		$user    = $user_id ? get_userdata( $user_id ) : false;

		if ( $user ) {
			$message = sprintf(
				/* translators: 1: user ID, 2: user display name. */
				__( 'Author Bio: no published author profile is linked to user #%1$d (%2$s), and the fallback for unconfigured authors is switched off.', 'author-bio' ),
				$user_id,
				$user->display_name
			);
		} else {
			$message = __( 'Author Bio: no author could be resolved for this page.', 'author-bio' );
		}

		return '<p class="abio-missing">' . esc_html( $message ) . '</p>';
	}
}
