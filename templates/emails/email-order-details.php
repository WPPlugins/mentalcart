<?php
/**
 * Order summary in MentalCart's design.
 *
 * A new LAYOUT only: every amount comes from WooCommerce
 * (get_formatted_line_subtotal, get_order_item_totals), so tax, shipping,
 * discounts, fees and refunds show without this file knowing about them.
 * The hooks other plugins print into (bank details before the table,
 * notes after it, item meta) all still fire.
 *
 * @package MentalCart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mentalcart_c     = MentalCart_Emails::colours();
$mentalcart_admin = ! empty( $sent_to_admin );
$mentalcart_plain = ! empty( $plain_text );
$mentalcart_email = isset( $email ) ? $email : null;

do_action( 'woocommerce_email_before_order_table', $order, $mentalcart_admin, $mentalcart_plain, $mentalcart_email );

$mentalcart_items  = $order->get_items( apply_filters( 'woocommerce_purchase_order_item_types', 'line_item' ) );
$mentalcart_totals = $order->get_order_item_totals();
$mentalcart_cell   = 'border-bottom:1px solid ' . $mentalcart_c['line'] . ';';
?>
<table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="margin-top:48px;">
<tr>
	<td style="padding-bottom:12px; <?php echo esc_attr( $mentalcart_cell ); ?> font-size:12px; line-height:16px; font-weight:700; letter-spacing:0.6px; text-transform:uppercase; color:<?php echo esc_attr( $mentalcart_c['muted'] ); ?>;"><?php esc_html_e( 'Order summary', 'mentalcart' ); ?></td>
	<td align="right" style="padding-bottom:12px; <?php echo esc_attr( $mentalcart_cell ); ?> font-size:13px; line-height:16px; color:<?php echo esc_attr( $mentalcart_c['muted'] ); ?>;">
		<?php echo $order->get_date_created() ? esc_html( wc_format_datetime( $order->get_date_created() ) ) : ''; ?>
	</td>
</tr>
</table>

<table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%">
<?php
foreach ( $mentalcart_items as $mentalcart_item_id => $mentalcart_item ) :
	if ( ! apply_filters( 'woocommerce_order_item_visible', true, $mentalcart_item ) ) {
		continue;
	}
	$mentalcart_product = $mentalcart_item->get_product();
	$mentalcart_img     = '';
	if ( $mentalcart_product && $mentalcart_product->get_image_id() ) {
		$mentalcart_img = wp_get_attachment_image_url( $mentalcart_product->get_image_id(), 'woocommerce_thumbnail' );
	}
	if ( ! $mentalcart_img ) {
		$mentalcart_img = wc_placeholder_img_src( 'woocommerce_thumbnail' );
	}
	$mentalcart_name = apply_filters( 'woocommerce_order_item_name', $mentalcart_item->get_name(), $mentalcart_item, false );
	$mentalcart_meta = wc_display_item_meta(
		$mentalcart_item,
		array(
			'before'       => '',
			'after'        => '',
			'separator'    => ' · ',
			'echo'         => false,
			'autop'        => false,
			'label_before' => '',
			'label_after'  => ': ',
		)
	);
	$mentalcart_qty = $mentalcart_item->get_quantity();
	$mentalcart_ref = $order->get_qty_refunded_for_item( $mentalcart_item_id );
	?>
	<tr>
		<td width="64" valign="top" style="padding:18px 0; <?php echo esc_attr( $mentalcart_cell ); ?>">
			<img src="<?php echo esc_url( $mentalcart_img ); ?>" width="56" height="56" alt="" style="display:block; width:56px; height:56px; border-radius:10px; background-color:#f1f1f4; border:0;" />
		</td>
		<td valign="top" style="padding:18px 12px 18px 8px; <?php echo esc_attr( $mentalcart_cell ); ?>">
			<div style="font-size:15px; line-height:21px; font-weight:700; color:<?php echo esc_attr( $mentalcart_c['ink'] ); ?>;"><?php echo wp_kses_post( $mentalcart_name ); ?></div>
			<div style="margin-top:3px; font-size:13px; line-height:18px; color:<?php echo esc_attr( $mentalcart_c['muted'] ); ?>;">
				<?php
				do_action( 'woocommerce_order_item_meta_start', $mentalcart_item_id, $mentalcart_item, $order, $mentalcart_plain );
				if ( '' !== trim( wp_strip_all_tags( (string) $mentalcart_meta ) ) ) {
					echo wp_kses_post( $mentalcart_meta ) . ' · ';
				}
				if ( $mentalcart_ref ) {
					/* translators: 1: quantity ordered, 2: quantity after refund */
					echo wp_kses_post( sprintf( __( 'Qty <del>%1$s</del> %2$s', 'mentalcart' ), $mentalcart_qty, $mentalcart_qty + $mentalcart_ref ) );
				} else {
					/* translators: %s: quantity */
					echo esc_html( sprintf( __( 'Qty %s', 'mentalcart' ), $mentalcart_qty ) );
				}
				if ( $mentalcart_admin && $mentalcart_product && $mentalcart_product->get_sku() ) {
					echo ' · ' . esc_html( $mentalcart_product->get_sku() );
				}
				do_action( 'woocommerce_order_item_meta_end', $mentalcart_item_id, $mentalcart_item, $order, $mentalcart_plain );
				?>
			</div>
		</td>
		<td align="right" valign="top" style="padding:18px 0; <?php echo esc_attr( $mentalcart_cell ); ?> font-size:15px; line-height:21px; font-weight:700; color:<?php echo esc_attr( $mentalcart_c['ink'] ); ?>; white-space:nowrap;">
			<?php echo wp_kses_post( $order->get_formatted_line_subtotal( $mentalcart_item ) ); ?>
		</td>
	</tr>
<?php endforeach; ?>
</table>

<?php
// Totals. The payment method is shown with the addresses, the total in its own bar.
$mentalcart_total = isset( $mentalcart_totals['order_total'] ) ? $mentalcart_totals['order_total'] : null;
unset( $mentalcart_totals['order_total'], $mentalcart_totals['payment_method'] );
?>
<table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="margin-top:16px;">
<?php
foreach ( $mentalcart_totals as $mentalcart_key => $mentalcart_row ) :
	$mentalcart_label = rtrim( trim( wp_strip_all_tags( $mentalcart_row['label'] ) ), ':' );
	$mentalcart_value = (string) $mentalcart_row['value'];
	$mentalcart_via   = '';
	// "£3.99 via Standard delivery": the courier goes under the label, so the amount never wraps.
	if ( preg_match( '#<small[^>]*class="shipped_via"[^>]*>(.*?)</small>#s', $mentalcart_value, $mentalcart_m ) ) {
		$mentalcart_via   = trim( preg_replace( '/^via\s+/i', '', wp_strip_all_tags( $mentalcart_m[1] ) ) );
		$mentalcart_value = str_replace( $mentalcart_m[0], '', $mentalcart_value );
	}
	$mentalcart_green = ( 'discount' === $mentalcart_key );
	$mentalcart_tone  = $mentalcart_green ? $mentalcart_c['save'] : $mentalcart_c['muted'];
	?>
	<tr>
		<td valign="top" style="padding:5px 0; font-size:14px; line-height:20px; color:<?php echo esc_attr( $mentalcart_tone ); ?>;">
			<?php echo esc_html( $mentalcart_label ); ?>
			<?php if ( '' !== $mentalcart_via ) : ?>
				<br /><span style="font-size:12.5px; color:<?php echo esc_attr( $mentalcart_c['faint'] ); ?>;"><?php echo esc_html( $mentalcart_via ); ?></span>
			<?php endif; ?>
		</td>
		<td align="right" valign="top" style="padding:5px 0; font-size:14px; line-height:20px; color:<?php echo esc_attr( $mentalcart_green ? $mentalcart_c['save'] : $mentalcart_c['ink'] ); ?>;">
			<?php echo wp_kses_post( trim( $mentalcart_value ) ); ?>
		</td>
	</tr>
<?php endforeach; ?>
</table>

<?php if ( $mentalcart_total ) : ?>
	<table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="margin-top:12px;">
	<tr>
		<td style="padding:14px 16px; border-radius:12px 0 0 12px; background-color:<?php echo esc_attr( $mentalcart_c['ink'] ); ?>; font-size:16px; line-height:20px; font-weight:700; color:#ffffff;">
			<?php echo esc_html( rtrim( trim( wp_strip_all_tags( $mentalcart_total['label'] ) ), ':' ) ); ?>
		</td>
		<td align="right" style="padding:14px 16px; border-radius:0 12px 12px 0; background-color:<?php echo esc_attr( $mentalcart_c['ink'] ); ?>; font-size:18px; line-height:20px; font-weight:800; color:#ffffff;">
			<span style="color:#ffffff;"><?php echo wp_kses_post( $mentalcart_total['value'] ); ?></span>
		</td>
	</tr>
	</table>
<?php endif; ?>

<?php
do_action( 'woocommerce_email_after_order_table', $order, $mentalcart_admin, $mentalcart_plain, $mentalcart_email );
