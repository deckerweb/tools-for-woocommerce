<?php
/** Read-only purchase reports share filters between the screen and its exports. */
defined( 'ABSPATH' ) || exit;

/** Search products and aggregate authorized purchases without changing orders. */
final class DDW_TWC_Purchase_Reports {
    /** Register bounded product search; native capabilities remain mandatory. @return void */
    public static function register(): void {
        add_action( 'rest_api_init', static function (): void {
            register_rest_route( 'tools-for-woocommerce/v1', '/buyer-products', array(
                'methods' => 'GET', 'permission_callback' => static fn() => DDW_TWC_Shop_Tools::enabled( 'buyers_enabled' ),
                'callback' => array( self::class, 'search' ), 'args' => array( 'search' => array( 'type' => 'string', 'minLength' => 2, 'maxLength' => 100, 'required' => true ) ),
            ) );
        } );
    }

    /** Search native names and SKUs, including variants, without exposing other post types.
     * @param WP_REST_Request $request Validated search text.
     * @return WP_REST_Response Private product choices, at most twenty.
     */
    public static function search( $request ): WP_REST_Response {
        $ids = WC_Data_Store::load( 'product' )->search_products( sanitize_text_field( $request['search'] ), '', true, false, 20 );
        $items = array();
        foreach ( $ids as $id ) {
            $p = wc_get_product( $id );
            if ( $p && current_user_can( 'edit_post', $p->get_parent_id() ?: $id ) ) {
                $items[] = array( 'id' => $id, 'label' => $p->get_formatted_name() );
            }
        }
        $response = new WP_REST_Response( array( 'items' => $items ) );
        $response->header( 'Cache-Control', 'private, no-store' );
        return $response;
    }

    /** Aggregate quantities from authorized native orders. Amount-only refunds do not alter quantities.
     * @param array $filters Product/customer ID, dates and status, revalidated here.
     * @return array|WP_Error Report including all matching groups or an explicit limit error.
     */
    public static function data( array $filters ) {
        if ( ! DDW_TWC_Shop_Tools::enabled( 'buyers_enabled' ) ) { return new WP_Error( 'tfwc_access', __( 'Access denied.', 'tools-for-woocommerce' ) ); }
        $args = DDW_TWC_Shop_Tools::order_args( $filters );
        if ( is_wp_error( $args ) ) { return $args; }
        foreach ( array( 'product', 'customer' ) as $key ) { if ( isset( $filters[$key] ) && ( ! is_scalar( $filters[$key] ) || ! preg_match( '/^\d+$/D', (string) $filters[$key] ) ) ) { return new WP_Error( 'tfwc_filter', __( 'Select a product or customer first.', 'tools-for-woocommerce' ) ); } }
        $product_id = absint( $filters['product'] ?? 0 );
        $customer_id = absint( $filters['customer'] ?? 0 );
        $customer = $customer_id ? DDW_TWC_Customers::export_identity( $customer_id ) : null;
        if ( $customer_id && ! $customer ) { return new WP_Error( 'tfwc_customer', __( 'Customer not found.', 'tools-for-woocommerce' ) ); }
        if ( ! $product_id && ! $customer ) { return new WP_Error( 'tfwc_product', __( 'Select a product or customer first.', 'tools-for-woocommerce' ) ); }
        if ( $product_id ) {
            $product = wc_get_product( $product_id );
            if ( ! $product || ! current_user_can( 'edit_post', $product->get_parent_id() ?: $product_id ) ) { return new WP_Error( 'tfwc_product', __( 'Product unavailable.', 'tools-for-woocommerce' ) ); }
            // Candidate IDs only. Live order status, dates, identity and line items are checked again below.
            global $wpdb;
            $ids = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT order_id FROM %i WHERE product_id=%d OR variation_id=%d LIMIT 5001', $wpdb->prefix . 'wc_order_product_lookup', $product_id, $product_id ) );
            if ( count( $ids ) > 5000 ) { return new WP_Error( 'tfwc_index_limit', __( 'Too many indexed orders for this product. Use the customer view or a narrower product variant.', 'tools-for-woocommerce' ) ); }
            $args['include'] = $ids ?: array( 0 );
        }
        if ( $customer ) {
            $args['customer_id'] = (int) $customer->user_id;
            if ( ! $customer->user_id ) {
                if ( ! is_email( $customer->email ) ) { return array( 'items' => array(), 'title' => '', 'orders' => 0 ); }
                $args['billing_email'] = $customer->email;
            }
        }
        $start = microtime( true );
        $orders = DDW_TWC_Shop_Tools::orders_all( $args, $start );
        if ( is_wp_error( $orders ) ) { return $orders; }
        $groups = array();
        foreach ( $orders as $order ) {
            // Preserve account/guest boundaries even with customized order query implementations.
            if ( $customer && ( (int) $order->get_customer_id() !== (int) $customer->user_id || ! $customer->user_id && strcasecmp( $order->get_billing_email(), $customer->email ) !== 0 ) ) { continue; }
            foreach ( $order->get_items() as $item_id => $item ) {
                if ( $product_id && ! in_array( $product_id, array( $item->get_product_id(), $item->get_variation_id() ), true ) ) { continue; }
                $quantity = max( 0, (float) $item->get_quantity() - abs( (float) $order->get_qty_refunded_for_item( $item_id ) ) );
                if ( ! $quantity ) { continue; }
                $identity = $order->get_customer_id() ? 'u' . $order->get_customer_id() : ( $order->get_billing_email() ? 'g' . strtolower( $order->get_billing_email() ) : 'o' . $order->get_id() );
                $key = $customer ? 'p' . ( $item->get_variation_id() ?: $item->get_product_id() ) . ':' . $item->get_name() : $identity;
                $date = $order->get_date_created()?->date( 'c' ) ?? '';
                if ( ! isset( $groups[$key] ) ) {
                    $index = DDW_TWC_Shop_Tools::customer_index( $order );
                    $groups[$key] = array( 'name' => $customer ? $item->get_name() : ( trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ) ?: $order->get_billing_email() ), 'kind' => $order->get_customer_id() ? __( 'Customer account', 'tools-for-woocommerce' ) : __( 'Guest', 'tools-for-woocommerce' ), 'quantity' => 0, 'count' => 0, 'last' => '', 'links' => array(), 'customer' => $index && DDW_TWC_Customers::allowed() ? add_query_arg( array( 'page' => 'tfwc-customers', 'customer' => $index ), admin_url( 'admin.php' ) ) : '', 'product' => $item->get_variation_id() ?: $item->get_product_id() );
                }
                $g = &$groups[$key]; $g['quantity'] += $quantity;
                $g['last'] = max( $g['last'], $date );
                $g['links'][$order->get_id()] = array( 'label' => '#' . $order->get_order_number(), 'url' => $order->get_edit_order_url() );
                $g['count'] = count( $g['links'] ); unset( $g );
            }
            if ( microtime( true ) - $start > 20 ) { return new WP_Error( 'tfwc_limit', __( 'Selection too large. Narrow the date range or filters (maximum 5,000 orders/customers and 20 seconds).', 'tools-for-woocommerce' ) ); }
        }
        $rows = array_values( $groups );
        usort( $rows, static fn( $a, $b ) => strnatcasecmp( $a['name'], $b['name'] ) );
        return array( 'items' => $rows, 'title' => $customer ? trim( $customer->first_name . ' ' . $customer->last_name ) ?: $customer->email : $product->get_name(), 'orders' => count( $orders ), 'by_customer' => (bool) $customer );
    }

    /** Report column labels shared by screen and download.
     * @return array<string,string> Allowlisted columns.
     */
    public static function columns(): array {
        return array( 'name' => __( 'Customer / product', 'tools-for-woocommerce' ), 'kind' => __( 'Type', 'tools-for-woocommerce' ), 'quantity' => __( 'Units after quantity refunds', 'tools-for-woocommerce' ), 'count' => __( 'Orders', 'tools-for-woocommerce' ), 'last' => __( 'Last order', 'tools-for-woocommerce' ), 'orders' => __( 'Order numbers', 'tools-for-woocommerce' ) );
    }
}
