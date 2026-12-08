<?php
/**
 * Checks shown before the step checkout goes live.
 *
 * Each check answers one question in plain words, with what to do if the
 * answer is no. "warn" never blocks going live: the owner knows their store
 * better than a check does.
 *
 * @package MentalCart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MentalCart_Status {

	/**
	 * Other plugins that replace the checkout page, by plugin folder.
	 *
	 * @return array Folder => name.
	 */
	public static function checkout_rivals() {
		return array(
			'funnel-builder'            => 'Funnel Builder',
			'woofunnels-aero-checkout'  => 'Funnel Builder Checkout',
			'cartflows'                 => 'CartFlows',
			'checkout-for-woocommerce'  => 'CheckoutWC',
			'fluid-checkout'            => 'Fluid Checkout',
			'flux-checkout'             => 'Flux Checkout',
			'haddiction-cart'           => 'Haddiction Cart',
		);
	}

	/**
	 * Themes the side cart, step checkout and thank-you page have been
	 * tested with, by theme folder. Child themes count as their parent.
	 * Add a theme here only after it has been through the whole flow.
	 *
	 * @return array Folder => name.
	 */
	public static function tested_themes() {
		return array(
			'hello-elementor'  => 'Hello Elementor',
			'storefront'       => 'Storefront',
			'astra'            => 'Astra',
			'kadence'          => 'Kadence',
			'blocksy'          => 'Blocksy',
			'twentytwentyfive' => 'Twenty Twenty-Five',
		);
	}

	/**
	 * Is the store's theme (or the parent of its child theme) tested?
	 *
	 * @return bool
	 */
	public static function theme_tested() {
		return isset( self::tested_themes()[ get_template() ] );
	}

	/**
	 * Caching plugins. Most leave the checkout out of their cache on their
	 * own; the check is a reminder, not a failure.
	 *
	 * @return array Folder => name.
	 */
	public static function caches() {
		return array(
			'wp-rocket'        => 'WP Rocket',
			'litespeed-cache'  => 'LiteSpeed Cache',
			'w3-total-cache'   => 'W3 Total Cache',
			'wp-super-cache'   => 'WP Super Cache',
			'wp-fastest-cache' => 'WP Fastest Cache',
			'sg-cachepress'    => 'SiteGround Speed Optimizer',
			'breeze'           => 'Breeze',
			'wp-optimize'      => 'WP-Optimize',
		);
	}

	/**
	 * Which of the given plugin folders are active.
	 *
	 * @param array $list Folder => name.
	 * @return array Folder => name.
	 */
	private static function active_of( $list ) {
		$active = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}
		$found = array();
		foreach ( $active as $file ) {
			$folder = strtok( (string) $file, '/' );
			if ( isset( $list[ $folder ] ) ) {
				$found[ $folder ] = $list[ $folder ];
			}
		}
		return $found;
	}

	/**
	 * Run every check.
	 *
	 * @return array List of [ state (ok|info|warn|bad), title, detail ].
	 */
	public static function run() {
		$out = array();

		// A checkout page WooCommerce knows about.
		$page = wc_get_page_id( 'checkout' );
		if ( $page > 0 && 'publish' === get_post_status( $page ) ) {
			$out[] = array( 'ok', __( 'Checkout page', 'mentalcart' ), sprintf( /* translators: %s: page address */ __( 'MentalCart will use your checkout page at %s.', 'mentalcart' ), wp_make_link_relative( get_permalink( $page ) ) ) );
		} else {
			$out[] = array( 'bad', __( 'Checkout page', 'mentalcart' ), __( 'WooCommerce has no published checkout page. Set one in WooCommerce > Settings > Advanced.', 'mentalcart' ) );
		}

		// At least one payment method switched on.
		$gateways = array();
		if ( WC()->payment_gateways() ) {
			foreach ( WC()->payment_gateways()->payment_gateways() as $gateway ) {
				if ( 'yes' === $gateway->enabled ) {
					$gateways[] = wp_strip_all_tags( $gateway->get_title() ? $gateway->get_title() : $gateway->id );
				}
			}
		}
		if ( $gateways ) {
			$out[] = array( 'ok', __( 'Payment methods', 'mentalcart' ), sprintf( /* translators: %s: payment method names */ __( 'Switched on: %s. Each one shows its own fields and buttons on the payment step.', 'mentalcart' ), implode( ', ', $gateways ) ) );
		} else {
			$out[] = array( 'bad', __( 'Payment methods', 'mentalcart' ), __( 'No payment method is switched on. Turn one on in WooCommerce > Settings > Payments.', 'mentalcart' ) );
		}

		// Nobody else replacing the checkout.
		$rivals = self::active_of( self::checkout_rivals() );
		if ( $rivals ) {
			$out[] = array( 'warn', __( 'Other checkout plugins', 'mentalcart' ), sprintf( /* translators: %s: plugin names */ __( '%s also changes the checkout. Deactivate it before going live, or the two will fight over the page.', 'mentalcart' ), implode( ', ', $rivals ) ) );
		} else {
			$out[] = array( 'ok', __( 'Other checkout plugins', 'mentalcart' ), __( 'No other plugin is taking over the checkout.', 'mentalcart' ) );
		}

		// The theme.
		$theme = wp_get_theme();
		$theme = $theme->parent() ? $theme->parent() : $theme;
		if ( self::theme_tested() ) {
			$out[] = array( 'ok', __( 'Theme', 'mentalcart' ), sprintf( /* translators: %s: theme name */ __( '%s is tested with MentalCart: side cart, step checkout and thank-you page.', 'mentalcart' ), $theme->get( 'Name' ) ) );
		} else {
			$out[] = array( 'info', __( 'Theme', 'mentalcart' ), sprintf( /* translators: %s: theme name */ __( '%s has not been tested with MentalCart yet. Most themes work; try the checkout privately first, and tell us if anything looks out of place.', 'mentalcart' ), $theme->get( 'Name' ) ) );
		}

		// Caching.
		$caches = self::active_of( self::caches() );
		if ( $caches ) {
			$out[] = array( 'warn', __( 'Page caching', 'mentalcart' ), sprintf( /* translators: %s: plugin names */ __( '%s is active. It normally leaves the checkout out of its cache by itself; check its settings to be sure, because a cached checkout can show one shopper another shopper\'s details.', 'mentalcart' ), implode( ', ', $caches ) ) );
		} else {
			$out[] = array( 'ok', __( 'Page caching', 'mentalcart' ), __( 'No caching plugin found.', 'mentalcart' ) );
		}

		// Secure connection.
		if ( $page > 0 && 0 === strpos( (string) get_permalink( $page ), 'https://' ) ) {
			$out[] = array( 'ok', __( 'Secure connection', 'mentalcart' ), __( 'The checkout opens over https.', 'mentalcart' ) );
		} else {
			$out[] = array( 'warn', __( 'Secure connection', 'mentalcart' ), __( 'The checkout does not use https. Most payment methods need it; ask your host to switch on SSL.', 'mentalcart' ) );
		}

		return $out;
	}
}
