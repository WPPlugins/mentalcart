<?php
/**
 * Email header: the top of every WooCommerce email in MentalCart's design.
 *
 * Opens the page and the body cell; email-footer.php closes them. The two
 * are rendered by separate actions with the email's own content between
 * them, so change one, read the other.
 *
 * Tables and inline styles because Outlook on Windows lays mail out with
 * Word, which has no flexbox and little else; rounded corners are
 * decoration that appears where supported.
 *
 * @package MentalCart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mentalcart_email   = MentalCart_Emails::current( isset( $email ) ? $email : null );
$mentalcart_order   = MentalCart_Emails::order( $mentalcart_email );
$mentalcart_c       = MentalCart_Emails::colours();
$mentalcart_logo    = (string) get_option( 'woocommerce_email_header_image', '' );
$mentalcart_label   = MentalCart_Emails::label( $mentalcart_email );
$mentalcart_heading = MentalCart_Emails::heading( $mentalcart_email, isset( $email_heading ) ? (string) $email_heading : '' );
$mentalcart_font    = "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif";

?><!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" <?php language_attributes(); ?>>
<head>
	<meta http-equiv="Content-Type" content="text/html; charset=<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<meta name="color-scheme" content="light" />
	<meta name="supported-color-schemes" content="light" />
	<title><?php echo esc_html( get_bloginfo( 'name', 'display' ) ); ?></title>
</head>
<body <?php echo is_rtl() ? 'dir="rtl"' : 'dir="ltr"'; ?> class="mc-mail" style="margin:0; padding:0; background-color:#ffffff;">
<table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" id="mc-outer" style="background-color:#ffffff;">
<tr><td align="center" style="padding:0;">

<table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" id="mc-wrap" style="max-width:600px; font-family:<?php echo esc_attr( $mentalcart_font ); ?>; color:<?php echo esc_attr( $mentalcart_c['ink'] ); ?>;">

	<tr><td class="mc-pad" style="padding:32px 40px 0 40px;">
		<table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%">
		<tr>
			<td valign="middle" style="font-size:20px; line-height:24px; font-weight:800; letter-spacing:-0.3px; color:<?php echo esc_attr( $mentalcart_c['ink'] ); ?>;">
				<?php if ( '' !== $mentalcart_logo ) : ?>
					<img src="<?php echo esc_url( $mentalcart_logo ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name', 'display' ) ); ?>" style="display:block; height:auto; max-height:40px; max-width:200px; border:0;" />
				<?php else : ?>
					<?php echo esc_html( get_bloginfo( 'name', 'display' ) ); ?>
				<?php endif; ?>
			</td>
			<?php if ( $mentalcart_order ) : ?>
				<td align="right" valign="middle" style="font-size:13px; line-height:24px; color:<?php echo esc_attr( $mentalcart_c['muted'] ); ?>; white-space:nowrap;">
					<?php
					/* translators: %s: order number */
					echo esc_html( sprintf( __( 'Order #%s', 'mentalcart' ), $mentalcart_order->get_order_number() ) );
					?>
				</td>
			<?php endif; ?>
		</tr>
		</table>
	</td></tr>

	<tr><td class="mc-pad" id="mc-body" style="padding:48px 40px 0 40px; font-size:15px; line-height:24px; color:<?php echo esc_attr( $mentalcart_c['text'] ); ?>;">
		<?php if ( '' !== $mentalcart_label ) : ?>
			<span style="display:inline-block; padding:5px 11px; border-radius:999px; background-color:<?php echo esc_attr( $mentalcart_c['soft'] ); ?>; color:<?php echo esc_attr( $mentalcart_c['accent'] ); ?>; font-size:12px; line-height:16px; font-weight:700; letter-spacing:0.6px; text-transform:uppercase;"><?php echo esc_html( $mentalcart_label ); ?></span>
		<?php endif; ?>
		<?php if ( '' !== $mentalcart_heading ) : ?>
			<h1 class="mc-h1" style="margin:<?php echo '' !== $mentalcart_label ? '16px' : '0'; ?> 0 0 0; font-size:30px; line-height:36px; font-weight:800; letter-spacing:-0.6px; color:<?php echo esc_attr( $mentalcart_c['ink'] ); ?>;"><?php echo esc_html( $mentalcart_heading ); ?></h1>
		<?php endif; ?>
