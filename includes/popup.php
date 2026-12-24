<?php
defined( 'ABSPATH' ) || exit;

/** The popup. The page is the same for everybody (cache-safe); the browser decides when to open it. */
class ITCMSGR_NL_Popup {

	public static function on() {
		if ( ! ITCMSGR_NL_Options::get( 'popup', 'enabled' ) || get_query_var( 'itcmsgr_nl_action' ) || is_customize_preview() || is_404() ) {
			return false;
		}
		if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
			return false;
		}
		if ( is_user_logged_in() ) {
			$row = ITCMSGR_NL_Store::by_email( strtolower( wp_get_current_user()->user_email ) );
			if ( $row && 'confirmed' === $row->status ) {
				return false;
			}
		}
		return (bool) apply_filters( 'itcmsgr_nl_show_popup', true );
	}

	public static function assets() {
		if ( self::on() ) {
			ITCMSGR_NL_Form::assets();
		}
	}

	public static function html() {
		if ( ! self::on() ) {
			return;
		}
		$o    = ITCMSGR_NL_Options::all( 'popup' );
		$form = ITCMSGR_NL_Form::html( false, '', 'popup' );
		preg_match( '/id="([^"]+-title)"/', $form, $title );
		echo '<dialog class="itcmsgr-nl-popup" tabindex="-1" aria-labelledby="' . esc_attr( $title[1] ) . '" data-delay="' . absint( $o['delay'] ) . '" data-pages="' . absint( $o['pages'] ) . '" data-again="' . absint( $o['again_days'] ) . '"><button type="button" class="itcmsgr-nl-close" aria-label="' . esc_attr__( 'Close', 'itcms-wp-newsletter' ) . '">&times;</button>' . $form . '</dialog>'; // phpcs:ignore -- escaped in html()
	}
}
add_action( 'wp_enqueue_scripts', array( 'ITCMSGR_NL_Popup', 'assets' ) );
add_action( 'wp_footer', array( 'ITCMSGR_NL_Popup', 'html' ), 5 );
