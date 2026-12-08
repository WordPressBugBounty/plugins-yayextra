<?php
namespace YayExtra\Integrations;

use YayExtra\Helper\Utils;

defined( 'ABSPATH' ) || exit;

// Link plugin: https://pluginrepublic.com/wordpress-plugins/bookings-for-woocommerce/ --- Plugin Republic
class BookingsForWooCommerce {
	public function __construct() {
		if ( ! defined( 'BFWC_PLUGIN_VERSION' ) ) {
			return;
		}

		// Right after YayExtra (102), before YayPricing (110).
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'set_booking_cart_item_price' ), 103 );
		add_filter( 'yay_currency_is_original_with_3rd_plugin', array( $this, 'stop_yaycurrency_price_recursion' ), 10, 3 );
		// After YayExtra enqueues its own scripts (10).
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_total_price_script' ), 20 );
	}

	/**
	 * Add the booking cost to YayExtra's "Total price" on booking product pages.
	 */
	public function enqueue_total_price_script() {
		if ( ! is_product() || ! wp_script_is( YAYE_PREFIX, 'enqueued' ) ) {
			return;
		}
		$product = wc_get_product( get_queried_object_id() );
		if ( ! $product || 'simple_booking' !== $product->get_type() ) {
			return;
		}
		wp_enqueue_script( 'yayextra-bookings-for-woocommerce', YAYE_URL . 'assets/js/bookings-for-woocommerce.js', array( 'jquery', 'wp-hooks', YAYE_PREFIX ), YAYE_VERSION, true );
	}

	/**
	 * Keep the booking price raw when YayCurrency reads it back while pricing the same product.
	 *
	 * On cart, checkout and AJAX requests YayCurrency prices a YayExtra product by reading its raw
	 * price with get_price( 'edit' ). A booking product applies woocommerce_product_get_price in
	 * every context, so that read runs YayCurrency's price filter again, which reads the price
	 * again, until PHP runs out of memory (the critical error on the cart page).
	 *
	 * @param bool        $is_original Whether to keep the price as it is.
	 * @param mixed       $price Product price.
	 * @param \WC_Product $product Product object.
	 * @return bool
	 */
	public function stop_yaycurrency_price_recursion( $is_original, $price, $product ) {
		if ( is_object( $product ) && 'simple_booking' === $product->get_type() && doing_filter( 'yay_currency_product_price_3rd_with_condition' ) ) {
			return true;
		}
		return $is_original;
	}

	/**
	 * Use the booking cost as the base price of booking cart items with options.
	 *
	 * Booking products have no regular price: Bookings computes the line price (days, units,
	 * Product Add-Ons extras) into $cart_item['booking']['cost'] and sets it at priority 10.
	 * YayExtra then overwrites it with the product's own price, which for a booking product is
	 * only the standard cost per unit, or 0 when that is not set. Bookings also re-sets its cost
	 * on every totals pass while YayExtra runs once per request, so this runs on every pass.
	 *
	 * @param \WC_Cart $cart Cart object.
	 */
	public function set_booking_cart_item_price( $cart ) {
		foreach ( $cart->cart_contents as $cart_item_key => $cart_item ) {
			if ( empty( $cart_item['data'] ) || empty( $cart_item['yaye_custom_option'] ) ) {
				continue;
			}
			if ( ! isset( $cart_item['booking']['cost'] ) || '' === $cart_item['booking']['cost'] || ! is_numeric( $cart_item['booking']['cost'] ) ) {
				continue;
			}

			// Bookings keeps the cost in the currency the customer is shopping in.
			$booking_cost         = floatval( $cart_item['booking']['cost'] );
			$booking_cost_default = $this->get_booking_cost_in_store_currency( $booking_cost, $cart_item );

			// Option costs are in the store currency; percentages are taken off the whole booking.
			$total_option_cost = Utils::cal_total_option_cost_on_cart_item_static( $cart_item['yaye_custom_option'], $booking_cost_default );

			// YayCurrency rebuilds the cart item price from these when it shows the store currency.
			$cart->cart_contents[ $cart_item_key ]['yaye_product_price_original'] = $booking_cost_default;
			$cart->cart_contents[ $cart_item_key ]['yaye_total_option_cost']      = $total_option_cost;

			// Bookings marks this price final, so currency plugins do not convert it again.
			$price = $booking_cost + floatval( Utils::get_price_from_currency_plugin( $total_option_cost ) );
			$cart_item['data']->set_price( $price );
			$cart_item['data']->set_regular_price( $price );
		}
	}

	/**
	 * Convert the booking cost back to the store currency.
	 *
	 * @param float $booking_cost Booking cost in the currency it was stored in.
	 * @param array $cart_item Cart item array.
	 * @return float Booking cost in the store currency.
	 */
	private function get_booking_cost_in_store_currency( $booking_cost, $cart_item ) {
		$booking_currency = isset( $cart_item['booking']['bfwc_currency'] ) ? $cart_item['booking']['bfwc_currency'] : '';
		if ( '' === $booking_currency || get_option( 'woocommerce_currency' ) === $booking_currency ) {
			return $booking_cost;
		}
		return floatval( Utils::get_reverse_price_from_yaycurrency( $booking_cost ) );
	}
}
