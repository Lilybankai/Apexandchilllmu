<?php
/**
 * Manual championship standings template.
 *
 * Variables available:
 *   $car_class  string
 *   $standings  array
 *   $show_races bool
 *
 * @package ac-simgrid-lmu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="ac-lmu-wrap ac-lmu-standings">
	<h3 class="ac-lmu-standings-title"><?php echo esc_html( $car_class ); ?></h3>

	<div class="ac-lmu-table-scroll">
		<table class="ac-lmu-standings-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Pos', 'ac-simgrid-lmu' ); ?></th>
					<th><?php esc_html_e( 'Driver', 'ac-simgrid-lmu' ); ?></th>
					<th><?php esc_html_e( 'Car #', 'ac-simgrid-lmu' ); ?></th>
					<th><?php esc_html_e( 'Car', 'ac-simgrid-lmu' ); ?></th>
					<th><?php esc_html_e( 'Points', 'ac-simgrid-lmu' ); ?></th>
					<?php if ( $show_races ) : ?>
						<th><?php esc_html_e( 'Race Breakdown', 'ac-simgrid-lmu' ); ?></th>
					<?php endif; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $standings as $row ) : ?>
					<tr>
						<td><?php echo esc_html( (string) ( $row['position'] ?? '' ) ); ?></td>
						<td><?php echo esc_html( (string) ( $row['id'] ?? '' ) ); ?></td>
						<td><?php echo esc_html( (string) ( $row['carNum'] ?? '' ) ); ?></td>
						<td><?php echo esc_html( trim( (string) ( $row['car'] ?? '' ) ) ); ?></td>
						<td><?php echo esc_html( (string) ( $row['actualPoints'] ?? $row['championshipPoints'] ?? '' ) ); ?></td>
						<?php if ( $show_races ) : ?>
							<td>
								<?php
								$races = is_array( $row['races'] ?? null ) ? $row['races'] : [];
								$race_parts = [];
								foreach ( $races as $race ) {
									$position = $race['position'] ?? '-';
									$points   = $race['pointsTotal'] ?? 0;
									$race_parts[] = sprintf(
										/* translators: 1: race position, 2: points scored */
										__( 'P%1$s (%2$s)', 'ac-simgrid-lmu' ),
										$position,
										$points
									);
								}
								echo esc_html( implode( ' | ', $race_parts ) );
								?>
							</td>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>
