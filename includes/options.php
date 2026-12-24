<?php
defined( 'ABSPATH' ) || exit;

/** Reads settings. */
class ITCMSGR_NL_Options {

	public static function defaults( $group ) {
		switch ( $group ) {
			case 'general':
				return array( 'enable_email_sending' => '1', 'sender_email_address' => '', 'sender_name' => '', 'reply_to' => '', 'email_subject' => '', 'welcome_email_content' => '' );
			case 'gdpr':
				return array( 'enable_double_optin' => '1', 'token_expiry_hours' => 48, 'store_ip_address' => '1', 'confirmation_email_subject' => '', 'confirmation_email_content' => '', 'unsubscribe_email_subject' => '', 'unsubscribe_email_content' => '', 'purge_pending_days' => 30 );
			case 'woocommerce':
				return array( 'enable_subscribe_on_order' => '', 'account_tab' => '', 'checkout_checkbox_text' => '' );
			case 'form':
				return array( 'block_title' => '', 'block_subtitle' => '', 'block_text_content' => '', 'terms_agree_content' => '', 'block_placeholder' => '', 'block_submit_btn_text' => '', 'block_note' => '', 'accent' => '#1f4fa3' );
			case 'popup':
				return array( 'enabled' => '', 'delay' => 15, 'pages' => 2, 'again_days' => 7 );
			case 'coupon':
				return array( 'enabled' => '', 'type' => 'fixed_cart', 'amount' => '', 'days' => 30, 'minimum' => '', 'first_order' => '1', 'exclude_sale' => '' );
			case 'security':
				return array( 'per_hour' => 5, 'site_per_hour' => 100, 'proxy' => '', 'log_days' => 90 );
		}
		return array();
	}

	public static function all( $group ) {
		$saved = get_option( 'itcmsgr_nl_' . $group . '_options' );
		return array_merge( self::defaults( $group ), is_array( $saved ) ? $saved : array() );
	}

	public static function get( $group, $key ) {
		$all = self::all( $group );
		return isset( $all[ $key ] ) ? $all[ $key ] : '';
	}

	/** Saved text, or the translated default when the field is empty. */
	public static function text( $group, $key ) {
		$value = trim( (string) self::get( $group, $key ) );
		if ( '' !== $value ) {
			return $value;
		}
		$fallback = array(
			'email_subject'              => __( 'Welcome to our newsletter!', 'itcms-wp-newsletter' ),
			'confirmation_email_subject' => __( 'Please confirm your subscription', 'itcms-wp-newsletter' ),
			'unsubscribe_email_subject'  => __( 'You have been unsubscribed', 'itcms-wp-newsletter' ),
			'checkout_checkbox_text'     => __( 'Subscribe to our newsletter for updates and exclusive offers', 'itcms-wp-newsletter' ),
			'block_title'                => __( 'Newsletter', 'itcms-wp-newsletter' ),
			'block_text_content'         => __( 'Subscribe to receive updates, exclusive offers, and more.', 'itcms-wp-newsletter' ),
			'terms_agree_content'        => __( 'I agree to receive the newsletter. I can unsubscribe at any time.', 'itcms-wp-newsletter' ),
			'block_placeholder'          => __( 'Add your email...', 'itcms-wp-newsletter' ),
			'block_submit_btn_text'      => __( 'Subscribe', 'itcms-wp-newsletter' ),
		);
		return isset( $fallback[ $key ] ) ? $fallback[ $key ] : '';
	}

	public static function sender() {
		$email = self::get( 'general', 'sender_email_address' );
		if ( ! is_email( $email ) ) {
			$email = get_option( 'woocommerce_email_from_address' );
		}
		if ( ! is_email( $email ) ) {
			$email = get_option( 'admin_email' );
		}
		$name = self::get( 'general', 'sender_name' );
		if ( '' === trim( $name ) ) {
			$name = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		}
		return array( $email, str_replace( array( "\r", "\n", '<', '>', '"' ), '', $name ) );
	}

	/** The colour of buttons and links, with a readable text colour on top of it. */
	public static function colors() {
		$bg = sanitize_hex_color( self::get( 'form', 'accent' ) );
		$bg = $bg && 7 === strlen( $bg ) ? $bg : '#1f4fa3';
		$l  = 0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $weight ) {
			$c  = hexdec( substr( $bg, 1 + 2 * $i, 2 ) ) / 255;
			$l += $weight * ( $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 ) );
		}
		return array( $bg, $l > 0.18 ? '#111111' : '#ffffff' );
	}
}
