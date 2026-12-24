<?php
defined( 'ABSPATH' ) || exit;

/** Subscription panel for logged-in users: [itcmsgr_subscription_manager] and the My Account tab. */
class ITCMSGR_NL_Account {

	private static $notice = '';

	public static function handle() {
		if ( empty( $_POST['itcmsgr_nl_account'] ) || ! is_user_logged_in() ) {
			return;
		}
		if ( ! isset( $_POST['_itcmsgr_nl'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_itcmsgr_nl'] ), 'itcmsgr_nl_account' ) ) {
			self::$notice = __( 'An error occurred. Please try again.', 'itcms-wp-newsletter' );
			return;
		}
		$email = strtolower( wp_get_current_user()->user_email );
		if ( 'unsubscribe' === $_POST['itcmsgr_nl_account'] ) {
			$row = ITCMSGR_NL_Store::by_email( $email );
			if ( $row && 'unsubscribed' !== $row->status ) {
				ITCMSGR_NL_Signup::unsubscribe( $row->unsubscribe_token );
			}
			self::$notice = __( 'You have been unsubscribed successfully.', 'itcms-wp-newsletter' );
			return;
		}
		$result = ITCMSGR_NL_Signup::subscribe( $email, 'my_account', __( 'Subscribed via My Account page', 'itcms-wp-newsletter' ) );
		$texts  = array(
			'pending'   => __( 'Please check your email to confirm your subscription.', 'itcms-wp-newsletter' ),
			'wait'      => __( 'A confirmation email has already been sent. Please check your inbox and spam folder.', 'itcms-wp-newsletter' ),
			'confirmed' => __( 'You have been subscribed successfully!', 'itcms-wp-newsletter' ),
			'already'   => __( 'You are already subscribed.', 'itcms-wp-newsletter' ),
		);
		self::$notice = isset( $texts[ $result ] ) ? $texts[ $result ] : __( 'An error occurred. Please try again.', 'itcms-wp-newsletter' );
	}

	public static function panel() {
		if ( ! is_user_logged_in() ) {
			return '<p>' . esc_html__( 'Please log in to manage your newsletter subscription.', 'itcms-wp-newsletter' ) . ' <a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">' . esc_html__( 'Log in', 'itcms-wp-newsletter' ) . '</a></p>';
		}
		ITCMSGR_NL_Form::assets();
		$email  = wp_get_current_user()->user_email;
		$row    = ITCMSGR_NL_Store::by_email( strtolower( $email ) );
		$status = $row ? $row->status : 'none';
		$views  = array( // heading, text, action, button
			'confirmed'    => array( __( 'You are subscribed', 'itcms-wp-newsletter' ), __( 'You will receive our newsletter with updates and offers.', 'itcms-wp-newsletter' ), 'unsubscribe', __( 'Unsubscribe', 'itcms-wp-newsletter' ) ),
			'pending'      => array( __( 'Confirmation pending', 'itcms-wp-newsletter' ), __( 'We sent you a confirmation email. Please click the link to activate your subscription.', 'itcms-wp-newsletter' ), 'subscribe', __( 'Resend Confirmation Email', 'itcms-wp-newsletter' ) ),
			'unsubscribed' => array( __( 'You are not subscribed', 'itcms-wp-newsletter' ), __( 'You have previously unsubscribed. Click below to subscribe again.', 'itcms-wp-newsletter' ), 'subscribe', __( 'Subscribe Again', 'itcms-wp-newsletter' ) ),
			'none'         => array( __( 'Not subscribed', 'itcms-wp-newsletter' ), __( 'Subscribe to receive updates, exclusive offers, and more.', 'itcms-wp-newsletter' ), 'subscribe', __( 'Subscribe to Newsletter', 'itcms-wp-newsletter' ) ),
		);
		list( $head, $text, $action, $button ) = isset( $views[ $status ] ) ? $views[ $status ] : $views['none'];
		list( $bg, $on ) = ITCMSGR_NL_Options::colors();
		return '<div class="itcmsgr-nl-manager" style="--itcmsgr-nl-accent:' . esc_attr( $bg ) . ';--itcmsgr-nl-on:' . esc_attr( $on ) . '"><h3>' . esc_html__( 'Newsletter Subscription', 'itcms-wp-newsletter' ) . '</h3><p>' . esc_html( $email ) . '</p>'
			. ( self::$notice ? '<p role="status">' . esc_html( self::$notice ) . '</p>' : '' )
			. '<p><strong>' . esc_html( $head ) . '</strong><br>' . esc_html( $text ) . '</p>'
			. '<form method="post">' . wp_nonce_field( 'itcmsgr_nl_account', '_itcmsgr_nl', true, false ) . '<button type="submit" name="itcmsgr_nl_account" value="' . esc_attr( $action ) . '">' . esc_html( $button ) . '</button></form></div>';
	}
}
add_action( 'template_redirect', array( 'ITCMSGR_NL_Account', 'handle' ), 1 );
add_action( 'init', function () {
	add_shortcode( 'itcmsgr_subscription_manager', array( 'ITCMSGR_NL_Account', 'panel' ) );
} );
