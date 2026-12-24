<?php
defined( 'ABSPATH' ) || exit;

/** Bot protection that also works on pages served from cache for days. */
class ITCMSGR_NL_Guard {

	const CLOUDFLARE = array( '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22', '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32' );

	/** Short-lived signed stamp. The form asks for it when a visitor starts typing. */
	public static function stamp() {
		$time = time();
		return $time . '.' . hash_hmac( 'sha256', 'itcmsgr_nl|' . $time, wp_salt( 'nonce' ) );
	}

	/** $in: the request, without slashes. */
	public static function stamp_ok( $in ) {
		$parts = explode( '.', isset( $in['stamp'] ) && is_string( $in['stamp'] ) ? $in['stamp'] : '' );
		if ( 2 !== count( $parts ) || ! ctype_digit( $parts[0] ) ) {
			return false;
		}
		$age = time() - (int) $parts[0];
		return $age >= 1 && $age <= HOUR_IN_SECONDS && hash_equals( hash_hmac( 'sha256', 'itcmsgr_nl|' . $parts[0], wp_salt( 'nonce' ) ), $parts[1] );
	}

	/** The hidden field that only bots fill. */
	public static function trap() {
		return '<div class="itcmsgr-nl-hp" aria-hidden="true"><label>Website <input type="text" name="itcmsgr_nl_website" tabindex="-1" autocomplete="off"></label></div>';
	}

	/** Address to store, or null when the settings say not to keep it. */
	public static function ip_to_keep() {
		return ITCMSGR_NL_Options::get( 'gdpr', 'store_ip_address' ) ? self::ip() : null;
	}

	/** Visitor address. Proxy headers count only when the request really came from the proxy. */
	public static function ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
		if ( 'cloudflare' === ITCMSGR_NL_Options::get( 'security', 'proxy' ) && ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) && self::in_ranges( $ip, self::CLOUDFLARE ) ) {
			$ip = trim( (string) $_SERVER['HTTP_CF_CONNECTING_IP'] );
		}
		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
	}

	public static function in_ranges( $ip, $ranges ) {
		$addr = filter_var( $ip, FILTER_VALIDATE_IP ) ? inet_pton( $ip ) : false;
		if ( false === $addr ) {
			return false;
		}
		foreach ( $ranges as $range ) {
			list( $net, $bits ) = explode( '/', $range );
			$net = inet_pton( $net );
			if ( strlen( $net ) !== strlen( $addr ) ) {
				continue;
			}
			$bytes = intdiv( (int) $bits, 8 );
			$rest  = (int) $bits % 8;
			$mask  = $rest ? 0xFF << ( 8 - $rest ) & 0xFF : 0;
			if ( substr( $addr, 0, $bytes ) === substr( $net, 0, $bytes ) && ( ! $rest || ( ord( $addr[ $bytes ] ) & $mask ) === ( ord( $net[ $bytes ] ) & $mask ) ) ) {
				return true;
			}
		}
		return false;
	}

	/** Counts one public request. False when this visitor has made too many this hour. */
	public static function visitor_allowed() {
		$ip = self::ip();
		if ( strpos( $ip, ':' ) !== false ) { // one IPv6 customer owns a whole /64
			$ip = bin2hex( substr( inet_pton( $ip ), 0, 8 ) );
		}
		return self::hit( 'v' . $ip, max( 1, absint( ITCMSGR_NL_Options::get( 'security', 'per_hour' ) ) ), 'limit' );
	}

	/** Safety net for the reputation of the mail server. */
	public static function site_allowed() {
		return self::hit( 'site', max( 1, absint( ITCMSGR_NL_Options::get( 'security', 'site_per_hour' ) ) ), 'site_limit' );
	}

	/** Atomic counter in the options table, so parallel requests cannot pass the limit. */
	private static function hit( $what, $limit, $event ) {
		global $wpdb;
		$name = '_itcmsgr_nl_hit_' . gmdate( 'YmdH' ) . '_' . substr( hash_hmac( 'sha256', $what, wp_salt( 'nonce' ) ), 0, 20 );
		// LAST_INSERT_ID(expr) hands back the value this very query wrote. One affected row means a new counter.
		$rows = $wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, '1', 'off') ON DUPLICATE KEY UPDATE option_value = LAST_INSERT_ID(option_value + 1)", $name ) );
		$count = $rows ? ( 1 === (int) $rows ? 1 : (int) $wpdb->insert_id ) : 0;
		if ( $count === $limit + 1 ) { // one line per hour, so an attack cannot fill the log
			ITCMSGR_NL_Store::note( $event );
		}
		return $count && $count <= $limit;
	}

	public static function forget_old_hits() {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND option_name < %s", $wpdb->esc_like( '_itcmsgr_nl_hit_' ) . '%', '_itcmsgr_nl_hit_' . gmdate( 'YmdH', time() - HOUR_IN_SECONDS ) ) );
	}
}
add_action( 'itcmsgr_nl_daily', array( 'ITCMSGR_NL_Guard', 'forget_old_hits' ) );
