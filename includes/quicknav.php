<?php
/** Capability-aware WooCommerce toolbar navigation. */
defined( 'ABSPATH' ) || exit;

final class DDW_TWC_QuickNav {
    private const ROOT = 'tfwc-quicknav';
    private const FAVORITES_PAGE = 'tfwc-menu-favorites';

    public static function register(): void {
        add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
        add_action( 'wp_enqueue_scripts', array( self::class, 'assets' ) );
        add_action( 'admin_bar_menu', array( self::class, 'menu' ), 85 );
        add_action( 'show_user_profile', array( self::class, 'profile' ) );
        add_action( 'admin_menu', array( self::class, 'register_favorites_page' ) );
        add_action( 'admin_post_tfwc_save_favorites', array( self::class, 'handle_save' ) );
    }

    public static function assets(): void {
        if ( is_admin_bar_showing() && DDW_TWC_Commerce::enabled( 'quicknav_enabled' ) && ( current_user_can( 'edit_products' ) || current_user_can( 'manage_woocommerce' ) || current_user_can( 'edit_shop_orders' ) ) ) {
            wp_enqueue_style( 'tfwc-quicknav', plugins_url( 'assets/quicknav.css', DDW_TWC_FILE ), array(), DDW_TWC_VERSION . '.' . filemtime( dirname( DDW_TWC_FILE ) . '/assets/quicknav.css' ) );
        }
    }

    /** Count registered order statuses using WooCommerce's active datastore/cache.
     * @return array<string,int> Nonempty status counts, excluding internal drafts.
     */
    public static function order_counts(): array {
        $counts = array();
        $native = \Automattic\WooCommerce\Utilities\OrderUtil::get_count_for_type( 'shop_order' );
        foreach ( wc_get_order_statuses() as $status => $label ) {
            $object = get_post_status_object( $status );
            if ( ! $object || ! $object->show_in_admin_status_list ) { continue; }
            $count = (int) apply_filters( 'woocommerce_shop_order_list_table_order_count', (int) ( $native[$status] ?? 0 ), array( $status ) );
            if ( $count > 0 ) { $counts[$status] = $count; }
        }
        return $counts;
    }

    private static function items(): array {
        $items = array();
        if ( current_user_can( 'edit_shop_orders' ) ) {
            $hpos = wc_get_container()->get( Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController::class )->custom_orders_table_usage_is_enabled();
            $orders_url = admin_url( $hpos ? 'admin.php?page=wc-orders' : 'edit.php?post_type=shop_order' );
            $items['orders'] = array( __( 'Orders', 'woocommerce' ), $orders_url );
            $counts = self::order_counts();
            $items['order-list'] = array( __( 'All orders', 'tools-for-woocommerce' ) . ' (' . number_format_i18n( array_sum( array_filter( $counts, static fn( $status ) => (bool) get_post_status_object( $status )->show_in_admin_all_list, ARRAY_FILTER_USE_KEY ) ) ) . ')', $orders_url, 'orders' );
            foreach ( wc_get_order_statuses() as $status => $label ) {
                if ( empty( $counts[$status] ) ) { continue; }
                $items[ 'order-status-' . sanitize_key( $status ) ] = array( $label . ' (' . number_format_i18n( $counts[$status] ) . ')', add_query_arg( $hpos ? 'status' : 'post_status', $status, $orders_url ), 'orders' );
            }
        }
        if ( current_user_can( 'edit_shop_orders' ) || current_user_can( 'edit_products' ) || current_user_can( 'manage_woocommerce' ) ) {
            self::shop_pages( $items );
        }
        if ( current_user_can( 'edit_products' ) ) {
            $items['products'] = array( __( 'Products', 'woocommerce' ), 'edit.php?post_type=product' );
            $items['product-list'] = array( __( 'All products', 'woocommerce' ), 'edit.php?post_type=product', 'products' );
            if ( current_user_can( get_post_type_object( 'product' )->cap->create_posts ) ) {
                $items['product-new'] = array( __( 'Add new product', 'woocommerce' ), 'post-new.php?post_type=product', 'products' );
            }
            $ids = array_filter( array_map( 'absint', explode( ',', DDW_TWC_Settings::options()['quicknav_products'] ) ) );
            if ( $ids ) {
                _prime_post_caches( $ids, false, false );
                foreach ( $ids as $id ) {
                    if ( 'product' === get_post_type( $id ) && 'trash' !== get_post_status( $id ) && current_user_can( 'edit_post', $id ) ) {
                        $items[ 'product-' . $id ] = array( get_the_title( $id ), 'post.php?post=' . $id . '&action=edit', 'important-products', $id );
                    }
                }
                if ( count( array_filter( $items, static fn( $item ) => 'important-products' === ( $item[2] ?? '' ) ) ) ) {
                    $items['important-products'] = array( __( 'Shortcuts', 'tools-for-woocommerce' ), '', 'products' );
                }
            }
        }
        foreach ( get_object_taxonomies( 'product', 'objects' ) as $taxonomy ) {
            if ( $taxonomy->show_ui && ! str_starts_with( $taxonomy->name, 'pa_' ) && current_user_can( $taxonomy->cap->manage_terms ) ) {
                $items[ 'taxonomy-' . $taxonomy->name ] = array( $taxonomy->labels->menu_name, 'edit-tags.php?post_type=product&taxonomy=' . rawurlencode( $taxonomy->name ), 'taxonomies' );
            }
        }
        if ( current_user_can( 'manage_product_terms' ) ) {
            $items['attributes'] = array( __( 'Attributes', 'woocommerce' ), 'edit.php?post_type=product&page=product_attributes', 'taxonomies' );
        }
        if ( isset( $items['attributes'] ) || array_filter( array_keys( $items ), static fn( $key ) => str_starts_with( $key, 'taxonomy-' ) ) ) {
            $items['taxonomies'] = array( __( 'Product organization', 'tools-for-woocommerce' ), '' );
        }
        foreach ( array( 'products', 'taxonomies' ) as $parent ) {
            if ( isset( $items[ $parent ] ) ) {
                self::addon_items( $items, $parent );
            }
        }
        if ( current_user_can( 'view_woocommerce_reports' ) && Automattic\WooCommerce\Utilities\FeaturesUtil::feature_is_enabled( 'analytics' ) ) {
            $items['analytics'] = array( __( 'Analytics', 'woocommerce' ), 'admin.php?page=wc-admin&path=/analytics/overview' );
            foreach ( Automattic\WooCommerce\Internal\Admin\Analytics::get_report_pages() as $report ) {
                $route = $report['path'] ?? '';
                if ( 'woocommerce-analytics' !== ( $report['parent'] ?? '' ) || ! is_string( $route ) || ! preg_match( '~^/analytics/[a-z0-9_-]+$~', $route ) ) { continue; }
                if ( ! current_user_can( $report['capability'] ?? ( '/analytics/settings' === $route ? 'manage_woocommerce' : 'view_woocommerce_reports' ) ) ) { continue; }
                $items[ 'analytics-' . basename( $route ) ] = array( wp_strip_all_tags( $report['title'] ), 'admin.php?page=wc-admin&path=' . $route, 'analytics' );
            }
        }
        if ( current_user_can( 'manage_woocommerce' ) ) {
            $items['overview'] = array( __( 'Shop settings', 'tools-for-woocommerce' ), 'admin.php?page=tfwc-settings-map' );
            if ( current_user_can( 'manage_options' ) ) {
                $items['tfwc-settings'] = array( __( 'TfWC settings', 'tools-for-woocommerce' ), DDW_TWC_Settings::url() );
                $items['designer'] = array( __( 'Email Designer', 'tools-for-woocommerce' ), 'admin.php?page=tfwc-email-designer' );
            }
            $items['customers'] = array( __( 'Customers', 'woocommerce' ), DDW_TWC_Commerce::enabled( 'customers_enabled' ) ? 'admin.php?page=tfwc-customers' : 'admin.php?page=wc-admin&path=/customers' );
            $items['shipping'] = array( __( 'Shipping', 'woocommerce' ), 'admin.php?page=wc-settings&tab=shipping' );
            if ( ! DDW_TWC_Commerce::enabled( 'hide_payments_menu' ) ) {
                $items['payments'] = array( __( 'Payments', 'woocommerce' ), 'admin.php?page=wc-settings&tab=checkout' );
            }
            if ( defined( 'WC_GERMANIZED_ABSPATH' ) ) {
                $items['germanized'] = array( 'Germanized', 'admin.php?page=wc-settings&tab=germanized' );
            }
            if ( defined( 'WC_GERMANIZED_PRO_ABSPATH' ) ) {
                $items['germanized-pro'] = array( 'Germanized Pro', 'admin.php?page=wc-settings&tab=germanized-storeabill', 'germanized' );
            }
            self::commerce_sections( $items );
            if ( is_admin() ) {
                DDW_TWC_Settings::read_wc_navigation( static function () use ( &$items ): void {
                    self::woocommerce_sections( $items );
                } );
            }
            if ( class_exists( 'Cartflows_Ca_Email_Templates', false ) ) {
                $base = 'admin.php?page=woo-cart-abandonment-recovery';
                $items['recovery'] = array( __( 'Recovery emails', 'tools-for-woocommerce' ), $base );
                $items['recovery-follow-up'] = array( __( 'Follow-up emails', 'tools-for-woocommerce' ), $base . '&path=follow-up', 'recovery' );
                $items['recovery-settings'] = array( __( 'Settings', 'tools-for-woocommerce' ), $base . '&path=settings', 'recovery' );
                $items['recovery-integrations'] = array( __( 'Integrations', 'tools-for-woocommerce' ), $base . '&path=integrations', 'recovery' );
            }
        }
        $pdf = function_exists( 'WPO_WCPDF' ) ? WPO_WCPDF() : null;
        $pdf_settings = $pdf->settings ?? null;
        if ( is_object( $pdf_settings ) && is_callable( array( $pdf_settings, 'user_can_manage_settings' ) ) && $pdf_settings->user_can_manage_settings() ) {
            self::document_sections( $items, $pdf_settings, $pdf->documents ?? null );
        }
        if ( defined( 'CARTFLOWS_FILE' ) && current_user_can( 'cartflows_manage_flows_steps' ) ) {
            $base = 'admin.php?page=cartflows';
            $items['cartflows'] = array( 'CartFlows', $base );
            $items['cartflows-flows'] = array( __( 'Funnels', 'cartflows' ), $base . '&path=flows', 'cartflows' );
            $items['cartflows-checkout'] = array( __( 'Store Checkout', 'cartflows' ), $base . '&path=store-checkout', 'cartflows' );
            $items['cartflows-analytics'] = array( __( 'Analytics', 'cartflows' ), $base . '&path=analytics', 'cartflows' );
            if ( current_user_can( 'manage_options' ) ) {
                $items['cartflows-settings'] = array( __( 'Settings', 'cartflows' ), $base . '&path=settings', 'cartflows' );
            }
        }

        $options = DDW_TWC_Settings::options();
        if ( $options['quicknav_system'] && DDW_TWC_System_Navigation::allowed() ) {
            $items['system'] = array( __( 'System & Diagnostics', 'tools-for-woocommerce' ), admin_url( 'admin.php?page=wc-status' ) );
            $items = array_merge( $items, DDW_TWC_System_Navigation::links() );
        }
        return array_filter( $items, static function ( string $key ) use ( $items, $options ): bool {
            while ( isset( $items[$key][2] ) ) {
                $key = $items[$key][2];
            }
            return 'system' === $key ? $options['quicknav_system'] : $options[ 'quicknav_' . self::group( $key ) ];
        }, ARRAY_FILTER_USE_KEY );
    }

    private static function shop_pages( array &$items ): void {
        $pages = array(
            'shop' => __( 'Shop', 'woocommerce' ),
            'myaccount' => __( 'My account', 'woocommerce' ),
            'cart' => __( 'Cart', 'woocommerce' ),
            'checkout' => __( 'Checkout', 'woocommerce' ),
        );
        foreach ( $pages as $page => $label ) {
            $page_id = wc_get_page_id( $page );
            if ( $page_id <= 0 ) { continue; }
            $post = get_post( $page_id );
            if ( ! $post || ! is_post_publicly_viewable( $post ) || 'page' !== $post->post_type ) { continue; }
            $url = wc_get_page_permalink( $page );
            if ( ! $url ) { continue; }

            $key = 'shop-page-' . $page;
            $items['shop-pages'] = array( __( 'Shop pages', 'tools-for-woocommerce' ), '' );
            $items[$key] = array( $label, $url, 'shop-pages' );
            $items[ $key . '-view' ] = array( __( 'View', 'tools-for-woocommerce' ), $url, $key );
            $edit = get_edit_post_link( $post, 'raw' );
            if ( $edit ) {
                $items[ $key . '-edit' ] = array( __( 'Edit', 'tools-for-woocommerce' ), $edit, $key );
            }
            if ( 'myaccount' !== $page ) { continue; }

            $endpoints = array(
                'orders' => __( 'Orders', 'woocommerce' ),
                'downloads' => __( 'Downloads', 'woocommerce' ),
                'edit-address' => __( 'Addresses', 'woocommerce' ),
                'payment-methods' => __( 'Payment methods', 'woocommerce' ),
                'edit-account' => __( 'Account details', 'woocommerce' ),
            );
            $registered = WC()->query->get_query_vars();
            foreach ( $endpoints as $endpoint => $title ) {
                if ( empty( $registered[$endpoint] ) ) { continue; }
                $items[ $key . '-' . $endpoint ] = array( $title, wc_get_endpoint_url( $endpoint, '', $url ), $key );
            }
        }
    }

    private static function section_links( array &$items, string $parent, array $sections, string $base, string $argument = 'section', int $limit = 8 ): void {
        $sections = array_filter( $sections, static fn( $title, $key ) => is_string( $title ) && ( '' === $key || preg_match( '/^[a-z0-9_-]+$/D', (string) $key ) ), ARRAY_FILTER_USE_BOTH );
        if ( count( $sections ) > $limit ) { return; }
        foreach ( $sections as $key => $title ) {
            $items[ $parent . '-' . ( '' === $key ? 'overview' : $key ) ] = array( wp_strip_all_tags( $title ), '' === $key ? $base : add_query_arg( $argument, $key, $base ), $parent );
        }
    }

    private static function commerce_sections( array &$items ): void {
        $shipping = array(
            '' => __( 'Shipping zones', 'woocommerce' ),
            'options' => __( 'Shipping settings', 'woocommerce' ),
            'classes' => __( 'Classes', 'woocommerce' ),
        );
        $methods = WC()->shipping()->get_shipping_methods();
        if ( isset( $methods['pickup_location'] ) && $methods['pickup_location']->has_settings() ) {
            $shipping['pickup_location'] = __( 'Local pickup', 'woocommerce' );
        }
        self::section_links( $items, 'shipping', $shipping, admin_url( $items['shipping'][1] ) );

        if ( ! isset( $items['payments'] ) ) { return; }
        $gateways = array( '' => __( 'Overview', 'woocommerce' ) );
        foreach ( WC()->payment_gateways()->payment_gateways() as $gateway ) {
            if ( 'yes' === $gateway->enabled && $gateway->get_form_fields() ) {
                $gateways[ $gateway->id ] = $gateway->get_method_title();
            }
        }
        if ( count( $gateways ) > 6 ) { $gateways = array_slice( $gateways, 0, 1, true ); }
        self::section_links( $items, 'payments', $gateways, admin_url( $items['payments'][1] ) );
    }

    private static function woocommerce_sections( array &$items ): void {
        require_once WC_ABSPATH . 'includes/admin/class-wc-admin-settings.php';
        $overview = array();
        foreach ( WC_Admin_Settings::get_settings_pages() as $page ) {
            if ( ! is_callable( array( $page, 'get_id' ) ) || ! is_callable( array( $page, 'get_sections' ) ) ) { continue; }
            $tab = $page->get_id();
            $base = admin_url( 'admin.php?page=wc-settings&tab=' . rawurlencode( $tab ) );
            if ( is_a( $page, '\\Vendidero\\Shiptastic\\Admin\\Tabs\\Tabs' ) && current_user_can( 'manage_woocommerce' ) ) {
                self::shiptastic_sections( $items, $page );
            }
            if ( is_a( $page, 'WC_GZD_Settings_Germanized' ) && isset( $items['germanized'] ) ) {
                foreach ( $page->get_tabs() as $module ) {
                    $name = $module->get_name();
                    if ( $module->hide_from_main_panel() || $module->needs_install() ) { continue; }
                    if ( 'shiptastic' === $name ) { continue; }
                    $key = 'germanized-' . sanitize_key( $name );
                    $items[$key] = array( 'storeabill' === $name ? 'Germanized Pro' : wp_strip_all_tags( $module->get_label() ), $module->get_link(), 'germanized' );
                    if ( is_callable( array( $module, 'get_sections' ) ) ) {
                        self::section_links( $items, $key, $module->get_sections(), $module->get_link() );
                        if ( 'storeabill' === $name ) {
                            foreach ( array( 'packing_slips', 'commercial_invoices' ) as $section ) {
                                $node = $key . '-' . $section;
                                if ( isset( $items[$node] ) ) { $items[$node][1] = DDW_TWC_Germanized_PDF::settings_url( $section, $items[$node][1] ); }
                            }
                        }
                    }
                }
            } elseif ( in_array( $tab, array( 'general', 'products', 'tax', 'account', 'email', 'integration', 'advanced' ), true ) ) {
                $overview[$tab] = array( $base, $page );
            }
        }
        $tabs = apply_filters( 'woocommerce_settings_tabs_array', array() );
        foreach ( array_intersect_key( $overview, $tabs ) as $tab => [ $base, $page ] ) {
            $key = 'overview-' . $tab;
            $items[$key] = array( wp_strip_all_tags( $tabs[$tab] ), $base, 'overview' );
            $sections = $page->get_sections();
            if ( count( $sections ) > 1 ) { self::section_links( $items, $key, $sections, $base ); }
        }
    }

    /** Expose available native Shiptastic tabs and their bounded sections.
     * @param array $items Toolbar entries to extend.
     * @param object $page Registered Shiptastic settings page.
     * @return void
     */
    private static function shiptastic_sections( array &$items, object $page ): void {
        if ( ! is_callable( array( $page, 'get_tabs' ) ) ) { return; }
        $items['shiptastic'] = array( __( 'Shiptastic (Shipping)', 'tools-for-woocommerce' ), admin_url( 'admin.php?page=wc-settings&tab=shiptastic' ) );
        foreach ( $page->get_tabs() as $module ) {
            if ( ! is_object( $module ) || ! is_callable( array( $module, 'get_url' ) ) || ! is_callable( array( $module, 'get_name' ) ) || ! is_callable( array( $module, 'get_label' ) ) ) { continue; }
            if ( ( is_callable( array( $module, 'hide_from_main_panel' ) ) && $module->hide_from_main_panel() ) || ( is_callable( array( $module, 'needs_install' ) ) && $module->needs_install() ) ) { continue; }
            $name = $module->get_name();
            if ( ! is_string( $name ) || ! preg_match( '/^[a-z0-9_-]+$/D', $name ) ) { continue; }
            $key = 'shiptastic-' . $name;
            $items[$key] = array( wp_strip_all_tags( $module->get_label() ), $module->get_url(), 'shiptastic' );
            if ( is_callable( array( $module, 'get_sections' ) ) ) {
                $sections = $module->get_sections();
                if ( is_array( $sections ) && count( $sections ) > 1 ) { self::section_links( $items, $key, $sections, $module->get_url() ); }
            }
        }
    }

    private static function document_sections( array &$items, object $settings, ?object $registry ): void {
        $base = admin_url( 'admin.php?page=wpo_wcpdf_options_page' );
        $items['documents'] = array( __( 'PDF Invoices & Packing Slips', 'tools-for-woocommerce' ), $base );
        $tabs = array(
            'general' => array( 'title' => __( 'General', 'woocommerce-pdf-invoices-packing-slips' ), 'preview_states' => 3 ),
            'documents' => array( 'title' => __( 'Documents', 'woocommerce-pdf-invoices-packing-slips' ), 'preview_states' => 3 ),
        );
        $has_edi = isset( $settings->edi ) || ( is_callable( array( $settings, 'get_instance' ) ) && class_exists( 'WPO\IPS\Settings\SettingsEDI' ) );
        if ( $has_edi ) { $tabs['edi'] = array( 'title' => __( 'E-Documents', 'woocommerce-pdf-invoices-packing-slips' ), 'preview_states' => 1 ); }
        $tabs = apply_filters( 'wpo_wcpdf_settings_tabs', $tabs );
        $tabs['debug'] = array( 'title' => __( 'Advanced', 'woocommerce-pdf-invoices-packing-slips' ) );
        $tabs['upgrade'] = array( 'title' => __( 'Upgrade', 'woocommerce-pdf-invoices-packing-slips' ) );
        self::section_links( $items, 'documents', array_map( static fn( $tab ) => $tab['title'] ?? '', $tabs ), $base, 'tab', 20 );
        if ( isset( $items['documents-documents'] ) && $registry && is_callable( array( $registry, 'get_documents' ) ) ) {
            $documents = array();
            foreach ( $registry->get_documents( 'all' ) as $document ) {
                $documents[ $document->get_type() ] = $document->get_title();
            }
            self::section_links( $items, 'documents-documents', $documents, add_query_arg( 'tab', 'documents', $base ) );
        }
        if ( $has_edi && isset( $items['documents-edi'] ) ) {
            $sections = apply_filters( 'wpo_ips_edi_settings_sections', array(
                'settings' => __( 'Settings', 'woocommerce-pdf-invoices-packing-slips' ),
                'identifiers' => __( 'Identifiers', 'woocommerce-pdf-invoices-packing-slips' ),
                'taxes' => __( 'Taxes', 'woocommerce-pdf-invoices-packing-slips' ),
                'network' => __( 'Network', 'woocommerce-pdf-invoices-packing-slips' ),
            ) );
            self::section_links( $items, 'documents-edi', $sections, add_query_arg( 'tab', 'edi', $base ) );
        }
        $sections = apply_filters( 'wpo_wcpdf_settings_debug_sections', array(
            'settings' => __( 'Settings', 'woocommerce-pdf-invoices-packing-slips' ),
            'status' => __( 'Status', 'woocommerce-pdf-invoices-packing-slips' ),
            'tools' => __( 'Tools', 'woocommerce-pdf-invoices-packing-slips' ),
            'numbers' => __( 'Numbers', 'woocommerce-pdf-invoices-packing-slips' ),
        ) );
        if ( ! isset( $items['documents-debug'] ) ) { return; }
        self::section_links( $items, 'documents-debug', $sections, add_query_arg( 'tab', 'debug', $base ) );
    }

    private static function group( string $key ): string {
        if ( in_array( $key, array( 'orders', 'products', 'customers', 'analytics', 'attributes', 'taxonomies', 'important-products', 'shop-pages' ), true ) || str_starts_with( $key, 'taxonomy-' ) ) {
            return 'operations';
        }
        return in_array( $key, array( 'overview', 'designer', 'tfwc-settings', 'shipping', 'payments' ), true ) ? 'settings' : 'extensions';
    }

    /** Register filtered extension links only after validating their target and capability. */
    private static function addon_items( array &$items, string $parent ): void {
        $links = apply_filters( 'tfwc_quicknav_' . $parent . '_links', array() );
        foreach ( (array) $links as $key => $link ) {
            if ( ! is_array( $link ) || ! is_string( $link['capability'] ?? null ) || ! current_user_can( $link['capability'] ) || ! is_string( $link['label'] ?? null ) || ! is_string( $link['url'] ?? null ) ) { continue; }
            $url = esc_url_raw( $link['url'], array( 'https', 'http' ) );
            if ( '' === $url || wp_parse_url( $url, PHP_URL_HOST ) !== wp_parse_url( admin_url(), PHP_URL_HOST ) ) { continue; }
            $items[ $parent . '-addon-' . sanitize_key( (string) $key ) ] = array( $link['label'], $url, $parent );
        }
    }

    /**
     * Render a local Lucide silhouette using the native toolbar icon styling.
     *
     * @param string $name Allowlisted local icon filename without its extension.
     * @return string Decorative icon markup, or an empty string for a missing asset.
     */
    private static function icon( string $name ): string {
        $path = dirname( __DIR__ ) . '/assets/quicknav/' . sanitize_key( $name ) . '.svg';
        if ( in_array( $name, array( 'users', 'star', 'eye' ), true ) ) {
            $path = dirname( $path ) . '/menu/' . $name . '.svg';
        }
        if ( ! is_file( $path ) ) { return ''; }
        return '<span class="ab-icon tfwc-quicknav-icon tfwc-icon-' . esc_attr( sanitize_key( $name ) ) . '" aria-hidden="true"></span>';
    }

    private static function favorites(): array {
        return array_values( array_unique( array_map( static fn( $key ) => 'germanized-shiptastic' === $key ? 'shiptastic' : $key, array_filter( (array) get_user_option( 'tfwc_quicknav_favorites' ), 'is_string' ) ) ) );
    }

    public static function menu( WP_Admin_Bar $bar ): void {
        if ( ! DDW_TWC_Commerce::enabled( 'quicknav_enabled' ) || ! $items = self::items() ) {
            return;
        }
        $options = DDW_TWC_Settings::options();
        $destination = $items['orders'][1] ?? $items['product-list'][1] ?? $items['overview'][1] ?? '';
        $root_url = $destination ? esc_url( str_starts_with( $destination, 'http' ) ? $destination : admin_url( $destination ) ) : false;
        $bar->add_node( array( 'id' => self::ROOT, 'href' => $root_url, 'title' => self::icon( $options['quicknav_icon'] ) . esc_html( $options['quicknav_label'] ?: ( $options['rename_menu'] ? DDW_TWC_Commerce::label() : 'WooCommerce' ) ) ) );
        $favorites = self::favorites();
        foreach ( array( 'favorites', 'operations', 'settings', 'extensions' ) as $group ) {
            $bar->add_group( array( 'id' => self::ROOT . '-' . $group, 'parent' => self::ROOT ) );
        }
        $secondary = self::ROOT . '-secondary';
        $bar->add_group( array( 'id' => $secondary, 'parent' => self::ROOT, 'meta' => array( 'class' => 'ab-sub-secondary' ) ) );
        $icons = array( 'orders' => 'clipboard-list', 'shop-pages' => 'store', 'products' => 'package', 'taxonomies' => 'tags', 'analytics' => 'chart-no-axes-combined', 'shipping' => 'truck', 'shiptastic' => 'truck', 'payments' => 'credit-card', 'designer' => 'mail', 'overview' => 'layers', 'system' => 'settings', 'customers' => 'users', 'germanized' => 'store', 'documents' => 'file-text', 'recovery' => 'mail-check', 'cartflows' => 'workflow' );
        foreach ( $items as $key => $item ) {
            if ( 'tfwc-settings' === $key ) { continue; }
            [ $label, $path ] = $item;
            $parent = $item[2] ?? '';
            $bar->add_node( array(
                'meta'   => isset( $item[3] ) ? self::product_action( $item[3], $label, $options['quicknav_product_new_tab'] ) : self::order_meta( $key ),
                'id'     => self::ROOT . '-' . $key,
                'parent' => self::ROOT . '-' . ( $parent ?: self::group( $key ) ),
                'title'  => ( isset( $icons[$key] ) ? self::icon( $icons[$key] ) : '' ) . esc_html( $label ),
                'href'   => $path ? esc_url( str_starts_with( $path, 'http' ) ? $path : admin_url( $path ) ) : false,
            ) );
        }
        foreach ( $favorites as $key ) {
            if ( ! isset( $items[$key] ) || ! $items[$key][1] ) { continue; }
            $node = $bar->get_node( self::ROOT . '-' . $key );
            $bar->add_node( array( 'id' => self::ROOT . '-favorite-' . $key, 'parent' => self::ROOT . '-favorites', 'title' => self::icon( 'star' ) . esc_html( self::item_label( $items, $key ) ), 'href' => $node?->href ?? esc_url( $items[$key][1] ) ) );
        }
        if ( self::can_access_favorites() ) {
            $bar->add_node( array( 'id' => self::ROOT . '-edit', 'parent' => $secondary, 'title' => self::icon( 'star' ) . esc_html__( 'My menu favorites', 'tools-for-woocommerce' ), 'href' => esc_url( self::favorites_url() ) ) );
        }
        if ( isset( $items['tfwc-settings'] ) ) {
            $bar->add_node( array( 'id' => self::ROOT . '-tfwc-settings', 'parent' => $secondary, 'title' => self::icon( 'settings' ) . esc_html__( 'TfWC settings', 'tools-for-woocommerce' ), 'href' => esc_url( DDW_TWC_Settings::url() ) ) );
        }
    }

    /** Mark the selected native order view without changing the request.
     * @param string $key Navigation entry identifier.
     * @return array Toolbar metadata.
     */
    private static function order_meta( string $key ): array {
        global $pagenow;
        $page = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
        $type = isset( $_GET['post_type'] ) && is_string( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '';
        if ( 'wc-orders' !== $page && ! ( 'edit.php' === $pagenow && 'shop_order' === $type ) ) { return array(); }
        $status = isset( $_GET['status'] ) && is_string( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
        if ( ! $status ) { $status = isset( $_GET['post_status'] ) && is_string( $_GET['post_status'] ) ? sanitize_key( wp_unslash( $_GET['post_status'] ) ) : ''; }
        $selected = $status && 'all' !== $status ? 'order-status-' . $status : 'order-list';
        return $key === $selected ? array( 'class' => 'tfwc-current-order-view' ) : array();
    }

    private static function product_action( int $id, string $title, bool $new_tab ): array {
        $post = get_post( $id );
        if ( ! $post || ! current_user_can( 'edit_post', $id ) ) { return array(); }
        $meta = array( 'class' => 'tfwc-quicknav-product', 'title' => $title );

        if ( is_post_publicly_viewable( $post ) ) {
            $url = get_permalink( $post );
            $label = sprintf( __( 'View product: %s', 'tools-for-woocommerce' ), $title );
        } elseif ( in_array( $post->post_status, array( 'draft', 'pending', 'future' ), true ) ) {
            $url = get_preview_post_link( $post );
            $label = sprintf( __( 'Open product preview: %s', 'tools-for-woocommerce' ), $title );
        } else {
            return $meta;
        }

        if ( ! $url || ! esc_url( $url ) ) { return $meta; }
        if ( $new_tab ) {
            $label = sprintf( __( '%s (opens in a new tab)', 'tools-for-woocommerce' ), $label );
        }
        $meta['html'] = sprintf( '<a class="ab-item tfwc-quicknav-product-view" role="menuitem" href="%s" aria-label="%s" title="%s"%s>%s</a>', esc_url( $url ), esc_attr( $label ), esc_attr( $label ), $new_tab ? ' target="_blank" rel="noopener noreferrer"' : '', self::icon( 'eye' ) );
        return $meta;
    }

    private static function item_label( array $items, string $key ): string {
        $labels = array( $items[$key][0] );
        while ( isset( $items[$key][2], $items[ $items[$key][2] ] ) ) {
            $key = $items[$key][2];
            array_unshift( $labels, $items[$key][0] );
        }
        return implode( ' → ', $labels );
    }

    public static function favorites_url(): string {
        return admin_url( 'index.php?page=' . self::FAVORITES_PAGE );
    }

    private static function can_access_favorites(): bool {
        return current_user_can( 'read' ) && DDW_TWC_Commerce::enabled( 'quicknav_enabled' )
            && ( current_user_can( 'edit_products' ) || current_user_can( 'edit_shop_orders' )
                || current_user_can( 'manage_woocommerce' ) || current_user_can( 'view_woocommerce_reports' ) );
    }

    public static function register_favorites_page(): void {
        if ( ! self::can_access_favorites() ) { return; }

        $title = __( 'My menu favorites', 'tools-for-woocommerce' );
        $hook = add_dashboard_page( $title, $title, 'read', self::FAVORITES_PAGE, array( self::class, 'favorites_page' ) );
        if ( $hook ) {
            add_action( 'load-' . $hook, static function (): void {
                add_action( 'admin_enqueue_scripts', static function (): void {
                    wp_enqueue_script( 'tfwc-quicknav-profile', plugins_url( 'assets/quicknav-profile.js', DDW_TWC_FILE ), array(), DDW_TWC_VERSION . '.' . filemtime( dirname( DDW_TWC_FILE ) . '/assets/quicknav-profile.js' ), true );
                } );
            } );
        }
    }

    public static function profile(): void {
        if ( ! self::can_access_favorites() ) { return; }
        echo '<section aria-labelledby="tfwc-profile-title" style="margin-bottom: 28px"><h2 id="tfwc-profile-title">Tools for WooCommerce <span aria-hidden="true">→</span> ' . esc_html__( 'QuickNav (Toolbar)', 'tools-for-woocommerce' ) . '</h2><p><a href="' . esc_url( self::favorites_url() ) . '">' . esc_html__( 'My menu favorites', 'tools-for-woocommerce' ) . '</a></p></section>';
    }

    public static function favorites_page(): void {
        if ( ! self::can_access_favorites() ) { wp_die( esc_html__( 'You are not allowed to access this page.' ), '', array( 'response' => 403 ) ); }

        echo '<div class="wrap"><h1>' . esc_html__( 'My menu favorites', 'tools-for-woocommerce' ) . '</h1>';
        if ( isset( $_GET['updated'] ) && '1' === $_GET['updated'] ) {
            wp_admin_notice( __( 'Settings saved.' ), array( 'type' => 'success' ) );
        }
        echo '<form action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" method="post"><input type="hidden" name="action" value="tfwc_save_favorites">';
        self::favorites_fields( self::items() );
        submit_button();
        echo '</form></div>';
    }

    private static function favorites_fields( array $items ): void {
        $items = array_filter( $items, static fn( $item ) => '' !== $item[1] );
        $favorites = array_intersect( self::favorites(), array_keys( $items ) );
        echo '<section id="tfwc-favorites"><h2>' . esc_html__( 'WooCommerce QuickNav favorites', 'tools-for-woocommerce' ) . '</h2><ul data-tfwc-selected>';
        foreach ( $favorites as $key ) {
            echo '<li>' . esc_html( self::item_label( $items, $key ) ) . '</li>';
        }
        echo '</ul><details><summary>' . ( $favorites ? esc_html__( 'Edit favorites', 'tools-for-woocommerce' ) : esc_html__( 'Add favorites', 'tools-for-woocommerce' ) ) . '</summary>';
        echo '<p><label for="tfwc-favorites-search">' . esc_html__( 'Search shortcuts', 'tools-for-woocommerce' ) . '</label> <input type="search" id="tfwc-favorites-search"></p>';
        wp_nonce_field( 'tfwc_quicknav_favorites', 'tfwc_quicknav_nonce', false );
        echo '<div style="max-height:18rem;overflow:auto;max-width:42rem">';
        foreach ( $items as $key => $item ) {
            printf( '<p data-tfwc-choice><label><input type="checkbox" name="tfwc_favorites[]" value="%s" %s> %s</label></p>', esc_attr( $key ), checked( in_array( $key, $favorites, true ), true, false ), esc_html( self::item_label( $items, $key ) ) );
        }
        echo '</div></details></section>';
    }

    public static function handle_save(): void {
        if ( ! self::save() ) { wp_die( esc_html__( 'You are not allowed to access this page.' ), '', array( 'response' => 403 ) ); }
        wp_safe_redirect( add_query_arg( 'updated', '1', self::favorites_url() ) );
        exit;
    }

    public static function save(): bool {
        $nonce = $_POST['tfwc_quicknav_nonce'] ?? '';
        if ( ! is_string( $nonce ) || ! wp_verify_nonce( wp_unslash( $nonce ), 'tfwc_quicknav_favorites' ) || ! self::can_access_favorites() ) {
            return false;
        }
        $items = array_filter( self::items(), static fn( $item ) => '' !== $item[1] );
        $submitted = isset( $_POST['tfwc_favorites'] ) && is_array( $_POST['tfwc_favorites'] ) ? wp_unslash( $_POST['tfwc_favorites'] ) : array();
        $selected = array_intersect( array_keys( $items ), array_filter( $submitted, 'is_string' ) );
        $hidden = array_diff( self::favorites(), array_keys( $items ) );
        $favorites = array_values( array_merge( $hidden, $selected ) );
        return $favorites === self::favorites() || update_user_option( get_current_user_id(), 'tfwc_quicknav_favorites', $favorites );
    }
}
