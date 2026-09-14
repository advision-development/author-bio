<?php
/**
 * The Show more control, shared by all ten templates.
 *
 * Included from inside each template's <section id="abio-edits">, immediately
 * after its list, in the same place the pager goes — the two are alternatives
 * and only one of them is ever non-empty. $d is the template data array,
 * already in scope from the including template.
 *
 * It is an <a>, not a <button>, and its href is the real next page of the same
 * list. That is the whole control where nothing scripts the page: the articles
 * stay reachable, and a crawler follows a link rather than finding a dead end.
 * assets/js/author-bio.js upgrades it in place.
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $d['edits_more'] ) ) {
	return;
}

$abio_more = $d['edits_more'];
?>
<div class="abio-more"
	data-abio-more
	data-user="<?php echo esc_attr( $abio_more['user'] ); ?>"
	data-page="<?php echo esc_attr( $abio_more['page'] ); ?>"
	data-count="<?php echo esc_attr( $abio_more['count'] ); ?>"
	data-post-type="<?php echo esc_attr( $abio_more['post_type'] ); ?>"
	data-template="<?php echo esc_attr( $abio_more['template'] ); ?>">
	<a class="abio-more__button" href="<?php echo esc_url( $abio_more['url'] ); ?>" rel="next"><?php echo esc_html( $abio_more['label'] ); ?></a>
	<p class="abio-sr-only" data-abio-more-status role="status" aria-live="polite"></p>
</div>
