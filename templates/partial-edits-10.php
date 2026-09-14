<?php
/**
 * Template 10's article rows.
 *
 * The one place this layout's <li> markup lives. The template includes it for
 * the first page; ABIO_Ajax includes the same file for every page Show more
 * fetches, which is what keeps an appended row identical to a rendered one.
 *
 * $abio_rows is the row list, set by whoever includes this.
 */

defined( 'ABSPATH' ) || exit;
?>
<?php foreach ( $abio_rows as $e ) : ?>
	<li>
		<div class="abio-t10__edit-body">
			<span class="abio-t10__edit-type"><?php echo esc_html( $e['type'] ); ?> · <?php echo esc_html( $e['status'] ); ?></span>
			<h3 class="abio-t10__edit-title"><a href="<?php echo esc_url( $e['url'] ); ?>"><?php echo esc_html( $e['title'] ); ?></a></h3>
			<p class="abio-t10__edit-summary"><?php echo esc_html( $e['summary'] ); ?></p>
		</div>
		<div class="abio-t10__edit-meta">
			<span><?php echo esc_html( $e['date'] ); ?></span>
			<span><?php echo esc_html( $e['readTime'] ); ?></span>
		</div>
	</li>
<?php endforeach; ?>
