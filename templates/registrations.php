<?php
/**
 * Team registrations template.
 *
 * Variables available:
 *   $registrations  array   List of registration objects.
 *   $show_drivers   bool    Whether to list driver IDs per team.
 *
 * @package ac-simgrid-lmu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( empty( $registrations ) ) : ?>
	<div class="ac-lmu-wrap ac-lmu-registrations ac-lmu-empty">
		<p><?php esc_html_e( 'No registrations found.', 'ac-simgrid-lmu' ); ?></p>
	</div>
	<?php
	return;
endif;
?>

<div class="ac-lmu-wrap ac-lmu-registrations">

	<div class="ac-lmu-team-grid">

		<?php foreach ( $registrations as $reg ) :
			// Normalise team name.
			$team_name = '';
			if ( ! empty( $reg['team']['name'] ) ) {
				$team_name = $reg['team']['name'];
			} elseif ( ! empty( $reg['name'] ) ) {
				$team_name = $reg['name'];
			} elseif ( ! empty( $reg['display_name'] ) ) {
				$team_name = $reg['display_name'];
			}

			$is_active    = ! empty( $reg['active'] ) || ( isset( $reg['status'] ) && 'active' === strtolower( $reg['status'] ) );
			$drivers      = $reg['drivers'] ?? $reg['team']['drivers'] ?? $reg['users'] ?? [];
			$driver_count = count( $drivers );
		?>

		<div class="ac-lmu-team-card<?php echo $is_active ? ' ac-lmu-team-card--active' : ' ac-lmu-team-card--inactive'; ?>">

			<div class="ac-lmu-team-card__header">
				<h3 class="ac-lmu-team-name"><?php echo esc_html( $team_name ); ?></h3>

				<span class="ac-lmu-badge ac-lmu-badge--<?php echo $is_active ? 'active' : 'inactive'; ?>">
					<?php echo $is_active ? esc_html__( 'Active', 'ac-simgrid-lmu' ) : esc_html__( 'Inactive', 'ac-simgrid-lmu' ); ?>
				</span>
			</div>

			<div class="ac-lmu-team-card__meta">
				<?php if ( $driver_count > 0 ) : ?>
					<span class="ac-lmu-driver-count">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %d: number of drivers */
								_n( '%d Driver', '%d Drivers', $driver_count, 'ac-simgrid-lmu' ),
								$driver_count
							)
						);
						?>
					</span>
				<?php endif; ?>
			</div>

			<?php if ( $show_drivers && ! empty( $drivers ) ) : ?>
				<ul class="ac-lmu-driver-list">
					<?php foreach ( $drivers as $driver ) :
						$driver_name = '';
						if ( is_string( $driver ) ) {
							$driver_name = $driver;
						} elseif ( ! empty( $driver['name'] ) ) {
							$driver_name = $driver['name'];
						} elseif ( ! empty( $driver['username'] ) ) {
							$driver_name = $driver['username'];
						}

						if ( ! $driver_name ) {
							continue;
						}
					?>
					<li class="ac-lmu-driver-item"><?php echo esc_html( $driver_name ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

		</div><!-- .ac-lmu-team-card -->

		<?php endforeach; ?>

	</div><!-- .ac-lmu-team-grid -->

</div><!-- .ac-lmu-registrations -->
