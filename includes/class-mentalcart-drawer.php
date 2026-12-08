<?php
/**
 * The side cart: its assets, its markup and the fragments that keep it live.
 *
 * Totals, tax, coupons and stock are always WooCommerce's. The drawer is a
 * view of the cart; it never works out a price itself.
 *
 * @package MentalCart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MentalCart_Drawer {

	/** @var MentalCart_Drawer|null */
	private static $instance = null;

	/** @var bool The icon's size/thickness CSS is already on the page. */
	private static $icon_css_done = false;

	/**
	 * @return MentalCart_Drawer
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ), 20 );
		add_action( 'wp_footer', array( $this, 'render' ), 5 );
		add_filter( 'woocommerce_add_to_cart_fragments', array( $this, 'fragments' ) );
		add_shortcode( 'mentalcart_icon', array( $this, 'icon_shortcode' ) );
		add_action( 'init', array( $this, 'register_block' ) );
		add_filter( 'wp_nav_menu_items', array( $this, 'menu_item' ), 20, 2 );
		add_action( 'wp_footer', array( $this, 'render_float' ), 6 );
		add_action( 'elementor/widgets/register', array( $this, 'register_elementor' ) );
	}

	/**
	 * The cart icon as an Elementor widget ("MentalCart cart icon"), for
	 * Elementor headers - free Elementor has no cart widget of its own.
	 *
	 * @param object $widgets Elementor's widgets manager.
	 */
	public function register_elementor( $widgets ) {
		if ( ! class_exists( '\\Elementor\\Widget_Base' ) || ! is_object( $widgets ) || ! method_exists( $widgets, 'register' ) ) {
			return;
		}
		require_once MENTALCART_PATH . 'includes/class-mentalcart-elementor-widget.php';
		$widgets->register( new MentalCart_Elementor_Widget() );
	}

	/**
	 * The cart icon as the last item of one theme menu, when the owner picked
	 * a menu location in Side cart > Cart icon. Classic menus only; block
	 * themes use the block instead.
	 *
	 * @param string $items Menu HTML.
	 * @param object $args  wp_nav_menu() arguments.
	 * @return string
	 */
	public function menu_item( $items, $args ) {
		$where = (string) MentalCart_Settings::get( 'icon_menu' );
		if ( '' === $where || ! is_object( $args ) || empty( $args->theme_location ) || $where !== $args->theme_location ) {
			return $items;
		}
		if ( ! MentalCart_Access::can() ) {
			return $items;
		}
		return $items . '<li class="menu-item mcart-menu-item">' . $this->icon_html() . '</li>';
	}

	/**
	 * The floating cart button. Printed on every page with the side cart and
	 * kept hidden; drawer.js shows it when the page has no visible cart icon
	 * (setting "auto"), or always.
	 */
	public function render_float() {
		$mode = (string) MentalCart_Settings::get( 'icon_float' );
		if ( 'off' === $mode || ! MentalCart_Access::on_this_page() || ! WC()->cart ) {
			return;
		}
		$side = 'left' === MentalCart_Settings::get( 'float_side' ) ? 'left' : 'right';
		echo '<div class="mcart-float mcart-float--' . esc_attr( $side ) . '" data-mcart-float="' . esc_attr( $mode ) . '" hidden>'
			. $this->icon_html( 'float' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
			. '</div>';
	}

	/**
	 * The cart icon as a block, for block themes: add it to the header in
	 * the Site Editor. Same button as the shortcode.
	 */
	public function register_block() {
		if ( function_exists( 'register_block_type' ) ) {
			register_block_type( MENTALCART_PATH . 'blocks/cart-icon' );
		}
	}

	/* ------------------------------------------------------------------
	 * Assets
	 * ------------------------------------------------------------------ */

	public function enqueue() {
		if ( ! MentalCart_Access::on_this_page() ) {
			return;
		}

		wp_enqueue_style( 'mentalcart-drawer', MENTALCART_URL . 'assets/css/drawer.css', array(), $this->ver( 'assets/css/drawer.css' ) );

		/*
		 * WooCommerce's cart fragments script keeps the drawer right on pages
		 * a caching plugin served from cache: it asks the server for the real
		 * cart after the page loads. WooCommerce stopped loading it on every
		 * page in 7.8, so ask for it here.
		 */
		wp_enqueue_script( 'wc-cart-fragments' );

		wp_enqueue_script( 'mentalcart-drawer', MENTALCART_URL . 'assets/js/drawer.js', array( 'jquery', 'wc-cart-fragments' ), $this->ver( 'assets/js/drawer.js' ), true );

		wp_localize_script(
			'mentalcart-drawer',
			'mentalcartCfg',
			apply_filters( 'mentalcart_drawer_config', array(
				'build'      => self::build(),
				'openOnAdd'  => (bool) MentalCart_Settings::get( 'open_on_add' ),
				'ajaxSingle' => (bool) MentalCart_Settings::get( 'ajax_single' ),
				'cartUrl'    => wc_get_cart_url(),
				'float'      => (string) MentalCart_Settings::get( 'icon_float' ),
				// wc-ajax, never admin-ajax: WooCommerce's own endpoint is
				// already kept out of page caches and is faster to boot.
				'url'        => array(
					'qty'    => WC_AJAX::get_endpoint( 'mentalcart_qty' ),
					'remove' => WC_AJAX::get_endpoint( 'mentalcart_remove' ),
					'undo'   => WC_AJAX::get_endpoint( 'mentalcart_undo' ),
					'swap'   => WC_AJAX::get_endpoint( 'mentalcart_swap' ),
					'add'    => WC_AJAX::get_endpoint( 'mentalcart_add' ),
					'coupon' => WC_AJAX::get_endpoint( 'mentalcart_coupon' ),
					'frag'   => WC_AJAX::get_endpoint( 'get_refreshed_fragments' ),
				),
				'nonce'      => wp_create_nonce( 'mentalcart' ),
				'i18n'       => array(
					'failed' => __( 'Something went wrong. Please try again.', 'mentalcart' ),
					'undo'   => __( 'Undo', 'mentalcart' ),
					'chTitle' => __( 'Change options', 'mentalcart' ),
					'chSave'  => __( 'Update', 'mentalcart' ),
					'chClose' => __( 'Close', 'mentalcart' ),
					'chOut'   => __( 'Out of stock', 'mentalcart' ),
					'chNone'  => __( 'Not available in this combination.', 'mentalcart' ),
					'chSame'  => __( 'This is what is in your cart.', 'mentalcart' ),
				),
			) )
		);

		self::inline_css( 'mentalcart-drawer', 'drawer' );
		self::icon_css();
	}

	/**
	 * The owner's icon size (desktop, tablet, phone) and line thickness, as
	 * CSS variables on .mcart-icon. The count badge is sized from the same
	 * variable in drawer.css, so it grows and shrinks with the icon.
	 */
	public static function icon_css() {
		if ( self::$icon_css_done ) {
			return;
		}
		self::$icon_css_done = true;

		$strokes = MentalCart_Settings::strokes();
		$stroke  = MentalCart_Settings::get( 'icon_stroke' );
		$stroke  = isset( $strokes[ $stroke ] ) ? $strokes[ $stroke ] : 2;
		$d       = (int) MentalCart_Settings::get( 'icon_size_d' );
		$t       = (int) MentalCart_Settings::get( 'icon_size_t' );
		$m       = (int) MentalCart_Settings::get( 'icon_size_m' );
		$shapes  = MentalCart_Settings::shapes();
		$shape   = MentalCart_Settings::get( 'icon_shape' );
		$radius  = isset( $shapes[ $shape ] ) ? $shapes[ $shape ] : '999px';

		$css = '.mcart-icon{--mcart-is:' . $d . 'px;--mcart-istroke:' . $stroke . ';--mcart-iradius:' . $radius . '}'
			. '@media (max-width:1024px){.mcart-icon{--mcart-is:' . $t . 'px}}'
			. '@media (max-width:767px){.mcart-icon{--mcart-is:' . $m . 'px}}';

		wp_add_inline_style( 'mentalcart-drawer', $css );
	}

	/**
	 * Extra CSS from add-ons, printed after MentalCart's own stylesheet.
	 * MentalCart Pro uses it for the owner's own colour, for example
	 * .mcart{--mc-accent:#ff5a1f}.
	 *
	 * @param string $handle Stylesheet handle.
	 * @param string $where  drawer | checkout | thanks.
	 */
	public static function inline_css( $handle, $where ) {
		$css = (string) apply_filters( 'mentalcart_inline_css', '', $where );
		if ( '' !== trim( $css ) ) {
			wp_add_inline_style( $handle, wp_strip_all_tags( $css ) );
		}
	}

	/**
	 * A place in the drawer where an add-on can add its own markup.
	 * The add-on escapes what it returns.
	 *
	 * @param string $name Place name.
	 * @return string
	 */
	private static function slot( $name ) {
		return (string) apply_filters( 'mentalcart_drawer_' . $name, '', WC()->cart );
	}

	/**
	 * What the drawer's markup was drawn with: the plugin version and the
	 * settings. Stamped on the drawer and printed in the page config.
	 *
	 * WooCommerce keeps cart fragments in the browser's session storage and
	 * reuses them until the CART changes. After a plugin update or a settings
	 * change the cart has not changed, so the browser would keep showing the
	 * old drawer over the fresh one. drawer.js compares the two stamps and
	 * asks for fresh fragments when they differ.
	 *
	 * @return string
	 */
	public static function build() {
		return MENTALCART_VERSION . '-' . substr( md5( wp_json_encode( MentalCart_Settings::all() ) ), 0, 8 );
	}

	/**
	 * Version string that changes whenever the file does, so a browser or
	 * CDN never keeps serving an old copy after an update.
	 *
	 * @param string $rel Path inside the plugin.
	 * @return string
	 */
	private function ver( $rel ) {
		$time = file_exists( MENTALCART_PATH . $rel ) ? filemtime( MENTALCART_PATH . $rel ) : 0;
		return MENTALCART_VERSION . ( $time ? '.' . $time : '' );
	}

	/* ------------------------------------------------------------------
	 * Markup
	 * ------------------------------------------------------------------ */

	public function render() {
		if ( ! MentalCart_Access::on_this_page() || ! WC()->cart ) {
			return;
		}

		$classes = array(
			'mcart',
			'mcart--' . MentalCart_Settings::get( 'style' ),
			'mcart--' . MentalCart_Settings::get( 'side' ),
			'mcart--' . MentalCart_Settings::get( 'accent' ),
		);
		$classes = (array) apply_filters( 'mentalcart_drawer_classes', $classes );
		?>
		<div id="mcart-root" class="<?php echo esc_attr( implode( ' ', array_map( 'sanitize_html_class', $classes ) ) ); ?>" hidden>
			<div class="mcart-backdrop" data-mcart-close></div>
			<div class="mcart-panel" role="dialog" aria-modal="true" aria-labelledby="mcart-title" tabindex="-1">
				<div class="mcart-head">
					<h2 class="mcart-title" id="mcart-title">
						<?php esc_html_e( 'Your cart', 'mentalcart' ); ?>
						<?php echo $this->count_html( 'mcart-head-count' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
					</h2>
					<button type="button" class="mcart-x" data-mcart-close aria-label="<?php esc_attr_e( 'Close cart', 'mentalcart' ); ?>">
						<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg>
					</button>
				</div>
				<?php echo $this->content_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
				<?php
				/*
				 * Under the footer, outside the cart fragment: drawn once with the
				 * page and kept when the cart changes (MentalCart Pro puts the
				 * Apple Pay / Google Pay buttons here, so they are not redrawn
				 * after every tap). The add-on escapes what it returns.
				 */
				echo self::slot( 'after_content' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the add-on.
				?>
				<div class="mcart-live" role="status" aria-live="polite"></div>
			</div>
		</div>
		<?php
	}

	/**
	 * Everything below the header: the lines (or the empty state) and the
	 * footer with totals. One fragment, so the numbers and the lines can
	 * never disagree.
	 *
	 * @return string
	 */
	public function content_html() {
		$cart = WC()->cart;

		$stamp = ' data-build="' . esc_attr( self::build() ) . '"';

		if ( ! $cart || $cart->is_empty() ) {
			return '<div class="mcart-content is-empty"' . $stamp . '>' . $this->empty_html() . '</div>';
		}

		$lines = '';
		foreach ( $cart->get_cart() as $key => $item ) {
			$product = isset( $item['data'] ) ? $item['data'] : null;
			if ( ! $product || ! $product->exists() || $item['quantity'] <= 0 ) {
				continue;
			}
			if ( ! apply_filters( 'woocommerce_cart_item_visible', true, $item, $key ) ) {
				continue;
			}
			$lines .= $this->line_html( $key, $item, $product );
		}

		return '<div class="mcart-content"' . $stamp . '>'
			. '<div class="mcart-body">' . self::slot( 'before_lines' ) . '<ul class="mcart-lines">' . $lines . '</ul>' . self::slot( 'after_lines' ) . '</div>'
			. $this->foot_html()
			. '</div>';
	}

	/**
	 * @return string
	 */
	private function empty_html() {
		$shop = wc_get_page_permalink( 'shop' );
		$shop = $shop ? $shop : home_url( '/' );

		return '<div class="mcart-empty">'
			. '<svg class="mcart-empty-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3 4h2l2.2 10.2h10.2L19.5 7H7"/><circle cx="9" cy="19" r="1.4"/><circle cx="17" cy="19" r="1.4"/></svg>'
			. '<p class="mcart-empty-title">' . esc_html__( 'Your cart is empty', 'mentalcart' ) . '</p>'
			. '<p class="mcart-empty-text">' . esc_html__( 'Add something you like and it will show up here.', 'mentalcart' ) . '</p>'
			. '<a class="mcart-btn mcart-btn--ghost" href="' . esc_url( $shop ) . '" data-mcart-continue>' . esc_html__( 'Start shopping', 'mentalcart' ) . '</a>'
			. '</div>';
	}

	/**
	 * One cart line.
	 *
	 * @param string     $key     Cart item key.
	 * @param array      $item    Cart item.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	private function line_html( $key, $item, $product ) {
		$qty   = (int) $item['quantity'];
		$name  = $product->get_title();
		$link  = $product->is_visible() ? $product->get_permalink( $item ) : '';
		$price = WC()->cart->get_product_subtotal( $product, $qty );
		$was   = '';

		if ( $product->is_on_sale() && '' !== $product->get_regular_price() ) {
			$regular = wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price(), 'qty' => $qty ) );
			$was     = '<del aria-hidden="true">' . wc_price( $regular ) . '</del> ';
		}

		$meta = MentalCart_Settings::get( 'show_variation' ) ? self::meta_text( $item, $product ) : '';

		$max   = $product->get_max_purchase_quantity();
		$fixed = $product->is_sold_individually();

		ob_start();
		?>
		<li class="mcart-line" data-key="<?php echo esc_attr( $key ); ?>">
			<?php if ( MentalCart_Settings::get( 'show_thumbs' ) ) : ?>
				<div class="mcart-thumb">
					<?php
					$img = $product->get_image( 'woocommerce_thumbnail', array( 'class' => 'mcart-img', 'alt' => '' ) );
					echo $link ? '<a href="' . esc_url( $link ) . '" tabindex="-1" aria-hidden="true">' . wp_kses_post( $img ) . '</a>' : wp_kses_post( $img );
					?>
				</div>
			<?php endif; ?>
			<div class="mcart-line-main">
				<div class="mcart-line-top">
					<?php if ( $link ) : ?>
						<a class="mcart-name" href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $name ); ?></a>
					<?php else : ?>
						<span class="mcart-name"><?php echo esc_html( $name ); ?></span>
					<?php endif; ?>
					<span class="mcart-price"><?php echo wp_kses_post( $was . $price ); ?></span>
				</div>
				<?php if ( '' !== $meta ) : ?>
					<p class="mcart-meta"><?php echo esc_html( $meta ); ?></p>
				<?php endif; ?>
				<div class="mcart-line-bottom">
					<?php if ( $fixed ) : ?>
						<span class="mcart-qty-fixed"><?php echo esc_html( sprintf( /* translators: %d: quantity */ __( 'Qty %d', 'mentalcart' ), $qty ) ); ?></span>
					<?php else : ?>
						<div class="mcart-qty" data-max="<?php echo esc_attr( $max > 0 ? $max : 0 ); ?>" data-limit="<?php echo esc_attr( $max > 0 ? self::limit_text( $product, $max ) : '' ); ?>">
							<button type="button" class="mcart-step" data-mcart-step="-1" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product name */ __( 'One less %s', 'mentalcart' ), $name ) ); ?>">
								<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 12h12"/></svg>
							</button>
							<span class="mcart-qty-value" aria-live="polite"><?php echo esc_html( $qty ); ?></span>
							<button type="button" class="mcart-step" data-mcart-step="1" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product name */ __( 'One more %s', 'mentalcart' ), $name ) ); ?>"<?php echo ( $max > 0 && $qty >= $max ) ? ' aria-disabled="true"' : ''; ?>>
								<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 12h12M12 6v12"/></svg>
							</button>
						</div>
					<?php endif; ?>
					<?php echo $this->change_html( $key, $item, $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
					<button type="button" class="mcart-remove" data-mcart-remove
						aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product name */ __( 'Remove %s', 'mentalcart' ), $name ) ); ?>">
						<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 7h16M9 7V5h6v2M7 7l1 12h8l1-12"/></svg>
						<span><?php esc_html_e( 'Remove', 'mentalcart' ); ?></span>
					</button>
				</div>
			</div>
		</li>
		<?php
		return ob_get_clean();
	}

	/**
	 * "Change" on a line with options (size, colour), so a shopper who picked
	 * the wrong one fixes it without leaving the cart.
	 *
	 * The choices travel in the button, so the picker opens at once: each
	 * option (Size, Colour) with its values in the product's own order, and
	 * every variation with its options, picture, price and whether it can be
	 * bought. The swap itself is the mentalcart_swap endpoint.
	 *
	 * Not offered when there is nothing else to choose, or on very large
	 * products (over 60 variations), where the product page is the better
	 * place to choose.
	 *
	 * @param string     $key     Cart item key.
	 * @param array      $item    Cart item.
	 * @param WC_Product $product The line's product.
	 * @return string
	 */
	private function change_html( $key, $item, $product ) {
		if ( ! $product || ! $product->is_type( 'variation' ) ) {
			return '';
		}
		$parent = wc_get_product( $product->get_parent_id() );
		if ( ! $parent || ! $parent->is_type( 'variable' ) ) {
			return '';
		}
		$children = $parent->get_children();
		if ( count( $children ) > 60 ) {
			return '';
		}

		// Options and their values, in the product's own order.
		$attrs = array();
		foreach ( $parent->get_variation_attributes() as $name => $values ) {
			$field  = 'attribute_' . sanitize_title( $name );
			$values = array_values( array_map( 'strval', (array) $values ) );
			$labels = array();
			if ( taxonomy_exists( $name ) ) {
				$ordered = wc_get_product_terms( $parent->get_id(), $name, array( 'fields' => 'all' ) );
				$sorted  = array();
				foreach ( $ordered as $term ) {
					if ( in_array( $term->slug, $values, true ) ) {
						$sorted[]               = $term->slug;
						$labels[ $term->slug ] = $term->name;
					}
				}
				$values = $sorted;
			} else {
				foreach ( $values as $value ) {
					$labels[ $value ] = $value;
				}
			}
			$attrs[] = array(
				'key'    => $field,
				'label'  => wc_attribute_label( $name, $parent ),
				'values' => array_map(
					function ( $value ) use ( $labels ) {
						return array( 'v' => $value, 'l' => isset( $labels[ $value ] ) ? $labels[ $value ] : $value );
					},
					$values
				),
			);
		}
		if ( ! $attrs ) {
			return '';
		}

		$vars = array();
		foreach ( $children as $vid ) {
			$v = wc_get_product( $vid );
			if ( ! $v || ! $v->exists() || 'publish' !== $v->get_status() || ! $v->variation_is_visible() ) {
				continue;
			}
			$img    = $v->get_image_id() ? $v->get_image_id() : $parent->get_image_id();
			$vars[] = array(
				'id'    => (int) $vid,
				'a'     => array_map( 'strval', (array) $v->get_variation_attributes() ),
				'img'   => $img ? (string) wp_get_attachment_image_url( $img, 'woocommerce_thumbnail' ) : '',
				'price' => wp_kses_post( $v->get_price_html() ),
				'ok'    => $v->is_in_stock() && $v->is_purchasable(),
			);
		}
		if ( count( $vars ) < 2 ) {
			return '';
		}

		// What is in the cart now, including values chosen for "any" options.
		$current = array();
		foreach ( $attrs as $attr ) {
			$current[ $attr['key'] ] = isset( $item['variation'][ $attr['key'] ] ) ? (string) $item['variation'][ $attr['key'] ] : '';
		}

		$data = array(
			'key'   => $key,
			'id'    => (int) $product->get_id(),
			'name'  => $parent->get_name(),
			'now'   => $current,
			'attrs' => $attrs,
			'vars'  => $vars,
		);

		return '<button type="button" class="mcart-change" data-mcart-change="' . esc_attr( wp_json_encode( $data ) ) . '"'
			/* translators: %s: product name */
			. ' aria-label="' . esc_attr( sprintf( __( 'Change options for %s', 'mentalcart' ), $parent->get_name() ) ) . '">'
			. '<span>' . esc_html__( 'Change', 'mentalcart' ) . '</span>'
			. '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6"/></svg></button>';
	}

	/**
	 * Why the + stops: the stock, or a purchase limit.
	 *
	 * @param WC_Product $product Product.
	 * @param int        $max     Most that can be bought.
	 * @return string
	 */
	public static function limit_text( $product, $max ) {
		if ( $product->managing_stock() && ! $product->backorders_allowed() ) {
			/* translators: %d: number in stock */
			return sprintf( _n( 'Only %d left in stock.', 'Only %d left in stock.', $max, 'mentalcart' ), $max );
		}
		/* translators: %d: purchase limit */
		return sprintf( _n( 'You can buy up to %d of these.', 'You can buy up to %d of these.', $max, 'mentalcart' ), $max );
	}

	/**
	 * The chosen options and any other line details, as one short line.
	 *
	 * Built here rather than with wc_get_formatted_cart_item_data(): that
	 * leaves out a variation's attributes whenever WooCommerce has put them
	 * into the product name ("Hoodie - S"), and the drawer shows the plain
	 * product name, so the size would vanish altogether.
	 *
	 * @param array      $item    Cart item.
	 * @param WC_Product $product Product.
	 * @return string Plain text.
	 */
	public static function meta_text( $item, $product ) {
		$parts = array();

		if ( $product->is_type( 'variation' ) && ! empty( $item['variation'] ) && is_array( $item['variation'] ) ) {
			foreach ( $item['variation'] as $name => $value ) {
				if ( '' === (string) $value ) {
					continue;
				}
				$taxonomy = wc_sanitize_taxonomy_name( preg_replace( '/^attribute_/', '', (string) $name ) );
				if ( taxonomy_exists( $taxonomy ) ) {
					$term  = get_term_by( 'slug', $value, $taxonomy );
					$value = ( $term && ! is_wp_error( $term ) ) ? $term->name : $value;
				}
				$parts[] = wc_attribute_label( $taxonomy, $product ) . ': ' . $value;
			}
		}

		// Details other plugins add to the line (gift message, engraving).
		foreach ( (array) apply_filters( 'woocommerce_get_item_data', array(), $item ) as $data ) {
			$label = isset( $data['key'] ) ? $data['key'] : ( isset( $data['name'] ) ? $data['name'] : '' );
			$value = isset( $data['display'] ) && '' !== $data['display'] ? $data['display'] : ( isset( $data['value'] ) ? $data['value'] : '' );
			$value = trim( wp_strip_all_tags( (string) $value ) );
			if ( '' !== $value ) {
				$parts[] = ( '' !== (string) $label ? wp_strip_all_tags( (string) $label ) . ': ' : '' ) . $value;
			}
		}

		return implode( ' · ', $parts );
	}

	/**
	 * Totals and the way out.
	 *
	 * @return string
	 */
	private function foot_html() {
		$cart = WC()->cart;
		$rows = '';

		$coupon_box = '';
		if ( wc_coupons_enabled() && MentalCart_Settings::get( 'drawer_coupon' ) ) {
			$coupon_box = '<div class="mcart-coupon">'
				. '<button type="button" class="mcart-coupon-toggle" aria-expanded="false" data-mcart-coupon-toggle>'
				. '<span>' . esc_html__( 'Have a discount code?', 'mentalcart' ) . '</span>'
				. '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M9 6l6 6-6 6"/></svg></button>'
				. '<div class="mcart-coupon-form" hidden>'
				. '<label class="screen-reader-text" for="mcart-coupon-code">' . esc_html__( 'Discount code', 'mentalcart' ) . '</label>'
				. '<input type="text" id="mcart-coupon-code" class="mcart-coupon-input" placeholder="' . esc_attr__( 'Discount code', 'mentalcart' ) . '" autocomplete="off" autocapitalize="characters">'
				. '<button type="button" class="mcart-coupon-apply" data-mcart-coupon-apply>' . esc_html__( 'Apply', 'mentalcart' ) . '</button>'
				. '</div></div>';
		}

		$rows .= '<div class="mcart-row"><span>' . esc_html__( 'Subtotal', 'mentalcart' ) . '</span><span>' . wp_kses_post( $cart->get_cart_subtotal() ) . '</span></div>';

		foreach ( $cart->get_coupons() as $code => $coupon ) {
			$amount = $cart->get_coupon_discount_amount( $code, ! $cart->display_prices_including_tax() );
			$rows  .= '<div class="mcart-row mcart-row--save"><span>'
				. esc_html( sprintf( /* translators: %s: coupon code */ __( 'Discount (%s)', 'mentalcart' ), wc_format_coupon_code( $code ) ) )
				. ' <button type="button" class="mcart-uncoupon" data-mcart-uncoupon="' . esc_attr( $code ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: coupon code */ __( 'Remove discount code %s', 'mentalcart' ), wc_format_coupon_code( $code ) ) ) . '">' . esc_html__( 'Remove', 'mentalcart' ) . '</button>'
				. '</span><span>&minus;' . wp_kses_post( wc_price( $amount ) ) . '</span></div>';
		}

		$note = $cart->needs_shipping()
			? __( 'Shipping and taxes are worked out at checkout.', 'mentalcart' )
			: __( 'Taxes are worked out at checkout.', 'mentalcart' );

		$button = '<a class="mcart-btn mcart-btn--main" href="' . esc_url( wc_get_checkout_url() ) . '">'
			. '<span>' . esc_html__( 'Checkout', 'mentalcart' ) . '</span>'
			. '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg>'
			. '</a>';

		return '<div class="mcart-foot">'
			. $coupon_box
			. $rows
			. '<p class="mcart-note">' . esc_html( $note ) . '</p>'
			. self::slot( 'before_checkout' )
			. apply_filters( 'mentalcart_drawer_checkout_button', $button, $cart )
			. self::slot( 'after_checkout' )
			. '</div>';
	}

	/**
	 * A cart count badge. Every badge on the page has the same class, so one
	 * fragment keeps them all current.
	 *
	 * @param string $extra Extra class.
	 * @return string
	 */
	private function count_html( $extra = '' ) {
		$count = WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
		$class = trim( 'mcart-count ' . $extra . ( $count ? '' : ' is-zero' ) );
		return '<span class="' . esc_attr( $class ) . '" data-count="' . esc_attr( $count ) . '">' . esc_html( $count ) . '</span>';
	}

	/* ------------------------------------------------------------------
	 * Fragments
	 * ------------------------------------------------------------------ */

	/**
	 * Hand WooCommerce our parts of the page to swap after every cart change.
	 *
	 * @param array $fragments Selector => HTML.
	 * @return array
	 */
	public function fragments( $fragments ) {
		if ( ! MentalCart_Access::can() || ! WC()->cart ) {
			return $fragments;
		}

		$fragments['div.mcart-content']       = $this->content_html();
		$fragments['span.mcart-head-count']   = $this->count_html( 'mcart-head-count' );
		$fragments['span.mcart-icon-count']   = $this->count_html( 'mcart-icon-count' );

		return $fragments;
	}

	/* ------------------------------------------------------------------
	 * Cart icon
	 * ------------------------------------------------------------------ */

	/**
	 * [mentalcart_icon] - a cart button for themes without one.
	 *
	 * @return string
	 */
	public function icon_shortcode() {
		return $this->icon_html();
	}

	/**
	 * MentalCart's cart icon: the shortcode, the block, the menu item, the
	 * Elementor widget and the floating button all draw this one button, so
	 * the Side cart > Cart icon settings apply to all of them.
	 *
	 * @param string $where inline | float.
	 * @return string
	 */
	public function icon_html( $where = 'inline' ) {
		if ( ! MentalCart_Access::can() ) {
			// Drawer off for this visitor: a plain link to the cart page.
			return 'float' === $where ? '' : '<a class="mcart-icon mcart-icon--link" href="' . esc_url( wc_get_cart_url() ) . '">' . esc_html__( 'Cart', 'mentalcart' ) . '</a>';
		}

		wp_enqueue_style( 'mentalcart-drawer', MENTALCART_URL . 'assets/css/drawer.css', array(), $this->ver( 'assets/css/drawer.css' ) );
		self::icon_css();

		$classes = array(
			'mcart-icon',
			'mcart-icon--' . MentalCart_Settings::get( 'accent' ),
			// The floating button always has its own round button so it can be
			// seen over the page; the background setting is for header icons.
			'float' === $where ? 'mcart-icon--float' : 'mcart-icon--bg-' . MentalCart_Settings::get( 'icon_bg' ),
		);

		return '<button type="button" class="' . esc_attr( implode( ' ', $classes ) ) . '" data-mcart-open aria-label="' . esc_attr__( 'Open cart', 'mentalcart' ) . '">'
			. '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3 4h2l2.2 10.2h10.2L19.5 7H7"/><circle cx="9" cy="19" r="1.4"/><circle cx="17" cy="19" r="1.4"/></svg>'
			. ( WC()->cart ? $this->count_html( 'mcart-icon-count' ) : '' )
			. '</button>';
	}
}
