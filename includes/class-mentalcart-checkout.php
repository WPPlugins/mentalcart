<?php
/**
 * The step checkout.
 *
 * MentalCart draws the checkout page itself, around WooCommerce's own
 * standard checkout form. The form, its fields, its validation, the
 * shipping rates and every payment gateway are WooCommerce's and the
 * gateways' own; MentalCart lays them out in three steps and styles them.
 * Orders, payments, refunds and webhooks never pass through MentalCart.
 *
 * It takes over the store's existing checkout page at the same address.
 * The order-received (thank-you) and pay-for-order pages stay WooCommerce's.
 *
 * @package MentalCart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MentalCart_Checkout {

	/** @var MentalCart_Checkout|null */
	private static $instance = null;

	/** @var bool|null */
	private static $owns = null;

	/** @var bool|null */
	private static $owns_thanks = null;

	/**
	 * @return MentalCart_Checkout
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_filter( 'template_include', array( $this, 'template' ), 200 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ), 30 );
		add_action( 'wp', array( $this, 'page_setup' ), 20 );
		add_filter( 'woocommerce_update_order_review_fragments', array( $this, 'fragments' ) );
		add_filter( 'body_class', array( $this, 'body_class' ) );
		add_filter( 'wc_get_template', array( $this, 'thanks_template' ), 50, 2 );
		add_filter( 'woocommerce_cart_shipping_method_full_label', array( $this, 'shipping_label' ), 99, 2 );
		add_filter( 'woocommerce_order_button_text', array( $this, 'button_text' ), 99 );
		add_filter( 'wc_stripe_upe_params', array( $this, 'stripe_look' ), 20 );
		add_action( 'wp_enqueue_scripts', array( $this, 'express_on_classic' ), 999 );
		add_action( 'template_redirect', array( __CLASS__, 'try_it' ), 1 );
	}

	/**
	 * Apple Pay and Google Pay on a store whose checkout page uses the
	 * checkout BLOCK.
	 *
	 * The Stripe plugin sees the block on the page and leaves its express
	 * buttons to the block. MentalCart draws WooCommerce's standard checkout
	 * on that page instead, so nobody would draw them and they would be
	 * missing. This tells Stripe's button script, just before it runs, that
	 * this page is the standard checkout. Only on MentalCart's checkout.
	 */
	public function express_on_classic() {
		if ( ! self::owns() ) {
			return;
		}
		foreach ( array( 'wc_stripe_express_checkout' => 'wc_stripe_express_checkout_params', 'wc_stripe_payment_request' => 'wc_stripe_payment_request_params' ) as $handle => $params ) {
			if ( wp_script_is( $handle, 'registered' ) ) {
				wp_add_inline_script( $handle, 'if(window.' . $params . '){window.' . $params . '.has_block="";}', 'before' );
			}
		}
	}

	/**
	 * The look of Stripe's card fields, which live in Stripe's own frame
	 * where no stylesheet on this page can reach them.
	 *
	 * Left alone, the Stripe plugin measures the page's colours once and
	 * remembers them; on MentalCart's checkout it measured the page
	 * background and drew a grey box inside the white payment card, and in
	 * the Dark look it would stay light. This hands Stripe the same colours
	 * the rest of the checkout uses. Only on MentalCart's checkout: the
	 * store's own checkout keeps whatever Stripe worked out for it.
	 *
	 * @param array $params Stripe's page settings.
	 * @return array
	 */
	public function stripe_look( $params ) {
		if ( ! is_array( $params ) || ! self::owns() ) {
			return $params;
		}

		$dark = 'dark' === MentalCart_Settings::get( 'style' );
		$c    = $dark
			? array( 'accent' => '#f2f2f4', 'surface' => '#1b1b20', 'text' => '#f2f2f4', 'muted' => '#a1a1ab', 'line' => '#2f2f37', 'bad' => '#ff8a80', 'ring' => 'rgba(242, 242, 244, .18)' )
			: array( 'accent' => '#16161a', 'surface' => '#ffffff', 'text' => '#16161a', 'muted' => '#6e6e78', 'line' => '#e3e3e8', 'bad' => '#c62828', 'ring' => 'rgba(22, 22, 26, .14)' );

		if ( 'violet' === MentalCart_Settings::get( 'accent' ) ) {
			$c['accent'] = $dark ? '#7458ff' : '#5b3df5';
			$c['ring']   = $dark ? 'rgba(116, 88, 255, .3)' : 'rgba(91, 61, 245, .18)';
			$c['text']   = $dark ? $c['text'] : '#0e1120';
		}

		/*
		 * MentalCart Pro passes the owner's own colour to the card fields here.
		 */
		$c = (array) apply_filters( 'mentalcart_stripe_colours', $c, $dark );

		$params['appearance'] = array(
			'theme'     => $dark ? 'night' : 'stripe',
			'variables' => array(
				'colorPrimary'         => $c['accent'],
				'colorBackground'      => $c['surface'],
				'colorText'            => $c['text'],
				'colorTextSecondary'   => $c['muted'],
				'colorTextPlaceholder' => $c['muted'],
				'colorDanger'          => $c['bad'],
				'fontFamily'           => '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif',
				'fontSizeBase'         => '16px',
				'borderRadius'         => '10px',
				'spacingUnit'          => '4px',
			),
			'rules'     => array(
				'.Input'          => array(
					'border'    => '1px solid ' . $c['line'],
					'boxShadow' => 'none',
					'padding'   => '12px 14px',
				),
				'.Input:focus'    => array(
					'borderColor' => $c['accent'],
					'boxShadow'   => '0 0 0 3px ' . $c['ring'],
				),
				'.Input--invalid' => array(
					'borderColor' => $c['bad'],
					'boxShadow'   => 'none',
				),
				'.Label'          => array(
					'fontSize'   => '12.5px',
					'fontWeight' => '600',
					'color'      => $c['muted'],
				),
				'.AccordionItem'  => array(
					'backgroundColor' => $c['surface'],
					'border'          => '0',
					'boxShadow'       => 'none',
				),
				'.Tab'            => array(
					'backgroundColor' => $c['surface'],
					'border'          => '1px solid ' . $c['line'],
					'boxShadow'       => 'none',
				),
				'.Block'          => array(
					'backgroundColor' => $c['surface'],
					'border'          => '1px solid ' . $c['line'],
					'boxShadow'       => 'none',
				),
			),
		);

		return $params;
	}

	/**
	 * "Standard delivery: £3.99" becomes the name and the price as two parts,
	 * so the price can sit on the right of the delivery card. Display only:
	 * the order keeps the method's own title.
	 *
	 * @param string           $label  Label HTML.
	 * @param WC_Shipping_Rate $method Rate.
	 * @return string
	 */
	public function shipping_label( $label, $method ) {
		if ( ! self::enabled_for_visitor() || ! is_object( $method ) ) {
			return $label;
		}
		$name = '<span class="mcart-ship-name">' . esc_html( $method->get_label() ) . '</span>';
		$cut  = strrpos( $label, ': <' );
		if ( false === $cut ) {
			return $label === $method->get_label() ? $name . '<span class="mcart-ship-price">' . esc_html__( 'Free', 'mentalcart' ) . '</span>' : $label;
		}
		return $name . '<span class="mcart-ship-price">' . substr( $label, $cut + 2 ) . '</span>';
	}

	/**
	 * "Place order £26.99": the amount on the button the shopper presses.
	 *
	 * Runs for WooCommerce's totals refresh too, which redraws the button,
	 * so the amount stays right when the shipping or a code changes it.
	 *
	 * @param string $text Button text.
	 * @return string
	 */
	public function button_text( $text ) {
		if ( ! self::enabled_for_visitor() || ! WC()->cart || is_wc_endpoint_url( 'order-pay' ) ) {
			return $text;
		}
		$total = trim( html_entity_decode( wp_strip_all_tags( WC()->cart->get_total() ), ENT_QUOTES, 'UTF-8' ) );
		/* translators: %s: order total */
		return sprintf( __( 'Place order %s', 'mentalcart' ), $total );
	}

	/* ------------------------------------------------------------------
	 * Who gets it
	 * ------------------------------------------------------------------ */

	/**
	 * Is the checkout switched on for this visitor (setting and identity)?
	 *
	 * @return bool
	 */
	public static function enabled_for_visitor() {
		$mode = MentalCart_Settings::get( 'checkout_mode' );

		if ( 'live' === $mode ) {
			$on = true;
		} elseif ( 'preview' === $mode ) {
			$on = current_user_can( 'manage_woocommerce' );
		} else {
			$on = false;
		}

		return (bool) apply_filters( 'mentalcart_checkout_enabled', $on );
	}

	/**
	 * Does MentalCart draw THIS page?
	 *
	 * Not before WordPress knows which page this is: is_checkout() is false
	 * until the query has run, and remembering that early "no" would switch
	 * the checkout off for the whole request.
	 *
	 * @return bool
	 */
	public static function owns() {
		if ( null !== self::$owns ) {
			return self::$owns;
		}
		if ( ! did_action( 'wp' ) ) {
			return false;
		}

		$owns = function_exists( 'is_checkout' ) && is_checkout()
			&& ! is_wc_endpoint_url( 'order-received' )
			&& ! is_wc_endpoint_url( 'order-pay' )
			&& ! MentalCart_Access::in_page_builder()
			&& self::enabled_for_visitor();

		self::$owns = $owns;
		return $owns;
	}

	/**
	 * Does MentalCart draw the order-received (thank-you) page?
	 *
	 * It follows the checkout setting: the thank-you page is the last step
	 * of the same flow, so it switches on and off with the checkout.
	 *
	 * @return bool
	 */
	public static function owns_thanks() {
		if ( null !== self::$owns_thanks ) {
			return self::$owns_thanks;
		}
		if ( ! did_action( 'wp' ) ) {
			return false;
		}

		$owns = function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' )
			&& ! MentalCart_Access::in_page_builder()
			&& self::enabled_for_visitor()
			&& (bool) MentalCart_Settings::get( 'thanks_page' )
			&& (bool) apply_filters( 'mentalcart_thanks_enabled', true );

		self::$owns_thanks = $owns;
		return $owns;
	}

	/* ------------------------------------------------------------------
	 * The page
	 * ------------------------------------------------------------------ */

	/**
	 * Swap in MentalCart's checkout page.
	 *
	 * @param string $template Template WordPress chose.
	 * @return string
	 */
	public function template( $template ) {
		if ( self::owns_thanks() ) {
			$ours = MENTALCART_PATH . 'templates/thanks-page.php';
			return file_exists( $ours ) ? $ours : $template;
		}
		if ( ! self::owns() ) {
			return $template;
		}
		$ours = MENTALCART_PATH . 'templates/checkout.php';
		// A missing file would blank the checkout: keep the store's own.
		return file_exists( $ours ) ? $ours : $template;
	}

	/**
	 * Small changes to WooCommerce's form, only on our checkout.
	 */
	public function page_setup() {
		if ( self::owns_thanks() ) {
			// MentalCart's thank-you page draws the order and the addresses
			// itself; WooCommerce's table would repeat them underneath.
			remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', 10 );
			return;
		}
		if ( ! self::owns() ) {
			return;
		}

		// The coupon field lives in the order summary instead.
		remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );

		// WooCommerce's "Your order" heading: the summary already says it.
		add_filter( 'woocommerce_checkout_show_order_review_heading', '__return_false' );
	}

	/**
	 * @param array $classes Body classes.
	 * @return array
	 */
	public function body_class( $classes ) {
		if ( self::owns() || self::owns_thanks() ) {
			$classes[] = 'mcart-co';
			$classes[] = 'mcart-co--' . MentalCart_Settings::get( 'style' );
			$classes[] = 'mcart-co--' . MentalCart_Settings::get( 'accent' );
		}
		if ( self::owns_thanks() ) {
			$classes[] = 'mcart-ty-page';
		}
		return $classes;
	}

	/**
	 * WooCommerce's thank-you template, swapped for MentalCart's on our page.
	 *
	 * The swap is the template only. WooCommerce still decides whether this
	 * visitor may see the order (order key, and for a guest in a new browser
	 * the email check), and still runs every hook the thank-you page runs, so
	 * payment instructions, tracking pixels and other plugins work as before.
	 *
	 * @param string $template Template path.
	 * @param string $name     Template name.
	 * @return string
	 */
	public function thanks_template( $template, $name ) {
		if ( 'checkout/thankyou.php' !== $name || ! self::owns_thanks() ) {
			return $template;
		}
		$ours = MENTALCART_PATH . 'templates/thankyou.php';
		return file_exists( $ours ) ? $ours : $template;
	}

	public function enqueue() {
		if ( self::owns_thanks() ) {
			$time = file_exists( MENTALCART_PATH . 'assets/css/checkout.css' ) ? filemtime( MENTALCART_PATH . 'assets/css/checkout.css' ) : 0;
			wp_enqueue_style( 'mentalcart-checkout', MENTALCART_URL . 'assets/css/checkout.css', array(), MENTALCART_VERSION . ( $time ? '.' . $time : '' ) );
			MentalCart_Drawer::inline_css( 'mentalcart-checkout', 'thanks' );
			return;
		}
		if ( ! self::owns() ) {
			return;
		}

		/*
		 * WooCommerce's own checkout scripts, asked for by name. A store that
		 * uses the checkout BLOCK does not load them on this page, and
		 * without them the form cannot refresh totals or place an order.
		 */
		foreach ( array( 'selectWoo', 'wc-country-select', 'wc-address-i18n', 'wc-checkout' ) as $handle ) {
			if ( wp_script_is( $handle, 'registered' ) ) {
				wp_enqueue_script( $handle );
			}
		}
		if ( wp_style_is( 'select2', 'registered' ) ) {
			wp_enqueue_style( 'select2' );
		}

		$ver = function ( $rel ) {
			$time = file_exists( MENTALCART_PATH . $rel ) ? filemtime( MENTALCART_PATH . $rel ) : 0;
			return MENTALCART_VERSION . ( $time ? '.' . $time : '' );
		};

		wp_enqueue_style( 'mentalcart-checkout', MENTALCART_URL . 'assets/css/checkout.css', array(), $ver( 'assets/css/checkout.css' ) );
		MentalCart_Drawer::inline_css( 'mentalcart-checkout', 'checkout' );
		wp_enqueue_script( 'mentalcart-checkout', MENTALCART_URL . 'assets/js/checkout.js', array( 'jquery', 'wc-checkout' ), $ver( 'assets/js/checkout.js' ), true );

		$needs_shipping = WC()->cart && WC()->cart->needs_shipping();

		wp_localize_script(
			'mentalcart-checkout',
			'mentalcartCo',
			array(
				'shipping' => (bool) $needs_shipping,
				'nonce'    => wp_create_nonce( 'mentalcart' ),
				'url'      => array(
					'qty'    => WC_AJAX::get_endpoint( 'mentalcart_qty' ),
					'remove' => WC_AJAX::get_endpoint( 'mentalcart_remove' ),
				),
				'i18n'     => array(
					'continue'     => __( 'Continue', 'mentalcart' ),
					'toDelivery'   => $needs_shipping ? __( 'Continue to delivery', 'mentalcart' ) : __( 'Continue to address', 'mentalcart' ),
					'toPayment'    => __( 'Continue to payment', 'mentalcart' ),
					'back'         => __( 'Back', 'mentalcart' ),
					'fixFields'    => __( 'Please fill in the highlighted fields.', 'mentalcart' ),
					'badEmail'     => __( 'Please enter a valid email address.', 'mentalcart' ),
					'deliveryHead' => __( 'Delivery', 'mentalcart' ),
					'detailsSub'   => $needs_shipping ? __( 'We will also use this address for your invoice.', 'mentalcart' ) : __( 'For your receipt and invoice.', 'mentalcart' ),
					'paymentHead'  => __( 'Payment', 'mentalcart' ),
					'deliverTo'    => $needs_shipping ? __( 'Delivery address', 'mentalcart' ) : __( 'Billing address', 'mentalcart' ),
					'contact'      => __( 'Contact', 'mentalcart' ),
					'billingTo'    => __( 'Billing address', 'mentalcart' ),
					'orPay'        => __( 'or pay another way', 'mentalcart' ),
					'contactHead'  => $needs_shipping ? __( 'Delivery information', 'mentalcart' ) : __( 'Your details', 'mentalcart' ),
					'addressHead'  => $needs_shipping ? __( 'Delivery address', 'mentalcart' ) : __( 'Billing address', 'mentalcart' ),
					'edit'         => __( 'Change', 'mentalcart' ),
					'couponFailed' => __( 'That code could not be checked. Please try again.', 'mentalcart' ),
				),
			)
		);
	}

	/* ------------------------------------------------------------------
	 * Order summary
	 * ------------------------------------------------------------------ */

	/**
	 * Keep the summary in step with every totals refresh.
	 *
	 * @param array $fragments Selector => HTML.
	 * @return array
	 */
	public function fragments( $fragments ) {
		/*
		 * This runs during WooCommerce's own totals refresh, a request that is
		 * not the checkout page itself, so owns() cannot answer. Ask about the
		 * visitor only.
		 */
		if ( ! self::enabled_for_visitor() ) {
			return $fragments;
		}
		$fragments['.mcart-co-summary']    = self::summary_html();
		$fragments['.mcart-co-bar-total']  = self::bar_total_html();
		$fragments['.mcart-co-sum-count']  = '<span class="mcart-co-sum-count">' . esc_html( WC()->cart ? WC()->cart->get_cart_contents_count() : 0 ) . '</span>';
		return $fragments;
	}

	/**
	 * The amount shown on the summary toggle on phones.
	 *
	 * @return string
	 */
	public static function bar_total_html() {
		return '<span class="mcart-co-bar-total">' . ( WC()->cart ? wp_kses_post( WC()->cart->get_total() ) : '' ) . '</span>';
	}

	/**
	 * Items, coupon field and totals.
	 *
	 * Every figure is WooCommerce's own: the same functions its order review
	 * table uses.
	 *
	 * @return string
	 */
	public static function summary_html() {
		$cart = WC()->cart;
		if ( ! $cart ) {
			return '<div class="mcart-co-summary"></div>';
		}

		ob_start();
		?>
		<div class="mcart-co-summary">
			<ul class="mcart-co-items">
				<?php
				foreach ( $cart->get_cart() as $key => $item ) {
					$product = isset( $item['data'] ) ? $item['data'] : null;
					if ( ! $product || ! $product->exists() || $item['quantity'] <= 0 || ! apply_filters( 'woocommerce_checkout_cart_item_visible', true, $item, $key ) ) {
						continue;
					}
					$meta  = MentalCart_Drawer::meta_text( $item, $product );
					$qty   = (int) $item['quantity'];
					$max   = $product->get_max_purchase_quantity();
					$name  = $product->get_title();
					$fixed = $product->is_sold_individually();
					?>
					<li class="mcart-co-item" data-key="<?php echo esc_attr( $key ); ?>">
						<span class="mcart-co-thumb">
							<?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ) ); ?>
							<span class="mcart-co-qty"><?php echo esc_html( $qty ); ?></span>
						</span>
						<span class="mcart-co-item-main">
							<span class="mcart-co-item-name"><?php echo esc_html( $name ); ?></span>
							<?php if ( '' !== $meta ) : ?>
								<span class="mcart-co-item-meta"><?php echo esc_html( $meta ); ?></span>
							<?php endif; ?>
							<span class="mcart-co-edit">
								<?php if ( ! $fixed ) : ?>
									<span class="mcart-co-stepper" data-max="<?php echo esc_attr( $max > 0 ? $max : 0 ); ?>">
										<button type="button" data-mcart-co-step="-1" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product name */ __( 'One less %s', 'mentalcart' ), $name ) ); ?>"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 12h12"/></svg></button>
										<span class="mcart-co-stepper-n"><?php echo esc_html( $qty ); ?></span>
										<button type="button" data-mcart-co-step="1" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product name */ __( 'One more %s', 'mentalcart' ), $name ) ); ?>"<?php disabled( $max > 0 && $qty >= $max ); ?>><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 12h12M12 6v12"/></svg></button>
									</span>
								<?php endif; ?>
							</span>
						</span>
						<span class="mcart-co-item-side">
							<span class="mcart-co-item-price"><?php echo wp_kses_post( $cart->get_product_subtotal( $product, $qty ) ); ?></span>
							<button type="button" class="mcart-co-remove" data-mcart-co-remove aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product name */ __( 'Remove %s', 'mentalcart' ), $name ) ); ?>"><?php esc_html_e( 'Remove', 'mentalcart' ); ?></button>
						</span>
					</li>
					<?php
				}
				?>
			</ul>

			<?php if ( wc_coupons_enabled() ) : ?>
				<div class="mcart-co-coupon">
					<button type="button" class="mcart-co-coupon-toggle" aria-expanded="false" data-mcart-coupon-toggle><?php esc_html_e( 'Have a discount code?', 'mentalcart' ); ?></button>
					<div class="mcart-co-coupon-form" hidden>
						<label class="screen-reader-text" for="mcart-coupon-code"><?php esc_html_e( 'Discount code', 'mentalcart' ); ?></label>
						<input type="text" id="mcart-coupon-code" class="mcart-co-coupon-input" placeholder="<?php esc_attr_e( 'Discount code', 'mentalcart' ); ?>" autocomplete="off">
						<button type="button" class="mcart-co-coupon-apply" data-mcart-coupon-apply><?php esc_html_e( 'Apply', 'mentalcart' ); ?></button>
					</div>
					<div class="mcart-co-coupon-msg" role="status" aria-live="polite"></div>
				</div>
			<?php endif; ?>

			<div class="mcart-co-totals">
				<div class="mcart-co-row"><span><?php esc_html_e( 'Subtotal', 'mentalcart' ); ?></span><span><?php wc_cart_totals_subtotal_html(); ?></span></div>

				<?php foreach ( $cart->get_coupons() as $code => $coupon ) : ?>
					<div class="mcart-co-row mcart-co-row--save">
						<span><?php echo esc_html( sprintf( /* translators: %s: coupon code */ __( 'Discount (%s)', 'mentalcart' ), wc_format_coupon_code( $code ) ) ); ?></span>
						<span><?php wc_cart_totals_coupon_html( $coupon ); ?></span>
					</div>
				<?php endforeach; ?>

				<?php if ( $cart->needs_shipping() ) : ?>
					<div class="mcart-co-row">
						<span><?php esc_html_e( 'Shipping', 'mentalcart' ); ?></span>
						<span><?php echo wp_kses_post( self::shipping_text() ); ?></span>
					</div>
				<?php endif; ?>

				<?php foreach ( $cart->get_fees() as $fee ) : ?>
					<div class="mcart-co-row"><span><?php echo esc_html( $fee->name ); ?></span><span><?php wc_cart_totals_fee_html( $fee ); ?></span></div>
				<?php endforeach; ?>

				<?php
				if ( wc_tax_enabled() && ! $cart->display_prices_including_tax() ) {
					if ( 'itemized' === get_option( 'woocommerce_tax_total_display' ) ) {
						foreach ( $cart->get_tax_totals() as $tax ) {
							echo '<div class="mcart-co-row"><span>' . esc_html( $tax->label ) . '</span><span>' . wp_kses_post( $tax->formatted_amount ) . '</span></div>';
						}
					} else {
						echo '<div class="mcart-co-row"><span>' . esc_html( WC()->countries->tax_or_vat() ) . '</span><span>';
						wc_cart_totals_taxes_total_html();
						echo '</span></div>';
					}
				}
				?>

				<div class="mcart-co-row mcart-co-row--total">
					<span><?php esc_html_e( 'Total', 'mentalcart' ); ?></span>
					<span><?php wc_cart_totals_order_total_html(); ?></span>
				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * The shipping line of the summary: the chosen rate's cost, or a note
	 * that it comes on the delivery step.
	 *
	 * Whatever rate WooCommerce has chosen is already in the total, so it is
	 * shown even before the shopper has typed an address (WooCommerce works
	 * it out for the store's default country). Hiding it would leave a total
	 * that does not add up.
	 *
	 * @return string HTML.
	 */
	private static function shipping_text() {
		$chosen   = (array) WC()->session->get( 'chosen_shipping_methods', array() );
		$packages = WC()->shipping()->get_packages();
		$total    = 0.0;
		$found    = false;

		foreach ( $packages as $i => $package ) {
			if ( isset( $chosen[ $i ], $package['rates'][ $chosen[ $i ] ] ) ) {
				$rate   = $package['rates'][ $chosen[ $i ] ];
				$cost   = (float) $rate->get_cost();
				$cost  += WC()->cart->display_prices_including_tax() ? array_sum( (array) $rate->get_taxes() ) : 0;
				$total += $cost;
				$found  = true;
			}
		}

		if ( ! $found ) {
			return esc_html__( 'Next step', 'mentalcart' );
		}

		return $total > 0 ? wc_price( $total ) : esc_html__( 'Free', 'mentalcart' );
	}

	/**
	 * The page header shared by the checkout and thank-you pages.
	 *
	 * @return string HTML.
	 */
	public static function header_html() {
		return '<header class="mcart-co-head"><div class="mcart-co-wrap">'
			. self::brand_html()
			. '<span class="mcart-co-secure"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>'
			. esc_html__( 'Secure checkout', 'mentalcart' ) . '</span>'
			. '</div></header>';
	}

	/**
	 * The page footer shared by the checkout and thank-you pages.
	 *
	 * @return string HTML.
	 */
	public static function footer_html() {
		return '<footer class="mcart-co-foot"><div class="mcart-co-wrap">'
			. '<span>&copy; ' . esc_html( gmdate( 'Y' ) . ' ' . get_bloginfo( 'name' ) ) . '</span>'
			. '<nav class="mcart-co-links" aria-label="' . esc_attr__( 'Store policies', 'mentalcart' ) . '">' . self::policy_links_html() . '</nav>'
			. '</div></footer>';
	}

	/**
	 * The store's logo for the checkout header, or its name.
	 *
	 * @return string HTML.
	 */
	public static function brand_html() {
		$logo = '';
		$id   = (int) get_theme_mod( 'custom_logo' );
		if ( $id ) {
			$logo = wp_get_attachment_image( $id, 'medium', false, array( 'class' => 'mcart-co-logo', 'alt' => get_bloginfo( 'name' ) ) );
		}
		$inner = $logo ? $logo : '<span class="mcart-co-name">' . esc_html( get_bloginfo( 'name' ) ) . '</span>';
		return '<a class="mcart-co-brand" href="' . esc_url( home_url( '/' ) ) . '">' . $inner . '</a>';
	}

	/**
	 * Links to the store's policy pages, the ones that exist.
	 *
	 * @return string HTML.
	 */
	public static function policy_links_html() {
		$links = array();

		$privacy = get_privacy_policy_url();
		if ( $privacy ) {
			$links[] = '<a href="' . esc_url( $privacy ) . '">' . esc_html__( 'Privacy policy', 'mentalcart' ) . '</a>';
		}
		$terms = wc_terms_and_conditions_page_id();
		if ( $terms && 'publish' === get_post_status( $terms ) ) {
			$links[] = '<a href="' . esc_url( get_permalink( $terms ) ) . '">' . esc_html__( 'Terms', 'mentalcart' ) . '</a>';
		}
		$refund = (int) get_option( 'woocommerce_refund_returns_page_id' );
		if ( $refund && 'publish' === get_post_status( $refund ) ) {
			$links[] = '<a href="' . esc_url( get_permalink( $refund ) ) . '">' . esc_html( get_the_title( $refund ) ) . '</a>';
		}

		return implode( '<span aria-hidden="true">·</span>', $links );
	}

	/**
	 * The admin's "Open the checkout" link for a test order.
	 *
	 * WooCommerce sends an empty cart from the checkout to the cart page, and
	 * MentalCart sends the cart page back to where the shopper came from,
	 * which for this link is the admin. So when the cart is empty, put one
	 * product in it first (the first simple product in stock), then open
	 * the checkout. Shop managers only, with a nonce.
	 *
	 * @return string The link.
	 */
	public static function try_url() {
		return wp_nonce_url( add_query_arg( 'mentalcart_try', 'checkout', home_url( '/' ) ), 'mentalcart_try' );
	}

	public static function try_it() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked below.
		if ( ! isset( $_GET['mentalcart_try'] ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'mentalcart_try' ) || ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}
		if ( WC()->cart->is_empty() ) {
			$products = wc_get_products(
				array(
					'type'         => 'simple',
					'status'       => 'publish',
					'stock_status' => 'instock',
					'limit'        => 10,
					'orderby'      => 'date',
					'order'        => 'ASC',
				)
			);
			foreach ( $products as $product ) {
				if ( $product->is_purchasable() && $product->is_in_stock() && WC()->cart->add_to_cart( $product->get_id(), 1 ) ) {
					break;
				}
			}
		}
		if ( WC()->cart->is_empty() ) {
			// Nothing could be added: the shop, to add something by hand.
			$shop = wc_get_page_permalink( 'shop' );
			wp_safe_redirect( $shop ? $shop : home_url( '/' ) );
			exit;
		}
		wp_safe_redirect( wc_get_checkout_url() );
		exit;
	}
}
