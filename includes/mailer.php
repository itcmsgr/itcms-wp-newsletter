<?php
defined( 'ABSPATH' ) || exit;

/** The three messages this plugin sends. */
class ITCMSGR_NL_Mailer {

	/** Without a token: the page where anyone can ask for an unsubscribe link. */
	public static function url( $action, $token = '' ) {
		return get_option( 'permalink_structure' )
			? home_url( '/newsletter/' . $action . '/' . ( $token ? $token . '/' : '' ) )
			: add_query_arg( array_filter( array( 'itcmsgr_nl_action' => $action, 'itcmsgr_nl_token' => $token ) ), home_url( '/' ) );
	}

	/**
	 * Fills a text. [coupon]...[/coupon] stays only when there is a coupon, [no_coupon]...[/no_coupon] only when there is none,
	 * so a person who subscribes again is not promised a second gift.
	 */
	public static function fill( $text, $gift, $values = array() ) {
		$text = preg_replace( $gift ? '~\[no_coupon\].*?\[/no_coupon\]~s' : '~\[coupon\].*?\[/coupon\]~s', '', $text );
		$text = preg_replace( '~\[/?(no_)?coupon\]~', '', $text );
		$text = str_replace( '{coupon_box}', $gift && isset( $values['{coupon_code}'] ) ? self::coupon_box() : '', $text );
		$text = preg_replace_callback( '~\{(confirmation|shop)_button(?::([^{}]*))?\}~', function ( $m ) {
			$label = isset( $m[2] ) && '' !== trim( $m[2] ) ? trim( $m[2] ) : ( 'shop' === $m[1] ? __( 'Visit the shop', 'itcms-wp-newsletter' ) : __( 'Confirm Subscription', 'itcms-wp-newsletter' ) );
			return self::button( 'shop' === $m[1] ? '{shop_url}' : '{confirmation_link}', $label );
		}, $text );
		$o = ITCMSGR_NL_Options::all( 'coupon' );
		return strtr( $text, $values + array(
			'{site_name}'      => esc_html( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
			'{site_url}'       => esc_url( home_url( '/' ) ),
			'{shop_url}'       => esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) ),
			'{coupon_amount}'  => 'percent' === $o['type'] ? (float) $o['amount'] . '%' : self::money( $o['amount'] ),
			'{coupon_minimum}' => self::money( $o['minimum'] ),
			'{coupon_days}'    => absint( $o['days'] ),
			'{coupon_code}'    => '',
			'{coupon_expiry}'  => '',
		) );
	}

	/** 5 becomes 5€, 7.5 becomes 7,50€, in the format of the shop. */
	private static function money( $amount ) {
		if ( ! function_exists( 'wc_price' ) || '' === (string) $amount ) {
			return (string) $amount;
		}
		$text = wc_price( (float) $amount, array( 'decimals' => floor( (float) $amount ) == (float) $amount ? 0 : wc_get_price_decimals() ) ); // phpcs:ignore
		return trim( html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' ) );
	}

	private static function send( $to, $subject, $body, $gift, $values, $unsubscribe = '' ) {
		$values += array( '{subscriber_email}' => esc_html( $to ) );
		list( $email, $name ) = ITCMSGR_NL_Options::sender();
		$headers = array( 'Content-Type: text/html; charset=UTF-8', 'From: ' . $name . ' <' . $email . '>' );
		$reply   = ITCMSGR_NL_Options::get( 'general', 'reply_to' );
		if ( is_email( $reply ) ) {
			$headers[] = 'Reply-To: ' . $reply;
		}
		if ( $unsubscribe ) {
			$headers[] = 'List-Unsubscribe: <' . $unsubscribe . '>';
			$headers[] = 'List-Unsubscribe-Post: List-Unsubscribe=One-Click';
		}
		if ( false === stripos( $body, '<html' ) ) {
			$body = self::layout( false === strpos( $body, '<p' ) ? wpautop( $body ) : $body );
		}
		$subject = wp_specialchars_decode( wp_strip_all_tags( self::fill( $subject, $gift, $values ) ), ENT_QUOTES );
		return wp_mail( $to, $subject, self::fill( $body, $gift, $values ), $headers );
	}

	/** $gift: this person will receive a coupon after confirming. */
	public static function confirmation( $to, $token, $gift = false ) {
		return self::send( $to, ITCMSGR_NL_Options::text( 'gdpr', 'confirmation_email_subject' ), ITCMSGR_NL_Options::get( 'gdpr', 'confirmation_email_content' ) ?: self::template( 'confirmation' ), $gift, array( '{confirmation_link}' => esc_url( self::url( 'confirm', $token ) ) ) );
	}

	/** $coupon: null or array( code, expiry text ). */
	public static function welcome( $row, $coupon ) {
		if ( ! ITCMSGR_NL_Options::get( 'general', 'enable_email_sending' ) ) {
			return true;
		}
		$html = ITCMSGR_NL_Options::get( 'general', 'welcome_email_content' ) ?: self::template( 'welcome' );
		if ( $coupon && false === strpos( $html, '{coupon_code}' ) && false === strpos( $html, '{coupon_box}' ) ) { // the customer must always get the code
			$html = self::append( $html, '{coupon_box}' );
		}
		if ( false === strpos( $html, '{unsubscribe_link}' ) ) {
			$html = self::append( $html, '<p style="font-size:14px;color:#555555">' . esc_html__( 'You do not want our emails any more?', 'itcms-wp-newsletter' ) . ' <a href="{unsubscribe_link}" style="color:#555555;text-decoration:underline">' . esc_html__( 'Unsubscribe here', 'itcms-wp-newsletter' ) . '</a></p>' );
		}
		$link = self::url( 'unsubscribe', $row->unsubscribe_token );
		return self::send( $row->subscriber_email, ITCMSGR_NL_Options::text( 'general', 'email_subject' ), $html, (bool) $coupon, array(
			'{unsubscribe_link}' => esc_url( $link ),
			'{coupon_code}'      => $coupon ? esc_html( $coupon[0] ) : '',
			'{coupon_expiry}'    => $coupon ? esc_html( $coupon[1] ) : '',
		), $link );
	}

	/** Sent when someone asks for it on the unsubscribe page. */
	public static function unsubscribe_link( $row ) {
		$link = self::url( 'unsubscribe', $row->unsubscribe_token );
		$html = self::title( __( 'Unsubscribe from the newsletter', 'itcms-wp-newsletter' ) ) . '<p>' . esc_html__( 'Press the button and you will not receive our newsletter again.', 'itcms-wp-newsletter' ) . '</p>' . self::button( esc_url( $link ), __( 'Unsubscribe', 'itcms-wp-newsletter' ) ) . '<p style="font-size:13px;color:#666666">' . esc_html__( 'If you did not ask for this, ignore this message and nothing changes.', 'itcms-wp-newsletter' ) . '</p>';
		return self::send( $row->subscriber_email, __( 'Unsubscribe from the newsletter', 'itcms-wp-newsletter' ), $html, false, array(), $link );
	}

	public static function unsubscribed( $to ) {
		return self::send( $to, ITCMSGR_NL_Options::text( 'gdpr', 'unsubscribe_email_subject' ), ITCMSGR_NL_Options::get( 'gdpr', 'unsubscribe_email_content' ) ?: self::template( 'unsubscribed' ), false, array() );
	}

	private static function append( $html, $more ) {
		$at = strripos( $html, '</body>' );
		return false === $at ? $html . "\n\n" . $more : substr( $html, 0, $at ) . $more . substr( $html, $at );
	}

	private static function button( $href, $label ) {
		list( $bg, $on ) = ITCMSGR_NL_Options::colors();
		return '<div style="text-align:center;margin:28px 0"><a href="' . $href . '" style="display:inline-block;padding:14px 32px;background:' . $bg . ';color:' . $on . ';text-decoration:none;border-radius:8px;font-weight:bold">' . esc_html( $label ) . '</a></div>';
	}

	private static function coupon_box() {
		list( $bg ) = ITCMSGR_NL_Options::colors();
		return '<div style="margin:24px 0;padding:20px;border:2px dashed ' . $bg . ';border-radius:8px;text-align:center"><div style="font-size:14px;color:#444444">' . esc_html__( 'Your personal discount code', 'itcms-wp-newsletter' ) . '</div><div style="margin:8px 0;font-size:26px;font-weight:bold;letter-spacing:2px;color:#111111">{coupon_code}</div><div style="font-size:13px;color:#666666">{coupon_expiry}</div><div style="font-size:13px;color:#666666">' . esc_html__( 'At checkout, enter this email address first and then the code.', 'itcms-wp-newsletter' ) . '</div></div>';
	}

	public static function template( $which ) {
		if ( 'confirmation' === $which ) {
			$hours = max( 1, absint( ITCMSGR_NL_Options::get( 'gdpr', 'token_expiry_hours' ) ) );
			return self::title( __( 'Confirm Your Subscription', 'itcms-wp-newsletter' ) ) . '<p>' . esc_html__( 'Thank you for subscribing to {site_name}!', 'itcms-wp-newsletter' ) . '</p><p>' . esc_html__( 'Please click the button below to confirm your subscription:', 'itcms-wp-newsletter' ) . '</p>{confirmation_button}<p style="font-size:13px;color:#666666">' . esc_html( sprintf( __( 'If you did not request this, please ignore this email. The link expires in %d hours.', 'itcms-wp-newsletter' ), $hours ) ) . '</p>';
		}
		if ( 'welcome' === $which ) {
			return self::title( __( 'Welcome to our newsletter!', 'itcms-wp-newsletter' ) ) . '<p>' . esc_html__( 'Your subscription has been confirmed! Thank you for subscribing.', 'itcms-wp-newsletter' ) . '</p>{coupon_box}';
		}
		return self::title( __( 'You have been unsubscribed', 'itcms-wp-newsletter' ) ) . '<p>' . esc_html__( 'You will no longer receive emails from {site_name}. We are sorry to see you go!', 'itcms-wp-newsletter' ) . '</p>';
	}

	private static function title( $text ) {
		return '<h1>' . esc_html( $text ) . '</h1>';
	}

	private static function layout( $body ) {
		$body = str_replace( '<h1>', '<h1 style="margin:0 0 16px;font-size:24px;line-height:1.3;color:#111111">', $body );
		return '<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head><body style="margin:0;padding:24px 12px;background:#f4f4f4"><div style="max-width:560px;margin:0 auto;padding:32px 28px;background:#ffffff;border-radius:10px;font:16px/1.6 Arial,sans-serif;color:#333333">' . $body . '<p style="margin:24px 0 0;font-size:13px;color:#666666">{site_name}</p></div></body></html>';
	}
}
