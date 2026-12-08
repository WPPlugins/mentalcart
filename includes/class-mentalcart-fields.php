<?php
/**
 * Which checkout fields MentalCart's checkout asks for.
 *
 * Out of the box: name, country, street address, town, postcode, phone and
 * email. Company, a second address line, county/state (where the country
 * does not need one) and order notes start hidden, and each can be switched
 * back on. Labels and required rules otherwise stay WooCommerce's, country by
 * country.
 *
 * These rules apply whenever MentalCart's checkout is on for the visitor,
 * including while WooCommerce checks the submitted order, so a field that is
 * hidden on the page can never be demanded when the order is placed.
 *
 * @package MentalCart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MentalCart_Fields {

	public static function init() {
		// Late, so nothing that runs after can put a hidden field back.
		add_filter( 'woocommerce_checkout_fields', array( __CLASS__, 'fields' ), 1000 );
		add_filter( 'woocommerce_get_country_locale', array( __CLASS__, 'locale' ), 1000 );
		add_filter( 'woocommerce_get_country_locale_default', array( __CLASS__, 'locale_default' ), 1000 );
		add_filter( 'woocommerce_enable_order_notes_field', array( __CLASS__, 'notes' ), 1000 );
		add_filter( 'woocommerce_checkout_show_terms', array( __CLASS__, 'show_terms' ), 1000 );
		add_action( 'woocommerce_review_order_after_submit', array( __CLASS__, 'terms_note' ) );
	}

	/**
	 * Is MentalCart's checkout in charge for this visitor?
	 *
	 * @return bool
	 */
	private static function on() {
		return class_exists( 'MentalCart_Checkout' ) && MentalCart_Checkout::enabled_for_visitor();
	}

	/**
	 * @param array $fields Checkout fields by section.
	 * @return array
	 */
	public static function fields( $fields ) {
		if ( ! self::on() ) {
			return $fields;
		}

		foreach ( array( 'billing', 'shipping' ) as $section ) {
			if ( ! isset( $fields[ $section ] ) || ! is_array( $fields[ $section ] ) ) {
				continue;
			}
			if ( ! MentalCart_Settings::get( 'field_company' ) ) {
				unset( $fields[ $section ][ $section . '_company' ] );
			}
			if ( ! MentalCart_Settings::get( 'field_address_2' ) ) {
				unset( $fields[ $section ][ $section . '_address_2' ] );
			}
		}

		$phone = MentalCart_Settings::get( 'field_phone' );
		if ( isset( $fields['billing']['billing_phone'] ) ) {
			if ( 'hidden' === $phone ) {
				unset( $fields['billing']['billing_phone'] );
			} else {
				$fields['billing']['billing_phone']['required'] = ( 'required' === $phone );
			}
		}

		return $fields;
	}

	/**
	 * County / state: in "auto", hidden for every country where WooCommerce
	 * does not require one (the UK, most of Europe), shown where it does
	 * (the US, Canada, Australia and others).
	 *
	 * Done through WooCommerce's own country rules rather than by removing
	 * the field, so a country that needs a state always gets one.
	 *
	 * @param array $locale Country => field overrides.
	 * @return array
	 */
	public static function locale( $locale ) {
		if ( 'auto' !== MentalCart_Settings::get( 'field_state' ) || ! self::on() ) {
			return $locale;
		}
		foreach ( $locale as $country => $rules ) {
			if ( isset( $rules['state']['required'] ) && false === $rules['state']['required'] ) {
				$locale[ $country ]['state']['hidden'] = true;
			}
		}
		return $locale;
	}

	/**
	 * Phone, in WooCommerce's country rules too.
	 *
	 * WooCommerce's address script re-applies the country rules in the
	 * browser, phone included, from WooCommerce's own phone setting. Without
	 * this, a phone MentalCart makes required would show as optional on the
	 * page and then be demanded when the order is placed.
	 *
	 * @param array $fields Default address fields.
	 * @return array
	 */
	public static function locale_default( $fields ) {
		if ( ! self::on() || ! isset( $fields['phone'] ) ) {
			return $fields;
		}
		$phone = MentalCart_Settings::get( 'field_phone' );
		if ( 'hidden' !== $phone ) {
			$fields['phone']['required'] = ( 'required' === $phone );
		}
		return $fields;
	}

	/**
	 * @param bool $on Order notes field on.
	 * @return bool
	 */
	public static function notes( $on ) {
		if ( ! self::on() ) {
			return $on;
		}
		return $on && (bool) MentalCart_Settings::get( 'field_notes' );
	}

	/**
	 * A line under the button instead of a tick box, unless the owner wants
	 * the tick box (some countries' rules expect one).
	 *
	 * @param bool $show Show the terms tick box.
	 * @return bool
	 */
	public static function show_terms( $show ) {
		if ( ! self::on() || 'checkbox' === MentalCart_Settings::get( 'terms' ) ) {
			return $show;
		}
		return false;
	}

	public static function terms_note() {
		if ( ! self::on() || 'note' !== MentalCart_Settings::get( 'terms' ) ) {
			return;
		}
		$page = wc_terms_and_conditions_page_id();
		if ( ! $page || 'publish' !== get_post_status( $page ) ) {
			return;
		}
		echo '<p class="mcart-terms-note">' . wp_kses_post(
			sprintf(
				/* translators: %s: link to the terms and conditions */
				__( 'By placing your order, you agree to our %s.', 'mentalcart' ),
				'<a href="' . esc_url( get_permalink( $page ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'terms and conditions', 'mentalcart' ) . '</a>'
			)
		) . '</p>';
	}
}
