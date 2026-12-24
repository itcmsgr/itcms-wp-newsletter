<?php
/**
 * Plugin Name: ITCMS WP Newsletter
 * Plugin URI: https://github.com/itcmsgr/itcms-wp-newsletter
 * Description: GDPR newsletter signup for WordPress and WooCommerce: double opt-in, popup, personal welcome coupons, checkout consent, bot protection.
 * Author: ITCMS - Antonios Voulvoulis
 * Version: 3.0.0-rc1
 * Author URI: https://itcms.gr
 * Requires at least: 6.9
 * Requires PHP: 8.0
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: itcms-wp-newsletter
 * Domain Path: /languages/
 */

defined( 'ABSPATH' ) || exit;

// WordPress refuses to activate the plugin on an older PHP. This covers a server that is downgraded later.
if ( version_compare( PHP_VERSION, '8.0', '<' ) ) {
	add_action( 'admin_notices', function () {
		echo '<div class="notice notice-error"><p>ITCMS WP Newsletter: PHP 8.0+ required, this server has ' . esc_html( PHP_VERSION ) . '. Older versions receive no security updates. / Απαιτείται PHP 8.0 ή νεότερη. Οι παλιότερες δεν παίρνουν ενημερώσεις ασφαλείας.</p></div>';
	} );
	return;
}

define( 'ITCMSGR_NL_VERSION', '3.0.0-rc1' );
define( 'ITCMSGR_NL_DB_VERSION', '3' );
define( 'ITCMSGR_NL_FILE', __FILE__ );
define( 'ITCMSGR_NL_DIR', plugin_dir_path( __FILE__ ) );
define( 'ITCMSGR_NL_URL', plugin_dir_url( __FILE__ ) );

foreach ( array( 'options', 'store', 'mailer', 'guard', 'signup', 'coupon', 'endpoints', 'form', 'popup', 'account', 'woo', 'privacy' ) as $itcmsgr_nl_part ) {
	require_once ITCMSGR_NL_DIR . 'includes/' . $itcmsgr_nl_part . '.php';
}
if ( is_admin() ) {
	require_once ITCMSGR_NL_DIR . 'includes/admin.php';
}

add_action( 'init', function () {
	load_plugin_textdomain( 'itcms-wp-newsletter', false, dirname( plugin_basename( ITCMSGR_NL_FILE ) ) . '/languages' );
}, 1 );

register_activation_hook( __FILE__, function () {
	ITCMSGR_NL_Store::install();
	update_option( 'itcmsgr_nl_flush', 1 );
} );
register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'itcmsgr_nl_daily' );
	flush_rewrite_rules( false ); // false: only the database, never the .htaccess file
} );

// Works also when the files are replaced without a new activation.
add_action( 'init', function () {
	if ( get_option( 'itcmsgr_nl_db_version' ) !== ITCMSGR_NL_DB_VERSION ) {
		ITCMSGR_NL_Store::install();
		update_option( 'itcmsgr_nl_flush', 1 );
	}
	if ( ! wp_next_scheduled( 'itcmsgr_nl_daily' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'itcmsgr_nl_daily' );
	}
}, 5 );
add_action( 'init', function () {
	if ( get_option( 'itcmsgr_nl_flush' ) ) {
		delete_option( 'itcmsgr_nl_flush' );
		flush_rewrite_rules( false ); // false: only the database, never the .htaccess file
	}
}, 99 );
add_action( 'itcmsgr_nl_daily', array( 'ITCMSGR_NL_Store', 'cleanup' ) );
