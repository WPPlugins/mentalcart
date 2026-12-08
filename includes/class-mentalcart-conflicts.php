<?php
/**
 * Other side cart plugins.
 *
 * Two side carts on one page fight over the same add-to-cart button, and
 * the shopper sees one, the other or both. MentalCart never fights: while
 * another side cart is active, MentalCart's drawer stays off and the admin
 * screen asks the owner which one should run.
 *
 * @package MentalCart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MentalCart_Conflicts {

	/**
	 * Known side cart plugins, by plugin folder.
	 *
	 * By folder rather than by class or constant: the folder is what
	 * WordPress itself records as active, so it cannot be fooled by a
	 * renamed class in an update.
	 *
	 * @return array Folder => name.
	 */
	public static function known() {
		return array(
			'cart-for-woocommerce'   => 'Cart for WooCommerce',
			'side-cart-woocommerce'  => 'Side Cart WooCommerce (XootiX)',
			'woo-fly-cart'           => 'WPC Fly Cart',
			'caddy'                  => 'Caddy',
			'modern-cart'            => 'Modern Cart',
			'modern-cart-woo'        => 'Modern Cart',
			'woo-side-cart'          => 'WooCommerce Side Cart',
			'haddiction-cart'        => 'Haddiction Cart',
		);
	}

	/**
	 * Side carts that are active right now.
	 *
	 * @return array Folder => name.
	 */
	public static function active() {
		$active = (array) get_option( 'active_plugins', array() );

		if ( is_multisite() ) {
			$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}

		$found = array();
		$known = self::known();

		foreach ( $active as $file ) {
			$folder = strtok( (string) $file, '/' );
			if ( isset( $known[ $folder ] ) ) {
				$found[ $folder ] = $known[ $folder ];
			}
		}

		return $found;
	}

	/**
	 * Active side carts the owner has NOT told us to override.
	 *
	 * @return array Folder => name.
	 */
	public static function blocking() {
		$found = self::active();
		$ok    = (string) MentalCart_Settings::get( 'conflict_ok' );

		if ( '' !== $ok ) {
			foreach ( explode( ',', $ok ) as $slug ) {
				unset( $found[ $slug ] );
			}
		}

		return $found;
	}
}
