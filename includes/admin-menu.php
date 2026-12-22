<?php
/** Rearranges display entries after WordPress has resolved admin pages and permissions. */
defined( 'ABSPATH' ) || exit;

final class DDW_TWC_Admin_Menu {
    private const CORE = 'woocommerce';
    private const MANAGEMENT = 'tfwc-woocommerce-management';
    private const PRODUCTS = 'edit.php?post_type=product';
    private const ANALYTICS = 'wc-admin&path=/analytics/overview';
    private const REPORTS = array( 'overview', 'products', 'revenue', 'orders', 'variations', 'categories', 'coupons', 'taxes', 'downloads', 'stock', 'settings' );
    private static array $display = array();
    private static array $reports = array();
    private static array $catalog = array();
    private static bool $processed = false;

    public static function register(): void {
        add_action( 'admin_menu', array( self::class, 'editor_menu' ), 40 );
        add_action( 'admin_enqueue_scripts', array( self::class, 'analytics_assets' ), 0 );
        add_filter( 'parent_file', array( self::class, 'parent' ), PHP_INT_MAX );
        add_action( 'in_admin_header', array( self::class, 'report_navigation' ), 20 );
        add_filter( 'submenu_file', array( self::class, 'child' ), PHP_INT_MAX, 2 );
    }

    /** Work with actual menu entries and keep their registered destinations intact. */
    public static function split( array $menu, array $submenu ): array {
        $options = DDW_TWC_Settings::options();
        $layout = $options['shop_menu_layout'];
        if ( ! $options['split_admin_menu'] ) { return self::unsplit( $menu, $submenu, $layout ); }
        $parents = array_column( $menu, null, 2 );
        $root = $parents[ self::CORE ] ?? null;
        if ( ! $root || ! current_user_can( $root[1] ) ) { return array( $menu, $submenu, array(), array() ); }

        $managed_parents = self::managed_parents( $menu );
        foreach ( $parents as $slug => $row ) {
            if ( self::payment( $slug ) || self::subscription( $slug ) ) { $managed_parents[] = $slug; }
        }
        $items = array();
        $remove = array();
        foreach ( array_unique( $managed_parents ) as $parent ) {
            if ( ! isset( $parents[ $parent ] ) || ! current_user_can( $parents[ $parent ][1] ) ) { continue; }
            $children = $submenu[ $parent ] ?? array();
            if ( self::CORE !== $parent && ( ! $children || ! in_array( $parent, array_column( $children, 2 ), true ) ) ) {
                array_unshift( $children, $parents[ $parent ] );
            }
            if ( self::CORE !== $parent ) { $remove[] = $parent; }
            foreach ( $children as $row ) {
                if ( ! current_user_can( $row[1] ) ) { continue; }
                $url = self::url( $row[2], $parent );
                if ( DDW_TWC_Commerce::enabled( 'hide_payments_menu' ) && self::payment( $url ) ) { continue; }
                $key = self::key( $url );
                $row[2] = $url;
                $items[ $key ] ??= $row;
            }
        }
        $hpos = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' )
            && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
        $active_orders = self::key( $hpos ? 'admin.php?page=wc-orders' : 'edit.php?post_type=shop_order' );
        if ( isset( $items[ $active_orders ] ) ) {
            unset( $items[ self::key( $hpos ? 'edit.php?post_type=shop_order' : 'admin.php?page=wc-orders' ) ] );
        }

        if ( isset( $items[ self::key( 'admin.php?page=wc-admin' ) ] ) || isset( $items[ self::key( 'admin.php?page=wc-admin&path=/' ) ] ) ) {
            unset( $items[ self::key( 'admin.php?page=woocommerce' ) ] );
        }

        $core = $management = $reports = array();
        $overview = self::key( self::url( self::ANALYTICS ) );
        $has_overview = isset( $items[ $overview ] );
        foreach ( $items as $key => $row ) {
            $rank = self::rank( $row[2] );
            $spec = $layout[ self::entry_id( $row[2] ) ] ?? array();
            if ( 'hidden' === ( $spec['area'] ?? '' ) && ! self::protected_entry( $row[2] ) ) { continue; }
            $area = $spec['area'] ?? ( $rank < 100 ? 'shop' : 'management' );
            if ( 'grouped' === $area && ! self::report_path( $row[2] ) ) { $area = $rank < 100 ? 'shop' : 'management'; }
            $order = isset( $spec['order'] ) ? $spec['order'] : 1000 + $rank;
            if ( $has_overview && self::report_path( $row[2] ) && 2 === count( self::route( $row[2] )[1] ) ) {
                if ( $key === $overview ) {
                    $row[0] = $parents[ self::ANALYTICS ][0] ?? esc_html__( 'Analytics', 'woocommerce' );
                }
                $reports[] = $row;
                if ( $key !== $overview && ( ! $spec || 'grouped' === $area ) ) { continue; }
            }
            if ( ! empty( $spec['label'] ) ) { $row[0] = esc_html( $spec['label'] ); }
            if ( 'shop' === $area ) {
                $core[] = array( $order, $row );
                continue;
            }
            list( , $args ) = self::route( $row[2] );
            $page = $args['page'] ?? '';
            if ( 'wc-settings' === $page && 100 === $rank ) {
                $row[0] = esc_html__( 'Shop settings', 'tools-for-woocommerce' );
            } elseif ( 'wc-reports' === $page ) {
                $row[0] = esc_html__( 'Classic reports', 'tools-for-woocommerce' );
            } elseif ( 'wc-admin' === $page && '/analytics/settings' === ( $args['path'] ?? '' ) ) {
                $row[0] = esc_html__( 'Analytics settings', 'tools-for-woocommerce' );
            }
            if ( ! empty( $spec['label'] ) ) { $row[0] = esc_html( $spec['label'] ); }
            $management[] = array( $order, $row );
        }
        if ( ! $core && ! $management ) { return array( $menu, $submenu, array(), array() ); }
        $sort = static function ( array $rows ): array {
            usort( $rows, static fn( $a, $b ) => $a[0] <=> $b[0] );
            return array_column( $rows, 1 );
        };
        $submenu[ self::CORE ] = $sort( $core );
        $display = array( self::CORE => $submenu[ self::CORE ] );
        $new_menu = array();
        foreach ( $menu as $row ) {
            if ( in_array( $row[2], $remove, true ) ) { unset( $submenu[ $row[2] ] ); continue; }
            if ( self::CORE !== $row[2] || $core ) { $new_menu[] = $row; }
            if ( self::CORE === $row[2] && $management ) {
                $name = DDW_TWC_Commerce::enabled( 'rename_menu' ) ? DDW_TWC_Commerce::label() : 'WooCommerce';
                /* translators: %s: WooCommerce menu name. */
                $label = sprintf( __( '%s Management', 'tools-for-woocommerce' ), $name );
                $new_menu[] = array( esc_html( $label ), $root[1], self::MANAGEMENT, $label, 'menu-top', 'toplevel_page_' . self::MANAGEMENT, 'dashicons-admin-generic' );
                $submenu[ self::MANAGEMENT ] = $sort( $management );
                $display[ self::MANAGEMENT ] = $submenu[ self::MANAGEMENT ];
            }
        }
        return array( $new_menu, $submenu, $display, $reports );
    }

    /** Restrict the editor to the supported shop menu roots, never general WP menus.
     * @param array $menu Registered top-level menu rows.
     * @return array<string> Managed parent slugs.
     */
    private static function managed_parents( array $menu ): array {
        $parents = array( self::CORE, self::PRODUCTS, self::ANALYTICS, 'woocommerce-marketing', 'wc-reports', 'cartflows', 'woo-cart-abandonment-recovery', 'wpo_wcpdf_options_page' );
        foreach ( $menu as $row ) {
            if ( self::payment( $row[2] ) || self::subscription( $row[2] ) ) { $parents[] = $row[2]; }
        }
        return array_values( array_unique( $parents ) );
    }

    /** Give an entry a portable identity, preserving order layout across HPOS switches.
     * @param string $url Registered menu destination.
     * @return string Stable opaque identifier; no submitted URL is ever executed.
     */
    public static function entry_id( string $url ): string {
        list( $file, $args ) = self::route( $url );
        if ( ( 'wc-orders' === ( $args['page'] ?? '' ) && 1 === count( $args ) ) || ( 'shop_order' === ( $args['post_type'] ?? '' ) && 'edit.php' === $file && 1 === count( $args ) ) ) { return hash( 'sha256', 'orders' ); }
        return hash( 'sha256', self::key( $url ) );
    }

    /** Always retain a route to this plugin's configuration.
     * @param string $url Menu URL.
     * @return bool Whether hiding the entry would obscure recovery.
     */
    private static function protected_entry( string $url ): bool {
        return 'tools-for-woocommerce' === ( self::route( $url )[1]['page'] ?? '' );
    }

    /** Describe native and supported-extension entries without inventing unknown plugin origins.
     * @param string $url Native destination.
     * @return array Origin and short explanation.
     */
    private static function explanation( string $url ): array {
        list( $file, $args ) = self::route( $url );
        $page = $args['page'] ?? '';
        $path = $args['path'] ?? '';
        $tab = $args['tab'] ?? '';
        if ( str_starts_with( $page, 'tfwc-' ) || 'tools-for-woocommerce' === $page ) {
            return array( 'Tools for WooCommerce', 'tfwc-customers' === $page ? __( 'Compact customer details, addresses and order links.', 'tools-for-woocommerce' ) : __( 'Tools for WooCommerce settings and shop tools.', 'tools-for-woocommerce' ) );
        }
        if ( str_contains( $tab, 'germanized' ) ) { return array( 'Germanized', __( 'Settings provided by the Germanized extension.', 'tools-for-woocommerce' ) ); }
        if ( str_contains( $tab, 'shiptastic' ) || str_contains( $page, 'shiptastic' ) ) { return array( 'Shiptastic', __( 'Shipment management and shipping documents.', 'tools-for-woocommerce' ) ); }
        if ( str_contains( $page, 'wpo_wcpdf' ) ) { return array( 'WP Overnight', __( 'PDF invoice and packing slip settings.', 'tools-for-woocommerce' ) ); }
        if ( str_contains( $page, 'cartflows' ) || str_contains( $page, 'cart-abandonment' ) ) { return array( 'CartFlows', __( 'Checkout funnels or cart recovery emails.', 'tools-for-woocommerce' ) ); }
        if ( 'wc-admin' === $page && str_starts_with( $path, '/analytics/' ) ) { return array( __( 'WooCommerce Analytics', 'tools-for-woocommerce' ), __( 'Statistical report, separate from the operational shop screens.', 'tools-for-woocommerce' ) ); }
        if ( 'wc-status' === $page ) { return array( 'WooCommerce', __( 'System & Diagnostics: reports, tools, logs and scheduled actions.', 'tools-for-woocommerce' ) ); }
        if ( 'wc-admin' === $page && '/customers' === $path ) { return array( 'WooCommerce', __( 'Original WooCommerce customer report; registered names link to user profiles.', 'tools-for-woocommerce' ) ); }
        if ( str_starts_with( $page, 'wc-' ) || in_array( $page, array( 'woocommerce', 'product_attributes', 'woocommerce-marketing' ), true ) || in_array( $args['post_type'] ?? '', array( 'product', 'shop_order', 'shop_coupon', 'shop_subscription' ), true ) ) {
            return array( 'WooCommerce', __( 'Native shop administration. Original permissions remain in force.', 'tools-for-woocommerce' ) );
        }
        return array( __( 'Extension in a WooCommerce menu', 'tools-for-woocommerce' ), __( 'Registered by an extension. The original destination and permissions are retained.', 'tools-for-woocommerce' ) );
    }

    /** Collect only current authorized shop entries, retaining original parents and capabilities.
     * @param array $menu Raw top-level menu rows.
     * @param array $submenu Raw submenu rows.
     * @return array Opaque IDs mapped to display metadata.
     */
    public static function catalog( array $menu, array $submenu ): array {
        $roots = array_column( $menu, null, 2 ); $entries = array();
        foreach ( self::managed_parents( $menu ) as $parent ) {
            if ( ! isset( $roots[$parent] ) || ! current_user_can( $roots[$parent][1] ) ) { continue; }
            $rows = $submenu[$parent] ?? array();
            if ( self::CORE !== $parent && ( ! $rows || ! in_array( $parent, array_column( $rows, 2 ), true ) ) ) { array_unshift( $rows, $roots[$parent] ); }
            foreach ( $rows as $row ) {
                if ( ! current_user_can( $row[1] ) ) { continue; }
                $label = wp_strip_all_tags( html_entity_decode( preg_replace( '~<span[^>]+class=[^>]*(?:awaiting-mod|update-plugins|count-)[^>]*>.*?</span>~is', '', (string) ( $row[0] ?? '' ) ), ENT_QUOTES, 'UTF-8' ) );
                if ( '' === trim( $label ) ) { continue; }
                $url = self::url( $row[2], $parent ); $id = self::entry_id( $url );
                if ( isset( $entries[$id] ) ) { continue; }
                $rank = self::rank( $url );
                $grouped = self::report_path( $url ) && '/analytics/overview' !== ( self::route( $url )[1]['path'] ?? '' );
                list( $origin, $description ) = self::explanation( $url );
                $entries[$id] = array( 'label' => $label, 'url' => $url, 'parent' => $parent, 'parent_label' => wp_strip_all_tags( $roots[$parent][0] ), 'parent_order' => array_search( $parent, array_column( $menu, 2 ), true ), 'row' => $row, 'area' => $grouped ? 'grouped' : ( $rank < 100 ? 'shop' : 'management' ), 'order' => 1000 + $rank, 'origin' => $origin, 'description' => $description, 'protected' => self::protected_entry( $url ) );
            }
        }
        return $entries;
    }

    /** Hide/reorder in the native parents when the optional split is disabled.
     * @param array $menu Native top-level rows.
     * @param array $submenu Native child rows.
     * @param array $layout Sanitized site display preferences.
     * @return array Menu, submenus, selected-route map and report navigation.
     */
    private static function unsplit( array $menu, array $submenu, array $layout ): array {
        if ( ! $layout ) { return array( $menu, $submenu, array(), array() ); }
        $display = array();
        $roots = array_column( $menu, null, 2 );
        foreach ( self::managed_parents( $menu ) as $parent ) {
            $root_label = $layout[self::entry_id( self::url( $parent, $parent ) )]['label'] ?? '';
            if ( '' !== $root_label ) { foreach ( $menu as &$top ) { if ( $top[2] === $parent ) { $top[0] = esc_html( $root_label ); } } unset( $top ); }
            if ( ! isset( $submenu[$parent] ) ) {
                $url = self::url( $parent, $parent );
                if ( isset( $roots[$parent] ) && 'hidden' === ( $layout[self::entry_id( $url )]['area'] ?? '' ) && ! self::protected_entry( $url ) ) { $menu = array_filter( $menu, static fn( $row ) => $row[2] !== $parent ); }
                foreach ( $menu as &$top ) { if ( $top[2] === $parent && ! empty( $layout[self::entry_id( $url )]['label'] ) ) { $top[0] = esc_html( $layout[self::entry_id( $url )]['label'] ); } } unset( $top );
                continue;
            }
            $rows = array();
            foreach ( $submenu[$parent] as $position => $row ) {
                $url = self::url( $row[2], $parent ); $spec = $layout[self::entry_id( $url )] ?? array();
                if ( 'hidden' === ( $spec['area'] ?? '' ) && ! self::protected_entry( $url ) ) { continue; }
                if ( ! empty( $spec['label'] ) ) { $row[0] = esc_html( $spec['label'] ); }
                $rows[] = array( $spec['order'] ?? ( 1000 + $position ), $row );
            }
            usort( $rows, static fn( $a, $b ) => $a[0] <=> $b[0] );
            $submenu[$parent] = array_column( $rows, 1 );
            if ( ! $rows ) { $menu = array_filter( $menu, static fn( $row ) => $row[2] !== $parent ); }
            $display[$parent] = $submenu[$parent];
        }
        return array( $menu, $submenu, $display, array() );
    }

    /** Register a private editor screen reached from TfWC, not from user profiles. @return void */
    public static function editor_menu(): void {
        $hook = add_submenu_page( null, __( 'Shop menus', 'tools-for-woocommerce' ), __( 'Shop menus', 'tools-for-woocommerce' ), 'manage_options', 'tfwc-shop-menus', array( self::class, 'editor_page' ) );
        add_action( 'load-' . $hook, static function (): void { $GLOBALS['title'] = __( 'Shop menus', 'tools-for-woocommerce' );
            if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'manage_woocommerce' ) ) { wp_die( esc_html__( 'You cannot configure shop menus.', 'tools-for-woocommerce' ), '', array( 'response' => 403 ) ); }
            global $menu, $submenu;
            self::$catalog = self::catalog( (array) $menu, (array) $submenu );
            $method = isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
            if ( 'post' === $method ) { self::save_editor(); }
            add_action( 'admin_enqueue_scripts', static function (): void {
                DDW_TWC_Settings::chrome_assets();
                wp_enqueue_script( 'tfwc-shop-menus', plugins_url( 'assets/shop-menus.js', DDW_TWC_FILE ), array(), DDW_TWC_VERSION . '.' . filemtime( dirname( DDW_TWC_FILE ) . '/assets/shop-menus.js' ), true );
                wp_localize_script( 'tfwc-shop-menus', 'tfwcShopMenus', array( 'shop' => __( 'Shop', 'tools-for-woocommerce' ), 'management' => __( 'Management', 'tools-for-woocommerce' ), 'hidden' => __( 'Hidden', 'tools-for-woocommerce' ), 'grouped' => __( 'Grouped under Analytics', 'tools-for-woocommerce' ), 'show' => __( 'Show', 'tools-for-woocommerce' ), 'native' => __( 'Original shop menus', 'tools-for-woocommerce' ), 'reset' => __( 'Restore the standard shop menu layout? Custom assignments, order and hidden entries will be reset.', 'tools-for-woocommerce' ), 'moved' => __( 'Menu order updated.', 'tools-for-woocommerce' ), 'shopHelp' => __( 'Daily shop work. Drag entries here to add them to the Shop menu.', 'tools-for-woocommerce' ), 'managementHelp' => __( 'Configuration and administration. Drag entries across the divider to move them here.', 'tools-for-woocommerce' ), 'hiddenHelp' => __( 'Not shown in the admin menu. Direct links remain available.', 'tools-for-woocommerce' ), 'empty' => __( 'Drop a menu entry here.', 'tools-for-woocommerce' ) ) );
            } );
        } );
    }

    /** Align WooCommerce's client-side Analytics navigation with the configured menu destinations.
     * Runs before the WooCommerce app enqueues its scripts; the native pages filter retains SPA navigation.
     * @return void
     */
    public static function analytics_assets(): void {
        $screen = get_current_screen();
        $options = DDW_TWC_Settings::options();
        if ( ! $options['split_admin_menu'] || ! current_user_can( 'manage_woocommerce' ) || ! $screen || 'woocommerce_page_wc-admin' !== $screen->id ) { return; }
        $layout = $options['shop_menu_layout'];
        $anchor = $layout[self::entry_id( self::url( self::ANALYTICS ) )]['area'] ?? 'shop';
        $navigation = array();
        foreach ( self::REPORTS as $report ) {
            $url = 'admin.php?page=wc-admin&path=/analytics/' . $report;
            $area = $layout[self::entry_id( $url )]['area'] ?? ( 'overview' === $report ? $anchor : 'grouped' );
            if ( 'hidden' === $area ) { continue; }
            $grouped = 'grouped' === $area;
            $destination = $grouped ? $anchor : $area;
            if ( ! in_array( $destination, array( 'shop', 'management' ), true ) ) { continue; }
            $navigation['/analytics/' . $report] = array( 'parent' => 'management' === $destination ? 'toplevel_page_' . self::MANAGEMENT : 'toplevel_page_woocommerce', 'url' => $grouped ? 'admin.php?page=' . self::ANALYTICS : $url );
        }
        wp_enqueue_script( 'tfwc-shop-menus', plugins_url( 'assets/shop-menus.js', DDW_TWC_FILE ), array( 'wp-hooks' ), DDW_TWC_VERSION . '.' . filemtime( dirname( DDW_TWC_FILE ) . '/assets/shop-menus.js' ), true );
        wp_localize_script( 'tfwc-shop-menus', 'tfwcAnalyticsMenus', $navigation );
    }

    /** Calculate a concurrency token for this display configuration only. @return string */
    private static function revision(): string {
        $o = DDW_TWC_Settings::options();
        return hash( 'sha256', serialize( array( $o['split_admin_menu'], $o['shop_menu_layout'] ) ) );
    }

    /** Validate and save choices against the currently registered authorized shop inventory. @return void */
    private static function save_editor(): void {
        check_admin_referer( 'tfwc_shop_menus' );
        $revision = isset( $_POST['revision'] ) && is_string( $_POST['revision'] ) ? sanitize_text_field( wp_unslash( $_POST['revision'] ) ) : '';
        $reset = isset( $_POST['intent'] ) && 'reset' === $_POST['intent'];
        $submitted = isset( $_POST['placement'] ) && is_array( $_POST['placement'] ) ? map_deep( wp_unslash( $_POST['placement'] ), 'sanitize_key' ) : array();
        $labels = isset( $_POST['labels'] ) && is_array( $_POST['labels'] ) ? map_deep( wp_unslash( $_POST['labels'] ), 'sanitize_text_field' ) : array();
        $homes = isset( $_POST['home'] ) && is_array( $_POST['home'] ) ? map_deep( wp_unslash( $_POST['home'] ), 'sanitize_key' ) : array();
        $order = isset( $_POST['order'] ) && is_array( $_POST['order'] ) ? array_slice( map_deep( wp_unslash( $_POST['order'] ), 'sanitize_key' ), 0, 500 ) : array();
        $expected = isset( $_POST['entry_count'] ) && is_scalar( $_POST['entry_count'] ) ? absint( $_POST['entry_count'] ) : -1;
        if ( ! $reset && ( $expected !== count( $order ) || count( $submitted ) !== $expected || count( $homes ) !== $expected || count( $labels ) !== $expected ) ) { wp_die( esc_html__( 'The submitted menu form is incomplete. Reload and try again.', 'tools-for-woocommerce' ), '', array( 'response' => 400 ) ); }
        $split = isset( $_POST['split'] ) && '1' === $_POST['split'];
        $result = DDW_TWC_Write_Lock::run( static function () use ( $revision, $reset, $submitted, $order, $split, $homes, $labels ) {
            if ( ! hash_equals( self::revision(), $revision ) ) { return new WP_Error( 'tfwc_menus_stale', __( 'The shop menu settings changed. Reload before saving again.', 'tools-for-woocommerce' ) ); }
            $options = DDW_TWC_Settings::options(); $layout = $options['shop_menu_layout'];
            if ( $reset ) { $layout = array(); }
            else {
                $position = 0;
                foreach ( array_unique( array_filter( $order, 'is_string' ) ) as $id ) {
                    if ( ! isset( self::$catalog[$id] ) || ! isset( $submitted[$id] ) || ! is_string( $submitted[$id] ) ) { continue; }
                    $info = self::$catalog[$id]; $area = sanitize_key( $submitted[$id] );
                    $previous = $layout[$id]['home'] ?? $layout[$id]['area'] ?? $info['area'];
                    if ( ! in_array( $previous, array( 'shop', 'management', 'grouped' ), true ) ) { $previous = $info['area']; }
                    if ( isset( $homes[$id] ) && is_string( $homes[$id] ) && in_array( $homes[$id], array( 'shop', 'management', 'grouped' ), true ) ) { $previous = $homes[$id]; }
                    if ( 'show' === $area ) { $area = $previous; }
                    if ( ! in_array( $area, array( 'shop', 'management', 'hidden', 'grouped' ), true ) ) { continue; }
                    if ( 'grouped' === $area && 'grouped' !== $info['area'] ) { $area = $info['area']; }
                    if ( $info['protected'] && 'hidden' === $area ) { $area = $info['area']; }
                    $layout[$id] = array( 'area' => $area, 'order' => $position++, 'home' => 'hidden' === $area ? $previous : $area );
                    if ( isset( $labels[$id] ) && is_string( $labels[$id] ) && '' !== $labels[$id] ) { $layout[$id]['label'] = mb_substr( sanitize_text_field( $labels[$id] ), 0, 80 ); }
                }
            }
            $options['split_admin_menu'] = $split;
            $options['shop_menu_layout'] = DDW_TWC_Settings::menu_layout( $layout );
            update_option( DDW_TWC_Settings::OPTION, $options );
            return DDW_TWC_Settings::options()['shop_menu_layout'] === $options['shop_menu_layout'] && DDW_TWC_Settings::options()['split_admin_menu'] === $split ? true : new WP_Error( 'tfwc_menus_save', __( 'The menu layout could not be saved.', 'tools-for-woocommerce' ) );
        } );
        if ( is_wp_error( $result ) ) { wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 409 ) ); }
        wp_safe_redirect( add_query_arg( array( 'page' => 'tfwc-shop-menus', 'updated' => '1' ), admin_url( 'admin.php' ) ) ); exit;
    }

    /** Render the site-wide editor with preview, explanations and keyboard reordering. @return void */
    public static function editor_page(): void {
        if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'manage_woocommerce' ) ) { return; }
        $options = DDW_TWC_Settings::options(); $layout = $options['shop_menu_layout']; $catalog = self::$catalog;
        uasort( $catalog, static fn( $a, $b ) => ( $layout[self::entry_id( $a['url'] )]['order'] ?? $a['order'] ) <=> ( $layout[self::entry_id( $b['url'] )]['order'] ?? $b['order'] ) );
        echo '<div class="wrap ddw-twc-root tfwc-menu-editor">'; DDW_TWC_Settings::header();
        if ( isset( $_GET['updated'] ) && '1' === $_GET['updated'] ) { echo '<div class="notice notice-success"><p>' . esc_html__( 'Shop menus saved.', 'tools-for-woocommerce' ) . '</p></div>'; }
        $back = __( 'Back to modules', 'tools-for-woocommerce' );
        echo '<section class="ddw-twc-admin-panel tfwc-menu-workspace"><header class="ddw-twc-module-heading tfwc-menu-heading"><a class="ddw-twc-module-back" href="' . esc_url( add_query_arg( 'tab', 'modules', DDW_TWC_Settings::url() ) ) . '" aria-label="' . esc_attr( $back ) . '" title="' . esc_attr( $back ) . '"><span aria-hidden="true">←</span></a><h2>' . esc_html__( 'Shop menus', 'tools-for-woocommerce' ) . '</h2></header><div class="ddw-twc-admin-content">';
        $suppressed = array();
        $labels = array( 'hide_marketplace_menu' => __( 'Hide the marketplace entry points', 'tools-for-woocommerce' ), 'hide_marketing_menu' => __( 'Hide the core marketing entry points', 'tools-for-woocommerce' ), 'hide_payments_menu' => __( 'Hide payment menus and the payment settings tab', 'tools-for-woocommerce' ) );
        foreach ( $labels as $key => $label ) { if ( $options[$key] ) { $suppressed[$key] = $label; } }
        if ( $suppressed ) {
            echo '<aside class="tfwc-menu-suppressed" role="note"><p><strong>' . esc_html__( 'These TfWC options hide menu entries:', 'tools-for-woocommerce' ) . '</strong></p><ul>';
            foreach ( $suppressed as $key => $label ) {
                $url = add_query_arg( 'tab', 'tidy', DDW_TWC_Settings::url() ) . '#ddw-twc-' . $key;
                echo '<li><a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></li>';
            }
            echo '</ul><p>' . esc_html__( 'Change these options under Tidy shop → Navigation. Other plugins can change menus separately.', 'tools-for-woocommerce' ) . '</p></aside>';
        }
        echo '<form method="post" id="tfwc-shop-menus-form">';
        wp_nonce_field( 'tfwc_shop_menus' );
        echo '<input type="hidden" name="entry_count" value="' . esc_attr( count( $catalog ) ) . '"><input type="hidden" name="revision" value="' . esc_attr( self::revision() ) . '"><section class="tfwc-menu-config"><label class="tfwc-menu-split-choice"><input type="checkbox" id="tfwc-menu-split" name="split" value="1"' . checked( $options['split_admin_menu'], true, false ) . '> ' . esc_html__( 'Split the WooCommerce menu into shop and management', 'tools-for-woocommerce' ) . '</label><p class="description">' . esc_html__( 'Drag menu entries or use the arrow buttons.', 'tools-for-woocommerce' ) . '</p><details class="tfwc-menu-help"><summary>' . esc_html__( 'About menu management', 'tools-for-woocommerce' ) . '</summary><p>' . esc_html__( 'Applies to this site for all users. Original page permissions remain in force. Hidden pages remain reachable by direct links and QuickNav.', 'tools-for-woocommerce' ) . '</p><p>' . esc_html__( 'Drag entries or use Up and Down. Without split menus, entries stay in their original menus; visibility and order still apply. Assignments are remembered when switching modes.', 'tools-for-woocommerce' ) . '</p></details></section><div class="tfwc-menu-table"><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Menu entry', 'tools-for-woocommerce' ) . '</th><th>' . esc_html__( 'Source and purpose', 'tools-for-woocommerce' ) . '</th><th>' . esc_html__( 'Placement', 'tools-for-woocommerce' ) . '</th><th>' . esc_html__( 'Menu order', 'tools-for-woocommerce' ) . '</th></tr></thead><tbody>';
        foreach ( $catalog as $id => $info ) {
            $area = $layout[$id]['area'] ?? $info['area'];
            if ( ( $info['protected'] && 'hidden' === $area ) || ( 'grouped' === $area && 'grouped' !== $info['area'] ) ) { $area = $info['area']; }
            $home = $layout[$id]['home'] ?? ( 'hidden' === $area ? $info['area'] : $area );
            $choices = $options['split_admin_menu'] ? array( 'shop' => __( 'Shop', 'tools-for-woocommerce' ), 'management' => __( 'Management', 'tools-for-woocommerce' ), 'hidden' => __( 'Hidden', 'tools-for-woocommerce' ) ) : array( 'show' => __( 'Show', 'tools-for-woocommerce' ), 'hidden' => __( 'Hidden', 'tools-for-woocommerce' ) );
            if ( $options['split_admin_menu'] && 'grouped' === $info['area'] ) { $choices['grouped'] = __( 'Grouped under Analytics', 'tools-for-woocommerce' ); }
            echo '<tr data-analytics-root="' . ( '/analytics/overview' === self::report_path( $info['url'] ) ? '1' : '0' ) . '" data-entry="' . esc_attr( $id ) . '" data-parent="' . esc_attr( $info['parent'] ) . '" data-parent-label="' . esc_attr( $info['parent_label'] ) . '" data-parent-order="' . esc_attr( $info['parent_order'] ) . '" data-label="' . esc_attr( $info['label'] ) . '" data-home="' . esc_attr( $home ) . '" data-default="' . esc_attr( $info['area'] ) . '" data-protected="' . ( $info['protected'] ? '1' : '0' ) . '"><td><span class="tfwc-drag-handle" draggable="true" title="' . esc_attr__( 'Drag to move', 'tools-for-woocommerce' ) . '" aria-hidden="true">⠿</span><input type="hidden" name="order[]" value="' . esc_attr( $id ) . '"><input type="hidden" data-home-field name="home[' . esc_attr( $id ) . ']" value="' . esc_attr( $home ) . '"><strong>' . esc_html( $info['label'] ) . '</strong><details class="tfwc-menu-rename"><summary>' . esc_html__( 'Rename', 'tools-for-woocommerce' ) . '</summary><label>' . esc_html__( 'Name in the left admin menu only', 'tools-for-woocommerce' ) . '<br><small>' . esc_html( $info['label'] ) . '</small>' . '<input type="text" data-menu-label name="labels[' . esc_attr( $id ) . ']" maxlength="80" placeholder="' . esc_attr( $info['label'] ) . '" value="' . esc_attr( $layout[$id]['label'] ?? '' ) . '"></label><button type="button" class="button-link" data-original-label>' . esc_html__( 'Use original name', 'tools-for-woocommerce' ) . '</button><p class="description">' . esc_html__( 'Page titles and toolbar labels stay unchanged. Leave empty to use the original name.', 'tools-for-woocommerce' ) . '</p></details>';
            if ( $layout && ! isset( $layout[$id] ) ) { echo ' <span class="ddw-twc-module-badge is-active">' . esc_html__( 'New entry', 'tools-for-woocommerce' ) . '</span>'; }
            echo '</td><td><strong>' . esc_html( $info['origin'] ) . '</strong><br><small>' . esc_html__( 'Original menu:', 'tools-for-woocommerce' ) . ' ' . esc_html( $info['parent_label'] ) . '</small><p>' . esc_html( $info['description'] ) . '</p></td><td><label><span class="screen-reader-text">' . esc_html( $info['label'] ) . '</span><select name="placement[' . esc_attr( $id ) . ']">';
            foreach ( $choices as $key => $label ) { if ( $info['protected'] && 'hidden' === $key ) { continue; } echo '<option value="' . esc_attr( $key ) . '"' . selected( $options['split_admin_menu'] ? $area : ( 'hidden' === $area ? 'hidden' : 'show' ), $key, false ) . '>' . esc_html( $label ) . '</option>'; }
            /* translators: %s: Menu entry name. */
            $up = sprintf( __( 'Move up: %s', 'tools-for-woocommerce' ), $info['label'] );
            /* translators: %s: Menu entry name. */
            $down = sprintf( __( 'Move down: %s', 'tools-for-woocommerce' ), $info['label'] );
            echo '</select></label></td><td><button type="button" class="button" data-move="up" aria-label="' . esc_attr( $up ) . '">↑</button> <button type="button" class="button" data-move="down" aria-label="' . esc_attr( $down ) . '">↓</button></td></tr>';
        }
        echo '</tbody></table></div><p id="tfwc-menu-order-status" role="status"></p><h2>' . esc_html__( 'Preview', 'tools-for-woocommerce' ) . '</h2><div id="tfwc-menu-preview" aria-live="polite"></div><p class="description">' . esc_html__( 'Preview only. The menu changes after saving. New entries use the standard placement; unavailable entries keep their saved preferences.', 'tools-for-woocommerce' ) . '</p><p><button type="submit" class="button button-primary">' . esc_html__( 'Save shop menus', 'tools-for-woocommerce' ) . '</button> <button type="submit" name="intent" value="reset" class="button">' . esc_html__( 'Restore standard layout', 'tools-for-woocommerce' ) . '</button></p></form></div></section>';
        DDW_TWC_Settings::footer();
        echo '</div>';
    }

    private static function url( string $slug, string $parent = self::CORE ): string {
        $slug = html_entity_decode( $slug, ENT_QUOTES, 'UTF-8' );
        if ( preg_match( '~^(?:[a-z][a-z0-9+.-]*:|/)|^[^?]+\.php(?:\?|$)~i', $slug ) ) { return $slug; }
        $base = str_starts_with( $parent, 'edit.php?' ) ? $parent . '&' : 'admin.php?';
        return $base . 'page=' . $slug;
    }

    private static function route( string $url ): array {
        $path = wp_parse_url( $url, PHP_URL_PATH );
        $query = wp_parse_url( $url, PHP_URL_QUERY );
        parse_str( is_string( $query ) ? $query : '', $args );
        ksort( $args );
        return array( basename( (string) $path ), $args );
    }

    private static function key( string $url ): string {
        $host = wp_parse_url( $url, PHP_URL_HOST );
        if ( $host === wp_parse_url( admin_url(), PHP_URL_HOST ) ) { $host = null; }
        return wp_json_encode( array( $host, self::route( $url ) ) );
    }

    private static function payment( string $slug ): bool {
        $url = self::url( $slug );
        list( , $args ) = self::route( $url );
        return in_array( $args['page'] ?? '', array( 'woocommerce-payments', 'wc-payments', 'wcpay' ), true )
            || DDW_TWC_Commerce::is_payment_settings_link( $url );
    }

    private static function subscription( string $slug ): bool {
        list( $file, $args ) = self::route( self::url( $slug ) );
        return 'shop_subscription' === ( $args['post_type'] ?? '' ) || in_array( $args['page'] ?? '', array( 'wc-orders--shop_subscription', 'woocommerce-subscriptions', 'wc-subscriptions' ), true );
    }

    private static function rank( string $url ): int {
        list( $file, $args ) = self::route( $url );
        $page = $args['page'] ?? '';
        $path = $args['path'] ?? '';
        $type = $args['post_type'] ?? '';
        if ( 'wc-orders' === $page || 'shop_order' === $type ) { return 10; }
        if ( 'tfwc-customers' === $page || ( 'wc-admin' === $page && '/customers' === $path ) ) { return 20; }
        if ( 'product' === $type && ! $page && 'edit.php' === $file ) { return 30; }
        if ( 'product' === $type && 'post-new.php' === $file ) { return 31; }
        if ( 'product' === $type && ( 'edit-tags.php' === $file || 'product_attributes' === $page ) ) { return 32; }
        if ( 'wc-admin' === $page && '/analytics/overview' === $path ) { return 25; }
        if ( self::payment( $url ) ) { return 21; }
        if ( self::subscription( $url ) ) { return 22; }
        if ( 'wc-settings' === $page && count( $args ) === 1 ) { return 100; }
        if ( in_array( $page, array( 'tools-for-woocommerce', 'tfwc-email-designer', 'wc-status' ), true ) ) { return 110; }
        return 120;
    }

    /** Resolve the selected item, preferring the most specific registered route. */
    public static function selected( array $display, string $request, string $type = '', string $taxonomy = '' ): ?array {
        list( $file, $args ) = self::route( $request );
        $route_keys = array_flip( array( 'page', 'path', 'post_type', 'taxonomy' ) );
        $best = null;
        $specificity = -1;
        foreach ( $display as $parent => $rows ) {
            foreach ( $rows as $row ) {
                if ( wp_parse_url( $row[2], PHP_URL_HOST ) ) { continue; }
                list( $target_file, $target ) = self::route( $row[2] );
                if ( $file !== $target_file || ! $target || array_intersect_key( $target, $route_keys ) !== array_intersect_key( $args, $route_keys )
                    || array_intersect_key( $args, $target ) !== $target ) { continue; }
                if ( count( $target ) > $specificity ) { $best = array( $parent, $row[2] ); $specificity = count( $target ); }
            }
        }
        if ( $best ) { return $best; }
        if ( 'admin.php' === $file && self::report_path( $request ) ) {
            foreach ( $display as $parent => $rows ) {
                foreach ( $rows as $row ) {
                    if ( self::key( $row[2] ) === self::key( self::url( self::ANALYTICS ) ) ) { return array( $parent, $row[2] ); }
                }
            }
        }

        $fallback = match ( true ) {
            'term.php' === $file && $taxonomy && is_object_in_taxonomy( 'product', $taxonomy ) => 'edit-tags.php?taxonomy=' . $taxonomy . '&post_type=product',
            'product' === $type && 'post.php' === $file => self::PRODUCTS,
            'shop_order' === $type && 'post.php' === $file => 'edit.php?post_type=shop_order',
            'shop_subscription' === $type && 'post.php' === $file => 'edit.php?post_type=shop_subscription',
            default => '',
        };
        if ( $fallback ) {
            foreach ( $display[ self::CORE ] ?? array() as $row ) {
                if ( self::key( $row[2] ) === self::key( $fallback ) ) { return array( self::CORE, $row[2] ); }
            }
        }
        return null;
    }

    private static function report_path( string $url ): string {
        list( $file, $args ) = self::route( $url );
        $path = $args['path'] ?? '';
        if ( 'admin.php' !== $file || 'wc-admin' !== ( $args['page'] ?? '' ) || ! is_string( $path ) || ! str_starts_with( $path, '/analytics/' ) ) { return ''; }
        return in_array( substr( $path, strlen( '/analytics/' ) ), self::REPORTS, true ) ? $path : '';
    }

    public static function report_navigation(): void {
        $request = isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
        $path = self::report_path( $request );
        if ( ! $path || count( self::$reports ) < 2 ) { return; }
        echo '<form action="' . esc_url( admin_url( 'admin.php' ) ) . '" method="get" class="wrap tfwc-analytics-navigation"><input type="hidden" name="page" value="wc-admin"><label for="tfwc-analytics-report">' . esc_html__( 'Analytics report', 'tools-for-woocommerce' ) . '</label> <select id="tfwc-analytics-report" name="path">';
        foreach ( self::$reports as $row ) {
            $target = self::report_path( $row[2] );
            echo '<option value="' . esc_attr( $target ) . '"' . selected( $target, $path, false ) . '>' . esc_html( wp_strip_all_tags( $row[0] ) ) . '</option>';
        }
        echo '</select> <button type="submit" class="button">' . esc_html__( 'Open report', 'tools-for-woocommerce' ) . '</button></form>';
    }

    private static function current(): ?array {
        $screen = get_current_screen();
        $request = isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
        return self::selected( self::$display, $request, $screen->post_type ?? '', $screen->taxonomy ?? '' );
    }

    public static function parent( $parent ) {
        global $menu, $submenu;
        if ( ! self::$processed && ! is_network_admin() && ! is_user_admin() ) {
            self::$processed = true;
            self::$catalog = self::catalog( (array) $menu, (array) $submenu );
            list( $menu, $submenu, self::$display, self::$reports ) = self::split( (array) $menu, (array) $submenu );
        }
        return self::current()[0] ?? $parent;
    }

    public static function child( $child, $parent ) {
        $active = self::current();
        return $active && $active[0] === $parent ? $active[1] : $child;
    }
}
