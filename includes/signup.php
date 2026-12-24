<?php
defined( 'ABSPATH' ) || exit;

/** Subscribe, confirm, unsubscribe. Every entry point uses these three. */
class ITCMSGR_NL_Signup {

	/**
	 * @param bool $resend The administrator sends the message again: the visitor's IP stays as proof.
	 * @return string pending | confirmed | already | blocked | wait | mail_failed | invalid | error
	 */
	public static function subscribe( $email, $source, $consent, $resend = false ) {
		global $wpdb;
		$email = strtolower( trim( (string) $email ) );
		if ( ! is_email( $email ) || strlen( $email ) > 200 ) {
			return 'invalid';
		}
		$lock = 'itcmsgr_nl_' . md5( $wpdb->prefix . $email );
		if ( ! $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock ) ) ) {
			return 'error';
		}
		try {
			return self::subscribe_locked( $email, $source, $consent, $resend );
		} finally {
			$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
		}
	}

	private static function subscribe_locked( $email, $source, $consent, $resend ) {
		// Before looking at the list, so the answer is the same for known and unknown addresses.
		if ( ! ITCMSGR_NL_Guard::site_allowed() ) {
			return 'error';
		}
		$row = ITCMSGR_NL_Store::by_email( $email );
		if ( $row && 'confirmed' === $row->status ) {
			return 'already';
		}
		if ( $row && in_array( $row->status, array( 'bounced', 'complaint' ), true ) ) {
			return 'blocked'; // never write again to someone who complained; the administrator can delete the row
		}
		$data = array(
			'subscription_type' => substr( sanitize_key( $source ), 0, 32 ),
			'consent_text'      => wp_strip_all_tags( $consent ),
			'ip_address'        => ITCMSGR_NL_Guard::ip_to_keep(),
		);
		if ( $resend ) {
			unset( $data['ip_address'] );
		}
		if ( ! ITCMSGR_NL_Options::get( 'gdpr', 'enable_double_optin' ) ) {
			$data += array( 'status' => 'confirmed', 'confirmed_at' => ITCMSGR_NL_Store::now(), 'unsubscribed_at' => null, 'confirmation_token' => null, 'token_expires' => null );
			$id    = self::save( $row, $email, $data );
			if ( ! $id ) {
				return 'error';
			}
			self::confirmed( $id );
			return 'confirmed';
		}

		// Same address again: a new message after 10 minutes, at most 5 per day.
		$count = 0;
		if ( $row && $row->last_sent_at ) {
			$ago   = time() - strtotime( $row->last_sent_at . ' UTC' );
			$count = $ago < DAY_IN_SECONDS ? (int) $row->send_count : 0;
			if ( $ago < 10 * MINUTE_IN_SECONDS || $count >= 5 ) {
				return 'wait';
			}
		}
		$token = ITCMSGR_NL_Store::token();
		$hours = max( 1, absint( ITCMSGR_NL_Options::get( 'gdpr', 'token_expiry_hours' ) ) );
		$data += array( 'status' => 'pending', 'confirmation_token' => $token, 'token_expires' => gmdate( 'Y-m-d H:i:s', time() + $hours * HOUR_IN_SECONDS ), 'last_sent_at' => ITCMSGR_NL_Store::now(), 'send_count' => $count + 1 );
		$id    = self::save( $row, $email, $data );
		if ( ! $id ) {
			return 'error';
		}
		if ( ITCMSGR_NL_Mailer::confirmation( $email, $token, ITCMSGR_NL_Coupon::will_give( $row ) ) ) {
			ITCMSGR_NL_Store::log( $resend ? 'resent' : 'requested', ITCMSGR_NL_Store::by_id( $id ) );
			return 'pending';
		}
		ITCMSGR_NL_Store::note( 'mail_failed', $source, $row ? $row->id : 0 );
		// Not sent: leave everything as it was, so the visitor can try again at once.
		if ( $row ) {
			ITCMSGR_NL_Store::update( $id, array_intersect_key( (array) $row, $data ) );
		} else {
			ITCMSGR_NL_Store::delete( $id );
		}
		return 'mail_failed';
	}

	/** Updates the row, or adds it when the address is new. @return int id, 0 on failure */
	private static function save( $row, $email, $data ) {
		if ( $row ) {
			return ITCMSGR_NL_Store::update( $row->id, $data ) ? (int) $row->id : 0;
		}
		return ITCMSGR_NL_Store::insert( $data + array( 'subscriber_email' => $email ) );
	}

	/** @return string ok | done | expired | invalid | error */
	public static function confirm( $token, $do = true ) {
		$row = ITCMSGR_NL_Store::by_token( 'confirmation_token', $token );
		if ( ! $row ) {
			return 'invalid';
		}
		if ( 'confirmed' === $row->status ) {
			return 'done';
		}
		if ( 'pending' !== $row->status ) {
			return 'invalid';
		}
		if ( strtotime( $row->token_expires . ' UTC' ) < time() ) {
			return 'expired';
		}
		if ( $do ) {
			global $wpdb;
			// The status condition makes a double click harmless. The token stays, so a second visit says "done".
			$changed = $wpdb->query( $wpdb->prepare( 'UPDATE ' . ITCMSGR_NL_Store::table() . " SET status = 'confirmed', confirmed_at = %s, unsubscribed_at = NULL WHERE id = %d AND status = 'pending'", ITCMSGR_NL_Store::now(), $row->id ) );
			if ( false === $changed ) {
				return 'error';
			}
			if ( $changed ) {
				self::confirmed( (int) $row->id );
			}
		}
		return 'ok';
	}

	private static function confirmed( $id ) {
		$row = ITCMSGR_NL_Store::by_id( $id );
		ITCMSGR_NL_Store::log( 'confirmed', $row );
		ITCMSGR_NL_Mailer::welcome( $row, ITCMSGR_NL_Coupon::for_subscriber( $row ) );
		do_action( 'itcmsgr_nl_subscriber_confirmed', $row );
	}

	/** @return string ok | done | invalid | error */
	public static function unsubscribe( $token, $do = true ) {
		$row = ITCMSGR_NL_Store::by_token( 'unsubscribe_token', $token );
		if ( ! $row ) {
			return 'invalid';
		}
		if ( 'unsubscribed' === $row->status ) {
			return 'done';
		}
		if ( $do ) {
			if ( ! ITCMSGR_NL_Store::update( $row->id, array( 'status' => 'unsubscribed', 'unsubscribed_at' => ITCMSGR_NL_Store::now(), 'confirmation_token' => null, 'token_expires' => null ) ) ) {
				return 'error';
			}
			ITCMSGR_NL_Store::log( 'unsubscribed', $row );
			ITCMSGR_NL_Mailer::unsubscribed( $row->subscriber_email );
			do_action( 'itcmsgr_nl_subscriber_unsubscribed', ITCMSGR_NL_Store::by_id( $row->id ) );
		}
		return 'ok';
	}
}
