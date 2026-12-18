<?php
/** Site-local reversible configuration. SPDX-License-Identifier: GPL-2.0-or-later */
defined( 'ABSPATH' ) || exit;
if ( ! class_exists( 'DDW_TWC_Settings', false ) ) {
/** Owns website settings, presets, data transfer and the administration interface. */
final class DDW_TWC_Settings {
    const OPTION = 'ddw_twc_settings';
    /**
     * Provide conservative defaults for a fresh website.
     * @return array
     */
    public static function defaults() {
        return array(
            'quicknav_enabled' => false, 'quicknav_operations' => true, 'quicknav_settings' => true, 'quicknav_extensions' => true, 'quicknav_system' => true,
            'google_feed' => DDW_TWC_Google_Feed::defaults(), 'attention_enabled' => false, 'attention_payment_hours' => 24, 'attention_hold_hours' => 48, 'attention_processing_hours' => 72, 'free_price_label' => '', 'free_cart_label' => '', 'free_order_label' => '', 'catalog_price_label' => '',
            'recovery_branding' => false, 'customers_enabled' => false, 'buyers_enabled' => false, 'exports_enabled' => false, 'summary_enabled' => false, 'summary_digest' => array( 'enabled' => false, 'recipient' => '', 'frequency' => 'daily' ),
            'pdf_enabled' => false, 'pdf_logo' => 0, 'pdf_accent' => '#33412a', 'pdf_ink' => '#20221d', 'pdf_font' => 'sans', 'pdf_layout' => 'plain', 'pdf_density' => 'regular', 'pdf_margin' => 15,
            'hide_wpcom_column' => false, 'hide_wpcom_prompts' => false, 'block_wpcom_connections' => false,
            'quicknav_label' => '', 'quicknav_icon' => 'shopping-cart', 'quicknav_products' => '', 'quicknav_product_new_tab' => false,
            'hide_marketplace_ads' => true, 'hide_payment_ads' => true,
            'hide_shipping_ads' => true, 'hide_promo_notes' => true,
            'hide_setup_tasks' => true, 'hide_setup_redirect' => false,
            'hide_footer_prompt' => true,
            'hide_marketplace_menu' => false, 'hide_marketing_menu' => false,
            'hide_payments_menu' => false,
            'split_admin_menu' => false, 'shop_menu_layout' => array(), 'settings_map_menu' => false, 'settings_map_menu_label' => '', 'rename_menu' => false, 'rename_dashboard' => false, 'rename_admin_texts' => false,
            'admin_label' => 'WooCommerce', 'admin_icon' => '',
            'hide_downloads_box' => false, 'hide_attribution_box' => false,
            'hide_customer_history_box' => false,
            'operation_mode' => 'standard', 'checkout_texts' => false,
            'trim_checkout' => false, 'shipping_notice' => false,
            'catalog_enabled' => false, 'catalog_hide_prices' => false,
            'catalog_product_context' => false, 'catalog_message' => '', 'catalog_contact_url' => '', 'catalog_contact_label' => '',
            'cart_notices_enabled' => false, 'cart_notices' => array(),
            'rules_enabled' => false, 'rules_single' => false,
            'rules_min_quantity' => 0, 'rules_max_quantity' => 0,
            'rules_min_line' => 0, 'rules_max_line' => 0, 'rules_step' => 1,
            'rules_min_amount' => '0', 'rules_max_amount' => '0',
            'donation_enabled' => false, 'donation_text' => '', 'donation_url' => '', 'donation_label' => '',
            'donation_shop' => false, 'donation_product' => false, 'donation_cart' => false,
            'donation_email' => false, 'donation_email_physical' => '', 'donation_email_downloads' => '',
            'donation_checkout' => true, 'donation_thankyou' => false, 'delete_data' => false, 'preview_real_orders' => false, 'preview_external_images' => false,
        );
    }
    /**
     * Read current settings and translate earlier configuration without a database write.
     * @return array
     */
    public static function options() {
        $stored = get_option( self::OPTION, null );
        if ( null === $stored ) { $stored = get_option( 'ddw_purify_woocommerce', array() ); }
        $stored = is_array( $stored ) ? $stored : array();
        if ( ! isset( $stored['operation_mode'] ) && ( isset( $stored['paymentless'] ) || isset( $stored['cleanup'] ) ) ) {
            $legacy = array_merge( array( 'cleanup' => true, 'rename_admin' => true, 'admin_label' => 'Free offers', 'paymentless' => true, 'checkout_texts' => true, 'trim_checkout' => true, 'order_view' => true ), $stored );
            $out = self::defaults();
            foreach ( array( 'hide_marketplace_ads', 'hide_payment_ads', 'hide_shipping_ads', 'hide_promo_notes', 'hide_setup_tasks', 'hide_setup_redirect', 'hide_footer_prompt', 'hide_marketplace_menu', 'hide_marketing_menu' ) as $key ) { $out[$key] = (bool) $legacy['cleanup']; }
            foreach ( array( 'rename_menu', 'rename_dashboard', 'rename_admin_texts' ) as $key ) { $out[$key] = (bool) $legacy['rename_admin']; }
            $out['admin_label'] = $legacy['admin_label'];
            $out['admin_icon'] = $legacy['rename_admin'] ? 'dashicons-album' : '';
            $out['operation_mode'] = $legacy['paymentless'] ? 'free_physical' : 'standard';
            $out['hide_payments_menu'] = (bool) $legacy['paymentless'];
            $out['checkout_texts'] = (bool) $legacy['checkout_texts'] && (bool) $legacy['paymentless'];
            $out['trim_checkout'] = (bool) $legacy['trim_checkout'] && (bool) $legacy['paymentless'];
            foreach ( array( 'hide_downloads_box', 'hide_attribution_box', 'hide_customer_history_box', 'shipping_notice' ) as $key ) { $out[$key] = (bool) $legacy['order_view'] && (bool) $legacy['paymentless']; }
            return self::normalize( $out );
        }
        return self::normalize( array_merge( self::defaults(), $stored ) );
    }
    /**
     * Read navigation metadata without changing the active WooCommerce settings page.
     * Some WooCommerce section getters select a default section as a side effect.
     *
     * @param callable $reader Navigation metadata reader.
     * @return mixed Reader result.
     */
    public static function read_wc_navigation( callable $reader ) {
        $had_tab = array_key_exists( 'current_tab', $GLOBALS );
        $had_section = array_key_exists( 'current_section', $GLOBALS );
        $saved_tab = $GLOBALS['current_tab'] ?? null;
        $saved_section = $GLOBALS['current_section'] ?? null;
        try {
            return $reader();
        } finally {
            if ( $had_tab ) { $GLOBALS['current_tab'] = $saved_tab; } else { unset( $GLOBALS['current_tab'] ); }
            if ( $had_section ) { $GLOBALS['current_section'] = $saved_section; } else { unset( $GLOBALS['current_section'] ); }
        }
    }

    /**
     * Return the selected starting configuration without applying it.
     * @param string $name Selected preset name.
     * @param string $variant Free-offer delivery variant.
     * @return array
     */
    public static function preset( $name, $variant = 'physical' ) {
        if ( 'individual' === $name ) { return self::options(); }
        $out = self::defaults();
        if ( 'free' !== $name ) { return $out; }
        $downloads = 'downloads' === $variant;
        $out['operation_mode'] = $downloads ? 'free_downloads' : 'free_physical';
        $out['hide_payments_menu'] = true;
        $out['rename_menu'] = true;
        $out['rename_dashboard'] = true;
        $out['rename_admin_texts'] = ! $downloads;
        $out['admin_label'] = $downloads ? 'Downloads' : 'Free offers';
        $out['admin_icon'] = $downloads ? 'dashicons-download' : 'dashicons-album';
        $out['hide_downloads_box'] = ! $downloads;
        $out['hide_attribution_box'] = true;
        $out['hide_customer_history_box'] = true;
        $out['checkout_texts'] = true;
        $out['trim_checkout'] = true;
        $out['shipping_notice'] = ! $downloads;
        return $out;
    }
    /**
     * List allowed native menu icons.
     * @return array
     */
    public static function icons() { return array( '', 'dashicons-cart', 'dashicons-album', 'dashicons-download', 'dashicons-store', 'dashicons-book', 'dashicons-book-alt', 'dashicons-archive', 'dashicons-tag', 'dashicons-clipboard', 'dashicons-chart-bar', 'dashicons-groups', 'dashicons-format-audio', 'dashicons-email', 'dashicons-admin-generic' ); }

    /** Curated native symbols; legacy stored values remain valid. @return array */
    private static function menu_icons(): array {
        return array( '' => __( 'Keep original', 'tools-for-woocommerce' ), 'dashicons-cart' => __( 'Cart', 'tools-for-woocommerce' ), 'dashicons-album' => __( 'Disc', 'tools-for-woocommerce' ), 'dashicons-download' => __( 'Download', 'tools-for-woocommerce' ), 'dashicons-store' => __( 'Store', 'tools-for-woocommerce' ), 'dashicons-book' => __( 'Book', 'tools-for-woocommerce' ), 'dashicons-book-alt' => __( 'Open book', 'tools-for-woocommerce' ), 'dashicons-archive' => __( 'Archive', 'tools-for-woocommerce' ), 'dashicons-tag' => __( 'Tag', 'tools-for-woocommerce' ), 'dashicons-clipboard' => __( 'Checklist', 'tools-for-woocommerce' ), 'dashicons-chart-bar' => __( 'Chart', 'tools-for-woocommerce' ), 'dashicons-groups' => __( 'Customers', 'tools-for-woocommerce' ), 'dashicons-format-audio' => __( 'Audio', 'tools-for-woocommerce' ), 'dashicons-email' => __( 'Envelope', 'tools-for-woocommerce' ), 'dashicons-admin-generic' => __( 'Gear', 'tools-for-woocommerce' ) );
    }
    /**
     * Normalize known settings and preserve the settings schema.
     * @param array|mixed $input Submitted settings candidate.
     * @return array
     */
    private static function normalize( $input ) {
        $out = self::defaults();
        foreach ( $out as $key => $default ) {
            $value = $input[$key] ?? $default;
            if ( $key === 'google_feed' ) { $out[$key] = DDW_TWC_Google_Feed::clean( $value );
            } elseif ( str_starts_with( $key, 'attention_' ) && $key !== 'attention_enabled' ) { $out[$key] = is_numeric( $value ) ? min( 8760, max( 1, (int) $value ) ) : $default;
            } elseif ( in_array( $key, array( 'free_price_label', 'free_cart_label', 'free_order_label', 'catalog_price_label' ), true ) ) { $out[$key] = is_string( $value ) ? mb_substr( sanitize_text_field( $value ), 0, 120 ) : '';
            } elseif ( in_array( $key, array( 'rules_min_quantity', 'rules_max_quantity', 'rules_min_line', 'rules_max_line', 'rules_step' ), true ) ) {
                $out[$key] = is_scalar( $value ) && is_numeric( $value ) && (float) $value >= 0 && floor( (float) $value ) === (float) $value ? min( 1000000, (int) $value ) : $default;
                if ( 'rules_step' === $key ) { $out[$key] = max( 1, $out[$key] ); }
            } elseif ( in_array( $key, array( 'rules_min_amount', 'rules_max_amount' ), true ) ) {
                $number = is_scalar( $value ) ? str_replace( ',', '.', (string) $value ) : '0';
                $out[$key] = is_numeric( $number ) && is_finite( (float) $number ) ? (string) round( max( 0, min( 1000000000, (float) $number ) ), function_exists( 'wc_get_price_decimals' ) ? wc_get_price_decimals() : 2 ) : '0';
            } elseif ( in_array( $key, array( 'catalog_contact_url', 'donation_url' ), true ) ) {
                $out[$key] = is_string( $value ) ? esc_url_raw( $value, array( 'https', 'http', 'mailto' ) ) : '';
            } elseif ( in_array( $key, array( 'catalog_message', 'donation_text', 'donation_email_physical', 'donation_email_downloads' ), true ) ) {
                $out[$key] = is_string( $value ) ? wp_html_excerpt( sanitize_textarea_field( $value ), 4000, '' ) : '';
            } elseif ( in_array( $key, array( 'catalog_contact_label', 'donation_label' ), true ) ) {
                $out[$key] = is_string( $value ) ? wp_html_excerpt( sanitize_text_field( $value ), 120, '' ) : '';
            } elseif ( 'summary_digest' === $key ) {
                $out[$key] = DDW_TWC_Shop_Tools::clean_digest( $value );
            } elseif ( 'cart_notices' === $key ) {
                $out[$key] = DDW_TWC_Cart_Notices::clean( $value );
            } elseif ( 'shop_menu_layout' === $key ) {
                $out[$key] = self::menu_layout( $value );
            } elseif ( str_starts_with( $key, 'pdf_' ) ) {
                $out[$key] = DDW_TWC_Germanized_PDF::sanitize( $key, $value );
            } elseif ( 'operation_mode' === $key ) {
                $out[$key] = is_string( $value ) && in_array( $value, array( 'standard', 'free_physical', 'free_downloads' ), true ) ? $value : 'standard';
            } elseif ( 'admin_icon' === $key ) {
                $out[$key] = is_string( $value ) && in_array( $value, self::icons(), true ) ? $value : '';
            } elseif ( 'quicknav_icon' === $key ) {
                $out[$key] = is_string( $value ) && preg_match( '/^[a-z-]+$/D', $value ) && is_file( dirname( __DIR__ ) . '/assets/quicknav/' . $value . '.svg' ) ? $value : $default;
            } elseif ( 'quicknav_products' === $key ) {
                $ids = is_string( $value ) ? preg_split( '/[\s,]+/', substr( $value, 0, 600 ), -1, PREG_SPLIT_NO_EMPTY ) : ( is_array( $value ) ? array_filter( array_slice( $value, 0, 30 ), 'is_scalar' ) : array() );
                $out[$key] = implode( ', ', array_slice( array_unique( array_filter( array_map( 'intval', $ids ), static fn( $id ) => $id > 0 ) ), 0, 15 ) );
            } elseif ( in_array( $key, array( 'admin_label', 'settings_map_menu_label', 'quicknav_label' ), true ) ) {
                $label = is_string( $value ) ? sanitize_text_field( $value ) : '';
                $out[$key] = '' !== $label ? wp_html_excerpt( $label, 60, '' ) : $default;
            } else { $out[$key] = in_array( $value, array( true, 1, '1' ), true ); }
        }
        return $out;
    }
    /** Normalize an unsaved preview candidate without persisting or activating it.
     * @param array $candidate Allowlisted candidate assembled by the preview controller.
     * @return array Normalized settings.
     */
    public static function preview_options( array $candidate ): array { return self::normalize( $candidate ); }

    /** Validate portable shop menu display preferences without storing URLs or capabilities.
     * @param mixed $value Submitted layout map.
     * @return array Sanitized layout entries.
     */
    public static function menu_layout( $value ): array {
        $out = array();
        foreach ( array_slice( is_array( $value ) ? $value : array(), 0, 500, true ) as $id => $entry ) {
            if ( ! is_string( $id ) || ! preg_match( '/^[a-f0-9]{64}$/D', $id ) || ! is_array( $entry ) || ! in_array( $entry['area'] ?? '', array( 'shop', 'management', 'hidden', 'grouped' ), true ) ) { continue; }
            $out[$id] = array( 'area' => $entry['area'], 'order' => min( 10000, absint( $entry['order'] ?? 0 ) ), 'home' => in_array( $entry['home'] ?? '', array( 'shop', 'management', 'grouped' ), true ) ? $entry['home'] : ( 'hidden' === $entry['area'] ? 'management' : $entry['area'] ) );
            if ( isset( $entry['label'] ) && is_string( $entry['label'] ) ) { $label = mb_substr( sanitize_text_field( $entry['label'] ), 0, 80 ); if ( '' !== $label ) { $out[$id]['label'] = $label; } }
        }
        return $out;
    }

    /**
     * Register the native hooks owned by this module.
     * @return void
     */
    public static function register() {
        add_action( 'admin_post_ddw_twc_save_tab', array( __CLASS__, 'save_tab' ) );
        add_action( 'admin_post_ddw_twc_export', array( __CLASS__, 'export_settings' ) );
        add_action( 'admin_post_ddw_twc_import', array( __CLASS__, 'import_settings' ) );
        add_action( 'admin_post_ddw_twc_preset', array( __CLASS__, 'apply_preset' ) );
        add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
        add_action( 'admin_init', array( __CLASS__, 'settings' ) );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
        add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
        add_filter( 'plugin_action_links_' . plugin_basename( DDW_TWC_FILE ), array( __CLASS__, 'links' ) );
    }
    /**
     * Register the site-local Settings API schema.
     * @return void
     */
    public static function settings() {
        register_setting( 'ddw_twc', self::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ), 'default' => self::defaults() ) );
    }
    /**
     * Validate submitted settings and retain the previous configuration on conflict.
     * @param array|mixed $input Submitted settings candidate.
     * @return array
     */
    public static function sanitize( $input ) {
        $input = is_array( $input ) ? $input : array();
        // Missing checkboxes mean off on a submitted settings form.
        foreach ( self::defaults() as $key => $default ) {
            if ( is_bool( $default ) && ! isset( $input[$key] ) ) { $input[$key] = false; }
        }
        foreach ( array( 'rules_min_quantity', 'rules_max_quantity', 'rules_min_line', 'rules_max_line', 'rules_step', 'rules_min_amount', 'rules_max_amount' ) as $key ) {
            if ( ! isset( $input[$key] ) || '' === $input[$key] ) { continue; }
            $value = is_scalar( $input[$key] ) ? str_replace( ',', '.', (string) $input[$key] ) : '';
            if ( ! is_numeric( $value ) || ! is_finite( (float) $value ) || (float) $value < 0 || ( ! str_contains( $key, 'amount' ) && floor( (float) $value ) !== (float) $value ) || ( 'rules_step' === $key && (float) $value < 1 ) ) {
                add_settings_error( self::OPTION, 'ddw_twc_number', __( 'Use nonnegative limits and positive whole-number quantity increments. Your previous settings were kept.', 'tools-for-woocommerce' ) ); return self::options();
            }
        }
        $out = self::normalize( $input );
        $error = self::conflict( $out );
        if ( $error ) { add_settings_error( self::OPTION, 'ddw_twc_conflict', $error ); return self::options(); }
        return $out;
    }
    /**
     * Explain contradictory quantity/value bounds without changing saved limits.
     * @param array $s Normalized candidate settings.
     * @return string Localized conflict or empty string.
     */
    public static function conflict( array $s ): string {
        if ( ! $s['rules_enabled'] || $s['rules_single'] ) { return ''; }
        foreach ( array( array( 'rules_min_quantity', 'rules_max_quantity' ), array( 'rules_min_line', 'rules_max_line' ), array( 'rules_min_line', 'rules_max_quantity' ), array( 'rules_min_amount', 'rules_max_amount' ) ) as $pair ) {
            if ( (float) $s[$pair[1]] > 0 && (float) $s[$pair[0]] > (float) $s[$pair[1]] ) { return __( 'A minimum must not exceed its maximum. Your previous settings were kept.', 'tools-for-woocommerce' ); }
        }
        $smallest = ceil( max( 1, $s['rules_min_line'] ) / $s['rules_step'] ) * $s['rules_step'];
        foreach ( array( 'rules_max_line', 'rules_max_quantity' ) as $key ) {
            if ( $s[$key] > 0 && $smallest > $s[$key] ) { return __( 'The quantity increment leaves no valid quantity within these limits. Your previous settings were kept.', 'tools-for-woocommerce' ); }
        }
        if ( $s['rules_max_quantity'] > 0 && ceil( max( 1, $s['rules_min_quantity'] ) / $s['rules_step'] ) * $s['rules_step'] > $s['rules_max_quantity'] ) { return __( 'The quantity increment leaves no valid quantity within these limits. Your previous settings were kept.', 'tools-for-woocommerce' ); }
        return '';
    }
    /**
     * Apply a deliberately selected preset after capability and nonce checks.
     * @return void
     */
    public static function apply_preset() {
        if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You are not allowed to change these settings.', 'tools-for-woocommerce' ), '', array( 'response' => 403 ) ); }
        check_admin_referer( 'ddw_twc_preset' );
        $name = isset( $_POST['preset'] ) && is_string( $_POST['preset'] ) ? sanitize_key( wp_unslash( $_POST['preset'] ) ) : '';
        $variant = isset( $_POST['variant'] ) && is_string( $_POST['variant'] ) ? sanitize_key( wp_unslash( $_POST['variant'] ) ) : '';
        if ( ! in_array( $name, array( 'tidy', 'free', 'individual' ), true ) || ( 'free' === $name && ! in_array( $variant, array( 'physical', 'downloads' ), true ) ) ) {
            wp_die( esc_html__( 'Please select a valid preset and delivery variant.', 'tools-for-woocommerce' ), '', array( 'response' => 400 ) );
        }
        $tab = 'free' === $name ? 'offers' : 'tidy';
        if ( 'individual' !== $name ) {
            $preset = self::preset( $name, $variant );
            $preset = array_filter( $preset, static fn( $key ) => ! str_starts_with( $key, 'donation_' ), ARRAY_FILTER_USE_KEY );
            if ( true !== DDW_TWC_Write_Lock::run( static fn() => self::persist( self::merge_tab( $tab, $preset ) ) ) ) {
                wp_die( esc_html__( 'Could not save the shop settings.', 'tools-for-woocommerce' ), '', array( 'response' => 500 ) );
            }
        }
        add_settings_error( 'general', 'settings_updated', __( 'Settings saved.', 'tools-for-woocommerce' ), 'success' );
        set_transient( 'settings_errors', get_settings_errors(), 30 );
        wp_safe_redirect( add_query_arg( 'settings-updated', 'true', self::tab_url( $tab ) ) );
        exit;
    }
    /**
     * Add the settings screen under WooCommerce or the WordPress settings fallback.
     * @return void
     */
    public static function menu() {
        if ( defined( 'WC_VERSION' ) && current_user_can( 'manage_options' ) ) {
            add_submenu_page( 'woocommerce', 'Tools for WooCommerce', 'Tools for WooCommerce', 'manage_options', 'tools-for-woocommerce', array( __CLASS__, 'page' ) );
        } else { add_options_page( 'Tools for WooCommerce', 'Tools for WooCommerce', 'manage_options', 'tools-for-woocommerce', array( __CLASS__, 'page' ) ); }
    }
    /** Return the current menu location, including the paused-dependency fallback. @return string */
    public static function url(): string { return admin_url( ( defined( 'WC_VERSION' ) ? 'admin.php' : 'options-general.php' ) . '?page=tools-for-woocommerce' ); }
    /**
     * Prepend the settings action link for authorized administrators.
     * @param array $links Existing native plugin-row links.
     * @return array
     */
    public static function links( $links ) {
        if ( current_user_can( 'manage_options' ) ) {
            array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'tools-for-woocommerce' ) . '</a>' );
        }
        return $links;
    }
    /**
     * Enqueue local assets only on this plugin settings screen.
     * @param string $hook Current administration screen hook.
     * @return void
     */
    public static function assets( $hook ) {
        if ( ! in_array( $hook, array( 'settings_page_tools-for-woocommerce', 'woocommerce_page_tools-for-woocommerce' ), true ) ) { return; }
        self::chrome_assets();
        if ( class_exists( 'WooCommerce' ) && in_array( self::requested_tab(), array( 'offers', 'quicknav' ), true ) ) {
            wp_enqueue_script( 'wc-enhanced-select' );
            wp_enqueue_style( 'woocommerce_admin_styles' );
            if ( 'quicknav' === self::requested_tab() ) {
                wp_enqueue_script( 'ddw-twc-product-shortcuts', plugins_url( 'assets/product-shortcuts.js', DDW_TWC_FILE ), array( 'jquery', 'wc-enhanced-select' ), DDW_TWC_VERSION, true );
            }
        }
    }

    /** Enqueue the shared admin header, footer and changelog styles. */
    public static function chrome_assets(): void {
        wp_enqueue_style( 'ddw-twc-settings', plugins_url( 'assets/settings.css', DDW_TWC_FILE ), array(), DDW_TWC_VERSION . '.' . filemtime( dirname( DDW_TWC_FILE ) . '/assets/settings.css' ) );
        wp_enqueue_script( 'ddw-twc-settings', plugins_url( 'assets/settings.js', DDW_TWC_FILE ), array(), DDW_TWC_VERSION, true );
    }
    /**
     * Explain a missing or conflicting dependency to authorized administrators.
     * @return void
     */
    public static function notices() {
        if ( ! current_user_can( 'manage_options' ) ) { return; }
        $screen = get_current_screen();
        if ( ! $screen || ! in_array( $screen->id, array( 'plugins', 'plugins-network', 'settings_page_tools-for-woocommerce', 'woocommerce_page_tools-for-woocommerce' ), true ) ) { return; }
        $message = '';
        if ( class_exists( 'Deckerweb_Purify_WooCommerce_V1', false ) || class_exists( 'DDW_Purify_WooCommerce', false ) ) {
            $message = __( 'Deactivate the previous cleanup snippet or plugin before using Tools for WooCommerce. Store functions are paused while the previous implementation is active.', 'tools-for-woocommerce' );
        } elseif ( ! defined( 'WC_VERSION' ) || version_compare( WC_VERSION, '11.1.2', '<' ) ) {
            $message = __( 'Tools for WooCommerce requires active WooCommerce 11.1.2 or newer. Its shop rules are currently inactive.', 'tools-for-woocommerce' );

        }
        if ( $message ) { echo '<div class="notice notice-warning"><p>' . esc_html( $message ) . '</p></div>'; }
    }
    /**
     * Resolve the active administration language, using English as fallback.
     * @return string
     */
    public static function language() { return 0 === strpos( determine_locale(), 'de' ) ? 'de' : 'en'; }
    /**
     * Render one labeled boolean setting and its unchecked fallback.
     * @param string $key Settings or native option key.
     * @param string $label Translated field label.
     * @param array $options Effective site settings.
     * @return void
     */
    public static function checkbox( $key, $label, $options ) {
        echo '<p><input type="hidden" name="' . esc_attr( self::OPTION . '[' . $key . ']' ) . '" value="0"><label><input id="' . esc_attr( 'ddw-twc-' . $key ) . '" type="checkbox" name="' . esc_attr( self::OPTION . '[' . $key . ']' ) . '" value="1" ' . checked( $options[$key], true, false ) . '> ' . esc_html( $label ) . '</label></p>';
    }
    /**
     * Render the configuration forms, explanations and shared footer.
     * @return void
     */
    public static function page() {
        if ( ! current_user_can( 'manage_options' ) ) { return; }
        $options = self::options();
        echo '<div class="wrap ddw-twc-root">';
        self::header();
        settings_errors();
        echo '<div class="ddw-twc-shortcuts">';
        if ( has_action( 'admin_menu', array( DDW_TWC_Email_Designer::class, 'menu' ) ) ) {
            echo '<section class="ddw-twc-designer-card" aria-labelledby="ddw-twc-designer-title"><span class="ddw-twc-designer-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.7" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg></span><div><h2 id="ddw-twc-designer-title">' . esc_html__( 'Email Designer', 'tools-for-woocommerce' ) . '</h2><p>' . esc_html__( 'Design standard WooCommerce emails, preview them live and send a test email.', 'tools-for-woocommerce' ) . '</p></div><a class="button button-primary" href="' . esc_url( DDW_TWC_Email_Designer::url() ) . '">' . esc_html__( 'Open Designer', 'tools-for-woocommerce' ) . '</a></section>';
        }
        if ( class_exists( 'DDW_TWC_Settings_Map', false ) && current_user_can( 'manage_woocommerce' ) ) {
            echo '<section class="ddw-twc-designer-card ddw-twc-map-shortcut" aria-labelledby="ddw-twc-map-title"><span class="ddw-twc-designer-icon dashicons dashicons-admin-generic" aria-hidden="true"></span><div><h2 id="ddw-twc-map-title">' . esc_html__( 'Shop settings', 'tools-for-woocommerce' ) . '</h2><p>' . esc_html__( 'Go straight to WooCommerce settings and shop checks.', 'tools-for-woocommerce' ) . '</p></div><a class="button button-secondary" href="' . esc_url( DDW_TWC_Settings_Map::url() ) . '">' . esc_html__( 'Open overview', 'tools-for-woocommerce' ) . '</a></section>';
        }
        echo '</div>';
        $tab = self::requested_tab();
        $modules = array(
            'tidy' => array( __( 'Tidy shop', 'tools-for-woocommerce' ), __( 'Shop admin navigation, promotions and order screens.', 'tools-for-woocommerce' ), null ),
            'menus' => array( __( 'Shop menus', 'tools-for-woocommerce' ), __( 'Arrange or hide WooCommerce menu entries, with or without split menus.', 'tools-for-woocommerce' ), null ),
            'quicknav' => array( __( 'Toolbar & QuickNav', 'tools-for-woocommerce' ), __( 'Shop shortcuts and important products in the WordPress toolbar.', 'tools-for-woocommerce' ), $options['quicknav_enabled'] ),
            'offers' => array( __( 'Free offers', 'tools-for-woocommerce' ), __( 'Free shipping, downloads and voluntary support.', 'tools-for-woocommerce' ), 'standard' !== $options['operation_mode'] ),
            'catalog' => array( __( 'Catalog', 'tools-for-woocommerce' ), __( 'Present products and receive enquiries.', 'tools-for-woocommerce' ), $options['catalog_enabled'] ),
            'notices' => array( __( 'Cart notices', 'tools-for-woocommerce' ), __( 'Helpful messages with cart conditions, scheduling and preview.', 'tools-for-woocommerce' ), $options['cart_notices_enabled'] ),
            'rules' => array( __( 'Cart Rules', 'tools-for-woocommerce' ), __( 'Quantity and order value limits.', 'tools-for-woocommerce' ), $options['rules_enabled'] ),
            'customers' => array( __( 'Customer overview', 'tools-for-woocommerce' ), __( 'Customer accounts, guest orders, addresses and order links.', 'tools-for-woocommerce' ), $options['customers_enabled'] ),
            'feed' => array( __( 'Google product feed', 'tools-for-woocommerce' ), __( 'Validate product identifiers and generate a Google Merchant Center XML source.', 'tools-for-woocommerce' ), $options['google_feed']['enabled'] ),
            'tools' => array( __( 'Shop tools', 'tools-for-woocommerce' ), __( 'Order review, product buyers, exports and a compact shop summary. Features can be enabled separately.', 'tools-for-woocommerce' ), null ),
            'email' => array( __( 'Email Designer', 'tools-for-woocommerce' ), __( 'Preview preferences and recovery email branding.', 'tools-for-woocommerce' ), null ),
            'pdf' => array( __( 'Germanized PDF design', 'tools-for-woocommerce' ), __( 'Shared branding and native PDF template copies.', 'tools-for-woocommerce' ), $options['pdf_enabled'] ),
        );
        $tabs = array( 'modules' => __( 'Modules', 'tools-for-woocommerce' ), 'management' => __( 'Management', 'tools-for-woocommerce' ) );
        $current = 'management' === $tab ? 'management' : 'modules';
        echo '<div class="ddw-twc-admin-panel"><nav class="ddw-twc-tabs" aria-label="' . esc_attr__( 'Settings sections', 'tools-for-woocommerce' ) . '">';
        foreach ( $tabs as $id => $label ) {
            $icon = 'modules' === $id ? 'layers' : 'settings';
            echo '<a href="' . esc_url( self::tab_url( $id ) ) . '"' . ( $id === $current ? ' aria-current="' . ( $tab === $id ? 'page' : 'location' ) . '"' : '' ) . '><img src="' . esc_url( plugins_url( 'assets/quicknav/' . $icon . '.svg', DDW_TWC_FILE ) ) . '" width="18" height="18" alt="">' . esc_html( $label ) . '</a>';
        }
        echo '</nav><div class="ddw-twc-admin-content">';
        if ( 'modules' === $tab ) {
            echo '<h2 class="screen-reader-text">' . esc_html( $tabs['modules'] ) . '</h2><div class="ddw-twc-module-list">';
            foreach ( $modules as $id => [ $label, $description, $enabled ] ) {
                $status = null === $enabled ? __( 'Features can be switched separately', 'tools-for-woocommerce' ) : ( $enabled ? __( 'Active', 'tools-for-woocommerce' ) : __( 'Inactive', 'tools-for-woocommerce' ) );
                $status_class = null === $enabled ? 'ddw-twc-module-note' : 'ddw-twc-module-badge ' . ( $enabled ? 'is-active' : 'is-inactive' );
                echo '<section><div><h3>' . esc_html( $label ) . '</h3><p>' . esc_html( $description ) . '</p></div><span class="' . esc_attr( $status_class ) . '">' . esc_html( $status ) . '</span><a class="button" aria-label="' . esc_attr( sprintf( __( 'Configure %s', 'tools-for-woocommerce' ), $label ) ) . '" href="' . esc_url( 'menus' === $id ? admin_url( 'admin.php?page=tfwc-shop-menus' ) : ( 'notices' === $id ? admin_url( 'admin.php?page=tfwc-cart-notices' ) : ( 'feed' === $id ? admin_url( 'admin.php?page=tfwc-google-feed' ) : ( 'tools' === $id ? DDW_TWC_Shop_Tools::url() : self::tab_url( $id ) ) ) ) ) . '">' . esc_html__( 'Configure', 'tools-for-woocommerce' ) . '</a></section>';
            }
            echo '</div>';
            echo '</div></div>';
            self::footer();
            echo '</div>';
            return;
        }
        if ( 'modules' === $current ) {
            $back = esc_attr__( 'Back to modules', 'tools-for-woocommerce' );
            echo '<header class="ddw-twc-module-heading"><a class="ddw-twc-module-back" href="' . esc_url( self::tab_url( 'modules' ) ) . '" aria-label="' . $back . '" title="' . $back . '"><span aria-hidden="true">←</span></a><h2>' . esc_html( $modules[$tab][0] ) . '</h2></header>';
        }
        if ( 'management' === $tab ) {
            self::transfer_form();
        }
        if ( in_array( $tab, array( 'tidy', 'offers' ), true ) ) { self::preset_form( $tab ); }
        echo '<form class="ddw-twc-settings-form" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" method="post"><input type="hidden" name="action" value="ddw_twc_save_tab"><input type="hidden" name="tab" value="' . esc_attr( $tab ) . '">';
        wp_nonce_field( 'ddw_twc_save_' . $tab );
        match ( $tab ) {
            'tidy' => self::tidy_fields( $options ),
            'quicknav' => self::quicknav_fields( $options ),
            'pdf' => DDW_TWC_Germanized_PDF::fields( $options ),
            'customers' => self::customer_fields( $options ),
            'email' => self::email_fields( $options ),
            'offers' => self::offer_fields( $options ),
            'catalog' => self::catalog_fields( $options ),
            'rules' => self::rule_fields( $options ),
            'management' => self::management_fields( $options ),
        };
        submit_button();
        echo '</form>';
        if ( 'pdf' === $tab ) { DDW_TWC_Germanized_PDF::actions(); }
        if ( 'offers' === $tab && class_exists( 'DDW_TWC_Practice_Tools', false ) ) { DDW_TWC_Practice_Tools::offer_check( $options ); }
        if ( 'management' === $tab ) {
            echo '<p class="description">' . esc_html__( 'Tested with WooCommerce 11.1.2 through 11.3.x.', 'tools-for-woocommerce' ) . '</p>';
        }
        echo '</div></div>';
        self::footer();
        echo '</div>';
    }

    /** Render the optional customer module configuration.
     * @param array $options Current site settings.
     * @return void
     */
    private static function customer_fields( array $options ): void {
        self::checkbox( 'customers_enabled', __( 'Enable customer overview', 'tools-for-woocommerce' ), $options );
        echo '<p>' . esc_html__( 'Adds a WooCommerce submenu and a QuickNav entry for administrators and shop managers. Guest addresses come from individual orders; account address changes never update past orders.', 'tools-for-woocommerce' ) . '</p>';
        if ( $options['customers_enabled'] && current_user_can( 'manage_woocommerce' ) ) {
            echo '<p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=tfwc-customers' ) ) . '">' . esc_html__( 'Open customer overview', 'tools-for-woocommerce' ) . '</a></p>';
        }
    }

    /** Resolve a settings page from its allowlisted URL parameter. */
    private static function requested_tab(): string {
        $tab = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
        return in_array( $tab, array( 'tidy', 'quicknav', 'pdf', 'email', 'offers', 'catalog', 'rules', 'customers', 'management' ), true ) ? $tab : 'modules';
    }

    /** Return the direct URL of a settings section. */
    private static function tab_url( string $tab ): string {
        return add_query_arg( 'tab', $tab, self::url() );
    }

    /** Map each stored field to the section allowed to edit it. */
    private static function tab_keys( string $tab ): array {
        return array_filter( self::defaults(), static function ( $key ) use ( $tab ) {
            $owner = match ( true ) {
                str_starts_with( $key, 'donation_' ), str_starts_with( $key, 'free_' ), in_array( $key, array( 'operation_mode', 'checkout_texts', 'trim_checkout', 'shipping_notice' ), true ) => 'offers',
                str_starts_with( $key, 'catalog_' ) => 'catalog',
                str_starts_with( $key, 'rules_' ) => 'rules',
                'delete_data' === $key => 'management',
                in_array( $key, array( 'recovery_branding', 'preview_real_orders', 'preview_external_images' ), true ) => 'email',
                str_starts_with( $key, 'quicknav_' ) => 'quicknav',
                str_starts_with( $key, 'pdf_' ) => 'pdf',
                str_starts_with( $key, 'customers_' ) => 'customers',
                default => 'tidy',
            };
            return $tab === $owner;
        }, ARRAY_FILTER_USE_KEY );
    }

    /** Merge submitted fields into the current site configuration. */
    private static function merge_tab( string $tab, array $input ): array {
        return array_replace( self::options(), array_intersect_key( $input, self::tab_keys( $tab ) ) );
    }

    /** Save one section and return to it with native WordPress feedback. */
    public static function save_tab(): void {
        if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You are not allowed to change these settings.', 'tools-for-woocommerce' ), '', array( 'response' => 403 ) ); }
        $tab = isset( $_POST['tab'] ) && is_string( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : '';
        if ( ! self::tab_keys( $tab ) ) { wp_die( esc_html__( 'Invalid settings section.', 'tools-for-woocommerce' ), '', array( 'response' => 400 ) ); }
        check_admin_referer( 'ddw_twc_save_' . $tab );
        $input = isset( $_POST[self::OPTION] ) && is_array( $_POST[self::OPTION] ) ? wp_unslash( $_POST[self::OPTION] ) : array();
        $result = DDW_TWC_Write_Lock::run( static function () use ( $tab, $input ): bool {
            $candidate = self::sanitize( self::merge_tab( $tab, $input ) );
            if ( get_settings_errors( self::OPTION ) ) { return false; }
            return self::persist( $candidate );
        } );
        if ( true === $result ) {
            add_settings_error( 'general', 'settings_updated', __( 'Settings saved.', 'tools-for-woocommerce' ), 'success' );
        } elseif ( ! get_settings_errors( self::OPTION ) ) {
            wp_die( esc_html( is_wp_error( $result ) ? $result->get_error_message() : __( 'Could not save the shop settings.', 'tools-for-woocommerce' ) ), '', array( 'response' => is_wp_error( $result ) ? 409 : 500 ) );
        }
        set_transient( 'settings_errors', get_settings_errors(), 30 );
        wp_safe_redirect( add_query_arg( 'settings-updated', 'true', self::tab_url( $tab ) ) );
        exit;
    }

    /** Offer a scoped preset with its effects visible before applying it. */
    private static function preset_form( string $tab ): void {
        $tidy = 'tidy' === $tab;
        echo '<details class="ddw-twc-preset"><summary>' . esc_html__( 'Presets', 'tools-for-woocommerce' ) . '</summary><p>' . esc_html( $tidy
            ? __( 'Restores the default cleanup switches, menu name and icon, and order screen settings.', 'tools-for-woocommerce' )
            : __( 'Sets the order mode and classic checkout options for free shipping or downloads. Your support message and its display settings are kept.', 'tools-for-woocommerce' )
        ) . '</p><form action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" method="post"><input type="hidden" name="action" value="ddw_twc_preset"><input type="hidden" name="preset" value="' . ( $tidy ? 'tidy' : 'free' ) . '">';
        wp_nonce_field( 'ddw_twc_preset' );
        if ( ! $tidy ) {
            echo '<label for="ddw-twc-variant">' . esc_html__( 'Free-offer variant', 'tools-for-woocommerce' ) . '</label> <select name="variant" id="ddw-twc-variant"><option value="physical">' . esc_html__( 'Physical shipping', 'tools-for-woocommerce' ) . '</option><option value="downloads">' . esc_html__( 'Downloads', 'tools-for-woocommerce' ) . '</option></select> ';
        }
        submit_button( __( 'Apply preset and save', 'tools-for-woocommerce' ), 'secondary', 'submit', false );
        echo '</form></details>';
    }

    /** Render the cleanup controls. */
    private static function tidy_fields( array $options ): void {
        $groups = array(
            __( 'Advertising and distractions', 'tools-for-woocommerce' ) => array(
                'hide_marketplace_ads' => __( 'Suppress marketplace advertising and recommendations', 'tools-for-woocommerce' ),
                'hide_payment_ads' => __( 'Suppress payment-provider recommendations', 'tools-for-woocommerce' ),
                'hide_shipping_ads' => __( 'Suppress shipping-partner recommendations', 'tools-for-woocommerce' ),
                'hide_promo_notes' => __( 'Filter marketing and survey notes from the inbox', 'tools-for-woocommerce' ),
                'hide_setup_tasks' => __( 'Hide onboarding task lists', 'tools-for-woocommerce' ),
                'hide_setup_redirect' => __( 'Prevent automatic setup-wizard redirects', 'tools-for-woocommerce' ),
                'hide_footer_prompt' => __( 'Hide the WooCommerce footer review prompt', 'tools-for-woocommerce' ),
            ),
            __( 'WordPress.com and Jetpack', 'tools-for-woocommerce' ) => array(
                'hide_wpcom_column' => __( 'Hide the WordPress.com account column in the user list', 'tools-for-woocommerce' ),
                'hide_wpcom_prompts' => __( 'Hide Jetpack promotional and connection invitations', 'tools-for-woocommerce' ),
                'block_wpcom_connections' => __( 'Prevent new WordPress.com and Jetpack connections', 'tools-for-woocommerce' ),
            ),
            __( 'Navigation', 'tools-for-woocommerce' ) => array(
                'settings_map_menu' => __( 'Show the shop settings overview in the admin menu', 'tools-for-woocommerce' ),
                'split_admin_menu' => __( 'Split the WooCommerce menu into shop and management', 'tools-for-woocommerce' ),
                'hide_marketplace_menu' => __( 'Hide the marketplace entry points', 'tools-for-woocommerce' ),
                'hide_marketing_menu' => __( 'Hide the core marketing entry points', 'tools-for-woocommerce' ),
                'hide_payments_menu' => __( 'Hide payment menus and the payment settings tab', 'tools-for-woocommerce' ),
            ),
            __( 'Order screen', 'tools-for-woocommerce' ) => array(
                'hide_downloads_box' => __( 'Hide download permissions in the order screen (except in download mode)', 'tools-for-woocommerce' ),
                'hide_attribution_box' => __( 'Hide order attribution in the order screen', 'tools-for-woocommerce' ),
                'hide_customer_history_box' => __( 'Hide customer revenue history in the order screen', 'tools-for-woocommerce' ),
            ),
            __( 'Names and appearance', 'tools-for-woocommerce' ) => array(
                'rename_menu' => __( 'Rename the main WooCommerce menu', 'tools-for-woocommerce' ),
                'rename_dashboard' => __( 'Rename core WooCommerce dashboard widgets', 'tools-for-woocommerce' ),
                'rename_admin_texts' => __( 'Replace WooCommerce in PHP-translated admin labels', 'tools-for-woocommerce' ),
            ),
        );
        foreach ( $groups as $heading => $labels ) {
            echo '<fieldset' . ( isset( $labels['hide_marketplace_menu'] ) ? ' id="tfwc-navigation"' : '' ) . '><legend><h2>' . esc_html( $heading ) . '</h2></legend>';
            if ( isset( $labels['rename_menu'] ) ) {
                echo '<p><label for="ddw-twc-label">' . esc_html__( 'Admin name', 'tools-for-woocommerce' ) . '</label> <input type="text" id="ddw-twc-label" name="' . esc_attr( self::OPTION ) . '[admin_label]" value="' . esc_attr( $options['admin_label'] ) . '" maxlength="60" class="regular-text"></p>';
                echo '<p class="description">' . esc_html__( 'The menu, dashboard widgets and admin text use this name when their respective options are enabled.', 'tools-for-woocommerce' ) . '</p>';
            }
            foreach ( $labels as $key => $label ) {
                self::checkbox( $key, $label, $options );
                if ( 'settings_map_menu' === $key ) {
                    echo '<p><label for="ddw-twc-map-menu-label">' . esc_html__( 'Overview menu label', 'tools-for-woocommerce' ) . '</label> <input type="text" id="ddw-twc-map-menu-label" name="' . esc_attr( self::OPTION ) . '[settings_map_menu_label]" value="' . esc_attr( $options['settings_map_menu_label'] ) . '" maxlength="60" class="regular-text" placeholder="' . esc_attr__( 'Shop settings overview', 'tools-for-woocommerce' ) . '"></p>';
                }
                if ( 'split_admin_menu' === $key ) {
                    echo '<p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=tfwc-shop-menus' ) ) . '">' . esc_html__( 'Configure shop menus', 'tools-for-woocommerce' ) . '</a></p>';
                    echo '<p class="description">' . esc_html__( 'Find orders, customers, products and the analytics overview in the main menu. Settings, tools and other add-ons move to the management menu.', 'tools-for-woocommerce' ) . '</p>';
                }
                if ( 'hide_payments_menu' === $key ) {
                    echo '<p class="description">' . esc_html__( 'Hiding payment screens does not disable gateways.', 'tools-for-woocommerce' ) . '</p>';
                }
                if ( 'hide_wpcom_prompts' === $key ) {
                    echo '<p class="description">' . esc_html__( 'Suppresses supported Jetpack promotional messages. Security, connection errors and connection management remain visible.', 'tools-for-woocommerce' ) . '</p>';
                }
                if ( 'block_wpcom_connections' === $key ) {
                    echo '<p class="description">' . esc_html__( 'Blocks new site registrations, account links and reconnections. Existing tokens are kept and existing services are not disconnected. WooPayments, Shipping, Tax and app connections may require this option to be off. WooCommerce.com extension updates are unaffected.', 'tools-for-woocommerce' ) . '</p>';
                }
                if ( 'block_wpcom_connections' === $key && class_exists( 'DDW_TWC_WPCom_Controls', false ) ) {
                    $services = DDW_TWC_WPCom_Controls::dependent_services();
                    if ( $services ) {
                        echo '<p class="description"><strong>' . esc_html__( 'Active services that may need this connection:', 'tools-for-woocommerce' ) . '</strong> ' . esc_html( implode( ', ', $services ) ) . '</p>';
                    }
                }
                if ( 'rename_menu' === $key ) { self::menu_icon_field( $options ); }
            }
            echo '</fieldset>';
        }
    }

    /** Render the menu icon control. */
    private static function menu_icon_field( array $options ): void {
        echo '<fieldset class="ddw-twc-menu-icons"><legend>' . esc_html__( 'Menu icon', 'tools-for-woocommerce' ) . '</legend><div class="ddw-twc-icon-options">';
        foreach ( self::menu_icons() as $value => $label ) {
            echo '<label><input type="radio" name="' . esc_attr( self::OPTION . '[admin_icon]' ) . '" value="' . esc_attr( $value ) . '" ' . checked( $options['admin_icon'], $value, false ) . '><span class="dashicons ' . esc_attr( $value ?: 'dashicons-admin-appearance' ) . '" aria-hidden="true"></span> ' . esc_html( $label ) . '</label>';
        }
        echo '</div></fieldset>';
    }

    /** Render free order and voluntary support settings. */
    private static function offer_fields( array $options ): void {
        DDW_TWC_Guided_Tools::guide( 'offers' );
        echo '<fieldset><legend><h2>' . esc_html__( 'Orders and checkout', 'tools-for-woocommerce' ) . '</h2></legend><p><label for="ddw-twc-mode">' . esc_html__( 'Order mode', 'tools-for-woocommerce' ) . '</label> <select id="ddw-twc-mode" name="' . esc_attr( self::OPTION ) . '[operation_mode]">';
        $modes = array( 'standard' => __( 'Regular WooCommerce sales', 'tools-for-woocommerce' ), 'free_physical' => __( 'Free physical products', 'tools-for-woocommerce' ), 'free_downloads' => __( 'Free downloads', 'tools-for-woocommerce' ) );
        foreach ( $modes as $value => $label ) { echo '<option value="' . esc_attr( $value ) . '" ' . selected( $options['operation_mode'], $value, false ) . '>' . esc_html( $label ) . '</option>'; }
        echo '</select></p><p class="description">' . esc_html__( 'Free modes reject nonzero product prices and order totals and offer no payment gateways. Physical mode requires shipping and an address. Download mode requires virtual, downloadable products and keeps download permissions accessible.', 'tools-for-woocommerce' ) . '</p>';
        foreach ( array( 'checkout_texts' => __( 'Use matching free-order texts in the classic checkout', 'tools-for-woocommerce' ), 'trim_checkout' => __( 'Remove company from the classic checkout; keep phone', 'tools-for-woocommerce' ), 'shipping_notice' => __( 'Show shipping checks for free physical orders in admin', 'tools-for-woocommerce' ) ) as $key => $label ) { self::checkbox( $key, $label, $options ); }
        echo '</fieldset><details><summary>' . esc_html__( 'Before the first order', 'tools-for-woocommerce' ) . '</summary><p>' . esc_html__( 'Set product prices to 0. For physical offers, configure a free shipping method. For downloads, mark products as virtual and downloadable and attach the files.', 'tools-for-woocommerce' ) . '</p><p>' . esc_html__( 'WooCommerce controls the fields and labels in block checkout.', 'tools-for-woocommerce' ) . '</p></details>';
        echo '<fieldset><legend><h2>' . esc_html__( 'Product and checkout captions', 'tools-for-woocommerce' ) . '</h2></legend><p class="description">' . esc_html__( 'Blank keeps the existing text. These captions never change prices, taxes or purchase permissions.', 'tools-for-woocommerce' ) . '</p>';
        foreach ( array( 'free_price_label' => __( 'Zero-price product label', 'tools-for-woocommerce' ), 'free_cart_label' => __( 'Zero-price product button', 'tools-for-woocommerce' ), 'free_order_label' => __( 'Classic free-order button', 'tools-for-woocommerce' ) ) as $key => $label ) { self::text_field( $key, $label, $options ); }
        echo '</fieldset>';
        self::support_fields( $options );
    }

    /** Render catalog settings. */
    private static function catalog_fields( array $options ): void {
        DDW_TWC_Guided_Tools::guide( 'catalog' );
        echo '<fieldset><legend><h2>' . esc_html__( 'Catalog mode', 'tools-for-woocommerce' ) . '</h2></legend><p>' . esc_html__( 'Show products without accepting new storefront orders. Existing orders and customer accounts stay accessible. Clear page caches after changing this mode.', 'tools-for-woocommerce' ) . '</p>';
        self::checkbox( 'catalog_enabled', __( 'Use the shop as a presentation catalog', 'tools-for-woocommerce' ), $options );
        self::checkbox( 'catalog_hide_prices', __( 'Hide displayed product prices', 'tools-for-woocommerce' ), $options );
        self::text_field( 'catalog_price_label', __( 'Hidden price replacement (optional)', 'tools-for-woocommerce' ), $options );
        self::text_field( 'catalog_message', __( 'Catalog explanation (optional)', 'tools-for-woocommerce' ), $options, 'textarea' );
        self::text_field( 'catalog_contact_url', __( 'Inquiry or contact URL (optional)', 'tools-for-woocommerce' ), $options, 'url' );
        self::checkbox( 'catalog_product_context', __( 'Include product details in the inquiry link', 'tools-for-woocommerce' ), $options );
        echo '<p class="description">' . esc_html__( 'Product links pass tfwc_product, tfwc_sku and tfwc_product_url to your contact form. Email links include the details in the message.', 'tools-for-woocommerce' ) . '</p>';
        self::text_field( 'catalog_contact_label', __( 'Contact link label (optional)', 'tools-for-woocommerce' ), $options );
        echo '<p><code>[twc_catalog_notice]</code> ' . esc_html__( 'places this explanation and contact link in a custom layout.', 'tools-for-woocommerce' ) . '</p></fieldset>';
    }

    /** Render cart and order rules. */
    private static function rule_fields( array $options ): void {
        DDW_TWC_Guided_Tools::guide( 'rules' );
        echo '<fieldset><legend><h2>' . esc_html__( 'Rule activation', 'tools-for-woocommerce' ) . '</h2></legend>';
        self::checkbox( 'rules_enabled', __( 'Enable cart and order limits', 'tools-for-woocommerce' ), $options );
        self::checkbox( 'rules_single', __( 'Exactly one item: one product with quantity one in the entire cart and order', 'tools-for-woocommerce' ), $options );
        echo '<p class="description">' . esc_html__( 'Exactly one item overrides the other quantity and value rules. Otherwise, zero means no limit. Amounts use the shop currency and product value after discounts, excluding tax, shipping and fees.', 'tools-for-woocommerce' ) . '</p>';
        echo '</fieldset><fieldset><legend><h2>' . esc_html__( 'Quantity and order value', 'tools-for-woocommerce' ) . '</h2></legend><div class="ddw-twc-field-grid">';
        foreach ( array( 'rules_min_quantity' => __( 'Minimum total quantity', 'tools-for-woocommerce' ), 'rules_max_quantity' => __( 'Maximum total quantity', 'tools-for-woocommerce' ), 'rules_min_line' => __( 'Minimum quantity per product or variation', 'tools-for-woocommerce' ), 'rules_max_line' => __( 'Maximum quantity per product or variation', 'tools-for-woocommerce' ), 'rules_step' => __( 'Quantity increment per product or variation', 'tools-for-woocommerce' ), 'rules_min_amount' => __( 'Minimum product value', 'tools-for-woocommerce' ), 'rules_max_amount' => __( 'Maximum product value', 'tools-for-woocommerce' ) ) as $key => $label ) { self::text_field( $key, $label, $options, 'number' ); }
        echo '</div></fieldset>';
    }

    /** Render voluntary support settings. */
    private static function support_fields( array $options ): void {
        echo '<fieldset><legend><h2>' . esc_html__( 'Voluntary support', 'tools-for-woocommerce' ) . '</h2></legend><p>' . esc_html__( 'Optional information for free offers, such as support for shipping costs or a tip for downloads. No payment is collected and no fee is added to the order.', 'tools-for-woocommerce' ) . '</p>';
        self::checkbox( 'donation_enabled', __( 'Show voluntary support information for free offers', 'tools-for-woocommerce' ), $options );
        self::text_field( 'donation_text', __( 'Support message (blank uses a matching default)', 'tools-for-woocommerce' ), $options, 'textarea' );
        self::text_field( 'donation_url', __( 'External support URL (optional)', 'tools-for-woocommerce' ), $options, 'url' );
        self::text_field( 'donation_label', __( 'Support link label (optional)', 'tools-for-woocommerce' ), $options );
        echo '<fieldset class="ddw-twc-placements"><legend>' . esc_html__( 'Display locations', 'tools-for-woocommerce' ) . '</legend>';
        foreach ( array( 'donation_shop' => __( 'Shop listing', 'tools-for-woocommerce' ), 'donation_product' => __( 'Product page', 'tools-for-woocommerce' ), 'donation_cart' => __( 'Cart', 'tools-for-woocommerce' ), 'donation_checkout' => __( 'Checkout', 'tools-for-woocommerce' ), 'donation_thankyou' => __( 'Order confirmation', 'tools-for-woocommerce' ) ) as $key => $label ) { self::checkbox( $key, $label, $options ); }
        echo '</fieldset><details><summary>' . esc_html__( 'Completed order email', 'tools-for-woocommerce' ) . '</summary>';
        self::checkbox( 'donation_email', __( 'Include a voluntary support message in eligible completion emails', 'tools-for-woocommerce' ), $options );
        self::text_field( 'donation_email_physical', __( 'Email message for physical orders', 'tools-for-woocommerce' ), $options, 'textarea' );
        self::text_field( 'donation_email_downloads', __( 'Email message for downloads', 'tools-for-woocommerce' ), $options, 'textarea' );
        echo '<p class="description">' . esc_html__( 'Leave the email message blank to use the general support message or the default for the order type.', 'tools-for-woocommerce' ) . '</p></details>';
        echo '<p><code>[twc_support_notice]</code> ' . esc_html__( 'places the support message in a custom layout or a Shortcode block.', 'tools-for-woocommerce' ) . '</p></fieldset>';
    }

    private static function quicknav_fields( array $options ): void {
        foreach ( array(
            'quicknav_enabled' => __( 'Show QuickNav in the WordPress toolbar', 'tools-for-woocommerce' ),
            'quicknav_operations' => __( 'Show orders, products, customers and analytics', 'tools-for-woocommerce' ),
            'quicknav_settings' => __( 'Show shop settings and the Email Designer', 'tools-for-woocommerce' ),
            'quicknav_extensions' => __( 'Show links to supported extensions', 'tools-for-woocommerce' ),
            'quicknav_system' => __( 'Show System & Diagnostics (administrators only)', 'tools-for-woocommerce' ),
        ) as $key => $label ) {
            self::checkbox( $key, $label, $options );
        }
        $fallback = $options['rename_menu'] ? $options['admin_label'] : 'WooCommerce';
        echo '<p><label for="tfwc-quicknav-label">' . esc_html__( 'Toolbar menu name', 'tools-for-woocommerce' ) . '</label> <input id="tfwc-quicknav-label" type="text" maxlength="60" name="' . esc_attr( self::OPTION . '[quicknav_label]' ) . '" value="' . esc_attr( $options['quicknav_label'] ) . '" placeholder="' . esc_attr( $fallback ) . '"></p>';
        echo '<fieldset><legend>' . esc_html__( 'Toolbar icon', 'tools-for-woocommerce' ) . '</legend><div class="ddw-twc-icon-options">';
        $icons = array(
            'barcode' => __( 'Barcode', 'tools-for-woocommerce' ),
            'book' => __( 'Book', 'tools-for-woocommerce' ),
            'book-copy' => __( 'Books', 'tools-for-woocommerce' ),
            'boxes' => __( 'Boxes', 'tools-for-woocommerce' ),
            'chart-no-axes-combined' => __( 'Chart', 'tools-for-woocommerce' ),
            'clipboard-list' => __( 'Checklist', 'tools-for-woocommerce' ),
            'credit-card' => __( 'Credit card', 'tools-for-woocommerce' ),
            'disc' => __( 'Disc', 'tools-for-woocommerce' ),
            'file-text' => __( 'Document', 'tools-for-woocommerce' ),
            'headphones' => __( 'Headphones', 'tools-for-woocommerce' ),
            'layers' => __( 'Layers', 'tools-for-woocommerce' ),
            'mail-check' => __( 'Confirmed mail', 'tools-for-woocommerce' ),
            'mail' => __( 'Envelope', 'tools-for-woocommerce' ),
            'package' => __( 'Package', 'tools-for-woocommerce' ),
            'settings' => __( 'Gear', 'tools-for-woocommerce' ),
            'shopping-bag' => __( 'Shopping bag', 'tools-for-woocommerce' ),
            'shopping-cart' => __( 'Shopping cart', 'tools-for-woocommerce' ),
            'store' => __( 'Storefront', 'tools-for-woocommerce' ),
            'tag' => __( 'Tag', 'tools-for-woocommerce' ),
            'tags' => __( 'Tags', 'tools-for-woocommerce' ),
            'truck' => __( 'Truck', 'tools-for-woocommerce' ),
            'workflow' => __( 'Workflow', 'tools-for-woocommerce' ),
        );
        foreach ( $icons as $icon => $title ) {
            printf( '<label><input type="radio" name="%s" value="%s" %s><img width="22" height="22" src="%s" alt=""> %s</label>', esc_attr( self::OPTION . '[quicknav_icon]' ), esc_attr( $icon ), checked( $options['quicknav_icon'], $icon, false ), esc_url( plugins_url( 'assets/quicknav/' . $icon . '.svg', DDW_TWC_FILE ) ), esc_html( $title ) );
        }
        echo '</div></fieldset><section class="ddw-twc-quicknav-products" aria-labelledby="tfwc-product-shortcuts-title"><h3 id="tfwc-product-shortcuts-title">' . esc_html__( 'Product shortcuts', 'tools-for-woocommerce' ) . '</h3>';
        echo '<p class="ddw-twc-toolbar-path">' . esc_html__( 'QuickNav → Products → Shortcuts', 'tools-for-woocommerce' ) . '</p>';
        echo '<p id="tfwc-product-shortcuts-description">' . esc_html__( 'Choose up to 15 products. Everyone who can edit a selected product can reach it here from the WordPress toolbar.', 'tools-for-woocommerce' ) . '</p>';
        echo '<label for="tfwc-quicknav-products">' . esc_html__( 'Search by product name or SKU', 'tools-for-woocommerce' ) . '</label>';
        if ( function_exists( 'wc_get_product' ) ) {
            $name = self::OPTION . '[quicknav_products][]';
            echo '<input type="hidden" name="' . esc_attr( $name ) . '" value=""><div class="ddw-twc-product-picker"><select id="tfwc-quicknav-products" class="wc-product-search" data-action="woocommerce_json_search_products" data-placeholder="' . esc_attr__( 'Search by product name or SKU', 'tools-for-woocommerce' ) . '"><option value=""></option></select></div>';
            echo '<p class="ddw-twc-product-picker-message" role="status" data-limit-message="' . esc_attr__( 'You can select up to 15 products.', 'tools-for-woocommerce' ) . '"></p>';
            echo '<ul class="ddw-twc-product-selection" aria-label="' . esc_attr__( 'Selected products', 'tools-for-woocommerce' ) . '" data-field-name="' . esc_attr( $name ) . '" data-remove-label="' . esc_attr__( 'Remove %s', 'tools-for-woocommerce' ) . '">';
            foreach ( array_filter( array_map( 'absint', explode( ',', $options['quicknav_products'] ) ) ) as $id ) {
                $product = wc_get_product( $id );
                if ( $product && ! $product->is_type( 'variation' ) && current_user_can( 'edit_post', $id ) ) {
                    $label = wp_strip_all_tags( $product->get_formatted_name() );
                    printf( '<li><span>%s</span><button type="button" class="button-link" aria-label="%s"><span aria-hidden="true">×</span></button><input type="hidden" name="%s" value="%d"></li>', esc_html( $label ), esc_attr( sprintf( __( 'Remove %s', 'tools-for-woocommerce' ), $label ) ), esc_attr( $name ), $id );
                }
            }
            echo '</ul>';
        } else {
            echo '<input id="tfwc-quicknav-products" type="text" class="regular-text" name="' . esc_attr( self::OPTION . '[quicknav_products]' ) . '" value="' . esc_attr( $options['quicknav_products'] ) . '">';
        }
        self::checkbox( 'quicknav_product_new_tab', __( 'Open product pages and previews in a new tab', 'tools-for-woocommerce' ), $options );
        echo '</section><section class="ddw-twc-personal-favorites" aria-labelledby="tfwc-personal-favorites-title"><h3 id="tfwc-personal-favorites-title">' . esc_html__( 'Personal menu favorites', 'tools-for-woocommerce' ) . '</h3>';
        echo '<p>' . esc_html__( 'Choose your own QuickNav links to areas such as orders or analytics.', 'tools-for-woocommerce' ) . '</p>';
        if ( class_exists( 'DDW_TWC_QuickNav', false ) && $options['quicknav_enabled'] ) {
            echo '<p><a href="' . esc_url( DDW_TWC_QuickNav::favorites_url() ) . '">' . esc_html__( 'Edit my menu favorites', 'tools-for-woocommerce' ) . '</a></p>';
        }
        echo '</section>';
    }

    private static function email_fields( array $options ): void {
        echo '<fieldset><legend><h2>' . esc_html__( 'Email preview', 'tools-for-woocommerce' ) . '</h2></legend>';
        self::checkbox( 'preview_real_orders', __( 'Use real order data in the email preview', 'tools-for-woocommerce' ), $options );
        self::checkbox( 'preview_external_images', __( 'Allow external images in the email preview', 'tools-for-woocommerce' ), $options );
        echo '</fieldset><fieldset><legend><h2>' . esc_html__( 'Recovery emails', 'tools-for-woocommerce' ) . '</h2></legend>';
        self::checkbox( 'recovery_branding', __( 'Use the published Email Designer style for recovery emails', 'tools-for-woocommerce' ), $options );
        echo '</fieldset>';
    }

    /** Render uninstall settings. */
    private static function management_fields( array $options ): void {
        echo '<fieldset><legend><h2>' . esc_html__( 'Data retention', 'tools-for-woocommerce' ) . '</h2></legend>';
        self::checkbox( 'delete_data', __( 'Delete this plugin’s website settings on uninstall (products and orders are always kept)', 'tools-for-woocommerce' ), $options );
        echo '</fieldset>';
    }
    /**
     * Render one labeled scalar settings input.
     * @param string $key Schema key.
     * @param string $label Translated label.
     * @param array $options Effective values.
     * @param string $type Text, URL, number or textarea.
     * @return void
     */
    public static function text_field( string $key, string $label, array $options, string $type = 'text' ): void {
        $name = self::OPTION . '[' . $key . ']'; $id = 'ddw-twc-' . $key;
        echo '<p><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><br>';
        if ( 'textarea' === $type ) { echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="3" maxlength="4000" class="large-text">' . esc_textarea( $options[$key] ) . '</textarea>'; }
        else { echo '<input id="' . esc_attr( $id ) . '" type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $options[$key] ) . '" class="regular-text"' . ( 'number' === $type ? ' min="' . ( 'rules_step' === $key ? '1' : '0' ) . '" step="' . ( str_contains( $key, 'amount' ) ? 'any' : '1' ) . '"' : '' ) . '>'; }
        echo '</p>';
    }
    /** Render manual JSON transfer forms outside the primary settings form. @return void */
    public static function transfer_form(): void {
        echo '<section class="ddw-twc-transfer" aria-labelledby="ddw-twc-transfer-title"><h3 id="ddw-twc-transfer-title">' . esc_html__( 'Transfer settings', 'tools-for-woocommerce' ) . '</h3><p>' . esc_html__( 'Choose which TfWC settings to export or paste a configuration to review its import. The transfer includes plugin settings only.', 'tools-for-woocommerce' ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ddw_twc_export">';
        wp_nonce_field( 'ddw_twc_export' );
        echo '<label for="ddw-twc-export-scope">' . esc_html__( 'Export scope', 'tools-for-woocommerce' ) . '</label> <select id="ddw-twc-export-scope" name="scope">';
        foreach ( self::transfer_scopes() as $value => $label ) {
            echo '<option value="' . esc_attr( $value ) . '">' . esc_html( $label ) . '</option>';
        }
        echo '</select>';
        submit_button( __( 'Export settings', 'tools-for-woocommerce' ), 'secondary' );
        echo '</form><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ddw_twc_import">';
        wp_nonce_field( 'ddw_twc_import' );
        echo '<p><label for="ddw-twc-import">' . esc_html__( 'Exported settings JSON', 'tools-for-woocommerce' ) . '</label><textarea id="ddw-twc-import" name="configuration" class="large-text code" rows="5" required></textarea></p>';
        echo '<label for="ddw-twc-import-scope">' . esc_html__( 'Import scope', 'tools-for-woocommerce' ) . '</label> <select id="ddw-twc-import-scope" name="scope">';
        echo '<option value="file">' . esc_html__( 'Use the scope in the file', 'tools-for-woocommerce' ) . '</option>';
        foreach ( self::transfer_scopes() as $value => $label ) {
            echo '<option value="' . esc_attr( $value ) . '">' . esc_html( $label ) . '</option>';
        }
        echo '</select>';
        submit_button( __( 'Review import', 'tools-for-woocommerce' ), 'secondary' );
        echo '</form></section>';
    }

    private static function transfer_scopes(): array {
        return array(
            'all' => __( 'All TfWC settings including Email Designer', 'tools-for-woocommerce' ),
            'settings' => __( 'TfWC settings without Email Designer', 'tools-for-woocommerce' ),
            'email' => __( 'Email Designer only', 'tools-for-woocommerce' ),
        );
    }

    public static function export_settings(): void {
        if ( ! current_user_can( 'manage_options' ) ) { wp_die( '', '', array( 'response' => 403 ) ); }
        check_admin_referer( 'ddw_twc_export' );
        $scope = isset( $_POST['scope'] ) && is_string( $_POST['scope'] ) ? sanitize_key( wp_unslash( $_POST['scope'] ) ) : 'settings';
        if ( ! isset( self::transfer_scopes()[ $scope ] ) ) { wp_die( '', '', array( 'response' => 400 ) ); }
        $data = array( 'plugin' => 'tools-for-woocommerce', 'schema' => 2, 'scope' => $scope );
        if ( 'email' !== $scope ) { $data['settings'] = self::options(); }
        if ( 'settings' !== $scope ) {
            $data['email'] = DDW_TWC_Email_Designer::export_state();
        }
        nocache_headers();
        header( 'Content-Type: application/json; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="tools-for-woocommerce-' . $scope . '.json"' );
        echo wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
        exit;
    }

    public static function import_settings(): void {
        if ( ! current_user_can( 'manage_options' ) ) { wp_die( '', '', array( 'response' => 403 ) ); }
        check_admin_referer( 'ddw_twc_import' );
        $raw = isset( $_POST['configuration'] ) && is_string( $_POST['configuration'] ) ? wp_unslash( $_POST['configuration'] ) : '';
        $data = strlen( $raw ) <= 4194304 ? json_decode( $raw, true, 20 ) : null;
        $schema = $data['schema'] ?? null;
        $scope = 1 === $schema ? 'settings' : ( $data['scope'] ?? null );
        $scopes = self::transfer_scopes();
        if ( ! is_array( $data ) || 'tools-for-woocommerce' !== ( $data['plugin'] ?? null ) || ! in_array( $schema, array( 1, 2 ), true ) || ! is_string( $scope ) || ! isset( $scopes[ $scope ] )
            || ( 'email' !== $scope && ( ! is_array( $data['settings'] ?? null ) || array_diff_key( $data['settings'], self::defaults() ) ) )
            || ( 'settings' !== $scope && ! DDW_TWC_Email_Designer::valid_transfer( $data['email'] ?? null ) ) ) {
            wp_die( esc_html__( 'This is not a supported Tools for WooCommerce settings export.', 'tools-for-woocommerce' ), '', array( 'response' => 400 ) );
        }
        $requested = isset( $_POST['scope'] ) && is_string( $_POST['scope'] ) ? sanitize_key( wp_unslash( $_POST['scope'] ) ) : 'file';
        if ( 'file' !== $requested && ( ! isset( $scopes[ $requested ] ) || ( 'all' !== $scope && $scope !== $requested ) ) ) {
            wp_die( esc_html__( 'The file does not contain the selected settings.', 'tools-for-woocommerce' ), '', array( 'response' => 400 ) );
        }
        $scope = 'file' === $requested ? $scope : $requested;
        $settings = 'email' === $scope ? null : self::normalize( $data['settings'] );
        if ( is_array( $settings ) ) { $settings['summary_digest']['enabled'] = false; $settings['google_feed']['enabled'] = false; }
        if ( null !== $settings && ( $conflict = self::conflict( $settings ) ) ) { wp_die( esc_html( $conflict ), '', array( 'response' => 400 ) ); }
        if ( ! isset( $_POST['confirm_transfer'] ) ) {
            ob_start();
            echo '<h1>' . esc_html__( 'Review import', 'tools-for-woocommerce' ) . '</h1><p>' . esc_html( $scopes[ $scope ] ) . '</p>';
            if ( null !== $settings ) { echo '<p>' . esc_html__( 'The included plugin settings replace the current settings.', 'tools-for-woocommerce' ) . '</p>'; }
            if ( 'settings' !== $scope ) {
                $email = $data['email'];
                if ( $email ) {
                    echo '<p>' . esc_html__( 'The imported design replaces the current draft. The active email design stays in use.', 'tools-for-woocommerce' ) . '</p>';
                    echo '<ul>';
                    if ( isset( $email['draft'] ) ) { echo '<li>' . esc_html__( 'Includes the source draft.', 'tools-for-woocommerce' ) . '</li>'; }
                    if ( isset( $email['live'] ) ) { echo '<li>' . esc_html__( 'Includes the source’s published version for preview.', 'tools-for-woocommerce' ) . '</li>'; }
                    $encoded = wp_json_encode( $email, JSON_UNESCAPED_SLASHES );
                    if ( is_string( $encoded ) && preg_match( '~https?://~i', $encoded ) ) {
                        echo '<li>' . esc_html__( 'Contains fixed URLs. Check links and reselect any source-site logos in the target Media Library.', 'tools-for-woocommerce' ) . '</li>';
                    }
                    if ( is_string( $encoded ) && preg_match( '/\{seite-[^{}:]+:[0-9]+/', $encoded ) ) {
                        echo '<li>' . esc_html__( 'Contains tags with page IDs. Check the target pages before publishing.', 'tools-for-woocommerce' ) . '</li>';
                    }
                    echo '</ul>';
                } else {
                    echo '<p>' . esc_html__( 'This file contains no saved email design.', 'tools-for-woocommerce' ) . '</p>';
                }
            }
            echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ddw_twc_import"><input type="hidden" name="confirm_transfer" value="1"><input type="hidden" name="scope" value="' . esc_attr( $scope ) . '"><textarea hidden name="configuration">' . esc_textarea( $raw ) . '</textarea>';
            wp_nonce_field( 'ddw_twc_import' );
            submit_button( __( 'Apply import', 'tools-for-woocommerce' ) );
            echo '</form><p><a href="' . esc_url( self::tab_url( 'management' ) ) . '">' . esc_html__( 'Cancel', 'tools-for-woocommerce' ) . '</a></p>';
            wp_die( ob_get_clean(), esc_html__( 'Review import', 'tools-for-woocommerce' ), array( 'response' => 200 ) );
        }
        $result = DDW_TWC_Write_Lock::run( static fn() => self::apply_transfer( $settings, 'settings' === $scope ? array() : $data['email'] ) );
        if ( is_wp_error( $result ) ) {
            wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 500 ) );
        }
        add_settings_error( 'general', 'settings_updated', __( 'Settings saved.', 'tools-for-woocommerce' ), 'success' );
        set_transient( 'settings_errors', get_settings_errors(), 30 );
        wp_safe_redirect( 'settings' !== $scope && $data['email'] && has_action( 'admin_menu', array( DDW_TWC_Email_Designer::class, 'menu' ) ) ? DDW_TWC_Email_Designer::url() : add_query_arg( 'settings-updated', 'true', self::tab_url( 'management' ) ) );
        exit;
    }
    public static function enable_preview_option( string $key ): bool|WP_Error {
        if ( ! in_array( $key, array( 'preview_real_orders', 'preview_external_images' ), true ) ) {
            return new WP_Error( 'ddw_twc_preview_option', __( 'Invalid preview option.', 'tools-for-woocommerce' ), array( 'status' => 400 ) );
        }
        return DDW_TWC_Write_Lock::run( static fn() => self::persist( array_replace( self::options(), array( $key => true ) ) ) );
    }

    private static function persist( $settings ): bool {
        update_option( self::OPTION, $settings );
        return get_option( self::OPTION, null ) === $settings;
    }

    private static function apply_transfer( ?array $settings, array $email ): true|WP_Error {
        $previous = get_option( self::OPTION, null );
        if ( null !== $settings && ! self::persist( $settings ) ) {
            return new WP_Error( 'ddw_twc_settings_write', __( 'Could not save the shop settings.', 'tools-for-woocommerce' ) );
        }
        if ( DDW_TWC_Email_Designer::import_draft( $email ) ) { return true; }

        if ( null !== $settings ) {
            // Avoid restoring over a different value saved since the import began.
            if ( get_option( self::OPTION, null ) !== $settings ) {
                return new WP_Error( 'ddw_twc_import_rollback', __( 'The email design could not be imported. Check the current shop settings before retrying.', 'tools-for-woocommerce' ) );
            }
            if ( $previous === $settings ) {
                $restored = true;
            } elseif ( null === $previous ) {
                delete_option( self::OPTION );
                $restored = null === get_option( self::OPTION, null );
            } else {
                $restored = self::persist( $previous );
            }
            if ( ! $restored ) {
                return new WP_Error( 'ddw_twc_import_rollback', __( 'The email design could not be imported. Check the current shop settings before retrying.', 'tools-for-woocommerce' ) );
            }
        }
        return new WP_Error( 'ddw_twc_email_write', __( 'Could not save the email design.', 'tools-for-woocommerce' ) );
    }

    /** Render the shared page heading before WordPress admin notices. */
    public static function header( string $section = '' ): void {
        $title = 'Tools for WooCommerce';
        if ( '' !== $section ) { $title .= ' · ' . $section; }
        echo '<header class="ddw-twc-header"><img src="' . esc_url( plugins_url( 'assets/artwork/icon.svg', DDW_TWC_FILE ) ) . '" width="64" height="64" alt=""><div><h1 class="wp-heading-inline">' . esc_html( $title ) . '</h1><p>' . esc_html__( 'More clarity in your shop.', 'tools-for-woocommerce' ) . '</p></div></header><hr class="wp-header-end">';
    }

    /**
     * Render the localized project footer and accessible local changelog dialog.
     * @return void
     */
    public static function footer() {
        require_once __DIR__ . '/deckerweb-changelog-v1.php';
        $lang = self::language();
        $file = 'docs/changelog' . ( 'de' === $lang ? '-de' : '' ) . '.txt';
        $url = plugins_url( $file, DDW_TWC_FILE );
        $wiki = 'https://github.com/deckerweb/tools-for-woocommerce/wiki/' . ( 'de' === $lang ? 'Home-de' : 'Home' );
        echo '<footer class="ddw-twc-footer" aria-label="' . esc_attr__( 'Plugin information', 'tools-for-woocommerce' ) . '"><div><strong>Tools for WooCommerce</strong> <span>' . esc_html__( 'Version', 'tools-for-woocommerce' ) . ' ' . esc_html( DDW_TWC_VERSION ) . '</span> · <a href="' . esc_url( $url ) . '" id="ddw-twc-history" aria-haspopup="dialog" aria-controls="ddw-twc-dialog">' . esc_html__( 'Changelog', 'tools-for-woocommerce' ) . '</a> · <a href="' . esc_url( $wiki ) . '">' . esc_html__( 'Documentation', 'tools-for-woocommerce' ) . '</a><p>' . esc_html__( 'More clarity in your shop.', 'tools-for-woocommerce' ) . '</p></div><div><span>© 2026 <a href="https://deckerwebplugins.com/' . ( 'de' === $lang ? 'de/' : 'en/' ) . '" target="_blank" rel="noopener noreferrer">David Decker – DECKERWEB</a></span><a href="https://deckerwebplugins.com/' . ( 'de' === $lang ? 'de/plugins/tools-for-woocommerce/' : 'en/plugins/tools-for-woocommerce/' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Plugin website', 'tools-for-woocommerce' ) . '</a><a href="https://github.com/deckerweb/tools-for-woocommerce" target="_blank" rel="noopener noreferrer">GitHub</a><a href="' . esc_url( 'https://deckerwebplugins.com/' . $lang . '/newsletter/?source=tools-for-woocommerce&platform=website&lang=' . $lang ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Newsletter', 'tools-for-woocommerce' ) . '</a></div></footer>';
        echo '<dialog hidden id="ddw-twc-dialog" aria-labelledby="ddw-twc-dialog-title"><header><h2 id="ddw-twc-dialog-title">' . esc_html__( 'Changelog', 'tools-for-woocommerce' ) . '</h2><form method="dialog"><button type="submit" class="button" id="ddw-twc-dialog-close" autofocus>' . esc_html__( 'Close', 'tools-for-woocommerce' ) . '</button></form></header>';
        $text = file_get_contents( dirname( __DIR__ ) . '/' . $file );
        echo '<div class="ddw-changelog-content">' . wp_kses_post( Deckerweb_Changelog_Renderer_V1::render( $text ) ) . '</div>';
        echo '</dialog>';
    }
}
}
