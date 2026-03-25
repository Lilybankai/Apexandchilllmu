<?php
/**
 * Admin settings page for SimGrid LMU integration.
 *
 * Settings > SimGrid LMU
 *
 * @package ac-simgrid-lmu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AC_LMU_Admin {

	const OPTION_TOKEN       = 'ac_simgrid_token';
	const OPTION_DEFAULT_ID  = 'ac_simgrid_default_championship';
	const OPTION_FALLBACK    = 'ac_simgrid_fallback';
	const NONCE_SETTINGS     = 'ac_lmu_settings_nonce';
	const NONCE_CACHE        = 'ac_lmu_cache_nonce';
	const NONCE_TEST         = 'ac_lmu_test_nonce';

	/** TTL override option keys, keyed by data type slug. */
	const TTL_OPTIONS = [
		'championship'  => 'ac_simgrid_ttl_championship',
		'rounds'        => 'ac_simgrid_ttl_rounds',
		'race'          => 'ac_simgrid_ttl_race',
		'entrylist'     => 'ac_simgrid_ttl_entrylist',
		'registrations' => 'ac_simgrid_ttl_registrations',
		'registration'  => 'ac_simgrid_ttl_registration',
		'team'          => 'ac_simgrid_ttl_team',
		'user'          => 'ac_simgrid_ttl_user',
	];

	/**
	 * Register admin hooks.
	 */
	public static function init(): void {
		add_action( 'admin_menu',    [ __CLASS__, 'register_menu' ] );
		add_action( 'admin_init',    [ __CLASS__, 'handle_post_actions' ] );
		add_action( 'admin_notices', [ __CLASS__, 'show_notices' ] );
	}

	// -------------------------------------------------------------------------
	// Menu registration
	// -------------------------------------------------------------------------

	public static function register_menu(): void {
		add_options_page(
			__( 'SimGrid LMU', 'ac-simgrid-lmu' ),
			__( 'SimGrid LMU', 'ac-simgrid-lmu' ),
			'manage_options',
			'ac-simgrid-lmu',
			[ __CLASS__, 'render_page' ]
		);
	}

	// -------------------------------------------------------------------------
	// POST handling
	// -------------------------------------------------------------------------

	public static function handle_post_actions(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Save settings.
		if ( isset( $_POST['ac_lmu_save_settings'] ) ) {
			check_admin_referer( self::NONCE_SETTINGS, 'ac_lmu_nonce' );
			self::save_settings();
			wp_safe_redirect( admin_url( 'options-general.php?page=ac-simgrid-lmu&ac_lmu_msg=saved' ) );
			exit;
		}

		// Clear cache.
		if ( isset( $_POST['ac_lmu_clear_cache'] ) ) {
			check_admin_referer( self::NONCE_CACHE, 'ac_lmu_nonce' );
			$deleted = AC_LMU_Cache::flush_all();
			wp_safe_redirect(
				admin_url( 'options-general.php?page=ac-simgrid-lmu&ac_lmu_msg=cache_cleared&deleted=' . $deleted )
			);
			exit;
		}

		// Connection test — handled via redirect + transient to keep output simple.
		if ( isset( $_POST['ac_lmu_test_connection'] ) ) {
			check_admin_referer( self::NONCE_TEST, 'ac_lmu_nonce' );
			self::run_connection_test();
		}
	}

	private static function save_settings(): void {
		// Bearer token — sanitised as a raw text field; not trimmed to preserve exact token.
		if ( isset( $_POST['ac_simgrid_token'] ) ) {
			update_option( self::OPTION_TOKEN, sanitize_text_field( wp_unslash( $_POST['ac_simgrid_token'] ) ) );
		}

		// Default championship ID.
		if ( isset( $_POST['ac_simgrid_default_championship'] ) ) {
			update_option( self::OPTION_DEFAULT_ID, absint( $_POST['ac_simgrid_default_championship'] ) );
		}

		// Fallback message.
		if ( isset( $_POST['ac_simgrid_fallback'] ) ) {
			update_option( self::OPTION_FALLBACK, sanitize_text_field( wp_unslash( $_POST['ac_simgrid_fallback'] ) ) );
		}

		// TTL overrides.
		foreach ( self::TTL_OPTIONS as $type => $option_name ) {
			if ( isset( $_POST[ $option_name ] ) ) {
				$val = absint( $_POST[ $option_name ] );
				if ( $val > 0 ) {
					update_option( $option_name, $val );
				} else {
					delete_option( $option_name );
				}
			}
		}
	}

	private static function run_connection_test(): void {
		$default_id = absint( get_option( self::OPTION_DEFAULT_ID, 0 ) );

		if ( ! $default_id ) {
			set_transient( 'ac_lmu_test_result', [
				'success' => false,
				'message' => __( 'Please set a Default Championship ID first.', 'ac-simgrid-lmu' ),
			], 60 );
			wp_safe_redirect( admin_url( 'options-general.php?page=ac-simgrid-lmu&ac_lmu_msg=test_done' ) );
			exit;
		}

		// Bypass cache for connection test — use raw API call.
		$token = get_option( self::OPTION_TOKEN, '' );
		$url   = AC_LMU_API::BASE_URL . 'championships/' . $default_id;

		$response = wp_remote_get(
			$url,
			[
				'headers' => [
					'Authorization' => 'Bearer ' . $token,
					'Accept'        => 'application/json',
				],
				'timeout' => 15,
			]
		);

		if ( is_wp_error( $response ) ) {
			set_transient( 'ac_lmu_test_result', [
				'success' => false,
				'message' => $response->get_error_message(),
			], 60 );
		} else {
			$code = wp_remote_retrieve_response_code( $response );
			$body = json_decode( wp_remote_retrieve_body( $response ), true );
			$name = $body['name'] ?? $body['data']['name'] ?? '';

			if ( 200 === (int) $code ) {
				set_transient( 'ac_lmu_test_result', [
					'success' => true,
					/* translators: 1: HTTP code, 2: championship name */
					'message' => sprintf( __( 'HTTP %1$s — Connected. Championship: %2$s', 'ac-simgrid-lmu' ), $code, $name ),
				], 60 );
			} else {
				set_transient( 'ac_lmu_test_result', [
					'success' => false,
					/* translators: 1: HTTP status code */
					'message' => sprintf( __( 'HTTP %1$s — Connection failed. Check your Bearer Token.', 'ac-simgrid-lmu' ), $code ),
				], 60 );
			}
		}

		wp_safe_redirect( admin_url( 'options-general.php?page=ac-simgrid-lmu&ac_lmu_msg=test_done' ) );
		exit;
	}

	// -------------------------------------------------------------------------
	// Admin notices
	// -------------------------------------------------------------------------

	public static function show_notices(): void {
		if ( ! isset( $_GET['page'] ) || 'ac-simgrid-lmu' !== $_GET['page'] ) {
			return;
		}

		$msg = sanitize_text_field( $_GET['ac_lmu_msg'] ?? '' );

		if ( 'saved' === $msg ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'SimGrid LMU settings saved.', 'ac-simgrid-lmu' ) . '</p></div>';
		}

		if ( 'cache_cleared' === $msg ) {
			$deleted = absint( $_GET['deleted'] ?? 0 );
			echo '<div class="notice notice-success is-dismissible"><p>' .
				sprintf(
					/* translators: %d: number of transients deleted */
					esc_html__( 'LMU cache cleared. %d transient(s) deleted.', 'ac-simgrid-lmu' ),
					$deleted
				) . '</p></div>';
		}

		if ( 'test_done' === $msg ) {
			$result = get_transient( 'ac_lmu_test_result' );
			delete_transient( 'ac_lmu_test_result' );

			if ( $result ) {
				$class = $result['success'] ? 'notice-success' : 'notice-error';
				echo '<div class="notice ' . esc_attr( $class ) . ' is-dismissible"><p>' . esc_html( $result['message'] ) . '</p></div>';
			}
		}
	}

	// -------------------------------------------------------------------------
	// Settings page render
	// -------------------------------------------------------------------------

	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$token          = get_option( self::OPTION_TOKEN, '' );
		$default_id     = get_option( self::OPTION_DEFAULT_ID, '' );
		$fallback       = get_option( self::OPTION_FALLBACK, '' );
		$ttl_defaults   = [
			'championship'  => AC_LMU_Cache::TTL_CHAMPIONSHIP,
			'rounds'        => AC_LMU_Cache::TTL_ROUNDS,
			'race'          => AC_LMU_Cache::TTL_RACE,
			'entrylist'     => AC_LMU_Cache::TTL_ENTRYLIST,
			'registrations' => AC_LMU_Cache::TTL_REGISTRATIONS,
			'registration'  => AC_LMU_Cache::TTL_REGISTRATION,
			'team'          => AC_LMU_Cache::TTL_TEAM,
			'user'          => AC_LMU_Cache::TTL_USER,
		];
		?>
		<div class="wrap ac-lmu-admin-wrap">
			<h1><?php esc_html_e( 'SimGrid LMU Settings', 'ac-simgrid-lmu' ); ?></h1>

			<form method="post" action="">
				<?php wp_nonce_field( self::NONCE_SETTINGS, 'ac_lmu_nonce' ); ?>

				<table class="form-table" role="presentation">

					<tr>
						<th scope="row">
							<label for="ac_simgrid_token"><?php esc_html_e( 'SimGrid Bearer Token', 'ac-simgrid-lmu' ); ?></label>
						</th>
						<td>
							<input
								type="password"
								id="ac_simgrid_token"
								name="ac_simgrid_token"
								value="<?php echo esc_attr( $token ); ?>"
								class="regular-text"
								autocomplete="new-password"
							/>
							<p class="description"><?php esc_html_e( 'Your SimGrid API Bearer Token. Never shared or exposed to the frontend.', 'ac-simgrid-lmu' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="ac_simgrid_default_championship"><?php esc_html_e( 'Default Championship ID', 'ac-simgrid-lmu' ); ?></label>
						</th>
						<td>
							<input
								type="number"
								id="ac_simgrid_default_championship"
								name="ac_simgrid_default_championship"
								value="<?php echo esc_attr( $default_id ); ?>"
								class="small-text"
								min="1"
							/>
							<p class="description"><?php esc_html_e( 'Used as default when shortcodes are placed without an explicit ID attribute.', 'ac-simgrid-lmu' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="ac_simgrid_fallback"><?php esc_html_e( 'Fallback Message', 'ac-simgrid-lmu' ); ?></label>
						</th>
						<td>
							<input
								type="text"
								id="ac_simgrid_fallback"
								name="ac_simgrid_fallback"
								value="<?php echo esc_attr( $fallback ); ?>"
								class="large-text"
								placeholder="<?php esc_attr_e( 'League data is temporarily unavailable. Please check back soon.', 'ac-simgrid-lmu' ); ?>"
							/>
							<p class="description"><?php esc_html_e( 'Displayed when API data is unavailable.', 'ac-simgrid-lmu' ); ?></p>
						</td>
					</tr>

				</table>

				<h2><?php esc_html_e( 'Cache TTL Overrides (seconds)', 'ac-simgrid-lmu' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Leave blank to use the default TTL shown in the placeholder. Enter a number to override.', 'ac-simgrid-lmu' ); ?></p>

				<table class="form-table" role="presentation">
					<?php foreach ( self::TTL_OPTIONS as $type => $option_name ) : ?>
						<tr>
							<th scope="row">
								<label for="<?php echo esc_attr( $option_name ); ?>">
									<?php echo esc_html( ucfirst( $type ) ); ?>
								</label>
							</th>
							<td>
								<input
									type="number"
									id="<?php echo esc_attr( $option_name ); ?>"
									name="<?php echo esc_attr( $option_name ); ?>"
									value="<?php echo esc_attr( get_option( $option_name, '' ) ); ?>"
									class="small-text"
									min="60"
									placeholder="<?php echo esc_attr( $ttl_defaults[ $type ] ); ?>"
								/>
								<span class="description">
									<?php
									echo esc_html(
										sprintf(
											/* translators: default TTL in seconds */
											__( 'Default: %d s', 'ac-simgrid-lmu' ),
											$ttl_defaults[ $type ]
										)
									);
									?>
								</span>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>

				<p class="submit">
					<button type="submit" name="ac_lmu_save_settings" class="button button-primary">
						<?php esc_html_e( 'Save Settings', 'ac-simgrid-lmu' ); ?>
					</button>
				</p>
			</form>

			<hr />

			<h2><?php esc_html_e( 'Admin Tools', 'ac-simgrid-lmu' ); ?></h2>

			<div class="ac-lmu-admin-tools">

				<form method="post" action="" style="display:inline-block; margin-right: 16px;">
					<?php wp_nonce_field( self::NONCE_CACHE, 'ac_lmu_nonce' ); ?>
					<button type="submit" name="ac_lmu_clear_cache" class="button button-secondary">
						<?php esc_html_e( 'Clear All LMU Cache', 'ac-simgrid-lmu' ); ?>
					</button>
				</form>

				<form method="post" action="" style="display:inline-block;">
					<?php wp_nonce_field( self::NONCE_TEST, 'ac_lmu_nonce' ); ?>
					<button type="submit" name="ac_lmu_test_connection" class="button button-secondary">
						<?php esc_html_e( 'Test API Connection', 'ac-simgrid-lmu' ); ?>
					</button>
				</form>

			</div>

		</div><!-- .ac-lmu-admin-wrap -->
		<?php
	}
}
