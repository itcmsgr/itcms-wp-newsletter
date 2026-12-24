<?php
defined( 'ABSPATH' ) || exit;

/** WooCommerce: checkout consent (classic and block checkout, HPOS), My Account tab, first-order rule. */
class ITCMSGR_NL_Woo {

	const META  = '_itcmsgr_newsletter_subscribe';
	const FIELD = 'itcmsgr/newsletter';

	public static function on() {
		return (bool) ITCMSGR_NL_Options::get( 'woocommerce', 'enable_subscribe_on_order' );
	}

	public static function init() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_rewrite_endpoint( 'newsletter', EP_ROOT | EP_PAGES );
		if ( ITCMSGR_NL_Options::get( 'woocommerce', 'account_tab' ) ) {
			add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'menu' ) );
			add_action( 'woocommerce_account_newsletter_endpoint', function () {
				echo ITCMSGR_NL_Account::panel(); // phpcs:ignore -- escaped inside
			} );
		}
		add_action( 'woocommerce_after_checkout_validation', array( __CLASS__, 'classic_coupon' ), 10, 2 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( __CLASS__, 'block_processed' ) );
		if ( self::on() ) {
			add_action( 'woocommerce_review_order_before_submit', array( __CLASS__, 'checkbox' ) );
			add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'save' ) );
			add_action( 'woocommerce_checkout_order_processed', array( __CLASS__, 'classic_processed' ), 20, 3 );
			if ( function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
				woocommerce_register_additional_checkout_field( array( 'id' => self::FIELD, 'label' => ITCMSGR_NL_Options::text( 'woocommerce', 'checkout_checkbox_text' ), 'location' => 'order', 'type' => 'checkbox', 'required' => false ) );
			}
		}
	}

	public static function menu( $items ) {
		$out = array();
		foreach ( $items as $key => $label ) {
			if ( 'customer-logout' === $key ) {
				$out['newsletter'] = __( 'Newsletter', 'itcms-wp-newsletter' );
			}
			$out[ $key ] = $label;
		}
		return $out + array( 'newsletter' => __( 'Newsletter', 'itcms-wp-newsletter' ) );
	}

	public static function checkbox() {
		woocommerce_form_field( 'itcmsgr_newsletter_subscribe', array( 'type' => 'checkbox', 'class' => array( 'itcmsgr-nl-checkout-newsletter' ), 'label' => esc_html( ITCMSGR_NL_Options::text( 'woocommerce', 'checkout_checkbox_text' ) ) ), false );
	}

	public static function save( $order ) {
		if ( ! empty( $_POST['itcmsgr_newsletter_subscribe'] ) ) { // phpcs:ignore -- WooCommerce has checked the nonce
			$order->update_meta_data( self::META, '1' );
		}
	}

	public static function classic_processed( $id, $data, $order ) {
		if ( '1' === $order->get_meta( self::META ) ) {
			self::subscribe( $order );
		}
	}

	/** Block checkout. */
	public static function block_processed( $order ) {
		if ( self::on() && $order->get_meta( '_wc_other/' . self::FIELD ) ) {
			$order->update_meta_data( self::META, '1' );
			$order->save();
			self::subscribe( $order );
		}
	}

	/** A newsletter problem must never stop an order. */
	private static function subscribe( $order ) {
		try {
			ITCMSGR_NL_Signup::subscribe( $order->get_billing_email(), 'checkout', ITCMSGR_NL_Options::text( 'woocommerce', 'checkout_checkbox_text' ) );
		} catch ( Throwable $e ) {
			wc_get_logger()->error( 'Newsletter: ' . $e->getMessage(), array( 'source' => 'itcmsgr-newsletter' ) );
		}
	}

	public static function classic_coupon( $data, $errors ) {
		$text = WC()->cart ? ITCMSGR_NL_Coupon::first_order_error( WC()->cart->get_applied_coupons(), isset( $data['billing_email'] ) ? $data['billing_email'] : '' ) : '';
		if ( $text ) {
			$errors->add( 'itcmsgr_nl_first_order', esc_html( $text ) );
		}
	}

	/** Block checkout runs this before payment and shows the exception text. */
	public static function block_coupon( $order ) {
		$text = ITCMSGR_NL_Coupon::first_order_error( $order->get_coupon_codes(), $order->get_billing_email(), $order->get_id() );
		if ( $text ) {
			throw new Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'itcmsgr_nl_first_order', esc_html( $text ), 400 );
		}
	}
}
add_action( 'before_woocommerce_init', function () {
	if ( class_exists( 'Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', ITCMSGR_NL_FILE, true );
		Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', ITCMSGR_NL_FILE, true );
	}
} );
add_action( 'init', array( 'ITCMSGR_NL_Woo', 'init' ), 20 );
add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( 'ITCMSGR_NL_Woo', 'block_coupon' ), 20 );
