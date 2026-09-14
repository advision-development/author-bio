<?php
/**
 * Template 8's article rows.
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
		<span class="abio-t8__activity-date"><?php echo esc_html( $e['date'] ); ?></span>
		<div class="abio-t8__activity-body">
			<a href="<?php echo esc_url( $e['url'] ); ?>"><?php echo esc_html( $e['title'] ); ?></a>
			<p><?php echo esc_html( $e['summary'] ); ?></p>
		</div>
		<span class="abio-t8__activity-status"><?php echo esc_html( $e['status'] ); ?></span>
	</li>
<?php endforeach; ?>
