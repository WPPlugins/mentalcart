<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * Settings are removed only if the owner ticked "Delete settings". Products,
 * orders and the store's pages are never touched.
 *
 * @package MentalCart
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$mentalcart_settings = get_option( 'mentalcart_settings' );

if ( is_array( $mentalcart_settings ) && ! empty( $mentalcart_settings['delete_data'] ) ) {
	delete_option( 'mentalcart_settings' );
	delete_option( 'mentalcart_progress' );
	delete_transient( 'mentalcart_welcome' );
}
