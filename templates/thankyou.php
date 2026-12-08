<?php
/**
 * MentalCart thank-you content. Replaces WooCommerce's checkout/thankyou.php
 * on MentalCart's thank-you page only.
 *
 * Runs the same hooks as WooCommerce's own template, in the same order, so
 * payment instructions (for example bank transfer details), analytics and
 * other plugins keep working.
 *
 * @var WC_Order|false $order
 *
 * @package MentalCart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! $order instanceof WC_Order ) {
	?>
	<div class="mcart-ty">
		<div class="mcart-ty-hero">
			<h1 class="mcart-ty-title"><?php esc_html_e( 'Thank you. Your order has been received.', 'mentalcart' ); ?></h1>
		</div>
	</div>
	<?php
	return;
}

$mentalcart_id      = $order->get_id();
$mentalcart_shop    = wc_get_page_permalink( 'shop' );
$mentalcart_shop    = $mentalcart_shop ? $mentalcart_shop : home_url( '/' );
$mentalcart_paid    = $order->is_paid();
$mentalcart_ships   = $order->needs_shipping_address();
$mentalcart_first   = $order->get_billing_first_name();
$mentalcart_email   = $order->get_billing_email();
?>
<div class="mcart-ty">
	<?php do_action( 'woocommerce_before_thankyou', $mentalcart_id ); ?>

	<?php if ( $order->has_status( 'failed' ) ) : ?>

		<div class="mcart-ty-hero mcart-ty-hero--bad">
			<span class="mcart-ty-mark mcart-ty-mark--bad" aria-hidden="true">
				<svg viewBox="0 0 24 24" focusable="false"><path d="M12 8v5M12 16.5v.5"/><circle cx="12" cy="12" r="9"/></svg>
			</span>
			<h1 class="mcart-ty-title"><?php esc_html_e( 'Your payment did not go through', 'mentalcart' ); ?></h1>
			<p class="mcart-ty-lead"><?php esc_html_e( 'Your bank or card provider declined the payment, so nothing was charged. You can try again with the same or a different payment method.', 'mentalcart' ); ?></p>
			<div class="mcart-ty-actions">
				<a class="mcart-ty-btn" href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>"><?php esc_html_e( 'Try paying again', 'mentalcart' ); ?></a>
				<?php if ( is_user_logged_in() ) : ?>
					<a class="mcart-ty-btn mcart-ty-btn--ghost" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php esc_html_e( 'My account', 'mentalcart' ); ?></a>
				<?php endif; ?>
			</div>
		</div>

	<?php else : ?>

		<div class="mcart-ty-hero">
			<span class="mcart-ty-mark" aria-hidden="true">
				<svg viewBox="0 0 24 24" focusable="false"><path d="M7 12.5l3.2 3.2L17 9"/></svg>
			</span>
			<h1 class="mcart-ty-title">
				<?php
				echo esc_html(
					'' !== $mentalcart_first
						? sprintf( /* translators: %s: customer first name */ __( 'Thank you, %s!', 'mentalcart' ), $mentalcart_first )
						: __( 'Thank you!', 'mentalcart' )
				);
				?>
			</h1>
			<p class="mcart-ty-lead">
				<?php
				if ( $mentalcart_paid || $order->has_status( array( 'processing', 'completed' ) ) ) {
					/* translators: %s: order number */
					echo esc_html( sprintf( __( 'Your order #%s is confirmed.', 'mentalcart' ), $order->get_order_number() ) );
				} else {
					/* translators: %s: order number */
					echo esc_html( sprintf( __( 'We have received your order #%s. It is confirmed as soon as your payment arrives.', 'mentalcart' ), $order->get_order_number() ) );
				}
				if ( '' !== $mentalcart_email ) {
					echo ' ';
					/* translators: %s: email address */
					echo esc_html( sprintf( __( 'A confirmation is on its way to %s.', 'mentalcart' ), $mentalcart_email ) );
				}
				?>
			</p>
		</div>

		<?php
		/*
		 * The payment method's own message, for example bank details for a
		 * bank transfer. Wrapped in a card only if the method printed something.
		 */
		ob_start();
		do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $mentalcart_id );
		$mentalcart_gateway = trim( (string) ob_get_clean() );
		if ( '' !== $mentalcart_gateway ) {
			echo '<section class="mcart-ty-card mcart-ty-gateway">' . $mentalcart_gateway . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the payment method's own output, printed as WooCommerce prints it.
		}
		?>

		<section class="mcart-ty-card">
			<h2 class="mcart-ty-head"><?php esc_html_e( 'Order summary', 'mentalcart' ); ?></h2>
			<ul class="mcart-ty-items">
				<?php
				foreach ( $order->get_items() as $mentalcart_item ) {
					if ( ! apply_filters( 'woocommerce_order_item_visible', true, $mentalcart_item ) ) {
						continue;
					}
					$mentalcart_product = $mentalcart_item->get_product();
					$mentalcart_meta    = array();
					foreach ( $mentalcart_item->get_formatted_meta_data() as $mentalcart_m ) {
						$mentalcart_meta[] = wp_strip_all_tags( $mentalcart_m->display_key ) . ': ' . trim( wp_strip_all_tags( $mentalcart_m->display_value ) );
					}
					?>
					<li class="mcart-co-item">
						<span class="mcart-co-thumb">
							<?php echo $mentalcart_product ? wp_kses_post( $mentalcart_product->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ) ) : ''; ?>
							<span class="mcart-co-qty"><?php echo esc_html( $mentalcart_item->get_quantity() ); ?></span>
						</span>
						<span class="mcart-co-item-main">
							<span class="mcart-co-item-name"><?php echo esc_html( $mentalcart_item->get_name() ); ?></span>
							<?php if ( $mentalcart_meta ) : ?>
								<span class="mcart-co-item-meta"><?php echo esc_html( implode( ' · ', $mentalcart_meta ) ); ?></span>
							<?php endif; ?>
						</span>
						<span class="mcart-co-item-price"><?php echo wp_kses_post( $order->get_formatted_line_subtotal( $mentalcart_item ) ); ?></span>
					</li>
					<?php
				}
				?>
			</ul>
			<div class="mcart-co-totals">
				<?php foreach ( $order->get_order_item_totals() as $mentalcart_key => $mentalcart_total ) : ?>
					<?php
					if ( 'payment_method' === $mentalcart_key ) {
						continue; // Shown with the addresses.
					}
					?>
					<div class="mcart-co-row<?php echo 'order_total' === $mentalcart_key ? ' mcart-co-row--total' : ''; ?><?php echo 0 === strpos( $mentalcart_key, 'discount' ) ? ' mcart-co-row--save' : ''; ?>">
						<span><?php echo esc_html( rtrim( wp_strip_all_tags( $mentalcart_total['label'] ), ':' ) ); ?></span>
						<span><?php echo wp_kses_post( $mentalcart_total['value'] ); ?></span>
					</div>
				<?php endforeach; ?>
			</div>
		</section>

		<?php
		$mentalcart_downloads = $order->get_downloadable_items();
		if ( $mentalcart_downloads && $order->is_download_permitted() ) :
			?>
			<section class="mcart-ty-card">
				<h2 class="mcart-ty-head"><?php esc_html_e( 'Your downloads', 'mentalcart' ); ?></h2>
				<ul class="mcart-ty-downloads">
					<?php foreach ( $mentalcart_downloads as $mentalcart_dl ) : ?>
						<li>
							<span><?php echo esc_html( $mentalcart_dl['product_name'] . ( $mentalcart_dl['download_name'] && $mentalcart_dl['download_name'] !== $mentalcart_dl['product_name'] ? ' - ' . $mentalcart_dl['download_name'] : '' ) ); ?></span>
							<a class="mcart-ty-btn mcart-ty-btn--small" href="<?php echo esc_url( $mentalcart_dl['download_url'] ); ?>"><?php esc_html_e( 'Download', 'mentalcart' ); ?></a>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>

		<section class="mcart-ty-card mcart-ty-details">
			<div class="mcart-ty-detail">
				<h2 class="mcart-ty-label"><?php esc_html_e( 'Contact', 'mentalcart' ); ?></h2>
				<p><?php echo esc_html( $mentalcart_email ); ?><?php echo $order->get_billing_phone() ? '<br>' . esc_html( $order->get_billing_phone() ) : ''; ?></p>
			</div>
			<?php if ( $mentalcart_ships && $order->get_formatted_shipping_address() ) : ?>
				<div class="mcart-ty-detail">
					<h2 class="mcart-ty-label"><?php esc_html_e( 'Delivery address', 'mentalcart' ); ?></h2>
					<p><?php echo wp_kses_post( $order->get_formatted_shipping_address() ); ?></p>
				</div>
				<div class="mcart-ty-detail">
					<h2 class="mcart-ty-label"><?php esc_html_e( 'Delivery method', 'mentalcart' ); ?></h2>
					<p><?php echo esc_html( $order->get_shipping_method() ); ?></p>
				</div>
			<?php endif; ?>
			<?php if ( $order->get_formatted_billing_address() ) : ?>
				<div class="mcart-ty-detail">
					<h2 class="mcart-ty-label"><?php esc_html_e( 'Billing address', 'mentalcart' ); ?></h2>
					<p><?php echo wp_kses_post( $order->get_formatted_billing_address() ); ?></p>
				</div>
			<?php endif; ?>
			<?php if ( $order->get_payment_method_title() ) : ?>
				<div class="mcart-ty-detail">
					<h2 class="mcart-ty-label"><?php esc_html_e( 'Payment', 'mentalcart' ); ?></h2>
					<p><?php echo esc_html( wp_strip_all_tags( $order->get_payment_method_title() ) ); ?></p>
				</div>
			<?php endif; ?>
		</section>

		<?php if ( $mentalcart_ships ) : ?>
			<p class="mcart-ty-next"><?php esc_html_e( 'We will email you as soon as your order is on its way.', 'mentalcart' ); ?></p>
		<?php endif; ?>

		<div class="mcart-ty-actions">
			<a class="mcart-ty-btn" href="<?php echo esc_url( $mentalcart_shop ); ?>"><?php esc_html_e( 'Continue shopping', 'mentalcart' ); ?></a>
			<?php if ( is_user_logged_in() && wc_get_page_id( 'myaccount' ) > 0 ) : ?>
				<a class="mcart-ty-btn mcart-ty-btn--ghost" href="<?php echo esc_url( $order->get_view_order_url() ); ?>"><?php esc_html_e( 'View your order', 'mentalcart' ); ?></a>
			<?php endif; ?>
		</div>

	<?php endif; ?>

	<?php
	if ( $order->has_status( 'failed' ) ) {
		do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $mentalcart_id );
	}
	do_action( 'woocommerce_thankyou', $mentalcart_id );
	?>
</div>
