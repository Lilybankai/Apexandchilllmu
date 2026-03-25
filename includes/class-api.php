<?php
/**
 * SimGrid API wrapper.
 *
 * All wp_remote_get calls live here. Authentication is read from wp_options
 * on every request — the token is never hardcoded or exposed to the frontend.
 *
 * @package ac-simgrid-lmu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AC_LMU_API {

	const BASE_URL = 'https://www.thesimgrid.com/api/v1/';

	/**
	 * Make an authenticated GET request to the SimGrid API.
	 *
	 * On success  → returns decoded array.
	 * On failure  → returns WP_Error.
	 *
	 * Errors are logged via error_log() and a 2-minute failure transient is
	 * set so the endpoint is not hammered while it is down.
	 *
	 * @param string $endpoint  Relative endpoint path, e.g. 'championships/710'.
	 * @param array  $params    Optional query parameters.
	 * @param string $fail_key  Transient key used to short-circuit repeated calls to a failing endpoint.
	 * @return array|WP_Error
	 */
	public static function get( string $endpoint, array $params = [], string $fail_key = '' ): array|WP_Error {
		// Short-circuit if endpoint recently failed.
		if ( $fail_key && false !== get_transient( 'ac_lmu_fail_' . md5( $fail_key ) ) ) {
			return new WP_Error( 'ac_lmu_api_throttled', __( 'API endpoint temporarily unavailable.', 'ac-simgrid-lmu' ) );
		}

		$token = get_option( 'ac_simgrid_token', '' );

		if ( empty( $token ) ) {
			return new WP_Error( 'ac_lmu_no_token', __( 'SimGrid API token is not configured.', 'ac-simgrid-lmu' ) );
		}

		$url = self::BASE_URL . ltrim( $endpoint, '/' );

		if ( ! empty( $params ) ) {
			$url = add_query_arg( $params, $url );
		}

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
			error_log( '[ac-simgrid-lmu] wp_remote_get error for ' . $endpoint . ': ' . $response->get_error_message() );
			if ( $fail_key ) {
				set_transient( 'ac_lmu_fail_' . md5( $fail_key ), 1, AC_LMU_Cache::TTL_FAILURE );
			}
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );

		if ( 200 !== (int) $code ) {
			$error = new WP_Error(
				'ac_lmu_api_error',
				sprintf(
					/* translators: 1: HTTP status code, 2: endpoint path */
					__( 'SimGrid API returned HTTP %1$s for endpoint %2$s.', 'ac-simgrid-lmu' ),
					$code,
					$endpoint
				)
			);
			error_log( '[ac-simgrid-lmu] HTTP ' . $code . ' for ' . $endpoint );
			if ( $fail_key ) {
				set_transient( 'ac_lmu_fail_' . md5( $fail_key ), 1, AC_LMU_Cache::TTL_FAILURE );
			}
			return $error;
		}

		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		if ( ! is_array( $data ) ) {
			$error = new WP_Error( 'ac_lmu_json_error', __( 'Failed to parse SimGrid API response.', 'ac-simgrid-lmu' ) );
			error_log( '[ac-simgrid-lmu] JSON parse error for ' . $endpoint );
			return $error;
		}

		return $data;
	}

	// -------------------------------------------------------------------------
	// Convenience methods — each one checks cache first, falls back to API.
	// -------------------------------------------------------------------------

	/**
	 * Fetch championship data.
	 */
	public static function get_championship( int $id ): array|WP_Error {
		$key    = AC_LMU_Cache::key_championship( $id );
		$cached = AC_LMU_Cache::get( $key );
		if ( false !== $cached ) {
			return $cached;
		}

		$data = self::get( 'championships/' . $id, [], $key );
		if ( ! is_wp_error( $data ) ) {
			AC_LMU_Cache::set( $key, $data, AC_LMU_Cache::ttl( 'championship' ) );
		}
		return $data;
	}

	/**
	 * Fetch all rounds for a championship.
	 */
	public static function get_rounds( int $championship_id ): array|WP_Error {
		$key    = AC_LMU_Cache::key_rounds( $championship_id );
		$cached = AC_LMU_Cache::get( $key );
		if ( false !== $cached ) {
			return $cached;
		}

		$data = self::get( 'rounds', [ 'championship_id' => $championship_id ], $key );
		if ( ! is_wp_error( $data ) ) {
			AC_LMU_Cache::set( $key, $data, AC_LMU_Cache::ttl( 'rounds' ) );
		}
		return $data;
	}

	/**
	 * Fetch a single race.
	 */
	public static function get_race( int $id ): array|WP_Error {
		$key    = AC_LMU_Cache::key_race( $id );
		$cached = AC_LMU_Cache::get( $key );
		if ( false !== $cached ) {
			return $cached;
		}

		$data = self::get( 'races/' . $id, [], $key );
		if ( ! is_wp_error( $data ) ) {
			AC_LMU_Cache::set( $key, $data, AC_LMU_Cache::ttl( 'race' ) );
		}
		return $data;
	}

	/**
	 * Fetch entrylist for a race.
	 */
	public static function get_entrylist( int $race_id ): array|WP_Error {
		$key    = AC_LMU_Cache::key_entrylist( $race_id );
		$cached = AC_LMU_Cache::get( $key );
		if ( false !== $cached ) {
			return $cached;
		}

		$data = self::get( 'races/' . $race_id . '/entrylist', [], $key );
		if ( ! is_wp_error( $data ) ) {
			AC_LMU_Cache::set( $key, $data, AC_LMU_Cache::ttl( 'entrylist' ) );
		}
		return $data;
	}

	/**
	 * Fetch registrations for a championship.
	 */
	public static function get_registrations( int $championship_id, string $type = 'Championship' ): array|WP_Error {
		$key    = AC_LMU_Cache::key_registrations( $championship_id );
		$cached = AC_LMU_Cache::get( $key );
		if ( false !== $cached ) {
			return $cached;
		}

		$data = self::get(
			'registrations',
			[
				'registerable_type' => $type,
				'registerable_id'   => $championship_id,
			],
			$key
		);
		if ( ! is_wp_error( $data ) ) {
			AC_LMU_Cache::set( $key, $data, AC_LMU_Cache::ttl( 'registrations' ) );
		}
		return $data;
	}

	/**
	 * Fetch a single registration.
	 */
	public static function get_registration( int $id, string $type = 'TeamRegistration' ): array|WP_Error {
		$key    = AC_LMU_Cache::key_registration( $id );
		$cached = AC_LMU_Cache::get( $key );
		if ( false !== $cached ) {
			return $cached;
		}

		$data = self::get( 'registrations/' . $id, [ 'registration_type' => $type ], $key );
		if ( ! is_wp_error( $data ) ) {
			AC_LMU_Cache::set( $key, $data, AC_LMU_Cache::ttl( 'registration' ) );
		}
		return $data;
	}

	/**
	 * Fetch team details.
	 */
	public static function get_team( int $id ): array|WP_Error {
		$key    = AC_LMU_Cache::key_team( $id );
		$cached = AC_LMU_Cache::get( $key );
		if ( false !== $cached ) {
			return $cached;
		}

		$data = self::get( 'teams/' . $id, [], $key );
		if ( ! is_wp_error( $data ) ) {
			AC_LMU_Cache::set( $key, $data, AC_LMU_Cache::ttl( 'team' ) );
		}
		return $data;
	}

	/**
	 * Fetch user/driver profile.
	 */
	public static function get_user( int $id ): array|WP_Error {
		$key    = AC_LMU_Cache::key_user( $id );
		$cached = AC_LMU_Cache::get( $key );
		if ( false !== $cached ) {
			return $cached;
		}

		$data = self::get( 'users/' . $id, [], $key );
		if ( ! is_wp_error( $data ) ) {
			AC_LMU_Cache::set( $key, $data, AC_LMU_Cache::ttl( 'user' ) );
		}
		return $data;
	}

	/**
	 * Fetch season metadata.
	 */
	public static function get_season( int $id ): array|WP_Error {
		$key    = 'ac_lmu_season_' . $id;
		$cached = AC_LMU_Cache::get( $key );
		if ( false !== $cached ) {
			return $cached;
		}

		$data = self::get( 'seasons/' . $id, [], $key );
		if ( ! is_wp_error( $data ) ) {
			AC_LMU_Cache::set( $key, $data, AC_LMU_Cache::ttl( 'championship' ) );
		}
		return $data;
	}
}
