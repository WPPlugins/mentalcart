<?php
/**
 * The drawer is the cart, so nobody needs to land on the cart page.
 *
 * Links still lead there: a "View cart" link after an add, an old bookmark,
 * an email, a payment page sending people back. A visit to the cart page goes
 * back to where the shopper came from (or the shop) with the drawer already
 * open.
 *
 * Anything the cart address carried is already done by then: WooCommerce
 * handles ?add-to-cart, coupons and cart updates on wp_loaded, before
 * template_redirect runs.
 *
 * @package MentalCart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MentalCart_Cart_Page {

	const FLAG = 'mcart_open';

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'away' ), 5 );
		add_action( 'wp_head', array( __CLASS__, 'open_flag' ), 1 );
	}

	public static function away() {
		if ( is_admin() || wp_doing_ajax() || is_customize_preview() || ! is_cart() ) {
			return;
		}

		// The owner can keep the cart page, and visitors without the drawer
		// (preview mode, drawer off) need it.
		if ( ! MentalCart_Settings::get( 'skip_cart' ) || ! MentalCart_Access::can() || MentalCart_Access::in_page_builder() ) {
			return;
		}

		$cart_path = (string) wp_parse_url( wc_get_cart_url(), PHP_URL_PATH );
		$back      = (string) wp_get_referer();
		$same_host = wp_parse_url( $back, PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST );
		$back_path = (string) wp_parse_url( $back, PHP_URL_PATH );
		$checkout  = (string) wp_parse_url( wc_get_checkout_url(), PHP_URL_PATH );

		$ok = '' !== $back && $same_host
			&& untrailingslashit( $back_path ) !== untrailingslashit( $cart_path )
			&& untrailingslashit( $back_path ) !== untrailingslashit( $checkout );

		if ( $ok ) {
			$to = $back;
		} else {
			$shop = wc_get_page_permalink( 'shop' );
			$to   = $shop ? $shop : home_url( '/' );
		}

		$to = remove_query_arg( array( 'add-to-cart', 'quantity', 'variation_id', 'removed_item', 'undo_item', self::FLAG ), $to );

		// Keep campaign tracking the cart link carried.
		foreach ( array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term' ) as $k ) {
			if ( isset( $_GET[ $k ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$to = add_query_arg( $k, rawurlencode( sanitize_text_field( wp_unslash( $_GET[ $k ] ) ) ), $to ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			}
		}

		wp_safe_redirect( add_query_arg( self::FLAG, '1', $to ), 302 );
		exit;
	}

	/**
	 * On the page the shopper was sent to: ask the drawer to open on first
	 * paint, and take the flag out of the address bar.
	 */
	public static function open_flag() {
		if ( is_admin() || ! isset( $_GET[ self::FLAG ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$flag = esc_js( self::FLAG );
		wp_print_inline_script_tag( "(function(){try{sessionStorage.setItem('mcart_open','1');var u=new URL(location.href);u.searchParams.delete('{$flag}');history.replaceState(null,'',u.pathname+u.search+u.hash);}catch(e){}})();" );
	}
}
