<?php
/**
 * Email footer: closes what email-header.php opened.
 *
 * Customers get "just reply to this email"; every email gets the owner's
 * own footer text (WooCommerce > Settings > Emails) and the shop's address.
 *
 * @package MentalCart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mentalcart_email   = MentalCart_Emails::current( isset( $email ) ? $email : null );
$mentalcart_c       = MentalCart_Emails::colours();
$mentalcart_to_shop = MentalCart_Emails::to_shop( $mentalcart_email );
$mentalcart_footer  = trim( (string) apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ), $mentalcart_email ) );
$mentalcart_address = MentalCart_Emails::shop_address();
$mentalcart_home    = home_url( '/' );
?>
	</td></tr>

	<tr><td class="mc-pad" style="padding:48px 40px 40px 40px;">
		<table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%">
		<?php if ( ! $mentalcart_to_shop ) : ?>
			<tr><td style="padding-top:24px; border-top:1px solid <?php echo esc_attr( $mentalcart_c['line'] ); ?>; font-size:14px; line-height:21px; color:<?php echo esc_attr( $mentalcart_c['text'] ); ?>;">
				<?php esc_html_e( 'Questions about your order? Just reply to this email.', 'mentalcart' ); ?>
			</td></tr>
		<?php else : ?>
			<tr><td style="padding-top:0; border-top:1px solid <?php echo esc_attr( $mentalcart_c['line'] ); ?>; font-size:0; line-height:0;">&nbsp;</td></tr>
		<?php endif; ?>
		<tr><td class="mc-foot" style="padding-top:16px; font-size:12px; line-height:18px; color:<?php echo esc_attr( $mentalcart_c['faint'] ); ?>;">
			<?php if ( '' !== $mentalcart_footer ) : ?>
				<?php echo wp_kses_post( wpautop( wptexturize( $mentalcart_footer ) ) ); ?>
			<?php endif; ?>
			<?php
			/*
			 * The shop's name and address, unless the owner's footer text already
			 * says them (WooCommerce's default footer is "{site_title}" and
			 * "{store_address}"), so they never show twice.
			 */
			$mentalcart_name = get_bloginfo( 'name', 'display' );
			if ( '' === $mentalcart_footer || false === stripos( wp_strip_all_tags( $mentalcart_footer ), wp_strip_all_tags( $mentalcart_name ) ) ) {
				echo esc_html( $mentalcart_name . ( '' !== $mentalcart_address ? ' · ' . $mentalcart_address : '' ) ) . '<br />';
			}
			?>
			<a href="<?php echo esc_url( $mentalcart_home ); ?>" style="color:<?php echo esc_attr( $mentalcart_c['faint'] ); ?>; text-decoration:underline;"><?php echo esc_html( preg_replace( '#^https?://#', '', untrailingslashit( $mentalcart_home ) ) ); ?></a>
		</td></tr>
		</table>
	</td></tr>

</table>

</td></tr>
</table>
</body>
</html>
