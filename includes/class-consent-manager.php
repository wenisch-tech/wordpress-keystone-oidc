<?php
/**
 * Remembered consent: the scopes a user approved for a client.
 *
 * Stored in user meta (no extra table): client_id => array( 'scope' => 'openid email', 'granted_at' => timestamp ).
 *
 * @package Keystone_OIDC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class KEYSTONE_OIDC_Consent_Manager {

	const META_KEY = 'keystone_oidc_consents';

	/**
	 * All remembered approvals of a user.
	 *
	 * @param int $user_id User ID.
	 * @return array client_id => array( 'scope' => string, 'granted_at' => int )
	 */
	public static function get( $user_id ) {
		$consents = get_user_meta( (int) $user_id, self::META_KEY, true );
		return is_array( $consents ) ? $consents : array();
	}

	/**
	 * Split a scope string into a unique list.
	 *
	 * @param string $scope Space-separated scopes.
	 * @return string[]
	 */
	private static function split( $scope ) {
		return array_values( array_unique( array_filter( explode( ' ', (string) $scope ) ) ) );
	}

	/**
	 * Whether every requested scope was approved before.
	 *
	 * @param int    $user_id   User ID.
	 * @param string $client_id Client ID.
	 * @param string $scope     Requested scope string.
	 * @return bool
	 */
	public static function covers( $user_id, $client_id, $scope ) {
		$consents = self::get( $user_id );
		if ( empty( $consents[ $client_id ]['scope'] ) ) {
			return false;
		}
		$requested = self::split( $scope );
		return $requested && ! array_diff( $requested, self::split( $consents[ $client_id ]['scope'] ) );
	}

	/**
	 * Remember an approval. Scopes approved earlier are kept.
	 *
	 * @param int    $user_id   User ID.
	 * @param string $client_id Client ID.
	 * @param string $scope     Approved scope string.
	 */
	public static function grant( $user_id, $client_id, $scope ) {
		$consents = self::get( $user_id );
		$previous = isset( $consents[ $client_id ]['scope'] ) ? self::split( $consents[ $client_id ]['scope'] ) : array();

		$consents[ $client_id ] = array(
			'scope'      => implode( ' ', array_unique( array_merge( $previous, self::split( $scope ) ) ) ),
			'granted_at' => time(),
		);
		update_user_meta( (int) $user_id, self::META_KEY, $consents );
	}

	/**
	 * Forget a user's approvals.
	 *
	 * @param int         $user_id   User ID.
	 * @param string|null $client_id Client ID, or null for all clients.
	 */
	public static function revoke( $user_id, $client_id = null ) {
		if ( null === $client_id ) {
			delete_user_meta( (int) $user_id, self::META_KEY );
			return;
		}
		$consents = self::get( $user_id );
		if ( isset( $consents[ $client_id ] ) ) {
			unset( $consents[ $client_id ] );
			if ( $consents ) {
				update_user_meta( (int) $user_id, self::META_KEY, $consents );
			} else {
				delete_user_meta( (int) $user_id, self::META_KEY );
			}
		}
	}

	/**
	 * Forget the approvals of every user for one client.
	 *
	 * @param string $client_id Client ID.
	 */
	public static function revoke_client( $client_id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$user_ids = $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = %s", self::META_KEY ) );
		foreach ( $user_ids as $user_id ) {
			self::revoke( (int) $user_id, $client_id );
		}
	}

	/**
	 * Remove all remembered approvals (used on uninstall).
	 */
	public static function delete_all() {
		delete_metadata( 'user', 0, self::META_KEY, '', true );
	}
}
