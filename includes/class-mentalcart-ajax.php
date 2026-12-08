<?php
/**
 * Cart changes from the drawer, over WooCommerce's own wc-ajax endpoint.
 *
 * Every write goes through WooCommerce (set_quantity, remove_cart_item,
 * add_to_cart), so stock, limits, coupons and other plugins' rules all
 * still apply. Each answer is WooCommerce's own fragments response, so the
 * theme's cart count and anything else listening updates as well.
 *
 * @package MentalCart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MentalCart_Ajax {

	/** @var MentalCart_Ajax|null */
	private static $instance = null;

	/**
	 * @return MentalCart_Ajax
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		foreach ( array( 'qty', 'remove', 'undo', 'swap', 'add', 'coupon' ) as $action ) {
			add_action( 'wc_ajax_mentalcart_' . $action, array( $this, $action ) );
		}
	}

	/**
	 * Shared checks for every endpoint.
	 *
	 * The nonce can be stale on a page a caching plugin served from cache.
	 * Then the answer carries a fresh one and the browser retries once. That
	 * keeps the protection: a page on another site can send the request but
	 * can never read the answer, so it never gets the fresh nonce.
	 */
	private function guard() {
		// The side cart, or the order summary on MentalCart's checkout.
		$allowed = MentalCart_Access::can() || ( class_exists( 'MentalCart_Checkout' ) && MentalCart_Checkout::enabled_for_visitor() );
		if ( ! $allowed || ! WC()->cart ) {
			wp_send_json_error( array( 'message' => __( 'The cart is not available right now.', 'mentalcart' ) ), 403 );
		}

		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'mentalcart' ) ) {
			wp_send_json_error(
				array(
					'code'  => 'nonce',
					'nonce' => wp_create_nonce( 'mentalcart' ),
				),
				403
			);
		}
	}

	/**
	 * The posted cart item key, if it is in this cart.
	 *
	 * @return string
	 */
	private function key() {
		$key = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().

		if ( '' === $key || ! WC()->cart->get_cart_item( $key ) ) {
			// Gone already, for example removed in another tab. Show the
			// current cart rather than an error.
			$this->respond();
		}

		return $key;
	}

	/** Change a line's quantity. Zero removes it. */
	public function qty() {
		$this->guard();
		$key = $this->key();
		$qty = isset( $_POST['qty'] ) ? wc_stock_amount( wp_unslash( $_POST['qty'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- guard(); wc_stock_amount sanitises.

		if ( $qty <= 0 ) {
			$this->remove_line( $key );
		}

		$item    = WC()->cart->get_cart_item( $key );
		$product = $item['data'];
		$max     = $product->get_max_purchase_quantity();
		$capped  = '';

		if ( $max > 0 && $qty > $max ) {
			$qty    = $max;
			$capped = MentalCart_Drawer::limit_text( $product, $max );
		}

		/*
		 * The same validation the cart page runs, so plugins that limit
		 * quantities (minimums, steps, per-customer caps) still get their say.
		 */
		$ok = apply_filters( 'woocommerce_update_cart_validation', true, $key, $item, $qty );

		if ( $ok ) {
			WC()->cart->set_quantity( $key, $qty, true );
		}

		$this->respond( $ok ? $capped : $this->notices(), $ok ? '' : 'bad' );
	}

	/** Remove a line. */
	public function remove() {
		$this->guard();
		$this->remove_line( $this->key() );
	}

	/**
	 * Remove a line and say what went, so the drawer can offer to put it
	 * back. WooCommerce keeps removed lines in the session for exactly this.
	 *
	 * @param string $key Cart item key.
	 */
	private function remove_line( $key ) {
		$item = WC()->cart->get_cart_item( $key );
		$name = ( $item && isset( $item['data'] ) && is_object( $item['data'] ) ) ? $item['data']->get_title() : '';

		WC()->cart->remove_cart_item( $key );

		$this->respond(
			'',
			'',
			array(
				'undo' => array(
					'key'  => $key,
					/* translators: %s: product name */
					'text' => '' !== $name ? sprintf( __( '%s removed.', 'mentalcart' ), $name ) : __( 'Item removed.', 'mentalcart' ),
				),
			)
		);
	}

	/**
	 * Swap a line for another variation of the same product, same quantity,
	 * same place in the cart. Anything other plugins stored on the line (a
	 * gift message, an engraving) comes along.
	 *
	 * Goes through add_to_cart(), so stock, purchase rules and other
	 * plugins' validation all apply to the new choice. The old line is only
	 * removed once the new one is in.
	 */
	public function swap() {
		$this->guard();
		$key  = $this->key();
		$item = WC()->cart->get_cart_item( $key );

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- guard().
		$vid    = isset( $_POST['variation_id'] ) ? absint( wp_unslash( $_POST['variation_id'] ) ) : 0;
		$posted = array();
		if ( isset( $_POST['attrs'] ) && is_array( $_POST['attrs'] ) ) {
			foreach ( wp_unslash( $_POST['attrs'] ) as $name => $value ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$name = sanitize_title( (string) $name );
				if ( 0 === strpos( $name, 'attribute_' ) ) {
					$posted[ $name ] = wc_clean( (string) $value );
				}
			}
		}
		// phpcs:enable

		$v = $vid ? wc_get_product( $vid ) : null;
		if ( ! $v || ! $v->is_type( 'variation' ) || (int) $v->get_parent_id() !== (int) $item['product_id'] ) {
			wp_send_json_error( array( 'message' => __( 'That option could not be found.', 'mentalcart' ) ), 400 );
		}
		if ( ! $v->is_in_stock() || ! $v->is_purchasable() ) {
			wp_send_json_error( array( 'message' => __( 'Sorry, that option is out of stock.', 'mentalcart' ) ), 400 );
		}

		// The variation's own values, plus the shopper's pick where it allows "any".
		$attrs = array();
		foreach ( (array) $v->get_variation_attributes() as $name => $value ) {
			$attrs[ $name ] = '' !== (string) $value ? (string) $value : ( isset( $posted[ $name ] ) ? $posted[ $name ] : '' );
			if ( '' === $attrs[ $name ] ) {
				wp_send_json_error( array( 'message' => __( 'Please choose every option first.', 'mentalcart' ) ), 400 );
			}
		}

		$same = (int) $vid === (int) $item['variation_id'] && $attrs == array_intersect_key( (array) $item['variation'], $attrs ); // phpcs:ignore Universal.Operators.StrictComparisonOperator -- order-insensitive array compare.
		if ( $same ) {
			$this->respond();
		}

		$extra = array_diff_key(
			$item,
			array_flip( array( 'key', 'product_id', 'variation_id', 'variation', 'quantity', 'data', 'data_hash', 'line_tax_data', 'line_subtotal', 'line_subtotal_tax', 'line_total', 'line_tax' ) )
		);
		$qty   = (int) $item['quantity'];
		$max   = $v->get_max_purchase_quantity();
		if ( $max > 0 && $qty > $max ) {
			$qty = $max;
		}

		// Where the old line sits, so the new one can take its place.
		$order = array_keys( WC()->cart->get_cart() );
		$at    = array_search( $key, $order, true );

		wc_clear_notices();
		$passed = apply_filters( 'woocommerce_add_to_cart_validation', true, (int) $item['product_id'], $qty, $vid, $attrs );
		$new    = $passed ? WC()->cart->add_to_cart( (int) $item['product_id'], $qty, $vid, $attrs, $extra ) : false;

		if ( ! $new ) {
			$message = $this->notices();
			wp_send_json_error( array( 'message' => '' !== $message ? $message : __( 'That option could not be added.', 'mentalcart' ) ), 400 );
		}
		wc_clear_notices();

		if ( $new !== $key ) {
			WC()->cart->remove_cart_item( $key );
			// Keep WooCommerce from offering this line back as "removed".
			$removed = WC()->cart->get_removed_cart_contents();
			unset( $removed[ $key ] );
			WC()->cart->set_removed_cart_contents( $removed );
		}

		// Back in the old line's place, unless it joined a line already there.
		if ( false !== $at && ! in_array( $new, $order, true ) ) {
			$contents = WC()->cart->get_cart_contents();
			if ( isset( $contents[ $new ] ) ) {
				$moved = array( $new => $contents[ $new ] );
				unset( $contents[ $new ] );
				$contents = array_slice( $contents, 0, (int) $at, true ) + $moved + array_slice( $contents, (int) $at, null, true );
				WC()->cart->set_cart_contents( $contents );
			}
		}

		$this->respond( $qty < (int) $item['quantity'] ? MentalCart_Drawer::limit_text( $v, $max ) : '' );
	}

	/** Put a just-removed line back, exactly as it was. */
	public function undo() {
		$this->guard();
		$key = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().
		$ok  = '' !== $key && WC()->cart->restore_cart_item( $key );
		wc_clear_notices();
		$this->respond( $ok ? '' : __( 'That item could not be put back.', 'mentalcart' ), $ok ? '' : 'bad' );
	}

	/**
	 * Add from a single product page without reloading it.
	 *
	 * Bound by drawer.js to the product form. Everything that decides
	 * whether an add is allowed stays WooCommerce's: the validation filter
	 * runs and add_to_cart() applies stock and purchase rules.
	 */
	public function add() {
		$this->guard();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- guard().
		$product_id   = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
		$variation_id = isset( $_POST['variation_id'] ) ? absint( wp_unslash( $_POST['variation_id'] ) ) : 0;
		$quantity     = isset( $_POST['quantity'] ) ? wc_stock_amount( wp_unslash( $_POST['quantity'] ) ) : 1; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$variation    = array();

		if ( isset( $_POST['variation'] ) && is_array( $_POST['variation'] ) ) {
			foreach ( wp_unslash( $_POST['variation'] ) as $name => $value ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$name = sanitize_title( (string) $name );
				// Only attribute fields, so this cannot set any other cart data.
				if ( 0 === strpos( $name, 'attribute_' ) ) {
					$variation[ $name ] = wc_clean( (string) $value );
				}
			}
		}
		// phpcs:enable

		if ( ! $product_id ) {
			wp_send_json_error( array( 'message' => __( 'Please choose a product first.', 'mentalcart' ) ), 400 );
		}

		$quantity   = $quantity > 0 ? $quantity : 1;
		$product_id = apply_filters( 'woocommerce_add_to_cart_product_id', $product_id );
		$passed     = apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, $quantity, $variation_id, $variation );
		$key        = $passed ? WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $variation ) : false;

		if ( ! $key ) {
			$message = $this->notices();
			wp_send_json_error( array( 'message' => '' !== $message ? $message : __( 'That could not be added to your cart.', 'mentalcart' ) ), 400 );
		}

		do_action( 'woocommerce_ajax_added_to_cart', $product_id );

		// The "added to your cart" notice is for a page that is never shown.
		wc_clear_notices();

		$this->respond();
	}

	/**
	 * Apply or remove a discount code. WooCommerce checks the code, its
	 * limits and its rules exactly as it does on its own cart page.
	 */
	public function coupon() {
		$this->guard();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- guard().
		$code = isset( $_POST['code'] ) ? wc_format_coupon_code( sanitize_text_field( wp_unslash( $_POST['code'] ) ) ) : '';
		$do   = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : 'apply';
		// phpcs:enable

		if ( '' === $code ) {
			$this->respond( __( 'Please enter a discount code.', 'mentalcart' ) );
		}

		if ( 'remove' === $do ) {
			WC()->cart->remove_coupon( $code );
			wc_clear_notices();
			$this->respond( __( 'Discount code removed.', 'mentalcart' ) );
		}

		$ok      = WC()->cart->apply_coupon( $code );
		$message = $this->notices();
		wc_clear_notices();

		$this->respond( $ok ? __( 'Discount code applied.', 'mentalcart' ) : ( '' !== $message ? $message : __( 'That discount code is not valid.', 'mentalcart' ) ), $ok ? 'ok' : 'bad' );
	}

	/**
	 * WooCommerce's error notices as plain text, then cleared so they do not
	 * surface on the next page.
	 *
	 * @return string
	 */
	private function notices() {
		$out = array();
		foreach ( wc_get_notices( 'error' ) as $notice ) {
			$text  = is_array( $notice ) && isset( $notice['notice'] ) ? $notice['notice'] : $notice;
			$out[] = trim( wp_strip_all_tags( html_entity_decode( (string) $text, ENT_QUOTES ) ) );
		}
		wc_clear_notices();
		return implode( ' ', array_filter( $out ) );
	}

	/**
	 * WooCommerce's standard fragments answer, plus a message if there is one.
	 *
	 * @param string $message Plain-text message for the shopper.
	 * @param string $tone    ok|bad, for how the message is shown.
	 * @param array  $extra   More keys for the answer.
	 */
	private function respond( $message = '', $tone = '', $extra = array() ) {
		WC()->cart->calculate_totals();

		// The same set WooCommerce sends after its own AJAX add, so a theme's
		// mini cart and cart count stay right too.
		ob_start();
		woocommerce_mini_cart();
		$mini = ob_get_clean();

		$fragments = apply_filters(
			'woocommerce_add_to_cart_fragments',
			array( 'div.widget_shopping_cart_content' => '<div class="widget_shopping_cart_content">' . $mini . '</div>' )
		);

		wp_send_json(
			array_merge(
				$extra,
				array(
					'fragments' => $fragments,
					'cart_hash' => WC()->cart->get_cart_hash(),
					'message'   => $message,
					'tone'      => $tone,
					'nonce'     => wp_create_nonce( 'mentalcart' ),
				)
			)
		);
	}
}
