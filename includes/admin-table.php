<?php
defined( 'ABSPATH' ) || exit;
require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';

/** Subscribers list, paged in the database. */
class ITCMSGR_NL_Table extends WP_List_Table {

	private $args;

	public function __construct( $args ) {
		$this->args = $args;
		parent::__construct( array( 'singular' => 'subscriber', 'plural' => 'subscribers', 'ajax' => false ) );
	}

	public static function statuses() {
		return array( 'confirmed' => __( 'Active', 'itcms-wp-newsletter' ), 'pending' => __( 'Pending', 'itcms-wp-newsletter' ), 'unsubscribed' => __( 'Unsubscribed', 'itcms-wp-newsletter' ), 'bounced' => __( 'Undeliverable', 'itcms-wp-newsletter' ), 'complaint' => __( 'Spam complaint', 'itcms-wp-newsletter' ) );
	}

	public function get_columns() {
		return array( 'cb' => '<input type="checkbox">', 'subscriber_email' => 'Email', 'status' => __( 'Status', 'itcms-wp-newsletter' ), 'subscription_type' => __( 'Source', 'itcms-wp-newsletter' ), 'timestamp' => __( 'Subscribed', 'itcms-wp-newsletter' ), 'consent_text' => __( 'Consent Text', 'itcms-wp-newsletter' ), 'coupon_code' => __( 'Coupon', 'itcms-wp-newsletter' ) );
	}

	public function prepare_items() {
		$this->_column_headers = array( $this->get_columns(), array(), array(), 'subscriber_email' );
		$total                 = ITCMSGR_NL_Store::count( $this->args );
		$this->items           = ITCMSGR_NL_Store::rows( $this->args, 50, 50 * ( $this->get_pagenum() - 1 ) );
		$this->set_pagination_args( array( 'total_items' => $total, 'per_page' => 50 ) );
	}

	protected function bulk_actions( $which = '' ) {
		$name = 'top' === $which ? 'bulk' : 'bulk2';
		echo '<select name="' . esc_attr( $name ) . '"><option value="-1">' . esc_html__( 'Bulk actions', 'itcms-wp-newsletter' ) . '</option><option value="export">' . esc_html__( 'Export Selected', 'itcms-wp-newsletter' ) . '</option><option value="bounced">' . esc_html__( 'Mark as undeliverable', 'itcms-wp-newsletter' ) . '</option><option value="complaint">' . esc_html__( 'Mark as spam complaint', 'itcms-wp-newsletter' ) . '</option><option value="delete">' . esc_html__( 'Delete', 'itcms-wp-newsletter' ) . '</option></select> <button class="button">' . esc_html__( 'Apply', 'itcms-wp-newsletter' ) . '</button>';
	}

	protected function display_tablenav( $which ) {
		echo '<div class="tablenav ' . esc_attr( $which ) . '"><div class="alignleft actions bulkactions">';
		$this->bulk_actions( $which );
		echo '</div>';
		$this->pagination( $which );
		echo '<br class="clear"></div>';
	}

	public function no_items() {
		esc_html_e( 'No subscribers found.', 'itcms-wp-newsletter' );
	}

	protected function column_cb( $row ) {
		return '<input type="checkbox" name="ids[]" value="' . (int) $row->id . '" aria-label="' . esc_attr( $row->subscriber_email ) . '">';
	}

	protected function column_subscriber_email( $row ) {
		$link    = function ( $do ) use ( $row ) {
			return esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=itcmsgr_nl_subscribers&do=' . $do . '&ids=' . (int) $row->id ), 'itcmsgr_nl_subscribers' ) );
		};
		$actions = array( 'history' => '<a href="' . esc_url( admin_url( 'options-general.php?page=itcmsgr-newsletter&history=' . (int) $row->id ) ) . '">' . esc_html__( 'Consent history', 'itcms-wp-newsletter' ) . '</a>' );
		if ( 'pending' === $row->status ) {
			$actions['resend'] = '<a href="' . $link( 'resend' ) . '">' . esc_html__( 'Resend', 'itcms-wp-newsletter' ) . '</a>';
		}
		$actions['delete'] = '<a href="' . $link( 'delete' ) . '" onclick="return confirm(\'' . esc_js( __( 'Delete this subscriber?', 'itcms-wp-newsletter' ) ) . '\')">' . esc_html__( 'Delete', 'itcms-wp-newsletter' ) . '</a>';
		return '<strong>' . esc_html( $row->subscriber_email ) . '</strong>' . $this->row_actions( $actions );
	}

	protected function column_default( $row, $name ) {
		$value = (string) $row->$name;
		if ( 'status' === $name ) {
			$names = self::statuses();
			$value = isset( $names[ $value ] ) ? $names[ $value ] : $value;
		} elseif ( 'timestamp' === $name ) {
			$value = $value ? get_date_from_gmt( $value, 'd/m/Y H:i' ) : '';
		} elseif ( 'consent_text' === $name ) {
			$value = wp_html_excerpt( $value, 80, '…' );
		}
		return esc_html( $value );
	}
}
