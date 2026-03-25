<?php
/**
 * Round / race schedule template.
 *
 * Variables available:
 *   $rounds              array   List of round/race objects.
 *   $show_results_badge  bool    Show "Results Available" badge when race ended.
 *   $date_format         string  PHP date format string.
 *   $single_race         bool    (optional) True when rendering a single race card.
 *
 * @package ac-simgrid-lmu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( empty( $rounds ) ) : ?>
	<div class="ac-lmu-wrap ac-lmu-schedule ac-lmu-empty">
		<p><?php esc_html_e( 'No rounds found.', 'ac-simgrid-lmu' ); ?></p>
	</div>
	<?php
	return;
endif;

// WordPress site timezone for date conversion.
$wp_timezone = wp_timezone();
?>

<div class="ac-lmu-wrap ac-lmu-schedule<?php echo ! empty( $single_race ) ? ' ac-lmu-schedule--single' : ''; ?>">

	<?php foreach ( $rounds as $index => $round ) :
		// Normalise common field names.
		$round_no   = $round['round_number'] ?? $round['number'] ?? ( $index + 1 );
		$race_name  = $round['name'] ?? $round['title'] ?? '';
		$circuit    = $round['circuit'] ?? $round['track'] ?? $round['venue'] ?? '';

		// Date parsing — try several common field names.
		$date_raw = $round['starts_at'] ?? $round['scheduled_at'] ?? $round['date'] ?? $round['start_time'] ?? '';
		$date_str = '';
		if ( $date_raw ) {
			try {
				$dt = new DateTime( $date_raw, new DateTimeZone( 'UTC' ) );
				$dt->setTimezone( $wp_timezone );
				$date_str = $dt->format( $date_format );
			} catch ( Exception $e ) {
				$date_str = esc_html( $date_raw );
			}
		}

		$ended = ! empty( $round['ended'] );
	?>

	<div class="ac-lmu-round<?php echo $ended ? ' ac-lmu-round--ended' : ' ac-lmu-round--upcoming'; ?>">

		<div class="ac-lmu-round-meta">
			<?php if ( ! isset( $single_race ) || ! $single_race ) : ?>
				<span class="ac-lmu-round-number">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: round number */
							__( 'Round %s', 'ac-simgrid-lmu' ),
							esc_html( $round_no )
						)
					);
					?>
				</span>
			<?php endif; ?>

			<?php if ( $race_name ) : ?>
				<h3 class="ac-lmu-round-name"><?php echo esc_html( $race_name ); ?></h3>
			<?php endif; ?>

			<?php if ( $circuit ) : ?>
				<span class="ac-lmu-round-circuit">
					<svg class="ac-lmu-icon" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="14" height="14" fill="currentColor">
						<path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/>
					</svg>
					<?php echo esc_html( $circuit ); ?>
				</span>
			<?php endif; ?>

			<?php if ( $date_str ) : ?>
				<span class="ac-lmu-round-date">
					<svg class="ac-lmu-icon" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="14" height="14" fill="currentColor">
						<path d="M19 3h-1V1h-2v2H8V1H6v2H5c-1.11 0-1.99.9-1.99 2L3 19c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V8h14v11zM7 10h5v5H7z"/>
					</svg>
					<?php echo esc_html( $date_str ); ?>
				</span>
			<?php endif; ?>
		</div>

		<div class="ac-lmu-round-status">
			<?php if ( $ended && $show_results_badge ) : ?>
				<span class="ac-lmu-badge ac-lmu-badge--results">
					<?php esc_html_e( 'Results Available', 'ac-simgrid-lmu' ); ?>
				</span>
			<?php elseif ( ! $ended ) : ?>
				<span class="ac-lmu-badge ac-lmu-badge--upcoming">
					<?php esc_html_e( 'Upcoming', 'ac-simgrid-lmu' ); ?>
				</span>
			<?php endif; ?>
		</div>

	</div><!-- .ac-lmu-round -->

	<?php endforeach; ?>

</div><!-- .ac-lmu-schedule -->
