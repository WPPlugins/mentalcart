<?php
/**
 * Stored settings, their defaults and their sanitising.
 *
 * Everything lives in one option. Every value that comes in from the
 * settings form goes through sanitize(), which knows each key and its type,
 * so nothing unexpected can be saved.
 *
 * @package MentalCart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MentalCart_Settings {

	const OPTION = 'mentalcart_settings';

	/** @var array|null */
	private static $cache = null;

	/**
	 * The out-of-the-box setup: the drawer is on for everyone and opens on
	 * every add to cart. A store that installs MentalCart and touches
	 * nothing gets a working side cart.
	 *
	 * @return array
	 */
	public static function defaults() {
		/*
		 * MentalCart Pro adds its own settings (and their defaults) here.
		 */
		return apply_filters( 'mentalcart_default_settings', self::own_defaults() );
	}

	/**
	 * MentalCart's own settings and their defaults.
	 *
	 * @return array
	 */
	private static function own_defaults() {
		return array(
			'drawer_mode'   => 'live',  // live | preview | off.
			'checkout_mode' => 'off',   // off | preview | live. Starts off: the owner switches it on.
			'thanks_page'   => 1,       // MentalCart's thank-you page, whenever its checkout is on.
			'field_company' => 0,       // Checkout fields a store rarely needs start hidden;
			'field_address_2' => 0,     // each can be switched back on.
			'field_state'   => 'auto',  // auto (only where the country needs it) | always.
			'field_phone'   => 'required', // required | optional | hidden.
			'field_notes'   => 0,
			'terms'         => 'note',  // note ("By placing your order you agree...") | checkbox.
			'drawer_coupon' => 1,       // Discount code field in the side cart.
			'style'         => 'light', // light | dark.
			'accent'        => 'violet', // violet (MentalCart's own) | black. Any colour: Pro.
			'emails_mode'   => 'off',    // off | admin (only the shop's copies) | everyone.
			'open_on_add'   => 1,
			'ajax_single'   => 1,
			'skip_cart'     => 1,
			'show_thumbs'   => 1,
			'show_variation' => 1,
			'side'          => 'right', // right | left.
			// 0.16.0: MentalCart's own cart icon (shortcode, block, menu item,
			// Elementor widget, floating button).
			'icon_size_d'   => '22',      // Icon size in px on desktop, tablet, phone.
			'icon_size_t'   => '22',      // Strings, not ints: an int default is a switch.
			'icon_size_m'   => '22',
			'icon_stroke'   => 'regular', // thin | light | regular | bold | heavy.
			'icon_bg'       => 'none',    // none (icon only) | soft | outline | solid.
			'icon_shape'    => 'round',   // Corners of soft/outline/solid: round | rounded | slight | square.
			'icon_float'    => 'auto',    // auto (only when the page has no cart icon) | always | off.
			'float_side'    => 'right',   // right | left.
			'icon_menu'     => '',        // Theme menu location that gets the icon as its last item.
			'conflict_ok'   => '',      // Slug of a rival side cart the owner chose to override.
			'delete_data'   => 0,
		);
	}

	/**
	 * All settings, with defaults filled in for anything missing.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			self::$cache = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
		}
		return self::$cache;
	}

	/**
	 * One setting.
	 *
	 * @param string $key Setting name.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Save a few values without going through the form.
	 *
	 * @param array $values Key => value.
	 */
	public static function update( array $values ) {
		$next = self::sanitize( array_merge( self::all(), $values ) );
		update_option( self::OPTION, $next );
		self::$cache = null;
	}

	/**
	 * Settings that are numbers, with their smallest and largest value.
	 *
	 * @return array Key => array( min, max ).
	 */
	public static function numbers() {
		return array(
			'icon_size_d' => array( 14, 48 ),
			'icon_size_t' => array( 14, 48 ),
			'icon_size_m' => array( 14, 48 ),
		);
	}

	/**
	 * Stroke widths for the icon thickness choices (the icon is drawn on a
	 * 24 px grid, so the line scales with the icon).
	 *
	 * @return array Choice => stroke width.
	 */
	public static function strokes() {
		return array(
			'thin'    => 1.25,
			'light'   => 1.6,
			'regular' => 2,
			'bold'    => 2.4,
			'heavy'   => 2.8,
		);
	}

	/**
	 * Corner radius for the icon's background or outline, as a share of the
	 * button, so the corners keep their shape at every icon size.
	 *
	 * @return array Choice => CSS radius.
	 */
	public static function shapes() {
		return array(
			'round'   => '999px',
			'rounded' => '30%',
			'slight'  => '16%',
			'square'  => '0',
		);
	}

	/**
	 * Clean a submitted settings array. Unknown keys are dropped.
	 *
	 * @param mixed $in Raw input.
	 * @return array
	 */
	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$def = self::defaults();
		$out = array();

		$choices = array(
			'drawer_mode'   => array( 'live', 'preview', 'off' ),
			'checkout_mode' => array( 'off', 'preview', 'live' ),
			'field_state'   => array( 'auto', 'always' ),
			'field_phone'   => array( 'required', 'optional', 'hidden' ),
			'terms'         => array( 'note', 'checkbox' ),
			'style'       => array( 'light', 'dark' ),
			'accent'      => array( 'violet', 'black' ),
			'emails_mode' => array( 'off', 'admin', 'everyone' ),
			'side'        => array( 'right', 'left' ),
			'icon_stroke' => array( 'thin', 'light', 'regular', 'bold', 'heavy' ),
			'icon_bg'     => array( 'none', 'soft', 'outline', 'solid' ),
			'icon_shape'  => array( 'round', 'rounded', 'slight', 'square' ),
			'icon_float'  => array( 'auto', 'always', 'off' ),
			'float_side'  => array( 'right', 'left' ),
		);
		$choices = apply_filters( 'mentalcart_setting_choices', $choices );

		foreach ( $def as $key => $default ) {
			if ( isset( $choices[ $key ] ) ) {
				$value       = isset( $in[ $key ] ) ? sanitize_key( $in[ $key ] ) : $default;
				$out[ $key ] = in_array( $value, $choices[ $key ], true ) ? $value : $default;
			} elseif ( is_int( $default ) ) {
				$out[ $key ] = empty( $in[ $key ] ) ? 0 : 1;
			} else {
				// conflict_ok is a comma-separated list of plugin folders.
				$out[ $key ] = isset( $in[ $key ] ) ? preg_replace( '/[^a-z0-9_,\-]/', '', strtolower( (string) $in[ $key ] ) ) : $default;
			}
		}

		// Numbers kept inside their range (the text cleaner above keeps digits only).
		foreach ( self::numbers() as $key => $range ) {
			if ( isset( $out[ $key ] ) ) {
				$num         = '' === $out[ $key ] ? (int) $def[ $key ] : (int) $out[ $key ];
				$out[ $key ] = (string) max( $range[0], min( $range[1], $num ) );
			}
		}

		/*
		 * MentalCart Pro cleans its own values here (a hex colour, a product
		 * ID), from the raw input, before anything is saved.
		 */
		$out = apply_filters( 'mentalcart_sanitize_settings', $out, $in );

		self::$cache = null;
		return $out;
	}
}
