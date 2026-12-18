<?php
/** Sample-driven setup uses the same validation as storefront rules. */
defined( 'ABSPATH' ) || exit;

/** Explain and preview current form values without persisting or activating them. */
final class DDW_TWC_Guided_Tools {
    /** Register administrator-only, nonce-protected sample requests. @return void */
    public static function register(): void {
        add_action( 'rest_api_init', static function (): void {
            register_rest_route( 'tools-for-woocommerce/v1', '/setup-preview', array( 'methods' => 'POST', 'permission_callback' => static fn() => current_user_can( 'manage_options' ) && defined( 'WC_VERSION' ) && version_compare( WC_VERSION, '11.1.2', '>=' ), 'callback' => array( self::class, 'preview' ), 'args' => array( 'kind' => array( 'type' => 'string', 'enum' => array( 'rules', 'offers', 'catalog' ), 'required' => true ), 'settings' => array( 'type' => 'object', 'default' => array() ), 'items' => array( 'type' => 'array', 'maxItems' => 20, 'default' => array() ) ) ) );
        } );
    }

    /** Evaluate explicitly entered sample rows and display captions, without changing saved options.
     * @param WP_REST_Request $request JSON form candidate and synthetic rows.
     * @return WP_REST_Response|WP_Error Private sample result.
     */
    public static function preview( $request ) {
        if ( strlen( (string) $request->get_body() ) > 32768 ) { return new WP_Error( 'tfwc_sample_size', __( 'Sample input is too large.', 'tools-for-woocommerce' ), array( 'status' => 400 ) ); }
        $kind = $request['kind'];
        $keys = match ( $kind ) {
            'rules' => array( 'rules_enabled', 'rules_single', 'rules_min_quantity', 'rules_max_quantity', 'rules_min_line', 'rules_max_line', 'rules_step', 'rules_min_amount', 'rules_max_amount' ),
            'offers' => array( 'operation_mode', 'checkout_texts', 'free_price_label', 'free_cart_label', 'free_order_label' ),
            default => array( 'catalog_enabled', 'catalog_hide_prices', 'catalog_price_label', 'catalog_message', 'catalog_contact_label' ),
        };
        $s = DDW_TWC_Settings::preview_options( array_replace( DDW_TWC_Settings::options(), array_intersect_key( $request['settings'], array_flip( $keys ) ) ) );
        $lines = array();
        if ( $kind === 'rules' ) {
            $items = array();
            foreach ( $request['items'] as $i => $item ) {
                if ( ! is_array( $item ) || ! isset( $item['quantity'], $item['amount'] ) || ! is_numeric( $item['quantity'] ) || ! is_numeric( $item['amount'] ) || ! is_finite( (float) $item['quantity'] ) || ! is_finite( (float) $item['amount'] ) || (float) $item['amount'] < 0 || (float) $item['amount'] > 1e9 || (float) $item['quantity'] < 0 || (float) $item['quantity'] > 1e6 ) { return new WP_Error( 'tfwc_sample', __( 'Check the sample quantities and values.', 'tools-for-woocommerce' ), array( 'status' => 400 ) ); }
                if ( (float) $item['quantity'] === 0.0 ) { continue; }
                $items[] = array( 'product_id' => $i + 1, 'quantity' => (float) $item['quantity'], 'amount' => (float) $item['amount'] );
            }
            $s['rules_enabled'] = true;
            $lines[] = __( 'Simulation treats the limits as enabled. Nothing is saved or activated.', 'tools-for-woocommerce' );
            $violations = DDW_TWC_Cart_Rules::violations( $items, $s );
            if ( ! $items ) { $lines[] = __( 'The sample cart is empty. Add a positive quantity to test checkout limits.', 'tools-for-woocommerce' ); }
            else { $lines = array_merge( $lines, $violations ?: array( __( 'The sample meets these checkout limits.', 'tools-for-woocommerce' ) ) ); }
            if ( $s['rules_single'] ) { $lines[] = __( 'Exactly one item overrides all other quantity and value limits.', 'tools-for-woocommerce' ); }
            else { $lines[] = __( 'Quantities are grouped per product or variant. Values are line totals after discounts, excluding tax, shipping and fees. Zero disables a limit; upper limits and increments also apply when adding items.', 'tools-for-woocommerce' ); }
        } elseif ( $kind === 'offers' ) {
            $free = $s['operation_mode'] !== 'standard';
            $lines[] = __( 'Sample zero-price product', 'tools-for-woocommerce' ) . ': ' . ( ( $free ? $s['free_price_label'] : '' ) ?: html_entity_decode( wp_strip_all_tags( wc_price( 0 ) ), ENT_QUOTES, 'UTF-8' ) );
            $lines[] = __( 'Product button', 'tools-for-woocommerce' ) . ': ' . ( ( $free ? $s['free_cart_label'] : '' ) ?: __( 'Add to cart', 'tools-for-woocommerce' ) );
            $lines[] = __( 'Classic checkout button', 'tools-for-woocommerce' ) . ': ' . ( $free && $s['checkout_texts'] ? ( $s['free_order_label'] ?: __( 'Order for free', 'tools-for-woocommerce' ) ) : __( 'Place order', 'tools-for-woocommerce' ) );
            $lines[] = __( 'Custom product captions apply only to zero-price products in a free order mode. The classic checkout button also requires matching checkout texts. Blocks and third-party builders may use their own labels.', 'tools-for-woocommerce' );
        } else {
            $lines[] = $s['catalog_message'] ?: __( 'This shop is a catalog. Online orders are currently unavailable.', 'tools-for-woocommerce' );
            $lines[] = __( 'Hidden price replacement', 'tools-for-woocommerce' ) . ': ' . ( $s['catalog_price_label'] ?: '—' );
            $lines[] = __( 'Contact link label (optional)', 'tools-for-woocommerce' ) . ': ' . ( $s['catalog_contact_label'] ?: __( 'Send an inquiry', 'tools-for-woocommerce' ) );
            $lines[] = __( 'This is a text preview. Contact links are not opened and online orders are not changed.', 'tools-for-woocommerce' );
        }
        $response = new WP_REST_Response( array( 'lines' => $lines ) ); $response->header( 'Cache-Control', 'private, no-store' ); return $response;
    }

    /** Render the same three-step pattern within existing module forms, without nested forms.
     * @param string $kind Known module key.
     * @return void
     */
    public static function guide( string $kind ): void {
        wp_enqueue_script( 'tfwc-guided-tools', plugins_url( 'assets/guided-tools.js', DDW_TWC_FILE ), array( 'wp-api-fetch' ), DDW_TWC_VERSION . '.' . filemtime( dirname( DDW_TWC_FILE ) . '/assets/guided-tools.js' ), true );
        wp_localize_script( 'tfwc-guided-tools', 'tfwcGuided', array( 'path' => '/tools-for-woocommerce/v1/setup-preview', 'loading' => __( 'Loading…', 'tools-for-woocommerce' ) ) );
        echo '<section class="tfwc-guided-preview" data-kind="' . esc_attr( $kind ) . '"><h3>' . esc_html__( 'Set up and check', 'tools-for-woocommerce' ) . '</h3><ol><li>' . esc_html__( 'Configure the fields below.', 'tools-for-woocommerce' ) . '</li><li>' . esc_html__( 'Preview the current form values using sample data.', 'tools-for-woocommerce' ) . '</li><li>' . esc_html__( 'Enable the module deliberately and save when the result fits.', 'tools-for-woocommerce' ) . '</li></ol><p class="description">' . esc_html__( 'Previewing never saves settings, modifies orders or sends emails. Saved settings remain active until you save changes.', 'tools-for-woocommerce' ) . '</p>';
        if ( $kind === 'rules' ) {
            echo '<div class="ddw-twc-field-grid">';
            for ( $i = 0; $i < 2; $i++ ) {
                /* translators: %d: synthetic product position. */
                echo '<fieldset class="tfwc-sample-item"><legend>' . esc_html( sprintf( __( 'Sample product %d', 'tools-for-woocommerce' ), $i + 1 ) ) . '</legend><label>' . esc_html__( 'Quantity', 'tools-for-woocommerce' ) . '<input type="number" min="0" max="1000000" step="1" data-sample="quantity" value="' . ( $i ? '0' : '1' ) . '"></label><label>' . esc_html__( 'Line value after discounts, excluding tax', 'tools-for-woocommerce' ) . '<input type="number" min="0" max="1000000000" step="0.01" data-sample="amount" value="' . ( $i ? '0' : '20' ) . '"></label></fieldset>';
            }
            echo '</div>';
        }
        echo '<p><button type="button" class="button" data-tfwc-preview>' . esc_html__( 'Preview current form values', 'tools-for-woocommerce' ) . '</button></p><div class="tfwc-guided-result" role="status" aria-live="polite"></div></section>';
    }
}
