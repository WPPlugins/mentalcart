<?php
/**
 * Plugin Name:          MentalCart - Side Cart & Checkout for WooCommerce
 * Plugin URI:           https://mentalcart.com/
 * Description:          A slide-out side cart, a clean step checkout and a matching thank-you page for WooCommerce. Works with any theme and any payment gateway.
 * Version:              0.16.2
 * Author:               MentalCart
 * Author URI:           https://mentalcart.com/about/
 * License:              GPLv2 or later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          mentalcart
 * Domain Path:          /languages
 * Requires at least:    6.2
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * WC requires at least: 7.8
 * WC tested up to:      11.3
 *
 * @package MentalCart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MENTALCART_VERSION', '0.16.2' );
define( 'MENTALCART_FILE', __FILE__ );
define( 'MENTALCART_PATH', plugin_dir_path( __FILE__ ) );
define( 'MENTALCART_URL', plugin_dir_url( __FILE__ ) );

require_once MENTALCART_PATH . 'includes/class-mentalcart-settings.php';
require_once MENTALCART_PATH . 'includes/class-mentalcart-progress.php';
require_once MENTALCART_PATH . 'includes/class-mentalcart-conflicts.php';
require_once MENTALCART_PATH . 'includes/class-mentalcart-access.php';
require_once MENTALCART_PATH . 'includes/class-mentalcart-drawer.php';
require_once MENTALCART_PATH . 'includes/class-mentalcart-ajax.php';
require_once MENTALCART_PATH . 'includes/class-mentalcart-cart-page.php';
require_once MENTALCART_PATH . 'includes/class-mentalcart-checkout.php';
require_once MENTALCART_PATH . 'includes/class-mentalcart-status.php';
require_once MENTALCART_PATH . 'includes/class-mentalcart-fields.php';
require_once MENTALCART_PATH . 'includes/class-mentalcart-emails.php';
require_once MENTALCART_PATH . 'includes/class-mentalcart-admin.php';

/*
 * Order storage (HPOS) and the Cart and Checkout blocks. MentalCart never
 * reads or writes orders directly, and the drawer sits beside the blocks
 * rather than inside them, so both are safe to declare.
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

/**
 * Start once WooCommerce is loaded.
 */
function mentalcart_init() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action(
			'admin_notices',
			function () {
				echo '<div class="notice notice-error"><p>'
					. esc_html__( 'MentalCart needs WooCommerce. Install and activate WooCommerce, and the side cart switches on by itself.', 'mentalcart' )
					. '</p></div>';
			}
		);
		return;
	}

	MentalCart_Drawer::instance();
	MentalCart_Ajax::instance();
	MentalCart_Cart_Page::init();
	MentalCart_Checkout::instance();
	MentalCart_Fields::init();
	MentalCart_Emails::init();
	MentalCart_Progress::init();

	if ( is_admin() ) {
		MentalCart_Admin::instance();
	}

	/**
	 * MentalCart is up and running. Add-ons such as MentalCart Pro start here.
	 *
	 * @since 0.10.0
	 */
	do_action( 'mentalcart_loaded' );
}
add_action( 'plugins_loaded', 'mentalcart_init', 20 );

/**
 * First activation: store the defaults and show the welcome screen once.
 */
function mentalcart_activate() {
	if ( false === get_option( MentalCart_Settings::OPTION ) ) {
		add_option( MentalCart_Settings::OPTION, MentalCart_Settings::defaults() );
	}
	set_transient( 'mentalcart_welcome', 1, MINUTE_IN_SECONDS );
}
register_activation_hook( __FILE__, 'mentalcart_activate' );
