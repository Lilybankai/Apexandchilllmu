<?php
/**
 * Entrylist display template.
 *
 * Variables available:
 *   $entries          array   List of entrylist entries.
 *   $race_id          int     The race ID.
 *   $show_steam_id    bool    Whether to show driver Steam playerID.
 *   $show_admin_badge bool    Whether to show server admin flag.
 *
 * @package ac-simgrid-lmu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( empty( $entries ) ) : ?>
	<div class="ac-lmu-wrap ac-lmu-entrylist ac-lmu-empty">
		<p><?php esc_html_e( 'No entries found for this race.', 'ac-simgrid-lmu' ); ?></p>
	</div>
	<?php
	return;
endif;

$total = count( $entries );
?>

<div class="ac-lmu-wrap ac-lmu-entrylist">

	<p class="ac-lmu-entrylist-count">
		<?php
		echo esc_html(
			sprintf(
				/* translators: %d: number of entries */
				_n( '%d Confirmed Entry', '%d Confirmed Entries', $total, 'ac-simgrid-lmu' ),
				$total
			)
		);
		?>
	</p>

	<div class="ac-lmu-table-scroll">
		<table class="ac-lmu-entry-table">
			<thead>
				<tr>
					<th scope="col" class="ac-lmu-col-num">#</th>
					<th scope="col" class="ac-lmu-col-driver"><?php esc_html_e( 'Driver', 'ac-simgrid-lmu' ); ?></th>
					<?php if ( $show_steam_id ) : ?>
						<th scope="col" class="ac-lmu-col-steam"><?php esc_html_e( 'Steam ID', 'ac-simgrid-lmu' ); ?></th>
					<?php endif; ?>
					<?php if ( $show_admin_badge ) : ?>
						<th scope="col" class="ac-lmu-col-admin"><?php esc_html_e( 'Admin', 'ac-simgrid-lmu' ); ?></th>
					<?php endif; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $entries as $i => $entry ) :
					// Normalise driver name from various possible API shapes.
					$driver_name = '';
					if ( ! empty( $entry['user']['name'] ) ) {
						$driver_name = $entry['user']['name'];
					} elseif ( ! empty( $entry['driver']['name'] ) ) {
						$driver_name = $entry['driver']['name'];
					} elseif ( ! empty( $entry['name'] ) ) {
						$driver_name = $entry['name'];
					}

					$steam_id   = $entry['steam_id'] ?? $entry['user']['steam_id'] ?? $entry['driver']['steam_id'] ?? '';
					$is_admin   = ! empty( $entry['is_admin'] ) || ! empty( $entry['server_admin'] );
				?>
				<tr class="ac-lmu-entry-row<?php echo $is_admin && $show_admin_badge ? ' ac-lmu-entry-row--admin' : ''; ?>">
					<td class="ac-lmu-col-num"><?php echo esc_html( $i + 1 ); ?></td>
					<td class="ac-lmu-col-driver"><?php echo esc_html( $driver_name ); ?></td>
					<?php if ( $show_steam_id ) : ?>
						<td class="ac-lmu-col-steam"><?php echo esc_html( $steam_id ); ?></td>
					<?php endif; ?>
					<?php if ( $show_admin_badge ) : ?>
						<td class="ac-lmu-col-admin">
							<?php if ( $is_admin ) : ?>
								<span class="ac-lmu-badge ac-lmu-badge--admin" title="<?php esc_attr_e( 'Server Admin', 'ac-simgrid-lmu' ); ?>">
									<?php esc_html_e( 'Admin', 'ac-simgrid-lmu' ); ?>
								</span>
							<?php endif; ?>
						</td>
					<?php endif; ?>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div><!-- .ac-lmu-table-scroll -->

</div><!-- .ac-lmu-entrylist -->
