<?php
/**
 * Who gets the drawer, on which page.
 *
 * Every front-end decision asks can() first: rendering, loading the CSS and
 * JavaScript, and every AJAX endpoint. One gate, so there is one place to be
 * wrong about, and an endpoint can never stay usable after the drawer has
 * been switched off.
 *
 * @package MentalCart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MentalCart_Access {

	/**
	 * Does this visitor get the drawer at all?
	 *
	 * Not page-specific, so the AJAX endpoints can ask it too.
	 *
	 * @return bool
	 */
	public static function can() {
		$mode = MentalCart_Settings::get( 'drawer_mode' );

		if ( 'off' === $mode ) {
			return false;
		}

		if ( 'preview' === $mode && ! current_user_can( 'manage_woocommerce' ) ) {
			return false;
		}

		// Another side cart is active and the owner has not chosen yet.
		if ( MentalCart_Conflicts::blocking() ) {
			return false;
		}

		return (bool) apply_filters( 'mentalcart_drawer_enabled', true );
	}

	/**
	 * Should the drawer be drawn on THIS page?
	 *
	 * Not on the checkout (the shopper is already paying, and a second cart
	 * over the payment form only causes doubt), not on the cart page (it is
	 * sent back to the drawer anyway) and not inside a page builder's editor,
	 * where it would sit on top of the thing being edited.
	 *
	 * @return bool
	 */
	public static function on_this_page() {
		if ( is_admin() || ! self::can() ) {
			return false;
		}

		if ( function_exists( 'is_checkout' ) && ( is_checkout() || is_cart() ) ) {
			return false;
		}

		if ( self::in_page_builder() ) {
			return false;
		}

		return (bool) apply_filters( 'mentalcart_drawer_on_page', true );
	}

	/**
	 * Inside a page builder's editing preview?
	 *
	 * @return bool
	 */
	public static function in_page_builder() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$flags = array( 'elementor-preview', 'et_fb', 'fl_builder', 'bricks', 'ct_builder', 'brizy-edit-iframe', 'vc_editable' );
		foreach ( $flags as $flag ) {
			if ( isset( $_GET[ $flag ] ) ) {
				return true;
			}
		}
		// phpcs:enable

		return is_customize_preview() && ! apply_filters( 'mentalcart_in_customizer', false );
	}
}
