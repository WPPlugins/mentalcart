<?php
/**
 * What the owner has really done, for the steps on the Overview tab.
 *
 * Kept in its own small option, mentalcart_progress: the time each step was
 * first done (and, for the test order, which order). Only ever written by
 * MentalCart itself, from what actually happens on the store.
 *
 * @package MentalCart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MentalCart_Progress {

	const OPTION = 'mentalcart_progress';

	public static function init() {
		// The side cart has been used: a product went into a cart while it was on.
		add_action( 'woocommerce_add_to_cart', array( __CLASS__, 'first_add' ), 99, 0 );
		// An order placed through MentalCart's checkout: in preview only a shop
		// manager sees it, so that is a test order.
		add_action( 'woocommerce_checkout_order_processed', array( __CLASS__, 'first_order' ), 20, 3 );
		// The checkout tried privately, and gone live.
		add_action( 'add_option_' . MentalCart_Settings::OPTION, array( __CLASS__, 'settings_added' ), 10, 2 );
		add_action( 'update_option_' . MentalCart_Settings::OPTION, array( __CLASS__, 'settings_changed' ), 10, 2 );
	}

	/** @return array Step => what was saved when it was done. */
	public static function all() {
		$saved = get_option( self::OPTION, array() );
		return is_array( $saved ) ? $saved : array();
	}

	/**
	 * @param string $key Step.
	 * @return mixed|null Time it was done (or its details), null if not yet.
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Remember that a step is done. The first time counts; later calls change nothing.
	 *
	 * @param string $key   Step.
	 * @param mixed  $value What to keep (default: the time).
	 */
	public static function mark( $key, $value = null ) {
		$all = self::all();
		if ( isset( $all[ $key ] ) ) {
			return;
		}
		$all[ $key ] = null === $value ? time() : $value;
		update_option( self::OPTION, $all, true );
	}

	/** Is MentalCart Pro installed and on? */
	public static function pro_active() {
		// Pro installed says yes; Pro itself can say no (for example while it is not set up).
		return (bool) apply_filters( 'mentalcart_pro_active', defined( 'MENTALCART_PRO_VERSION' ) );
	}

	public static function first_add() {
		if ( null !== self::get( 'first_add' ) ) {
			return;
		}
		if ( 'off' === MentalCart_Settings::get( 'drawer_mode' ) || MentalCart_Conflicts::blocking() || ! MentalCart_Access::can() ) {
			return;
		}
		self::mark( 'first_add' );
	}

	/**
	 * @param int      $order_id Order ID.
	 * @param array    $posted   Posted data.
	 * @param WC_Order $order    Order.
	 */
	public static function first_order( $order_id, $posted = array(), $order = null ) {
		if ( null !== self::get( 'test_order' ) ) {
			return;
		}
		$mode = MentalCart_Settings::get( 'checkout_mode' );
		if ( 'off' === $mode || ( 'preview' === $mode && ! current_user_can( 'manage_woocommerce' ) ) ) {
			return;
		}
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
		self::mark(
			'test_order',
			array(
				'id'     => (int) $order_id,
				'number' => $order ? (string) $order->get_order_number() : (string) $order_id,
				'time'   => time(),
			)
		);
	}

	/**
	 * @param string $option Option name.
	 * @param mixed  $value  New settings.
	 */
	public static function settings_added( $option, $value ) {
		self::settings_changed( array(), $value );
	}

	/**
	 * @param mixed $old   Settings before.
	 * @param mixed $value Settings now.
	 */
	public static function settings_changed( $old, $value ) {
		$mode = is_array( $value ) && isset( $value['checkout_mode'] ) ? $value['checkout_mode'] : 'off';
		if ( 'off' !== $mode ) {
			self::mark( 'checkout_tried' );
		}
		if ( 'live' === $mode ) {
			self::mark( 'live' );
		}
	}
}
