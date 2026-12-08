<?php
/**
 * WooCommerce's emails in MentalCart's design.
 *
 * Every WooCommerce email renders between the woocommerce_email_header and
 * woocommerce_email_footer actions, so three files (header, footer, styles)
 * give every email the new look. The order summary and the addresses are
 * MentalCart's own layout too, and the four emails a shop sends most
 * (order confirmed, order on hold, order shipped, and the shop's own "new
 * order" copy) get their own wording, progress line and button.
 *
 * What is NOT changed: every number comes from WooCommerce
 * (get_order_item_totals), every hook other plugins use is still fired
 * (bank details, tracking numbers, download links), plain-text emails are
 * untouched, and the owner's own email settings (heading, extra text,
 * footer text, header image) are used wherever they were changed.
 *
 * Off until the owner switches it on, and the switch is read on every
 * email, so switching it off works from the very next email.
 *
 * @package MentalCart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MentalCart_Emails {

	/** Templates MentalCart has its own version of. */
	const TEMPLATES = array(
		'emails/email-header.php',
		'emails/email-footer.php',
		'emails/email-styles.php',
		'emails/email-order-details.php',
		'emails/email-addresses.php',
		'emails/customer-processing-order.php',
		'emails/customer-on-hold-order.php',
		'emails/customer-completed-order.php',
		'emails/admin-new-order.php',
	);

	/** Emails the test button can send. */
	const TESTABLE = array( 'customer_processing_order', 'customer_completed_order', 'new_order' );

	/** @var WC_Email|null The email being written now. */
	private static $current = null;

	/** @var bool A test send: always MentalCart's design. */
	private static $force = false;

	public static function init() {
		add_filter( 'wc_get_template', array( __CLASS__, 'template' ), 50, 5 );
		add_action( 'woocommerce_email_header', array( __CLASS__, 'remember' ), 1, 2 );
		add_action( 'wp_ajax_mentalcart_test_email', array( __CLASS__, 'test' ) );
	}

	/**
	 * Note which email is being written. Not cleared at the footer on
	 * purpose: WooCommerce fetches the stylesheet AFTER the body, and it has
	 * to match the header the email got.
	 *
	 * @param string        $heading Email heading.
	 * @param WC_Email|null $email   Email.
	 */
	public static function remember( $heading, $email = null ) {
		if ( $email instanceof WC_Email ) {
			self::$current = $email;
		}
	}

	/**
	 * The email a template belongs to. WooCommerce hands its header and
	 * footer templates only the heading, not the email, so they fall back
	 * on the one remember() noted when the header action started.
	 *
	 * @param mixed $email What the template was given.
	 * @return WC_Email|null
	 */
	public static function current( $email = null ) {
		return $email instanceof WC_Email ? $email : self::$current;
	}

	/**
	 * Is the email for the shop (new order, cancelled, failed) rather than
	 * for a customer?
	 *
	 * @param WC_Email|null $email Email.
	 * @return bool
	 */
	public static function to_shop( $email ) {
		return $email instanceof WC_Email && ! $email->is_customer_email();
	}

	/**
	 * Does MentalCart's design apply to this email?
	 *
	 * @param WC_Email|null $email Email, if known.
	 * @return bool
	 */
	private static function applies( $email ) {
		if ( self::$force ) {
			return true;
		}
		$mode = MentalCart_Settings::get( 'emails_mode' );
		if ( 'everyone' === $mode ) {
			return true;
		}
		if ( 'admin' === $mode ) {
			// An email we cannot identify is treated as a customer's and left alone.
			return self::to_shop( $email instanceof WC_Email ? $email : self::$current );
		}
		return false;
	}

	/**
	 * Does this email get MentalCart's design? For add-ons such as
	 * MentalCart Pro, which only add to emails in this design.
	 *
	 * @param WC_Email|null $email Email.
	 * @return bool
	 */
	public static function design_on( $email = null ) {
		return self::applies( $email );
	}

	/** Is this a test send from MentalCart's settings? */
	public static function is_test() {
		return (bool) self::$force;
	}

	/**
	 * @param string $template      Path WooCommerce found.
	 * @param string $template_name Template name.
	 * @param array  $args          Template variables.
	 * @param string $template_path Theme folder.
	 * @param string $default_path  Default folder.
	 * @return string
	 */
	public static function template( $template, $template_name, $args, $template_path = '', $default_path = '' ) {
		if ( ! in_array( $template_name, self::TEMPLATES, true ) ) {
			return $template;
		}
		$email = ( is_array( $args ) && isset( $args['email'] ) ) ? $args['email'] : null;
		if ( ! self::applies( $email ) ) {
			return $template;
		}
		$ours = MENTALCART_PATH . 'templates/' . $template_name;
		return file_exists( $ours ) ? $ours : $template;
	}

	/* ------------------------------------------------------------------
	 * Helpers for the templates
	 * ------------------------------------------------------------------ */

	/**
	 * Colours, following the side cart's colour setting. Emails are always
	 * light: many mail apps force their own dark mode on top.
	 *
	 * @return array
	 */
	public static function colours() {
		$violet = 'violet' === MentalCart_Settings::get( 'accent' );
		/*
		 * MentalCart Pro passes the owner's own colour to the emails here.
		 */
		return (array) apply_filters( 'mentalcart_email_colours', array(
			'accent' => $violet ? '#5b3df5' : '#16161a',
			'on'     => '#ffffff',
			'soft'   => $violet ? '#f1eeff' : '#f1f1f4',
			'ink'    => $violet ? '#0e1120' : '#16161a',
			'text'   => '#4b4b57',
			'muted'  => '#6e6e78',
			'faint'  => '#9a9aa5',
			'line'   => '#ececf2',
			'track'  => '#e7e7ee',
			'save'   => '#0f7b3e',
		) );
	}

	/**
	 * The order an email is about, if it is about one.
	 *
	 * @param WC_Email|null $email Email.
	 * @return WC_Order|null
	 */
	public static function order( $email ) {
		if ( $email instanceof WC_Email && $email->object instanceof WC_Order ) {
			return $email->object;
		}
		return null;
	}

	/**
	 * The little label above the heading.
	 *
	 * @param WC_Email|null $email Email.
	 * @return string
	 */
	public static function label( $email ) {
		if ( ! $email instanceof WC_Email ) {
			return '';
		}
		$labels = array(
			'customer_processing_order' => __( 'Order confirmed', 'mentalcart' ),
			'customer_on_hold_order'    => __( 'Order received', 'mentalcart' ),
			'customer_completed_order'  => __( 'On its way', 'mentalcart' ),
			'customer_refunded_order'   => __( 'Refund', 'mentalcart' ),
			'customer_invoice'          => __( 'Your order', 'mentalcart' ),
			'customer_note'             => __( 'A note about your order', 'mentalcart' ),
			'customer_failed_order'     => __( 'Payment failed', 'mentalcart' ),
			'customer_cancelled_order'  => __( 'Order cancelled', 'mentalcart' ),
			'new_order'                 => __( 'New order', 'mentalcart' ),
			'cancelled_order'           => __( 'Order cancelled', 'mentalcart' ),
			'failed_order'              => __( 'Payment failed', 'mentalcart' ),
		);
		return isset( $labels[ $email->id ] ) ? $labels[ $email->id ] : '';
	}

	/**
	 * The heading. The owner's own heading if they changed it in
	 * WooCommerce > Settings > Emails; otherwise a friendlier one with the
	 * customer's first name.
	 *
	 * @param WC_Email|null $email   Email.
	 * @param string        $heading Heading WooCommerce passed.
	 * @return string
	 */
	public static function heading( $email, $heading ) {
		$order = self::order( $email );
		if ( ! $order || ! method_exists( $email, 'get_default_heading' ) ) {
			return $heading;
		}
		try {
			$default = $email->format_string( $email->get_default_heading() );
		} catch ( \Throwable $e ) {
			return $heading;
		}
		if ( trim( wp_strip_all_tags( $default ) ) !== trim( wp_strip_all_tags( $heading ) ) ) {
			return $heading; // The owner wrote their own.
		}

		$first = trim( (string) $order->get_billing_first_name() );
		$name  = trim( $order->get_formatted_billing_full_name() );
		switch ( $email->id ) {
			case 'customer_processing_order':
				/* translators: %s: customer's first name */
				return '' !== $first ? sprintf( __( 'Thanks for your order, %s.', 'mentalcart' ), $first ) : __( 'Thanks for your order.', 'mentalcart' );
			case 'customer_on_hold_order':
				/* translators: %s: customer's first name */
				return '' !== $first ? sprintf( __( 'We have your order, %s.', 'mentalcart' ), $first ) : __( 'We have your order.', 'mentalcart' );
			case 'customer_completed_order':
				/* translators: %s: customer's first name */
				return '' !== $first ? sprintf( __( 'Your order is on its way, %s.', 'mentalcart' ), $first ) : __( 'Your order is on its way.', 'mentalcart' );
			case 'new_order':
				return '' !== $name
					/* translators: 1: order total, 2: customer name */
					? sprintf( __( '%1$s from %2$s', 'mentalcart' ), wp_strip_all_tags( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ), $name )
					: __( 'New order', 'mentalcart' );
		}
		return $heading;
	}

	/**
	 * Where the order is: 1 confirmed, 2 shipped, 0 for no progress line.
	 *
	 * @param WC_Email|null $email Email.
	 * @return int
	 */
	public static function stage( $email ) {
		if ( ! $email instanceof WC_Email ) {
			return 0;
		}
		if ( 'customer_processing_order' === $email->id ) {
			return 1;
		}
		if ( 'customer_completed_order' === $email->id ) {
			return 2;
		}
		return 0;
	}

	/**
	 * Where "View your order" goes: the customer's account for a customer
	 * with one, the order page (with its key) for a guest, the order screen
	 * for the shop's copy.
	 *
	 * @param WC_Order $order         Order.
	 * @param bool     $sent_to_admin Shop copy.
	 * @return string
	 */
	public static function order_link( $order, $sent_to_admin ) {
		if ( $sent_to_admin ) {
			return $order->get_edit_order_url();
		}
		return $order->get_customer_id() ? $order->get_view_order_url() : $order->get_checkout_order_received_url();
	}

	/**
	 * The top of the four main emails: a short line, the progress line and
	 * the button.
	 *
	 * @param WC_Email|null $email         Email.
	 * @param WC_Order      $order         Order.
	 * @param bool          $sent_to_admin Shop copy.
	 * @param string        $text          The short line.
	 */
	public static function lead( $email, $order, $sent_to_admin, $text ) {
		$c     = self::colours();
		$stage = self::stage( $email );

		echo '<p style="margin:12px 0 0 0; font-size:16px; line-height:25px; color:' . esc_attr( $c['text'] ) . ';">' . esc_html( $text ) . '</p>';

		if ( $stage ) {
			$steps = array( __( 'Confirmed', 'mentalcart' ), __( 'Shipped', 'mentalcart' ), __( 'Delivered', 'mentalcart' ) );
			echo '<table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="margin-top:32px;"><tr>';
			foreach ( $steps as $i => $step ) {
				$pad = 0 === $i ? 'padding-right:4px;' : ( 2 === $i ? 'padding-left:4px;' : 'padding:0 2px;' );
				echo '<td width="' . ( 1 === $i ? '34%' : '33%' ) . '" style="' . esc_attr( $pad ) . '"><div style="height:4px; line-height:4px; font-size:0; border-radius:4px; background-color:' . esc_attr( $i < $stage ? $c['accent'] : $c['track'] ) . ';">&nbsp;</div></td>';
			}
			echo '</tr><tr>';
			foreach ( $steps as $i => $step ) {
				$on = ( $i + 1 === $stage );
				echo '<td style="padding-top:8px; font-size:13px; line-height:18px;' . ( $on ? ' font-weight:700; color:' . esc_attr( $c['ink'] ) : ' color:' . esc_attr( $i < $stage ? $c['muted'] : $c['faint'] ) ) . ';">' . esc_html( $step ) . '</td>';
			}
			echo '</tr></table>';
		}

		$label = $sent_to_admin ? __( 'Open the order', 'mentalcart' ) : __( 'View your order', 'mentalcart' );
		echo '<table role="presentation" border="0" cellpadding="0" cellspacing="0" style="margin-top:32px;"><tr>'
			. '<td class="mc-btn-cell" align="center" style="border-radius:999px; background-color:' . esc_attr( $c['accent'] ) . ';">'
			. '<a href="' . esc_url( self::order_link( $order, $sent_to_admin ) ) . '" style="display:inline-block; padding:15px 30px; font-size:15px; line-height:18px; font-weight:700; color:' . esc_attr( $c['on'] ?? '#ffffff' ) . '; text-decoration:none; border-radius:999px;">' . esc_html( $label ) . '</a>'
			. '</td></tr></table>';
	}

	/**
	 * The owner's "Additional content" for this email, after the details.
	 *
	 * @param string $content Additional content.
	 */
	public static function extra( $content ) {
		if ( '' === trim( (string) $content ) ) {
			return;
		}
		echo '<div class="mc-extra" style="margin-top:32px;">' . wp_kses_post( wpautop( wptexturize( $content ) ) ) . '</div>';
	}

	/**
	 * The shop's address from WooCommerce > Settings > General, on one line.
	 *
	 * @return string
	 */
	public static function shop_address() {
		$country = (string) get_option( 'woocommerce_default_country', '' );
		$country = explode( ':', $country )[0];
		$parts   = array_filter(
			array(
				(string) get_option( 'woocommerce_store_address', '' ),
				(string) get_option( 'woocommerce_store_address_2', '' ),
				(string) get_option( 'woocommerce_store_city', '' ),
				(string) get_option( 'woocommerce_store_postcode', '' ),
				( $country && isset( WC()->countries->countries[ $country ] ) ) ? WC()->countries->countries[ $country ] : '',
			)
		);
		return implode( ', ', $parts );
	}

	/* ------------------------------------------------------------------
	 * Test send
	 * ------------------------------------------------------------------ */

	/**
	 * Send one email, in MentalCart's design, to the person clicking.
	 *
	 * The address is swapped where WooCommerce works out who the email goes
	 * to (woocommerce_email_recipient_<id>), never later in wp_mail: an SMTP
	 * plugin can send before wp_mail's own filters run, and the email would
	 * go to the real customer on the order.
	 */
	public static function test() {
		check_ajax_referer( 'mentalcart_test_email', 'nonce' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do that.', 'mentalcart' ) ), 403 );
		}

		$id = isset( $_POST['email'] ) ? sanitize_key( wp_unslash( $_POST['email'] ) ) : '';
		if ( ! in_array( $id, self::TESTABLE, true ) ) {
			wp_send_json_error( array( 'message' => __( 'Choose an email to send.', 'mentalcart' ) ), 400 );
		}

		$orders = wc_get_orders( array( 'limit' => 1, 'orderby' => 'date', 'order' => 'DESC', 'type' => 'shop_order' ) );
		$order  = $orders ? $orders[0] : null;
		if ( ! $order ) {
			wp_send_json_error( array( 'message' => __( 'There are no orders yet. Place a test order first, then send the test.', 'mentalcart' ) ), 400 );
		}

		$to     = wp_get_current_user()->user_email;
		$emails = WC()->mailer()->get_emails();
		$email  = null;
		foreach ( $emails as $candidate ) {
			if ( $candidate instanceof WC_Email && $candidate->id === $id ) {
				$email = $candidate;
				break;
			}
		}
		if ( ! $email || ! is_email( $to ) ) {
			wp_send_json_error( array( 'message' => __( 'That email could not be sent.', 'mentalcart' ) ), 400 );
		}

		$recipient = static function () use ( $to ) {
			return $to;
		};
		$nobody    = static function () {
			return '';
		};

		self::$force = true;
		add_filter( 'woocommerce_email_recipient_' . $id, $recipient, PHP_INT_MAX );
		add_filter( 'woocommerce_email_cc_recipient_' . $id, $nobody, PHP_INT_MAX );
		add_filter( 'woocommerce_email_bcc_recipient_' . $id, $nobody, PHP_INT_MAX );
		add_filter( 'woocommerce_email_enabled_' . $id, '__return_true', PHP_INT_MAX );
		add_filter( 'woocommerce_new_order_email_allows_resend', '__return_true', PHP_INT_MAX );

		$sent = false;
		$fail = static function () use ( &$sent ) {
			$sent = false;
		};
		$ok   = static function () use ( &$sent ) {
			$sent = true;
		};
		add_action( 'wp_mail_failed', $fail );
		add_action( 'wp_mail_succeeded', $ok );

		try {
			$email->trigger( $order->get_id(), $order );
		} catch ( \Throwable $e ) {
			$sent = false;
		}

		remove_filter( 'woocommerce_email_recipient_' . $id, $recipient, PHP_INT_MAX );
		remove_filter( 'woocommerce_email_cc_recipient_' . $id, $nobody, PHP_INT_MAX );
		remove_filter( 'woocommerce_email_bcc_recipient_' . $id, $nobody, PHP_INT_MAX );
		remove_filter( 'woocommerce_email_enabled_' . $id, '__return_true', PHP_INT_MAX );
		remove_filter( 'woocommerce_new_order_email_allows_resend', '__return_true', PHP_INT_MAX );
		remove_action( 'wp_mail_failed', $fail );
		remove_action( 'wp_mail_succeeded', $ok );
		self::$force = false;

		if ( ! $sent && did_action( 'wp_mail_failed' ) ) {
			wp_send_json_error( array( 'message' => __( 'WordPress could not send the email. Check that your site can send email.', 'mentalcart' ) ), 500 );
		}

		/* translators: 1: order number, 2: email address */
		wp_send_json_success( array( 'message' => sprintf( __( 'Sent, using order #%1$s, to %2$s.', 'mentalcart' ), $order->get_order_number(), $to ) ) );
	}

	/**
	 * The test button's choices, for the settings screen.
	 *
	 * @return array id => label
	 */
	public static function testable() {
		return array(
			'customer_processing_order' => __( 'Order confirmed (customer)', 'mentalcart' ),
			'customer_completed_order'  => __( 'Order shipped (customer)', 'mentalcart' ),
			'new_order'                 => __( 'New order (your copy)', 'mentalcart' ),
		);
	}

	/**
	 * Is WooCommerce's new block email editor on? Its emails are built in
	 * the editor and do not use these templates.
	 *
	 * @return bool
	 */
	public static function block_editor_on() {
		return 'yes' === get_option( 'woocommerce_feature_block_email_editor_enabled', 'no' );
	}
}
