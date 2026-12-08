<?php
/**
 * MentalCart thank-you page: the page around WooCommerce's order-received
 * content.
 *
 * The content still comes from WooCommerce ([woocommerce_checkout] on the
 * order-received address), so WooCommerce keeps deciding who may see the
 * order. Only its thank-you template is MentalCart's (templates/thankyou.php).
 *
 * @package MentalCart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<?php echo MentalCart_Checkout::header_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>

<main class="mcart-co-main">
	<div class="mcart-co-wrap mcart-ty-wrap">
		<?php
		while ( have_posts() ) {
			the_post();
		}
		echo do_shortcode( '[woocommerce_checkout]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce's own order received page, escaped by WooCommerce.
		?>
	</div>
</main>

<?php echo MentalCart_Checkout::footer_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>

<?php wp_footer(); ?>
</body>
</html>
