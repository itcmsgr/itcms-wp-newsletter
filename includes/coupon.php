<?php
defined( 'ABSPATH' ) || exit;

/** One coupon per address, for that address only, used once. */
class ITCMSGR_NL_Coupon {

	/** True when this address will receive a coupon. $row is null for a new address. */
	public static function will_give( $row ) {
		$o = ITCMSGR_NL_Options::all( 'coupon' );
		return $o['enabled'] && (float) $o['amount'] > 0 && class_exists( 'WC_Coupon' ) && ITCMSGR_NL_Options::get( 'general', 'enable_email_sending' ) && ( ! $row || ! $row->coupon_code ); // one gift per address
	}

	/** @return array|null array( code, expiry text ) */
	public static function for_subscriber( $row ) {
		if ( ! self::will_give( $row ) ) {
			return null;
		}
		$o = ITCMSGR_NL_Options::all( 'coupon' );
		do {
			$code = 'NL-' . substr( str_shuffle( str_repeat( 'ABCDEFGHJKMNPQRSTUVWXYZ23456789', 4 ) ), 0, 4 ) . '-' . strtoupper( substr( bin2hex( random_bytes( 4 ) ), 0, 6 ) );
		} while ( wc_get_coupon_id_by_code( $code ) );
		$coupon = new WC_Coupon();
		$coupon->set_code( $code );
		$coupon->set_description( 'Newsletter #' . $row->id );
		$coupon->set_discount_type( 'percent' === $o['type'] ? 'percent' : 'fixed_cart' );
		$coupon->set_amount( 'percent' === $o['type'] ? min( 100, (float) $o['amount'] ) : (float) $o['amount'] );
		$coupon->set_individual_use( true );
		$coupon->set_usage_limit( 1 );
		$coupon->set_usage_limit_per_user( 1 );
		$coupon->set_email_restrictions( array( $row->subscriber_email ) );
		$coupon->set_exclude_sale_items( (bool) $o['exclude_sale'] );
		if ( (float) $o['minimum'] > 0 ) {
			$coupon->set_minimum_amount( (float) $o['minimum'] );
		}
		$until = '';
		if ( absint( $o['days'] ) ) {
			$last = time() + absint( $o['days'] ) * DAY_IN_SECONDS;
			$coupon->set_date_expires( wp_date( 'Y-m-d', $last + DAY_IN_SECONDS ) ); // WooCommerce ends at 00:00 of this date
			$until = sprintf( __( 'Valid until %s', 'itcms-wp-newsletter' ), wp_date( get_option( 'date_format' ), $last ) );
		}
		$coupon->update_meta_data( '_itcmsgr_nl', '1' );
		if ( $o['first_order'] ) {
			$coupon->update_meta_data( '_itcmsgr_nl_first_order', '1' );
		}
		$coupon->save();
		ITCMSGR_NL_Store::update( $row->id, array( 'coupon_code' => $code ) );
		return array( $code, $until );
	}

	/** Error text when a "first order" coupon is used by somebody who has already bought. */
	public static function first_order_error( $codes, $email, $except = 0 ) {
		foreach ( $codes as $code ) {
			$coupon = new WC_Coupon( $code );
			if ( $coupon->get_meta( '_itcmsgr_nl_first_order' ) && $email ) {
				$orders = wc_get_orders( array( 'billing_email' => $email, 'status' => array_diff( array_keys( wc_get_order_statuses() ), array( 'wc-pending', 'wc-failed', 'wc-cancelled', 'wc-refunded', 'wc-checkout-draft' ) ), 'limit' => 1, 'return' => 'ids', 'exclude' => array_filter( array( $except ) ) ) );
				if ( $orders ) {
					return sprintf( __( 'The code %s is valid only for the first order.', 'itcms-wp-newsletter' ), strtoupper( $code ) );
				}
			}
		}
		return '';
	}

	/**
	 * "Not for products on sale": WooCommerce refuses the whole coupon when the cart has even one such product.
	 * Ours is accepted when the other products reach the minimum by themselves.
	 */
	public static function sale_items( $valid, $coupon, $discounts ) {
		if ( $valid || ! $coupon->get_meta( '_itcmsgr_nl' ) ) {
			return $valid;
		}
		$sum = 0;
		foreach ( $discounts->get_items_to_validate() as $item ) {
			if ( $item->product && ! $item->product->is_on_sale() ) {
				$sum += wc_remove_number_precision( $item->price );
			}
		}
		return $sum > 0 && $sum >= (float) $coupon->get_minimum_amount();
	}
}
add_filter( 'woocommerce_coupon_is_valid_for_sale_items', array( 'ITCMSGR_NL_Coupon', 'sale_items' ), 10, 3 );
