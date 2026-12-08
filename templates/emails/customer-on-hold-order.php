<?php
/**
 * Order received, waiting for payment (WooCommerce's "Order on-hold" email), in MentalCart's design.
 *
 * Same hooks as WooCommerce's own template, in the same order, so payment
 * instructions, tracking numbers, download links and anything else other
 * plugins add still appear. Only the wording and the top section differ.
 *
 * @package MentalCart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

do_action( 'woocommerce_email_header', $email_heading, $email );

MentalCart_Emails::lead( $email, $order, false, __( 'Thanks for your order. It is on hold until we confirm your payment, and we will let you know as soon as we do.', 'mentalcart' ) );

/*
 * @hooked WC_Emails::order_details() Shows the order details table.
 * @hooked WC_Structured_Data::generate_order_data() Generates structured data.
 * @hooked WC_Structured_Data::output_structured_data() Outputs structured data.
 */
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );

/*
 * @hooked WC_Emails::order_meta() Shows order meta data.
 */
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );

/*
 * @hooked WC_Emails::customer_details() Shows customer details
 * @hooked WC_Emails::email_address() Shows email address
 */
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );

MentalCart_Emails::extra( isset( $additional_content ) ? $additional_content : '' );

/*
 * @hooked WC_Emails::email_footer() Output the email footer
 */
do_action( 'woocommerce_email_footer', $email );
