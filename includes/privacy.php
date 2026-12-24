<?php
defined( 'ABSPATH' ) || exit;

/** Tools > Export / Erase Personal Data. */
class ITCMSGR_NL_Privacy {

	public static function export( $email ) {
		$row  = ITCMSGR_NL_Store::by_email( strtolower( $email ) );
		$data = array();
		if ( $row ) {
			$labels = array( 'subscriber_email' => 'Email', 'status' => __( 'Status', 'itcms-wp-newsletter' ), 'subscription_type' => __( 'Source', 'itcms-wp-newsletter' ), 'timestamp' => __( 'Subscribed', 'itcms-wp-newsletter' ), 'confirmed_at' => __( 'Confirmed', 'itcms-wp-newsletter' ), 'unsubscribed_at' => __( 'Unsubscribed', 'itcms-wp-newsletter' ), 'ip_address' => 'IP', 'consent_text' => __( 'Consent Text', 'itcms-wp-newsletter' ), 'coupon_code' => __( 'Coupon', 'itcms-wp-newsletter' ) );
			$items  = array();
			foreach ( $labels as $key => $label ) {
				if ( ! empty( $row->$key ) ) {
					$items[] = array( 'name' => $label, 'value' => $row->$key );
				}
			}
			foreach ( ITCMSGR_NL_Store::history( $row->id ) as $e ) {
				$items[] = array( 'name' => $e->happened_at . ' UTC', 'value' => implode( ' | ', array_filter( array( $e->event, $e->source, $e->consent_text, $e->ip_address ) ) ) );
			}
			$data[] = array( 'group_id' => 'itcmsgr-nl-newsletter', 'group_label' => __( 'Newsletter', 'itcms-wp-newsletter' ), 'item_id' => 'itcmsgr-nl-' . $row->id, 'data' => $items );
		}
		return array( 'data' => $data, 'done' => true );
	}

	public static function erase( $email ) {
		$removed = 0;
		while ( $row = ITCMSGR_NL_Store::by_email( strtolower( $email ) ) ) { // phpcs:ignore
			if ( ! ITCMSGR_NL_Store::delete( $row->id ) ) {
				break;
			}
			++$removed;
		}
		return array( 'items_removed' => $removed > 0, 'items_retained' => (bool) ITCMSGR_NL_Store::by_email( strtolower( $email ) ), 'messages' => array(), 'done' => true );
	}
}
add_filter( 'wp_privacy_personal_data_exporters', function ( $list ) {
	$list['itcmsgr-newsletter'] = array( 'exporter_friendly_name' => 'Newsletter', 'callback' => array( 'ITCMSGR_NL_Privacy', 'export' ) );
	return $list;
} );
add_filter( 'wp_privacy_personal_data_erasers', function ( $list ) {
	$list['itcmsgr-newsletter'] = array( 'eraser_friendly_name' => 'Newsletter', 'callback' => array( 'ITCMSGR_NL_Privacy', 'erase' ) );
	return $list;
} );
