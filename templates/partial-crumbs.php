<?php
/**
 * The breadcrumb trail, shared by the templates that show one.
 *
 * $d is the template data array, already in scope from the including template.
 *
 * ABIO_Profile hands over an empty array when the Breadcrumbs setting is off
 * and when a placement passes hide="breadcrumbs", so the guard here is the only
 * condition a template needs — and a template that includes this renders exactly
 * as it did before whenever there is no trail to draw.
 *
 * The last crumb is the author's own name and carries no URL, so
 * ABIO_View::optional_link() renders it as plain text: the page you are on is
 * not a link to itself. The separators are decorative and hidden from the
 * accessibility tree; the <nav> label is what names the trail.
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $d['breadcrumbs'] ) ) {
	return;
}
?>
<nav class="abio-crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'author-bio' ); ?>">
	<?php foreach ( $d['breadcrumbs'] as $abio_i => $abio_crumb ) : ?>
		<?php if ( $abio_i ) : ?>
			<span aria-hidden="true">/</span>
		<?php endif; ?>
		<?php echo ABIO_View::optional_link( $abio_crumb['url'], $abio_crumb['label'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<?php endforeach; ?>
</nav>
