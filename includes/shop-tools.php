<?php
/** Optional product buyers, bounded CSV exports and a compact operational summary. */
defined( 'ABSPATH' ) || exit;
final class DDW_TWC_Shop_Tools {
    private const PAGE = 'tfwc-shop-tools';
    private const CRON = 'ddw_twc_summary_digest';
    private const LIMIT = 5000;

    /** Keep configuration accessible without WooCommerce; every runtime entry rechecks it. @return void */
    public static function register(): void {
        add_action( 'admin_menu', array( self::class, 'menu' ), 35 );
        add_action( 'admin_post_ddw_twc_tools_save', array( self::class, 'save' ) );
        add_action( 'admin_post_ddw_twc_data_csv', array( self::class, 'download' ) );
        add_action( 'add_meta_boxes_product', array( self::class, 'metabox' ) );
        add_filter( 'post_row_actions', array( self::class, 'product_link' ), 10, 2 );
        add_action( 'wp_dashboard_setup', array( self::class, 'dashboard' ) );
        add_action( 'init', array( self::class, 'schedule' ), 30 );
        add_action( self::CRON, array( self::class, 'digest' ) );
        add_action( 'rest_api_init', static function (): void {
            register_rest_route( 'tools-for-woocommerce/v1', '/product-buyers', array( 'methods' => 'GET', 'callback' => array( self::class, 'buyers' ), 'permission_callback' => static fn() => self::enabled( 'buyers_enabled' ), 'args' => array(
                'product' => array( 'type' => 'integer', 'minimum' => 1, 'required' => true ), 'page' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100000, 'default' => 1 ), 'status' => array( 'type' => 'string', 'default' => '' ),
            ) ) );
        } );
    }
    /** @return bool Whether commerce can be used without activation side effects. */
    private static function commerce(): bool { return ! class_exists( 'Deckerweb_Purify_WooCommerce_V1', false ) && ! class_exists( 'DDW_Purify_WooCommerce', false ) && defined( 'WC_VERSION' ) && version_compare( WC_VERSION, '11.1.2', '>=' ) && function_exists( 'wc_get_orders' ); }
    /** @return bool Staff access retains native order capabilities. */
    public static function allowed(): bool { return current_user_can( 'manage_options' ) || current_user_can( 'manage_woocommerce' ) && current_user_can( 'edit_shop_orders' ); }
    /** @param string $key Module option. @return bool */
    public static function enabled( string $key ): bool { return self::commerce() && current_user_can( 'manage_woocommerce' ) && current_user_can( 'edit_shop_orders' ) && ! empty( DDW_TWC_Settings::options()[$key] ); }
    /** @param array $args Query additions. @return string */
    public static function url( array $args = array() ): string { return add_query_arg( array_merge( array( 'page' => self::PAGE ), $args ), admin_url( 'admin.php' ) ); }
    /** @param mixed $raw Portable digest configuration. @return array */
    public static function clean_digest( $raw ): array {
        $r = is_array( $raw ) ? $raw : array();
        return array( 'enabled' => ( $r['enabled'] ?? false ) === true, 'recipient' => is_string( $r['recipient'] ?? null ) ? sanitize_email( $r['recipient'] ) : '', 'frequency' => ( $r['frequency'] ?? '' ) === 'weekly' ? 'weekly' : 'daily' );
    }
    /** @return void */
    public static function menu(): void {
        $o = DDW_TWC_Settings::options();
        $hook = add_submenu_page( $o['buyers_enabled'] || $o['exports_enabled'] || $o['summary_enabled'] ? 'woocommerce' : null, __( 'Shop tools', 'tools-for-woocommerce' ), __( 'Shop tools', 'tools-for-woocommerce' ), current_user_can( 'manage_options' ) ? 'manage_options' : 'manage_woocommerce', self::PAGE, array( self::class, 'page' ) );
        add_action( 'load-' . $hook, static function (): void { add_action( 'admin_enqueue_scripts', static function (): void { DDW_TWC_Settings::chrome_assets(); wp_enqueue_style( 'tfwc-shop-tools', plugins_url( 'assets/shop-tools.css', DDW_TWC_FILE ), array(), DDW_TWC_VERSION . '.' . filemtime( dirname( DDW_TWC_FILE ) . '/assets/shop-tools.css' ) ); } ); } );
    }
    /** @return void */
    public static function metabox(): void { if ( self::enabled( 'buyers_enabled' ) ) { add_meta_box( 'tfwc-buyers', __( 'Product buyers', 'tools-for-woocommerce' ), static function ( $p ): void { echo '<a class="button" href="' . esc_url( self::url( array( 'view' => 'buyers', 'product' => $p->ID ) ) ) . '">' . esc_html__( 'Open product buyers', 'tools-for-woocommerce' ) . '</a><p>' . esc_html__( 'Includes variants. Uses the WooCommerce Analytics order index.', 'tools-for-woocommerce' ) . '</p>'; }, 'product', 'side' ); } }
    /** @param array $actions Row actions. @param WP_Post $post Native product. @return array */
    public static function product_link( array $actions, $post ): array { if ( $post->post_type === 'product' && self::enabled( 'buyers_enabled' ) && current_user_can( 'edit_post', $post->ID ) ) { $actions['tfwc_buyers'] = '<a href="' . esc_url( self::url( array( 'view' => 'buyers', 'product' => $post->ID ) ) ) . '">' . esc_html__( 'Product buyers', 'tools-for-woocommerce' ) . '</a>'; } return $actions; }
    /** Product order index, live native orders rechecked before exposing contact information.
     * @param WP_REST_Request $r Validated request. @return WP_REST_Response|WP_Error
     */
    public static function buyers( $r ) {
        $p = wc_get_product( $r['product'] );
        if ( ! $p || ! current_user_can( 'edit_post', $p->get_parent_id() ?: $p->get_id() ) ) { return new WP_Error( 'tfwc_product', __( 'Product unavailable.', 'tools-for-woocommerce' ), array( 'status' => 403 ) ); }
        global $wpdb;
        $status = sanitize_key( $r['status'] ?? '' ); $all = array_keys( wc_get_order_statuses() );
        if ( $status && ! in_array( 'wc-' . $status, $all, true ) ) { return new WP_Error( 'tfwc_status', __( 'Invalid order status.', 'tools-for-woocommerce' ), array( 'status' => 400 ) ); }
        $statuses = $status ? array( 'wc-' . $status ) : array( 'wc-processing', 'wc-completed' );
        $first = $statuses[0]; $second = $statuses[1] ?? $first;
        $total = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(DISTINCT l.order_id) FROM %i l INNER JOIN %i s ON s.order_id=l.order_id WHERE (l.product_id=%d OR l.variation_id=%d) AND (s.status=%s OR s.status=%s) AND s.parent_id=0', $wpdb->prefix . 'wc_order_product_lookup', $wpdb->prefix . 'wc_order_stats', $p->get_id(), $p->get_id(), $first, $second ) );
        $page = max( 1, (int) ( $r['page'] ?? 1 ) );
        $ids = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT l.order_id FROM %i l INNER JOIN %i s ON s.order_id=l.order_id WHERE (l.product_id=%d OR l.variation_id=%d) AND (s.status=%s OR s.status=%s) AND s.parent_id=0 ORDER BY l.order_id DESC LIMIT 20 OFFSET %d', $wpdb->prefix . 'wc_order_product_lookup', $wpdb->prefix . 'wc_order_stats', $p->get_id(), $p->get_id(), $first, $second, ( $page - 1 ) * 20 ) );
        $items = array();
        foreach ( $ids as $id ) {
            $o = wc_get_order( $id ); if ( ! $o || ! current_user_can( 'edit_shop_order', $id ) || ! in_array( 'wc-' . $o->get_status(), $statuses, true ) ) { continue; }
            $matches = array(); foreach ( $o->get_items() as $item ) { if ( in_array( $p->get_id(), array( $item->get_product_id(), $item->get_variation_id() ), true ) ) { $matches[] = $item->get_name(); } }
            if ( ! $matches ) { continue; }
            $customer_id = self::customer_index( $o );
            $items[] = array( 'name' => trim( $o->get_billing_first_name() . ' ' . $o->get_billing_last_name() ) ?: $o->get_billing_email(), 'kind' => $o->get_customer_id() ? __( 'Customer account', 'tools-for-woocommerce' ) : __( 'Guest', 'tools-for-woocommerce' ), 'products' => implode( ', ', array_unique( $matches ) ), 'customer' => $customer_id && DDW_TWC_Customers::allowed() ? add_query_arg( array( 'page' => 'tfwc-customers', 'customer' => $customer_id ), admin_url( 'admin.php' ) ) : '', 'order' => $o->get_order_number(), 'url' => $o->get_edit_order_url(), 'date' => $o->get_date_created() ? wc_format_datetime( $o->get_date_created() ) : '', 'status' => wc_get_order_status_name( $o->get_status() ) );
        }
        $response = new WP_REST_Response( array( 'items' => $items, 'total' => $total, 'pages' => (int) ceil( $total / 20 ) ) ); $response->header( 'Cache-Control', 'private, no-store' ); return $response;
    }
    /** @param WC_Order $order Order identity, guest never merged into an account. @return int */
    private static function customer_index( $order ): int {
        global $wpdb;
        if ( $order->get_customer_id() ) { return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT MIN(customer_id) FROM %i WHERE user_id=%d', $wpdb->prefix . 'wc_customer_lookup', $order->get_customer_id() ) ); }
        return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT MIN(customer_id) FROM %i WHERE (user_id=0 OR user_id IS NULL) AND LOWER(email)=LOWER(%s)', $wpdb->prefix . 'wc_customer_lookup', $order->get_billing_email() ) );
    }
    /** @return void */
    public static function page(): void {
        if ( ! self::allowed() ) { wp_die( esc_html__( 'Access denied.', 'tools-for-woocommerce' ), '', array( 'response' => 403 ) ); }
        $view = isset( $_GET['view'] ) && is_string( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : 'options';
        $o = DDW_TWC_Settings::options();
        echo '<div class="wrap ddw-twc-root tfwc-tools-root">'; DDW_TWC_Settings::header( __( 'Shop tools', 'tools-for-woocommerce' ) );
        echo '<p><a class="button" href="' . esc_url( add_query_arg( 'tab', 'modules', DDW_TWC_Settings::url() ) ) . '">← ' . esc_html__( 'Back to modules', 'tools-for-woocommerce' ) . '</a></p><nav class="tfwc-tools-nav">';
        foreach ( array( 'options' => __( 'Options', 'tools-for-woocommerce' ), 'buyers' => __( 'Product buyers', 'tools-for-woocommerce' ), 'export' => __( 'CSV exports', 'tools-for-woocommerce' ), 'summary' => __( 'Shop summary', 'tools-for-woocommerce' ) ) as $key => $label ) { echo '<a class="button" href="' . esc_url( self::url( array( 'view' => $key ) ) ) . '">' . esc_html( $label ) . '</a> '; } echo '</nav>';
        if ( isset( $_GET['saved'] ) ) { echo '<p role="status">' . esc_html__( 'Settings saved.', 'tools-for-woocommerce' ) . '</p>'; }
        if ( ! self::commerce() ) { echo '<p class="notice notice-warning">' . esc_html__( 'WooCommerce 11.1.2 or newer is required. Configuration remains available.', 'tools-for-woocommerce' ) . '</p>'; }
        if ( $view === 'options' ) { self::options_form( $o ); }
        elseif ( $view === 'buyers' && self::enabled( 'buyers_enabled' ) ) { self::buyers_page(); }
        elseif ( $view === 'export' && self::enabled( 'exports_enabled' ) ) { self::export_form(); }
        elseif ( $view === 'summary' && self::enabled( 'summary_enabled' ) ) { $period = isset( $_GET['digest_preview'] ) ? self::digest_period( $o['summary_digest']['frequency'] ) : array( current_datetime()->setTime( 0, 0 ), current_datetime() ); echo wp_kses_post( self::summary_html( $period[0], $period[1] ) ); }
        else { echo '<p>' . esc_html__( 'Enable this module in Options first.', 'tools-for-woocommerce' ) . '</p>'; }
        DDW_TWC_Settings::footer(); echo '</div>';
    }
    /** @param array $o Current complete settings. @return void */
    private static function options_form( array $o ): void {
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="tfwc-tools-card"><input type="hidden" name="action" value="ddw_twc_tools_save">'; wp_nonce_field( 'ddw_twc_tools_save' );
        echo '<input type="hidden" name="revision" value="' . esc_attr( hash( 'sha256', serialize( array_intersect_key( $o, array_flip( array( 'buyers_enabled', 'exports_enabled', 'summary_enabled', 'summary_digest' ) ) ) ) ) ) . '">';
        foreach ( array( 'buyers_enabled' => __( 'Enable product buyers', 'tools-for-woocommerce' ), 'exports_enabled' => __( 'Enable CSV exports', 'tools-for-woocommerce' ), 'summary_enabled' => __( 'Enable shop summary', 'tools-for-woocommerce' ) ) as $key => $text ) { echo '<p><label><input type="checkbox" name="' . esc_attr( $key ) . '" value="1" ' . checked( $o[$key], true, false ) . '> ' . esc_html( $text ) . '</label></p>'; }
        echo '<h2>' . esc_html__( 'Optional summary email', 'tools-for-woocommerce' ) . '</h2><p>' . esc_html__( 'Off by default. Sends the previous complete day or week around 08:00 shop time. No customer addresses are included. Delivery depends on WP-Cron.', 'tools-for-woocommerce' ) . '</p><p><label><input type="checkbox" name="digest_enabled" value="1" ' . checked( $o['summary_digest']['enabled'], true, false ) . '> ' . esc_html__( 'Enable scheduled summary email', 'tools-for-woocommerce' ) . '</label></p><p><label>' . esc_html__( 'Recipient', 'tools-for-woocommerce' ) . ' <input type="email" name="recipient" value="' . esc_attr( $o['summary_digest']['recipient'] ) . '"></label></p><p><label>' . esc_html__( 'Frequency', 'tools-for-woocommerce' ) . ' <select name="frequency"><option value="daily" ' . selected( $o['summary_digest']['frequency'], 'daily', false ) . '>' . esc_html__( 'Daily', 'tools-for-woocommerce' ) . '</option><option value="weekly" ' . selected( $o['summary_digest']['frequency'], 'weekly', false ) . '>' . esc_html__( 'Weekly (Monday)', 'tools-for-woocommerce' ) . '</option></select></label></p><p><a href="' . esc_url( self::url( array( 'view' => 'summary', 'digest_preview' => '1' ) ) ) . '">' . esc_html__( 'Preview summary without sending', 'tools-for-woocommerce' ) . '</a></p><button class="button button-primary">' . esc_html__( 'Save changes', 'tools-for-woocommerce' ) . '</button></form>';
    }
    /** Save only owned keys under revision/write lock; no summary email is sent here. @return void */
    public static function save(): void {
        if ( ! self::allowed() ) { wp_die( esc_html__( 'Access denied.', 'tools-for-woocommerce' ), '', array( 'response' => 403 ) ); } check_admin_referer( 'ddw_twc_tools_save' );
        $result = DDW_TWC_Write_Lock::run( static function () {
            check_admin_referer( 'ddw_twc_tools_save' );
            $o = DDW_TWC_Settings::options(); $owned = array_intersect_key( $o, array_flip( array( 'buyers_enabled', 'exports_enabled', 'summary_enabled', 'summary_digest' ) ) );
            $revision = isset( $_POST['revision'] ) && is_string( $_POST['revision'] ) ? sanitize_text_field( wp_unslash( $_POST['revision'] ) ) : '';
            if ( ! hash_equals( hash( 'sha256', serialize( $owned ) ), $revision ) ) { return new WP_Error( 'tfwc_stale', __( 'Settings changed elsewhere. Reload before saving.', 'tools-for-woocommerce' ) ); }
            foreach ( array( 'buyers_enabled', 'exports_enabled', 'summary_enabled' ) as $key ) { $o[$key] = isset( $_POST[$key] ) && $_POST[$key] === '1'; }
            $recipient = isset( $_POST['recipient'] ) && is_string( $_POST['recipient'] ) ? sanitize_email( wp_unslash( $_POST['recipient'] ) ) : '';
            $o['summary_digest'] = self::clean_digest( array( 'enabled' => isset( $_POST['digest_enabled'] ), 'recipient' => $recipient, 'frequency' => isset( $_POST['frequency'] ) && $_POST['frequency'] === 'weekly' ? 'weekly' : 'daily' ) );
            if ( $o['summary_digest']['enabled'] && ( ! $o['summary_enabled'] || ! is_email( $recipient ) ) ) { return new WP_Error( 'tfwc_recipient', __( 'Enable the summary and enter a valid recipient first.', 'tools-for-woocommerce' ) ); }
            update_option( DDW_TWC_Settings::OPTION, $o ); foreach ( $owned as $key => $unused ) { if ( DDW_TWC_Settings::options()[$key] !== $o[$key] ) { return new WP_Error( 'tfwc_save', __( 'Could not save the shop settings.', 'tools-for-woocommerce' ) ); } } if ( $owned['summary_digest'] !== $o['summary_digest'] ) { wp_clear_scheduled_hook( self::CRON ); } return true;
        } );
        if ( is_wp_error( $result ) ) { wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 409 ) ); }
        self::schedule(); wp_safe_redirect( self::url( array( 'saved' => '1' ) ) ); exit;
    }
    /** @return void */
    private static function buyers_page(): void {
        $product = isset( $_GET['product'] ) ? absint( $_GET['product'] ) : 0;
        echo '<section class="tfwc-tools-card"><h2>' . esc_html__( 'Product buyers', 'tools-for-woocommerce' ) . '</h2><p>' . esc_html__( 'One row per matching order, including variants. Processing and completed by default. Uses the Analytics index; missing orders may need its native rebuild. Customer links require the Customer overview module.', 'tools-for-woocommerce' ) . '</p><form method="get"><input type="hidden" name="page" value="tfwc-shop-tools"><input type="hidden" name="view" value="buyers"><p><label>' . esc_html__( 'Product or variation ID', 'tools-for-woocommerce' ) . ' <input type="number" min="1" name="product" value="' . esc_attr( $product ?: '' ) . '" required></label> '; self::status_select( 'status', isset( $_GET['status'] ) && is_string( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '' ); echo ' <button class="button">' . esc_html__( 'Show buyers', 'tools-for-woocommerce' ) . '</button></p></form><div id="tfwc-buyers" data-product="' . esc_attr( $product ) . '"></div></section>';
        wp_enqueue_script( 'tfwc-buyers', plugins_url( 'assets/product-buyers.js', DDW_TWC_FILE ), array( 'wp-api-fetch' ), DDW_TWC_VERSION . '.' . filemtime( dirname( DDW_TWC_FILE ) . '/assets/product-buyers.js' ), true );
        wp_localize_script( 'tfwc-buyers', 'tfwcBuyers', array( 'path' => '/tools-for-woocommerce/v1/product-buyers', 'de' => str_starts_with( determine_locale(), 'de' ) ) );
    }
    /** @param string $name Field name. @param string $selected Chosen status. @return void */
    private static function status_select( string $name, string $selected ): void {
        echo '<label>' . esc_html__( 'Order status', 'tools-for-woocommerce' ) . ' <select name="' . esc_attr( $name ) . '"><option value="">' . esc_html__( 'Processing and completed', 'tools-for-woocommerce' ) . '</option>';
        foreach ( wc_get_order_statuses() as $key => $label ) { echo '<option value="' . esc_attr( substr( $key, 3 ) ) . '" ' . selected( $selected, substr( $key, 3 ), false ) . '>' . esc_html( $label ) . '</option>'; } echo '</select></label>';
    }
    /** @return array<string,string> Exported field allowlist. */
    public static function columns(): array { return array( 'order' => __( 'Order', 'tools-for-woocommerce' ), 'date' => __( 'Date', 'tools-for-woocommerce' ), 'status' => __( 'Status', 'tools-for-woocommerce' ), 'name' => __( 'Name', 'tools-for-woocommerce' ), 'kind' => __( 'Type', 'tools-for-woocommerce' ), 'email' => __( 'Email', 'tools-for-woocommerce' ), 'city' => __( 'City', 'tools-for-woocommerce' ), 'products' => __( 'Products', 'tools-for-woocommerce' ), 'count' => __( 'Orders', 'tools-for-woocommerce' ), 'total' => __( 'Net order total including tax and shipping', 'tools-for-woocommerce' ), 'currency' => __( 'Currency', 'tools-for-woocommerce' ), 'first' => __( 'First order in period', 'tools-for-woocommerce' ), 'last' => __( 'Last order in period', 'tools-for-woocommerce' ) ); }
    /** @return void */
    private static function export_form(): void {
        wp_enqueue_script( 'tfwc-shop-tools-form', plugins_url( 'assets/shop-tools.js', DDW_TWC_FILE ), array(), DDW_TWC_VERSION . '.' . filemtime( dirname( DDW_TWC_FILE ) . '/assets/shop-tools.js' ), true );
        echo '<section class="tfwc-tools-card"><h2>' . esc_html__( 'CSV exports', 'tools-for-woocommerce' ) . '</h2><p>' . esc_html__( 'UTF-8 for Excel, protected text cells, maximum 5,000 source orders per export. No orders are changed. Customers with mixed currencies receive separate rows. Status and period refer to order creation dates.', 'tools-for-woocommerce' ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ddw_twc_data_csv">'; wp_nonce_field( 'ddw_twc_data_csv' );
        echo '<div class="tfwc-tools-grid"><label>' . esc_html__( 'Export template', 'tools-for-woocommerce' ) . ' <select name="kind"><option value="orders">' . esc_html__( 'Orders', 'tools-for-woocommerce' ) . '</option><option value="customers" ' . selected( isset( $_GET['template'] ) && $_GET['template'] === 'customers', true, false ) . '>' . esc_html__( 'Customers', 'tools-for-woocommerce' ) . '</option></select></label><label>' . esc_html__( 'Delimiter', 'tools-for-woocommerce' ) . ' <select name="delimiter"><option value=";">;</option><option value=",">,</option></select></label><label>' . esc_html__( 'From (inclusive)', 'tools-for-woocommerce' ) . '<input type="date" name="from"></label><label>' . esc_html__( 'Through (inclusive)', 'tools-for-woocommerce' ) . '<input type="date" name="to"></label>'; self::status_select( 'status', '' ); echo '</div><fieldset><legend>' . esc_html__( 'Columns', 'tools-for-woocommerce' ) . '</legend><div class="tfwc-tools-checks">';
        foreach ( self::columns() as $key => $label ) { echo '<label><input type="checkbox" name="columns[]" value="' . esc_attr( $key ) . '" checked> ' . esc_html( $label ) . '</label>'; } echo '</div></fieldset>';
        foreach ( array( 'search', 'customer_kind', 'sort', 'direction' ) as $key ) { $v = isset( $_GET[$key] ) && is_string( $_GET[$key] ) ? sanitize_text_field( wp_unslash( $_GET[$key] ) ) : ''; echo '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( $v ) . '">'; }
        $active = array();
        foreach ( array( 'search', 'customer_kind' ) as $key ) { if ( ! empty( $_GET[$key] ) && is_string( $_GET[$key] ) ) { $active[] = sanitize_text_field( wp_unslash( $_GET[$key] ) ); } }
        if ( $active ) { echo '<p><strong>' . esc_html__( 'Active customer filters:', 'tools-for-woocommerce' ) . '</strong> ' . esc_html( implode( ' · ', $active ) ) . ' <a href="' . esc_url( self::url( array( 'view' => 'export', 'template' => 'customers' ) ) ) . '">' . esc_html__( 'Clear filters', 'tools-for-woocommerce' ) . '</a></p>'; }
        echo '<p>' . esc_html__( 'Only customers with matching orders are exported; account and guest identities remain separate.', 'tools-for-woocommerce' ) . '</p>';
        echo '<p>' . esc_html__( 'Customer search and account/guest filters are carried over from the Customer overview. Empty fields use the standard template. For an unrestricted customer list, return here without filters.', 'tools-for-woocommerce' ) . '</p><button class="button button-primary">' . esc_html__( 'Download CSV', 'tools-for-woocommerce' ) . '</button></form></section>';
    }
    /** @param mixed $value Cell content. @return string Spreadsheet-safe text. */
    public static function csv_cell( $value ): string { $s = str_replace( array( "\0", "\r", "\n" ), ' ', (string) $value ); return preg_match( '/^[\s\x00-\x1f]*[=+@\-]/u', $s ) ? "'" . $s : $s; }
    /** @param array $r Submitted filter values. @return array|WP_Error Native query arguments. */
    public static function order_args( array $r ) {
        $args = array( 'type' => 'shop_order', 'status' => array( 'wc-processing', 'wc-completed' ), 'limit' => 100, 'paginate' => true, 'orderby' => 'ID', 'order' => 'ASC' );
        if ( ! empty( $r['status'] ) ) { if ( ! is_string( $r['status'] ) || ! isset( wc_get_order_statuses()['wc-' . $r['status']] ) ) { return new WP_Error( 'tfwc_status', __( 'Invalid order status.', 'tools-for-woocommerce' ) ); } $args['status'] = array( 'wc-' . $r['status'] ); }
        $dates = array(); foreach ( array( 'from', 'to' ) as $key ) { $v = $r[$key] ?? ''; if ( ! is_string( $v ) || $v && ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/D', $v ) || ! checkdate( (int) substr( $v, 5, 2 ), (int) substr( $v, 8, 2 ), (int) substr( $v, 0, 4 ) ) ) ) { return new WP_Error( 'tfwc_dates', __( 'Check the date range.', 'tools-for-woocommerce' ) ); } $dates[$key] = $v; }
        if ( $dates['from'] && $dates['to'] && $dates['from'] > $dates['to'] ) { return new WP_Error( 'tfwc_dates', __( 'Check the date range.', 'tools-for-woocommerce' ) ); }
        if ( $dates['from'] || $dates['to'] ) { $start = $dates['from'] ? ( new DateTimeImmutable( $dates['from'], wp_timezone() ) )->getTimestamp() : 0; $end = $dates['to'] ? ( new DateTimeImmutable( $dates['to'], wp_timezone() ) )->setTime( 23, 59, 59 )->getTimestamp() : time(); $args['date_created'] = $start . '...' . $end; }
        return $args;
    }
    /** @param array $r Validated outside request; no download side effects. @return array|WP_Error */
    public static function export_rows( array $r ) {
        if ( ! self::enabled( 'exports_enabled' ) ) { return new WP_Error( 'tfwc_access', __( 'Access denied.', 'tools-for-woocommerce' ) ); }
        $args = self::order_args( $r ); if ( is_wp_error( $args ) ) { return $args; } $rows = array(); $start = microtime( true );
        if ( ! in_array( $r['kind'] ?? '', array( 'orders', 'customers' ), true ) ) { return new WP_Error( 'tfwc_kind', __( 'Invalid export template.', 'tools-for-woocommerce' ) ); }
        if ( ( $r['kind'] ?? '' ) === 'customers' ) {
            if ( ! DDW_TWC_Customers::allowed() ) { return new WP_Error( 'tfwc_customers', __( 'Enable Customer overview for customer exports.', 'tools-for-woocommerce' ) ); }
            $orders = self::orders_all( $args, $start ); if ( is_wp_error( $orders ) ) { return $orders; }
            $groups = array();
            foreach ( $orders as $order ) {
                $kind = $order->get_customer_id() ? 'account' : 'guest'; $email = $order->get_billing_email();
                $identity = $kind === 'account' ? 'u' . $order->get_customer_id() : ( $email ? 'g' . strtolower( $email ) : 'o' . $order->get_id() );
                $key = $identity . ':' . $order->get_currency(); $date = $order->get_date_created()?->date( 'c' ) ?? '';
                if ( ! isset( $groups[$key] ) ) { $groups[$key] = array( 'count' => 0, 'total' => 0, 'first' => $date, 'last' => $date, 'kind' => $kind, 'currency' => $order->get_currency() ); }
                $g = &$groups[$key]; $g['count']++; $g['total'] += (float) $order->get_total() - (float) $order->get_total_refunded(); $g['first'] = min( $g['first'], $date ); $g['last'] = max( $g['last'], $date );
                $g['name'] = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ) ?: $email; $g['email'] = $email; $g['city'] = $order->get_billing_city();
                if ( $kind === 'account' ) { $lookup = DDW_TWC_Customers::export_identity( self::customer_index( $order ) ); if ( $lookup ) { $g['name'] = trim( $lookup->first_name . ' ' . $lookup->last_name ) ?: $lookup->email; $g['email'] = $lookup->email; $g['city'] = $lookup->city; } }
                unset( $g );
            }
            $search = is_string( $r['search'] ?? null ) ? mb_strtolower( sanitize_text_field( substr( $r['search'], 0, 100 ) ) ) : '';
            $kind = in_array( $r['customer_kind'] ?? '', array( 'account', 'guest' ), true ) ? $r['customer_kind'] : 'all';
            foreach ( $groups as $g ) { if ( $kind !== 'all' && $g['kind'] !== $kind || $search && ! str_contains( mb_strtolower( $g['name'] . ' ' . $g['email'] . ' ' . $g['city'] ), $search ) ) { continue; } $g['total'] = wc_format_decimal( $g['total'], 2 ); $rows[] = $g; }
            $sort = array( 'name' => 'name', 'email' => 'email', 'city' => 'city', 'kind' => 'kind', 'orders' => 'count', 'last_order' => 'last' )[$r['sort'] ?? 'name'] ?? 'name'; $direction = ( $r['direction'] ?? '' ) === 'desc' ? -1 : 1;
            usort( $rows, static fn( $a, $b ) => $direction * ( $sort === 'count' ? $a[$sort] <=> $b[$sort] : strnatcasecmp( (string) $a[$sort], (string) $b[$sort] ) ) );
        } else {
            $orders = self::orders_all( $args, $start ); if ( is_wp_error( $orders ) ) { return $orders; }
            foreach ( $orders as $o ) { $names = array(); foreach ( $o->get_items() as $item ) { $names[] = $item->get_name() . ' × ' . $item->get_quantity(); } $rows[] = array( 'order' => $o->get_order_number(), 'date' => $o->get_date_created()?->date( 'c' ) ?? '', 'status' => wc_get_order_status_name( $o->get_status() ), 'name' => trim( $o->get_billing_first_name() . ' ' . $o->get_billing_last_name() ), 'kind' => $o->get_customer_id() ? __( 'Customer account', 'tools-for-woocommerce' ) : __( 'Guest', 'tools-for-woocommerce' ), 'email' => $o->get_billing_email(), 'city' => $o->get_billing_city(), 'products' => implode( ' | ', $names ), 'total' => wc_format_decimal( (float) $o->get_total() - (float) $o->get_total_refunded(), 2 ), 'currency' => $o->get_currency() ); }
        }
        return $rows;
    }
    /** Bounded read, shared by exports and summary. @param array $args Native query. @param float $start Time budget. @return array|WP_Error */
    private static function orders_all( array $args, float $start ) {
        $out = array(); for ( $page = 1; $page <= 50; $page++ ) { $args['page'] = $page; $result = wc_get_orders( $args ); if ( $result->total > self::LIMIT ) { return self::too_large(); } foreach ( $result->orders as $order ) { if ( ! current_user_can( 'edit_shop_order', $order->get_id() ) && ! doing_action( self::CRON ) ) { return new WP_Error( 'tfwc_order_access', __( 'An order is not accessible. Export stopped without a partial file.', 'tools-for-woocommerce' ) ); } $out[] = $order; } if ( microtime( true ) - $start > 20 || memory_get_usage( true ) > wp_convert_hr_to_bytes( ini_get( 'memory_limit' ) ) * 0.8 && ini_get( 'memory_limit' ) !== '-1' ) { return self::too_large(); } if ( $page >= $result->max_num_pages ) { break; } } return $out;
    }
    /** @return WP_Error */
    private static function too_large(): WP_Error { return new WP_Error( 'tfwc_export_limit', __( 'Selection too large. Narrow the date range or filters (maximum 5,000 orders/customers and 20 seconds).', 'tools-for-woocommerce' ) ); }
    /** Generate full private CSV before sending headers, so failures never look like successful partial files. @return void */
    public static function download(): void {
        if ( ! self::enabled( 'exports_enabled' ) ) { wp_die( esc_html__( 'Access denied.', 'tools-for-woocommerce' ), '', array( 'response' => 403 ) ); } check_admin_referer( 'ddw_twc_data_csv' );
        $r = wp_unslash( $_POST ); $rows = self::export_rows( $r ); if ( is_wp_error( $rows ) ) { wp_die( esc_html( $rows->get_error_message() ), '', array( 'response' => 400 ) ); }
        $cols = array_values( array_intersect( array_keys( self::columns() ), isset( $r['columns'] ) && is_array( $r['columns'] ) ? array_filter( $r['columns'], 'is_string' ) : array() ) ); if ( ! $cols ) { wp_die( esc_html__( 'Select at least one column.', 'tools-for-woocommerce' ), '', array( 'response' => 400 ) ); }
        $delimiter = ( $r['delimiter'] ?? '' ) === ',' ? ',' : ';'; $stream = fopen( 'php://temp/maxmemory:2097152', 'w+' );
        fwrite( $stream, "\xEF\xBB\xBF" ); fputcsv( $stream, array_map( static fn( $key ) => self::columns()[$key], $cols ), $delimiter, '"', '' );
        foreach ( $rows as $row ) { fputcsv( $stream, array_map( static fn( $key ) => self::csv_cell( $row[$key] ?? '' ), $cols ), $delimiter, '"', '' ); }
        rewind( $stream ); nocache_headers(); header( 'Content-Type: text/csv; charset=utf-8' ); header( 'X-Content-Type-Options: nosniff' ); header( 'Content-Disposition: attachment; filename="tfwc-export-' . gmdate( 'Y-m-d' ) . '.csv"' ); fpassthru( $stream ); fclose( $stream ); exit;
    }
    /** @param DateTimeImmutable $from Inclusive. @param DateTimeImmutable $to Inclusive. @return array|WP_Error */
    public static function summary( DateTimeImmutable $from, DateTimeImmutable $to ) {
        $orders = self::orders_all( array( 'type' => 'shop_order', 'status' => array( 'wc-processing', 'wc-completed' ), 'date_created' => $from->getTimestamp() . '...' . $to->getTimestamp(), 'limit' => 100, 'paginate' => true, 'orderby' => 'ID', 'order' => 'ASC' ), microtime( true ) );
        if ( is_wp_error( $orders ) ) { return $orders; } $currencies = array(); foreach ( $orders as $order ) { $c = $order->get_currency(); $currencies[$c] = ( $currencies[$c] ?? 0 ) + (float) $order->get_total() - (float) $order->get_total_refunded(); }
        return array( 'count' => count( $orders ), 'currencies' => $currencies, 'stock' => self::low_stock() );
    }
    /** Read only native product lookup/meta; no legacy order tables. @return array */
    private static function low_stock(): array {
        global $wpdb; $threshold = max( 0, (float) get_option( 'woocommerce_notify_low_stock_amount', 2 ) );
        return $wpdb->get_col( $wpdb->prepare( 'SELECT p.product_id FROM %i p INNER JOIN %i posts ON posts.ID=p.product_id LEFT JOIN %i m ON m.post_id=p.product_id AND m.meta_key=%s WHERE posts.post_status=%s AND p.stock_quantity IS NOT NULL AND p.stock_quantity <= CAST(COALESCE(NULLIF(m.meta_value,%s),%f) AS DECIMAL(20,6)) ORDER BY p.stock_quantity ASC LIMIT 51', $wpdb->prefix . 'wc_product_meta_lookup', $wpdb->posts, $wpdb->postmeta, '_low_stock_amount', 'publish', '', $threshold ) );
    }
    /** @param DateTimeImmutable $from Inclusive. @param DateTimeImmutable $to Inclusive. @return string Safe markup. */
    public static function summary_html( DateTimeImmutable $from, DateTimeImmutable $to, ?array $snapshot = null ): string {
        $s = $snapshot ?? self::summary( $from, $to ); if ( is_wp_error( $s ) ) { return '<p>' . esc_html( $s->get_error_message() ) . '</p>'; }
        $html = '<section class="tfwc-tools-card"><h2>' . esc_html__( 'Shop summary', 'tools-for-woocommerce' ) . '</h2><p>' . esc_html( $from->format( 'd.m.Y H:i' ) . ' – ' . $to->format( 'd.m.Y H:i' ) ) . '</p><p>' . esc_html__( 'Creation date; processing and completed; totals include tax/shipping minus refunds. Currencies are not combined. Stock is the current snapshot.', 'tools-for-woocommerce' ) . '</p><p><strong>' . esc_html__( 'Orders', 'tools-for-woocommerce' ) . ': ' . esc_html( $s['count'] ) . '</strong></p>';
        foreach ( $s['currencies'] as $currency => $amount ) { $html .= '<p><strong>' . esc_html( $currency ) . '</strong> ' . wp_kses_post( wc_price( $amount, array( 'currency' => $currency ) ) ) . '</p>'; }
        $html .= '<h3>' . esc_html__( 'Low stock (first 50 products/variations)', 'tools-for-woocommerce' ) . '</h3><ul>';
        foreach ( array_slice( $s['stock'], 0, 50 ) as $id ) { $p = wc_get_product( $id ); if ( $p ) { $html .= '<li>' . esc_html( $p->get_name() . ': ' . $p->get_stock_quantity() ) . '</li>'; } }
        if ( ! $s['stock'] ) { $html .= '<li>' . esc_html__( 'No low-stock products found.', 'tools-for-woocommerce' ) . '</li>'; }
        return $html . '</ul></section>';
    }
    /** @return void */
    public static function dashboard(): void { if ( self::enabled( 'summary_enabled' ) ) { wp_add_dashboard_widget( 'ddw_twc_summary', __( 'Shop summary', 'tools-for-woocommerce' ), static function (): void { echo wp_kses_post( self::summary_html( current_datetime()->setTime( 0, 0 ), current_datetime() ) ); } ); } }
    /** Schedule one shop-local event; never send on save or activate by import. @return void */
    public static function schedule(): void {
        $o = DDW_TWC_Settings::options(); $d = $o['summary_digest'];
        if ( ! self::commerce() || ! $o['summary_enabled'] || ! $d['enabled'] || ! is_email( $d['recipient'] ) ) { wp_clear_scheduled_hook( self::CRON ); return; }
        if ( ! wp_next_scheduled( self::CRON ) ) { $next = current_datetime()->setTime( 8, 0 ); if ( $next <= current_datetime() ) { $next = $next->modify( '+1 day' ); } if ( $d['frequency'] === 'weekly' ) { while ( $next->format( 'N' ) !== '1' ) { $next = $next->modify( '+1 day' ); } } wp_schedule_single_event( $next->getTimestamp(), self::CRON ); }
    }
    /** Same complete shop-local period for preview and scheduled email. @param string $frequency Daily/weekly. @return array */
    public static function digest_period( string $frequency ): array {
        $to = current_datetime()->setTime( 0, 0 )->modify( '-1 second' ); $from = $to->setTime( 0, 0 );
        if ( $frequency === 'weekly' ) { $from = current_datetime()->modify( 'monday this week' )->setTime( 0, 0 )->modify( '-7 days' ); $to = $from->modify( '+7 days -1 second' ); }
        return array( $from, $to );
    }
    /** Cron-only opt-in summary, duplicate guard, no customer details. @return void */
    public static function digest(): void {
        if ( ! doing_action( self::CRON ) ) { return; }
        $o = DDW_TWC_Settings::options(); $d = $o['summary_digest'];
        if ( ! self::commerce() || ! $o['summary_enabled'] || ! $d['enabled'] || ! is_email( $d['recipient'] ) ) { return; }
        [ $from, $to ] = self::digest_period( $d['frequency'] );
        $key = hash( 'sha256', $from->format( 'c' ) . $to->format( 'c' ) . $d['recipient'] );
        DDW_TWC_Write_Lock::run( static function () use ( $key, $d, $from, $to ) { if ( get_option( 'ddw_twc_digest_last' ) === $key ) { return false; } $data = self::summary( $from, $to ); if ( is_wp_error( $data ) ) { return false; } $sent = wp_mail( $d['recipient'], __( 'Shop summary', 'tools-for-woocommerce' ), self::summary_html( $from, $to, $data ), array( 'Content-Type: text/html; charset=UTF-8' ) ); if ( $sent ) { update_option( 'ddw_twc_digest_last', $key, false ); } return $sent; } );
        self::schedule();
    }
}
