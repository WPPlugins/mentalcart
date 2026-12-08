<?php
/**
 * MentalCart checkout page.
 *
 * A whole page of its own, so the checkout looks the same on every theme and
 * nothing in the theme's header can lead a shopper away mid-payment.
 * wp_head() and wp_footer() still run, so the payment gateways' scripts and
 * styles load exactly as they would on the store's own checkout.
 *
 * One column: the order summary as a bar at the top, the steps, then
 * WooCommerce's standard checkout form ([woocommerce_checkout]), which
 * checkout.js shows one step at a time.
 *
 * @package MentalCart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Work out totals and shipping now, before the summary is drawn above the
 * form. WooCommerce only does it inside [woocommerce_checkout], which comes
 * later on the page, and the summary would otherwise show a total that
 * includes shipping next to a shipping line that has no rate yet.
 */
if ( WC()->cart && ! WC()->cart->is_empty() ) {
	WC()->cart->calculate_totals();
}

$mentalcart_ship  = WC()->cart && WC()->cart->needs_shipping();
$mentalcart_steps = $mentalcart_ship
	? array( 'details' => __( 'Details', 'mentalcart' ), 'delivery' => __( 'Delivery', 'mentalcart' ), 'payment' => __( 'Payment', 'mentalcart' ) )
	: array( 'details' => __( 'Details', 'mentalcart' ), 'payment' => __( 'Payment', 'mentalcart' ) );
$mentalcart_count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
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
	<div class="mcart-co-wrap mcart-co-col">

		<section class="mcart-co-sum" aria-label="<?php esc_attr_e( 'Order summary', 'mentalcart' ); ?>">
			<button type="button" class="mcart-co-sum-bar" aria-expanded="false" aria-controls="mcart-co-sum-box" data-mcart-summary-toggle>
				<span class="mcart-co-sum-icon" aria-hidden="true">
					<svg viewBox="0 0 24 24" focusable="false"><path d="M3 4h2l2.2 10.2h10.2L19.5 7H7"/><circle cx="9" cy="19" r="1.4"/><circle cx="17" cy="19" r="1.4"/></svg>
					<span class="mcart-co-sum-count"><?php echo esc_html( $mentalcart_count ); ?></span>
				</span>
				<span class="mcart-co-sum-label">
					<span class="mcart-co-bar-show"><?php esc_html_e( 'Show order', 'mentalcart' ); ?></span>
					<span class="mcart-co-bar-hide"><?php esc_html_e( 'Hide order', 'mentalcart' ); ?></span>
					<svg class="mcart-co-chev" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6"/></svg>
				</span>
				<?php echo MentalCart_Checkout::bar_total_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
			</button>
			<div class="mcart-co-sum-box" id="mcart-co-sum-box" hidden>
				<p class="mcart-co-locked">
					<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
					<?php esc_html_e( 'To change your order, go back to step 1.', 'mentalcart' ); ?>
				</p>
				<?php echo MentalCart_Checkout::summary_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
			</div>
		</section>

		<ol class="mcart-co-steps" aria-label="<?php esc_attr_e( 'Checkout steps', 'mentalcart' ); ?>">
			<?php
			$mentalcart_n = 0;
			foreach ( $mentalcart_steps as $mentalcart_key => $mentalcart_label ) :
				++$mentalcart_n;
				?>
				<li data-step="<?php echo esc_attr( $mentalcart_key ); ?>"<?php echo 1 === $mentalcart_n ? ' class="is-current" aria-current="step"' : ''; ?>>
					<button type="button" class="mcart-co-step" data-mcart-goto="<?php echo esc_attr( $mentalcart_key ); ?>" aria-disabled="true" tabindex="-1">
						<span class="mcart-co-step-num" aria-hidden="true">
							<span class="mcart-co-step-n"><?php echo esc_html( $mentalcart_n ); ?></span>
							<svg viewBox="0 0 24 24" focusable="false"><path d="M6 12.5l4 4L18 8"/></svg>
						</span>
						<span class="mcart-co-step-label"><?php echo esc_html( $mentalcart_label ); ?></span>
					</button>
				</li>
			<?php endforeach; ?>
		</ol>

		<?php
		while ( have_posts() ) {
			the_post();
		}
		do_action( 'mentalcart_checkout_before_form' );
		echo do_shortcode( '[woocommerce_checkout]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce's own checkout, escaped by WooCommerce.
		do_action( 'mentalcart_checkout_after_form' );
		?>

	</div>
</main>

<?php echo MentalCart_Checkout::footer_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>

<?php wp_footer(); ?>
</body>
</html>
