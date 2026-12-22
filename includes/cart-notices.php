<?php
/** Optional, session-aware cart notices with a site-wide editor and independent rule evaluation. */
defined( 'ABSPATH' ) || exit;
final class DDW_TWC_Cart_Notices {
    private const API = 'tools-for-woocommerce/v1/cart-notices';
    private const PAGE = 'tfwc-cart-notices';
    private static ?array $snapshot = null;

    /** Register safe administration even when the commerce dependency is paused. @return void */
    public static function register(): void {
        add_action( 'admin_menu', array( self::class, 'menu' ) );
        add_action( 'rest_api_init', array( self::class, 'routes' ) );
    }

    /** Register frontend placement only after the supported WooCommerce runtime has booted. @return void */
    public static function runtime(): void {
        add_action( 'wp_enqueue_scripts', array( self::class, 'assets' ) );
        add_action( 'woocommerce_before_cart', static function (): void { echo wp_kses( self::container( 'cart' ), self::markup() ); } );
        add_action( 'woocommerce_before_checkout_form', static function (): void { echo wp_kses( self::container( 'checkout' ), self::markup() ); } );
        add_filter( 'render_block', array( self::class, 'block' ), 10, 2 );
        add_action( 'wc_ajax_tfwc_cart_notices', array( self::class, 'view' ) );
        add_shortcode( 'tfwc_cart_notices', array( self::class, 'shortcode' ) );
    }

    /** Preserve accessible generated progress attributes without allowing scripts. @return array */
    private static function markup(): array {
        $allowed = wp_kses_allowed_html( 'post' );
        foreach ( array( 'aria-valuemin', 'aria-valuemax', 'aria-valuenow' ) as $key ) { $allowed['div'][$key] = true; }
        return $allowed;
    }

    /** Read the module switch. @return bool */
    public static function enabled(): bool { return (bool) DDW_TWC_Settings::options()['cart_notices_enabled']; }

    /** Check editor rights without granting any new capabilities. @return bool */
    public static function allowed(): bool { return current_user_can( 'manage_options' ) || current_user_can( 'manage_woocommerce' ); }

    /** Create the workspace, also available privately for safe preparation while disabled. @return void */
    public static function menu(): void {
        $cap = current_user_can( 'manage_options' ) ? 'manage_options' : 'manage_woocommerce';
        $hook = add_submenu_page( self::enabled() ? 'woocommerce' : null, __( 'Cart notices', 'tools-for-woocommerce' ), __( 'Cart notices', 'tools-for-woocommerce' ), $cap, self::PAGE, array( self::class, 'page' ) );
        add_action( 'load-' . $hook, static function (): void { $GLOBALS['title'] = __( 'Cart notices', 'tools-for-woocommerce' ); add_action( 'admin_enqueue_scripts', array( self::class, 'editor_assets' ) ); } );
    }

    /** List notice types with localized names. @return array<string,string> */
    public static function types(): array {
        return array( 'always' => __( 'General information', 'tools-for-woocommerce' ), 'amount' => __( 'Cart amount', 'tools-for-woocommerce' ), 'products' => __( 'Products in cart', 'tools-for-woocommerce' ), 'categories' => __( 'Categories in cart', 'tools-for-woocommerce' ), 'deadline' => __( 'Daily deadline', 'tools-for-woocommerce' ), 'referrer' => __( 'Referring website', 'tools-for-woocommerce' ) );
    }

    /** Normalize bounded rule data for REST, import and runtime.
     * @param mixed $input Candidate list.
     * @return array Valid, unique rules only.
     */
    public static function clean( $input ): array {
        $out = array();
        foreach ( array_slice( is_array( $input ) ? $input : array(), 0, 100 ) as $r ) {
            if ( ! is_array( $r ) ) { continue; }
            $id = is_string( $r['id'] ?? null ) ? sanitize_key( $r['id'] ) : '';
            if ( ! preg_match( '/^[a-z0-9-]{1,64}$/D', $id ) || isset( $out[$id] ) ) { continue; }
            $rule = array( 'id' => $id, 'enabled' => in_array( $r['enabled'] ?? false, array( true, 1, '1' ), true ) );
            foreach ( array( 'name' => 100, 'button' => 80, 'group' => 60 ) as $key => $limit ) { $rule[$key] = is_string( $r[$key] ?? null ) ? wp_html_excerpt( sanitize_text_field( $r[$key] ), $limit, '' ) : ''; }
            $rule['message'] = is_string( $r['message'] ?? null ) ? wp_kses( substr( $r['message'], 0, 6000 ), array( 'strong' => array(), 'em' => array(), 'br' => array(), 'a' => array( 'href' => true, 'title' => true ) ) ) : '';
            $rule['progress'] = ! empty( $r['progress'] );
            $rule['goal'] = ( $r['goal'] ?? '' ) === 'shipping' ? 'shipping' : 'amount';
            $rule['reached'] = is_string( $r['reached'] ?? null ) ? wp_kses_post( substr( $r['reached'], 0, 1000 ) ) : '';
            $rule['url'] = is_string( $r['url'] ?? null ) ? esc_url_raw( $r['url'], array( 'https', 'http' ) ) : '';
            $rule['type'] = in_array( $r['type'] ?? '', array( 'always', 'amount', 'products', 'categories', 'deadline', 'referrer' ), true ) ? $r['type'] : 'always';
            if ( ! in_array( $r['type'] ?? '', array( 'always', 'amount', 'products', 'categories', 'deadline', 'referrer' ), true ) ) { $rule['enabled'] = false; }
            $rule['style'] = in_array( $r['style'] ?? '', array( 'info', 'offer', 'warning' ), true ) ? $r['style'] : 'info';
            $rule['places'] = array_values( array_intersect( array( 'cart', 'checkout', 'manual' ), is_array( $r['places'] ?? null ) ? array_filter( $r['places'], 'is_string' ) : array( 'cart' ) ) );
            foreach ( array( 'target', 'minimum', 'min_quantity', 'max_quantity', 'target_quantity' ) as $key ) { $v = $r[$key] ?? 0; $rule[$key] = is_scalar( $v ) && is_numeric( str_replace( ',', '.', (string) $v ) ) ? round( min( 1e9, max( 0, (float) str_replace( ',', '.', (string) $v ) ) ), 4 ) : 0; }
            $rule['priority'] = min( 1000, absint( $r['priority'] ?? 10 ) );
            foreach ( array( 'products', 'exclude_products', 'categories', 'exclude_categories' ) as $key ) { $rule[$key] = array_values( array_unique( array_filter( array_map( 'absint', array_filter( array_slice( is_array( $r[$key] ?? null ) ? $r[$key] : array(), 0, 100 ), 'is_scalar' ) ) ) ) ); }
            foreach ( array( 'start', 'end' ) as $key ) { $v = $r[$key] ?? ''; $rule[$key] = is_string( $v ) && preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D', $v ) && self::date( $v ) ? $v : ''; }
            $rule['time'] = is_string( $r['time'] ?? null ) && preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $r['time'] ) ? $r['time'] : '14:00';
            $rule['days'] = array_values( array_unique( array_filter( array_map( 'intval', array_filter( is_array( $r['days'] ?? null ) ? $r['days'] : array( 1, 2, 3, 4, 5 ), 'is_scalar' ) ), static fn( $v ) => $v >= 1 && $v <= 7 ) ) );
            $host = is_string( $r['host'] ?? null ) ? strtolower( trim( $r['host'] ) ) : '';
            $rule['host'] = preg_match( '/^(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,63}$/D', $host ) ? $host : '';
            foreach ( array( 'start', 'end' ) as $key ) { if ( ! empty( $r[$key] ) && ! $rule[$key] ) { $rule['enabled'] = false; } }
            if ( $rule['start'] && $rule['end'] && $rule['start'] >= $rule['end'] || 'amount' === $rule['type'] && $rule['goal'] !== 'shipping' && ! $rule['target'] || 'products' === $rule['type'] && ! $rule['products'] || 'categories' === $rule['type'] && ! $rule['categories'] || 'referrer' === $rule['type'] && ! $rule['host'] || 'deadline' === $rule['type'] && ( ! isset( $r['time'] ) || $r['time'] !== $rule['time'] ) ) { $rule['enabled'] = false; }
            $out[$id] = $rule;
        }
        return array_values( $out );
    }

    /** Parse an exact shop-local schedule, rejecting impossible dates.
     * @param string $value Local date/time.
     * @return DateTimeImmutable|null Valid instant.
     */
    private static function date( string $value ): ?DateTimeImmutable {
        if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D', $value ) ) { return null; }
        $date = DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', $value, wp_timezone() );
        return $date && $date->format( 'Y-m-d\TH:i' ) === $value ? $date : null;
    }

    /** Build the basket snapshot once per evaluation; no customer identity is exposed.
     * @return array Amount after discounts, tax according to cart display, quantities and taxonomy IDs.
     */
    public static function context(): array {
        $cart = function_exists( 'WC' ) ? WC()->cart : null;
        $c = array( 'amount' => 0.0, 'quantity' => 0.0, 'shipping_goal' => class_exists( 'DDW_TWC_Shipping_Goal' ) ? DDW_TWC_Shipping_Goal::current() : array(), 'lines' => array(), 'now' => current_datetime()->getTimestamp(), 'referrer' => '' );
        $ref = wp_get_raw_referer(); $c['referrer'] = is_string( $ref ) ? strtolower( (string) wp_parse_url( $ref, PHP_URL_HOST ) ) : '';
        if ( isset( $_GET['referrer'] ) && is_string( $_GET['referrer'] ) ) { $host = strtolower( sanitize_text_field( wp_unslash( $_GET['referrer'] ) ) ); if ( preg_match( '/^[a-z0-9.-]{1,253}$/D', $host ) ) { $c['referrer'] = $host; } }
        if ( ! $cart ) { return $c; }
        $c['amount'] = (float) $cart->get_cart_contents_total() + ( $cart->display_prices_including_tax() ? (float) $cart->get_cart_contents_tax() : 0 );
        foreach ( $cart->get_cart() as $line ) {
            $product = $line['data']; if ( ! $product instanceof WC_Product ) { continue; }
            $cats = wc_get_product_term_ids( $product->get_parent_id() ?: $product->get_id(), 'product_cat' );
            foreach ( $cats as $cat ) { $cats = array_merge( $cats, get_ancestors( $cat, 'product_cat', 'taxonomy' ) ); }
            $category_names = array(); foreach ( array_unique( $cats ) as $cat ) { $term = get_term( $cat, 'product_cat' ); if ( $term && ! is_wp_error( $term ) ) { $category_names[] = $term->name; } }
            $c['lines'][] = array( 'category_names' => $category_names, 'ids' => array_filter( array( $product->get_id(), $product->get_parent_id() ) ), 'name' => $product->get_name(), 'quantity' => (float) $line['quantity'], 'categories' => array_unique( $cats ) );
            $c['quantity'] += (float) $line['quantity'];
        }
        return $c;
    }

    /** Evaluate an AND-combined rule without changing cart, session or order data.
     * @param array $r Normalized rule.
     * @param array $c Basket snapshot.
     * @return array Match flag and safe substitution values.
     */
    public static function evaluate( array $r, array $c ): array {
        $shipping = $r['type'] === 'amount' && ( $r['goal'] ?? '' ) === 'shipping';
        $goal = $c['shipping_goal'] ?? array( 'state' => 'unknown', 'target' => 0, 'amount' => 0 );
        if ( $shipping ) { $r['target'] = $goal['target']; $c['amount'] = $goal['amount']; }
        $reached = $r['type'] === 'amount' && $r['target'] > 0 && $c['amount'] >= $r['target'];
        $now = $c['now']; $names = array(); $category_names = array(); $quantity = 0.0; $excluded = false;
        foreach ( $c['lines'] as $line ) {
            if ( array_intersect( $line['ids'], $r['exclude_products'] ) || array_intersect( $line['categories'], $r['exclude_categories'] ) ) { $excluded = true; }
            $match = match ( $r['type'] ) { 'products' => (bool) array_intersect( $line['ids'], $r['products'] ), 'categories' => (bool) array_intersect( $line['categories'], $r['categories'] ), default => true };
            if ( $match ) { $names[] = $line['name']; $category_names = array_merge( $category_names, $line['category_names'] ?? array() ); $quantity += $line['quantity']; }
        }
        $deadline = ( new DateTimeImmutable( '@' . $now ) )->setTimezone( wp_timezone() )->setTime( (int) substr( $r['time'], 0, 2 ), (int) substr( $r['time'], 3, 2 ) );
        $left = max( 0, (int) ceil( ( $deadline->getTimestamp() - $now ) / 60 ) );
        $checks = array(
            array( 'label' => __( 'Notice enabled', 'tools-for-woocommerce' ), 'met' => (bool) $r['enabled'] ),
            array( 'label' => __( 'No excluded product or category in cart', 'tools-for-woocommerce' ), 'met' => ! $excluded ),
            array( 'label' => __( 'Cart has items', 'tools-for-woocommerce' ), 'met' => $c['quantity'] > 0 ),
            array( 'label' => __( 'Message contains text', 'tools-for-woocommerce' ), 'met' => '' !== trim( wp_strip_all_tags( $r['message'] ) ) ),
            array( 'label' => __( 'Within scheduled period', 'tools-for-woocommerce' ), 'met' => ( ! $r['start'] || $now >= self::date( $r['start'] )->getTimestamp() ) && ( ! $r['end'] || $now < self::date( $r['end'] )->getTimestamp() ) ),
            array( 'label' => __( 'Minimum cart value reached', 'tools-for-woocommerce' ), 'met' => $c['amount'] >= $r['minimum'] ),
            array( 'label' => __( 'Matching quantity within limits', 'tools-for-woocommerce' ), 'met' => $quantity >= $r['min_quantity'] && ( ! $r['max_quantity'] || $quantity <= $r['max_quantity'] ) ),
            array( 'label' => __( 'Selected trigger matches', 'tools-for-woocommerce' ), 'met' => match ( $r['type'] ) {
                'amount' => $shipping || $r['target'] > 0 && ( $c['amount'] < $r['target'] || ! empty( $r['reached'] ) ),
                'products', 'categories' => $quantity > 0,
                'deadline' => $left > 0 && in_array( (int) $deadline->format( 'N' ), $r['days'], true ),
                'referrer' => $r['host'] !== '' && $c['referrer'] === $r['host'],
                default => true,
            } ),
        );
        $active = ! in_array( false, array_column( $checks, 'met' ), true );
        /* translators: %d: Minutes remaining until the daily deadline. */
        return array( 'matches' => $active, 'checks' => $checks, 'values' => array( '_progress' => ! empty( $r['progress'] ) && ( $r['target'] > 0 || $shipping && $goal['state'] === 'available' ) && ( ! $shipping || $goal['state'] !== 'unknown' ) ? ( $shipping && $goal['state'] === 'available' ? 100 : min( 100, max( 0, $c['amount'] / $r['target'] * 100 ) ) ) : '', '_reached' => $reached ? '1' : '', '_shipping' => $shipping ? $goal['state'] : '', '{remaining_amount}' => function_exists( 'wc_price' ) ? wc_price( max( 0, $r['target'] - $c['amount'] ) ) : '', '{target_amount}' => function_exists( 'wc_price' ) ? wc_price( $r['target'] ) : '', '{categories}' => esc_html( implode( ', ', array_unique( $category_names ) ) ), '{cart_total}' => function_exists( 'wc_price' ) ? wc_price( $c['amount'] ) : '', '{quantity}' => esc_html( (string) $quantity ), '{remaining_quantity}' => esc_html( (string) max( 0, $r['target_quantity'] - $quantity ) ), '{products}' => esc_html( implode( ', ', array_unique( $names ) ) ), '{time_left}' => esc_html( sprintf( __( '%d minutes', 'tools-for-woocommerce' ), $left ) ) ) );
    }

    /** Render one sanitized notice.
     * @param array $r Rule.
     * @param array $values Safe dynamic substitutions.
     * @return string Safe markup.
     */
    private static function notice( array $r, array $values ): string {
        $text = strtr( ( $values['_reached'] ?? '' ) && ! empty( $r['reached'] ) ? $r['reached'] : $r['message'], $values );
        if ( ! empty( $values['_shipping'] ) ) {
            $text = match ( $values['_shipping'] ) {
                'available' => esc_html__( 'Free shipping is available for this delivery address. Select it at checkout.', 'tools-for-woocommerce' ),
                /* translators: %s: Remaining merchandise amount. */
                'pending' => sprintf( esc_html__( 'With unchanged delivery conditions, %s remains to the free-shipping threshold.', 'tools-for-woocommerce' ), $values['{remaining_amount}'] ),
                default => esc_html__( 'Shipping depends on the delivery address and available methods.', 'tools-for-woocommerce' ),
            };
        }
        $percent = $values['_progress'] ?? '';
        $progress = $percent !== '' ? '<div class="tfwc-notice-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . esc_attr( (string) round( $percent ) ) . '" aria-label="' . esc_attr__( 'Progress towards the target', 'tools-for-woocommerce' ) . '"><span style="width:' . esc_attr( (string) $percent ) . '%"></span></div>' : '';
        $button = $r['button'] && $r['url'] ? '<a class="tfwc-notice-button" href="' . esc_url( $r['url'] ) . '">' . esc_html( $r['button'] ) . '</a>' : '';
        return '<div class="tfwc-cart-notice is-' . esc_attr( $r['style'] ) . '"><div>' . wp_kses_post( $text ) . $progress . '</div>' . $button . '</div>';
    }

    /** Produce at most three matching notices, resolving exclusive groups by priority.
     * @param string $place Cart, checkout or manual.
     * @param string $id Optional single rule ID.
     * @return string Safe notice markup.
     */
    public static function html( string $place, string $id = '' ): string {
        if ( ! self::enabled() ) { return ''; }
        $rules = self::clean( DDW_TWC_Settings::options()['cart_notices'] ); usort( $rules, static fn( $a, $b ) => $a['priority'] <=> $b['priority'] );
        $c = self::$snapshot ?? self::context(); $html = ''; $groups = array(); $count = 0;
        foreach ( $rules as $r ) {
            if ( $id && $r['id'] !== $id || ! in_array( $place, $r['places'], true ) || $r['group'] && isset( $groups[$r['group']] ) ) { continue; }
            $test = self::evaluate( $r, $c ); if ( ! $test['matches'] ) { continue; }
            $html .= self::notice( $r, $test['values'] ); $groups[$r['group']] = true; if ( ++$count === 3 ) { break; }
        }
        return $html;
    }

    /** Render a dynamic placement wrapper.
     * @param string $place Placement key.
     * @param string $id Optional rule ID.
     * @return string Markup, or empty when disabled.
     */
    private static function container( string $place, string $id = '' ): string {
        if ( ! self::enabled() ) { return ''; }
        self::assets( true );
        return '<div class="tfwc-cart-notices" data-place="' . esc_attr( $place ) . '" data-notice="' . esc_attr( $id ) . '" aria-live="polite" aria-atomic="true">' . ( 'manual' === $place ? '' : self::html( $place, $id ) ) . '</div>'; 
    }

    /** Insert one wrapper for full Cart/Checkout blocks, never individual inner blocks.
     * @param string $content Block HTML.
     * @param array $block Parsed block.
     * @return string Decorated HTML.
     */
    public static function block( string $content, array $block ): string {
        $place = array( 'woocommerce/cart' => 'cart', 'woocommerce/checkout' => 'checkout' )[$block['blockName'] ?? ''] ?? '';
        return $place ? self::container( $place ) . $content : $content;
    }

    /** Render manual placement with a stable optional ID.
     * @param array|string $atts Shortcode attributes.
     * @return string Placement markup.
     */
    public static function shortcode( $atts ): string { $a = shortcode_atts( array( 'id' => '' ), $atts ); return self::container( 'manual', sanitize_key( $a['id'] ) ); }

    /** Load tiny local assets only for active placements.
     * @param bool $force Whether called by an actual placement.
     * @return void
     */
    public static function assets( $force = false ): void {
        if ( ! self::enabled() || is_admin() || true !== $force && ! is_cart() && ! is_checkout() ) { return; }
        wp_enqueue_style( 'tfwc-cart-notices', plugins_url( 'assets/cart-notices.css', DDW_TWC_FILE ), array(), DDW_TWC_VERSION . '.' . filemtime( dirname( DDW_TWC_FILE ) . '/assets/cart-notices.css' ) );
        wp_enqueue_script( 'tfwc-cart-notices-view', plugins_url( 'assets/cart-notices-view.js', DDW_TWC_FILE ), array( 'jquery', 'wp-data' ), DDW_TWC_VERSION . '.' . filemtime( dirname( DDW_TWC_FILE ) . '/assets/cart-notices-view.js' ), true );
        wp_localize_script( 'tfwc-cart-notices-view', 'tfwcCartNoticesView', array( 'url' => WC_AJAX::get_endpoint( 'tfwc_cart_notices' ) ) );
    }

    /** Re-evaluate the current WooCommerce session via its native uncached AJAX channel; read-only. @return void */
    public static function view(): void {
        nocache_headers(); self::$snapshot = self::context(); $items = array();
        $ids = isset( $_GET['ids'] ) && is_string( $_GET['ids'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_GET['ids'] ) ) ) : array();
        foreach ( array_slice( array_unique( $ids ), 0, 10 ) as $id ) { $id = sanitize_key( $id ); if ( $id ) { $items[$id] = self::html( 'manual', $id ); } }
        wp_send_json_success( array( 'cart' => self::html( 'cart' ), 'checkout' => self::html( 'checkout' ), 'manual' => self::html( 'manual' ), 'items' => $items ) );
    }

    /** Expose admin-only configuration, simulation and name-based selectors. @return void */
    public static function routes(): void {
        $permission = array( self::class, 'allowed' );
        register_rest_route( 'tools-for-woocommerce/v1', '/cart-notices', array( array( 'methods' => 'GET', 'callback' => array( self::class, 'read' ), 'permission_callback' => $permission ), array( 'methods' => 'POST', 'callback' => array( self::class, 'save' ), 'permission_callback' => $permission, 'args' => array(
            'enabled' => array( 'type' => 'boolean', 'required' => true ),
            'revision' => array( 'type' => 'string', 'required' => true, 'pattern' => '^[a-f0-9]{64}$' ),
            'notices' => array( 'type' => 'array', 'required' => true, 'maxItems' => 100, 'items' => array( 'type' => 'object', 'properties' => array(
                'id' => array( 'type' => 'string', 'pattern' => '^[a-z0-9-]{1,64}$' ),
                'enabled' => array( 'type' => 'boolean' ),
                'type' => array( 'type' => 'string', 'enum' => array_keys( self::types() ) ),
            ) ) ),
        ) ) ) );
        register_rest_route( self::API, '/preview', array( 'methods' => 'POST', 'callback' => array( self::class, 'preview' ), 'permission_callback' => $permission, 'args' => array(
            'notice' => array( 'type' => 'object', 'properties' => array(), 'required' => true ),
            'amount' => array( 'type' => 'number', 'minimum' => 0, 'maximum' => 1e9, 'default' => 50 ),
            'quantity' => array( 'type' => 'number', 'minimum' => 0, 'maximum' => 1e6, 'default' => 1 ),
        ) ) );
        register_rest_route( self::API, '/choices', array( 'methods' => 'GET', 'callback' => array( self::class, 'choices' ), 'permission_callback' => $permission, 'args' => array( 'kind' => array( 'type' => 'string', 'enum' => array( 'products', 'categories' ), 'default' => 'products' ), 'search' => array( 'type' => 'string', 'maxLength' => 100, 'default' => '' ) ) ) );
    }

    /** Read owned configuration and a concurrency token. @return array */
    public static function read(): array {
        $o = DDW_TWC_Settings::options(); $rules = self::clean( $o['cart_notices'] ); $labels = array();
        foreach ( $rules as $r ) {
            foreach ( array( 'products', 'exclude_products', 'categories', 'exclude_categories' ) as $key ) {
                foreach ( $r[$key] as $id ) {
                    if ( isset( $labels[$key . $id] ) ) { continue; }
                    $term = str_contains( $key, 'categories' ) ? get_term( $id, 'product_cat' ) : null;
                    $labels[$key . $id] = $term && ! is_wp_error( $term ) ? $term->name : ( str_contains( $key, 'products' ) ? get_the_title( $id ) : '#' . $id );
                }
            }
        }
        return array( 'now' => current_datetime()->format( 'Y-m-d\TH:i' ), 'enabled' => $o['cart_notices_enabled'], 'notices' => $rules, 'labels' => $labels, 'revision' => hash( 'sha256', serialize( array( $o['cart_notices_enabled'], $o['cart_notices'] ) ) ) );
    }

    /** Save only owned keys under the existing write lock.
     * @param WP_REST_Request $request Cookie-authenticated request (WordPress validates its REST nonce).
     * @return array|WP_Error Updated state or validation error.
     */
    public static function save( WP_REST_Request $request ): array|WP_Error {
        if ( strlen( (string) $request->get_body() ) > 1048576 || ! is_array( $request['notices'] ) || count( $request['notices'] ) > 100 || ! is_bool( $request['enabled'] ) ) { return new WP_Error( 'tfwc_notices_input', __( 'Invalid notice configuration.', 'tools-for-woocommerce' ), array( 'status' => 400 ) ); }
        return DDW_TWC_Write_Lock::run( static function () use ( $request ) {
            if ( ! is_string( $request['revision'] ) || ! hash_equals( self::read()['revision'], $request['revision'] ) ) { return new WP_Error( 'tfwc_notices_stale', __( 'Notices changed elsewhere. Reload before saving.', 'tools-for-woocommerce' ), array( 'status' => 409 ) ); }
            $rules = self::clean( $request['notices'] );
            if ( count( $rules ) !== count( $request['notices'] ) ) { return new WP_Error( 'tfwc_notices_input', __( 'Invalid notice configuration.', 'tools-for-woocommerce' ), array( 'status' => 400 ) ); }
            foreach ( $request['notices'] as $candidate ) {
                if ( ! is_array( $candidate ) || ! in_array( $candidate['type'] ?? '', array_keys( self::types() ), true ) ) { return new WP_Error( 'tfwc_notices_input', __( 'Invalid notice configuration.', 'tools-for-woocommerce' ), array( 'status' => 400 ) ); }
                foreach ( array( 'start', 'end' ) as $key ) { if ( ! empty( $candidate[$key] ) && ( ! is_string( $candidate[$key] ) || ! self::date( $candidate[$key] ) ) ) { return new WP_Error( 'tfwc_notices_input', __( 'Check the schedule dates.', 'tools-for-woocommerce' ), array( 'status' => 400 ) ); } }
            }
            foreach ( $rules as $r ) {
                if ( ! $r['places'] || ! $r['name'] || ! trim( wp_strip_all_tags( $r['message'] ) ) || $r['start'] && $r['end'] && $r['start'] >= $r['end'] || 'amount' === $r['type'] && $r['goal'] !== 'shipping' && $r['target'] <= 0 || 'products' === $r['type'] && ! $r['products'] || 'categories' === $r['type'] && ! $r['categories'] || 'referrer' === $r['type'] && ! $r['host'] ) { return new WP_Error( 'tfwc_notices_input', __( 'Check the notice name, message and conditions.', 'tools-for-woocommerce' ), array( 'status' => 400 ) ); }
            }
            $o = DDW_TWC_Settings::options(); $o['cart_notices_enabled'] = $request['enabled']; $o['cart_notices'] = $rules; update_option( DDW_TWC_Settings::OPTION, $o );
            $saved = self::read();
            if ( $saved['enabled'] !== $request['enabled'] || $saved['notices'] !== $rules ) { return new WP_Error( 'tfwc_notices_save', __( 'Notices could not be saved. Try again.', 'tools-for-woocommerce' ), array( 'status' => 500 ) ); }
            return $saved;
        } );
    }

    /** Simulate a rule without touching a real cart.
     * @param WP_REST_Request $request Rule and sample amount/quantity.
     * @return array|WP_Error Rendered result.
     */
    public static function preview( WP_REST_Request $request ): array|WP_Error {
        if ( strlen( (string) $request->get_body() ) > 1048576 ) { return new WP_Error( 'tfwc_notices_input', __( 'Invalid notice configuration.', 'tools-for-woocommerce' ), array( 'status' => 400 ) ); }
        $rules = self::clean( array( $request['notice'] ) ); if ( ! $rules || ! function_exists( 'wc_price' ) ) { return new WP_Error( 'tfwc_notices_preview', __( 'WooCommerce is required for the preview.', 'tools-for-woocommerce' ), array( 'status' => 400 ) ); }
        $r = $rules[0]; $r['enabled'] = true;
        $quantity = min( 1e6, max( 0, (float) ( is_scalar( $request['quantity'] ) ? $request['quantity'] : 1 ) ) );
        $c = array( 'amount' => min( 1e9, max( 0, (float) ( is_scalar( $request['amount'] ) ? $request['amount'] : 0 ) ) ), 'quantity' => $quantity, 'now' => current_datetime()->getTimestamp(), 'referrer' => $r['host'], 'lines' => array( array( 'ids' => $r['products'], 'categories' => $r['categories'], 'name' => __( 'Sample product', 'tools-for-woocommerce' ), 'quantity' => $quantity ) ) );
        $test = self::evaluate( $r, $c ); return array( 'matches' => $test['matches'], 'checks' => $test['checks'], 'shipping' => ( $r['goal'] ?? '' ) === 'shipping' ? __( 'Shipping is not confirmed by a sample. A real cart needs a known address, one native package and an unambiguous available free-shipping rate.', 'tools-for-woocommerce' ) : '', 'html' => self::notice( $r, $test['values'] ) );
    }

    /** Find published products or categories by name.
     * @param WP_REST_Request $request Selector query.
     * @return array Choices.
     */
    public static function choices( WP_REST_Request $request ): array {
        $q = is_string( $request['search'] ) ? sanitize_text_field( substr( $request['search'], 0, 100 ) ) : '';
        if ( 'categories' === $request['kind'] ) { $terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'name__like' => $q, 'number' => 20 ) ); return is_wp_error( $terms ) ? array() : array_map( static fn( $t ) => array( 'id' => $t->term_id, 'label' => $t->name ), $terms ); }
        return array_map( static fn( $p ) => array( 'id' => $p->ID, 'label' => $p->post_title ), get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 's' => $q, 'numberposts' => 20 ) ) );
    }

    /** Render the shared site workspace. @return void */
    public static function page(): void {
        if ( ! self::allowed() ) { return; }
        echo '<div class="wrap ddw-twc-root tfwc-notices-root">'; DDW_TWC_Settings::header( __( 'Cart notices', 'tools-for-woocommerce' ) );
        echo '<p><a class="button" href="' . esc_url( add_query_arg( 'tab', 'modules', DDW_TWC_Settings::url() ) ) . '">← ' . esc_html__( 'Back to modules', 'tools-for-woocommerce' ) . '</a></p><div id="tfwc-notices-editor"></div>';
        if ( ! defined( 'WC_VERSION' ) || version_compare( WC_VERSION, '11.1.2', '<' ) ) { echo '<p class="notice notice-warning">' . esc_html__( 'WooCommerce 11.1.2 or newer is required for shop output. Notice settings remain available.', 'tools-for-woocommerce' ) . '</p>'; }
        DDW_TWC_Settings::footer(); echo '</div>';
    }

    /** Load editor-only scripts with core REST nonce middleware. @return void */
    public static function editor_assets(): void {
        DDW_TWC_Settings::chrome_assets();
        wp_enqueue_style( 'tfwc-cart-notices', plugins_url( 'assets/cart-notices.css', DDW_TWC_FILE ), array(), DDW_TWC_VERSION . '.' . filemtime( dirname( DDW_TWC_FILE ) . '/assets/cart-notices.css' ) );
        wp_enqueue_script( 'tfwc-cart-notices-editor', plugins_url( 'assets/cart-notices-editor.js', DDW_TWC_FILE ), array( 'wp-api-fetch' ), DDW_TWC_VERSION . '.' . filemtime( dirname( DDW_TWC_FILE ) . '/assets/cart-notices-editor.js' ), true );
        wp_localize_script( 'tfwc-cart-notices-editor', 'tfwcNoticesEditor', array( 'path' => '/' . self::API, 'types' => self::types(), 'german' => str_starts_with( determine_locale(), 'de' ), 'timezone' => wp_timezone_string() ) );
    }
}
