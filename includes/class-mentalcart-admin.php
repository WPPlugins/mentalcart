<?php
/**
 * The admin screen: MentalCart, its own admin menu item under Products.
 *
 * In MentalCart's own design, in tabs. A store that never opens it still
 * gets a working side cart; the screen is for choosing a look, trying the
 * checkout privately and switching it on.
 *
 * Each tab saves only its own settings and keeps everything else as it is,
 * so saving one tab can never switch off something on another.
 *
 * @package MentalCart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MentalCart_Admin {

	const SLUG = 'mentalcart';

	/** @var MentalCart_Admin|null */
	private static $instance = null;

	/**
	 * Which settings each tab's form owns, and which are on/off switches.
	 *
	 * @return array
	 */
	private static function tab_keys() {
		/*
		 * MentalCart Pro adds its own setting keys to the tabs here, so they
		 * save together with the tab they appear on.
		 */
		return apply_filters( 'mentalcart_tab_keys', self::own_tab_keys() );
	}

	/**
	 * MentalCart's own settings on each tab.
	 *
	 * @return array Tab => setting keys.
	 */
	private static function own_tab_keys() {
		return array(
			'look'     => array( 'style', 'accent' ),
			'sidecart' => array( 'style', 'accent', 'side', 'open_on_add', 'ajax_single', 'show_thumbs', 'show_variation', 'drawer_coupon', 'icon_size_d', 'icon_size_t', 'icon_size_m', 'icon_stroke', 'icon_bg', 'icon_shape', 'icon_float', 'float_side', 'icon_menu' ),
			'checkout' => array( 'field_company', 'field_address_2', 'field_state', 'field_phone', 'field_notes', 'terms' ),
			'advanced' => array( 'delete_data' ),
		);
	}

	/**
	 * @return MentalCart_Admin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ), 60 );
		add_filter( 'custom_menu_order', array( $this, 'custom_order' ) );
		add_filter( 'menu_order', array( $this, 'menu_order' ), 99 );
		add_action( 'admin_init', array( $this, 'register' ) );
		add_action( 'admin_init', array( $this, 'welcome_redirect' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_post_mentalcart_mode', array( $this, 'mode_action' ) );
		add_action( 'admin_post_mentalcart_conflict', array( $this, 'conflict_choice' ) );
		add_action( 'admin_notices', array( $this, 'conflict_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( MENTALCART_FILE ), array( $this, 'action_links' ) );
		add_filter( 'option_page_capability_' . self::SLUG, array( $this, 'capability' ) );
	}

	/** Store managers can change these settings, not only administrators. */
	public function capability() {
		return 'manage_woocommerce';
	}

	/** Its own item in the admin menu, right under WooCommerce's Products. */
	public function menu() {
		add_menu_page(
			__( 'MentalCart', 'mentalcart' ),
			__( 'MentalCart', 'mentalcart' ),
			'manage_woocommerce',
			self::SLUG,
			array( $this, 'page' ),
			'dashicons-cart',
			56
		);
	}

	/** Lets menu_order() below move MentalCart. */
	public function custom_order( $custom ) {
		return true;
	}

	/**
	 * Put MentalCart straight after Products, wherever WooCommerce and other
	 * plugins have put Products.
	 *
	 * @param array $order Menu slugs in order.
	 * @return array
	 */
	public function menu_order( $order ) {
		if ( ! is_array( $order ) ) {
			return $order;
		}
		$at = array_search( self::SLUG, $order, true );
		if ( false === $at || false === array_search( 'edit.php?post_type=product', $order, true ) ) {
			return $order;
		}
		unset( $order[ $at ] );
		$order = array_values( $order );
		/*
		 * The LAST Products: WooCommerce's own menu_order() leaves Products in
		 * the list twice (where it was, and again after WooCommerce), and
		 * WordPress sorts by the last one.
		 */
		$all      = array_keys( $order, 'edit.php?post_type=product', true );
		$products = end( $all );
		array_splice( $order, $products + 1, 0, array( self::SLUG ) );
		return $order;
	}

	public function register() {
		register_setting(
			self::SLUG,
			MentalCart_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
			)
		);
	}

	/**
	 * Save one tab's settings on top of everything already saved.
	 *
	 * Without a tab marker (a save from code, not from this screen) the
	 * values are taken as they come.
	 *
	 * @param mixed $in Submitted values.
	 * @return array
	 */
	public function sanitize( $in ) {
		$in   = is_array( $in ) ? $in : array();
		$tab  = isset( $in['_tab'] ) ? sanitize_key( $in['_tab'] ) : '';
		$keys = self::tab_keys();

		if ( '' === $tab || ! isset( $keys[ $tab ] ) ) {
			unset( $in['_tab'] );
			return MentalCart_Settings::sanitize( $in );
		}

		$next     = MentalCart_Settings::all();
		$defaults = MentalCart_Settings::defaults();

		foreach ( $keys[ $tab ] as $key ) {
			if ( is_int( $defaults[ $key ] ) ) {
				// A switch that is off is simply missing from the form.
				$next[ $key ] = empty( $in[ $key ] ) ? 0 : 1;
			} elseif ( isset( $in[ $key ] ) ) {
				$next[ $key ] = $in[ $key ];
			}
		}

		// Saving the Side cart tab is picking the look (the Overview step).
		if ( 'sidecart' === $tab ) {
			MentalCart_Progress::mark( 'look' );
		}

		return MentalCart_Settings::sanitize( $next );
	}

	/**
	 * @param array $links Plugin row links.
	 * @return array
	 */
	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( $this->url() ) . '">' . esc_html__( 'Settings', 'mentalcart' ) . '</a>' );
		return $links;
	}

	/**
	 * @param array $args Extra query args.
	 * @return string
	 */
	private function url( $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::SLUG ), $args ), admin_url( 'admin.php' ) );
	}

	/** Straight after activation, show the welcome screen once. */
	public function welcome_redirect() {
		if ( ! get_transient( 'mentalcart_welcome' ) ) {
			return;
		}
		delete_transient( 'mentalcart_welcome' );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check of WordPress's own flag.
		if ( wp_doing_ajax() || is_network_admin() || isset( $_GET['activate-multi'] ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		wp_safe_redirect( $this->url( array( 'welcome' => 1 ) ) );
		exit;
	}

	/**
	 * @param string $hook Admin page hook.
	 */
	public function assets( $hook ) {
		if ( false === strpos( (string) $hook, self::SLUG ) ) {
			return;
		}
		$ver = function ( $rel ) {
			$time = file_exists( MENTALCART_PATH . $rel ) ? filemtime( MENTALCART_PATH . $rel ) : 0;
			return MENTALCART_VERSION . ( $time ? '.' . $time : '' );
		};
		wp_enqueue_style( 'mentalcart-drawer', MENTALCART_URL . 'assets/css/drawer.css', array(), $ver( 'assets/css/drawer.css' ) );
		wp_enqueue_style( 'mentalcart-admin', MENTALCART_URL . 'assets/css/admin.css', array( 'mentalcart-drawer' ), $ver( 'assets/css/admin.css' ) );
		wp_enqueue_script( 'mentalcart-admin', MENTALCART_URL . 'assets/js/admin.js', array(), $ver( 'assets/js/admin.js' ), true );
		wp_localize_script(
			'mentalcart-admin',
			'mentalcartAdmin',
			array(
				'copied'  => __( 'Copied', 'mentalcart' ),
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'mailKey' => wp_create_nonce( 'mentalcart_test_email' ),
				'sending' => __( 'Sending...', 'mentalcart' ),
				'failed'  => __( 'That did not work. Please try again.', 'mentalcart' ),
			)
		);
	}

	/* ------------------------------------------------------------------
	 * Actions
	 * ------------------------------------------------------------------ */

	/** One-click switches: side cart and checkout off / preview / live. */
	public function mode_action() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'mentalcart' ) );
		}
		check_admin_referer( 'mentalcart_mode' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked above.
		$what = isset( $_POST['what'] ) ? sanitize_key( wp_unslash( $_POST['what'] ) ) : '';
		$mode = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : '';
		$tab  = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : 'overview';
		// phpcs:enable

		$keys = array(
			'drawer'   => 'drawer_mode',
			'checkout' => 'checkout_mode',
			'emails'   => 'emails_mode',
			'cart'     => 'skip_cart',
			'thanks'   => 'thanks_page',
		);
		if ( ! isset( $keys[ $what ] ) ) {
			wp_safe_redirect( $this->url( array( 'tab' => $tab ) ) );
			exit;
		}
		$key = $keys[ $what ];

		// The checkout only goes on once the red checks are fixed.
		if ( 'checkout' === $what && 'off' !== $mode && 'off' === MentalCart_Settings::get( 'checkout_mode' ) && $this->checkout_blocked() ) {
			wp_safe_redirect( $this->url( array( 'tab' => $tab, 'done' => 'checkout-blocked' ) ) );
			exit;
		}

		if ( 'cart' === $what ) {
			$mode = 'keep' === $mode ? 'keep' : 'skip';
			MentalCart_Settings::update( array( $key => 'skip' === $mode ? 1 : 0 ) );
		} elseif ( 'thanks' === $what ) {
			$mode = 'off' === $mode ? 'off' : 'on';
			MentalCart_Settings::update( array( $key => 'on' === $mode ? 1 : 0 ) );
		} else {
			MentalCart_Settings::update( array( $key => $mode ) );
			$mode = MentalCart_Settings::get( $key );
		}

		wp_safe_redirect( $this->url( array( 'tab' => $tab, 'done' => $what . '-' . $mode ) ) );
		exit;
	}

	/** The owner chose MentalCart over another side cart. */
	public function conflict_choice() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'mentalcart' ) );
		}
		check_admin_referer( 'mentalcart_conflict' );

		MentalCart_Settings::update( array( 'conflict_ok' => implode( ',', array_keys( MentalCart_Conflicts::active() ) ) ) );

		wp_safe_redirect( $this->url( array( 'done' => 'conflict' ) ) );
		exit;
	}

	public function conflict_notice() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && false !== strpos( (string) $screen->id, self::SLUG ) ) {
			return; // The MentalCart screen shows its own, fuller box.
		}
		$found = MentalCart_Conflicts::blocking();
		if ( ! $found ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>'
			. esc_html( sprintf( /* translators: %s: plugin name(s) */ __( 'MentalCart found another side cart (%s) and is leaving it in charge for now.', 'mentalcart' ), implode( ', ', $found ) ) )
			. ' <a href="' . esc_url( $this->url() ) . '">' . esc_html__( 'Choose which one to use', 'mentalcart' ) . '</a></p></div>';
	}

	/* ------------------------------------------------------------------
	 * Small pieces
	 * ------------------------------------------------------------------ */

	/**
	 * A one-click mode button (its own small form).
	 *
	 * @param string $what  drawer|checkout.
	 * @param string $mode  Mode to set.
	 * @param string $label Button text.
	 * @param string $kind  primary|ghost|link.
	 * @param string $tab   Tab to come back to.
	 */
	private function mode_button( $what, $mode, $label, $kind = 'primary', $tab = 'overview' ) {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mca-inline">
			<input type="hidden" name="action" value="mentalcart_mode">
			<input type="hidden" name="what" value="<?php echo esc_attr( $what ); ?>">
			<input type="hidden" name="mode" value="<?php echo esc_attr( $mode ); ?>">
			<input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>">
			<?php wp_nonce_field( 'mentalcart_mode' ); ?>
			<button type="submit" class="mca-btn mca-btn--<?php echo esc_attr( $kind ); ?>"><?php echo esc_html( $label ); ?></button>
		</form>
		<?php
	}

	/**
	 * A status pill.
	 *
	 * @param string $mode off|preview|live.
	 * @return string HTML.
	 */
	private function pill( $mode ) {
		$labels = array(
			'live'    => __( 'Live', 'mentalcart' ),
			'preview' => __( 'Preview', 'mentalcart' ),
			'off'     => __( 'Off', 'mentalcart' ),
		);
		$mode = isset( $labels[ $mode ] ) ? $mode : 'off';
		return '<span class="mca-pill mca-pill--' . esc_attr( $mode ) . '">' . esc_html( $labels[ $mode ] ) . '</span>';
	}

	/**
	 * An on/off switch row.
	 *
	 * @param string $key   Setting.
	 * @param string $label Label.
	 * @param string $help  Help text.
	 * @param string $prev  What the live preview should react to (optional).
	 */
	private function switch_row( $key, $label, $help, $prev = '' ) {
		$name = MentalCart_Settings::OPTION . '[' . $key . ']';
		$id   = 'mca-' . $key;
		?>
		<div class="mca-row">
			<div class="mca-row-text">
				<label for="<?php echo esc_attr( $id ); ?>" class="mca-row-label"><?php echo esc_html( $label ); ?></label>
				<p class="mca-row-help"><?php echo esc_html( $help ); ?></p>
			</div>
			<span class="mca-switch">
				<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( (int) MentalCart_Settings::get( $key ), 1 ); ?><?php echo $prev ? ' data-prev="' . esc_attr( $prev ) . '"' : ''; ?>>
				<span aria-hidden="true"></span>
			</span>
		</div>
		<?php
	}

	/**
	 * Segmented radio choice.
	 *
	 * @param string $key     Setting.
	 * @param array  $choices Value => label.
	 * @param string $prev    Preview hook (optional).
	 */
	private function segmented( $key, $choices, $prev = '' ) {
		$name    = MentalCart_Settings::OPTION . '[' . $key . ']';
		$current = MentalCart_Settings::get( $key );
		echo '<div class="mca-seg" role="radiogroup">';
		foreach ( $choices as $value => $label ) {
			echo '<label class="mca-seg-item"><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . checked( $current, $value, false ) . ( $prev ? ' data-prev="' . esc_attr( $prev ) . '"' : '' ) . '><span>' . esc_html( $label ) . '</span></label>';
		}
		echo '</div>';
	}

	/* ------------------------------------------------------------------
	 * MentalCart Pro tab
	 *
	 * MentalCart Pro is a separate plugin, sold on mentalcart.com and never
	 * part of this one. Nothing in this plugin is locked or limited, and no
	 * Pro feature code ships here. Without Pro the tab says in a few lines
	 * what Pro adds, with a link. With Pro installed and on, the tab lays out
	 * Pro's own settings, which Pro registers and draws through the hooks
	 * below. One line on the Side cart and Overview pages points to the tab;
	 * there are no other mentions.
	 *
	 * With Pro installed, MentalCart Pro may also draw this tab itself
	 * (mentalcart_admin_pro_tab).
	 * ------------------------------------------------------------------ */

	/** MentalCart Pro's page on mentalcart.com. */
	private function pro_url( $where = 'tab' ) {
		return apply_filters( 'mentalcart_pro_url', 'https://mentalcart.com/pro/', $where );
	}

	/**
	 * One line pointing to the Pro features tab, next to the free setting it
	 * builds on.
	 *
	 * @param string $text What Pro adds here.
	 */
	private function pro_hint( $text ) {
		if ( MentalCart_Progress::pro_active() || has_action( 'mentalcart_admin_pro_tab' ) ) {
			return;
		}
		echo '<p class="mca-pro-hint"><span class="mca-pro-tag">Pro</span> ' . esc_html( $text ) . ' <a href="' . esc_url( $this->url( array( 'tab' => 'pro' ) ) ) . '">' . esc_html__( 'About MentalCart Pro', 'mentalcart' ) . ' <span aria-hidden="true">&rarr;</span></a></p>';
	}

	/**
	 * One MentalCart Pro setting row, drawn only while MentalCart Pro is
	 * installed and on: the switch is Pro's own setting (pro_<id>) and Pro
	 * draws the rest of its settings under it (mentalcart_pro_settings_<id>).
	 * Features the installed Pro version does not have are not shown.
	 *
	 * @param string $id    Feature.
	 * @param string $title Name.
	 * @param string $text  One line on what it does.
	 * @param string $wheel Colour wheel markup for the colour rows (trusted markup from this file).
	 */
	private function pro_row( $id, $title, $text, $wheel = '' ) {
		if ( ! MentalCart_Progress::pro_active() || ! in_array( $id, (array) apply_filters( 'mentalcart_pro_features', array() ), true ) ) {
			return;
		}
		$sid = 'mca-pro-' . $id;
		$on  = (int) MentalCart_Settings::get( 'pro_' . $id );
		?>
		<div class="mca-prow" data-pro-row="<?php echo esc_attr( $id ); ?>">
			<div class="mca-prow-head">
				<div class="mca-prow-text">
					<label for="<?php echo esc_attr( $sid ); ?>" class="mca-row-label"><?php echo esc_html( $title ); ?></label>
					<p class="mca-row-help"><?php echo esc_html( $text ); ?></p>
				</div>
				<span class="mca-switch">
					<input type="hidden" name="<?php echo esc_attr( MentalCart_Settings::OPTION . '[pro_' . $id . ']' ); ?>" value="0">
					<input type="checkbox" id="<?php echo esc_attr( $sid ); ?>" data-pro-feature="<?php echo esc_attr( $id ); ?>" aria-controls="<?php echo esc_attr( $sid ); ?>-body" name="<?php echo esc_attr( MentalCart_Settings::OPTION . '[pro_' . $id . ']' ); ?>" value="1"<?php checked( $on ); ?>>
					<span aria-hidden="true"></span>
				</span>
			</div>
			<div class="mca-prow-body" id="<?php echo esc_attr( $sid ); ?>-body"<?php echo $on ? '' : ' hidden'; ?>>
				<div class="mca-prow-mock is-live">
					<?php
					echo $wheel; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup built in this file.
					do_action( 'mentalcart_pro_settings_' . $id );
					?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * A colour wheel for MentalCart Pro's colour settings: pick a colour and
	 * the preview follows it.
	 *
	 * @param string $which cart | mail.
	 */
	private function mock_wheel( $which ) {
		$match = 'mail' === $which
			? '<button type="button" class="mca-btn mca-btn--ghost mca-btn--small" data-wheel-match>' . esc_html__( 'Match the side cart', 'mentalcart' ) . '</button>'
			: '';
		return '<div class="mca-m-wheel" data-wheel="' . esc_attr( $which ) . '" data-hex="' . esc_attr( (string) apply_filters( 'mentalcart_pro_wheel_colour', '#ff5a1f', $which ) ) . '">'
			. '<div class="mca-m-ring" title="' . esc_attr__( 'Click or drag to pick a colour', 'mentalcart' ) . '"><span class="mca-m-knob" style="left:62%;top:8%"></span></div>'
			. '<div class="mca-m-side">'
			. '<span class="mca-m-label">' . esc_html__( 'Base colour', 'mentalcart' ) . '</span>'
			. '<span class="mca-m-input"><i style="background:#ff5a1f"></i><span class="mca-m-hex">#FF5A1F</span></span>'
			. '<span class="mca-m-swatches"><i class="is-on" data-hex="#ff5a1f" style="background:#ff5a1f"></i><i data-hex="#0a84ff" style="background:#0a84ff"></i><i data-hex="#10b981" style="background:#10b981"></i><i data-hex="#e11d48" style="background:#e11d48"></i><i data-hex="#f59e0b" style="background:#f59e0b"></i></span>'
			. $match
			. '</div></div>';
	}

	/**
	 * The order emails, drawn for the preview in MentalCart's email design,
	 * one tab each. The real emails are built from templates/emails: four
	 * have MentalCart's own layout (intro, progress line, button); the rest
	 * keep WooCommerce's wording (as WooCommerce 11.3 writes it) inside
	 * MentalCart's header, order details and footer.
	 */
	private function mail_preview() {
		$violet = 'violet' === MentalCart_Settings::get( 'accent' );
		$sym    = get_woocommerce_currency_symbol();
		$money  = function ( $n ) use ( $sym ) {
			return $sym . number_format_i18n( $n, 2 );
		};
		$vars = $violet
			? '--mail-accent:#5b3df5;--mail-soft:#f1eeff;--mail-on:#ffffff;--mail-ink:#0e1120'
			: '--mail-accent:#16161a;--mail-soft:#f1f1f4;--mail-on:#ffffff;--mail-ink:#16161a';
		$items = array(
			array( __( 'Everyday Hoodie', 'mentalcart' ), __( 'Size: M · Colour: Black · Qty 1', 'mentalcart' ), 45, '#d9d4cc' ),
			array( __( 'Steel Water Bottle', 'mentalcart' ), __( 'Size: 750 ml · Qty 2', 'mentalcart' ), 56, '#c9d6d2' ),
		);
		$recs = array(
			array( __( 'Gym Towel', 'mentalcart' ), 9, '#e6dfd3' ),
			array( __( 'Shaker', 'mentalcart' ), 15, '#cfd8e6' ),
			array( __( 'Resistance Band', 'mentalcart' ), 12, '#e3d3d8' ),
		);
		$shop  = get_bloginfo( 'name' );
		$who   = 'Sam Taylor';
		$total = 105.99;
		$num   = '1042';
		$help  = sprintf( /* translators: %s: shop email address */ __( 'If you need any help with your order, please contact us at %s.', 'mentalcart' ), get_option( 'woocommerce_email_from_address', get_option( 'admin_email' ) ) );
		$hi    = sprintf( /* translators: %s: customer's first name */ __( 'Hi %s,', 'mentalcart' ), 'Sam' );

		/*
		 * Every email, in the order shoppers meet them, then the shop's copies.
		 * stage: progress line (0 none); btn: MentalCart's button (own layout
		 * only); pro: shows the Pro email extras.
		 */
		$mails = array(
			'processing' => array(
				'tab'   => __( 'Confirmed', 'mentalcart' ),
				'chip'  => __( 'Order confirmed', 'mentalcart' ),
				/* translators: %s: customer's first name */
				'h1'    => sprintf( __( 'Thanks for your order, %s.', 'mentalcart' ), 'Sam' ),
				'p'     => array( __( 'We have it and we are getting it ready. You will get another email as soon as it is on its way.', 'mentalcart' ) ),
				'stage' => 1,
				'btn'   => __( 'View your order', 'mentalcart' ),
				'pro'   => true,
			),
			'on_hold'    => array(
				'tab'   => __( 'On hold', 'mentalcart' ),
				'chip'  => __( 'Order received', 'mentalcart' ),
				/* translators: %s: customer's first name */
				'h1'    => sprintf( __( 'We have your order, %s.', 'mentalcart' ), 'Sam' ),
				'p'     => array( __( 'Thanks for your order. It is on hold until we confirm your payment, and we will let you know as soon as we do.', 'mentalcart' ) ),
				'btn'   => __( 'View your order', 'mentalcart' ),
			),
			'completed'  => array(
				'tab'   => __( 'On its way', 'mentalcart' ),
				'chip'  => __( 'On its way', 'mentalcart' ),
				/* translators: %s: customer's first name */
				'h1'    => sprintf( __( 'Your order is on its way, %s.', 'mentalcart' ), 'Sam' ),
				'p'     => array( __( 'Good news: your order has left us and is on its way to you.', 'mentalcart' ) ),
				'stage' => 2,
				'btn'   => __( 'View your order', 'mentalcart' ),
				'pro'   => true,
			),
			'invoice'    => array(
				'tab'   => __( 'Invoice', 'mentalcart' ),
				'chip'  => __( 'Your order', 'mentalcart' ),
				/* translators: %s: order number */
				'h1'    => sprintf( __( 'Details for order #%s', 'mentalcart' ), $num ),
				/* translators: %s: order date */
				'p'     => array( $hi, sprintf( __( 'Here are the details of your order placed on %s:', 'mentalcart' ), date_i18n( get_option( 'date_format' ) ) ) ),
				/* translators: %s: the "please contact us" sentence */
				'after' => sprintf( __( 'Thanks again! %s', 'mentalcart' ), $help ),
			),
			'note'       => array(
				'tab'   => __( 'Note', 'mentalcart' ),
				'chip'  => __( 'A note about your order', 'mentalcart' ),
				'h1'    => __( 'A note has been added to your order', 'mentalcart' ),
				'p'     => array( $hi, __( 'The following note has been added to your order:', 'mentalcart' ) ),
				'quote' => __( 'Your parcel goes out with the courier tomorrow morning.', 'mentalcart' ),
				'p2'    => __( 'As a reminder, here are your order details:', 'mentalcart' ),
			),
			'refunded'   => array(
				'tab'    => __( 'Refunded', 'mentalcart' ),
				'chip'   => __( 'Refund', 'mentalcart' ),
				/* translators: %s: order number */
				'h1'     => sprintf( __( 'Order refunded: %s', 'mentalcart' ), $num ),
				/* translators: %s: shop name */
				'p'      => array( $hi, sprintf( __( 'Your order from %s has been refunded.', 'mentalcart' ), $shop ), __( 'Here\'s a reminder of what you\'ve ordered:', 'mentalcart' ) ),
				'refund' => true,
				'after'  => $help,
			),
			'failed'     => array(
				'tab'   => __( 'Payment failed', 'mentalcart' ),
				'chip'  => __( 'Payment failed', 'mentalcart' ),
				'h1'    => __( 'Sorry, your order was unsuccessful', 'mentalcart' ),
				'p'     => array( $hi, __( 'Unfortunately, we couldn\'t complete your order due to an issue with your payment method.', 'mentalcart' ), sprintf( /* translators: %s: shop name */ __( 'If you\'d like to continue with your purchase, please return to %s and try a different method of payment.', 'mentalcart' ), $shop ), __( 'Your order details are as follows:', 'mentalcart' ) ),
				'after' => $help,
			),
			'cancelled'  => array(
				'tab'   => __( 'Cancelled', 'mentalcart' ),
				'chip'  => __( 'Order cancelled', 'mentalcart' ),
				/* translators: %s: order number */
				'h1'    => sprintf( __( 'Order cancelled: #%s', 'mentalcart' ), $num ),
				/* translators: %s: order number */
				'p'     => array( sprintf( __( 'We\'re getting in touch to let you know that your order #%s has been cancelled.', 'mentalcart' ), $num ) ),
				'after' => __( 'We hope to see you again soon.', 'mentalcart' ),
			),
			'new_order'  => array(
				'tab'   => __( 'New order', 'mentalcart' ),
				'chip'  => __( 'New order', 'mentalcart' ),
				/* translators: 1: order total, 2: customer name */
				'h1'    => sprintf( __( '%1$s from %2$s', 'mentalcart' ), $money( $total ), $who ),
				/* translators: 1: order number, 2: customer name */
				'p'     => array( sprintf( __( 'Order #%1$s from %2$s is waiting for you.', 'mentalcart' ), $num, $who ) ),
				'btn'   => __( 'Open the order', 'mentalcart' ),
				'shop'  => true,
			),
			'failed_order' => array(
				'tab'   => __( 'Failed order', 'mentalcart' ),
				'chip'  => __( 'Payment failed', 'mentalcart' ),
				/* translators: %s: order number */
				'h1'    => sprintf( __( 'Order failed: #%s', 'mentalcart' ), $num ),
				/* translators: 1: order number, 2: customer name */
				'p'     => array( sprintf( __( 'Unfortunately, the payment for order #%1$s from %2$s has failed. The order was as follows:', 'mentalcart' ), $num, $who ) ),
				'after' => __( 'We hope they\'ll be back soon!', 'mentalcart' ),
				'shop'  => true,
			),
			'cancelled_order' => array(
				'tab'   => __( 'Cancelled order', 'mentalcart' ),
				'chip'  => __( 'Order cancelled', 'mentalcart' ),
				/* translators: %s: order number */
				'h1'    => sprintf( __( 'Order cancelled: #%s', 'mentalcart' ), $num ),
				/* translators: 1: order number, 2: customer name */
				'p'     => array( sprintf( __( 'We\'re getting in touch to let you know that order #%1$s from %2$s has been cancelled.', 'mentalcart' ), $num, $who ) ),
				'after' => __( 'Thanks for reading.', 'mentalcart' ),
				'shop'  => true,
			),
		);
		$steps = array( __( 'Confirmed', 'mentalcart' ), __( 'Shipped', 'mentalcart' ), __( 'Delivered', 'mentalcart' ) );
		$arrow = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15 6l-6 6 6 6"/></svg>';
		?>
		<p class="mca-mail-count"><?php echo esc_html( sprintf( /* translators: %d: number of emails */ __( '%d order emails in MentalCart\'s design', 'mentalcart' ), count( $mails ) ) ); ?></p>
		<div class="mca-mail-nav">
			<button type="button" class="mca-mail-arrow" data-mail-scroll="-1" aria-label="<?php esc_attr_e( 'Previous emails', 'mentalcart' ); ?>" disabled><?php echo $arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG. ?></button>
			<div class="mca-mail-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Emails', 'mentalcart' ); ?>">
				<?php $first = true; ?>
				<?php foreach ( $mails as $key => $m ) : ?>
					<button type="button" role="tab" class="mca-mail-tab" data-mail-tab="<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>"><?php echo esc_html( $m['tab'] ); ?></button>
					<?php $first = false; ?>
				<?php endforeach; ?>
			</div>
			<button type="button" class="mca-mail-arrow mca-mail-arrow--next" data-mail-scroll="1" aria-label="<?php esc_attr_e( 'More emails', 'mentalcart' ); ?>"><?php echo $arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG. ?></button>
		</div>
		<div class="mca-mail-stage">
			<div class="mca-mails" style="<?php echo esc_attr( $vars ); ?>">
				<?php $first = true; ?>
				<?php foreach ( $mails as $key => $m ) : ?>
					<?php
					$is_shop = ! empty( $m['shop'] );
					$stage   = isset( $m['stage'] ) ? (int) $m['stage'] : 0;
					?>
					<div class="mca-mail" data-mail="<?php echo esc_attr( $key ); ?>"<?php echo $first ? '' : ' hidden'; ?> aria-hidden="true">
						<div class="mcm-to">
							<span><?php esc_html_e( 'To', 'mentalcart' ); ?></span>
							<?php if ( $is_shop ) : ?>
								<b><?php esc_html_e( 'You, the shop', 'mentalcart' ); ?></b>
							<?php else : ?>
								<span><b><?php echo esc_html( $who ); ?></b>, <?php esc_html_e( 'the customer', 'mentalcart' ); ?></span>
							<?php endif; ?>
						</div>
						<div class="mcm-top"><b><?php echo esc_html( $shop ); ?></b><span><?php echo esc_html( sprintf( /* translators: %s: order number */ __( 'Order #%s', 'mentalcart' ), $num ) ); ?></span></div>
						<span class="mcm-chip"><?php echo esc_html( $m['chip'] ); ?></span>
						<p class="mcm-h1"><?php echo esc_html( $m['h1'] ); ?></p>
						<?php foreach ( $m['p'] as $para ) : ?>
							<p class="mcm-p"><?php echo esc_html( $para ); ?></p>
						<?php endforeach; ?>
						<?php if ( ! empty( $m['quote'] ) ) : ?>
							<blockquote class="mcm-quote"><?php echo esc_html( $m['quote'] ); ?></blockquote>
							<p class="mcm-p"><?php echo esc_html( $m['p2'] ); ?></p>
						<?php endif; ?>
						<?php if ( $stage ) : ?>
							<div class="mcm-steps">
								<?php foreach ( $steps as $i => $step ) : ?>
									<span class="<?php echo esc_attr( trim( ( $i < $stage ? 'is-done' : '' ) . ( $i + 1 === $stage ? ' is-on' : '' ) ) ); ?>"><i></i><?php echo esc_html( $step ); ?></span>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
						<?php if ( ! empty( $m['btn'] ) ) : ?>
							<span class="mcm-btn"><?php echo esc_html( $m['btn'] ); ?></span>
						<?php endif; ?>

						<?php if ( ! empty( $m['pro'] ) ) : ?>
							<div class="mcm-coupon" data-pro-part="mail_coupon" hidden>
								<span class="mcm-label"><?php esc_html_e( 'A thank-you from us', 'mentalcart' ); ?></span>
								<b class="mcm-code">THANKS-7Q2K</b>
								<span class="mcm-small"><?php esc_html_e( '10% off your next order, for 30 days.', 'mentalcart' ); ?></span>
							</div>
						<?php endif; ?>

						<div class="mcm-head"><span><?php esc_html_e( 'Order summary', 'mentalcart' ); ?></span><span><?php echo esc_html( date_i18n( get_option( 'date_format' ) ) ); ?></span></div>
						<?php foreach ( $items as $it ) : ?>
							<div class="mcm-item"><i style="background:<?php echo esc_attr( $it[3] ); ?>"></i><span><b><?php echo esc_html( $it[0] ); ?></b><small><?php echo esc_html( $it[1] ); ?></small></span><b><?php echo esc_html( $money( $it[2] ) ); ?></b></div>
						<?php endforeach; ?>
						<div class="mcm-row"><span><?php esc_html_e( 'Subtotal', 'mentalcart' ); ?></span><span><?php echo esc_html( $money( 101 ) ); ?></span></div>
						<div class="mcm-row"><span><?php esc_html_e( 'Shipping', 'mentalcart' ); ?></span><span><?php echo esc_html( $money( 4.99 ) ); ?></span></div>
						<?php if ( ! empty( $m['refund'] ) ) : ?>
							<div class="mcm-row mcm-row--refund"><span><?php esc_html_e( 'Refund', 'mentalcart' ); ?></span><span>-<?php echo esc_html( $money( $total ) ); ?></span></div>
						<?php endif; ?>
						<div class="mcm-total"><span><?php esc_html_e( 'Total', 'mentalcart' ); ?></span><span>
							<?php if ( ! empty( $m['refund'] ) ) : ?>
								<del><?php echo esc_html( $money( $total ) ); ?></del> <?php echo esc_html( $money( 0 ) ); ?>
							<?php else : ?>
								<?php echo esc_html( $money( $total ) ); ?>
							<?php endif; ?>
						</span></div>

						<?php if ( $is_shop ) : ?>
							<div class="mcm-head"><span><?php esc_html_e( 'Customer', 'mentalcart' ); ?></span></div>
							<p class="mcm-p mcm-addr"><?php echo esc_html( $who ); ?><br>12 High Street, Northampton, NN1 3EP<br>sam@example.com</p>
						<?php endif; ?>

						<?php if ( ! empty( $m['after'] ) ) : ?>
							<p class="mcm-p mcm-after"><?php echo esc_html( $m['after'] ); ?></p>
						<?php endif; ?>

						<?php if ( ! empty( $m['pro'] ) ) : ?>
							<div class="mcm-recs" data-pro-part="mail_recs" hidden>
								<div class="mcm-head"><span><?php esc_html_e( 'You might also like', 'mentalcart' ); ?></span></div>
								<div class="mcm-recs-row">
									<?php foreach ( $recs as $r ) : ?>
										<span class="mcm-rec"><i style="background:<?php echo esc_attr( $r[2] ); ?>"></i><b><?php echo esc_html( $r[0] ); ?></b><small><?php echo esc_html( $money( $r[1] ) ); ?></small></span>
									<?php endforeach; ?>
								</div>
							</div>
						<?php endif; ?>

						<div class="mcm-foot">
							<?php if ( ! $is_shop ) : ?>
								<?php esc_html_e( 'Questions about your order? Just reply to this email.', 'mentalcart' ); ?><br>
							<?php endif; ?>
							<?php echo esc_html( $shop ); ?>
						</div>
					</div>
					<?php $first = false; ?>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * The MentalCart Pro tab. Without Pro: what MentalCart Pro is, in a few
	 * lines, and a link to mentalcart.com - nothing to switch on here. With
	 * Pro installed and on: Pro's own settings, saved with this form.
	 */
	private function tab_pro() {
		if ( has_action( 'mentalcart_admin_pro_tab' ) ) {
			do_action( 'mentalcart_admin_pro_tab' );
			return;
		}
		if ( ! MentalCart_Progress::pro_active() ) {
			$this->tab_pro_info();
			return;
		}
		?>
		<form method="post" action="options.php" class="mca-pro-form">
			<?php settings_fields( self::SLUG ); ?>
			<input type="hidden" name="<?php echo esc_attr( MentalCart_Settings::OPTION ); ?>[_tab]" value="pro">
			<div class="mca-split mca-split--pro">
				<div class="mca-form">
					<section class="mca-card mca-procard">
						<div class="mca-procard-top">
							<span class="mca-pro-tag mca-pro-tag--lg">Pro</span>
							<h2 class="mca-h2"><?php esc_html_e( 'MentalCart Pro', 'mentalcart' ); ?></h2>
							<p class="mca-muted"><?php echo esc_html( sprintf( /* translators: %s: version */ __( 'MentalCart Pro %s is on. Switch features on, set them up, and save. The previews show them straight away.', 'mentalcart' ), defined( 'MENTALCART_PRO_VERSION' ) ? MENTALCART_PRO_VERSION : '' ) ); ?></p>
						</div>
						<?php do_action( 'mentalcart_admin_pro_card_start', true ); ?>
						<div class="mca-pro-all">
							<div class="mca-row-text">
								<label for="mca-pro-all" class="mca-row-label"><?php esc_html_e( 'All Pro features', 'mentalcart' ); ?></label>
								<p class="mca-row-help"><?php esc_html_e( 'Switch everything on at once, or one by one below.', 'mentalcart' ); ?></p>
							</div>
							<span class="mca-switch mca-switch--lg">
								<input type="checkbox" id="mca-pro-all" data-pro-all>
								<span aria-hidden="true"></span>
							</span>
						</div>

						<h3 class="mca-h3"><?php esc_html_e( 'Side cart and checkout', 'mentalcart' ); ?></h3>
						<?php
						$this->pro_row( 'colours', __( 'Any colour', 'mentalcart' ), __( 'Your brand colour from the wheel, for the side cart, checkout, thank-you page and card fields.', 'mentalcart' ), $this->mock_wheel( 'cart' ) );
						$this->pro_row( 'bump', __( 'Order bump', 'mentalcart' ), __( 'Offer one more product in the side cart, at a small discount, added with one tap.', 'mentalcart' ) );
						$this->pro_row( 'progress', __( 'Free delivery progress', 'mentalcart' ), __( 'The checkout button fills up as the cart gets closer to free delivery, and says how much is left.', 'mentalcart' ) );
						$this->pro_row( 'express', __( 'Express checkout in the side cart', 'mentalcart' ), __( 'Apple Pay and Google Pay right under the checkout button.', 'mentalcart' ) );
						$this->pro_row( 'eas', __( 'EAS for EU and UK tax', 'mentalcart' ), __( 'Shoppers in the EU and UK see import tax and duties on the checkout before they pay.', 'mentalcart' ) );
						do_action( 'mentalcart_admin_pro_card_end' );
						?>
					</section>
				</div>
				<aside class="mca-preview-col" aria-label="<?php esc_attr_e( 'Side cart preview', 'mentalcart' ); ?>">
					<p class="mca-preview-label"><?php esc_html_e( 'Side cart preview', 'mentalcart' ); ?></p>
					<?php $this->drawer_preview(); ?>
				</aside>
			</div>

			<div class="mca-split mca-split--pro">
				<div class="mca-form">
					<section class="mca-card mca-procard">
						<h2 class="mca-h2"><?php esc_html_e( 'Pro features for order emails', 'mentalcart' ); ?></h2>
						<p class="mca-muted"><?php esc_html_e( 'For order emails in MentalCart\'s design (the Order emails main switch on the Overview).', 'mentalcart' ); ?></p>
						<?php
						$this->pro_row( 'mail_colours', __( 'Email colour', 'mentalcart' ), __( 'Your own colour for the button, progress line and labels, picked the same way as for the side cart.', 'mentalcart' ), $this->mock_wheel( 'mail' ) );
						$this->pro_row( 'mail_recs', __( 'Products they may like', 'mentalcart' ), __( 'Up to three products under the order, picked from its cross-sells.', 'mentalcart' ) );
						$this->pro_row( 'mail_coupon', __( 'Thank-you discount', 'mentalcart' ), __( 'A personal code for the next order, made for each customer and shown in the order email.', 'mentalcart' ) );
						?>
					</section>
				</div>
				<aside class="mca-preview-col" aria-label="<?php esc_attr_e( 'Email preview', 'mentalcart' ); ?>">
					<p class="mca-preview-label"><?php esc_html_e( 'Email preview', 'mentalcart' ); ?></p>
					<?php $this->mail_preview(); ?>
				</aside>
			</div>
			<div class="mca-savebar">
				<button type="submit" class="mca-btn mca-btn--primary"><?php esc_html_e( 'Save changes', 'mentalcart' ); ?></button>
			</div>
		</form>
		<?php
	}

	/**
	 * Without MentalCart Pro: what the separate Pro plugin adds, and where it
	 * is. Nothing in the free plugin is held back or switched off.
	 */
	private function tab_pro_info() {
		$items = array(
			array( __( 'Any colour', 'mentalcart' ), __( 'Your brand colour for the side cart, checkout, thank-you page and card fields.', 'mentalcart' ) ),
			array( __( 'Order bump', 'mentalcart' ), __( 'One more product offered in the side cart, at a small discount.', 'mentalcart' ) ),
			array( __( 'Free delivery progress', 'mentalcart' ), __( 'The checkout button fills up as the cart gets closer to free delivery.', 'mentalcart' ) ),
			array( __( 'Apple Pay and Google Pay in the side cart', 'mentalcart' ), __( 'Right under the checkout button, using WooCommerce Stripe.', 'mentalcart' ) ),
			array( __( 'More in your order emails', 'mentalcart' ), __( 'Your own colour, products they may like and a thank-you discount code.', 'mentalcart' ) ),
		);
		?>
		<section class="mca-card mca-procard mca-proinfo">
			<div class="mca-procard-top">
				<span class="mca-pro-tag mca-pro-tag--lg">Pro</span>
				<h2 class="mca-h2"><?php esc_html_e( 'MentalCart Pro', 'mentalcart' ); ?></h2>
				<p class="mca-muted"><?php esc_html_e( 'MentalCart is complete on its own: everything in it works without Pro. MentalCart Pro is a separate plugin, sold on mentalcart.com, that adds these:', 'mentalcart' ); ?></p>
			</div>
			<?php
			/*
			 * A separate MentalCart Pro plugin that is installed but not on yet
			 * can show its own box here.
			 */
			do_action( 'mentalcart_admin_pro_card_start', false );
			?>
			<ul class="mca-prolist">
				<?php foreach ( $items as $item ) : ?>
					<li>
						<span class="mca-prolist-dot" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg></span>
						<span><strong><?php echo esc_html( $item[0] ); ?></strong> <span class="mca-muted"><?php echo esc_html( $item[1] ); ?></span></span>
					</li>
				<?php endforeach; ?>
			</ul>
			<p class="mca-proinfo-link">
				<a class="mca-btn mca-btn--ghost" href="<?php echo esc_url( $this->pro_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'About MentalCart Pro', 'mentalcart' ); ?> <span aria-hidden="true">&rarr;</span><span class="screen-reader-text"> <?php esc_html_e( '(opens mentalcart.com in a new tab)', 'mentalcart' ); ?></span></a>
			</p>
		</section>
		<?php
	}

	/**
	 * Side cart > cart page > checkout > thank you, with the cart page
	 * crossed out while it is skipped.
	 */
	private function flowline() {
		$skip = (int) MentalCart_Settings::get( 'skip_cart' );
		$arr  = '<i aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg></i>';
		echo '<div class="mca-flowline" data-skip="' . esc_attr( $skip ) . '">'
			. '<span class="mca-fl">' . esc_html__( 'Side cart', 'mentalcart' ) . '</span>' . $arr // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG.
			. '<span class="mca-fl mca-fl--cart"><s>' . esc_html__( 'Cart page', 'mentalcart' ) . '</s><em>' . esc_html__( 'Skipped', 'mentalcart' ) . '</em></span><i class="mca-fl-arr2" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg></i>'
			. '<span class="mca-fl">' . esc_html__( 'Checkout', 'mentalcart' ) . '</span>' . $arr // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG.
			. '<span class="mca-fl">' . esc_html__( 'Thank you', 'mentalcart' ) . '</span>'
			. '</div>';
	}

	/**
	 * The colour picker: MentalCart's purple or plain black. Any other
	 * colour is a MentalCart Pro feature.
	 */
	private function colours() {
		$name    = MentalCart_Settings::OPTION . '[accent]';
		$current = MentalCart_Settings::get( 'accent' );
		$colours = array(
			'violet' => __( 'MentalCart purple', 'mentalcart' ),
			'black'  => __( 'Black', 'mentalcart' ),
		);
		echo '<div class="mca-swatches" role="radiogroup" aria-label="' . esc_attr__( 'Colour', 'mentalcart' ) . '">';
		foreach ( $colours as $value => $label ) {
			echo '<label class="mca-swatch mca-swatch--' . esc_attr( $value ) . '">'
				. '<input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . checked( $current, $value, false ) . ' data-prev="accent">'
				. '<span class="mca-swatch-dot" aria-hidden="true"></span>'
				. '<span class="mca-swatch-name">' . esc_html( $label ) . '</span>'
				. '</label>';
		}
		echo '</div>';
	}

	/**
	 * The look picker: two drawer thumbnails.
	 */
	private function looks() {
		$name    = MentalCart_Settings::OPTION . '[style]';
		$current = MentalCart_Settings::get( 'style' );
		$looks   = array(
			'light' => __( 'Light', 'mentalcart' ),
			'dark'  => __( 'Dark', 'mentalcart' ),
		);
		echo '<div class="mca-looks' . ( 'violet' === MentalCart_Settings::get( 'accent' ) ? ' is-violet' : '' ) . '">';
		foreach ( $looks as $value => $label ) {
			?>
			<label class="mca-look mca-look--<?php echo esc_attr( $value ); ?>">
				<input type="radio" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php checked( $current, $value ); ?> data-prev="style">
				<span class="mca-mini" aria-hidden="true">
					<span class="mca-mini-head"><i></i><b></b></span>
					<span class="mca-mini-line"><i></i><span><b></b><b></b></span></span>
					<span class="mca-mini-line"><i></i><span><b></b><b></b></span></span>
					<span class="mca-mini-btn"></span>
				</span>
				<span class="mca-look-name"><?php echo esc_html( $label ); ?></span>
			</label>
			<?php
		}
		echo '</div>';
	}

	/**
	 * A static side cart with sample products, drawn with the real drawer
	 * stylesheet, so the preview is exactly what shoppers will see.
	 */
	private function drawer_preview() {
		$style  = MentalCart_Settings::get( 'style' );
		$side   = MentalCart_Settings::get( 'side' );
		$accent = MentalCart_Settings::get( 'accent' );
		$sym    = get_woocommerce_currency_symbol();
		$thumb = MentalCart_Settings::get( 'show_thumbs' ) ? '' : ' hidden';
		$meta  = MentalCart_Settings::get( 'show_variation' ) ? '' : ' hidden';
		$coupon = MentalCart_Settings::get( 'drawer_coupon' ) && wc_coupons_enabled() ? '' : ' hidden';
		$pro    = MentalCart_Progress::pro_active(); // MentalCart Pro's parts of the preview, only with Pro installed and on.
		$lines = array(
			array( __( 'Everyday Hoodie', 'mentalcart' ), __( 'Size: M · Colour: Black', 'mentalcart' ), '45.00', 1, '#d9d4cc' ),
			array( __( 'Steel Water Bottle', 'mentalcart' ), __( 'Size: 750 ml', 'mentalcart' ), '28.00', 2, '#c9d6d2' ),
		);
		?>
		<div class="mca-preview-stage" data-side="<?php echo esc_attr( $side ); ?>">
			<div id="mcart-root" class="mcart mcart--<?php echo esc_attr( $style ); ?> mcart--<?php echo esc_attr( $side ); ?> mcart--<?php echo esc_attr( $accent ); ?> is-open mca-preview" aria-hidden="true">
				<div class="mcart-panel">
					<div class="mcart-head">
						<h2 class="mcart-title"><?php esc_html_e( 'Your cart', 'mentalcart' ); ?> <span class="mcart-count mcart-head-count">3</span></h2>
						<span class="mcart-x"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></span>
					</div>
					<div class="mcart-content">
						<div class="mcart-body">
							<ul class="mcart-lines">
								<?php foreach ( $lines as $l ) : ?>
									<li class="mcart-line">
										<div class="mcart-thumb"<?php echo esc_attr( $thumb ); ?> style="background:<?php echo esc_attr( $l[4] ); ?>"></div>
										<div class="mcart-line-main">
											<div class="mcart-line-top"><span class="mcart-name"><?php echo esc_html( $l[0] ); ?></span><span class="mcart-price"><?php echo esc_html( $sym . number_format_i18n( (float) $l[2] * $l[3], 2 ) ); ?></span></div>
											<p class="mcart-meta"<?php echo esc_attr( $meta ); ?>><?php echo esc_html( $l[1] ); ?></p>
											<div class="mcart-line-bottom">
												<div class="mcart-qty"><span class="mcart-step"><svg viewBox="0 0 24 24"><path d="M6 12h12"/></svg></span><span class="mcart-qty-value"><?php echo esc_html( $l[3] ); ?></span><span class="mcart-step"><svg viewBox="0 0 24 24"><path d="M6 12h12M12 6v12"/></svg></span></div>
												<span class="mcart-remove"><svg viewBox="0 0 24 24"><path d="M4 7h16M9 7V5h6v2M7 7l1 12h8l1-12"/></svg><span><?php esc_html_e( 'Remove', 'mentalcart' ); ?></span></span>
											</div>
										</div>
									</li>
								<?php endforeach; ?>
							</ul>
							<?php if ( $pro ) : // MentalCart Pro's order bump, shown while its switch is on. ?>
							<div class="mcart-bump" data-pro-part="bump" hidden>
								<div class="mcart-bump-thumb"></div>
								<div class="mcart-bump-main">
									<span class="mcart-bump-title"><?php esc_html_e( 'Add a Gym Towel?', 'mentalcart' ); ?></span>
									<span class="mcart-bump-price"><del><?php echo esc_html( $sym . number_format_i18n( 9, 2 ) ); ?></del> <ins><?php echo esc_html( $sym . number_format_i18n( 8.1, 2 ) ); ?></ins> <span class="mcart-bump-save"><?php esc_html_e( 'Save 10%', 'mentalcart' ); ?></span></span>
								</div>
								<span class="mcart-bump-add">+ <?php esc_html_e( 'Add', 'mentalcart' ); ?></span>
							</div>
							<?php endif; ?>
						</div>
						<div class="mcart-foot">
							<div class="mcart-coupon"<?php echo esc_attr( $coupon ); ?>><span class="mcart-coupon-toggle"><span><?php esc_html_e( 'Have a discount code?', 'mentalcart' ); ?></span><svg viewBox="0 0 24 24"><path d="M9 6l6 6-6 6"/></svg></span></div>
							<div class="mcart-row"><span><?php esc_html_e( 'Subtotal', 'mentalcart' ); ?></span><span><?php echo esc_html( $sym . number_format_i18n( 101, 2 ) ); ?></span></div>
							<p class="mcart-note"><?php esc_html_e( 'Shipping and taxes are worked out at checkout.', 'mentalcart' ); ?></p>
							<span class="mcart-btn mcart-btn--main">
								<?php if ( $pro ) : ?><span class="mcart-btn-fill" data-pro-part="progress" hidden style="width:67%"></span><?php endif; ?>
								<span class="mcart-btn-in">
									<span class="mcart-btn-label"><span><?php esc_html_e( 'Checkout', 'mentalcart' ); ?></span><svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
									<?php if ( $pro ) : ?><small class="mcart-btn-sub" data-pro-part="progress" hidden><?php echo esc_html( sprintf( /* translators: %s: amount */ __( '%s away from free delivery', 'mentalcart' ), $sym . number_format_i18n( 49, 2 ) ) ); ?></small><?php endif; ?>
								</span>
							</span>
							<?php if ( $pro ) : ?>
							<div class="mcart-express" data-pro-part="express" hidden>
								<span class="mcart-express-btn"><svg viewBox="0 0 24 24"><path d="M16.4 12.6c0-2 1.6-2.9 1.7-3-1-1.4-2.4-1.6-2.9-1.6-1.2-.1-2.4.7-3 .7s-1.6-.7-2.6-.7c-1.3 0-2.6.8-3.3 2-1.4 2.4-.4 6 1 8 .7 1 1.4 2 2.5 2 1 0 1.4-.6 2.6-.6s1.5.6 2.6.6c1.1 0 1.8-1 2.4-2 .8-1.1 1.1-2.2 1.1-2.3 0 0-2.1-.8-2.1-3.1zM14.5 6.6c.5-.7.9-1.6.8-2.6-.8 0-1.8.5-2.4 1.2-.5.6-1 1.5-.8 2.5.9.1 1.8-.4 2.4-1.1z"/></svg>Pay</span>
								<span class="mcart-express-btn"><b>G</b>Pay</span>
							</div>
							<?php endif; ?>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------
	 * The page
	 * ------------------------------------------------------------------ */

	public function page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$tabs = array(
			'overview' => __( 'Overview', 'mentalcart' ),
			'sidecart' => __( 'Side cart', 'mentalcart' ),
			'checkout' => __( 'Checkout & thank-you', 'mentalcart' ),
			'advanced' => __( 'Advanced', 'mentalcart' ),
			'pro'      => __( 'MentalCart Pro', 'mentalcart' ),
		);
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only.
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview';
		$tab  = isset( $tabs[ $tab ] ) ? $tab : 'overview';
		$done = isset( $_GET['done'] ) ? sanitize_key( wp_unslash( $_GET['done'] ) ) : '';
		$saved = isset( $_GET['settings-updated'] );
		// phpcs:enable

		$drawer_mode   = MentalCart_Settings::get( 'drawer_mode' );
		$checkout_mode = MentalCart_Settings::get( 'checkout_mode' );
		if ( MentalCart_Conflicts::blocking() && 'off' !== $drawer_mode ) {
			$drawer_mode = 'off';
		}
		?>
		<div class="wrap mca">
			<h1 class="screen-reader-text"><?php esc_html_e( 'MentalCart', 'mentalcart' ); ?></h1>

			<div class="mca-top">
				<div class="mca-brand">
					<svg class="mca-mark" viewBox="0 0 32 32" aria-hidden="true" focusable="false"><rect width="32" height="32" rx="9"/><path d="M8 10h2.4l2 9.2h9.2l1.8-6.4H12"/><circle cx="14" cy="23.2" r="1.6"/><circle cx="20.6" cy="23.2" r="1.6"/></svg>
					<span class="mca-name">MentalCart</span>
					<span class="mca-ver"><?php echo esc_html( MENTALCART_VERSION ); ?></span>
				</div>
				<div class="mca-status">
					<span><?php esc_html_e( 'Side cart', 'mentalcart' ); ?> <?php echo $this->pill( $drawer_mode ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?></span>
					<span><?php esc_html_e( 'Checkout', 'mentalcart' ); ?> <?php echo $this->pill( $checkout_mode ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?></span>
				</div>
			</div>

			<nav class="mca-tabs" aria-label="<?php esc_attr_e( 'MentalCart settings', 'mentalcart' ); ?>">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<a class="mca-tab mca-tab--<?php echo esc_attr( $key ); ?><?php echo $key === $tab ? ' is-on' : ''; ?>" href="<?php echo esc_url( $this->url( array( 'tab' => $key ) ) ); ?>"<?php echo $key === $tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<?php if ( $saved ) : ?>
				<div class="mca-toast" role="status"><?php esc_html_e( 'Saved.', 'mentalcart' ); ?></div>
			<?php endif; ?>
			<?php $this->done_message( $done ); ?>
			<?php $this->conflict_box(); ?>

			<div class="mca-body">
				<?php
				switch ( $tab ) {
					case 'sidecart':
						$this->tab_sidecart();
						break;
					case 'checkout':
						$this->tab_checkout();
						break;
					case 'advanced':
						$this->tab_advanced();
						break;
					case 'pro':
						$this->tab_pro();
						break;
					default:
						$this->tab_overview();
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Confirmation after a one-click switch.
	 *
	 * @param string $done What was done.
	 */
	private function done_message( $done ) {
		$messages = array(
			'checkout-preview' => __( 'Checkout preview is on. Only shop managers see the new checkout. Open it, place a test order, then come back and go live.', 'mentalcart' ),
			'checkout-live'    => __( 'The step checkout is live for everyone.', 'mentalcart' ),
			'checkout-off'     => __( 'The step checkout is off. Your store\'s own checkout is back.', 'mentalcart' ),
			'drawer-live'      => __( 'The side cart is live for everyone.', 'mentalcart' ),
			'drawer-preview'   => __( 'The side cart is in preview: only shop managers see it.', 'mentalcart' ),
			'drawer-off'       => __( 'The side cart is off.', 'mentalcart' ),
			'cart-skip'        => __( 'The cart page is skipped: shoppers go from the side cart straight to the checkout.', 'mentalcart' ),
			'cart-keep'        => __( 'The cart page is back: links to it open your cart page again.', 'mentalcart' ),
			'thanks-on'        => __( 'MentalCart\'s thank-you page is on.', 'mentalcart' ),
			'thanks-off'       => __( 'Your store\'s own thank-you page is back.', 'mentalcart' ),
			'emails-everyone'  => __( 'All order emails now come in MentalCart\'s design.', 'mentalcart' ),
			'emails-admin'     => __( 'Your own copies now come in MentalCart\'s design. Customers keep the current emails.', 'mentalcart' ),
			'emails-off'       => __( 'Order emails keep WooCommerce\'s own design.', 'mentalcart' ),
			'checkout-blocked' => __( 'The step checkout can go on once the red check on the Checkout tab is fixed.', 'mentalcart' ),
			'conflict'         => __( 'MentalCart\'s side cart is now running. Deactivate the other side cart plugin in Plugins so they do not both answer the add to cart button.', 'mentalcart' ),
		);
		if ( isset( $messages[ $done ] ) ) {
			echo '<div class="mca-toast" role="status">' . esc_html( $messages[ $done ] ) . '</div>';
		}
	}

	/** Another side cart is active. */
	private function conflict_box() {
		$found  = MentalCart_Conflicts::blocking();
		$active = MentalCart_Conflicts::active();

		if ( $found ) {
			?>
			<div class="mca-card mca-card--warn">
				<h2 class="mca-h2"><?php esc_html_e( 'Another side cart is active', 'mentalcart' ); ?></h2>
				<p><?php echo esc_html( sprintf( /* translators: %s: plugin name(s) */ __( 'You are using %s. Two side carts on one page fight over the add to cart button, so MentalCart stays off until you choose.', 'mentalcart' ), implode( ', ', $found ) ) ); ?></p>
				<div class="mca-actions">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mca-inline">
						<input type="hidden" name="action" value="mentalcart_conflict">
						<?php wp_nonce_field( 'mentalcart_conflict' ); ?>
						<button type="submit" class="mca-btn mca-btn--primary"><?php esc_html_e( 'Use MentalCart instead', 'mentalcart' ); ?></button>
					</form>
					<a class="mca-btn mca-btn--ghost" href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>"><?php esc_html_e( 'Keep the other one', 'mentalcart' ); ?></a>
				</div>
			</div>
			<?php
		} elseif ( $active ) {
			echo '<div class="mca-card mca-card--warn"><p>' . esc_html( sprintf( /* translators: %s: plugin name(s) */ __( '%s is still active. Deactivate it so only MentalCart answers the add to cart button.', 'mentalcart' ), implode( ', ', $active ) ) ) . '</p></div>';
		}
	}

	/* ---- Overview ---- */

	/** A red check stops the step checkout going on. */
	private function checkout_blocked() {
		foreach ( MentalCart_Status::run() as $c ) {
			if ( 'bad' === $c[0] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * One main switch: a row of buttons, each switching straight away.
	 *
	 * @param string $what     drawer | cart | checkout | thanks | emails.
	 * @param string $current  The value now.
	 * @param array  $choices  Value => label.
	 * @param array  $disabled Values that cannot be chosen now.
	 */
	private function main_switch( $what, $current, $choices, $disabled = array() ) {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mca-seg mca-seg--now">
			<input type="hidden" name="action" value="mentalcart_mode">
			<input type="hidden" name="what" value="<?php echo esc_attr( $what ); ?>">
			<input type="hidden" name="tab" value="overview">
			<?php wp_nonce_field( 'mentalcart_mode' ); ?>
			<?php foreach ( $choices as $value => $label ) : ?>
				<?php $on = (string) $value === (string) $current; ?>
				<button type="submit" name="mode" value="<?php echo esc_attr( $value ); ?>" class="mca-seg-btn<?php echo $on ? ' is-on' : ''; ?>" aria-pressed="<?php echo $on ? 'true' : 'false'; ?>"<?php echo ( ! $on && in_array( $value, $disabled, true ) ) ? ' disabled' : ''; ?>><?php echo esc_html( $label ); ?></button>
			<?php endforeach; ?>
		</form>
		<?php
	}

	/** The main switches, all in one place on the Overview. */
	private function switches() {
		$who      = array(
			'live'    => __( 'Everyone', 'mentalcart' ),
			'preview' => __( 'Shop managers only', 'mentalcart' ),
			'off'     => __( 'Off', 'mentalcart' ),
		);
		$checkout = MentalCart_Settings::get( 'checkout_mode' );
		$blocked  = 'off' === $checkout && $this->checkout_blocked();
		?>
		<section class="mca-card" id="mca-switches">
			<h2 class="mca-h2"><?php esc_html_e( 'Main switches', 'mentalcart' ); ?></h2>
			<p class="mca-muted"><?php esc_html_e( 'Everything that turns MentalCart on or off, in one place. A click changes it straight away.', 'mentalcart' ); ?></p>

			<div class="mca-row mca-row--first">
				<div class="mca-row-text">
					<span class="mca-row-label"><?php esc_html_e( 'Side cart', 'mentalcart' ); ?></span>
					<p class="mca-row-help"><?php esc_html_e( 'Try it as "Shop managers only" before customers see it.', 'mentalcart' ); ?></p>
					<div class="mca-icon-help">
						<p class="mca-row-help"><?php esc_html_e( 'No cart icon in your theme? A floating cart button shows by itself. For one in the header: this shortcode, the "MentalCart cart icon" block or Elementor widget, or Side cart > Cart icon > Add to a menu.', 'mentalcart' ); ?></p>
						<div class="mca-copy">
							<code>[mentalcart_icon]</code>
							<button type="button" class="mca-btn mca-btn--ghost mca-btn--small" data-copy="[mentalcart_icon]"><?php esc_html_e( 'Copy', 'mentalcart' ); ?></button>
						</div>
					</div>
				</div>
				<?php $this->main_switch( 'drawer', MentalCart_Conflicts::blocking() ? 'off' : MentalCart_Settings::get( 'drawer_mode' ), $who ); ?>
			</div>

			<div class="mca-row">
				<div class="mca-row-text">
					<span class="mca-row-label"><?php esc_html_e( 'Cart page', 'mentalcart' ); ?></span>
					<p class="mca-row-help"><?php esc_html_e( 'Links to the cart page open the side cart instead.', 'mentalcart' ); ?></p>
					<?php $this->flowline(); ?>
				</div>
				<?php $this->main_switch( 'cart', MentalCart_Settings::get( 'skip_cart' ) ? 'skip' : 'keep', array( 'skip' => __( 'Skipped', 'mentalcart' ), 'keep' => __( 'Kept', 'mentalcart' ) ) ); ?>
			</div>

			<div class="mca-row">
				<div class="mca-row-text">
					<span class="mca-row-label"><?php esc_html_e( 'Step checkout', 'mentalcart' ); ?></span>
					<?php if ( $blocked ) : ?>
						<p class="mca-row-help mca-row-help--bad"><?php esc_html_e( 'A check needs fixing before it can go on.', 'mentalcart' ); ?> <a href="<?php echo esc_url( $this->url( array( 'tab' => 'checkout' ) ) ); ?>"><?php esc_html_e( 'See the checks', 'mentalcart' ); ?></a></p>
					<?php else : ?>
						<p class="mca-row-help"><?php esc_html_e( 'Try it as "Shop managers only" and place a test order first.', 'mentalcart' ); ?></p>
					<?php endif; ?>
				</div>
				<?php $this->main_switch( 'checkout', $checkout, $who, $blocked ? array( 'live', 'preview' ) : array() ); ?>
			</div>

			<div class="mca-row">
				<div class="mca-row-text">
					<span class="mca-row-label"><?php esc_html_e( 'Thank-you page', 'mentalcart' ); ?></span>
					<p class="mca-row-help"><?php esc_html_e( 'The order confirmation after paying, in the same design.', 'mentalcart' ); ?></p>
				</div>
				<?php $this->main_switch( 'thanks', MentalCart_Settings::get( 'thanks_page' ) ? 'on' : 'off', array( 'on' => __( 'On', 'mentalcart' ), 'off' => __( 'Off', 'mentalcart' ) ) ); ?>
			</div>

			<div class="mca-row">
				<div class="mca-row-text">
					<span class="mca-row-label"><?php esc_html_e( 'Order emails', 'mentalcart' ); ?></span>
					<p class="mca-row-help"><?php esc_html_e( 'WooCommerce\'s emails in MentalCart\'s design. "Only my copies" changes just the ones sent to you.', 'mentalcart' ); ?></p>
					<?php if ( MentalCart_Emails::block_editor_on() ) : ?>
						<p class="mca-note"><?php esc_html_e( 'WooCommerce\'s new email editor is on. Emails made in that editor keep their own design.', 'mentalcart' ); ?></p>
					<?php endif; ?>
					<div class="mca-icon-help">
						<p class="mca-row-help">
							<?php
							/* translators: %s: email address */
							echo esc_html( sprintf( __( 'Send yourself a test, from your latest order, to %s:', 'mentalcart' ), wp_get_current_user()->user_email ) );
							?>
						</p>
						<div class="mca-test">
							<select class="mca-select" data-mca-test-email aria-label="<?php esc_attr_e( 'Email to send', 'mentalcart' ); ?>">
								<?php foreach ( MentalCart_Emails::testable() as $mentalcart_id => $mentalcart_label ) : ?>
									<option value="<?php echo esc_attr( $mentalcart_id ); ?>"><?php echo esc_html( $mentalcart_label ); ?></option>
								<?php endforeach; ?>
							</select>
							<button type="button" class="mca-btn mca-btn--ghost mca-btn--small" data-mca-test-send><?php esc_html_e( 'Send test', 'mentalcart' ); ?></button>
						</div>
						<p class="mca-test-out" role="status" aria-live="polite"></p>
						<?php $this->pro_hint( __( 'Your own colour, products they may like and a thank-you discount.', 'mentalcart' ) ); ?>
					</div>
				</div>
				<?php $this->main_switch( 'emails', MentalCart_Settings::get( 'emails_mode' ), array( 'everyone' => __( 'Everyone', 'mentalcart' ), 'admin' => __( 'Only my copies', 'mentalcart' ), 'off' => __( 'Off', 'mentalcart' ) ) ); ?>
			</div>
		</section>
		<?php
	}

	/**
	 * The getting-started steps, each worked out from what has really
	 * happened on the store (MentalCart_Progress), not from a guess. Every
	 * step, done or not, links to where it is done.
	 *
	 * @return array Steps: done, title, text, link, opens the shop (new tab).
	 */
	private function steps() {
		$drawer   = MentalCart_Conflicts::blocking() ? 'off' : MentalCart_Settings::get( 'drawer_mode' );
		$checkout = MentalCart_Settings::get( 'checkout_mode' );
		$shop     = wc_get_page_permalink( 'shop' );
		$shop     = $shop ? $shop : home_url( '/' );
		$tab      = function ( $tab, $anchor = '' ) {
			return $this->url( array( 'tab' => $tab ) ) . ( $anchor ? '#' . $anchor : '' );
		};
		$when     = function ( $time ) {
			return date_i18n( get_option( 'date_format' ), (int) $time );
		};

		// 1. The side cart is on and a product has gone into it.
		$first_add = MentalCart_Progress::get( 'first_add' );
		if ( 'off' === $drawer ) {
			$one = array( false, __( 'Switch the side cart on', 'mentalcart' ), __( 'It is off at the moment.', 'mentalcart' ), $tab( 'overview', 'mca-switches' ), false );
		} elseif ( $first_add ) {
			$one = array( true, __( 'Side cart is on', 'mentalcart' ), sprintf( /* translators: %s: date */ __( 'First product added on %s.', 'mentalcart' ), $when( $first_add ) ), $shop, true );
		} else {
			$one = array( false, __( 'Add a product to the cart', 'mentalcart' ), __( 'Add a product on your shop and the side cart slides in. Your theme\'s cart icon opens it too.', 'mentalcart' ), $shop, true );
		}

		// 2. A look picked: the Side cart tab saved, or a look other than the default.
		$looks  = array(
			'violet' => __( 'Purple', 'mentalcart' ),
			'black'  => __( 'Black', 'mentalcart' ),
			'light'  => __( 'light', 'mentalcart' ),
			'dark'   => __( 'dark', 'mentalcart' ),
			'right'  => __( 'from the right', 'mentalcart' ),
			'left'   => __( 'from the left', 'mentalcart' ),
		);
		$accent = MentalCart_Settings::get( 'accent' );
		$style  = MentalCart_Settings::get( 'style' );
		$side   = MentalCart_Settings::get( 'side' );
		$picked = MentalCart_Progress::get( 'look' ) || 'violet' !== $accent || 'light' !== $style || 'right' !== $side;
		$two    = $picked
			? array( true, __( 'Look picked', 'mentalcart' ), sprintf( /* translators: 1: colour, 2: light or dark, 3: from the right or left */ __( '%1$s, %2$s, %3$s.', 'mentalcart' ), $looks[ $accent ] ?? $accent, $looks[ $style ] ?? $style, $looks[ $side ] ?? $side ), $tab( 'sidecart', 'mca-look' ), false )
			: array( false, __( 'Pick a look', 'mentalcart' ), __( 'Purple or black, light or dark, from the right or the left.', 'mentalcart' ), $tab( 'sidecart', 'mca-look' ), false );

		// 3. The step checkout tried privately (or live).
		$three = 'off' !== $checkout
			? array( true, __( 'Step checkout switched on', 'mentalcart' ), 'live' === $checkout ? __( 'Everyone sees it.', 'mentalcart' ) : __( 'Only shop managers see it for now.', 'mentalcart' ), $tab( 'checkout' ), false )
			: array( false, __( 'Try the step checkout privately', 'mentalcart' ), __( 'Switch it to "Shop managers only": only you see it until you go live.', 'mentalcart' ), $tab( 'overview', 'mca-switches' ), false );

		// 4. A real order through MentalCart's checkout.
		$order = MentalCart_Progress::get( 'test_order' );
		if ( is_array( $order ) ) {
			$wc_order = wc_get_order( $order['id'] );
			$four     = array( true, __( 'Test order placed', 'mentalcart' ), sprintf( /* translators: 1: order number, 2: date */ __( 'Order #%1$s on %2$s.', 'mentalcart' ), $order['number'], $when( $order['time'] ) ), $wc_order ? $wc_order->get_edit_order_url() : $tab( 'checkout' ), false );
		} elseif ( 'live' === $checkout ) {
			$four = array( true, __( 'Test order', 'mentalcart' ), __( 'Skipped: the checkout went live first.', 'mentalcart' ), $tab( 'checkout' ), false );
		} elseif ( 'preview' === $checkout ) {
			$four = array( false, __( 'Place a test order', 'mentalcart' ), __( 'Opens your checkout with a product in the cart. Pay as a customer would.', 'mentalcart' ), MentalCart_Checkout::try_url(), true );
		} else {
			$four = array( false, __( 'Place a test order', 'mentalcart' ), __( 'After the step checkout is switched on privately.', 'mentalcart' ), $tab( 'checkout' ), false );
		}

		// 5. Live for everyone.
		$five = 'live' === $checkout
			? array( true, __( 'Live for everyone', 'mentalcart' ), __( 'Your customers get the step checkout and the thank-you page.', 'mentalcart' ), $tab( 'checkout' ), false )
			: array( false, __( 'Go live', 'mentalcart' ), __( 'Switch the step checkout to "Everyone".', 'mentalcart' ), $tab( 'overview', 'mca-switches' ), false );

		return array( $one, $two, $three, $four, $five );
	}

	private function tab_overview() {
		$steps = $this->steps();
		$total = count( $steps );
		$done  = count( array_filter( wp_list_pluck( $steps, 0 ) ) );
		$next  = null;
		foreach ( $steps as $i => $st ) {
			if ( ! $st[0] ) {
				$next = $i;
				break;
			}
		}
		$tick  = '<svg viewBox="0 0 24 24"><path d="M6 12.5l4 4L18 8"/></svg>';
		$this->switches();
		?>
		<section class="mca-card mca-hello">
			<div class="mca-hello-top">
				<div>
					<?php if ( null === $next ) : ?>
						<h2 class="mca-h1"><?php esc_html_e( 'Your shop flow is live', 'mentalcart' ); ?></h2>
						<p class="mca-lead"><?php esc_html_e( 'From add to cart to thank you, your shop now looks like one product.', 'mentalcart' ); ?></p>
					<?php else : ?>
						<h2 class="mca-h1"><?php esc_html_e( 'Welcome to MentalCart', 'mentalcart' ); ?></h2>
						<p class="mca-lead"><?php esc_html_e( 'A few short steps and your whole shop flow, from add to cart to thank you, looks like one product. Each step ticks itself off when you have really done it. Click a step to go where it is done.', 'mentalcart' ); ?></p>
					<?php endif; ?>
				</div>
				<div class="mca-progress" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: 1: steps done, 2: all steps */ __( '%1$d of %2$d steps done', 'mentalcart' ), $done, $total ) ); ?>">
					<span class="mca-progress-bar"><i style="width:<?php echo esc_attr( round( 100 * $done / $total ) ); ?>%"></i></span>
					<span class="mca-progress-text"><?php echo esc_html( sprintf( /* translators: 1: steps done, 2: all steps */ __( '%1$d of %2$d done', 'mentalcart' ), $done, $total ) ); ?></span>
				</div>
			</div>
			<ol class="mca-steps">
				<?php foreach ( $steps as $i => $st ) : ?>
					<li class="<?php echo esc_attr( $st[0] ? 'is-done' : ( $i === $next ? 'is-now' : '' ) ); ?>">
						<a class="mca-step" href="<?php echo esc_url( $st[3] ); ?>"<?php echo $st[4] ? ' target="_blank" rel="noopener"' : ''; ?>>
							<span class="mca-step-dot" aria-hidden="true"><?php echo $st[0] ? $tick : esc_html( $i + 1 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG. ?></span>
							<span class="mca-step-text">
								<strong><?php echo esc_html( $st[1] ); ?><?php if ( $st[0] ) : ?><span class="screen-reader-text"> <?php esc_html_e( '(done)', 'mentalcart' ); ?></span><?php endif; ?></strong>
								<span class="mca-muted"><?php echo esc_html( $st[2] ); ?></span>
							</span>
							<span class="mca-step-go" aria-hidden="true">
								<?php if ( $st[4] ) : ?>
									<svg viewBox="0 0 24 24"><path d="M14 5h5v5M19 5l-8 8M10 6H6a1 1 0 0 0-1 1v11a1 1 0 0 0 1 1h11a1 1 0 0 0 1-1v-4"/></svg>
								<?php else : ?>
									<svg viewBox="0 0 24 24"><path d="M9 6l6 6-6 6"/></svg>
								<?php endif; ?>
							</span>
							<?php if ( $st[4] ) : ?>
								<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'mentalcart' ); ?></span>
							<?php endif; ?>
						</a>
					</li>
				<?php endforeach; ?>
			</ol>
		</section>
		<?php
	}

	/* ---- Side cart ---- */

	private function tab_sidecart() {
		?>
		<div class="mca-split">
			<form method="post" action="options.php" class="mca-form">
				<?php settings_fields( self::SLUG ); ?>
				<input type="hidden" name="<?php echo esc_attr( MentalCart_Settings::OPTION ); ?>[_tab]" value="sidecart">

				<section class="mca-card" id="mca-look">
					<h2 class="mca-h2"><?php esc_html_e( 'Look', 'mentalcart' ); ?></h2>
					<p class="mca-muted"><?php esc_html_e( 'One look for the side cart, the checkout and the thank-you page, card fields included.', 'mentalcart' ); ?></p>
					<div class="mca-row mca-row--first">
						<div class="mca-row-text">
							<span class="mca-row-label"><?php esc_html_e( 'Colour', 'mentalcart' ); ?></span>
						</div>
						<?php $this->colours(); ?>
					</div>
					<?php $this->pro_hint( __( 'Any colour you like, from a colour wheel.', 'mentalcart' ) ); ?>
					<?php $this->looks(); ?>
					<div class="mca-row">
						<div class="mca-row-text"><span class="mca-row-label"><?php esc_html_e( 'Slides in from', 'mentalcart' ); ?></span></div>
						<?php $this->segmented( 'side', array( 'right' => __( 'Right', 'mentalcart' ), 'left' => __( 'Left', 'mentalcart' ) ), 'side' ); ?>
					</div>
				</section>

				<?php $this->icon_card(); ?>

				<section class="mca-card">
					<h2 class="mca-h2"><?php esc_html_e( 'Behaviour', 'mentalcart' ); ?></h2>
					<?php
					$this->switch_row( 'open_on_add', __( 'Open on add to cart', 'mentalcart' ), __( 'Slide the cart in as soon as a product is added.', 'mentalcart' ) );
					$this->switch_row( 'ajax_single', __( 'Stay on the product page', 'mentalcart' ), __( 'Add from the product page without reloading it.', 'mentalcart' ) );
					$this->switch_row( 'show_thumbs', __( 'Product images', 'mentalcart' ), __( 'A small image on every line.', 'mentalcart' ), 'thumbs' );
					$this->switch_row( 'show_variation', __( 'Chosen options', 'mentalcart' ), __( 'Size, colour and other choices under the name.', 'mentalcart' ), 'meta' );
					$this->switch_row( 'drawer_coupon', __( 'Discount code field', 'mentalcart' ), __( 'Let shoppers add a code in the side cart.', 'mentalcart' ), 'coupon' );
					?>
				</section>

				<?php
				/*
				 * MentalCart Pro adds its side cart settings cards here, so they
				 * save with this tab.
				 */
				do_action( 'mentalcart_admin_sidecart_cards' );
				?>

				<div class="mca-savebar">
					<button type="submit" class="mca-btn mca-btn--primary"><?php esc_html_e( 'Save changes', 'mentalcart' ); ?></button>
				</div>
			</form>

			<aside class="mca-preview-col" aria-label="<?php esc_attr_e( 'Preview', 'mentalcart' ); ?>">
				<p class="mca-preview-label"><?php esc_html_e( 'Preview', 'mentalcart' ); ?></p>
				<?php $this->drawer_preview(); ?>
			</aside>
		</div>
		<?php
	}

	/**
	 * Side cart > Cart icon: how MentalCart's own icon looks (size per
	 * device, line thickness, background) and where it appears without a
	 * shortcode (floating button, a theme menu). A theme's own cart icon
	 * keeps its look and simply opens the side cart.
	 */
	private function icon_card() {
		$opt     = MentalCart_Settings::OPTION;
		$strokes = MentalCart_Settings::strokes();
		$sizes   = array(
			'icon_size_d' => __( 'Desktop', 'mentalcart' ),
			'icon_size_t' => __( 'Tablet', 'mentalcart' ),
			'icon_size_m' => __( 'Phone', 'mentalcart' ),
		);
		$stroke  = MentalCart_Settings::get( 'icon_stroke' );
		$menus   = function_exists( 'get_registered_nav_menus' ) ? get_registered_nav_menus() : array();
		$menu    = (string) MentalCart_Settings::get( 'icon_menu' );
		?>
		<section class="mca-card" id="mca-icon" data-mca-icon-card data-strokes="<?php echo esc_attr( wp_json_encode( $strokes ) ); ?>" data-shapes="<?php echo esc_attr( wp_json_encode( MentalCart_Settings::shapes() ) ); ?>">
			<h2 class="mca-h2"><?php esc_html_e( 'Cart icon', 'mentalcart' ); ?></h2>
			<p class="mca-muted"><?php esc_html_e( 'Your theme\'s own cart icon keeps its look and opens the side cart. These settings are for MentalCart\'s icon: the floating button, the menu item, the block, the Elementor widget and [mentalcart_icon].', 'mentalcart' ); ?></p>

			<div class="mca-icon-prev" aria-hidden="true">
				<?php foreach ( $sizes as $key => $label ) : ?>
					<div class="mca-icon-prev-item" data-prev-size="<?php echo esc_attr( $key ); ?>">
						<span class="mca-icon-prev-stage">
							<span class="mcart-icon mcart-icon--<?php echo esc_attr( MentalCart_Settings::get( 'accent' ) ); ?> mcart-icon--bg-<?php echo esc_attr( MentalCart_Settings::get( 'icon_bg' ) ); ?>" style="--mcart-iradius:<?php echo esc_attr( MentalCart_Settings::shapes()[ MentalCart_Settings::get( 'icon_shape' ) ] ?? '999px' ); ?>;--mcart-is:<?php echo esc_attr( (int) MentalCart_Settings::get( $key ) ); ?>px;--mcart-istroke:<?php echo esc_attr( isset( $strokes[ $stroke ] ) ? $strokes[ $stroke ] : 2 ); ?>">
								<svg viewBox="0 0 24 24" focusable="false"><path d="M3 4h2l2.2 10.2h10.2L19.5 7H7"/><circle cx="9" cy="19" r="1.4"/><circle cx="17" cy="19" r="1.4"/></svg>
								<span class="mcart-count">2</span>
							</span>
						</span>
						<span class="mca-icon-prev-label"><?php echo esc_html( $label ); ?></span>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="mca-row mca-row--first">
				<div class="mca-row-text">
					<span class="mca-row-label"><?php esc_html_e( 'Size', 'mentalcart' ); ?></span>
					<p class="mca-row-help"><?php esc_html_e( 'In pixels, 14 to 48. The item count grows with it. Tablet is up to 1024 px wide, phone up to 767 px.', 'mentalcart' ); ?></p>
				</div>
				<div class="mca-sizes">
					<?php foreach ( $sizes as $key => $label ) : ?>
						<label class="mca-size">
							<span><?php echo esc_html( $label ); ?></span>
							<span class="mca-size-in">
								<input type="number" class="mca-input" name="<?php echo esc_attr( $opt . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( (int) MentalCart_Settings::get( $key ) ); ?>" min="14" max="48" step="1" data-mca-icon="<?php echo esc_attr( $key ); ?>">
								<em>px</em>
							</span>
						</label>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="mca-row">
				<div class="mca-row-text"><span class="mca-row-label"><?php esc_html_e( 'Line thickness', 'mentalcart' ); ?></span></div>
				<?php
				$this->segmented(
					'icon_stroke',
					array(
						'thin'    => __( 'Thin', 'mentalcart' ),
						'light'   => __( 'Light', 'mentalcart' ),
						'regular' => __( 'Regular', 'mentalcart' ),
						'bold'    => __( 'Bold', 'mentalcart' ),
						'heavy'   => __( 'Heavy', 'mentalcart' ),
					),
					'icon'
				);
				?>
			</div>

			<div class="mca-row">
				<div class="mca-row-text">
					<span class="mca-row-label"><?php esc_html_e( 'Background', 'mentalcart' ); ?></span>
					<p class="mca-row-help"><?php esc_html_e( '"Icon only" has no circle, border or background.', 'mentalcart' ); ?></p>
				</div>
				<?php
				$this->segmented(
					'icon_bg',
					array(
						'none'    => __( 'Icon only', 'mentalcart' ),
						'soft'    => __( 'Soft circle', 'mentalcart' ),
						'outline' => __( 'Outline', 'mentalcart' ),
						'solid'   => __( 'Solid', 'mentalcart' ),
					),
					'icon'
				);
				?>
			</div>

			<div class="mca-row" data-mca-shape-row>
				<div class="mca-row-text">
					<span class="mca-row-label"><?php esc_html_e( 'Corners', 'mentalcart' ); ?></span>
					<p class="mca-row-help"><?php esc_html_e( 'The shape of the circle, outline or solid background.', 'mentalcart' ); ?></p>
				</div>
				<?php
				$this->segmented(
					'icon_shape',
					array(
						'round'   => __( 'Round', 'mentalcart' ),
						'rounded' => __( 'Rounded', 'mentalcart' ),
						'slight'  => __( 'Slightly rounded', 'mentalcart' ),
						'square'  => __( 'Square', 'mentalcart' ),
					),
					'icon'
				);
				?>
			</div>

			<div class="mca-row">
				<div class="mca-row-text">
					<span class="mca-row-label"><?php esc_html_e( 'Floating button', 'mentalcart' ); ?></span>
					<p class="mca-row-help"><?php esc_html_e( '"Automatic" shows a round cart button in the corner only on pages where shoppers can\'t see a cart icon, for example a header without one, or on phones when the theme hides it.', 'mentalcart' ); ?></p>
				</div>
				<div class="mca-stack">
					<?php $this->segmented( 'icon_float', array( 'auto' => __( 'Automatic', 'mentalcart' ), 'always' => __( 'Always', 'mentalcart' ), 'off' => __( 'Off', 'mentalcart' ) ) ); ?>
					<?php $this->segmented( 'float_side', array( 'right' => __( 'Bottom right', 'mentalcart' ), 'left' => __( 'Bottom left', 'mentalcart' ) ) ); ?>
				</div>
			</div>

			<div class="mca-row">
				<div class="mca-row-text">
					<label class="mca-row-label" for="mca-icon_menu"><?php esc_html_e( 'Add to a menu', 'mentalcart' ); ?></label>
					<p class="mca-row-help"><?php esc_html_e( 'Puts the icon at the end of a theme menu. For block themes use the "MentalCart cart icon" block, for Elementor the "MentalCart cart icon" widget.', 'mentalcart' ); ?></p>
				</div>
				<select class="mca-select" id="mca-icon_menu" name="<?php echo esc_attr( $opt . '[icon_menu]' ); ?>">
					<option value=""><?php esc_html_e( 'Don\'t add', 'mentalcart' ); ?></option>
					<?php foreach ( $menus as $location => $label ) : ?>
						<option value="<?php echo esc_attr( $location ); ?>" <?php selected( $menu, $location ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
					<?php if ( '' !== $menu && ! isset( $menus[ $menu ] ) ) : ?>
						<option value="<?php echo esc_attr( $menu ); ?>" selected><?php echo esc_html( $menu ); ?></option>
					<?php endif; ?>
				</select>
			</div>
		</section>
		<?php
	}

	/* ---- Checkout & thank-you ---- */

	private function tab_checkout() {
		$mode   = MentalCart_Settings::get( 'checkout_mode' );
		$checks = MentalCart_Status::run();
		$bad    = array_filter(
			$checks,
			function ( $c ) {
				return 'bad' === $c[0];
			}
		);
		?>
		<section class="mca-card">
			<div class="mca-feature-head"><h2 class="mca-h2"><?php esc_html_e( 'Step checkout', 'mentalcart' ); ?></h2><?php echo $this->pill( $mode ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			<p class="mca-muted"><?php esc_html_e( 'Your checkout in three short steps: details, delivery and payment, with the order summary always in view. It uses your checkout page at the same address and works with your payment methods as they are. Switch it off at any time and your own checkout is back at once.', 'mentalcart' ); ?></p>

			<p class="mca-muted">
				<?php esc_html_e( 'Switch it on, off or to shop managers only in the main switches.', 'mentalcart' ); ?>
				<a href="<?php echo esc_url( $this->url( array( 'tab' => 'overview' ) ) . '#mca-switches' ); ?>"><?php esc_html_e( 'Main switches', 'mentalcart' ); ?></a>
			</p>
			<?php if ( 'off' !== $mode ) : ?>
				<div class="mca-actions">
					<a class="mca-btn mca-btn--ghost" href="<?php echo esc_url( MentalCart_Checkout::try_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open the checkout', 'mentalcart' ); ?></a>
				</div>
			<?php endif; ?>
		</section>

		<section class="mca-card">
			<h2 class="mca-h2"><?php esc_html_e( 'Checks', 'mentalcart' ); ?></h2>
			<ul class="mca-checks">
				<?php foreach ( $checks as $c ) : ?>
					<li class="is-<?php echo esc_attr( $c[0] ); ?>">
						<span class="mca-check-dot" aria-hidden="true"></span>
						<span><strong><?php echo esc_html( $c[1] ); ?></strong><span class="mca-muted"><?php echo esc_html( $c[2] ); ?></span></span>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>

		<form method="post" action="options.php" class="mca-form">
			<?php settings_fields( self::SLUG ); ?>
			<input type="hidden" name="<?php echo esc_attr( MentalCart_Settings::OPTION ); ?>[_tab]" value="checkout">

			<section class="mca-card">
				<h2 class="mca-h2"><?php esc_html_e( 'Checkout fields', 'mentalcart' ); ?></h2>
				<p class="mca-muted"><?php esc_html_e( 'Fewer fields, faster checkout. These are always asked: first and last name, country, street address, town or city, postcode and email. Switch on anything else your store needs.', 'mentalcart' ); ?></p>
				<?php
				$this->switch_row( 'field_company', __( 'Company name', 'mentalcart' ), __( 'For stores that sell to businesses.', 'mentalcart' ) );
				$this->switch_row( 'field_address_2', __( 'Second address line', 'mentalcart' ), __( 'Apartment, suite, unit and similar.', 'mentalcart' ) );
				$this->switch_row( 'field_notes', __( 'Order notes', 'mentalcart' ), __( 'A free text box for delivery instructions.', 'mentalcart' ) );
				?>
				<div class="mca-row">
					<div class="mca-row-text">
						<span class="mca-row-label"><?php esc_html_e( 'Phone', 'mentalcart' ); ?></span>
						<p class="mca-row-help"><?php esc_html_e( 'Couriers often need one for delivery.', 'mentalcart' ); ?></p>
					</div>
					<?php $this->segmented( 'field_phone', array( 'required' => __( 'Required', 'mentalcart' ), 'optional' => __( 'Optional', 'mentalcart' ), 'hidden' => __( 'Hidden', 'mentalcart' ) ) ); ?>
				</div>
				<div class="mca-row">
					<div class="mca-row-text">
						<span class="mca-row-label"><?php esc_html_e( 'County / state', 'mentalcart' ); ?></span>
						<p class="mca-row-help"><?php esc_html_e( '"Only where needed" shows it for countries such as the US, Canada and Australia, and hides it for the UK and most of Europe.', 'mentalcart' ); ?></p>
					</div>
					<?php $this->segmented( 'field_state', array( 'auto' => __( 'Only where needed', 'mentalcart' ), 'always' => __( 'Always', 'mentalcart' ) ) ); ?>
				</div>
				<div class="mca-row">
					<div class="mca-row-text">
						<span class="mca-row-label"><?php esc_html_e( 'Terms and conditions', 'mentalcart' ); ?></span>
						<p class="mca-row-help"><?php esc_html_e( 'A short line under the button, or a tick box to tick. Some countries expect the tick box. Needs a terms page set in WooCommerce > Settings > Advanced.', 'mentalcart' ); ?></p>
					</div>
					<?php $this->segmented( 'terms', array( 'note' => __( 'Line under button', 'mentalcart' ), 'checkbox' => __( 'Tick box', 'mentalcart' ) ) ); ?>
				</div>
			</section>

			<div class="mca-savebar">
				<button type="submit" class="mca-btn mca-btn--primary"><?php esc_html_e( 'Save changes', 'mentalcart' ); ?></button>
			</div>
		</form>
		<?php
	}

	/* ---- Advanced ---- */

	private function tab_advanced() {
		global $wp_version;
		$theme = wp_get_theme();
		?>
		<?php do_action( 'mentalcart_admin_advanced_cards' ); ?>

		<section class="mca-card">
			<h2 class="mca-h2"><?php esc_html_e( 'Tested themes', 'mentalcart' ); ?></h2>
			<p class="mca-muted"><?php esc_html_e( 'The side cart, step checkout and thank-you page have been through every step with these themes, child themes included. Other themes usually work too; try the checkout privately first.', 'mentalcart' ); ?></p>
			<ul class="mca-themes">
				<?php
				$mentalcart_current = get_template();
				foreach ( MentalCart_Status::tested_themes() as $mentalcart_slug => $mentalcart_name ) :
					?>
					<li<?php echo $mentalcart_slug === $mentalcart_current ? ' class="is-current"' : ''; ?>>
						<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
						<span><?php echo esc_html( $mentalcart_name ); ?></span>
						<?php if ( $mentalcart_slug === $mentalcart_current ) : ?>
							<span class="mca-pill mca-pill--soft"><?php esc_html_e( 'Your theme', 'mentalcart' ); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
			<?php if ( ! MentalCart_Status::theme_tested() ) : ?>
				<p class="mca-muted mca-themes-note">
					<?php
					/* translators: %s: theme name */
					echo esc_html( sprintf( __( 'Your theme, %s, is not on the list yet.', 'mentalcart' ), $theme->parent() ? $theme->parent()->get( 'Name' ) : $theme->get( 'Name' ) ) );
					?>
				</p>
			<?php endif; ?>
		</section>

		<section class="mca-card">
			<h2 class="mca-h2"><?php esc_html_e( 'For support', 'mentalcart' ); ?></h2>
			<p class="mca-muted"><?php esc_html_e( 'If you ask for help, copying these details saves a round of questions.', 'mentalcart' ); ?></p>
			<?php
			$info = sprintf(
				"MentalCart %s\nWordPress %s\nWooCommerce %s\nPHP %s\nTheme %s %s\nSide cart: %s\nCheckout: %s",
				MENTALCART_VERSION,
				$wp_version,
				defined( 'WC_VERSION' ) ? WC_VERSION : '-',
				PHP_VERSION,
				$theme->get( 'Name' ),
				$theme->get( 'Version' ),
				MentalCart_Settings::get( 'drawer_mode' ),
				MentalCart_Settings::get( 'checkout_mode' )
			);
			?>
			<pre class="mca-info"><?php echo esc_html( $info ); ?></pre>
			<button type="button" class="mca-btn mca-btn--ghost mca-btn--small" data-copy="<?php echo esc_attr( $info ); ?>"><?php esc_html_e( 'Copy details', 'mentalcart' ); ?></button>
		</section>

		<?php // Last on the page: what happens when the plugin is deleted. ?>
		<form method="post" action="options.php" class="mca-form">
			<?php settings_fields( self::SLUG ); ?>
			<input type="hidden" name="<?php echo esc_attr( MentalCart_Settings::OPTION ); ?>[_tab]" value="advanced">
			<section class="mca-card">
				<h2 class="mca-h2"><?php esc_html_e( 'When you remove MentalCart', 'mentalcart' ); ?></h2>
				<?php $this->switch_row( 'delete_data', __( 'Delete settings', 'mentalcart' ), __( 'Remove MentalCart\'s settings when the plugin is deleted. Your products, orders and pages are never touched.', 'mentalcart' ) ); ?>
				<div class="mca-savebar mca-savebar--inline">
					<button type="submit" class="mca-btn mca-btn--primary"><?php esc_html_e( 'Save changes', 'mentalcart' ); ?></button>
				</div>
			</section>
		</form>
		<?php
	}
}
