<?php
defined( 'ABSPATH' ) || exit;

/** All access to the subscribers table. Dates are stored in UTC. */
class ITCMSGR_NL_Store {

	const STATUSES = array( 'pending', 'confirmed', 'unsubscribed', 'bounced', 'complaint' );

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'itcmsgr_newsletter_subscribers';
	}

	/** The consent registry: one row for every event, never changed afterwards. */
	public static function log_table() {
		global $wpdb;
		return $wpdb->prefix . 'itcmsgr_newsletter_log';
	}

	/** $event: requested, confirmed, unsubscribed, bounced, complaint. */
	public static function log( $event, $row ) {
		global $wpdb;
		return $row && $wpdb->insert( self::log_table(), array( 'subscriber_id' => $row->id, 'event' => $event, 'source' => $row->subscription_type, 'consent_text' => $row->consent_text, 'ip_address' => in_array( $event, array( 'resent', 'bounced', 'complaint' ), true ) ? null : ITCMSGR_NL_Guard::ip_to_keep(), 'user_id' => get_current_user_id(), 'happened_at' => self::now() ) );
	}

	/** What happened around the list, not proof of consent. Deleted after some days. */
	const TECHNICAL = array( 'limit', 'site_limit', 'mail_failed', 'link_sent' );

	/** A technical event. Never holds the email of someone who is not on the list. */
	public static function note( $event, $source = '', $id = 0 ) {
		global $wpdb;
		$wpdb->insert( self::log_table(), array( 'subscriber_id' => (int) $id, 'event' => $event, 'source' => substr( $source, 0, 32 ), 'ip_address' => ITCMSGR_NL_Guard::ip_to_keep(), 'user_id' => get_current_user_id(), 'happened_at' => self::now() ) );
	}

	private static function log_where( $args ) {
		global $wpdb;
		$where = '1=1';
		if ( ! empty( $args['event'] ) ) {
			$where .= $wpdb->prepare( ' AND l.event = %s', $args['event'] );
		}
		if ( ! empty( $args['search'] ) ) {
			$like   = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where .= $wpdb->prepare( ' AND ( s.subscriber_email LIKE %s OR l.ip_address LIKE %s )', $like, $like );
		}
		return ' FROM ' . self::log_table() . ' l LEFT JOIN ' . self::table() . ' s ON s.id = l.subscriber_id WHERE ' . $where;
	}

	/** Newest first. */
	public static function log_rows( $args, $limit, $offset = 0 ) {
		global $wpdb;
		return $wpdb->get_results( 'SELECT l.*, s.subscriber_email' . self::log_where( $args ) . $wpdb->prepare( ' ORDER BY l.id DESC LIMIT %d OFFSET %d', $limit, $offset ) );
	}

	public static function log_count( $args = array() ) {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*)' . self::log_where( $args ) );
	}

	/** Deletes old technical events. The history of consent stays as long as the subscriber exists. */
	public static function log_clean( $days ) {
		global $wpdb;
		return (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . self::log_table() . " WHERE event IN ('" . implode( "','", self::TECHNICAL ) . "') AND happened_at < %s", gmdate( 'Y-m-d H:i:s', time() - absint( $days ) * DAY_IN_SECONDS ) ) );
	}

	public static function history( $id ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::log_table() . ' WHERE subscriber_id = %d ORDER BY id', $id ) );
	}

	public static function now() {
		return gmdate( 'Y-m-d H:i:s' );
	}

	public static function install() {
		global $wpdb;
		$table = self::table();
		$wpdb->query( "CREATE TABLE IF NOT EXISTS $table (
			id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
			subscriber_email VARCHAR(200) NOT NULL,
			subscription_type VARCHAR(32) NOT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'pending',
			confirmation_token VARCHAR(64) DEFAULT NULL,
			token_expires DATETIME DEFAULT NULL,
			unsubscribe_token VARCHAR(64) DEFAULT NULL,
			ip_address VARCHAR(45) DEFAULT NULL,
			consent_text TEXT DEFAULT NULL,
			confirmed_at DATETIME DEFAULT NULL,
			unsubscribed_at DATETIME DEFAULT NULL,
			coupon_code VARCHAR(64) DEFAULT NULL,
			last_sent_at DATETIME DEFAULT NULL,
			send_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
			timestamp DATETIME DEFAULT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY email (subscriber_email),
			KEY confirmation_token (confirmation_token),
			KEY unsubscribe_token (unsubscribe_token),
			KEY status (status)
		) " . $wpdb->get_charset_collate() );
		$log = self::log_table();
		$wpdb->query( "CREATE TABLE IF NOT EXISTS $log (
			id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
			subscriber_id INT(11) UNSIGNED NOT NULL,
			event VARCHAR(20) NOT NULL,
			source VARCHAR(32) DEFAULT NULL,
			consent_text TEXT DEFAULT NULL,
			ip_address VARCHAR(45) DEFAULT NULL,
			user_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			happened_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			KEY subscriber_id (subscriber_id)
		) " . $wpdb->get_charset_collate() );
		$ok = true;
		foreach ( array( $table, $log ) as $name ) {
			$ok = $ok && $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $name ) ) ) === $name;
		}
		if ( $ok ) {
			update_option( 'itcmsgr_nl_db_version', ITCMSGR_NL_DB_VERSION );
		}
		return $ok;
	}

	public static function token() {
		return bin2hex( random_bytes( 32 ) );
	}

	public static function by_email( $email ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . " WHERE subscriber_email = %s", $email ) );
	}

	public static function by_id( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ) );
	}

	/** $column is one of our two token columns, never user input. */
	public static function by_token( $column, $token ) {
		global $wpdb;
		$column = 'confirmation_token' === $column ? 'confirmation_token' : 'unsubscribe_token';
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . " WHERE $column = %s", $token ) );
	}

	public static function insert( $data ) {
		global $wpdb;
		$data += array( 'unsubscribe_token' => self::token(), 'timestamp' => self::now() );
		return $wpdb->insert( self::table(), $data ) ? (int) $wpdb->insert_id : 0;
	}

	public static function update( $id, $data ) {
		global $wpdb;
		return false !== $wpdb->update( self::table(), $data, array( 'id' => (int) $id ) );
	}

	public static function delete( $ids ) {
		global $wpdb;
		$ids = array_filter( array_map( 'absint', (array) $ids ) );
		if ( ! $ids ) {
			return 0;
		}
		$in = ' IN (' . implode( ',', $ids ) . ')';
		$wpdb->query( 'DELETE FROM ' . self::log_table() . ' WHERE subscriber_id' . $in );
		return (int) $wpdb->query( 'DELETE FROM ' . self::table() . ' WHERE id' . $in );
	}

	/** WHERE clause shared by the list and the export. */
	public static function where( $args ) {
		global $wpdb;
		$where = array( '1=1' );
		if ( ! empty( $args['status'] ) && in_array( $args['status'], self::STATUSES, true ) ) {
			$where[] = $wpdb->prepare( 'status = %s', $args['status'] );
		}
		if ( ! empty( $args['search'] ) ) {
			$where[] = $wpdb->prepare( 'subscriber_email LIKE %s', '%' . $wpdb->esc_like( $args['search'] ) . '%' );
		}
		if ( ! empty( $args['ids'] ) ) {
			$where[] = 'id IN (' . implode( ',', array_map( 'absint', $args['ids'] ) ) . ')';
		}
		return ' WHERE ' . implode( ' AND ', $where );
	}

	public static function rows( $args, $limit, $offset = 0 ) {
		global $wpdb;
		return $wpdb->get_results( 'SELECT * FROM ' . self::table() . self::where( $args ) . $wpdb->prepare( ' ORDER BY id DESC LIMIT %d OFFSET %d', $limit, $offset ) );
	}

	public static function count( $args = array() ) {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::table() . self::where( $args ) );
	}

	/** Deletes unconfirmed requests after N days. 0 = keep them. */
	public static function cleanup() {
		global $wpdb;
		if ( absint( ITCMSGR_NL_Options::get( 'security', 'log_days' ) ) ) {
			self::log_clean( ITCMSGR_NL_Options::get( 'security', 'log_days' ) );
		}
		$days = absint( ITCMSGR_NL_Options::get( 'gdpr', 'purge_pending_days' ) );
		if ( $days ) {
			self::delete( $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . self::table() . " WHERE status = 'pending' AND confirmed_at IS NULL AND COALESCE(last_sent_at, timestamp) < %s", gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ) ) );
		}
	}
}
