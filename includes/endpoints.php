<?php
defined( 'ABSPATH' ) || exit;

/** Confirm and unsubscribe pages. Opening a link changes nothing; only the button does. */
class ITCMSGR_NL_Endpoints {

	public static function rules() {
		foreach ( array( 'confirm', 'unsubscribe' ) as $action ) {
			add_rewrite_rule( '^newsletter/' . $action . '/([a-f0-9]{64})/?$', 'index.php?itcmsgr_nl_action=' . $action . '&itcmsgr_nl_token=$matches[1]', 'top' );
		}
		add_rewrite_rule( '^newsletter/unsubscribe/?$', 'index.php?itcmsgr_nl_action=unsubscribe', 'top' );
	}

	public static function handle() {
		$action = (string) get_query_var( 'itcmsgr_nl_action' );
		if ( ! in_array( $action, array( 'confirm', 'unsubscribe' ), true ) ) {
			return;
		}
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
		header( 'X-LiteSpeed-Cache-Control: no-cache' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'Referrer-Policy: no-referrer' );

		$token = (string) get_query_var( 'itcmsgr_nl_token' );
		$post  = isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'];
		if ( 'unsubscribe' === $action && '' === $token ) {
			self::request_page( $post ? self::request() : '' );
			exit;
		}
		$valid = (bool) preg_match( '/^[a-f0-9]{64}$/', $token );
		$state = $valid ? ( 'confirm' === $action ? ITCMSGR_NL_Signup::confirm( $token, $post ) : ITCMSGR_NL_Signup::unsubscribe( $token, $post ) ) : 'invalid';
		$code  = 'invalid' === $state ? 404 : ( 'error' === $state ? 500 : 200 );

		// RFC 8058: the mail program posts here by itself and needs only a status.
		if ( $post && isset( $_POST['List-Unsubscribe'] ) ) {
			status_header( $code );
			header( 'Content-Type: text/plain; charset=utf-8' );
			echo 200 === $code ? 'ok' : 'failed';
			exit;
		}
		status_header( $code );
		self::page( $action, $state, $post );
		exit;
	}

	/** For someone who cannot find our emails: we send a new unsubscribe link. @return string sent | email | many | error */
	private static function request() {
		$in = wp_unslash( $_POST ); // phpcs:ignore -- signed stamp instead of a nonce
		if ( ! empty( $in['itcmsgr_nl_website'] ) ) {
			return 'sent';
		}
		if ( ! ITCMSGR_NL_Guard::stamp_ok( $in ) ) {
			return 'error';
		}
		$email = isset( $in['email'] ) && is_string( $in['email'] ) ? strtolower( sanitize_email( $in['email'] ) ) : '';
		if ( ! is_email( $email ) ) {
			return 'email';
		}
		if ( ! ITCMSGR_NL_Guard::visitor_allowed() || ! ITCMSGR_NL_Guard::site_allowed() ) {
			return 'many';
		}
		$row = ITCMSGR_NL_Store::by_email( $email );
		if ( $row && in_array( $row->status, array( 'confirmed', 'pending' ), true ) && ! get_transient( 'itcmsgr_nl_bye_' . $row->id ) ) {
			if ( ! ITCMSGR_NL_Mailer::unsubscribe_link( $row ) ) {
				ITCMSGR_NL_Store::note( 'mail_failed', 'unsubscribe', $row->id );
				return 'error';
			}
			ITCMSGR_NL_Store::note( 'link_sent', 'unsubscribe', $row->id );
			set_transient( 'itcmsgr_nl_bye_' . $row->id, 1, 10 * MINUTE_IN_SECONDS );
		}
		return 'sent'; // the same answer for every address
	}

	private static function request_page( $state ) {
		$texts = array(
			''      => __( 'Enter your email and we will send you a button to unsubscribe. No account or password needed.', 'itcms-wp-newsletter' ),
			'sent'  => __( 'If this address is subscribed, we have sent you an email with the unsubscribe button. Look in the spam folder too.', 'itcms-wp-newsletter' ),
			'email' => __( 'Please enter a valid email.', 'itcms-wp-newsletter' ),
			'many'  => __( 'Too many requests. Please try again in one hour.', 'itcms-wp-newsletter' ),
			'error' => __( 'An error occurred. Please try again.', 'itcms-wp-newsletter' ),
		);
		$form  = 'sent' === $state ? self::home_link() : '<form method="post" class="itcmsgr-nl-page__form"><input type="hidden" name="stamp" value="' . esc_attr( ITCMSGR_NL_Guard::stamp() ) . '"><input type="email" name="email" class="itcmsgr-nl-email" autocomplete="email" maxlength="200" required aria-label="Email" placeholder="' . esc_attr( ITCMSGR_NL_Options::text( 'form', 'block_placeholder' ) ) . '">' . ITCMSGR_NL_Guard::trap() . '<button type="submit" class="itcmsgr-nl-page__btn">' . esc_html__( 'Send me the unsubscribe button', 'itcms-wp-newsletter' ) . '</button></form>';
		self::show( __( 'Unsubscribe from the newsletter', 'itcms-wp-newsletter' ), $texts[ $state ], $form );
	}

	private static function home_link() {
		return '<p><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Return to Homepage', 'itcms-wp-newsletter' ) . '</a></p>';
	}

	private static function show( $title, $text, $more ) {
		add_filter( 'pre_get_document_title', function () use ( $title ) {
			return $title . ' - ' . get_bloginfo( 'name' );
		}, 99 );
		ITCMSGR_NL_Form::assets();
		list( $bg, $on ) = ITCMSGR_NL_Options::colors();
		get_header();
		echo '<main class="itcmsgr-nl-page" style="--itcmsgr-nl-accent:' . esc_attr( $bg ) . ';--itcmsgr-nl-on:' . esc_attr( $on ) . '"><h1>' . esc_html( $title ) . '</h1><p role="status">' . esc_html( $text ) . '</p>' . $more . '</main>'; // phpcs:ignore -- $more is escaped by the callers
		get_footer();
	}

	private static function page( $action, $state, $post ) {
		$button = '';
		if ( 'confirm' === $action ) {
			$title = __( 'Newsletter Subscription', 'itcms-wp-newsletter' );
			$texts = array(
				'done'    => __( 'Your subscription has been confirmed! Thank you for subscribing.', 'itcms-wp-newsletter' ),
				'expired' => __( 'This confirmation link is invalid or has expired. Please subscribe again.', 'itcms-wp-newsletter' ),
				'invalid' => __( 'This confirmation link is invalid or has expired. Please subscribe again.', 'itcms-wp-newsletter' ),
				'ok'      => $post ? __( 'Your subscription has been confirmed! Thank you for subscribing.', 'itcms-wp-newsletter' ) : __( 'One last step: press the button to complete your subscription.', 'itcms-wp-newsletter' ),
			);
			$button = __( 'Confirm Subscription', 'itcms-wp-newsletter' );
		} else {
			$title = __( 'Unsubscribe', 'itcms-wp-newsletter' );
			$texts = array(
				'done'    => __( 'You have been successfully unsubscribed from our newsletter.', 'itcms-wp-newsletter' ),
				'invalid' => __( 'This unsubscribe link is not valid.', 'itcms-wp-newsletter' ),
				'ok'      => $post ? __( 'You have been successfully unsubscribed from our newsletter.', 'itcms-wp-newsletter' ) : __( 'Press the button to stop receiving our newsletter.', 'itcms-wp-newsletter' ),
			);
			$button = __( 'Unsubscribe', 'itcms-wp-newsletter' );
		}
		if ( 'ok' === $state && ! $post ) {
			$more = '<form method="post"><button type="submit" class="itcmsgr-nl-page__btn">' . esc_html( $button ) . '</button></form>';
		} elseif ( 'unsubscribe' === $action && in_array( $state, array( 'invalid', 'error' ), true ) ) {
			$more = '<p><a href="' . esc_url( ITCMSGR_NL_Mailer::url( 'unsubscribe' ) ) . '">' . esc_html__( 'Get a new unsubscribe link', 'itcms-wp-newsletter' ) . '</a></p>';
		} else {
			$more = self::home_link();
		}
		self::show( $title, isset( $texts[ $state ] ) ? $texts[ $state ] : __( 'An error occurred. Please try again.', 'itcms-wp-newsletter' ), $more );
	}
}
add_action( 'init', array( 'ITCMSGR_NL_Endpoints', 'rules' ) );
add_filter( 'query_vars', function ( $vars ) {
	return array_merge( $vars, array( 'itcmsgr_nl_action', 'itcmsgr_nl_token' ) );
} );
add_action( 'template_redirect', array( 'ITCMSGR_NL_Endpoints', 'handle' ), 0 );
