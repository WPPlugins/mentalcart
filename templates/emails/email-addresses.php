<?php
/**
 * Addresses, payment and contact in MentalCart's design.
 *
 * One address when billing and delivery are the same (the usual case);
 * both when they differ. The hooks WooCommerce prints extra checkout
 * fields into still fire under each address.
 *
 * @package MentalCart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mentalcart_c     = MentalCart_Emails::colours();
$mentalcart_admin = ! empty( $sent_to_admin );
$mentalcart_bill  = $order->get_formatted_billing_address();
$mentalcart_ship  = ( ! wc_ship_to_billing_address_only() && $order->needs_shipping_address() ) ? $order->get_formatted_shipping_address() : '';
$mentalcart_same  = '' === $mentalcart_ship || wp_strip_all_tags( $mentalcart_ship ) === wp_strip_all_tags( $mentalcart_bill );
$mentalcart_pay   = $order->get_payment_method_title();
$mentalcart_mail  = $order->get_billing_email();
$mentalcart_phone = $order->get_billing_phone();
$mentalcart_note  = $order->get_customer_note();

$mentalcart_head = 'font-size:12px; line-height:16px; font-weight:700; letter-spacing:0.6px; text-transform:uppercase; color:' . $mentalcart_c['muted'] . ';';
$mentalcart_body = 'margin-top:8px; font-size:14px; line-height:21px; color:' . $mentalcart_c['ink'] . ';';
?>
<table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="margin-top:40px;">
<tr>
	<td class="mc-col" width="50%" valign="top" style="padding-right:16px;">
		<?php if ( $mentalcart_same ) : ?>
			<div style="<?php echo esc_attr( $mentalcart_head ); ?>"><?php echo '' !== $mentalcart_ship ? esc_html__( 'Delivery address', 'mentalcart' ) : esc_html__( 'Billing address', 'mentalcart' ); ?></div>
			<div style="<?php echo esc_attr( $mentalcart_body ); ?>"><?php echo wp_kses_post( '' !== $mentalcart_ship ? $mentalcart_ship : ( $mentalcart_bill ? $mentalcart_bill : esc_html__( 'N/A', 'mentalcart' ) ) ); ?></div>
			<?php
			do_action( 'woocommerce_email_customer_address_section', 'billing', $order, $mentalcart_admin, false );
			if ( '' !== $mentalcart_ship ) {
				do_action( 'woocommerce_email_customer_address_section', 'shipping', $order, $mentalcart_admin, false );
			}
			?>
		<?php else : ?>
			<div style="<?php echo esc_attr( $mentalcart_head ); ?>"><?php esc_html_e( 'Delivery address', 'mentalcart' ); ?></div>
			<div style="<?php echo esc_attr( $mentalcart_body ); ?>"><?php echo wp_kses_post( $mentalcart_ship ); ?></div>
			<?php do_action( 'woocommerce_email_customer_address_section', 'shipping', $order, $mentalcart_admin, false ); ?>
			<div style="margin-top:20px; <?php echo esc_attr( $mentalcart_head ); ?>"><?php esc_html_e( 'Billing address', 'mentalcart' ); ?></div>
			<div style="<?php echo esc_attr( $mentalcart_body ); ?>"><?php echo wp_kses_post( $mentalcart_bill ); ?></div>
			<?php do_action( 'woocommerce_email_customer_address_section', 'billing', $order, $mentalcart_admin, false ); ?>
		<?php endif; ?>
	</td>
	<td class="mc-col mc-col-last" width="50%" valign="top" style="padding-left:16px;">
		<?php if ( '' !== (string) $mentalcart_pay ) : ?>
			<div style="<?php echo esc_attr( $mentalcart_head ); ?>"><?php esc_html_e( 'Payment', 'mentalcart' ); ?></div>
			<div style="<?php echo esc_attr( $mentalcart_body ); ?>"><?php echo esc_html( wp_strip_all_tags( $mentalcart_pay ) ); ?></div>
		<?php endif; ?>
		<?php if ( $mentalcart_mail || $mentalcart_phone ) : ?>
			<div style="<?php echo '' !== (string) $mentalcart_pay ? 'margin-top:20px; ' : ''; ?><?php echo esc_attr( $mentalcart_head ); ?>"><?php esc_html_e( 'Contact', 'mentalcart' ); ?></div>
			<div style="<?php echo esc_attr( $mentalcart_body ); ?>">
				<?php echo $mentalcart_mail ? esc_html( $mentalcart_mail ) : ''; ?>
				<?php echo ( $mentalcart_mail && $mentalcart_phone ) ? '<br />' : ''; ?>
				<?php echo $mentalcart_phone ? esc_html( $mentalcart_phone ) : ''; ?>
			</div>
		<?php endif; ?>
		<?php if ( $mentalcart_note ) : ?>
			<div style="margin-top:20px; <?php echo esc_attr( $mentalcart_head ); ?>"><?php esc_html_e( 'Note', 'mentalcart' ); ?></div>
			<div style="<?php echo esc_attr( $mentalcart_body ); ?>"><?php echo wp_kses_post( nl2br( wptexturize( $mentalcart_note ) ) ); ?></div>
		<?php endif; ?>
	</td>
</tr>
</table>
