<?php
/** Read-only conservative native shipping eligibility. */
defined( 'ABSPATH' ) || exit;
final class DDW_TWC_Shipping_Goal {
    /** Only the two native Blocks package callbacks are understood here. @return bool */
    private static function native_package_filters(): bool {
        global $wp_filter;
        foreach ( $wp_filter['woocommerce_shipping_packages']->callbacks ?? array() as $callbacks ) {
            foreach ( $callbacks as $callback ) {
                $fn = $callback['function'];
                if ( ! is_array( $fn ) || ! is_object( $fn[0] ) || get_class( $fn[0] ) !== 'Automattic\\WooCommerce\\Blocks\\Shipping\\ShippingController' || ! in_array( $fn[1], array( 'filter_shipping_packages', 'remove_shipping_if_no_address' ), true ) ) { return false; }
            }
        }
        return true;
    }
    /** Never infer free shipping from a manually entered number. @return array */
    public static function current(): array {
        $unknown = array( 'state' => 'unknown', 'target' => 0.0, 'amount' => 0.0, 'reason' => __( 'A real cart and a complete calculated shipping address are required.', 'tools-for-woocommerce' ) );
        if ( ! function_exists( 'WC' ) || ! WC()->cart || ! WC()->customer || ! WC()->cart->needs_shipping() || ! WC()->customer->has_calculated_shipping() ) { return $unknown; }
        $unknown['reason'] = __( 'Exactly one shipping package with country and postcode is required.', 'tools-for-woocommerce' );
        $packages = WC()->cart->get_shipping_packages();
        if ( count( $packages ) !== 1 || empty( $packages[0]['destination']['country'] ) || empty( $packages[0]['destination']['postcode'] ) ) { return $unknown; }
        $unknown['reason'] = __( 'Third-party shipping rules cannot be predicted safely.', 'tools-for-woocommerce' );
        // Third-party eligibility, package and rate customizations cannot safely be predicted.
        foreach ( array( 'woocommerce_shipping_free_shipping_is_available', 'woocommerce_package_rates', 'woocommerce_cart_shipping_packages', 'woocommerce_shipping_method_add_rate_args', 'woocommerce_shipping_free_shipping_instance_option', 'woocommerce_shipping_free_shipping_option' ) as $hook ) { if ( has_filter( $hook ) ) { return $unknown; } }
        $unknown['reason'] = __( 'The address or package restrictions are incomplete or ambiguous.', 'tools-for-woocommerce' );
        $states = WC()->countries->get_states( $packages[0]['destination']['country'] );
        if ( $states && empty( $packages[0]['destination']['state'] ) || ! empty( $packages[0]['ship_via'] ) && ! in_array( 'free_shipping', $packages[0]['ship_via'], true ) ) { return $unknown; }
        if ( ! self::native_package_filters() || count( WC()->shipping()->get_packages() ) !== 1 ) { return $unknown; }
        $unknown['reason'] = __( 'Exactly one native free-shipping method must apply to the matching zone.', 'tools-for-woocommerce' );
        $zone = WC_Shipping_Zones::get_zone_matching_package( $packages[0] );
        $methods = array_values( array_filter( $zone->get_shipping_methods( true ), static fn( $m ) => get_class( $m ) === 'WC_Shipping_Free_Shipping' ) );
        if ( count( $methods ) !== 1 ) { return $unknown; }
        $m = $methods[0]; $requires = $m->get_option( 'requires' );
        $coupon = false;
        foreach ( WC()->cart->get_coupons() as $c ) { if ( $c->get_free_shipping() && ( $valid = ( new WC_Discounts( WC()->cart ) )->is_coupon_valid( $c ) ) && ! is_wp_error( $valid ) ) { $coupon = true; break; } }
        $unknown['reason'] = __( 'A required free-shipping coupon is missing or the condition is unsupported.', 'tools-for-woocommerce' );
        if ( ! in_array( $requires, array( '', 'min_amount', 'coupon', 'both', 'either' ), true ) || in_array( $requires, array( 'coupon', 'both' ), true ) && ! $coupon ) { return $unknown; }
        $amount = (float) WC()->cart->get_displayed_subtotal();
        if ( $m->get_option( 'ignore_discounts' ) !== 'yes' ) { $amount -= (float) WC()->cart->get_discount_total(); if ( WC()->cart->display_prices_including_tax() ) { $amount -= (float) WC()->cart->get_discount_tax(); } }
        $amount = round( $amount, wc_get_price_decimals() );
        $target = (float) $m->get_option( 'min_amount' );
        $available = false;
        foreach ( WC()->shipping()->get_packages() as $p ) { foreach ( $p['rates'] ?? array() as $rate ) { if ( $rate->get_method_id() === 'free_shipping' && (int) $rate->get_instance_id() === (int) $m->get_instance_id() && (float) $rate->get_cost() === 0.0 ) { $available = true; } } }
        if ( $available && $m->is_available( $packages[0] ) ) { return array( 'state' => 'available', 'target' => $target, 'amount' => max( 0, $amount ) ); }
        if ( in_array( $requires, array( 'min_amount', 'both', 'either' ), true ) && $target > $amount && ! ( $requires === 'either' && $coupon ) ) { return array( 'state' => 'pending', 'target' => $target, 'amount' => max( 0, $amount ) ); }
        $unknown['reason'] = __( 'No unambiguous free-shipping rate is currently available.', 'tools-for-woocommerce' );
        return $unknown;
    }
}
