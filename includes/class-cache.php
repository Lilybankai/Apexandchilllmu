<?php
/**
 * Transient cache layer for SimGrid LMU data.
 *
 * @package ac-simgrid-lmu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AC_LMU_Cache {

	// Default TTLs in seconds.
	const TTL_CHAMPIONSHIP  = 3600;        // 1 hour
	const TTL_ROUNDS        = 3600;        // 1 hour
	const TTL_RACE          = 1800;        // 30 minutes
	const TTL_ENTRYLIST     = 900;         // 15 minutes
	const TTL_REGISTRATIONS = 1800;        // 30 minutes
	const TTL_REGISTRATION  = 3600;        // 1 hour
	const TTL_TEAM          = 7200;        // 2 hours
	const TTL_USER          = 7200;        // 2 hours
	const TTL_FAILURE       = 120;         // 2 minutes for error states

	/**
	 * Get a value from the transient cache.
	 *
	 * @param string $key Cache key.
	 * @return mixed|false Cached value or false if not found.
	 */
	public static function get( string $key ) {
		return get_transient( $key );
	}

	/**
	 * Store a value in the transient cache.
	 *
	 * @param string $key   Cache key.
	 * @param mixed  $value Value to store.
	 * @param int    $ttl   Time-to-live in seconds.
	 * @return bool
	 */
	public static function set( string $key, mixed $value, int $ttl ): bool {
		return set_transient( $key, $value, $ttl );
	}

	/**
	 * Delete a single transient by key.
	 *
	 * @param string $key Cache key.
	 * @return bool
	 */
	public static function delete( string $key ): bool {
		return delete_transient( $key );
	}

	/**
	 * Clear all ac_lmu_* transients from the database.
	 *
	 * @return int Number of transients deleted.
	 */
	public static function flush_all(): int {
		global $wpdb;

		// Transient keys are stored with _transient_ prefix in wp_options.
		$rows = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options}
				 WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_ac_lmu_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_ac_lmu_' ) . '%'
			)
		);

		$deleted = 0;
		foreach ( $rows as $option_name ) {
			// Strip the _transient_ prefix to get the real key.
			$key = preg_replace( '/^_transient_(timeout_)?/', '', $option_name );
			if ( delete_transient( $key ) ) {
				$deleted++;
			}
		}

		return $deleted;
	}

	/**
	 * Get the effective TTL for a data type, respecting admin overrides.
	 *
	 * @param string $type One of: championship, rounds, race, entrylist, registrations, registration, team, user.
	 * @return int TTL in seconds.
	 */
	public static function ttl( string $type ): int {
		$override_key = 'ac_simgrid_ttl_' . $type;
		$override     = get_option( $override_key );

		if ( ! empty( $override ) && is_numeric( $override ) && (int) $override > 0 ) {
			return (int) $override;
		}

		$defaults = [
			'championship'  => self::TTL_CHAMPIONSHIP,
			'rounds'        => self::TTL_ROUNDS,
			'race'          => self::TTL_RACE,
			'entrylist'     => self::TTL_ENTRYLIST,
			'registrations' => self::TTL_REGISTRATIONS,
			'registration'  => self::TTL_REGISTRATION,
			'team'          => self::TTL_TEAM,
			'user'          => self::TTL_USER,
		];

		return $defaults[ $type ] ?? 3600;
	}

	/**
	 * Get cache key for championship data.
	 */
	public static function key_championship( int $id ): string {
		return 'ac_lmu_champ_' . $id;
	}

	/**
	 * Get cache key for rounds data.
	 */
	public static function key_rounds( int $championship_id ): string {
		return 'ac_lmu_rounds_' . $championship_id;
	}

	/**
	 * Get cache key for race data.
	 */
	public static function key_race( int $id ): string {
		return 'ac_lmu_race_' . $id;
	}

	/**
	 * Get cache key for entrylist data.
	 */
	public static function key_entrylist( int $race_id ): string {
		return 'ac_lmu_entrylist_' . $race_id;
	}

	/**
	 * Get cache key for registrations list data.
	 */
	public static function key_registrations( int $champ_id ): string {
		return 'ac_lmu_regs_' . $champ_id;
	}

	/**
	 * Get cache key for a single registration.
	 */
	public static function key_registration( int $id ): string {
		return 'ac_lmu_reg_' . $id;
	}

	/**
	 * Get cache key for team data.
	 */
	public static function key_team( int $id ): string {
		return 'ac_lmu_team_' . $id;
	}

	/**
	 * Get cache key for user/driver data.
	 */
	public static function key_user( int $id ): string {
		return 'ac_lmu_user_' . $id;
	}
}
