<?php
/**
 * Championship overview template.
 *
 * Variables available:
 *   $data         array   Championship data from SimGrid API.
 *   $show_season  bool    Whether to show season info.
 *   $show_status  bool    Whether to show active/completed badge.
 *
 * @package ac-simgrid-lmu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Normalise common API response shapes.
$champ = $data['data'] ?? $data;

$name        = esc_html( $champ['name'] ?? '' );
$status      = strtolower( $champ['status'] ?? $champ['state'] ?? '' );
$season_name = esc_html( $champ['season']['name'] ?? $champ['season_name'] ?? '' );
$season_no   = esc_html( $champ['season']['number'] ?? $champ['season_number'] ?? '' );
?>
<div class="ac-lmu-wrap ac-lmu-championship">

	<div class="ac-lmu-champ-header">
		<h2 class="ac-lmu-champ-title"><?php echo $name; ?></h2>

		<?php if ( $show_status && $status ) : ?>
			<span class="ac-lmu-badge ac-lmu-badge--<?php echo esc_attr( $status ); ?>">
				<?php echo esc_html( ucfirst( $status ) ); ?>
			</span>
		<?php endif; ?>
	</div>

	<?php if ( $show_season && ( $season_name || $season_no ) ) : ?>
		<div class="ac-lmu-champ-meta">
			<?php if ( $season_no ) : ?>
				<span class="ac-lmu-champ-season-number">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: season number */
							__( 'Season %s', 'ac-simgrid-lmu' ),
							$season_no
						)
					);
					?>
				</span>
			<?php endif; ?>
			<?php if ( $season_name ) : ?>
				<span class="ac-lmu-champ-season-name"><?php echo $season_name; ?></span>
			<?php endif; ?>
		</div>
	<?php endif; ?>

</div><!-- .ac-lmu-championship -->
