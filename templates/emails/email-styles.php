<?php
/**
 * Email styles. WooCommerce writes these rules onto each element before the
 * email is sent; the phone rules (@media) stay in the head, which every
 * modern mail app reads.
 *
 * Most of the design is written inline in the templates already. These
 * rules are for what other templates and plugins print inside the email:
 * WooCommerce's own wording, bank details, download links, tracking notes.
 *
 * @package MentalCart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mentalcart_c = MentalCart_Emails::colours();
?>
body { margin: 0; padding: 0; -webkit-text-size-adjust: 100%; }
table { border-collapse: collapse; }
img { border: 0; outline: none; text-decoration: none; }
#mc-body p { margin: 0 0 14px 0; font-size: 15px; line-height: 24px; color: <?php echo esc_attr( $mentalcart_c['text'] ); ?>; }
#mc-body h1 + p,
#mc-body span + h1 + p { margin-top: 12px; }
#mc-body a { color: <?php echo esc_attr( $mentalcart_c['accent'] ); ?>; }
#mc-body h2 { margin: 40px 0 12px 0; font-size: 12px; line-height: 16px; font-weight: 700; letter-spacing: 0.6px; text-transform: uppercase; color: <?php echo esc_attr( $mentalcart_c['muted'] ); ?>; }
#mc-body h3 { margin: 24px 0 8px 0; font-size: 15px; line-height: 21px; font-weight: 700; color: <?php echo esc_attr( $mentalcart_c['ink'] ); ?>; }
#mc-body ul { margin: 0 0 14px 0; padding: 0 0 0 18px; }
#mc-body li { margin: 0 0 6px 0; font-size: 15px; line-height: 22px; color: <?php echo esc_attr( $mentalcart_c['text'] ); ?>; }
#mc-body table.td { width: 100%; margin: 0 0 16px 0; border: 1px solid <?php echo esc_attr( $mentalcart_c['line'] ); ?>; }
#mc-body .td { padding: 10px 12px; border: 1px solid <?php echo esc_attr( $mentalcart_c['line'] ); ?>; font-size: 14px; line-height: 20px; color: <?php echo esc_attr( $mentalcart_c['ink'] ); ?>; text-align: left; vertical-align: top; }
#mc-body address { font-style: normal; }
#mc-body .wc-bacs-bank-details { margin: 0 0 16px 0; padding: 0; list-style: none; }
#mc-body .mc-extra { margin-top: 32px; }
.mc-foot p { margin: 0 0 8px 0; font-size: 12px; line-height: 18px; }
.mc-foot a { color: <?php echo esc_attr( $mentalcart_c['faint'] ); ?>; }

@media only screen and (max-width: 600px) {
	.mc-pad { padding-left: 20px !important; padding-right: 20px !important; }
	.mc-h1 { font-size: 24px !important; line-height: 30px !important; }
	.mc-col { display: block !important; width: 100% !important; padding: 0 0 20px 0 !important; }
	.mc-col-last { padding-bottom: 0 !important; }
	.mc-btn-cell { display: block !important; width: 100% !important; }
	.mc-btn-cell a { display: block !important; }
}
<?php
