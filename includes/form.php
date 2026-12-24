<?php
defined( 'ABSPATH' ) || exit;

/** The signup form and its two public ajax calls. */
class ITCMSGR_NL_Form {

	private static $count = 0;

	public static function assets() {
		wp_enqueue_style( 'itcmsgr-newsletter', ITCMSGR_NL_URL . 'css/itcmsgr-newsletter.css', array(), ITCMSGR_NL_VERSION );
		wp_enqueue_script( 'itcmsgr-newsletter', ITCMSGR_NL_URL . 'js/itcmsgr-newsletter.js', array(), ITCMSGR_NL_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}

	/** [itcmsgr_print_the_subscription_block type="widget" color="#ffffff"] */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'type' => '', 'color' => '' ), $atts, 'itcmsgr_print_the_subscription_block' );
		return self::html( 'widget' === $atts['type'], sanitize_hex_color( $atts['color'] ), 'widget' === $atts['type'] ? 'widget' : 'block' );
	}

	public static function html( $compact, $color, $source ) {
		self::assets();
		$id    = 'itcmsgr-nl-' . ( ++self::$count );
		$terms = wp_kses( ITCMSGR_NL_Options::text( 'form', 'terms_agree_content' ), array( 'a' => array( 'href' => true, 'target' => true, 'rel' => true ), 'br' => array(), 'strong' => array(), 'em' => array(), 'b' => array() ) );
		$sub   = ITCMSGR_NL_Mailer::fill( ITCMSGR_NL_Options::text( 'form', 'block_subtitle' ), true );
		$note  = ITCMSGR_NL_Mailer::fill( ITCMSGR_NL_Options::text( 'form', 'block_note' ), true );
		list( $accent, $on ) = ITCMSGR_NL_Options::colors();
		$style = '--itcmsgr-nl-accent:' . $accent . ';--itcmsgr-nl-on:' . $on . ( $color ? ';color:' . $color : '' );

		ob_start();
		?>
<form class="itcmsgr-nl-form<?php echo $compact ? ' itcmsgr-nl-form--compact' : ''; ?>" id="<?php echo esc_attr( $id ); ?>" style="<?php echo esc_attr( $style ); ?>" method="post" novalidate data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-source="<?php echo esc_attr( $source ); ?>" data-email="<?php esc_attr_e( 'Please enter a valid email.', 'itcms-wp-newsletter' ); ?>" data-terms="<?php esc_attr_e( 'Please tick the box to agree.', 'itcms-wp-newsletter' ); ?>" data-error="<?php esc_attr_e( 'An error occurred. Please try again.', 'itcms-wp-newsletter' ); ?>">
		<?php if ( ! $compact ) : ?>
	<p class="itcmsgr-nl-title" id="<?php echo esc_attr( $id ); ?>-title"><?php echo esc_html( ITCMSGR_NL_Mailer::fill( ITCMSGR_NL_Options::text( 'form', 'block_title' ), true ) ); ?></p>
			<?php if ( $sub ) : ?>
	<p class="itcmsgr-nl-subtitle"><?php echo esc_html( $sub ); ?></p>
			<?php endif; ?>
		<?php endif; ?>
	<p class="itcmsgr-nl-text"><?php echo wp_kses_post( nl2br( ITCMSGR_NL_Mailer::fill( ITCMSGR_NL_Options::text( 'form', 'block_text_content' ), true ) ) ); ?></p>
	<div class="itcmsgr-nl-fields">
	<input type="email" class="itcmsgr-nl-email" name="email" autocomplete="email" maxlength="200" required aria-label="Email" aria-describedby="<?php echo esc_attr( $id ); ?>-response" placeholder="<?php echo esc_attr( ITCMSGR_NL_Options::text( 'form', 'block_placeholder' ) ); ?>">
	<?php echo ITCMSGR_NL_Guard::trap(); // phpcs:ignore -- fixed text ?>
	<div class="itcmsgr-nl-terms"><input type="checkbox" id="<?php echo esc_attr( $id ); ?>-agree" name="agree" value="1" required><label for="<?php echo esc_attr( $id ); ?>-agree"><?php echo $terms; // phpcs:ignore -- wp_kses above ?></label></div>
	<button type="submit" class="itcmsgr-nl-submit"><?php echo esc_html( ITCMSGR_NL_Options::text( 'form', 'block_submit_btn_text' ) ); ?></button>
	</div>
	<p class="itcmsgr-nl-response" id="<?php echo esc_attr( $id ); ?>-response" role="status" aria-live="polite"></p>
		<?php if ( $note ) : ?>
	<p class="itcmsgr-nl-note"><?php echo wp_kses_post( nl2br( $note ) ); ?></p>
		<?php endif; ?>
	<p class="itcmsgr-nl-note itcmsgr-nl-bye"><a href="<?php echo esc_url( ITCMSGR_NL_Mailer::url( 'unsubscribe' ) ); ?>" rel="nofollow"><?php esc_html_e( 'Unsubscribe from the newsletter', 'itcms-wp-newsletter' ); ?></a></p>
</form>
		<?php
		return trim( preg_replace( '/>\s+</', '><', ob_get_clean() ) );
	}

	public static function ajax_stamp() {
		nocache_headers();
		wp_send_json( array( 'stamp' => ITCMSGR_NL_Guard::stamp() ) );
	}

	public static function ajax_subscribe() {
		nocache_headers();
		$in = wp_unslash( $_POST );
		$ok = array( 's' => 'pending', 'd' => __( 'Check your email: if the address is not already subscribed, we have sent you a confirmation link. Look in the spam folder too.', 'itcms-wp-newsletter' ) );
		if ( ! empty( $in['itcmsgr_nl_website'] ) ) { // a bot filled the hidden field; it sees the usual answer
			wp_send_json( $ok );
		}
		if ( empty( $in['agree'] ) ) {
			wp_send_json( array( 's' => 'error', 'd' => __( 'Please tick the box to agree.', 'itcms-wp-newsletter' ) ) );
		}
		if ( ! ITCMSGR_NL_Guard::stamp_ok( $in ) ) {
			wp_send_json( array( 's' => 'error', 'd' => __( 'An error occurred. Please try again.', 'itcms-wp-newsletter' ) ) );
		}
		$email = isset( $in['email'] ) && is_string( $in['email'] ) ? sanitize_email( $in['email'] ) : '';
		if ( ! is_email( $email ) ) {
			wp_send_json( array( 's' => 'error', 'd' => __( 'Please enter a valid email.', 'itcms-wp-newsletter' ) ) );
		}
		if ( ! ITCMSGR_NL_Guard::visitor_allowed() ) {
			wp_send_json( array( 's' => 'error', 'd' => __( 'Too many requests. Please try again in one hour.', 'itcms-wp-newsletter' ) ) );
		}
		$source = isset( $in['mode'] ) && in_array( $in['mode'], array( 'popup', 'block' ), true ) ? $in['mode'] : 'widget';
		$result = ITCMSGR_NL_Signup::subscribe( $email, $source, ITCMSGR_NL_Options::text( 'form', 'terms_agree_content' ) );
		$direct = ! ITCMSGR_NL_Options::get( 'gdpr', 'enable_double_optin' );
		if ( 'invalid' === $result ) {
			wp_send_json( array( 's' => 'error', 'd' => __( 'Please enter a valid email.', 'itcms-wp-newsletter' ) ) );
		}
		if ( in_array( $result, array( 'mail_failed', 'error' ), true ) || ( $direct && 'blocked' === $result ) ) {
			wp_send_json( array( 's' => 'error', 'd' => __( 'An error occurred. Please try again.', 'itcms-wp-newsletter' ) ) );
		}
		// "already", "wait" and "pending" get the same answer: nobody learns who is on the list.
		wp_send_json( $direct ? array( 's' => 'ok', 'd' => __( 'You have been subscribed successfully!', 'itcms-wp-newsletter' ) ) : $ok );
	}
}
add_action( 'init', function () {
	add_shortcode( 'itcmsgr_print_the_subscription_block', array( 'ITCMSGR_NL_Form', 'shortcode' ) );
} );
foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $itcmsgr_nl_prefix ) {
	add_action( $itcmsgr_nl_prefix . 'itcmsgr_nl_stamp', array( 'ITCMSGR_NL_Form', 'ajax_stamp' ) );
	add_action( $itcmsgr_nl_prefix . 'itcmsgr_nl_add_subscriber', array( 'ITCMSGR_NL_Form', 'ajax_subscribe' ) );
}
