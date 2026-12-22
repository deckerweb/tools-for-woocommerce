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
                'product' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ), 'customer' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ), 'from' => array( 'type' => 'string', 'default' => '' ), 'to' => array( 'type' => 'string', 'default' => '' ), 'page' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100000, 'default' => 1 ), 'status' => array( 'type' => 'string', 'default' => '' ),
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
        $hook = add_submenu_page( $o['buyers_enabled'] || $o['exports_enabled'] || $o['summary_enabled'] || $o['attention_enabled'] ? 'woocommerce' : null, __( 'Shop tools', 'tools-for-woocommerce' ), __( 'Shop tools', 'tools-for-woocommerce' ), current_user_can( 'manage_options' ) ? 'manage_options' : 'manage_woocommerce', self::PAGE, array( self::class, 'page' ) );
        add_action( 'load-' . $hook, static function (): void { $GLOBALS['title'] = __( 'Shop tools', 'tools-for-woocommerce' ); add_action( 'admin_enqueue_scripts', static function (): void { DDW_TWC_Settings::chrome_assets(); wp_enqueue_style( 'tfwc-shop-tools', plugins_url( 'assets/shop-tools.css', DDW_TWC_FILE ), array(), DDW_TWC_VERSION . '.' . filemtime( dirname( DDW_TWC_FILE ) . '/assets/shop-tools.css' ) ); } ); } );
    }
    /** @return void */
    public static function metabox(): void { if ( self::enabled( 'buyers_enabled' ) ) { add_meta_box( 'tfwc-buyers', __( 'Product buyers', 'tools-for-woocommerce' ), static function ( $p ): void { echo '<a class="button" href="' . esc_url( self::url( array( 'view' => 'buyers', 'product' => $p->ID ) ) ) . '">' . esc_html__( 'Open product buyers', 'tools-for-woocommerce' ) . '</a><p>' . esc_html__( 'Includes variants. Uses the WooCommerce Analytics order index.', 'tools-for-woocommerce' ) . '</p>'; }, 'product', 'side' ); } }
    /** @param array $actions Row actions. @param WP_Post $post Native product. @return array */
    public static function product_link( array $actions, $post ): array { if ( $post->post_type === 'product' && self::enabled( 'buyers_enabled' ) && current_user_can( 'edit_post', $post->ID ) ) { $actions['tfwc_buyers'] = '<a href="' . esc_url( self::url( array( 'view' => 'buyers', 'product' => $post->ID ) ) ) . '">' . esc_html__( 'Product buyers', 'tools-for-woocommerce' ) . '</a>'; } return $actions; }
    /** Product order index, live native orders rechecked before exposing contact information.
     * @param WP_REST_Request $r Validated request. @return WP_REST_Response|WP_Error
     */
    public static function buyers( $r ) {
        $data = DDW_TWC_Purchase_Reports::data( $r->get_params() );
        if ( is_wp_error( $data ) ) { return $data; }
        $page = max( 1, (int) ( $r['page'] ?? 1 ) ); $total = count( $data['items'] );
        $data['items'] = array_slice( $data['items'], ( $page - 1 ) * 20, 20 );
        $data['total'] = $total; $data['pages'] = (int) ceil( $total / 20 );
        $response = new WP_REST_Response( $data ); $response->header( 'Cache-Control', 'private, no-store' ); return $response;
    }

    /** @param WC_Order $order Order identity, guest never merged into an account. @return int */
    public static function customer_index( $order ): int {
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
        $labels = array( 'options' => __( 'Shop tools', 'tools-for-woocommerce' ), 'buyers' => __( 'Product buyers', 'tools-for-woocommerce' ), 'export' => __( 'Exports', 'tools-for-woocommerce' ), 'summary' => __( 'Shop summary', 'tools-for-woocommerce' ), 'attention' => __( 'Orders to review', 'tools-for-woocommerce' ) );
        $back = $view === 'options' ? __( 'Back to modules', 'tools-for-woocommerce' ) : __( 'Back to shop tools', 'tools-for-woocommerce' );
        $back_url = $view === 'options' ? add_query_arg( 'tab', 'modules', DDW_TWC_Settings::url() ) : self::url();
        echo '<div class="ddw-twc-admin-panel"><nav class="ddw-twc-tabs" aria-label="' . esc_attr__( 'Settings sections', 'tools-for-woocommerce' ) . '">';
        foreach ( array( 'modules' => __( 'Modules', 'tools-for-woocommerce' ), 'management' => __( 'Management', 'tools-for-woocommerce' ) ) as $tab => $label ) {
            echo '<a href="' . esc_url( add_query_arg( 'tab', $tab, DDW_TWC_Settings::url() ) ) . '"' . ( $tab === 'modules' ? ' aria-current="location"' : '' ) . '><img width="18" height="18" alt="" src="' . esc_url( plugins_url( 'assets/quicknav/' . ( $tab === 'modules' ? 'layers' : 'settings' ) . '.svg', DDW_TWC_FILE ) ) . '">' . esc_html( $label ) . '</a>';
        }
        echo '</nav><div class="ddw-twc-admin-content"><header class="ddw-twc-module-heading"><a class="ddw-twc-module-back" href="' . esc_url( $back_url ) . '" aria-label="' . esc_attr( $back ) . '" title="' . esc_attr( $back ) . '"><span aria-hidden="true">←</span></a><h2>' . esc_html( $labels[$view] ?? $labels['options'] ) . '</h2></header>';
        if ( isset( $_GET['saved'] ) ) { echo '<p role="status">' . esc_html__( 'Settings saved.', 'tools-for-woocommerce' ) . '</p>'; }
        if ( ! self::commerce() ) { echo '<p class="notice notice-warning">' . esc_html__( 'WooCommerce 11.1.2 or newer is required. Configuration remains available.', 'tools-for-woocommerce' ) . '</p>'; }
        if ( $view === 'options' ) { self::options_form( $o ); }
        elseif ( $view === 'buyers' && self::enabled( 'buyers_enabled' ) ) { self::buyers_page(); }
        elseif ( $view === 'export' && self::enabled( 'exports_enabled' ) ) { self::export_form(); }
        elseif ( $view === 'attention' && self::enabled( 'attention_enabled' ) ) { DDW_TWC_Order_Attention::page(); }
        elseif ( $view === 'summary' && self::enabled( 'summary_enabled' ) ) { $period = isset( $_GET['digest_preview'] ) ? self::digest_period( $o['summary_digest']['frequency'] ) : array( current_datetime()->setTime( 0, 0 ), current_datetime() ); echo wp_kses_post( self::summary_html( $period[0], $period[1] ) ); }
        else { echo '<p>' . esc_html__( 'Enable this tool in the setup first.', 'tools-for-woocommerce' ) . '</p><a class="button" href="' . esc_url( self::url() ) . '">' . esc_html__( 'Set up shop tools', 'tools-for-woocommerce' ) . '</a>'; }
        echo '</div></div>'; DDW_TWC_Settings::footer(); echo '</div>';
    }
    /** @param array $o Current complete settings. @return void */
    private static function options_form( array $o ): void {
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="tfwc-tools-card tfwc-tools-setup-form"><input type="hidden" name="action" value="ddw_twc_tools_save">'; wp_nonce_field( 'ddw_twc_tools_save' );
        echo '<input type="hidden" name="revision" value="' . esc_attr( hash( 'sha256', serialize( array_intersect_key( $o, array_flip( array( 'buyers_enabled', 'exports_enabled', 'summary_enabled', 'summary_digest', 'attention_enabled', 'attention_payment_hours', 'attention_hold_hours', 'attention_processing_hours' ) ) ) ) ) ) . '">';
        echo '<h3>' . esc_html__( 'Set up shop tools', 'tools-for-woocommerce' ) . '</h3><p>' . esc_html__( 'Enable the tools you need, save the setup, then open a tool to use it.', 'tools-for-woocommerce' ) . '</p><div class="tfwc-tool-setup">';
        $tools = array(
            'attention_enabled' => array( 'attention', __( 'Orders to review', 'tools-for-woocommerce' ), __( 'Spot older workflow states before starting the working day. Review each order before deciding what to do; no status, payment or stock is changed here.', 'tools-for-woocommerce' ) ),
            'buyers_enabled' => array( 'buyers', __( 'Product buyers', 'tools-for-woocommerce' ), __( 'Find who bought a book or another product. Compare units and orders, or open a customer to see their purchased products.', 'tools-for-woocommerce' ) ),
            'exports_enabled' => array( 'export', __( 'Exports', 'tools-for-woocommerce' ), __( 'Take selected order or customer data into a spreadsheet. Use the print view to save a readable report as PDF.', 'tools-for-woocommerce' ) ),
            'summary_enabled' => array( 'summary', __( 'Shop summary', 'tools-for-woocommerce' ), __( 'Review orders, order totals and low stock at a glance, for example when starting the working day.', 'tools-for-woocommerce' ) ),
        );
        foreach ( $tools as $key => [ $view, $label, $description ] ) {
            echo '<section><h3>' . esc_html( $label ) . '</h3><p>' . esc_html( $description ) . '</p><div class="tfwc-tools-actions"><label><input type="checkbox" name="' . esc_attr( $key ) . '" value="1" ' . checked( $o[$key], true, false ) . '> ' . esc_html__( 'Enabled', 'tools-for-woocommerce' ) . '</label>';
            if ( self::enabled( $key ) ) { echo '<a class="button" href="' . esc_url( self::url( array( 'view' => $view ) ) ) . '">' . esc_html__( 'Open tool', 'tools-for-woocommerce' ) . '</a>'; }
            else { echo '<span class="description">' . esc_html__( 'Enable and save to open this tool.', 'tools-for-woocommerce' ) . '</span>'; }
            echo '</div></section>';
        }
        echo '</div><h3>' . esc_html__( 'Review thresholds in hours', 'tools-for-woocommerce' ) . '</h3><div class="tfwc-tools-grid">';
        foreach ( array( 'attention_payment_hours' => __( 'Pending payment', 'tools-for-woocommerce' ), 'attention_hold_hours' => __( 'On hold', 'tools-for-woocommerce' ), 'attention_processing_hours' => __( 'Processing', 'tools-for-woocommerce' ) ) as $key => $label ) { echo '<label>' . esc_html( $label ) . '<input type="number" min="1" max="8760" name="' . esc_attr( $key ) . '" value="' . esc_attr( $o[$key] ) . '"></label>'; }
        echo '</div>';
        echo '<h2>' . esc_html__( 'Optional summary email', 'tools-for-woocommerce' ) . '</h2><p>' . esc_html__( 'Off by default. Sends the previous complete day or week around 08:00 shop time. No customer addresses are included. Delivery depends on WP-Cron.', 'tools-for-woocommerce' ) . '</p><p><label><input type="checkbox" name="digest_enabled" value="1" ' . checked( $o['summary_digest']['enabled'], true, false ) . '> ' . esc_html__( 'Enable scheduled summary email', 'tools-for-woocommerce' ) . '</label></p><div class="tfwc-tools-grid"><label>' . esc_html__( 'Recipient', 'tools-for-woocommerce' ) . ' <input type="email" name="recipient" value="' . esc_attr( $o['summary_digest']['recipient'] ) . '"></label><label>' . esc_html__( 'Frequency', 'tools-for-woocommerce' ) . ' <select name="frequency"><option value="daily" ' . selected( $o['summary_digest']['frequency'], 'daily', false ) . '>' . esc_html__( 'Daily', 'tools-for-woocommerce' ) . '</option><option value="weekly" ' . selected( $o['summary_digest']['frequency'], 'weekly', false ) . '>' . esc_html__( 'Weekly (Monday)', 'tools-for-woocommerce' ) . '</option></select></label></div><p><a href="' . esc_url( self::url( array( 'view' => 'summary', 'digest_preview' => '1' ) ) ) . '">' . esc_html__( 'Preview summary without sending', 'tools-for-woocommerce' ) . '</a></p><button class="button button-primary">' . esc_html__( 'Save changes', 'tools-for-woocommerce' ) . '</button></form>';
    }
    /** Save only owned keys under revision/write lock; no summary email is sent here. @return void */
    public static function save(): void {
        if ( ! self::allowed() ) { wp_die( esc_html__( 'Access denied.', 'tools-for-woocommerce' ), '', array( 'response' => 403 ) ); } check_admin_referer( 'ddw_twc_tools_save' );
        $result = DDW_TWC_Write_Lock::run( static function () {
            check_admin_referer( 'ddw_twc_tools_save' );
            $o = DDW_TWC_Settings::options(); $owned = array_intersect_key( $o, array_flip( array( 'buyers_enabled', 'exports_enabled', 'summary_enabled', 'summary_digest', 'attention_enabled', 'attention_payment_hours', 'attention_hold_hours', 'attention_processing_hours' ) ) );
            $revision = isset( $_POST['revision'] ) && is_string( $_POST['revision'] ) ? sanitize_text_field( wp_unslash( $_POST['revision'] ) ) : '';
            if ( ! hash_equals( hash( 'sha256', serialize( $owned ) ), $revision ) ) { return new WP_Error( 'tfwc_stale', __( 'Settings changed elsewhere. Reload before saving.', 'tools-for-woocommerce' ) ); }
            foreach ( array( 'buyers_enabled', 'exports_enabled', 'summary_enabled', 'attention_enabled' ) as $key ) { $o[$key] = isset( $_POST[$key] ) && $_POST[$key] === '1'; }
            foreach ( array( 'attention_payment_hours', 'attention_hold_hours', 'attention_processing_hours' ) as $key ) { $o[$key] = isset( $_POST[$key] ) && is_scalar( $_POST[$key] ) ? min( 8760, max( 1, (int) $_POST[$key] ) ) : $o[$key]; }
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
        $product = isset( $_GET['product'] ) ? absint( self::query_text( 'product' ) ) : 0;
        $customer = isset( $_GET['customer'] ) ? absint( self::query_text( 'customer' ) ) : 0;
        echo '<section class="tfwc-tools-card"><h3>' . esc_html__( 'Purchases by product or customer', 'tools-for-woocommerce' ) . '</h3><p>' . esc_html__( 'Find who bought a book or another product. Compare units and orders, or open a customer to see their purchased products.', 'tools-for-woocommerce' ) . '</p><form method="get" id="tfwc-purchase-filters"><input type="hidden" name="page" value="tfwc-shop-tools"><input type="hidden" name="view" value="buyers"><input type="hidden" name="customer" value="' . esc_attr( $customer ) . '"><input type="hidden" name="product" value="' . esc_attr( $product ) . '">';
        if ( $customer ) { $row = DDW_TWC_Customers::export_identity( $customer ); if ( $row ) { echo '<p><strong>' . esc_html( trim( $row->first_name . ' ' . $row->last_name ) ?: $row->email ) . '</strong> <a href="' . esc_url( self::url( array( 'view' => 'buyers' ) ) ) . '">' . esc_html__( 'Choose another product', 'tools-for-woocommerce' ) . '</a></p>'; } }
        else {
            echo '<label class="tfwc-product-search">' . esc_html__( 'Find product by name or SKU', 'tools-for-woocommerce' ) . '<input type="search" id="tfwc-product-query" maxlength="100" autocomplete="off" aria-describedby="tfwc-product-help"></label><p id="tfwc-product-help" class="description">' . esc_html__( 'Enter at least two characters and choose a product or variant below.', 'tools-for-woocommerce' ) . '</p><div id="tfwc-product-results" role="status" aria-live="polite"></div>';
            $p = $product ? wc_get_product( $product ) : null;
            echo '<p id="tfwc-selected-product">' . esc_html( $p && current_user_can( 'edit_post', $p->get_parent_id() ?: $product ) ? $p->get_formatted_name() : '' ) . '</p>';
        }
        echo '<div class="tfwc-tools-grid">'; self::status_select( 'status', isset( $_GET['status'] ) && is_string( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '' );
        foreach ( array( 'from' => __( 'From (inclusive)', 'tools-for-woocommerce' ), 'to' => __( 'Through (inclusive)', 'tools-for-woocommerce' ) ) as $key => $label ) { echo '<label>' . esc_html( $label ) . '<input type="date" name="' . esc_attr( $key ) . '" value="' . esc_attr( isset( $_GET[$key] ) && is_string( $_GET[$key] ) ? sanitize_text_field( wp_unslash( $_GET[$key] ) ) : '' ) . '"></label>'; }
        echo '</div><p><button class="button button-primary">' . esc_html__( 'Show purchases', 'tools-for-woocommerce' ) . '</button></p></form><p class="description">' . esc_html__( 'Units deduct item quantity refunds. Amount-only refunds do not change units. Accounts and guests remain separate. Product searches use the Analytics order index; missing orders may need its native rebuild. Maximum 5,000 source orders.', 'tools-for-woocommerce' ) . '</p><div id="tfwc-buyers" role="region" aria-live="polite" aria-label="' . esc_attr__( 'Purchase results', 'tools-for-woocommerce' ) . '"></div>';
        if ( ( $product || $customer ) && self::enabled( 'exports_enabled' ) ) {
            echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="tfwc-tools-actions"><input type="hidden" name="action" value="ddw_twc_data_csv"><input type="hidden" name="kind" value="purchases">'; wp_nonce_field( 'ddw_twc_data_csv' );
            foreach ( array( 'product' => $product, 'customer' => $customer, 'status' => self::query_text( 'status' ), 'from' => self::query_text( 'from' ), 'to' => self::query_text( 'to' ) ) as $key => $value ) { echo '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( is_scalar( $value ) ? $value : '' ) . '">'; }
            echo '<button class="button" name="format" value="csv">' . esc_html__( 'Download CSV', 'tools-for-woocommerce' ) . '</button><button class="button" name="format" value="print">' . esc_html__( 'Print / save as PDF', 'tools-for-woocommerce' ) . '</button></form><p class="description">' . esc_html__( 'Exports include all results for these filters, not only the current page. PDF is saved using the browser print dialog.', 'tools-for-woocommerce' ) . '</p>';
        }
        echo '</section>';
        wp_enqueue_script( 'tfwc-buyers', plugins_url( 'assets/product-buyers.js', DDW_TWC_FILE ), array( 'wp-api-fetch' ), DDW_TWC_VERSION . '.' . filemtime( dirname( DDW_TWC_FILE ) . '/assets/product-buyers.js' ), true );
        wp_localize_script( 'tfwc-buyers', 'tfwcBuyers', array( 'path' => '/tools-for-woocommerce/v1/product-buyers', 'de' => str_starts_with( determine_locale(), 'de' ) ) );
    }
    /** Read a scalar navigation/filter value; this GET path never writes state.
     * @param string $key Filter key controlled by this screen.
     * @return string Unslashed, sanitized text, or empty for invalid shapes.
     */
    private static function query_text( string $key ): string {
        return isset( $_GET[$key] ) && is_string( $_GET[$key] ) ? sanitize_text_field( wp_unslash( $_GET[$key] ) ) : '';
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
        echo '<section class="tfwc-tools-card"><h3>' . esc_html__( 'Exports', 'tools-for-woocommerce' ) . '</h3><p>' . esc_html__( 'Take selected order or customer data into a spreadsheet. Use the print view to save a readable report as PDF.', 'tools-for-woocommerce' ) . '</p><p>' . esc_html__( 'UTF-8 for Excel, protected text cells, maximum 5,000 source orders per export. No orders are changed. Status and period refer to order creation dates.', 'tools-for-woocommerce' ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ddw_twc_data_csv">'; wp_nonce_field( 'ddw_twc_data_csv' );
        echo '<div class="tfwc-tools-grid"><label>' . esc_html__( 'Export template', 'tools-for-woocommerce' ) . ' <select name="kind"><option value="orders">' . esc_html__( 'Orders', 'tools-for-woocommerce' ) . '</option><option value="customers" ' . selected( isset( $_GET['template'] ) && $_GET['template'] === 'customers', true, false ) . '>' . esc_html__( 'Customers', 'tools-for-woocommerce' ) . '</option></select></label><label>' . esc_html__( 'Delimiter', 'tools-for-woocommerce' ) . ' <select name="delimiter"><option value=";">;</option><option value=",">,</option></select></label><label>' . esc_html__( 'From (inclusive)', 'tools-for-woocommerce' ) . '<input type="date" name="from"></label><label>' . esc_html__( 'Through (inclusive)', 'tools-for-woocommerce' ) . '<input type="date" name="to"></label>'; self::status_select( 'status', '' ); echo '</div><fieldset><legend>' . esc_html__( 'Columns', 'tools-for-woocommerce' ) . '</legend><div class="tfwc-tools-checks">';
        foreach ( self::columns() as $key => $label ) { echo '<label><input type="checkbox" name="columns[]" value="' . esc_attr( $key ) . '" checked> ' . esc_html( $label ) . '</label>'; } echo '</div></fieldset>';
        foreach ( array( 'search', 'customer_kind', 'sort', 'direction', 'customer' ) as $key ) { $v = isset( $_GET[$key] ) && is_string( $_GET[$key] ) ? sanitize_text_field( wp_unslash( $_GET[$key] ) ) : ''; echo '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( $v ) . '">'; }
        echo '<div data-customer-help><p>' . esc_html__( 'Customers with mixed currencies receive separate rows.', 'tools-for-woocommerce' ) . '</p>';
        if ( ! empty( $_GET['customer'] ) ) { $identity = DDW_TWC_Customers::export_identity( absint( self::query_text( 'customer' ) ) ); if ( $identity ) { echo '<p><strong>' . esc_html__( 'Selected customer', 'tools-for-woocommerce' ) . ':</strong> ' . esc_html( trim( $identity->first_name . ' ' . $identity->last_name ) ?: $identity->email ) . ' <a href="' . esc_url( self::url( array( 'view' => 'export', 'template' => 'customers' ) ) ) . '">' . esc_html__( 'Clear filters', 'tools-for-woocommerce' ) . '</a></p>'; } }
        $active = array();
        foreach ( array( 'search', 'customer_kind' ) as $key ) { if ( ! empty( $_GET[$key] ) && is_string( $_GET[$key] ) ) { $active[] = sanitize_text_field( wp_unslash( $_GET[$key] ) ); } }
        if ( $active ) { echo '<p><strong>' . esc_html__( 'Active customer filters:', 'tools-for-woocommerce' ) . '</strong> ' . esc_html( implode( ' · ', $active ) ) . ' <a href="' . esc_url( self::url( array( 'view' => 'export', 'template' => 'customers' ) ) ) . '">' . esc_html__( 'Clear filters', 'tools-for-woocommerce' ) . '</a></p>'; }
        echo '<p>' . esc_html__( 'Only customers with matching orders are exported; account and guest identities remain separate.', 'tools-for-woocommerce' ) . '</p>';
        echo '<p>' . esc_html__( 'Customer search and account/guest filters are carried over from the Customer overview. Empty fields use the standard template. For an unrestricted customer list, return here without filters.', 'tools-for-woocommerce' ) . '</p></div><div class="tfwc-tools-actions"><button class="button button-primary" name="format" value="csv">' . esc_html__( 'Download CSV', 'tools-for-woocommerce' ) . '</button><button class="button" name="format" value="print">' . esc_html__( 'Print / save as PDF', 'tools-for-woocommerce' ) . '</button></div><p class="description">' . esc_html__( 'PDF is saved using the browser print dialog. This report is not an invoice.', 'tools-for-woocommerce' ) . '</p></form></section>';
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
        $args = self::order_args( $r ); if ( is_wp_error( $args ) ) { return $args; }
        if ( ! empty( $r['customer'] ) ) { $identity = DDW_TWC_Customers::export_identity( absint( $r['customer'] ) ); if ( ! $identity ) { return new WP_Error( 'tfwc_customer', __( 'Customer not found.', 'tools-for-woocommerce' ) ); } $args['customer_id'] = (int) $identity->user_id; if ( ! $identity->user_id ) { if ( ! is_email( $identity->email ) ) { return array(); } $args['billing_email'] = $identity->email; } }
        $rows = array(); $start = microtime( true );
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
    public static function orders_all( array $args, float $start ) {
        $out = array(); for ( $page = 1; $page <= 50; $page++ ) { $args['page'] = $page; $result = wc_get_orders( $args ); if ( $result->total > self::LIMIT ) { return self::too_large(); } foreach ( $result->orders as $order ) { if ( ! current_user_can( 'edit_shop_order', $order->get_id() ) && ! doing_action( self::CRON ) ) { return new WP_Error( 'tfwc_order_access', __( 'An order is not accessible. Export stopped without a partial file.', 'tools-for-woocommerce' ) ); } $out[] = $order; } if ( microtime( true ) - $start > 20 || memory_get_usage( true ) > wp_convert_hr_to_bytes( ini_get( 'memory_limit' ) ) * 0.8 && ini_get( 'memory_limit' ) !== '-1' ) { return self::too_large(); } if ( $page >= $result->max_num_pages ) { break; } } return $out;
    }
    /** @return WP_Error */
    private static function too_large(): WP_Error { return new WP_Error( 'tfwc_export_limit', __( 'Selection too large. Narrow the date range or filters (maximum 5,000 orders/customers and 20 seconds).', 'tools-for-woocommerce' ) ); }
    /** Generate full private CSV before sending headers, so failures never look like successful partial files. @return void */
    public static function download(): void {
        if ( ! self::enabled( 'exports_enabled' ) ) { wp_die( esc_html__( 'Access denied.', 'tools-for-woocommerce' ), '', array( 'response' => 403 ) ); } check_admin_referer( 'ddw_twc_data_csv' );
        $r = wp_unslash( $_POST ); $purchase = ( $r['kind'] ?? '' ) === 'purchases';
        if ( $purchase ) { $report = DDW_TWC_Purchase_Reports::data( $r ); $rows = is_wp_error( $report ) ? $report : $report['items']; if ( ! is_wp_error( $rows ) ) { foreach ( $rows as &$row ) { $row['orders'] = implode( ', ', array_column( $row['links'], 'label' ) ); } unset( $row ); } } else { $rows = self::export_rows( $r ); } if ( is_wp_error( $rows ) ) { wp_die( esc_html( $rows->get_error_message() ), '', array( 'response' => 400 ) ); }
        $labels = $purchase ? DDW_TWC_Purchase_Reports::columns() : self::columns();
        if ( ( $r['kind'] ?? '' ) === 'customers' ) { foreach ( $rows as &$row ) { $row['kind'] = $row['kind'] === 'account' ? __( 'Customer account', 'tools-for-woocommerce' ) : __( 'Guest', 'tools-for-woocommerce' ); } unset( $row ); }
        $cols = $purchase ? array_keys( $labels ) : array_values( array_intersect( array_keys( self::columns() ), isset( $r['columns'] ) && is_array( $r['columns'] ) ? array_filter( $r['columns'], 'is_string' ) : array() ) ); if ( ! $cols ) { wp_die( esc_html__( 'Select at least one column.', 'tools-for-woocommerce' ), '', array( 'response' => 400 ) ); }
        if ( ( $r['format'] ?? '' ) === 'print' ) { self::print_report( $rows, $cols, $labels, $r ); exit; }
        $delimiter = ( $r['delimiter'] ?? '' ) === ',' ? ',' : ';'; $stream = fopen( 'php://temp/maxmemory:2097152', 'w+' );
        fwrite( $stream, "\xEF\xBB\xBF" ); fputcsv( $stream, array_map( static fn( $key ) => $labels[$key], $cols ), $delimiter, '"', '' );
        foreach ( $rows as $row ) { fputcsv( $stream, array_map( static fn( $key ) => self::csv_cell( $row[$key] ?? '' ), $cols ), $delimiter, '"', '' ); }
        rewind( $stream ); nocache_headers(); header( 'Content-Type: text/csv; charset=utf-8' ); header( 'X-Content-Type-Options: nosniff' ); header( 'Content-Disposition: attachment; filename="tfwc-export-' . gmdate( 'Y-m-d' ) . '.csv"' ); fpassthru( $stream ); fclose( $stream ); exit;
    }
    /** Render authorized report data without persisting files or loading third-party assets.
     * @param array $rows Complete filtered data.
     * @param array $cols Selected allowlisted keys.
     * @param array $labels Localized column names.
     * @param array $filters Original filters, displayed as escaped text.
     * @return void
     */
    private static function print_report( array $rows, array $cols, array $labels, array $filters ): void {
        nocache_headers(); header( 'Content-Type: text/html; charset=UTF-8' ); header( 'X-Content-Type-Options: nosniff' ); header( 'Referrer-Policy: no-referrer' ); header( 'X-Robots-Tag: noindex, nofollow' );
        wp_enqueue_style( 'tfwc-report-print', plugins_url( 'assets/report-print.css', DDW_TWC_FILE ), array(), DDW_TWC_VERSION );
        wp_enqueue_script( 'tfwc-report-print', plugins_url( 'assets/report-print.js', DDW_TWC_FILE ), array(), DDW_TWC_VERSION, true );
        echo '<!doctype html><html '; language_attributes(); echo '><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . esc_html__( 'Shop report', 'tools-for-woocommerce' ) . '</title>'; wp_print_styles( 'tfwc-report-print' ); echo '</head><body><main><h1>' . esc_html__( 'Shop report', 'tools-for-woocommerce' ) . '</h1><p>' . esc_html__( 'PDF is saved using the browser print dialog. This report is not an invoice.', 'tools-for-woocommerce' ) . '</p><p>' . esc_html( current_datetime()->format( 'd.m.Y H:i' ) . ' · ' . wp_timezone_string() ) . '</p><dl>';
        foreach ( array( 'kind' => __( 'Export template', 'tools-for-woocommerce' ), 'search' => __( 'Search', 'tools-for-woocommerce' ), 'customer_kind' => __( 'Type', 'tools-for-woocommerce' ), 'customer' => __( 'Customer', 'tools-for-woocommerce' ), 'product' => __( 'Product', 'tools-for-woocommerce' ), 'status' => __( 'Order status', 'tools-for-woocommerce' ), 'from' => __( 'From (inclusive)', 'tools-for-woocommerce' ), 'to' => __( 'Through (inclusive)', 'tools-for-woocommerce' ) ) as $key => $label ) {
            $value = $filters[$key] ?? ''; if ( ! is_scalar( $value ) ) { continue; }
            if ( $key === 'kind' ) { $value = array( 'orders' => __( 'Orders', 'tools-for-woocommerce' ), 'customers' => __( 'Customers', 'tools-for-woocommerce' ), 'purchases' => __( 'Purchases by product or customer', 'tools-for-woocommerce' ) )[$value] ?? ''; }
            if ( $key === 'status' ) { $value = $value ? wc_get_order_status_name( $value ) : __( 'Processing and completed', 'tools-for-woocommerce' ); }
            if ( (string) $value !== '' ) { echo '<dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $value ) . '</dd>'; }
        }
        echo '</dl><button type="button" id="tfwc-print">' . esc_html__( 'Print / save as PDF', 'tools-for-woocommerce' ) . '</button><table><thead><tr>';
        foreach ( $cols as $key ) { echo '<th scope="col">' . esc_html( $labels[$key] ) . '</th>'; } echo '</tr></thead><tbody>';
        foreach ( $rows as $row ) { echo '<tr>'; foreach ( $cols as $key ) { echo '<td>' . esc_html( $row[$key] ?? '' ) . '</td>'; } echo '</tr>'; }
        echo '</tbody></table><p>' . esc_html__( 'Rows', 'tools-for-woocommerce' ) . ': ' . esc_html( count( $rows ) ) . '</p></main>'; wp_print_scripts( 'tfwc-report-print' ); echo '</body></html>';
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
        $html = '<section class="tfwc-tools-card"><h2>' . esc_html__( 'Shop summary', 'tools-for-woocommerce' ) . '</h2><p>' . esc_html__( 'Review orders, order totals and low stock at a glance, for example when starting the working day.', 'tools-for-woocommerce' ) . '</p><p>' . esc_html( $from->format( 'd.m.Y H:i' ) . ' – ' . $to->format( 'd.m.Y H:i' ) ) . '</p><p>' . esc_html__( 'Creation date; processing and completed; totals include tax/shipping minus refunds. Currencies are not combined. Stock is the current snapshot.', 'tools-for-woocommerce' ) . '</p><p><strong>' . esc_html__( 'Orders', 'tools-for-woocommerce' ) . ': ' . esc_html( $s['count'] ) . '</strong></p>';
        foreach ( $s['currencies'] as $currency => $amount ) { $html .= '<p><strong>' . esc_html( $currency ) . '</strong> ' . wp_kses_post( wc_price( $amount, array( 'currency' => $currency ) ) ) . '</p>'; }
        $html .= '<h3>' . esc_html__( 'Low stock (first 50 products/variations)', 'tools-for-woocommerce' ) . '</h3><ul>';
        foreach ( array_slice( $s['stock'], 0, 50 ) as $id ) { $p = wc_get_product( $id ); if ( $p ) { $html .= '<li>' . esc_html( $p->get_name() . ': ' . $p->get_stock_quantity() ) . '</li>'; } }
        if ( ! $s['stock'] ) { $html .= '<li>' . esc_html__( 'No low-stock products found.', 'tools-for-woocommerce' ) . '</li>'; }
        return $html . '</ul></section>';
    }
    /** @return void */
    public static function dashboard(): void { if ( self::enabled( 'attention_enabled' ) ) { wp_add_dashboard_widget( 'ddw_twc_attention', __( 'Orders to review', 'tools-for-woocommerce' ), array( DDW_TWC_Order_Attention::class, 'widget' ) ); } if ( self::enabled( 'summary_enabled' ) ) { wp_add_dashboard_widget( 'ddw_twc_summary', __( 'Shop summary', 'tools-for-woocommerce' ), static function (): void { echo wp_kses_post( self::summary_html( current_datetime()->setTime( 0, 0 ), current_datetime() ) ); } ); } }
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
