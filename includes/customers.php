<?php
/** Compact, permission-aware customer workspace using WooCommerce's customer index and order APIs. */
defined( 'ABSPATH' ) || exit;

final class DDW_TWC_Customers extends WP_REST_Controller {
    private const NS = 'tools-for-woocommerce/v1';
    private const PAGE = 'tfwc-customers';
    private const FIELDS = array( 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'postcode', 'city', 'state', 'country' );

    /** Register navigation and REST only; all entry points recheck module availability. @return void */
    public static function register(): void {
        add_action( 'admin_menu', array( self::class, 'menu' ), 30 );
        add_action( 'rest_api_init', static function (): void { ( new self() )->register_routes(); } );
    }

    /** Require the module and shop/order permissions for every request. @return bool */
    public static function allowed(): bool {
        return DDW_TWC_Commerce::enabled( 'customers_enabled' ) && current_user_can( 'manage_woocommerce' ) && current_user_can( 'edit_shop_orders' );
    }

    /** Add the customer workspace under WooCommerce when enabled. @return void */
    public static function menu(): void {
        if ( ! DDW_TWC_Commerce::enabled( 'customers_enabled' ) ) { return; }
        $hook = add_submenu_page( 'woocommerce', __( 'Customer overview', 'tools-for-woocommerce' ), __( 'Customer overview', 'tools-for-woocommerce' ), 'manage_woocommerce', self::PAGE, array( self::class, 'page' ) );
        add_action( 'load-' . $hook, static function (): void { add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) ); } );
    }

    /** Load local assets only on this workspace. @return void */
    public static function assets(): void {
        DDW_TWC_Settings::chrome_assets();
        wp_enqueue_style( 'tfwc-customers', plugins_url( 'assets/customers.css', DDW_TWC_FILE ), array(), DDW_TWC_VERSION . '.' . filemtime( dirname( DDW_TWC_FILE ) . '/assets/customers.css' ) );
        wp_enqueue_script( 'tfwc-customers', plugins_url( 'assets/customers.js', DDW_TWC_FILE ), array(), DDW_TWC_VERSION . '.' . filemtime( dirname( DDW_TWC_FILE ) . '/assets/customers.js' ), true );
        $strings = array(
            'Phone' => __( 'Phone', 'tools-for-woocommerce' ),
            'Link copied ✓' => __( 'Link copied ✓', 'tools-for-woocommerce' ),
            'Copy failed. Copy the link below manually.' => __( 'Copy failed. Copy the link below manually.', 'tools-for-woocommerce' ),
            'Unsaved changes' => __( 'Unsaved changes', 'tools-for-woocommerce' ),
            'Discard unsaved address changes?' => __( 'Discard unsaved address changes?', 'tools-for-woocommerce' ),
            'Saving…' => __( 'Saving…', 'tools-for-woocommerce' ),
            'Sort ascending' => __( 'Sort ascending', 'tools-for-woocommerce' ),
            'Sort descending' => __( 'Sort descending', 'tools-for-woocommerce' ),

            'Name' => __( 'Name', 'tools-for-woocommerce' ),
            'Type' => __( 'Type', 'tools-for-woocommerce' ),
            'Email' => __( 'Email', 'tools-for-woocommerce' ),
            'City' => __( 'City', 'tools-for-woocommerce' ),
            'Orders' => __( 'Orders', 'tools-for-woocommerce' ),
            'Last order' => __( 'Last order', 'tools-for-woocommerce' ),
            'Customer account' => __( 'Customer account', 'tools-for-woocommerce' ),
            'Guest' => __( 'Guest', 'tools-for-woocommerce' ),
            'Loading…' => __( 'Loading…', 'tools-for-woocommerce' ),
            'No customers found.' => __( 'No customers found.', 'tools-for-woocommerce' ),
            'Previous' => __( 'Previous', 'tools-for-woocommerce' ),
            'Next' => __( 'Next', 'tools-for-woocommerce' ),
            'Close' => __( 'Close', 'tools-for-woocommerce' ),
            'Billing address' => __( 'Billing address', 'tools-for-woocommerce' ),
            'Shipping address' => __( 'Shipping address', 'tools-for-woocommerce' ),
            'Edit addresses' => __( 'Edit addresses', 'tools-for-woocommerce' ),
            'Save addresses' => __( 'Save addresses', 'tools-for-woocommerce' ),
            'Cancel' => __( 'Cancel', 'tools-for-woocommerce' ),
            'Address changes apply to the customer account only. Past orders are unchanged.' => __( 'Address changes apply to the customer account only. Past orders are unchanged.', 'tools-for-woocommerce' ),
            'Guest orders are grouped by billing email. This does not confirm a shared identity. Addresses below come from the latest accessible order.' => __( 'Guest orders are grouped by billing email. This does not confirm a shared identity. Addresses below come from the latest accessible order.', 'tools-for-woocommerce' ),
            'Order' => __( 'Order', 'tools-for-woocommerce' ),
            'Date' => __( 'Date', 'tools-for-woocommerce' ),
            'Status' => __( 'Status', 'tools-for-woocommerce' ),
            'Total' => __( 'Total', 'tools-for-woocommerce' ),
            'Open order' => __( 'Open order', 'tools-for-woocommerce' ),
            'No orders found.' => __( 'No orders found.', 'tools-for-woocommerce' ),
            'Address saved.' => __( 'Address saved.', 'tools-for-woocommerce' ),
            'The request failed. Please try again.' => __( 'The request failed. Please try again.', 'tools-for-woocommerce' ),
            'Copy link' => __( 'Copy link', 'tools-for-woocommerce' ),
            'Customer details' => __( 'Customer details', 'tools-for-woocommerce' ),
            'Address source' => __( 'Address source', 'tools-for-woocommerce' ),
            'More orders' => __( 'More orders', 'tools-for-woocommerce' ),
            'First name' => __( 'First name', 'tools-for-woocommerce' ),
            'Last name' => __( 'Last name', 'tools-for-woocommerce' ),
            'Company' => __( 'Company', 'tools-for-woocommerce' ),
            'Address line 1' => __( 'Address line 1', 'tools-for-woocommerce' ),
            'Address line 2' => __( 'Address line 2', 'tools-for-woocommerce' ),
            'Postcode' => __( 'Postcode', 'tools-for-woocommerce' ),
            'State / region' => __( 'State / region', 'tools-for-woocommerce' ),
            'Country' => __( 'Country', 'tools-for-woocommerce' ),
            'Page' => __( 'Page', 'tools-for-woocommerce' ),
            'Search' => __( 'Search', 'tools-for-woocommerce' ),
            'Refresh' => __( 'Refresh', 'tools-for-woocommerce' ),
        );
        $strings += array( 'No customer index entry. Open a matching order for details.' => __( 'No customer index entry. Open a matching order for details.', 'tools-for-woocommerce' ), 'Purchased units' => __( 'Purchased units', 'tools-for-woocommerce' ), 'Matching orders' => __( 'Matching orders', 'tools-for-woocommerce' ), 'Last matching order' => __( 'Last matching order', 'tools-for-woocommerce' ), 'Select a product or category first.' => __( 'Select a product or category first.', 'tools-for-woocommerce' ), 'No products found.' => __( 'No products found.', 'tools-for-woocommerce' ), 'Selected product' => __( 'Selected product', 'tools-for-woocommerce' ), 'Matching purchases' => __( 'Matching purchases', 'tools-for-woocommerce' ) );
        $strings += array( 'Export customers' => __( 'Export customers', 'tools-for-woocommerce' ), 'Export this customer' => __( 'Export this customer', 'tools-for-woocommerce' ), 'Find product buyers' => __( 'Find product buyers', 'tools-for-woocommerce' ), 'Purchased products' => __( 'Purchased products', 'tools-for-woocommerce' ) );
        wp_localize_script( 'tfwc-customers', 'tfwcCustomers', array( 'url' => rest_url( self::NS . '/customers' ), 'nonce' => wp_create_nonce( 'wp_rest' ), 'strings' => $strings, 'user' => get_current_user_id(), 'export_url' => class_exists( 'DDW_TWC_Shop_Tools' ) && DDW_TWC_Shop_Tools::enabled( 'exports_enabled' ) ? DDW_TWC_Shop_Tools::url( array( 'view' => 'export', 'template' => 'customers' ) ) : '', 'product_search_url' => rest_url( self::NS . '/buyer-products' ), 'buyers_url' => class_exists( 'DDW_TWC_Shop_Tools' ) && DDW_TWC_Shop_Tools::enabled( 'buyers_enabled' ) ? DDW_TWC_Shop_Tools::url( array( 'view' => 'buyers' ) ) : '', 'countries' => WC()->countries->get_countries(), 'states' => WC()->countries->get_states() ) );
    }

    /** Render the compact list and accessible nonmodal side panel. @return void */
    public static function page(): void {
        if ( ! self::allowed() ) { wp_die( esc_html__( 'You cannot access this customer overview.', 'tools-for-woocommerce' ), '', array( 'response' => 403 ) ); }
        echo '<div class="wrap ddw-twc-root">';
        DDW_TWC_Settings::header();
        echo '<h2>' . esc_html__( 'Customer overview', 'tools-for-woocommerce' ) . '</h2><p>' . esc_html__( 'Find customer accounts and guests, check addresses and open their orders.', 'tools-for-woocommerce' ) . '</p><div id="tfwc-customers">'; self::buyer_filter(); echo '<form id="tfwc-customer-search" class="tfwc-customer-tools"><label>' . esc_html__( 'Search name, email or city', 'tools-for-woocommerce' ) . '<input name="search" type="search" maxlength="100"></label><label>' . esc_html__( 'Customer type', 'tools-for-woocommerce' ) . '<select name="kind"><option value="all">' . esc_html__( 'All', 'tools-for-woocommerce' ) . '</option><option value="account">' . esc_html__( 'Customer accounts', 'tools-for-woocommerce' ) . '</option><option value="guest">' . esc_html__( 'Guests', 'tools-for-woocommerce' ) . '</option></select></label><label>' . esc_html__( 'Sort by', 'tools-for-woocommerce' ) . '<select name="sort"><option value="name">' . esc_html__( 'Name', 'tools-for-woocommerce' ) . '</option><option value="email">' . esc_html__( 'Email', 'tools-for-woocommerce' ) . '</option><option value="city">' . esc_html__( 'City', 'tools-for-woocommerce' ) . '</option><option value="kind">' . esc_html__( 'Type', 'tools-for-woocommerce' ) . '</option><option value="orders">' . esc_html__( 'Orders', 'tools-for-woocommerce' ) . '</option><option value="last_order">' . esc_html__( 'Last order', 'tools-for-woocommerce' ) . '</option></select></label><label>' . esc_html__( 'Sort direction', 'tools-for-woocommerce' ) . '<select name="direction"><option value="asc">' . esc_html__( 'Ascending', 'tools-for-woocommerce' ) . '</option><option value="desc">' . esc_html__( 'Descending', 'tools-for-woocommerce' ) . '</option></select></label><button class="button" type="submit">' . esc_html__( 'Search', 'tools-for-woocommerce' ) . '</button></form><details id="tfwc-customer-columns"><summary>' . esc_html__( 'Visible columns', 'tools-for-woocommerce' ) . '</summary></details><p>' . esc_html__( 'Uses the WooCommerce customer index. Missing customers may require updating the native Analytics customer data.', 'tools-for-woocommerce' ) . '</p><p id="tfwc-customer-message" role="status" aria-live="polite"></p><div class="tfwc-customer-layout"><div><div class="tfwc-customer-table" id="tfwc-customer-list"></div><nav id="tfwc-customer-pagination" aria-label="' . esc_attr__( 'Customer pages', 'tools-for-woocommerce' ) . '"></nav></div><aside id="tfwc-customer-detail" tabindex="-1" aria-label="' . esc_attr__( 'Customer details', 'tools-for-woocommerce' ) . '" hidden></aside></div></div>';
        DDW_TWC_Settings::footer();
        echo '</div>';
    }

    /** Register bounded queries and an allowlisted address update schema. @return void */
    public function register_routes() {
        $permission = array( self::class, 'allowed' );
        register_rest_route( self::NS, '/customers', array( 'methods' => 'GET', 'permission_callback' => $permission, 'callback' => array( $this, 'listing' ), 'args' => array(
            'page' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100000, 'default' => 1 ),
            'search' => array( 'type' => 'string', 'maxLength' => 100, 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
            'kind' => array( 'type' => 'string', 'enum' => array( 'all', 'account', 'guest' ), 'default' => 'all' ),
            'sort' => array( 'type' => 'string', 'enum' => array( 'name', 'email', 'city', 'kind', 'orders', 'last_order' ), 'default' => 'name' ),
            'direction' => array( 'type' => 'string', 'enum' => array( 'asc', 'desc' ), 'default' => 'asc' ),
        ) ) );
        register_rest_route( self::NS, '/customers/buyers', array( 'methods' => 'GET', 'permission_callback' => static fn() => self::allowed() && DDW_TWC_Shop_Tools::enabled( 'buyers_enabled' ), 'callback' => array( self::class, 'buyers' ), 'args' => array(
            'product' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ), 'category' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ),
            'from' => array( 'type' => 'string', 'default' => '' ), 'to' => array( 'type' => 'string', 'default' => '' ), 'status' => array( 'type' => 'string', 'default' => '' ),
            'minimum_quantity' => array( 'type' => 'number', 'minimum' => 0, 'maximum' => 1000000000, 'default' => 0 ),
            'search' => array( 'type' => 'string', 'maxLength' => 100, 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ), 'kind' => array( 'type' => 'string', 'enum' => array( 'all', 'account', 'guest' ), 'default' => 'all' ),
            'sort' => array( 'type' => 'string', 'enum' => array( 'name', 'email', 'city', 'kind', 'quantity', 'orders', 'last_order' ), 'default' => 'quantity' ), 'direction' => array( 'type' => 'string', 'enum' => array( 'asc', 'desc' ), 'default' => 'desc' ), 'page' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100000, 'default' => 1 ),
        ) ) );
        $id = array( 'type' => 'integer', 'minimum' => 1, 'required' => true );
        register_rest_route( self::NS, '/customers/(?P<id>\d+)', array( 'methods' => 'GET', 'permission_callback' => $permission, 'callback' => array( $this, 'detail' ), 'args' => array( 'id' => $id, 'page' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100000, 'default' => 1 ) ) ) );
        $properties = array_fill_keys( self::FIELDS, array( 'type' => 'string', 'maxLength' => 200 ) );
        register_rest_route( self::NS, '/customers/(?P<id>\d+)/addresses', array( 'methods' => 'POST', 'permission_callback' => $permission, 'callback' => array( $this, 'update_addresses' ), 'args' => array(
            'id' => $id, 'revision' => array( 'type' => 'string', 'required' => true, 'pattern' => '^[a-f0-9]{64}$' ),
            'billing' => array( 'type' => 'object', 'properties' => $properties, 'additionalProperties' => false, 'required' => true ),
            'shipping' => array( 'type' => 'object', 'properties' => $properties, 'additionalProperties' => false, 'required' => true ),
        ) ) );
    }

    /** Apply customer filters and global ranking to the shared bounded purchase report.
     * @param WP_REST_Request $request Validated filter parameters.
     * @return WP_REST_Response|WP_Error
     */
    public static function buyers( $request ) {
        if ( ! self::allowed() || ! DDW_TWC_Shop_Tools::enabled( 'buyers_enabled' ) ) { return new WP_Error( 'tfwc_access', __( 'Access denied.', 'tools-for-woocommerce' ), array( 'status' => 403 ) ); }
        $data = DDW_TWC_Purchase_Reports::data( $request->get_params() );
        if ( is_wp_error( $data ) ) { $data->add_data( array( 'status' => in_array( $data->get_error_code(), array( 'tfwc_access', 'tfwc_order_access' ), true ) ? 403 : 400 ) ); return $data; }
        $needle = mb_strtolower( $request['search'] );
        $items = array_values( array_filter( $data['items'], static fn( $row ) => $row['quantity'] >= $request['minimum_quantity'] && ( $request['kind'] === 'all' || $row['kind_key'] === $request['kind'] ) && ( $needle === '' || str_contains( mb_strtolower( $row['name'] . ' ' . $row['email'] . ' ' . $row['city'] ), $needle ) ) ) );
        $key = array( 'orders' => 'count', 'last_order' => 'last', 'kind' => 'kind_key' )[ $request['sort'] ] ?? $request['sort'];
        usort( $items, static function ( $a, $b ) use ( $key, $request ) {
            $result = in_array( $key, array( 'quantity', 'count' ), true ) ? $a[$key] <=> $b[$key] : strnatcasecmp( (string) $a[$key], (string) $b[$key] );
            if ( ! $result ) { $result = strnatcasecmp( $a['name'], $b['name'] ) ?: strcmp( $a['kind_key'] . $a['email'], $b['kind_key'] . $b['email'] ); }
            return $request['direction'] === 'desc' ? -$result : $result;
        } );
        $total = count( $items ); $page = $request['page'];
        return self::response( array( 'items' => array_slice( $items, ( $page - 1 ) * 20, 20 ), 'total' => $total, 'pages' => (int) ceil( $total / 20 ), 'title' => $data['title'] ) );
    }

    /** Render an optional inline filter; searching alone never scans purchases. @return void */
    private static function buyer_filter(): void {
        if ( ! DDW_TWC_Shop_Tools::enabled( 'buyers_enabled' ) ) { return; }
        echo '<section class="tfwc-inline-buyers" aria-labelledby="tfwc-inline-buyers-title"><h3 id="tfwc-inline-buyers-title">' . esc_html__( 'Find product buyers', 'tools-for-woocommerce' ) . '</h3><form id="tfwc-customer-product-filter"><div class="tfwc-buyer-fields tfwc-buyer-primary"><label>' . esc_html__( 'Product', 'tools-for-woocommerce' ) . '<input type="search" id="tfwc-inline-product-query" maxlength="100" autocomplete="off" placeholder="' . esc_attr__( 'Name or SKU', 'tools-for-woocommerce' ) . '" aria-describedby="tfwc-buyer-help"></label><label>' . esc_html__( 'Category', 'tools-for-woocommerce' ) . '<select name="category"><option value="0">' . esc_html__( 'No category filter', 'tools-for-woocommerce' ) . '</option>';
        $terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'number' => 1000 ) );
        foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) { echo '<option value="' . esc_attr( $term->term_id ) . '">' . esc_html( $term->name ) . '</option>'; }
        echo '</select></label></div><div class="tfwc-buyer-secondary"><label>' . esc_html__( 'From', 'tools-for-woocommerce' ) . '<input type="date" name="from"></label><label>' . esc_html__( 'To', 'tools-for-woocommerce' ) . '<input type="date" name="to"></label><label class="tfwc-buyer-status">' . esc_html__( 'Status', 'tools-for-woocommerce' ) . '<select name="status"><option value="">' . esc_html__( 'Processing and completed', 'tools-for-woocommerce' ) . '</option>';
        foreach ( wc_get_order_statuses() as $key => $label ) { echo '<option value="' . esc_attr( substr( $key, 3 ) ) . '">' . esc_html( $label ) . '</option>'; }
        echo '</select></label><label class="tfwc-buyer-minimum">' . esc_html__( 'Minimum units', 'tools-for-woocommerce' ) . '<input type="number" name="minimum_quantity" min="0" max="1000000000" step="any" value="0"></label><div class="tfwc-buyer-actions"><button class="button button-primary" type="submit">' . esc_html__( 'Show', 'tools-for-woocommerce' ) . '</button><button class="button-link" type="button" id="tfwc-clear-buyer-filter">' . esc_html__( 'Reset product filter', 'tools-for-woocommerce' ) . '</button></div></div><div id="tfwc-inline-product-results" role="group" aria-label="' . esc_attr__( 'Product choices', 'tools-for-woocommerce' ) . '"></div><p id="tfwc-inline-product-selection" role="status" aria-live="polite"></p></form><p id="tfwc-buyer-help" class="description">' . esc_html__( 'Select a product or category to filter customers by purchases.', 'tools-for-woocommerce' ) . ' <button type="button" class="button-link" id="tfwc-buyer-help-toggle" aria-expanded="false" aria-controls="tfwc-buyer-help-details">' . esc_html__( 'Help', 'tools-for-woocommerce' ) . '</button></p><p id="tfwc-buyer-help-details" class="description" hidden>' . esc_html__( 'Select a product, variant or category to calculate purchases here. Categories include child categories. Units exclude quantity refunds; order counts and dates refer only to matching purchases. Customer details show the full order history.', 'tools-for-woocommerce' ) . ' ' . esc_html__( 'From and To include the selected days.', 'tools-for-woocommerce' ) . '</p></section>';
    }

    /** Read an indexed customer by its internal lookup identifier.
     * @param int $id Lookup row ID, never a client-supplied user ID.
     * @return object|null Native indexed customer row.
     */
    private static function row( int $id ): ?object {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT customer_id, user_id, first_name, last_name, email, city FROM %i WHERE customer_id = %d", $wpdb->prefix . 'wc_customer_lookup', $id ) );
    }

    /** Authorized indexed identity for the bounded customer export. @param int $id Lookup ID. @return object|null */
    public static function export_identity( int $id ): ?object { return self::allowed() ? self::row( $id ) : null; }

    /** Return a private, uncached REST response.
     * @param array $data Authorized response fields.
     * @return WP_REST_Response Response preventing storage of customer data.
     */
    private static function response( array $data ): WP_REST_Response {
        $response = new WP_REST_Response( $data );
        $response->header( 'Cache-Control', 'private, no-store' );
        return $response;
    }

    /** List 20 indexed customers, grouping guest entries only by billing email.
     * @param WP_REST_Request $request Validated list parameters.
     * @return WP_REST_Response Paginated summaries.
     */
    public function listing( $request ) {
        global $wpdb;
        // The native index is read live: no persistent cache containing customer data.
        $table = $wpdb->prefix . 'wc_customer_lookup';
        $like = '%' . $wpdb->esc_like( $request['search'] ) . '%';
        $kind = $request['kind'];
        $deadline = microtime( true ) + 8;
        $totals = self::list_query( $wpdb->prepare(
            "SELECT COUNT(DISTINCT CASE WHEN user_id > 0 THEN CONCAT('u',user_id) WHEN email <> '' THEN CONCAT('g',LOWER(email)) ELSE CONCAT('i',customer_id) END) AS total FROM %i
            WHERE (%s='all' OR (%s='account' AND user_id > 0) OR (%s='guest' AND (user_id IS NULL OR user_id=0)))
            AND (CONCAT_WS(' ',first_name,last_name) LIKE %s OR email LIKE %s OR city LIKE %s)",
            $table, $kind, $kind, $kind, $like, $like, $like
        ), $deadline );
        if ( is_wp_error( $totals ) ) { return $totals; }
        $total = (int) ( $totals[0]->total ?? 0 );
        $metrics = self::sort_metrics( in_array( $request['sort'], array( 'orders', 'last_order' ), true ) );
        $rows = self::list_query( $wpdb->prepare(
            "SELECT c.customer_id,c.user_id,c.first_name,c.last_name,c.email,c.city FROM %i c INNER JOIN (
            SELECT MIN(customer_id) AS id FROM %i
            WHERE (%s='all' OR (%s='account' AND user_id > 0) OR (%s='guest' AND (user_id IS NULL OR user_id=0)))
            AND (CONCAT_WS(' ',first_name,last_name) LIKE %s OR email LIKE %s OR city LIKE %s)
            GROUP BY CASE WHEN user_id > 0 THEN CONCAT('u',user_id) WHEN email <> '' THEN CONCAT('g',LOWER(email)) ELSE CONCAT('i',customer_id) END
            ) g ON c.customer_id=g.id
            LEFT JOIN ($metrics) metrics ON metrics.customer_key=CASE WHEN c.user_id > 0 THEN CONCAT('u',c.user_id) ELSE CONCAT('g',LOWER(c.email)) END
            ORDER BY
            CASE WHEN %s='asc' AND %s='orders' THEN COALESCE(metrics.order_count,0) END ASC,
            CASE WHEN %s='desc' AND %s='orders' THEN COALESCE(metrics.order_count,0) END DESC,
            CASE WHEN %s='asc' AND %s='last_order' THEN metrics.last_order END ASC,
            CASE WHEN %s='desc' AND %s='last_order' THEN metrics.last_order END DESC,
            CASE WHEN %s='asc' THEN CASE %s WHEN 'email' THEN c.email WHEN 'city' THEN c.city WHEN 'kind' THEN CASE WHEN c.user_id > 0 THEN 'account' ELSE 'guest' END WHEN 'orders' THEN '' WHEN 'last_order' THEN '' ELSE CONCAT_WS(' ',c.last_name,c.first_name) END END ASC,
            CASE WHEN %s='desc' THEN CASE %s WHEN 'email' THEN c.email WHEN 'city' THEN c.city WHEN 'kind' THEN CASE WHEN c.user_id > 0 THEN 'account' ELSE 'guest' END WHEN 'orders' THEN '' WHEN 'last_order' THEN '' ELSE CONCAT_WS(' ',c.last_name,c.first_name) END END DESC,
            c.customer_id ASC LIMIT 20 OFFSET %d",
            $table, $table, $kind, $kind, $kind, $like, $like, $like, $request['direction'], $request['sort'], $request['direction'], $request['sort'], $request['direction'], $request['sort'], $request['direction'], $request['sort'], $request['direction'], $request['sort'], $request['direction'], $request['sort'], ( $request['page'] - 1 ) * 20
        ), $deadline );
        if ( is_wp_error( $rows ) ) { return $rows; }
        $metrics = self::page_metrics( $rows, $deadline );
        if ( is_wp_error( $metrics ) ) { return $metrics; }
        $ids = array_values( array_unique( array_filter( array_column( $metrics, 'last_id' ) ) ) ); $latest = array();
        foreach ( $ids ? wc_get_orders( array( 'include' => $ids, 'limit' => 20, 'paginate' => false, 'type' => 'shop_order', 'status' => array_keys( wc_get_order_statuses() ) ) ) : array() as $order ) { $latest[$order->get_id()] = $order; }
        if ( microtime( true ) >= $deadline ) { return self::list_error(); }
        $items = array();
        foreach ( $rows as $row ) {
            $metric = $metrics[$row->user_id ? 'u' . $row->user_id : 'g' . strtolower( $row->email )] ?? array( 'count' => 0, 'last_id' => 0 );
            $last = $latest[$metric['last_id']] ?? null;
            $items[] = array( 'id' => (int) $row->customer_id, 'name' => trim( $row->first_name . ' ' . $row->last_name ) ?: $row->email, 'kind' => $row->user_id ? 'account' : 'guest', 'email' => $row->email, 'city' => $row->city, 'count' => $metric['count'], 'last' => $last && current_user_can( 'edit_shop_order', $last->get_id() ) ? self::order_data( $last ) : null );
        }
        return self::response( array( 'items' => $items, 'total' => $total, 'pages' => (int) ceil( $total / 20 ) ) );
    }

    /** Build an internal read-only aggregate only for globally sorted order columns.
     * @param bool $needed Whether the selected sort requires aggregate order data.
     * @return string Prepared SQL derived solely from native table names/statuses.
     */
    private static function sort_metrics( bool $needed ): string {
        if ( ! $needed ) { return "SELECT '' AS customer_key, 0 AS order_count, NULL AS last_order"; }
        $orders = self::order_projection();
        return "SELECT customer_key,COUNT(DISTINCT id) AS order_count,MAX(created) AS last_order FROM ($orders) native_orders GROUP BY customer_key";
    }

    /** Execute a live list query with a per-statement server budget and a shared request deadline.
     * @param string $sql Prepared SELECT, never raw request input.
     * @param float $deadline Absolute request deadline.
     * @return array|WP_Error Rows or an honest timeout/database error, never a partial list.
     */
    private static function list_query( string $sql, float $deadline ) {
        global $wpdb;
        if ( microtime( true ) >= $deadline ) { return self::list_error(); }
        if ( ! ( defined( 'DB_ENGINE' ) && DB_ENGINE === 'sqlite' ) ) {
            $ms = max( 1, min( 2000, (int) ( ( $deadline - microtime( true ) ) * 1000 ) ) );
            $server = $wpdb->db_server_info();
            $sql = stripos( $server, 'mariadb' ) !== false ? 'SET STATEMENT max_statement_time=' . ( $ms / 1000 ) . ' FOR ' . $sql : preg_replace( '/^SELECT\s/i', 'SELECT /*+ MAX_EXECUTION_TIME(' . $ms . ') */ ', $sql, 1 );
        }
        $previous = $wpdb->suppress_errors( true );
        try { $rows = $wpdb->get_results( $sql ); $failed = $wpdb->last_error !== ''; }
        finally { $wpdb->suppress_errors( $previous ); }
        return $failed || microtime( true ) >= $deadline || ! is_array( $rows ) ? self::list_error() : $rows;
    }

    /** @return WP_Error No fabricated empty/partial result on a database limit. */
    private static function list_error(): WP_Error {
        return new WP_Error( 'tfwc_customer_query', __( 'The customer query could not finish within its database limit. Narrow the search and try again.', 'tools-for-woocommerce' ), array( 'status' => 503 ) );
    }

    /** Prepare the native order projection; WooCommerce CRUD still supplies the displayed objects.
     * @param array|null $rows Limit metrics to the selected customer page, or null for global sorting.
     * @return string Prepared native HPOS/legacy projection; identifiers and values are bound.
     */
    private static function order_projection( ?array $rows = null ): string {
        global $wpdb;
        $hpos = \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
        $user = $hpos ? 'customer_id' : 'u.meta_value'; $email = $hpos ? 'billing_email' : 'e.meta_value';
        $scope = '';
        if ( $rows !== null ) {
            $clauses = array();
            foreach ( $rows as $row ) {
                $clauses[] = $row->user_id ? $wpdb->prepare( "$user=%d", $row->user_id ) : $wpdb->prepare( "COALESCE(CAST($user AS UNSIGNED),0)=0 AND LOWER($email)=%s", strtolower( $row->email ) );
            }
            $scope = ' AND (' . ( $clauses ? implode( ' OR ', array_map( static fn( $v ) => '(' . $v . ')', $clauses ) ) : '1=0' ) . ')';
        }
        $statuses = array_keys( wc_get_order_statuses() );
        $status = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );
        if ( ! $statuses ) { return "SELECT 0 AS id,'' AS customer_key,NULL AS created WHERE 1=0"; }
        if ( $hpos ) {
            return $wpdb->prepare( "SELECT id,CASE WHEN customer_id>0 THEN CONCAT('u',customer_id) ELSE CONCAT('g',LOWER(billing_email)) END AS customer_key,date_created_gmt AS created FROM %i WHERE type='shop_order' AND status IN ($status) $scope", array_merge( array( $wpdb->prefix . 'wc_orders' ), $statuses ) );
        }
        return $wpdb->prepare( "SELECT p.ID AS id,CASE WHEN u.meta_value>0 THEN CONCAT('u',u.meta_value) ELSE CONCAT('g',LOWER(e.meta_value)) END AS customer_key,p.post_date_gmt AS created FROM %i p LEFT JOIN %i u ON u.post_id=p.ID AND u.meta_key='_customer_user' LEFT JOIN %i e ON e.post_id=p.ID AND e.meta_key='_billing_email' WHERE p.post_type='shop_order' AND p.post_status IN ($status) $scope", array_merge( array( $wpdb->posts, $wpdb->postmeta, $wpdb->postmeta ), $statuses ) );
    }

    /** Batch metrics and latest IDs for at most twenty displayed customers, avoiding per-row counts.
     * @param array $rows Indexed selected customer page.
     * @param float $deadline Shared request budget.
     * @return array|WP_Error Metrics indexed by account/guest key.
     */
    private static function page_metrics( array $rows, float $deadline ) {
        global $wpdb;
        if ( ! $rows ) { return array(); }
        $projection = self::order_projection( $rows );
        $metrics = self::list_query( "SELECT customer_key,COUNT(DISTINCT id) AS count,MAX(created) AS last_date FROM ($projection) selected_orders GROUP BY customer_key", $deadline );
        if ( is_wp_error( $metrics ) ) { return $metrics; }
        $out = array(); $dates = array();
        foreach ( $metrics as $metric ) { $out[$metric->customer_key] = array( 'count' => (int) $metric->count, 'last_id' => 0 ); if ( $metric->last_date ) { $dates[] = $wpdb->prepare( '(customer_key=%s AND created=%s)', $metric->customer_key, $metric->last_date ); } }
        if ( $dates ) {
            $where = implode( ' OR ', $dates );
            $last = self::list_query( "SELECT customer_key,MAX(id) AS last_id FROM ($projection) selected_orders WHERE $where GROUP BY customer_key", $deadline );
            if ( is_wp_error( $last ) ) { return $last; }
            foreach ( $last as $row ) { $out[$row->customer_key]['last_id'] = (int) $row->last_id; }
        }
        return $out;
    }

    /** Normalize an unambiguous phone URI while keeping display text unchanged.
     * @param string $phone Original billing phone.
     * @param string $country Billing country code.
     * @return string Callable URI, or empty when a number cannot safely be recognized.
     */
    public static function phone_uri( string $phone, string $country ): string {
        if ( ! preg_match( '/^[+0-9().\s\/-]+$/u', $phone ) ) { return ''; }
        $number = preg_replace( '/[^+0-9]/', '', $phone );
        if ( str_starts_with( $number, '00' ) ) { $number = '+' . substr( $number, 2 ); }
        elseif ( 'DE' === $country && preg_match( '/^0[1-9]/', $number ) ) { $number = '+49' . substr( $number, 1 ); }
        if ( 'DE' === $country && str_starts_with( $number, '+490' ) ) { $number = '+49' . substr( $number, 4 ); }
        return preg_match( '/^\+?[0-9]{5,15}$/D', $number ) ? 'tel:' . $number : '';
    }

    /** Query only the selected account or guest email through the active order datastore.
     * @param object $row Trusted lookup row.
     * @param int $page Results page.
     * @param int $limit Maximum orders per page.
     * @return object Paginated native WooCommerce query result.
     */
    private static function orders( object $row, int $page, int $limit ): object {
        $args = array( 'type' => 'shop_order', 'status' => array_keys( wc_get_order_statuses() ), 'customer_id' => (int) $row->user_id, 'limit' => $limit, 'page' => $page, 'paginate' => true, 'orderby' => 'date', 'order' => 'DESC' );
        if ( ! $row->user_id ) {
            if ( ! is_email( $row->email ) ) { return (object) array( 'orders' => array(), 'total' => 0, 'max_num_pages' => 0 ); }
            $args['billing_email'] = $row->email;
        }
        return wc_get_orders( $args );
    }

    /** Format safe native order links without emitting customer HTML.
     * @param WC_Order $order Authorized order.
     * @return array Order summary.
     */
    private static function order_data( WC_Order $order ): array {
        return array( 'id' => $order->get_id(), 'number' => $order->get_order_number(), 'date' => $order->get_date_created() ? wc_format_datetime( $order->get_date_created() ) : '', 'status' => wc_get_order_status_name( $order->get_status() ), 'total' => html_entity_decode( wp_strip_all_tags( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ), ENT_QUOTES, 'UTF-8' ), 'url' => $order->get_edit_order_url() );
    }

    /** Get address fields, omitting account credentials and unrelated metadata.
     * @param WC_Customer|WC_Order $object Native address owner.
     * @return array Billing/shipping fields and contact details.
     */
    private static function addresses( $object ): array {
        $data = array();
        foreach ( array( 'billing', 'shipping' ) as $kind ) {
            foreach ( self::FIELDS as $field ) { $data[$kind][$field] = $object->{'get_' . $kind . '_' . $field}(); }
        }
        return $data;
    }

    /** Return selected customer data and 10 authorized orders, retaining address provenance.
     * @param WP_REST_Request $request Validated lookup ID and page.
     * @return WP_REST_Response|WP_Error Customer detail or unavailable response.
     */
    public function detail( $request ) {
        $row = self::row( (int) $request['id'] );
        if ( ! $row ) { return new WP_Error( 'tfwc_customer_missing', __( 'Customer not found.', 'tools-for-woocommerce' ), array( 'status' => 404 ) ); }
        $query = self::orders( $row, max( 1, (int) $request['page'] ), 10 );
        $orders = array();
        foreach ( $query->orders as $order ) { if ( current_user_can( 'edit_shop_order', $order->get_id() ) ) { $orders[] = self::order_data( $order ); } }
        $customer = ! is_multisite() && $row->user_id && get_userdata( (int) $row->user_id ) ? new WC_Customer( (int) $row->user_id ) : null;
        $latest = self::orders( $row, 1, 1 )->orders[0] ?? null;
        $owner = $customer ?: ( $latest && current_user_can( 'edit_shop_order', $latest->get_id() ) ? $latest : null );
        $addresses = $owner ? self::addresses( $owner ) : array( 'billing' => array(), 'shipping' => array() );
        return self::response( array( 'id' => (int) $row->customer_id, 'name' => trim( $row->first_name . ' ' . $row->last_name ) ?: $row->email, 'email' => $row->email, 'phone' => $owner ? $owner->get_billing_phone() : '', 'phone_uri' => $owner ? self::phone_uri( $owner->get_billing_phone(), $owner->get_billing_country() ) : '', 'kind' => $row->user_id ? 'account' : 'guest', 'addresses' => $addresses, 'revision' => hash( 'sha256', serialize( $addresses ) ), 'editable' => $customer && current_user_can( 'edit_user', $customer->get_id() ), 'address_notice' => is_multisite() ? __( 'In a network, addresses are shown from this shop’s orders. Shared customer account addresses cannot be edited here.', 'tools-for-woocommerce' ) : '', 'source' => ! $customer && $latest && current_user_can( 'edit_shop_order', $latest->get_id() ) ? self::order_data( $latest ) : null, 'orders' => $orders, 'pages' => (int) $query->max_num_pages ) );
    }

    /** Update only saved account addresses, with object permission and optimistic locking.
     * @param WP_REST_Request $request Allowlisted address fields and original revision.
     * @return WP_REST_Response|WP_Error Fresh customer detail or validation/conflict error.
     */
    public function update_addresses( $request ) {
        if ( is_multisite() ) { return new WP_Error( 'tfwc_network_address', __( 'Shared network account addresses cannot be edited from this shop. Past order addresses remain unchanged.', 'tools-for-woocommerce' ), array( 'status' => 403 ) ); }
        $row = self::row( (int) $request['id'] );
        if ( ! $row || ! $row->user_id || ! get_userdata( (int) $row->user_id ) || ! current_user_can( 'edit_user', (int) $row->user_id ) ) {
            return new WP_Error( 'tfwc_customer_forbidden', __( 'This customer address cannot be edited.', 'tools-for-woocommerce' ), array( 'status' => 403 ) );
        }
        return DDW_TWC_Write_Lock::run( function () use ( $request, $row ) {
        clean_user_cache( (int) $row->user_id );
        $customer = new WC_Customer( (int) $row->user_id );
        if ( ! hash_equals( hash( 'sha256', serialize( self::addresses( $customer ) ) ), $request['revision'] ) ) {
            return new WP_Error( 'tfwc_customer_conflict', __( 'The address has changed. Reload the customer before saving again.', 'tools-for-woocommerce' ), array( 'status' => 409 ) );
        }
        $values = array();
        foreach ( array( 'billing', 'shipping' ) as $kind ) {
            $values[$kind] = array_map( 'sanitize_text_field', $request[$kind] );
            $merged = array_merge( self::addresses( $customer )[$kind], $values[$kind] );
            $country = strtoupper( $merged['country'] );
            if ( $country && ! isset( WC()->countries->get_countries()[$country] ) ) { return new WP_Error( 'tfwc_country', __( 'Choose a valid country.', 'tools-for-woocommerce' ), array( 'status' => 400, 'field' => $kind . ':country' ) ); }
            if ( $merged['postcode'] && $country && ! WC_Validation::is_postcode( $merged['postcode'], $country ) ) { return new WP_Error( 'tfwc_postcode', __( 'Check the postcode for the selected country.', 'tools-for-woocommerce' ), array( 'status' => 400, 'field' => $kind . ':postcode' ) ); }
            $states = $country ? WC()->countries->get_states( $country ) : false;
            if ( is_array( $states ) && $states && $merged['state'] && ! isset( $states[$merged['state']] ) ) { return new WP_Error( 'tfwc_state', __( 'Check the state or region for the selected country.', 'tools-for-woocommerce' ), array( 'status' => 400, 'field' => $kind . ':state' ) ); }
            $values[$kind]['country'] = $country;
        }
        foreach ( $values as $kind => $fields ) { foreach ( $fields as $key => $value ) { $customer->{'set_' . $kind . '_' . $key}( $value ); } }
        $customer->save();
        return $this->detail( $request );
        } );
    }
}
