<?php
defined( 'ABSPATH' ) || exit;

/** Settings > Newsletter. */
class ITCMSGR_NL_Admin {

	const CAP = 'manage_options';

	public static function tabs() {
		$tabs = array( 'subscribers' => __( 'View Subscribers', 'itcms-wp-newsletter' ), 'general' => __( 'General Options', 'itcms-wp-newsletter' ), 'gdpr' => 'GDPR & Double Opt-in', 'form' => __( 'Form', 'itcms-wp-newsletter' ), 'popup' => 'Popup', 'coupon' => __( 'Coupon', 'itcms-wp-newsletter' ), 'woocommerce' => 'WooCommerce', 'security' => __( 'Protection', 'itcms-wp-newsletter' ), 'log' => __( 'Log', 'itcms-wp-newsletter' ), 'help' => __( 'Helper', 'itcms-wp-newsletter' ) );
		if ( ! class_exists( 'WooCommerce' ) ) {
			unset( $tabs['coupon'], $tabs['woocommerce'] );
		}
		return $tabs;
	}

	/** group => key => array( type, label, help, choices ) */
	public static function fields( $group ) {
		$empty = __( 'Leave empty for the default text.', 'itcms-wp-newsletter' );
		$mail  = $empty . ' ' . __( 'Text or HTML. Without an <html> tag it goes into the standard layout. A button can have its own text: {shop_button:See our gifts}. The part between [coupon] and [/coupon] appears only when the person gets a coupon, and between [no_coupon] and [/no_coupon] only when not; both work in the subject too.', 'itcms-wp-newsletter' ) . ' {coupon_amount} {coupon_minimum} {coupon_days} {site_name} {subscriber_email}';
		$all   = array(
			'general'     => array(
				'sender_email_address'  => array( 'email', __( 'Sender email', 'itcms-wp-newsletter' ), __( 'Use an address of this site, or the messages may go to spam. Empty: the WooCommerce sender.', 'itcms-wp-newsletter' ) ),
				'sender_name'           => array( 'text', __( 'Sender Name', 'itcms-wp-newsletter' ), __( 'Empty: the site name.', 'itcms-wp-newsletter' ) ),
				'reply_to'              => array( 'email', __( 'Reply-To email', 'itcms-wp-newsletter' ), __( 'Where the answers of customers go. Empty: the sender.', 'itcms-wp-newsletter' ) ),
				'enable_email_sending'  => array( 'check', __( 'Send a welcome email after confirmation', 'itcms-wp-newsletter' ), __( 'Needed for coupons.', 'itcms-wp-newsletter' ) ),
				'email_subject'         => array( 'text', __( 'Email Subject', 'itcms-wp-newsletter' ), $empty ),
				'welcome_email_content' => array( 'html', __( 'Welcome email content (HTML)', 'itcms-wp-newsletter' ), $mail . ' {coupon_box} {coupon_code} {coupon_expiry} {shop_button} {unsubscribe_link}' ),
			),
			'gdpr'        => array(
				'enable_double_optin'        => array( 'check', __( 'Enable Double Opt-in', 'itcms-wp-newsletter' ), __( 'Require email confirmation before subscription is active (recommended for GDPR compliance)', 'itcms-wp-newsletter' ) ),
				'token_expiry_hours'         => array( 'number', __( 'Confirmation Link Expiry (hours)', 'itcms-wp-newsletter' ), '' ),
				'store_ip_address'           => array( 'check', __( 'Store IP Address', 'itcms-wp-newsletter' ), __( 'Kept as proof of consent.', 'itcms-wp-newsletter' ) ),
				'purge_pending_days'         => array( 'number', __( 'Delete unconfirmed requests after (days)', 'itcms-wp-newsletter' ), __( '0 = never. Suggested: 30.', 'itcms-wp-newsletter' ) ),
				'confirmation_email_subject' => array( 'text', __( 'Confirmation Email Subject', 'itcms-wp-newsletter' ), $empty ),
				'confirmation_email_content' => array( 'html', __( 'Confirmation Email Template', 'itcms-wp-newsletter' ), $mail . ' ' . __( 'It must contain {confirmation_button} or {confirmation_link}.', 'itcms-wp-newsletter' ) ),
				'unsubscribe_email_subject'  => array( 'text', __( 'Unsubscribe Email Subject', 'itcms-wp-newsletter' ), $empty ),
				'unsubscribe_email_content'  => array( 'html', __( 'Unsubscribe Email Template', 'itcms-wp-newsletter' ), $empty ),
			),
			'form'        => array(
				'block_title'           => array( 'text', __( 'Title', 'itcms-wp-newsletter' ), '' ),
				'block_subtitle'        => array( 'text', __( 'Subtitle', 'itcms-wp-newsletter' ), '' ),
				'block_text_content'    => array( 'area', __( 'Text', 'itcms-wp-newsletter' ), '' ),
				'terms_agree_content'   => array( 'area', __( 'Terms agree content', 'itcms-wp-newsletter' ), __( 'Links are allowed, for example to the privacy policy. This text is stored as proof of consent.', 'itcms-wp-newsletter' ) ),
				'block_placeholder'     => array( 'text', __( 'Hint inside the email field', 'itcms-wp-newsletter' ), $empty ),
				'block_submit_btn_text' => array( 'text', __( 'Submit button text', 'itcms-wp-newsletter' ), '' ),
				'block_note'            => array( 'area', __( 'Small print', 'itcms-wp-newsletter' ), __( 'For example the terms of the coupon. The texts of the form accept {coupon_amount} {coupon_minimum} {coupon_days}.', 'itcms-wp-newsletter' ) ),
				'accent'                => array( 'color', __( 'Colour of buttons and links', 'itcms-wp-newsletter' ), '' ),
			),
			'popup'       => array(
				'enabled'    => array( 'check', __( 'Show the form in a popup', 'itcms-wp-newsletter' ), __( 'Never on cart, checkout and account pages, nor to active subscribers.', 'itcms-wp-newsletter' ) ),
				'delay'      => array( 'number', __( 'Open after (seconds)', 'itcms-wp-newsletter' ), '' ),
				'pages'      => array( 'number', __( 'Or on page number', 'itcms-wp-newsletter' ), __( '2 = as soon as the visitor opens a second page. 0 = only by time.', 'itcms-wp-newsletter' ) ),
				'again_days' => array( 'number', __( 'Show again after (days)', 'itcms-wp-newsletter' ), '' ),
			),
			'coupon'      => array(
				'enabled'      => array( 'check', __( 'Give a personal coupon to each new subscriber', 'itcms-wp-newsletter' ), __( 'One code per address, usable once and only with that email. It is sent in the welcome email.', 'itcms-wp-newsletter' ) ),
				'type'         => array( 'select', __( 'Discount type', 'itcms-wp-newsletter' ), '', array( 'fixed_cart' => __( 'Fixed amount', 'itcms-wp-newsletter' ), 'percent' => __( 'Percentage', 'itcms-wp-newsletter' ) ) ),
				'amount'       => array( 'decimal', __( 'Amount', 'itcms-wp-newsletter' ), '' ),
				'minimum'      => array( 'decimal', __( 'Minimum order', 'itcms-wp-newsletter' ), __( 'Empty: no minimum.', 'itcms-wp-newsletter' ) ),
				'days'         => array( 'number', __( 'Valid for (days)', 'itcms-wp-newsletter' ), __( '0 = no end date.', 'itcms-wp-newsletter' ) ),
				'first_order'  => array( 'check', __( 'First order only', 'itcms-wp-newsletter' ), '' ),
				'exclude_sale' => array( 'check', __( 'Not for products on sale', 'itcms-wp-newsletter' ), __( 'Products on sale do not count for the minimum order.', 'itcms-wp-newsletter' ) ),
			),
			'woocommerce' => array(
				'enable_subscribe_on_order' => array( 'check', __( 'Show newsletter checkbox at checkout', 'itcms-wp-newsletter' ), __( 'The box is never ticked in advance.', 'itcms-wp-newsletter' ) ),
				'account_tab'               => array( 'check', __( 'Show the Newsletter tab in My Account', 'itcms-wp-newsletter' ), '' ),
				'checkout_checkbox_text'    => array( 'text', __( 'Checkout checkbox text', 'itcms-wp-newsletter' ), $empty ),
			),
			'security'    => array(
				'per_hour'      => array( 'number', __( 'Requests per visitor per hour', 'itcms-wp-newsletter' ), '' ),
				'site_per_hour' => array( 'number', __( 'Confirmation emails per hour, whole site', 'itcms-wp-newsletter' ), __( 'Protects the reputation of your mail server.', 'itcms-wp-newsletter' ) ),
				'proxy'         => array( 'select', __( 'The site is behind', 'itcms-wp-newsletter' ), __( 'Choose Cloudflare only if the site uses it, so that the real visitor address is counted.', 'itcms-wp-newsletter' ), array( '' => __( 'Nothing / other', 'itcms-wp-newsletter' ), 'cloudflare' => 'Cloudflare' ) ),
				'log_days'      => array( 'number', __( 'Keep technical events of the log for (days)', 'itcms-wp-newsletter' ), __( '0 = never delete. The history of consent is always kept.', 'itcms-wp-newsletter' ) ),
			),
		);
		return isset( $all[ $group ] ) ? $all[ $group ] : array();
	}

	public static function register() {
		foreach ( array( 'general', 'gdpr', 'form', 'popup', 'coupon', 'woocommerce', 'security' ) as $group ) {
			register_setting( 'itcmsgr_nl_' . $group, 'itcmsgr_nl_' . $group . '_options', array( 'type' => 'array', 'sanitize_callback' => function ( $input ) use ( $group ) {
				return self::sanitize( $group, $input );
			} ) );
		}
	}

	private static function sanitize( $group, $input ) {
		$input = is_array( $input ) ? $input : array();
		$old   = get_option( 'itcmsgr_nl_' . $group . '_options' );
		$out   = is_array( $old ) ? $old : array();
		foreach ( self::fields( $group ) as $key => $field ) {
			$value = isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? (string) $input[ $key ] : '';
			switch ( $field[0] ) {
				case 'check':
					$value = '' !== $value && '0' !== $value ? '1' : '';
					break;
				case 'number':
					$value = absint( $value );
					break;
				case 'decimal':
					$value = '' === trim( $value ) ? '' : (string) abs( (float) str_replace( ',', '.', $value ) );
					break;
				case 'email':
					$value = sanitize_email( $value );
					break;
				case 'color':
					$value = sanitize_hex_color( $value ) ?: '#1f4fa3';
					break;
				case 'select':
					$value = isset( $field[3][ $value ] ) ? $value : (string) key( $field[3] );
					break;
				case 'html':
					$value = current_user_can( 'unfiltered_html' ) ? trim( $value ) : wp_kses_post( $value );
					break;
				case 'area':
					$value = wp_kses_post( $value );
					break;
				default:
					$value = sanitize_text_field( $value );
			}
			$out[ $key ] = $value;
		}
		if ( 'gdpr' === $group && '' !== trim( $out['confirmation_email_content'] ) && ! preg_match( '~\{confirmation_(link|button)~', $out['confirmation_email_content'] ) ) {
			$out['confirmation_email_content'] = isset( $old['confirmation_email_content'] ) ? $old['confirmation_email_content'] : '';
			add_settings_error( 'itcmsgr-newsletter', 'itcmsgr_nl_link', __( 'The confirmation email was not changed: the confirmation button is missing.', 'itcms-wp-newsletter' ) );
		}
		return $out;
	}

	public static function menu() {
		add_options_page( __( 'Newsletter', 'itcms-wp-newsletter' ), __( 'Newsletter', 'itcms-wp-newsletter' ), self::CAP, 'itcmsgr-newsletter', array( __CLASS__, 'page' ) );
	}

	/** Things that would make the plugin fail quietly. */
	public static function warnings() {
		$out   = array();
		$sends = ITCMSGR_NL_Options::get( 'general', 'enable_email_sending' );
		if ( ITCMSGR_NL_Options::get( 'coupon', 'enabled' ) && ! $sends ) {
			$out[] = __( 'Coupons are on but the welcome email is off, so nobody receives a code.', 'itcms-wp-newsletter' );
		}
		if ( ITCMSGR_NL_Options::get( 'coupon', 'enabled' ) && ! itcmsgr_nl_wc_coupons_on() ) {
			$out[] = __( 'Coupons are disabled in the WooCommerce settings.', 'itcms-wp-newsletter' );
		}
		if ( ! ITCMSGR_NL_Options::get( 'gdpr', 'enable_double_optin' ) ) {
			$out[] = __( 'Double opt-in is off: anybody can subscribe the address of somebody else.', 'itcms-wp-newsletter' );
		}
		return $out;
	}

	public static function page() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$tabs = self::tabs();
		$tab  = isset( $_GET['tab'], $tabs[ $_GET['tab'] ] ) ? sanitize_key( $_GET['tab'] ) : 'subscribers';
		echo '<div class="wrap"><h1>' . esc_html__( 'Newsletter', 'itcms-wp-newsletter' ) . '</h1>';
		settings_errors( 'itcmsgr-newsletter' );
		foreach ( self::warnings() as $text ) {
			echo '<div class="notice notice-warning"><p>' . esc_html( $text ) . '</p></div>';
		}
		echo '<nav class="nav-tab-wrapper">';
		foreach ( $tabs as $key => $label ) {
			echo '<a class="nav-tab' . ( $key === $tab ? ' nav-tab-active' : '' ) . '" href="' . esc_url( admin_url( 'options-general.php?page=itcmsgr-newsletter&tab=' . $key ) ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</nav>';
		if ( 'subscribers' === $tab ) {
			self::subscribers();
		} elseif ( 'log' === $tab ) {
			self::log();
		} elseif ( 'help' === $tab ) {
			self::help();
		} else {
			self::settings( $tab );
		}
		echo '</div>';
	}

	private static function settings( $group ) {
		$values = ITCMSGR_NL_Options::all( $group );
		echo '<form method="post" action="options.php">';
		settings_fields( 'itcmsgr_nl_' . $group );
		echo '<table class="form-table" role="presentation">';
		foreach ( self::fields( $group ) as $key => $f ) {
			$name  = 'itcmsgr_nl_' . $group . '_options[' . $key . ']';
			$id    = 'itcmsgr-nl-' . $key;
			$value = (string) $values[ $key ];
			echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $f[1] ) . '</label></th><td>';
			if ( 'check' === $f[0] ) {
				echo '<input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( ! empty( $value ), true, false ) . '>';
			} elseif ( 'select' === $f[0] ) {
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( $f[3] as $k => $label ) {
					echo '<option value="' . esc_attr( $k ) . '"' . selected( $value, (string) $k, false ) . '>' . esc_html( $label ) . '</option>';
				}
				echo '</select>';
			} elseif ( 'html' === $f[0] || 'area' === $f[0] ) {
				echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" class="large-text' . ( 'html' === $f[0] ? ' code' : '' ) . '" rows="' . ( 'html' === $f[0] ? 10 : 3 ) . '">' . esc_textarea( $value ) . '</textarea>';
			} else {
				$type = array( 'number' => 'number" min="0', 'email' => 'email', 'decimal' => 'text" inputmode="decimal', 'color' => 'color' );
				echo '<input type="' . ( isset( $type[ $f[0] ] ) ? $type[ $f[0] ] : 'text' ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" class="' . ( in_array( $f[0], array( 'number', 'decimal' ), true ) ? 'small-text' : 'regular-text' ) . '">'; // phpcs:ignore
			}
			echo $f[2] ? '<p class="description">' . esc_html( $f[2] ) . '</p>' : '';
			echo '</td></tr>';
		}
		echo '</table>';
		submit_button();
		echo '</form>';
	}

	/** With plain permalinks the emails use longer addresses, which always work. Otherwise our two rules must be in the database. */
	private static function links_ok() {
		return ! get_option( 'permalink_structure' ) || array_filter( array_keys( (array) get_option( 'rewrite_rules' ) ), function ( $rule ) {
			return 0 === strpos( $rule, '^newsletter/confirm/' );
		} );
	}

	/** What is ready, what is missing, and where to change it. */
	public static function checklist() {
		list( $email, $name ) = ITCMSGR_NL_Options::sender();
		$shop = class_exists( 'WooCommerce' );
		$c    = ITCMSGR_NL_Options::all( 'coupon' );
		$list = array( // done, text, tab
			array( (bool) ITCMSGR_NL_Options::get( 'general', 'sender_email_address' ), sprintf( __( 'Sender: %s', 'itcms-wp-newsletter' ), $name . ' <' . $email . '>' ), 'general' ),
			array( (bool) ITCMSGR_NL_Options::get( 'gdpr', 'enable_double_optin' ), __( 'Double opt-in is on', 'itcms-wp-newsletter' ), 'gdpr' ),
			array( self::links_ok(), __( 'Links of the emails (Settings > Permalinks). The plugin never changes the .htaccess file.', 'itcms-wp-newsletter' ), '' ),
			array( false !== stripos( ITCMSGR_NL_Options::get( 'form', 'terms_agree_content' ), '<a ' ), __( 'The consent text has a link to the privacy policy', 'itcms-wp-newsletter' ), 'form' ),
			array( (bool) ITCMSGR_NL_Options::get( 'popup', 'enabled' ), __( 'The popup is on (optional)', 'itcms-wp-newsletter' ), 'popup' ),
		);
		if ( $shop ) {
			$list[] = array( $c['enabled'] && (float) $c['amount'] > 0, __( 'Personal coupon (optional)', 'itcms-wp-newsletter' ) . ( (float) $c['amount'] > 0 ? ': ' . ITCMSGR_NL_Mailer::fill( '{coupon_amount}', true ) . ( (float) $c['minimum'] > 0 ? ' / ' . ITCMSGR_NL_Mailer::fill( '{coupon_minimum}', true ) : '' ) : '' ), 'coupon' );
			$list[] = array( (bool) ITCMSGR_NL_Options::get( 'woocommerce', 'enable_subscribe_on_order' ), __( 'Checkbox at checkout (optional)', 'itcms-wp-newsletter' ), 'woocommerce' );
		}
		return $list;
	}

	private static function help() {
		echo '<h2>' . esc_html__( '1. What is ready', 'itcms-wp-newsletter' ) . '</h2><table class="widefat striped" style="max-width:760px"><tbody>';
		foreach ( self::checklist() as $row ) {
			echo '<tr><td style="width:90px"><strong style="color:' . ( $row[0] ? '#14532d' : '#8a4b00' ) . '">' . esc_html( $row[0] ? __( 'Ready', 'itcms-wp-newsletter' ) : __( 'Not set', 'itcms-wp-newsletter' ) ) . '</strong></td><td>' . esc_html( $row[1] ) . '</td><td style="width:90px"><a href="' . esc_url( $row[2] ? admin_url( 'options-general.php?page=itcmsgr-newsletter&tab=' . $row[2] ) : admin_url( 'options-permalink.php' ) ) . '">' . esc_html__( 'Change', 'itcms-wp-newsletter' ) . '</a></td></tr>';
		}
		echo '</tbody></table><h2>' . esc_html__( '2. Put the form on the site', 'itcms-wp-newsletter' ) . '</h2><p>' . esc_html__( 'Paste one of these in a page, a widget or the footer:', 'itcms-wp-newsletter' ) . '</p><table class="widefat striped" style="max-width:760px"><tbody>';
		foreach ( array(
			'[itcmsgr_print_the_subscription_block type="widget"]' => __( 'Compact form, for the footer', 'itcms-wp-newsletter' ),
			'[itcmsgr_print_the_subscription_block type="widget" color="#ffffff"]' => __( 'The same with white text, for a dark background', 'itcms-wp-newsletter' ),
			'[itcmsgr_print_the_subscription_block]' => __( 'Form with title, for a page', 'itcms-wp-newsletter' ),
			'[itcmsgr_subscription_manager]' => __( 'Panel for logged-in users. WooCommerce also shows it in My Account.', 'itcms-wp-newsletter' ),
		) as $code => $text ) {
			echo '<tr><td><code>' . esc_html( $code ) . '</code></td><td>' . esc_html( $text ) . '</td></tr>';
		}
		echo '</tbody></table><h2>' . esc_html__( '3. See the emails', 'itcms-wp-newsletter' ) . '</h2><p>' . esc_html( sprintf( __( 'Sends the confirmation and the welcome email only to you, at %s. No subscriber and no coupon is created.', 'itcms-wp-newsletter' ), wp_get_current_user()->user_email ) ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="itcmsgr_nl_subscribers"><input type="hidden" name="do" value="test">';
		wp_nonce_field( 'itcmsgr_nl_subscribers' );
		echo '<button class="button button-primary">' . esc_html__( 'Send me test emails', 'itcms-wp-newsletter' ) . '</button></form><h2>' . esc_html__( '4. After every change', 'itcms-wp-newsletter' ) . '</h2><p>' . esc_html__( 'If the site uses a page cache or Cloudflare, purge it so that visitors see the new form.', 'itcms-wp-newsletter' ) . '</p>';
	}

	private static function query() {
		return array( 'status' => isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : '', 'search' => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '' );
	}

	private static function subscribers() {
		require_once ITCMSGR_NL_DIR . 'includes/admin-table.php';
		$one = isset( $_GET['history'] ) ? ITCMSGR_NL_Store::by_id( absint( $_GET['history'] ) ) : null;
		if ( $one ) {
			self::history( $one );
			return;
		}
		$table = new ITCMSGR_NL_Table( self::query() );
		$table->prepare_items();
		$names = ITCMSGR_NL_Table::statuses();
		$link = function ( $status ) {
			return esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=itcmsgr_nl_subscribers&do=export&status=' . $status ), 'itcmsgr_nl_subscribers' ) );
		};
		echo '<p style="margin:16px 0"><a class="button button-primary" href="' . $link( 'confirmed' ) . '">' . esc_html__( 'Export active subscribers (CSV)', 'itcms-wp-newsletter' ) . '</a> <a class="button" href="' . $link( '' ) . '">' . esc_html__( 'Export all (CSV)', 'itcms-wp-newsletter' ) . '</a></p>'; // phpcs:ignore -- escaped in $link
		echo '<ul class="subsubsub">';
		$links = array( '' => __( 'All', 'itcms-wp-newsletter' ) ) + $names;
		$parts = array();
		foreach ( $links as $key => $label ) {
			$parts[] = '<li><a href="' . esc_url( admin_url( 'options-general.php?page=itcmsgr-newsletter' . ( $key ? '&status=' . $key : '' ) ) ) . '"' . ( self::query()['status'] === $key ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html( $label ) . ' <span class="count">(' . number_format_i18n( ITCMSGR_NL_Store::count( array( 'status' => $key ) ) ) . ')</span></a></li>';
		}
		echo implode( ' | ', $parts ) . '</ul>'; // phpcs:ignore -- escaped above
		echo '<form method="get"><input type="hidden" name="page" value="itcmsgr-newsletter"><input type="hidden" name="status" value="' . esc_attr( self::query()['status'] ) . '">';
		$table->search_box( __( 'Search by email...', 'itcms-wp-newsletter' ), 'itcmsgr-newsletter' );
		echo '</form><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="itcmsgr_nl_subscribers"><input type="hidden" name="status" value="' . esc_attr( self::query()['status'] ) . '"><input type="hidden" name="s" value="' . esc_attr( self::query()['search'] ) . '">';
		wp_nonce_field( 'itcmsgr_nl_subscribers' );
		$table->display();
		echo '<p><button class="button" name="do" value="export">' . esc_html__( 'Export CSV', 'itcms-wp-newsletter' ) . '</button></p></form>';
	}

	private static function history( $row ) {
		echo '<h2>' . esc_html__( 'Consent history', 'itcms-wp-newsletter' ) . ': ' . esc_html( $row->subscriber_email ) . '</h2>';
		self::event_table( ITCMSGR_NL_Store::history( $row->id ), 'consent_text', __( 'Consent Text', 'itcms-wp-newsletter' ) );
		echo '<p><a href="' . esc_url( admin_url( 'options-general.php?page=itcmsgr-newsletter' ) ) . '">&larr; ' . esc_html__( 'View Subscribers', 'itcms-wp-newsletter' ) . '</a></p>';
	}

	/** Used by the history of one person and by the log. $extra: the column that differs. */
	private static function event_table( $rows, $extra, $extra_label ) {
		$names = self::events();
		echo '<table class="widefat striped"><thead><tr>';
		foreach ( array( __( 'Date', 'itcms-wp-newsletter' ), __( 'Event', 'itcms-wp-newsletter' ), $extra_label, 'IP', __( 'Source', 'itcms-wp-newsletter' ) ) as $head ) {
			echo '<th>' . esc_html( $head ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $rows as $e ) {
			echo '<tr><td>' . esc_html( get_date_from_gmt( $e->happened_at, 'd/m/Y H:i:s' ) ) . '</td><td>' . esc_html( isset( $names[ $e->event ] ) ? $names[ $e->event ] : $e->event ) . '</td><td>' . esc_html( $e->$extra ) . '</td><td>' . esc_html( $e->ip_address ) . '</td><td>' . esc_html( $e->source ) . '</td></tr>';
		}
		echo $rows ? '' : '<tr><td colspan="5">' . esc_html__( 'Nothing here yet.', 'itcms-wp-newsletter' ) . '</td></tr>';
		echo '</tbody></table>';
	}

	/** Every action on subscribers comes through here: capability first, then nonce. */
	public static function action() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Unauthorized', 'itcms-wp-newsletter' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'itcmsgr_nl_subscribers' );
		$ids  = isset( $_REQUEST['ids'] ) ? array_filter( array_map( 'absint', (array) $_REQUEST['ids'] ) ) : array();
		$bulk = isset( $_REQUEST['bulk'] ) && '-1' !== $_REQUEST['bulk'] ? $_REQUEST['bulk'] : ( isset( $_REQUEST['bulk2'] ) ? $_REQUEST['bulk2'] : '' );
		$do   = sanitize_key( isset( $_REQUEST['do'] ) ? $_REQUEST['do'] : $bulk );
		if ( 'export' === $do ) {
			self::export( array( 'ids' => $ids, 'status' => isset( $_REQUEST['status'] ) ? sanitize_key( $_REQUEST['status'] ) : '', 'search' => isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '' ) );
		}
		if ( 'export_log' === $do ) {
			$q = self::log_query();
			self::csv( 'newsletter-log', array( 'happened_at' => 'Date', 'event' => 'Event', 'subscriber_email' => 'Email', 'ip_address' => 'IP Address', 'source' => 'Source', 'consent_text' => 'Consent Text' ), function ( $offset ) use ( $q ) {
				return ITCMSGR_NL_Store::log_rows( $q, 1000, $offset );
			} );
		}
		$text = '';
		if ( 'clean_log' === $do ) {
			$text = sprintf( __( 'Deleted: %d', 'itcms-wp-newsletter' ), ITCMSGR_NL_Store::log_clean( max( 1, isset( $_POST['days'] ) ? absint( $_POST['days'] ) : 90 ) ) );
		} elseif ( 'delete' === $do ) {
			$text = sprintf( __( 'Deleted: %d', 'itcms-wp-newsletter' ), ITCMSGR_NL_Store::delete( $ids ) );
		} elseif ( in_array( $do, array( 'bounced', 'complaint' ), true ) ) {
			foreach ( $ids as $id ) {
				if ( ITCMSGR_NL_Store::by_id( $id ) && ITCMSGR_NL_Store::update( $id, array( 'status' => $do, 'confirmation_token' => null, 'token_expires' => null ) ) ) {
					ITCMSGR_NL_Store::log( $do, ITCMSGR_NL_Store::by_id( $id ) );
				}
			}
			$text = sprintf( __( 'Changed: %d', 'itcms-wp-newsletter' ), count( $ids ) );
		} elseif ( 'test' === $do ) {
			$to   = wp_get_current_user()->user_email;
			$gift = ITCMSGR_NL_Coupon::will_give( null );
			$sent = ITCMSGR_NL_Mailer::confirmation( $to, str_repeat( '0', 64 ), $gift ) && ITCMSGR_NL_Mailer::welcome( (object) array( 'subscriber_email' => $to, 'unsubscribe_token' => str_repeat( '0', 64 ) ), $gift ? array( 'NL-TEST-000000', sprintf( __( 'Valid until %s', 'itcms-wp-newsletter' ), wp_date( get_option( 'date_format' ), time() + absint( ITCMSGR_NL_Options::get( 'coupon', 'days' ) ) * DAY_IN_SECONDS ) ) ) : null );
			$text = $sent ? sprintf( __( 'Test emails sent to %s.', 'itcms-wp-newsletter' ), $to ) : __( 'Failed to send email', 'itcms-wp-newsletter' );
		} elseif ( 'resend' === $do && $ids ) {
			$row    = ITCMSGR_NL_Store::by_id( reset( $ids ) );
			$result = $row && 'pending' === $row->status ? ITCMSGR_NL_Signup::subscribe( $row->subscriber_email, $row->subscription_type, (string) $row->consent_text, true ) : 'error';
			$text   = 'pending' === $result ? __( 'Confirmation email sent', 'itcms-wp-newsletter' ) : ( 'wait' === $result ? __( 'A message was sent to this address a short time ago. Try again later.', 'itcms-wp-newsletter' ) : __( 'Failed to send email', 'itcms-wp-newsletter' ) );
		}
		if ( $text ) {
			set_transient( 'itcmsgr_nl_notice_' . get_current_user_id(), $text, 60 );
		}
		wp_safe_redirect( admin_url( 'options-general.php?page=itcmsgr-newsletter' . ( 'test' === $do ? '&tab=help' : ( 'clean_log' === $do ? '&tab=log' : '' ) ) ) );
		exit;
	}

	public static function notice() {
		$text = get_transient( 'itcmsgr_nl_notice_' . get_current_user_id() );
		if ( $text ) {
			delete_transient( 'itcmsgr_nl_notice_' . get_current_user_id() );
			echo '<div class="notice notice-info is-dismissible"><p>' . esc_html( $text ) . '</p></div>';
		}
	}

	private static function export( $args ) {
		$cols = array( 'id' => 'ID', 'subscriber_email' => 'Email', 'subscription_type' => 'Source', 'status' => 'Status', 'timestamp' => 'Subscribed', 'confirmed_at' => 'Confirmed', 'unsubscribed_at' => 'Unsubscribed', 'ip_address' => 'IP Address', 'consent_text' => 'Consent Text', 'coupon_code' => 'Coupon' );
		self::csv( 'newsletter' . ( empty( $args['status'] ) ? '' : '-' . $args['status'] ), $cols, function ( $offset ) use ( $args ) {
			return ITCMSGR_NL_Store::rows( $args, 1000, $offset );
		} );
	}

	/** Sends a CSV file. Times are in the time zone of the site. */
	private static function csv( $name, $cols, $fetch ) {
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=' . sanitize_file_name( $name . '-' . wp_date( 'Y-m-d' ) . '.csv' ) );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" );
		$sep = ';' === substr( __( 'CSV separator that Excel expects in this language: ,', 'itcms-wp-newsletter' ), -1 ) ? ';' : ',';
		fputcsv( $out, array_values( $cols ), $sep, '"', '' );
		for ( $page = 0; $rows = $fetch( $page * 1000 ); ++$page ) { // phpcs:ignore
			foreach ( $rows as $row ) {
				$line = array();
				foreach ( array_keys( $cols ) as $key ) {
					$value = (string) $row->$key;
					if ( $value && in_array( $key, array( 'timestamp', 'confirmed_at', 'unsubscribed_at', 'happened_at' ), true ) ) {
						$value = get_date_from_gmt( $value, 'Y-m-d H:i:s' );
					}
					$line[] = preg_match( '/^[=+\-@\t\r]/', $value ) ? "'" . $value : $value; // no formulas in Excel
				}
				fputcsv( $out, $line, $sep, '"', '' );
			}
		}
		exit;
	}

	public static function events() {
		require_once ITCMSGR_NL_DIR . 'includes/admin-table.php';
		return array( 'requested' => __( 'Asked to subscribe', 'itcms-wp-newsletter' ), 'resent' => __( 'Confirmation email sent again', 'itcms-wp-newsletter' ), 'confirmed' => __( 'Confirmed', 'itcms-wp-newsletter' ), 'unsubscribed' => __( 'Left the newsletter', 'itcms-wp-newsletter' ), 'link_sent' => __( 'Unsubscribe link sent', 'itcms-wp-newsletter' ), 'bounced' => __( 'Undeliverable', 'itcms-wp-newsletter' ), 'complaint' => __( 'Spam complaint', 'itcms-wp-newsletter' ), 'limit' => __( 'Visitor blocked: too many requests', 'itcms-wp-newsletter' ), 'site_limit' => __( 'Limit of the whole site reached', 'itcms-wp-newsletter' ), 'mail_failed' => __( 'The email was not sent', 'itcms-wp-newsletter' ) );
	}

	private static function log_query() {
		$event = isset( $_REQUEST['event'] ) ? sanitize_key( $_REQUEST['event'] ) : '';
		return array( 'event' => isset( self::events()[ $event ] ) ? $event : '', 'search' => isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '' );
	}

	/** Tab: latest events with time and IP, export, maintenance. */
	private static function log() {
		$q      = self::log_query();
		$names  = self::events();
		$total  = ITCMSGR_NL_Store::log_count( $q );
		$pages  = max( 1, (int) ceil( $total / 100 ) );
		$page   = min( $pages, max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 ) );
		$hidden = '<input type="hidden" name="event" value="' . esc_attr( $q['event'] ) . '"><input type="hidden" name="s" value="' . esc_attr( $q['search'] ) . '">';
		$post   = '<form method="post" style="display:inline-block;margin-right:24px" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="itcmsgr_nl_subscribers">' . wp_nonce_field( 'itcmsgr_nl_subscribers', '_wpnonce', true, false );
		echo '<form method="get" style="margin:16px 0"><input type="hidden" name="page" value="itcmsgr-newsletter"><input type="hidden" name="tab" value="log"><select name="event" aria-label="' . esc_attr__( 'Event', 'itcms-wp-newsletter' ) . '"><option value="">' . esc_html__( 'All', 'itcms-wp-newsletter' ) . '</option>';
		foreach ( $names as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $q['event'], $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select> <input type="search" name="s" value="' . esc_attr( $q['search'] ) . '" placeholder="' . esc_attr__( 'Email or IP', 'itcms-wp-newsletter' ) . '" aria-label="' . esc_attr__( 'Email or IP', 'itcms-wp-newsletter' ) . '"> <button class="button">' . esc_html__( 'Search', 'itcms-wp-newsletter' ) . '</button></form>';
		self::event_table( ITCMSGR_NL_Store::log_rows( $q, 100, 100 * ( $page - 1 ) ), 'subscriber_email', 'Email' );
		echo '<p>' . esc_html( sprintf( __( 'Events: %1$s. Page %2$d of %3$d.', 'itcms-wp-newsletter' ), number_format_i18n( $total ), $page, $pages ) );
		foreach ( array( $page - 1 => __( 'Newer', 'itcms-wp-newsletter' ), $page + 1 => __( 'Older', 'itcms-wp-newsletter' ) ) as $to => $label ) {
			echo $to >= 1 && $to <= $pages ? ' <a class="button" href="' . esc_url( add_query_arg( array( 'page' => 'itcmsgr-newsletter', 'tab' => 'log', 'event' => $q['event'], 's' => rawurlencode( $q['search'] ), 'paged' => $to ), admin_url( 'options-general.php' ) ) ) . '">' . esc_html( $label ) . '</a>' : '';
		}
		echo '</p>' . $post . $hidden . '<button class="button button-primary" name="do" value="export_log">' . esc_html__( 'Export the log (CSV)', 'itcms-wp-newsletter' ) . '</button></form>'; // phpcs:ignore -- escaped above
		$days = absint( ITCMSGR_NL_Options::get( 'security', 'log_days' ) );
		echo '<h2>' . esc_html__( 'Log maintenance', 'itcms-wp-newsletter' ) . '</h2><p>' . esc_html( $days ? sprintf( __( 'Technical events (limits, failed emails, unsubscribe links) are deleted automatically after %d days.', 'itcms-wp-newsletter' ), $days ) : __( 'Technical events are not deleted automatically.', 'itcms-wp-newsletter' ) ) . ' <a href="' . esc_url( admin_url( 'options-general.php?page=itcmsgr-newsletter&tab=security' ) ) . '">' . esc_html__( 'Change', 'itcms-wp-newsletter' ) . '</a><br>' . esc_html__( 'Requests, confirmations and withdrawals are proof of consent: they stay until the subscriber is deleted.', 'itcms-wp-newsletter' ) . '</p>';
		echo $post . '<label>' . esc_html__( 'Delete technical events older than', 'itcms-wp-newsletter' ) . ' <select name="days">'; // phpcs:ignore -- escaped above
		foreach ( array( 7, 30, 90, 180, 365 ) as $n ) {
			echo '<option value="' . (int) $n . '"' . selected( 30, $n, false ) . '>' . esc_html( sprintf( __( '%d days', 'itcms-wp-newsletter' ), $n ) ) . '</option>';
		}
		echo '</select></label> <button class="button" name="do" value="clean_log">' . esc_html__( 'Clean now', 'itcms-wp-newsletter' ) . '</button></form>';
	}
}
function itcmsgr_nl_wc_coupons_on() {
	return ! function_exists( 'wc_coupons_enabled' ) || wc_coupons_enabled();
}
add_action( 'admin_init', array( 'ITCMSGR_NL_Admin', 'register' ) );
add_action( 'admin_menu', array( 'ITCMSGR_NL_Admin', 'menu' ) );
add_action( 'admin_notices', array( 'ITCMSGR_NL_Admin', 'notice' ) );
add_action( 'admin_post_itcmsgr_nl_subscribers', array( 'ITCMSGR_NL_Admin', 'action' ) );
add_filter( 'plugin_action_links_' . plugin_basename( ITCMSGR_NL_FILE ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=itcmsgr-newsletter&tab=general' ) ) . '">' . esc_html__( 'Settings', 'itcms-wp-newsletter' ) . '</a>' );
	return $links;
} );
