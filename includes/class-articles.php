<?php

defined( 'ABSPATH' ) || exit;

/**
 * Builds the "Latest edits" list from real published posts.
 */
class ABIO_Articles {

	/** Words per minute used for the read-time estimate. */
	const WPM = 200;

	/** A post modified more than this long after publication reads as "Updated". */
	const UPDATED_AFTER = DAY_IN_SECONDS;

	/**
	 * Query variable carrying the article page number.
	 *
	 * Deliberately not WordPress's own `paged`: on an author archive the main
	 * query already owns that, so reusing it would repaginate the theme's own
	 * post loop at the same time as this list.
	 */
	const PAGE_VAR = 'abio_page';

	/**
	 * Just the rows, for a caller with no pager to draw.
	 *
	 * @param int   $user_id
	 * @param array $args post_type (array of slugs), count (int)
	 * @return array
	 */
	public static function for_user( $user_id, $args = array() ) {
		$page = self::page_for_user( $user_id, $args );

		return $page['rows'];
	}

	/**
	 * One page of an author's articles, with the figures a pager needs.
	 *
	 * @param int   $user_id
	 * @param array $args post_type (array of slugs), count (int),
	 *                    paginate (bool), more (bool), page (int)
	 * @return array rows, page, pages, total, has_more
	 */
	public static function page_for_user( $user_id, $args = array() ) {
		$user_id = absint( $user_id );

		if ( ! $user_id ) {
			return self::no_page();
		}

		$defaults = array(
			'post_type' => self::post_types(),
			'count'     => (int) ABIO_Settings::get( 'default_count', 6 ),
			'paginate'  => false,
			'more'      => false,
			'page'      => 1,
		);

		$args     = array_merge( $defaults, $args );
		$count    = max( 1, (int) $args['count'] );
		$paginate = ! empty( $args['paginate'] );
		// The pager and Show more are alternatives, and a caller asking for
		// both gets the pager: it is the one that reports a page count, and a
		// count it could not compute is worse than a button that is absent.
		$more     = ! $paginate && ! empty( $args['more'] );
		$paged    = $paginate || $more;
		$page     = $paged ? max( 1, (int) $args['page'] ) : 1;

		$query_args = array(
			'author'              => $user_id,
			'post_type'           => $args['post_type'],
			'post_status'         => 'publish',
			// Show more asks for one row more than it will render. That extra
			// row is the whole answer to "is there another page", which is all
			// this control needs to know — so it is bought for free inside a
			// query that was happening anyway, rather than with the count query
			// a total would cost.
			'posts_per_page'      => $more ? $count + 1 : $count,
			'orderby'             => 'date',
			'order'               => 'DESC',
			'ignore_sticky_posts' => true,
			// Counting the whole byline is only worth the extra query when
			// something on the page reports a total. Unpaginated output never
			// does, and that is still the default, so the cost of the existing
			// single-page path is unchanged.
			'no_found_rows'       => ! $paginate,
			'suppress_filters'    => false,
		);

		if ( $paginate ) {
			$query_args['paged'] = $page;
		} elseif ( $more ) {
			// Not `paged`. WP_Query derives the offset by multiplying the page
			// number by posts_per_page, which the over-fetched row has made one
			// larger than a page — so page 2 would start a row late and every
			// page after it would drift further, until a page past the real end
			// came back empty. The offset is stated in rows that are rendered.
			$query_args['offset'] = self::offset( $page, $count );
		}

		$query = new WP_Query( $query_args );

		// A page past the end comes back empty, and an empty list takes the
		// whole section off the page — pager included — stranding whoever
		// followed that URL with no way back. Ask again for the last real page.
		//
		// The out-of-range query cannot be asked how many pages there are:
		// MySQL's FOUND_ROWS() reports 0 when the LIMIT offset is itself past
		// the last row, so found_posts and max_num_pages both come back 0 for
		// an author with hundreds of posts. Hence the separate count query —
		// which, along with the refetch, only ever runs for a page number that
		// does not exist.
		if ( $paged && $page > 1 && ! $query->posts ) {
			$counter = new WP_Query(
				array_merge(
					$query_args,
					array(
						'paged'          => 1,
						'offset'         => 0,
						'posts_per_page' => 1,
						'fields'         => 'ids',
						// Stated rather than inherited: in Show more mode the
						// query above suppresses found rows, and this one exists
						// only to ask for them.
						'no_found_rows'  => false,
					)
				)
			);

			$last = $counter->found_posts > 0 ? (int) ceil( $counter->found_posts / $count ) : 0;

			if ( $last > 0 ) {
				$page = $last;

				if ( $paginate ) {
					$query_args['paged'] = $page;
				} else {
					$query_args['offset'] = self::offset( $page, $count );
				}

				$query = new WP_Query( $query_args );
			}
		}

		$posts    = $query->posts;
		$has_more = false;

		// The over-fetched row answers the question and is then dropped: it is
		// never rendered, and never counted as part of this page.
		if ( $more && count( $posts ) > $count ) {
			array_pop( $posts );
			$has_more = true;
		}

		$rows = array();

		foreach ( $posts as $post ) {
			$rows[] = array(
				'date'     => get_the_date( '', $post ),
				'type'     => self::type_for( $post ),
				'status'   => self::status_for( $post ),
				'title'    => get_the_title( $post ),
				'url'      => get_permalink( $post ),
				'summary'  => self::summary( $post ),
				'readTime' => self::read_time( $post->post_content ),
			);
		}

		// Without found rows there is no total to report, so the unpaginated
		// path describes only what it actually fetched rather than guessing.
		return array(
			'rows'     => $rows,
			'page'     => $page,
			'pages'    => $paginate ? (int) $query->max_num_pages : ( $rows ? $page : 0 ),
			'total'    => $paginate ? (int) $query->found_posts : count( $rows ),
			'has_more' => $has_more,
		);
	}

	/**
	 * Where a page of rendered rows starts, counted in rendered rows.
	 *
	 * @param int $page
	 * @param int $count
	 * @return int
	 */
	private static function offset( $page, $count ) {
		return ( max( 1, (int) $page ) - 1 ) * max( 1, (int) $count );
	}

	/**
	 * The shape page_for_user() returns when there is nothing to list.
	 *
	 * @return array
	 */
	public static function no_page() {
		return array(
			'rows'     => array(),
			'page'     => 1,
			'pages'    => 0,
			'total'    => 0,
			'has_more' => false,
		);
	}

	/**
	 * The requested article page, read off the query string.
	 *
	 * @return int
	 */
	public static function current_page() {
		// Read-only navigation state rather than a submission: there is nothing
		// to verify a nonce against, and demanding one would break a shared or
		// crawled link.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$raw = isset( $_GET[ self::PAGE_VAR ] ) ? wp_unslash( $_GET[ self::PAGE_VAR ] ) : 1;

		return max( 1, absint( is_scalar( $raw ) ? $raw : 1 ) );
	}

	/**
	 * The current URL with the article page set to $n, anchored at the list.
	 *
	 * Left root-relative on purpose. Rebuilding an absolute URL means pasting
	 * REQUEST_URI onto home_url(), which doubles the directory on a subdirectory
	 * install; a relative href has neither problem and needs no host or scheme.
	 *
	 * Page 1 drops the variable instead of writing `abio_page=1`, so the first
	 * page keeps one address rather than two. The fragment is the section id
	 * every template already carries, so a click lands on the list it changed
	 * rather than at the top of the page.
	 *
	 * @param int $n
	 * @return string
	 */
	public static function page_url( $n ) {
		$n = max( 1, (int) $n );

		$url = $n > 1
			? add_query_arg( self::PAGE_VAR, $n )
			: remove_query_arg( self::PAGE_VAR );

		return $url . '#abio-edits';
	}

	/**
	 * Validate a comma-separated post-type list, falling back to settings and
	 * then to 'post'. Never returns an empty array.
	 *
	 * @param string $csv
	 * @return array
	 */
	public static function post_types( $csv = '' ) {
		if ( '' === $csv ) {
			$csv = (string) ABIO_Settings::get( 'default_post_types', 'post' );
		}

		$requested = array_filter( array_map( 'trim', explode( ',', $csv ) ) );
		$valid     = array();

		foreach ( $requested as $slug ) {
			$slug = sanitize_key( $slug );

			// Publicly viewable, not merely registered — otherwise
			// [author_bio post_type="..."] can be pointed at a private or
			// internal-use CPT to list titles and permalinks from it.
			if ( $slug && is_post_type_viewable( $slug ) ) {
				$valid[] = $slug;
			}
		}

		return empty( $valid ) ? array( 'post' ) : $valid;
	}

	/**
	 * "Updated" once a post has been meaningfully edited after publication.
	 *
	 * @param WP_Post $post
	 * @return string
	 */
	public static function status_for( $post ) {
		$published = (int) get_post_time( 'U', true, $post );
		$modified  = (int) get_post_modified_time( 'U', true, $post );

		if ( $modified - $published > self::UPDATED_AFTER ) {
			return __( 'Updated', 'author-bio' );
		}

		return __( 'Published', 'author-bio' );
	}

	/**
	 * The primary category name for posts, the post type's singular label
	 * otherwise.
	 *
	 * @param WP_Post $post
	 * @return string
	 */
	public static function type_for( $post ) {
		if ( 'post' === $post->post_type ) {
			$terms = get_the_terms( $post, 'category' );

			if ( $terms && ! is_wp_error( $terms ) ) {
				$first = reset( $terms );

				if ( 'uncategorized' !== $first->slug ) {
					return $first->name;
				}
			}
		}

		$object = get_post_type_object( $post->post_type );

		return $object ? $object->labels->singular_name : $post->post_type;
	}

	/**
	 * The teaser shown under an article title.
	 *
	 * A hand-written excerpt is used as-is. Otherwise the summary is built from
	 * the raw post content rather than from get_the_excerpt(), because
	 * generating an excerpt runs the_content filters — and page builders hook
	 * that filter to inject their widget CSS, which then arrives in the excerpt
	 * as prose. Elementor's stylesheet turning up mid-sentence on a live site
	 * is what prompted this.
	 *
	 * @param WP_Post $post
	 * @return string
	 */
	private static function summary( $post ) {
		$manual = trim( (string) $post->post_excerpt );

		if ( '' !== $manual ) {
			return wptexturize( wp_strip_all_tags( $manual ) );
		}

		$content = strip_shortcodes( (string) $post->post_content );

		if ( function_exists( 'excerpt_remove_blocks' ) ) {
			$content = excerpt_remove_blocks( $content );
		}

		// Style and script blocks, contents included.
		$content = preg_replace( '@<(script|style)[^>]*?>.*?</\1>@si', ' ', $content );
		$content = wp_strip_all_tags( $content );

		// Builder CSS can survive tag stripping as literal text, so clear
		// comment blocks and anything still shaped like a rule.
		$content = preg_replace( '#/\*.*?\*/#s', ' ', $content );
		$content = preg_replace( '#[.\#@][-\w][^{}]{0,120}\{[^{}]*\}#s', ' ', $content );

		$content = preg_replace( '#\s+#u', ' ', (string) $content );

		/** This filter is documented in wp-includes/formatting.php */
		$words = (int) apply_filters( 'excerpt_length', 55 );

		// Skipping the_content also skips wptexturize, which is the one part of
		// that pipeline a teaser actually wants: straight quotes and hyphens
		// would otherwise read as a downgrade beside the rest of the page.
		return wptexturize( wp_trim_words( trim( (string) $content ), $words, '…' ) );
	}

	/**
	 * @param string $content
	 * @return string
	 */
	public static function read_time( $content ) {
		$words   = str_word_count( wp_strip_all_tags( strip_shortcodes( $content ) ) );
		$minutes = max( 1, (int) ceil( $words / self::WPM ) );

		/* translators: %d: whole minutes. */
		return sprintf( __( '%d min', 'author-bio' ), $minutes );
	}
}
