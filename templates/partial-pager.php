<?php
/**
 * The article pager, shared by all ten templates.
 *
 * Included from inside each template's <section id="abio-edits">, immediately
 * after its list, so the control sits with the list it turns. $d is the
 * template data array, already in scope from the including template.
 *
 * ABIO_Profile hands over an empty array unless there is a second page to
 * reach, so the guard here is the only condition a template needs.
 *
 * The three cells are laid on a 1fr auto 1fr grid: on the first and last page
 * one end has no link, and centring the status on the middle track is what
 * keeps it in the same place rather than sliding across. Neither end cell
 * paints anything, so an empty one is invisible.
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $d['edits_pager'] ) ) {
	return;
}

$abio_pager = $d['edits_pager'];
?>
<nav class="abio-pager" aria-label="<?php esc_attr_e( 'Article pages', 'author-bio' ); ?>">
	<?php if ( '' !== $abio_pager['prev'] ) : ?>
		<a class="abio-pager__step abio-pager__step--prev" rel="prev" href="<?php echo esc_url( $abio_pager['prev'] ); ?>">
			<span aria-hidden="true">&larr;</span>
			<?php esc_html_e( 'Newer', 'author-bio' ); ?>
		</a>
	<?php endif; ?>

	<span class="abio-pager__status">
		<?php
		printf(
			/* translators: 1: current page number, 2: total number of pages. */
			esc_html__( 'Page %1$d of %2$d', 'author-bio' ),
			(int) $abio_pager['page'],
			(int) $abio_pager['pages']
		);
		?>
	</span>

	<?php if ( '' !== $abio_pager['next'] ) : ?>
		<a class="abio-pager__step abio-pager__step--next" rel="next" href="<?php echo esc_url( $abio_pager['next'] ); ?>">
			<?php esc_html_e( 'Older', 'author-bio' ); ?>
			<span aria-hidden="true">&rarr;</span>
		</a>
	<?php endif; ?>
</nav>
