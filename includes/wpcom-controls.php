<?php
/** Reversible, site-local WordPress.com connection controls. SPDX-License-Identifier: GPL-2.0-or-later */
defined( 'ABSPATH' ) || exit;

/** Separates connection presentation from registration and account authorization. */
final class DDW_TWC_WPCom_Controls {
    /** Register only public hooks; never modify another plugin's stored connection. */
    public static function register(): void {
        add_filter( 'manage_users_columns', array( __CLASS__, 'columns' ), PHP_INT_MAX );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'column_assets' ), PHP_INT_MAX );
        add_action( 'admin_print_styles-users.php', array( __CLASS__, 'column_styles' ), 0 );
        add_filter( 'jetpack_show_promotions', array( __CLASS__, 'promotions' ), PHP_INT_MAX );
        add_filter( 'jetpack_just_in_time_msgs', array( __CLASS__, 'promotions' ), PHP_INT_MAX );
        add_filter( 'jetpack_pre_register', array( __CLASS__, 'registration' ), PHP_INT_MAX );
        add_filter( 'jetpack_build_authorize_url', array( __CLASS__, 'authorize_url' ), PHP_INT_MAX );
        add_action( 'jetpack_authorize_starting', array( __CLASS__, 'authorize' ), 0 );
        add_filter( 'rest_pre_dispatch', array( __CLASS__, 'rest' ), PHP_INT_MAX, 3 );
        add_filter( 'xmlrpc_methods', array( __CLASS__, 'xmlrpc' ), PHP_INT_MAX );
    }

    /** Remove only the Jetpack account column, leaving other user columns intact. */
    public static function columns( array $columns ): array {
        if ( DDW_TWC_Commerce::enabled( 'hide_wpcom_column' ) ) {
            unset( $columns['user_jetpack'] );
        } elseif ( isset( $columns['user_jetpack'] ) && DDW_TWC_Commerce::enabled( 'hide_wpcom_prompts' ) ) {
            $columns['user_jetpack'] = esc_html__( 'WordPress.com account', 'tools-for-woocommerce' );
        }
        return $columns;
    }

    /** Remove the column-only script once all plugins have enqueued assets. */
    public static function column_assets( string $screen ): void {
        if ( 'users.php' === $screen && ( DDW_TWC_Commerce::enabled( 'hide_wpcom_column' ) || DDW_TWC_Commerce::enabled( 'hide_wpcom_prompts' ) ) ) {
            wp_dequeue_script( 'jetpack-users-connection' );
        }
    }

    /** Unhook only the bundled column styling; do not suppress connection warnings. */
    public static function column_styles(): void {
        if ( ! DDW_TWC_Commerce::enabled( 'hide_wpcom_column' ) && ! DDW_TWC_Commerce::enabled( 'hide_wpcom_prompts' ) ) { return; }
        global $wp_filter;
        $hook = $wp_filter['admin_print_styles-users.php'] ?? null;
        if ( ! $hook instanceof WP_Hook ) { return; }
        foreach ( $hook->callbacks as $priority => $callbacks ) {
            foreach ( $callbacks as $callback ) {
                $fn = $callback['function'];
                if ( is_array( $fn ) && is_object( $fn[0] ) && 'Automattic\\Jetpack\\Connection\\Users_Connection_Admin' === get_class( $fn[0] ) && 'add_connection_column_styles' === $fn[1] ) {
                    remove_action( 'admin_print_styles-users.php', $fn, $priority );
                }
            }
        }
    }

    /** Suppress promotional messages through Jetpack's public presentation filters. */
    public static function promotions( $show ) {
        return DDW_TWC_Commerce::enabled( 'hide_wpcom_prompts' ) ? false : $show;
    }

    /** Name active services that may need a working Jetpack connection. */
    public static function dependent_services(): array {
        $plugins = array_merge( (array) get_option( 'active_plugins', array() ), array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
        $known = array(
            'woocommerce-payments/woocommerce-payments.php' => 'WooPayments',
            'woocommerce-shipping/woocommerce-shipping.php' => 'WooCommerce Shipping',
            'woocommerce-services/woocommerce-services.php' => 'WooCommerce Shipping & Tax',
            'jetpack/jetpack.php' => 'Jetpack',
            'google-listings-and-ads/google-listings-and-ads.php' => 'Google for WooCommerce',
        );
        return array_values( array_intersect_key( $known, array_fill_keys( $plugins, true ) ) );
    }

    /** Reusable error for blocked registration, without a network request. */
    public static function blocked(): WP_Error {
        return new WP_Error( 'tfwc_wpcom_connection_disabled', __( 'New WordPress.com and Jetpack connections are disabled in Tools for WooCommerce.', 'tools-for-woocommerce' ), array( 'status' => 403 ) );
    }

    /** Stop site registration before Jetpack sends its registration request. */
    public static function registration( $result ) {
        return DDW_TWC_Commerce::enabled( 'block_wpcom_connections' ) ? self::blocked() : $result;
    }

    /** Point disabled connection invitations back to the local explanation. */
    public static function authorize_url( $url ) {
        return DDW_TWC_Commerce::enabled( 'block_wpcom_connections' ) ? add_query_arg( array( 'page' => 'tools-for-woocommerce', 'tab' => 'tidy' ), admin_url( 'admin.php' ) ) : $url;
    }

    /** Prevent legacy authorization callbacks, including already issued URLs. */
    public static function authorize(): void {
        if ( DDW_TWC_Commerce::enabled( 'block_wpcom_connections' ) ) {
            wp_die( esc_html( self::blocked()->get_error_message() ), '', array( 'response' => 403 ) );
        }
    }

    /** Block only account/site connection mutations and authorization URL requests. */
    public static function rest( $result, WP_REST_Server $server, WP_REST_Request $request ) {
        if ( ! DDW_TWC_Commerce::enabled( 'block_wpcom_connections' ) ) { return $result; }
        // Core matches REST routes case-insensitively; use the same identity here.
        $route = strtolower( untrailingslashit( $request->get_route() ) );
        $routes = array(
            '/jetpack/v4/verify_registration', '/jetpack/v4/remote_authorize',
            '/jetpack/v4/remote_provision', '/jetpack/v4/remote_register', '/jetpack/v4/remote_connect',
            '/jetpack/v4/connection/register', '/jetpack/v4/connection/reconnect',
            '/jetpack/v4/connection/authorize_url', '/jetpack/v4/user-token',
            '/wc-admin/onboarding/plugins/jetpack-authorization-url',
        );
        if ( 'OPTIONS' !== $request->get_method() && in_array( $route, $routes, true ) ) { return self::blocked(); }
        return $result;
    }

    /** Leave XML-RPC shopping, update and disconnect methods untouched. */
    public static function xmlrpc( array $methods ): array {
        if ( DDW_TWC_Commerce::enabled( 'block_wpcom_connections' ) ) {
            unset( $methods['jetpack.authorize'], $methods['jetpack.verifyRegistration'] );
        }
        return $methods;
    }
}
