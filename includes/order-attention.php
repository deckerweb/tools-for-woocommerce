<?php
/** Read-only review queue; no assumption about gateway, shipment or customer fault. */
defined( 'ABSPATH' ) || exit;

/** Identify older native workflow states and link staff to the original order. */
final class DDW_TWC_Order_Attention {
    /** Read no more than 200 oldest candidates, showing at most twenty authorized matches.
     * @param array|null $settings Optional normalized settings for controlled tests.
     * @return array|WP_Error Rows and the bounded scan count.
     */
    public static function scan( ?array $settings = null ) {
        if ( ! DDW_TWC_Shop_Tools::enabled( 'attention_enabled' ) ) { return new WP_Error( 'tfwc_attention_access', __( 'Access denied.', 'tools-for-woocommerce' ) ); }
        $s = $settings ?? DDW_TWC_Settings::options();
        $orders = wc_get_orders( array( 'type' => 'shop_order', 'status' => array( 'wc-pending', 'wc-on-hold', 'wc-processing' ), 'orderby' => 'date', 'order' => 'ASC', 'limit' => 201 ) );
        $rows = array();
        foreach ( array_slice( $orders, 0, 200 ) as $order ) {
            if ( ! current_user_can( 'edit_shop_order', $order->get_id() ) ) { continue; }
            $row = self::classify( $order, $s, time() );
            if ( $row ) { $rows[] = $row; }
        }
        usort( $rows, static fn( $a, $b ) => $b['hours'] <=> $a['hours'] );
        return array( 'items' => array_slice( $rows, 0, 20 ), 'scanned' => min( 200, count( $orders ) ), 'limited' => count( $orders ) > 200 || count( $rows ) > 20 );
    }

    /** Classify status age without changing the order or claiming payment/shipping failure.
     * @param WC_Order $order Authorized order.
     * @param array $settings Normalized hour thresholds.
     * @param int $now Current Unix timestamp.
     * @return array|null Review row or no attention signal.
     */
    public static function classify( $order, array $settings, int $now ): ?array {
        $status = $order->get_status();
        $key = array( 'pending' => 'attention_payment_hours', 'on-hold' => 'attention_hold_hours', 'processing' => 'attention_processing_hours' )[$status] ?? '';
        if ( ! $key ) { return null; }
        $date = $status === 'processing' ? ( $order->get_date_paid() ?: $order->get_date_created() ) : $order->get_date_created();
        if ( ! $date ) { return null; }
        $hours = max( 0, ( $now - $date->getTimestamp() ) / HOUR_IN_SECONDS );
        if ( $hours < $settings[$key] ) { return null; }
        $reason = match ( $status ) {
            'pending' => __( 'Payment is still pending in WooCommerce.', 'tools-for-woocommerce' ),
            'on-hold' => __( 'The order is still on hold.', 'tools-for-woocommerce' ),
            default => __( 'The order is still processing.', 'tools-for-woocommerce' ),
        };
        $next = match ( $status ) {
            'pending' => __( 'Check the payment provider and order notes before contacting the customer or changing the status.', 'tools-for-woocommerce' ),
            'on-hold' => __( 'Check the order notes and the reason for the hold before taking action.', 'tools-for-woocommerce' ),
            default => __( 'Check fulfilment and shipment records. Processing alone does not mean an order has not shipped.', 'tools-for-woocommerce' ),
        };
        return array( 'number' => $order->get_order_number(), 'url' => $order->get_edit_order_url(), 'status' => wc_get_order_status_name( $status ), 'hours' => (int) floor( $hours ), 'reason' => $reason, 'next' => $next );
    }

    /** Render a compact dashboard entry; the full review stays in the tool workspace.
     * @return void
     */
    public static function widget(): void {
        $data = self::scan(); if ( is_wp_error( $data ) ) { return; }
        echo '<ul>';
        foreach ( array_slice( $data['items'], 0, 5 ) as $row ) { echo '<li><a href="' . esc_url( $row['url'] ) . '">#' . esc_html( $row['number'] ) . '</a> · ' . esc_html( $row['status'] . ' · ' . $row['hours'] . ' ' . __( 'Hours', 'tools-for-woocommerce' ) ) . '</li>'; }
        echo '</ul><p><a href="' . esc_url( DDW_TWC_Shop_Tools::url( array( 'view' => 'attention' ) ) ) . '">' . esc_html__( 'Open review queue', 'tools-for-woocommerce' ) . '</a></p>';
    }

    /** Render a bounded staff-only queue, with no email or write action.
     * @return void
     */
    public static function page(): void {
        $data = self::scan();
        echo '<section class="tfwc-tools-card"><h3>' . esc_html__( 'Orders to review', 'tools-for-woocommerce' ) . '</h3><p>' . esc_html__( 'Spot older workflow states before starting the working day. Review each order before deciding what to do; no status, payment or stock is changed here.', 'tools-for-woocommerce' ) . '</p>';
        if ( is_wp_error( $data ) ) { echo '<p>' . esc_html( $data->get_error_message() ) . '</p></section>'; return; }
        echo '<p class="description">' . esc_html__( 'Scans the 200 oldest pending, on-hold and processing orders; shows up to 20 matches. Age uses creation time, or payment time for processing orders. This is a review aid, not a complete fulfilment report.', 'tools-for-woocommerce' ) . '</p><div class="tfwc-tools-table"><table class="widefat striped"><thead><tr>';
        foreach ( array( __( 'Order', 'tools-for-woocommerce' ), __( 'Status', 'tools-for-woocommerce' ), __( 'Hours', 'tools-for-woocommerce' ), __( 'Reason', 'tools-for-woocommerce' ), __( 'Next review step', 'tools-for-woocommerce' ) ) as $label ) { echo '<th scope="col">' . esc_html( $label ) . '</th>'; }
        echo '</tr></thead><tbody>';
        foreach ( $data['items'] as $row ) { echo '<tr><td><a href="' . esc_url( $row['url'] ) . '">#' . esc_html( $row['number'] ) . '</a></td><td>' . esc_html( $row['status'] ) . '</td><td>' . esc_html( $row['hours'] ) . '</td><td>' . esc_html( $row['reason'] ) . '</td><td>' . esc_html( $row['next'] ) . '</td></tr>'; }
        echo '</tbody></table></div>';
        if ( ! $data['items'] ) { echo '<p>' . esc_html__( 'No matching orders in this bounded scan.', 'tools-for-woocommerce' ) . '</p>'; }
        if ( $data['limited'] ) { echo '<p>' . esc_html__( 'The scan or display limit was reached. Use the native order list for a complete review.', 'tools-for-woocommerce' ) . '</p>'; }
        echo '</section>';
    }
}
