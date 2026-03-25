<?php
/**
 * Registers all [lmu_*] shortcodes.
 *
 * @package ac-simgrid-lmu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AC_LMU_Shortcodes {

	/**
	 * Register all shortcodes. Called from the plugin bootstrap.
	 */
	public static function init(): void {
		add_shortcode( 'lmu_championship',  [ __CLASS__, 'championship' ] );
		add_shortcode( 'lmu_schedule',      [ __CLASS__, 'schedule' ] );
		add_shortcode( 'lmu_entrylist',     [ __CLASS__, 'entrylist' ] );
		add_shortcode( 'lmu_registrations', [ __CLASS__, 'registrations' ] );
		add_shortcode( 'lmu_race',          [ __CLASS__, 'race' ] );
		add_shortcode( 'lmu_next_race',     [ __CLASS__, 'next_race' ] );
	}

	// -------------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------------

	/**
	 * Return the configured fallback message.
	 */
	private static function fallback( string $override = '' ): string {
		if ( ! empty( $override ) ) {
			return '<div class="ac-lmu-wrap ac-lmu-error">' . esc_html( $override ) . '</div>';
		}
		$msg = get_option( 'ac_simgrid_fallback', __( 'League data is temporarily unavailable. Please check back soon.', 'ac-simgrid-lmu' ) );
		return '<div class="ac-lmu-wrap ac-lmu-error">' . esc_html( $msg ) . '</div>';
	}

	/**
	 * Resolve a championship ID from shortcode attributes, falling back to the
	 * default saved in settings.
	 */
	private static function resolve_championship_id( array $atts, string $attr = 'id' ): int {
		if ( ! empty( $atts[ $attr ] ) && is_numeric( $atts[ $attr ] ) ) {
			return absint( $atts[ $attr ] );
		}
		return absint( get_option( 'ac_simgrid_default_championship', 0 ) );
	}

	/**
	 * Parse a boolean shortcode attribute ('true'/'false'/1/0).
	 */
	private static function bool_attr( mixed $value, bool $default = true ): bool {
		if ( ! isset( $value ) || '' === $value ) {
			return $default;
		}
		if ( is_bool( $value ) ) {
			return $value;
		}
		return in_array( strtolower( (string) $value ), [ 'true', '1', 'yes' ], true );
	}

	/**
	 * Load a template file with provided variables in scope.
	 *
	 * @param string $template Template file name (without .php).
	 * @param array  $vars     Variables to extract into template scope.
	 * @return string Rendered HTML.
	 */
	private static function render_template( string $template, array $vars = [] ): string {
		$file = AC_LMU_PLUGIN_DIR . 'templates/' . $template . '.php';

		if ( ! file_exists( $file ) ) {
			return self::fallback( 'Template not found: ' . $template );
		}

		ob_start();
		// phpcs:ignore WordPress.PHP.DontExtract.extract_extract
		extract( $vars, EXTR_SKIP );
		include $file;
		return ob_get_clean();
	}

	// -------------------------------------------------------------------------
	// Shortcode handlers
	// -------------------------------------------------------------------------

	/**
	 * [lmu_championship id="710"]
	 */
	public static function championship( array|string $atts ): string {
		$atts = shortcode_atts(
			[
				'id'          => '',
				'show_season' => 'true',
				'show_status' => 'true',
			],
			(array) $atts,
			'lmu_championship'
		);

		$id = self::resolve_championship_id( $atts );
		if ( ! $id ) {
			return self::fallback();
		}

		$data = AC_LMU_API::get_championship( $id );
		if ( is_wp_error( $data ) ) {
			return self::fallback();
		}

		return self::render_template(
			'championship',
			[
				'data'         => $data,
				'show_season'  => self::bool_attr( $atts['show_season'] ),
				'show_status'  => self::bool_attr( $atts['show_status'] ),
			]
		);
	}

	/**
	 * [lmu_schedule championship_id="710"]
	 */
	public static function schedule( array|string $atts ): string {
		$atts = shortcode_atts(
			[
				'championship_id'     => '',
				'show_results_badge'  => 'true',
				'date_format'         => 'd M Y H:i',
				'limit'               => '',
			],
			(array) $atts,
			'lmu_schedule'
		);

		$championship_id = self::resolve_championship_id( $atts, 'championship_id' );
		if ( ! $championship_id ) {
			return self::fallback();
		}

		$rounds = AC_LMU_API::get_rounds( $championship_id );
		if ( is_wp_error( $rounds ) ) {
			return self::fallback();
		}

		// Normalise — API may wrap in 'data' key.
		$rounds = self::extract_data( $rounds );

		if ( ! empty( $atts['limit'] ) && is_numeric( $atts['limit'] ) ) {
			$rounds = array_slice( $rounds, 0, absint( $atts['limit'] ) );
		}

		return self::render_template(
			'schedule',
			[
				'rounds'              => $rounds,
				'show_results_badge'  => self::bool_attr( $atts['show_results_badge'] ),
				'date_format'         => sanitize_text_field( $atts['date_format'] ),
			]
		);
	}

	/**
	 * [lmu_entrylist race_id="12322"]
	 */
	public static function entrylist( array|string $atts ): string {
		$atts = shortcode_atts(
			[
				'race_id'          => '',
				'show_steam_id'    => 'false',
				'show_admin_badge' => 'false',
			],
			(array) $atts,
			'lmu_entrylist'
		);

		$race_id = absint( sanitize_text_field( $atts['race_id'] ) );
		if ( ! $race_id ) {
			return self::fallback();
		}

		$entries = AC_LMU_API::get_entrylist( $race_id );
		if ( is_wp_error( $entries ) ) {
			return self::fallback();
		}

		$entries = self::extract_data( $entries );

		return self::render_template(
			'entrylist',
			[
				'entries'          => $entries,
				'race_id'          => $race_id,
				'show_steam_id'    => self::bool_attr( $atts['show_steam_id'], false ),
				'show_admin_badge' => self::bool_attr( $atts['show_admin_badge'], false ),
			]
		);
	}

	/**
	 * [lmu_registrations championship_id="710"]
	 */
	public static function registrations( array|string $atts ): string {
		$atts = shortcode_atts(
			[
				'championship_id' => '',
				'type'            => 'Championship',
				'show_drivers'    => 'true',
				'active_only'     => 'true',
			],
			(array) $atts,
			'lmu_registrations'
		);

		$championship_id = self::resolve_championship_id( $atts, 'championship_id' );
		if ( ! $championship_id ) {
			return self::fallback();
		}

		$type = sanitize_text_field( $atts['type'] );
		$regs = AC_LMU_API::get_registrations( $championship_id, $type );
		if ( is_wp_error( $regs ) ) {
			return self::fallback();
		}

		$regs        = self::extract_data( $regs );
		$active_only = self::bool_attr( $atts['active_only'] );

		if ( $active_only ) {
			$regs = array_values(
				array_filter(
					$regs,
					static fn( $r ) => ! empty( $r['active'] ) || ! empty( $r['status'] ) && 'active' === strtolower( $r['status'] )
				)
			);
		}

		return self::render_template(
			'registrations',
			[
				'registrations' => $regs,
				'show_drivers'  => self::bool_attr( $atts['show_drivers'] ),
			]
		);
	}

	/**
	 * [lmu_race id="12322"]
	 */
	public static function race( array|string $atts ): string {
		$atts = shortcode_atts(
			[
				'id'          => '',
				'date_format' => 'd M Y H:i',
			],
			(array) $atts,
			'lmu_race'
		);

		$race_id = absint( sanitize_text_field( $atts['id'] ) );
		if ( ! $race_id ) {
			return self::fallback();
		}

		$race = AC_LMU_API::get_race( $race_id );
		if ( is_wp_error( $race ) ) {
			return self::fallback();
		}

		return self::render_template(
			'schedule',
			[
				'rounds'             => [ $race ],
				'show_results_badge' => true,
				'date_format'        => sanitize_text_field( $atts['date_format'] ),
				'single_race'        => true,
			]
		);
	}

	/**
	 * [lmu_next_race championship_id="710"]
	 *
	 * Auto-fetches the next upcoming (not yet ended) race in a championship.
	 */
	public static function next_race( array|string $atts ): string {
		$atts = shortcode_atts(
			[
				'championship_id' => '',
				'date_format'     => 'd M Y H:i',
			],
			(array) $atts,
			'lmu_next_race'
		);

		$championship_id = self::resolve_championship_id( $atts, 'championship_id' );
		if ( ! $championship_id ) {
			return self::fallback();
		}

		$rounds = AC_LMU_API::get_rounds( $championship_id );
		if ( is_wp_error( $rounds ) ) {
			return self::fallback();
		}

		$rounds = self::extract_data( $rounds );
		$now    = time();
		$next   = null;

		foreach ( $rounds as $round ) {
			// Skip races that have already ended.
			if ( ! empty( $round['ended'] ) ) {
				continue;
			}

			// Look for a starts_at / scheduled_at / date field.
			$start_ts = self::parse_round_timestamp( $round );

			if ( $start_ts && $start_ts >= $now ) {
				if ( null === $next || $start_ts < self::parse_round_timestamp( $next ) ) {
					$next = $round;
				}
			}
		}

		if ( null === $next ) {
			return self::fallback( __( 'No upcoming races found.', 'ac-simgrid-lmu' ) );
		}

		return self::render_template(
			'schedule',
			[
				'rounds'             => [ $next ],
				'show_results_badge' => false,
				'date_format'        => sanitize_text_field( $atts['date_format'] ),
				'single_race'        => true,
			]
		);
	}

	// -------------------------------------------------------------------------
	// Private utilities
	// -------------------------------------------------------------------------

	/**
	 * Extract items array from an API response that may be wrapped in a 'data' key.
	 */
	private static function extract_data( array $response ): array {
		if ( isset( $response['data'] ) && is_array( $response['data'] ) ) {
			return $response['data'];
		}
		// If the response itself looks like a list of items, return as-is.
		if ( isset( $response[0] ) || empty( $response ) ) {
			return $response;
		}
		// Single item wrapped — return wrapped in array for unified loops.
		return [ $response ];
	}

	/**
	 * Attempt to parse a Unix timestamp from common date fields in a round/race array.
	 */
	private static function parse_round_timestamp( array $round ): int {
		foreach ( [ 'starts_at', 'scheduled_at', 'date', 'start_time' ] as $field ) {
			if ( ! empty( $round[ $field ] ) ) {
				$ts = strtotime( $round[ $field ] );
				if ( false !== $ts ) {
					return $ts;
				}
			}
		}
		return 0;
	}
}
