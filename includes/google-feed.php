<?php
/** A single-currency, physical-product Google XML source with explicit publication. */
defined( 'ABSPATH' ) || exit;

/** Validate native products, cache complete XML, and expose only a current approved feed. */
final class DDW_TWC_Google_Feed {
    private const PAGE = 'tfwc-google-feed';
    private const CRON = 'ddw_twc_google_feed_refresh';
    private const CACHE = 'ddw_twc_google_feed_cache';
    private const STATE = 'ddw_twc_google_feed_state';
    private const REVISION = 'ddw_twc_google_feed_revision';

    /** Conservative site-local defaults; installing/importing never publishes products.
     * @return array Feed configuration without credentials.
     */
    public static function defaults(): array {
        return array( 'enabled' => false, 'profile' => 'books', 'language' => 'de', 'category' => '784', 'category_map' => array(), 'include_categories' => array(), 'exclude_categories' => array(), 'exclude_products' => array(), 'gtin_source' => 'native', 'gtin_key' => '', 'brand_source' => 'none', 'brand_key' => '', 'brand_default' => '', 'mpn_source' => 'none', 'mpn_key' => '', 'condition' => 'new', 'description' => 'full' );
    }

    /** Normalize only explicit product field mappings and bounded filters.
     * @param mixed $raw Submitted portable configuration.
     * @return array Safe configuration; mapping keys cannot address options or users.
     */
    public static function clean( $raw ): array {
        $raw = is_array( $raw ) ? $raw : array(); $out = self::defaults();
        foreach ( $out as $key => $default ) {
            $v = $raw[$key] ?? $default;
            if ( $key === 'enabled' ) { $out[$key] = in_array( $v, array( true, 1, '1' ), true ); }
            elseif ( in_array( $key, array( 'include_categories', 'exclude_categories', 'exclude_products' ), true ) ) {
                $ids = is_string( $v ) ? preg_split( '/[\s,]+/', substr( $v, 0, 5000 ), -1, PREG_SPLIT_NO_EMPTY ) : ( is_array( $v ) ? array_filter( array_slice( $v, 0, 500 ), 'is_scalar' ) : array() );
                $out[$key] = array_values( array_unique( array_filter( array_map( 'absint', array_slice( $ids, 0, 500 ) ) ) ) );
            } elseif ( $key === 'category_map' ) {
                if ( is_string( $v ) ) { $pairs = array(); foreach ( explode( "\n", substr( $v, 0, 12000 ) ) as $line ) { $parts = explode( '=', $line, 2 ); if ( count( $parts ) === 2 ) { $pairs[trim( $parts[0] )] = trim( $parts[1] ); } } $v = $pairs; }
                foreach ( array_slice( is_array( $v ) ? $v : array(), 0, 200, true ) as $id => $category ) { if ( ctype_digit( (string) $id ) && (int) $id > 0 && is_string( $category ) && trim( $category ) !== '' ) { $out[$key][(int) $id] = mb_substr( sanitize_text_field( $category ), 0, 300 ); } }
            } elseif ( str_ends_with( $key, '_source' ) ) { $allowed = $key === 'gtin_source' ? array( 'native', 'meta', 'attribute' ) : array( 'none', 'meta', 'attribute', 'brand' ); $out[$key] = in_array( $v, $allowed, true ) ? $v : $default; }
            elseif ( str_ends_with( $key, '_key' ) ) { $out[$key] = is_string( $v ) && preg_match( '/^[a-zA-Z0-9_\-]{0,80}$/D', $v ) ? $v : ''; }
            elseif ( $key === 'profile' ) { $out[$key] = $v === 'general' ? 'general' : 'books'; }
            elseif ( $key === 'condition' ) { $out[$key] = in_array( $v, array( 'new', 'used', 'refurbished' ), true ) ? $v : 'new'; }
            elseif ( $key === 'description' ) { $out[$key] = $v === 'short' ? 'short' : 'full'; }
            elseif ( $key === 'language' ) { $out[$key] = $v === 'en' ? 'en' : 'de'; }
            else { $out[$key] = is_string( $v ) ? mb_substr( sanitize_text_field( $v ), 0, 300 ) : $default; }
        }
        return $out;
    }

    /** Register callbacks without requiring active WooCommerce during plugin activation.
     * @return void
     */
    public static function register(): void {
        add_action( 'admin_menu', array( self::class, 'menu' ), 36 );
        add_action( 'admin_post_ddw_twc_google_feed', array( self::class, 'action' ) );
        add_action( 'admin_post_ddw_twc_google_feed_preview', array( self::class, 'preview' ) );
        add_action( 'template_redirect', array( self::class, 'serve' ), -100 );
        add_action( 'init', array( self::class, 'schedule' ), 40 );
        add_action( self::CRON, array( self::class, 'cron' ) );
        foreach ( array( 'woocommerce_new_product', 'woocommerce_update_product', 'woocommerce_new_product_variation', 'woocommerce_update_product_variation', 'woocommerce_product_set_stock', 'woocommerce_variation_set_stock', 'woocommerce_product_set_stock_status', 'woocommerce_variation_set_stock_status', 'delete_post', 'set_object_terms', 'edit_attachment', 'delete_attachment' ) as $hook ) { add_action( $hook, array( self::class, 'product_changed' ), 20, 1 ); }
        add_action( 'updated_option', array( self::class, 'changed_option' ), 10, 3 );
        foreach ( array( 'woocommerce_tax_rate_added', 'woocommerce_tax_rate_updated', 'woocommerce_tax_rate_deleted', 'edited_term' ) as $hook ) { add_action( $hook, array( self::class, 'invalidate' ), 20, 0 ); }
        foreach ( array( 'updated_post_meta', 'added_post_meta', 'deleted_post_meta' ) as $hook ) { add_action( $hook, static function ( $meta_id, $post_id ): void { self::product_changed( $post_id ); }, 20, 2 ); }
        add_action( 'transition_post_status', static function ( $new, $old, $post ): void { if ( in_array( $post->post_type, array( 'product', 'product_variation' ), true ) && $new !== $old ) { self::invalidate(); } }, 20, 3 );
    }

    /** Check actual runtime dependencies and conflict state, including anonymous cron/feed requests.
     * @return bool
     */
    public static function runtime(): bool {
        return defined( 'WC_VERSION' ) && version_compare( WC_VERSION, '11.1.2', '>=' ) && function_exists( 'wc_get_product' ) && ! class_exists( 'Deckerweb_Purify_WooCommerce_V1', false ) && ! class_exists( 'DDW_Purify_WooCommerce', false );
    }

    /** Restrict publication/configuration to administrators with shop access.
     * @return bool
     */
    public static function allowed(): bool { return current_user_can( 'manage_options' ); }

    /** Return the one website-local public source URL.
     * @return string Stable URL, no personal data or credentials.
     */
    public static function feed_url(): string { return add_query_arg( 'tfwc_google_feed', '1', home_url( '/' ) ); }

    /** Read this website's normalized configuration.
     * @return array
     */
    public static function config(): array { return DDW_TWC_Settings::options()['google_feed']; }

    /** Fingerprint all output dependencies, excluding the publication switch.
     * @param array $config Normalized configuration.
     * @return string Current site/store/config fingerprint.
     */
    public static function fingerprint( array $config ): string {
        unset( $config['enabled'] );
        return hash( 'sha256', serialize( array( $config, home_url(), get_option( 'blogname' ), get_option( 'woocommerce_currency' ), get_option( 'woocommerce_default_country' ), get_option( 'woocommerce_prices_include_tax' ), get_option( 'woocommerce_calc_taxes' ), get_option( 'ddw_twc_settings' )['catalog_enabled'] ?? false, get_option( 'ddw_twc_settings' )['operation_mode'] ?? 'standard', get_option( self::REVISION, '' ) ) ) );
    }

    /** Mark product/tax/store changes; only enabled feeds schedule work.
     * @return void
     */
    public static function invalidate(): void {
        if ( ! self::config()['enabled'] && ! get_option( self::STATE, false ) && ! get_option( self::CACHE, false ) ) { return; }
        update_option( self::REVISION, wp_generate_uuid4(), false );
        if ( self::config()['enabled'] ) { $next = wp_next_scheduled( self::CRON ); if ( ! $next || $next > time() + 60 ) { wp_clear_scheduled_hook( self::CRON ); wp_schedule_single_event( time() + 30, self::CRON ); } }
    }

    /** Invalidate only product or attachment changes, not unrelated posts or menus.
     * @param int|WC_Product $object Native changed ID or stock object.
     * @return void
     */
    public static function product_changed( $object ): void {
        $id = is_object( $object ) && is_callable( array( $object, 'get_id' ) ) ? $object->get_id() : ( is_scalar( $object ) ? absint( $object ) : 0 );
        if ( in_array( get_post_type( $id ), array( 'product', 'product_variation', 'attachment' ), true ) ) { self::invalidate(); }
    }

    /** Invalidate only output-relevant option changes, not unrelated settings saves.
     * @param string $name Updated option.
     * @param mixed $old Previous value.
     * @param mixed $new New value.
     * @return void
     */
    public static function changed_option( string $name, $old, $new ): void {
        if ( $name === DDW_TWC_Settings::OPTION ) {
            $old_config = self::clean( is_array( $old ) ? ( $old['google_feed'] ?? array() ) : array() );
            $new_config = self::clean( is_array( $new ) ? ( $new['google_feed'] ?? array() ) : array() );
            unset( $old_config['enabled'], $new_config['enabled'] );
            if ( $old_config !== $new_config || ( $old['catalog_enabled'] ?? false ) !== ( $new['catalog_enabled'] ?? false ) || ( $old['operation_mode'] ?? 'standard' ) !== ( $new['operation_mode'] ?? 'standard' ) ) { self::invalidate(); }
        } elseif ( in_array( $name, array( 'woocommerce_currency', 'woocommerce_default_country', 'woocommerce_prices_include_tax', 'woocommerce_calc_taxes', 'blogname', 'home', 'siteurl' ), true ) ) { self::invalidate(); }
    }

    /** Ensure an enabled source refreshes at least hourly using native WP-Cron.
     * @return void
     */
    public static function schedule(): void {
        if ( ! self::runtime() || ! self::config()['enabled'] ) { wp_clear_scheduled_hook( self::CRON ); return; }
        if ( ! wp_next_scheduled( self::CRON ) ) { wp_schedule_single_event( time() + HOUR_IN_SECONDS, self::CRON ); }
    }

    /** Rebuild only from the registered background event.
     * @return void
     */
    public static function cron(): void { if ( doing_action( self::CRON ) && self::runtime() && self::config()['enabled'] ) { self::build(); self::schedule(); } }

    /** Validate a GTIN checksum and the stricter ISBN-13 form for books, without inventing identifiers.
     * @param string $value Existing product identifier, allowing formatting spaces/hyphens.
     * @param bool $book Whether ISBN-13 is mandatory.
     * @return string Valid normalized identifier, otherwise empty.
     */
    public static function gtin( string $value, bool $book = false ): string {
        $value = preg_replace( '/[\s-]+/u', '', $value );
        if ( ! preg_match( '/^(?:[0-9]{8}|[0-9]{12,14})$/D', $value ) || $book && ( strlen( $value ) !== 13 || ! preg_match( '/^97[89]/', $value ) ) ) { return ''; }
        if ( preg_match( '/^(?:02|04|05|2|98|99)/', $value ) || preg_match( '/^0+$/', $value ) ) { return ''; }
        $sum = 0; $weight = 3;
        for ( $i = strlen( $value ) - 2; $i >= 0; $i-- ) { $sum += (int) $value[$i] * $weight; $weight = $weight === 3 ? 1 : 3; }
        return ( 10 - $sum % 10 ) % 10 === (int) substr( $value, -1 ) ? $value : '';
    }

    /** Read an explicitly selected product field; native GTIN never inherits a parent's ISBN.
     * @param WC_Product $product Current simple product or variant.
     * @param array $config Mapping configuration.
     * @param string $field gtin, brand or mpn.
     * @return string Product value, never arbitrary options/user metadata.
     */
    private static function mapped( $product, array $config, string $field ): string {
        $source = $config[$field . '_source']; $key = $config[$field . '_key']; $value = '';
        if ( $source === 'native' ) { $value = $product->get_global_unique_id( 'edit' ); }
        elseif ( $source === 'meta' && $key ) { $value = $product->get_meta( $key, true, 'edit' ); }
        elseif ( $source === 'attribute' && $key ) { $value = $product->get_attribute( $key ); }
        elseif ( $source === 'brand' && taxonomy_exists( 'product_brand' ) ) { $names = wp_get_post_terms( $product->get_parent_id() ?: $product->get_id(), 'product_brand', array( 'fields' => 'names' ) ); $value = ! is_wp_error( $names ) ? implode( ', ', $names ) : ''; }
        return is_scalar( $value ) ? trim( (string) $value ) : '';
    }

    /** Produce one validated row using public product data and base-store prices.
     * @param WC_Product $product Native product.
     * @param array $config Normalized mapping/filter configuration.
     * @return array Row, blocking reasons and nonblocking warnings.
     */
    public static function product( $product, array $config ): array {
        $errors = array(); $warnings = array(); $row = array(); $parent = $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : null;
        if ( $product->is_type( 'variation' ) && ! $parent || ! $product->is_type( array( 'simple', 'variation' ) ) || $product->get_status( 'edit' ) !== 'publish' || $parent && $parent->get_status( 'edit' ) !== 'publish' || post_password_required( $product->get_id() ) || get_post_field( 'post_password', $product->get_id() ) || $parent && get_post_field( 'post_password', $parent->get_id() ) || ( $parent ?: $product )->get_catalog_visibility( 'edit' ) === 'hidden' || $product->is_virtual() || $product->is_downloadable() ) { return array( 'skip' => true ); }
        $id = $parent ? $parent->get_id() : $product->get_id(); $terms = wc_get_product_term_ids( $id, 'product_cat' ); $all = $terms;
        foreach ( $terms as $term ) { $all = array_merge( $all, get_ancestors( $term, 'product_cat', 'taxonomy' ) ); } $all = array_unique( $all );
        if ( in_array( $product->get_id(), $config['exclude_products'], true ) || in_array( $id, $config['exclude_products'], true ) || array_intersect( $all, $config['exclude_categories'] ) || $config['include_categories'] && ! array_intersect( $all, $config['include_categories'] ) ) { return array( 'skip' => true ); }
        $category = $config['category']; $best = -1;
        foreach ( $config['category_map'] as $term => $mapped ) { if ( in_array( (int) $term, $all, true ) ) { $depth = count( get_ancestors( (int) $term, 'product_cat', 'taxonomy' ) ); if ( $depth > $best ) { $category = $mapped; $best = $depth; } } }
        $row['id'] = 'tfwc-' . $product->get_id(); $row['title'] = self::plain( $product->get_name( 'edit' ), 150 );
        $description = $config['description'] === 'short' ? $product->get_short_description( 'edit' ) : $product->get_description( 'edit' );
        if ( ! $description && $parent ) { $description = $config['description'] === 'short' ? $parent->get_short_description( 'edit' ) : $parent->get_description( 'edit' ); }
        $row['description'] = self::plain( $description, 5000 ); $row['link'] = esc_url_raw( $product->get_permalink(), array( 'http', 'https' ) );
        $image_id = $product->get_image_id( 'edit' ) ?: ( $parent ? $parent->get_image_id( 'edit' ) : 0 );
        $row['image_link'] = esc_url_raw( wp_get_attachment_image_url( $image_id, 'full' ) ?: '', array( 'http', 'https' ) );
        $mime = $image_id ? get_post_mime_type( $image_id ) : '';
        if ( ! in_array( $mime, array( 'image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/bmp', 'image/tiff' ), true ) ) { $row['image_link'] = ''; }
        $meta = $image_id ? wp_get_attachment_metadata( $image_id ) : array();
        if ( isset( $meta['width'], $meta['height'] ) && ( min( $meta['width'], $meta['height'] ) < ( time() >= strtotime( '2027-01-31 UTC' ) ? 500 : 100 ) || $meta['width'] * $meta['height'] > 64000000 ) ) { $errors[] = __( 'Product image dimensions do not meet the current Google minimum or maximum.', 'tools-for-woocommerce' ); }
        if ( isset( $meta['width'], $meta['height'] ) && min( $meta['width'], $meta['height'] ) < 500 ) { $warnings[] = __( 'Image is smaller than 500 × 500 pixels; Google raises the minimum on January 31, 2027.', 'tools-for-woocommerce' ); }
        foreach ( array( 'title' => __( 'Product title is missing.', 'tools-for-woocommerce' ), 'description' => __( 'Product description is missing.', 'tools-for-woocommerce' ), 'link' => __( 'A public product URL is missing.', 'tools-for-woocommerce' ), 'image_link' => __( 'A supported product image is missing.', 'tools-for-woocommerce' ) ) as $field => $message ) { if ( ! $row[$field] ) { $errors[] = $message; } }
        $raw = $product->get_price( 'edit' );
        if ( ! is_numeric( $raw ) || ! is_finite( (float) $raw ) || (float) $raw <= 0 || (float) $raw > 1e9 ) { $errors[] = __( 'A positive public selling price is required.', 'tools-for-woocommerce' ); }
        $amount = (float) $raw;
        if ( wc_tax_enabled() && $product->is_taxable() ) { $include_tax = ! in_array( WC()->countries->get_base_country(), array( 'US', 'CA' ), true ); $rates = WC_Tax::get_base_tax_rates( $product->get_tax_class() ); if ( ! wc_prices_include_tax() && $include_tax ) { $amount += array_sum( WC_Tax::calc_tax( $amount, $rates, false ) ); } elseif ( wc_prices_include_tax() && ! $include_tax ) { $amount -= array_sum( WC_Tax::calc_tax( $amount, $rates, true ) ); } }
        $row['price'] = number_format( $amount, wc_get_price_decimals(), '.', '' ) . ' ' . get_woocommerce_currency();
        $row['availability'] = $product->get_stock_status( 'edit' ) === 'instock' ? 'in_stock' : 'out_of_stock';
        if ( $product->get_stock_status( 'edit' ) === 'onbackorder' || $product->is_on_backorder( 1 ) ) { $errors[] = __( 'Backorders require an availability date and are excluded in this feed stage.', 'tools-for-woocommerce' ); }
        $book = $config['profile'] === 'books' || in_array( $category, array( '784', '543543', '543542', '543541' ), true ) || str_contains( strtolower( $category ), 'books' );
        $row['gtin'] = self::gtin( self::mapped( $product, $config, 'gtin' ), $book );
        if ( ! $row['gtin'] ) { $errors[] = $book ? __( 'A valid ISBN-13 starting with 978 or 979 is required.', 'tools-for-woocommerce' ) : __( 'A valid GTIN with a correct check digit is required.', 'tools-for-woocommerce' ); }
        $row['brand'] = self::plain( self::mapped( $product, $config, 'brand' ) ?: $config['brand_default'], 70 );
        if ( ! $book && $config['condition'] === 'new' && ! $row['brand'] ) { $errors[] = __( 'Set a real brand for new non-book products.', 'tools-for-woocommerce' ); }
        $row['mpn'] = self::plain( self::mapped( $product, $config, 'mpn' ), 70 ); $row['condition'] = $config['condition'];
        if ( $category ) { $row['google_product_category'] = self::plain( $category, 300 ); }
        $row['identifier_exists'] = 'yes';
        $path = array(); $depth = -1;
        foreach ( $terms as $term_id ) { $ancestors = get_ancestors( $term_id, 'product_cat', 'taxonomy' ); if ( count( $ancestors ) > $depth ) { $path = array_merge( array_reverse( $ancestors ), array( $term_id ) ); $depth = count( $ancestors ); } }
        $names = array(); foreach ( $path as $term_id ) { $term = get_term( $term_id, 'product_cat' ); if ( $term && ! is_wp_error( $term ) ) { $names[] = $term->name; } }
        if ( $names ) { $row['product_type'] = self::plain( implode( ' > ', $names ), 750 ); }
        return array( 'skip' => false, 'row' => $row, 'errors' => $errors, 'warnings' => $warnings );
    }

    /** Strip markup/shortcodes without evaluating content or shortcodes.
     * @param string $value Raw product text.
     * @param int $limit Maximum Unicode characters.
     * @return string XML-safe plain content (escaped during serialization).
     */
    private static function plain( string $value, int $limit ): string { $value = preg_replace( '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value ); return mb_substr( trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( html_entity_decode( $value, ENT_QUOTES, 'UTF-8' ) ) ) ) ), 0, $limit ); }

    /** Serialize only allowlisted merchant fields with XMLWriter escaping.
     * @param array $rows Validated complete product rows.
     * @param array $config Feed configuration.
     * @return string Complete RSS XML.
     */
    public static function xml( array $rows, array $config ): string {
        $xml = new XMLWriter(); $xml->openMemory(); $xml->startDocument( '1.0', 'UTF-8' ); $xml->startElement( 'rss' ); $xml->writeAttribute( 'version', '2.0' ); $xml->writeAttribute( 'xmlns:g', 'http://base.google.com/ns/1.0' ); $xml->startElement( 'channel' );
        $xml->writeElement( 'title', self::plain( get_bloginfo( 'name' ), 150 ) ); $xml->writeElement( 'link', home_url() ); $xml->writeElement( 'description', 'WooCommerce product feed' ); $xml->writeElement( 'language', $config['language'] );
        $keys = array( 'id', 'title', 'description', 'link', 'image_link', 'price', 'availability', 'condition', 'gtin', 'brand', 'mpn', 'identifier_exists', 'google_product_category', 'product_type' );
        foreach ( $rows as $row ) { $xml->startElement( 'item' ); foreach ( $keys as $key ) { if ( isset( $row[$key] ) && (string) $row[$key] !== '' ) { $xml->writeElement( 'g:' . $key, (string) $row[$key] ); } } $xml->endElement(); }
        $xml->endElement(); $xml->endElement(); $xml->endDocument(); return $xml->outputMemory();
    }

    /** Build a complete bounded snapshot; failure never replaces a usable cache with partial XML.
     * @return array|WP_Error Counts/diagnostics or build error.
     */
    public static function build() {
        if ( ! self::runtime() || ! class_exists( 'XMLWriter' ) ) { return self::failure( __( 'WooCommerce and the PHP XMLWriter extension are required.', 'tools-for-woocommerce' ) ); }
        return DDW_TWC_Write_Lock::run( static function () {
            $s = DDW_TWC_Settings::options(); $config = $s['google_feed']; $fingerprint = self::fingerprint( $config );
            if ( $s['catalog_enabled'] || $s['operation_mode'] !== 'standard' ) { return self::failure( __( 'Google Shopping requires regular online sales. Catalog and free-offer modes pause this feed.', 'tools-for-woocommerce' ) ); }
            $ids = get_posts( array( 'post_type' => array( 'product', 'product_variation' ), 'post_status' => 'publish', 'posts_per_page' => 5001, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC', 'no_found_rows' => true, 'suppress_filters' => false ) );
            if ( count( $ids ) > 5000 ) { return self::failure( __( 'More than 5,000 source products. This feed stage cannot build a complete snapshot of this catalog.', 'tools-for-woocommerce' ) ); }
            $start = microtime( true ); $rows = array(); $issues = array(); $excluded = 0; $skipped = 0; $warnings = 0; $seen = array();
            foreach ( $ids as $id ) {
                $product = wc_get_product( $id ); if ( ! $product ) { continue; } $result = self::product( $product, $config );
                if ( $result['skip'] ) { $skipped++; continue; }
                $gtin = $result['row']['gtin']; $identity = $gtin . ':' . $config['condition'];
                if ( $gtin && isset( $seen[$identity] ) ) { $result['errors'][] = __( 'Duplicate GTIN and condition. Check whether these products represent the same edition.', 'tools-for-woocommerce' ); }
                if ( ! $result['errors'] ) { $rows[] = $result['row']; $seen[$identity] = true; } else { $excluded++; }
                $warnings += count( $result['warnings'] );
                if ( count( $issues ) < 100 && ( $result['errors'] || $result['warnings'] ) ) { $issues[] = array( 'id' => $id, 'name' => self::plain( $product->get_name(), 150 ), 'errors' => $result['errors'], 'warnings' => $result['warnings'] ); }
                if ( microtime( true ) - $start > 20 || memory_get_usage( true ) > 0.8 * wp_convert_hr_to_bytes( ini_get( 'memory_limit' ) ) && ini_get( 'memory_limit' ) !== '-1' ) { return self::failure( __( 'Feed build limit reached. No partial XML was published.', 'tools-for-woocommerce' ) ); }
            }
            $xml = self::xml( $rows, $config );
            if ( strlen( $xml ) > 8 * MB_IN_BYTES || self::fingerprint( self::config() ) !== $fingerprint ) { return self::failure( __( 'Feed is too large or products changed while building. No partial XML was published.', 'tools-for-woocommerce' ) ); }
            $state = array( 'time' => time(), 'ok' => true, 'count' => count( $rows ), 'excluded' => $excluded, 'skipped' => $skipped, 'warnings' => $warnings, 'issues' => $issues, 'sample' => array_slice( $rows, 0, 3 ), 'fingerprint' => $fingerprint, 'seconds' => round( microtime( true ) - $start, 3 ) );
            $state['finished'] = microtime( true );
            $snapshot = array( 'xml' => $xml, 'time' => $state['time'], 'fingerprint' => $fingerprint, 'state' => $state );
            // One option is the publication unit: XML and its successful status cannot diverge.
            update_option( self::CACHE, $snapshot, false );
            wp_cache_delete( self::CACHE, 'options' ); wp_cache_delete( 'notoptions', 'options' ); wp_cache_delete( 'alloptions', 'options' );
            if ( get_option( self::CACHE, null ) !== $snapshot ) { return self::failure( __( 'The complete feed could not be saved. No successful build was recorded.', 'tools-for-woocommerce' ) ); }
            if ( self::fingerprint( self::config() ) !== $fingerprint ) { return self::failure( __( 'Products changed while saving the feed. Build it again.', 'tools-for-woocommerce' ) ); }
            return $state;
        } );
    }

    /** Record a bounded build failure without a fabricated success timestamp.
     * @param string $message Localized failure.
     * @return WP_Error
     */
    private static function failure( string $message ): WP_Error { $state = self::build_state(); $state['ok'] = false; $state['error'] = $message; $state['attempt'] = microtime( true ); update_option( self::STATE, $state, false ); return new WP_Error( 'tfwc_feed_build', $message ); }

    /** Select the atomic successful snapshot or a later failed attempt; read legacy snapshots safely.
     * @return array Bounded admin diagnostics, never public product output.
     */
    private static function build_state(): array {
        $cache = get_option( self::CACHE, array() ); $attempt = get_option( self::STATE, array() );
        $attempt = is_array( $attempt ) ? $attempt : array();
        $success = is_array( $cache ) && is_array( $cache['state'] ?? null ) ? $cache['state'] : array();
        if ( $success && (float) ( $attempt['attempt'] ?? 0 ) <= (float) ( $success['finished'] ?? 0 ) ) { return $success; }
        return $attempt;
    }

    /** Return only a current complete snapshot; public callers cannot trigger generation.
     * @return string|WP_Error
     */
    public static function output() {
        if ( ! self::runtime() || ! self::config()['enabled'] ) { return new WP_Error( 'tfwc_feed_off', 'Feed unavailable.', array( 'status' => 404 ) ); }
        return self::snapshot();
    }

    /** Read a current complete snapshot without changing publication or rebuilding.
     * @return string|WP_Error
     */
    private static function snapshot() {
        if ( ! self::runtime() ) { return new WP_Error( 'tfwc_feed_off', 'Feed unavailable.', array( 'status' => 404 ) ); }
        $cache = get_option( self::CACHE, array() ); $s = DDW_TWC_Settings::options();
        if ( $s['catalog_enabled'] || $s['operation_mode'] !== 'standard' || ! is_array( $cache ) || empty( $cache['xml'] ) || ( $cache['fingerprint'] ?? '' ) !== self::fingerprint( self::config() ) || time() - ( $cache['time'] ?? 0 ) > 2 * HOUR_IN_SECONDS ) { return new WP_Error( 'tfwc_feed_stale', 'Feed needs refresh.', array( 'status' => 503 ) ); }
        return $cache['xml'];
    }

    /** Serve the explicit endpoint without leaking admin diagnostics, even if WooCommerce is paused.
     * @return void
     */
    public static function serve(): void {
        if ( ! isset( $_GET['tfwc_google_feed'] ) ) { return; }
        $xml = self::output(); nocache_headers(); header( 'X-Content-Type-Options: nosniff' ); header( 'X-Robots-Tag: noindex' );
        if ( is_wp_error( $xml ) ) { $status = $xml->get_error_data()['status']; status_header( $status ); if ( $status === 503 ) { header( 'Retry-After: 3600' ); } header( 'Content-Type: text/plain; charset=UTF-8' ); echo esc_html( $xml->get_error_message() ); exit; }
        self::send_xml( $xml, false );
    }

    /** Open the complete saved XML privately, including before public activation.
     * @return void
     */
    public static function preview(): void {
        if ( ! self::allowed() ) { wp_die( esc_html__( 'Access denied.', 'tools-for-woocommerce' ), '', array( 'response' => 403 ) ); }
        check_admin_referer( 'ddw_twc_google_feed_preview' );
        $xml = self::snapshot();
        if ( is_wp_error( $xml ) ) { wp_die( esc_html__( 'Build a current feed before opening the complete XML preview.', 'tools-for-woocommerce' ), '', array( 'response' => $xml->get_error_data()['status'] ) ); }
        self::send_xml( $xml, true );
    }

    /** Send XMLWriter-escaped XML; private previews are inert plain text.
     * @param string $xml Complete internally generated XML snapshot.
     * @param bool $private Whether this is an authenticated preview.
     * @return never
     */
    private static function send_xml( string $xml, bool $private ): never {
        nocache_headers(); header( 'X-Content-Type-Options: nosniff' ); header( 'X-Robots-Tag: noindex' );
        header( 'Referrer-Policy: no-referrer' ); status_header( 200 );
        header( 'Content-Type: ' . ( $private ? 'text/plain' : 'application/xml' ) . '; charset=UTF-8' );
        if ( $private ) { header( 'Content-Disposition: inline; filename=google-product-feed-preview.xml' ); }
        echo $xml; exit;
    }

    /** Register a directly reachable administrator configuration page.
     * @return void
     */
    public static function menu(): void {
        $hook = add_submenu_page( self::config()['enabled'] ? 'woocommerce' : null, __( 'Google product feed', 'tools-for-woocommerce' ), __( 'Google product feed', 'tools-for-woocommerce' ), 'manage_options', self::PAGE, array( self::class, 'page' ) );
        add_action( 'load-' . $hook, static function (): void { $GLOBALS['title'] = __( 'Google product feed', 'tools-for-woocommerce' ); add_action( 'admin_enqueue_scripts', static function (): void { DDW_TWC_Settings::chrome_assets(); wp_enqueue_script( 'tfwc-google-feed', plugins_url( 'assets/google-feed.js', DDW_TWC_FILE ), array( 'jquery' ), DDW_TWC_VERSION . '.' . filemtime( dirname( DDW_TWC_FILE ) . '/assets/google-feed.js' ), true ); wp_localize_script( 'tfwc-google-feed', 'tfwcFeed', array( 'saveFirst' => __( 'Save changes before checking the modified configuration.', 'tools-for-woocommerce' ) ) ); if ( self::runtime() ) { wp_enqueue_script( 'wc-enhanced-select' ); wp_enqueue_style( 'woocommerce_admin_styles' ); } wp_enqueue_style( 'tfwc-shop-tools', plugins_url( 'assets/shop-tools.css', DDW_TWC_FILE ), array(), DDW_TWC_VERSION . '.' . filemtime( dirname( DDW_TWC_FILE ) . '/assets/shop-tools.css' ) ); } ); } );
    }

    /** Save only feed settings under revision lock, or explicitly build a saved configuration.
     * @return void
     */
    public static function action(): void {
        if ( ! self::allowed() ) { wp_die( esc_html__( 'Access denied.', 'tools-for-woocommerce' ), '', array( 'response' => 403 ) ); } check_admin_referer( 'ddw_twc_google_feed' );
        $build = isset( $_POST['intent'] ) && $_POST['intent'] === 'build';
        if ( $build ) { $result = self::build(); }
        else {
            $result = DDW_TWC_Write_Lock::run( static function () {
                check_admin_referer( 'ddw_twc_google_feed' );
                $config = self::config(); $revision = isset( $_POST['revision'] ) && is_string( $_POST['revision'] ) ? sanitize_text_field( wp_unslash( $_POST['revision'] ) ) : '';
                if ( ! hash_equals( hash( 'sha256', serialize( $config ) ), $revision ) ) { return new WP_Error( 'tfwc_feed_stale', __( 'Settings changed elsewhere. Reload before saving.', 'tools-for-woocommerce' ) ); }
                $raw = isset( $_POST['feed'] ) && is_array( $_POST['feed'] ) ? wp_unslash( $_POST['feed'] ) : array();
                if ( ( $encoded = wp_json_encode( $raw ) ) === false || strlen( $encoded ) > 65536 ) { return new WP_Error( 'tfwc_feed_input', __( 'Sample input is too large.', 'tools-for-woocommerce' ) ); }
                $settings = DDW_TWC_Settings::options(); $settings['google_feed'] = self::clean( $raw ); update_option( DDW_TWC_Settings::OPTION, $settings );
                return self::config() === $settings['google_feed'] ? true : new WP_Error( 'tfwc_feed_save', __( 'Could not save the shop settings.', 'tools-for-woocommerce' ) );
            } );
        }
        if ( is_wp_error( $result ) ) { wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 400 ) ); }
        self::schedule(); wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE, $build ? 'built' : 'saved' => '1' ), admin_url( 'admin.php' ) ) ); exit;
    }

    /** Render shared module chrome and the four setup steps.
     * @return void
     */
    public static function page(): void {
        if ( ! self::allowed() ) { wp_die( esc_html__( 'Access denied.', 'tools-for-woocommerce' ) ); }
        $c = self::config();
        echo '<div class="wrap ddw-twc-root tfwc-tools-root">'; DDW_TWC_Settings::header( __( 'Google product feed', 'tools-for-woocommerce' ) );
        echo '<div class="ddw-twc-admin-panel"><nav class="ddw-twc-tabs" aria-label="' . esc_attr__( 'Settings sections', 'tools-for-woocommerce' ) . '"><a aria-current="location" href="' . esc_url( add_query_arg( 'tab', 'modules', DDW_TWC_Settings::url() ) ) . '"><img alt="" width="18" height="18" src="' . esc_url( plugins_url( 'assets/quicknav/layers.svg', DDW_TWC_FILE ) ) . '">' . esc_html__( 'Modules', 'tools-for-woocommerce' ) . '</a><a href="' . esc_url( add_query_arg( 'tab', 'management', DDW_TWC_Settings::url() ) ) . '"><img alt="" width="18" height="18" src="' . esc_url( plugins_url( 'assets/quicknav/settings.svg', DDW_TWC_FILE ) ) . '">' . esc_html__( 'Management', 'tools-for-woocommerce' ) . '</a></nav><div class="ddw-twc-admin-content"><header class="ddw-twc-module-heading"><a class="ddw-twc-module-back" aria-label="' . esc_attr__( 'Back to modules', 'tools-for-woocommerce' ) . '" href="' . esc_url( add_query_arg( 'tab', 'modules', DDW_TWC_Settings::url() ) ) . '"><span aria-hidden="true">←</span></a><h2>' . esc_html__( 'Google product feed', 'tools-for-woocommerce' ) . '</h2></header>';
        if ( isset( $_GET['saved'] ) || isset( $_GET['built'] ) ) { echo '<p role="status">' . esc_html( isset( $_GET['built'] ) ? __( 'Feed checked and built. Review the counts and exclusions below.', 'tools-for-woocommerce' ) : __( 'Settings saved.', 'tools-for-woocommerce' ) ) . '</p>'; }
        if ( ! self::runtime() ) { echo '<p class="notice notice-warning">' . esc_html__( 'WooCommerce 11.1.2 or newer is required. Configuration remains available.', 'tools-for-woocommerce' ) . '</p>'; }
        echo '<section class="tfwc-tools-card"><p>' . esc_html__( 'Create a Google Merchant Center XML source for your physical products. Configure, check and preview, then publish deliberately. No Google account, ads or tracking is connected.', 'tools-for-woocommerce' ) . '</p><p class="description">' . esc_html__( 'One native shop currency and product language. Prices use base-store tax rates and must match public product pages. Configure shipping and returns in Merchant Center. Country, currency, multilingual, dynamic pricing and third-party visibility rules need a real storefront check.', 'tools-for-woocommerce' ) . '</p><form id="tfwc-feed-config" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ddw_twc_google_feed"><input type="hidden" name="revision" value="' . esc_attr( hash( 'sha256', serialize( $c ) ) ) . '">'; wp_nonce_field( 'ddw_twc_google_feed' );
        echo '<h3>' . esc_html__( '1. Select products and scope', 'tools-for-woocommerce' ) . '</h3><div class="tfwc-tools-grid">';
        self::select( 'profile', __( 'Product profile', 'tools-for-woocommerce' ), array( 'books' => __( 'Books: ISBN-13 required', 'tools-for-woocommerce' ), 'general' => __( 'Other physical products: GTIN required', 'tools-for-woocommerce' ) ), $c );
        self::select( 'language', __( 'Product language (existing texts)', 'tools-for-woocommerce' ), array( 'de' => 'Deutsch', 'en' => 'English' ), $c );
        self::select( 'condition', __( 'Condition for included products', 'tools-for-woocommerce' ), array( 'new' => __( 'New', 'tools-for-woocommerce' ), 'used' => __( 'Used', 'tools-for-woocommerce' ), 'refurbished' => __( 'Refurbished', 'tools-for-woocommerce' ) ), $c );
        self::select( 'description', __( 'Description source', 'tools-for-woocommerce' ), array( 'full' => __( 'Product description', 'tools-for-woocommerce' ), 'short' => __( 'Short description', 'tools-for-woocommerce' ) ), $c );
        foreach ( array( 'include_categories' => __( 'Include categories (blank = all)', 'tools-for-woocommerce' ), 'exclude_categories' => __( 'Exclude categories', 'tools-for-woocommerce' ) ) as $key => $label ) {
            echo '<label>' . esc_html( $label ) . '<select multiple name="feed[' . esc_attr( $key ) . '][]">';
            $terms = self::runtime() ? get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'number' => 1000 ) ) : array();
            if ( ! self::runtime() ) { foreach ( $c[$key] as $saved_id ) { echo '<option selected value="' . esc_attr( $saved_id ) . '">#' . esc_html( $saved_id ) . '</option>'; } }
            foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) { echo '<option value="' . esc_attr( $term->term_id ) . '" ' . selected( in_array( $term->term_id, $c[$key], true ), true, false ) . '>' . esc_html( $term->name . ' (#' . $term->term_id . ')' ) . '</option>'; } echo '</select></label>';
        }
        echo '<label>' . esc_html__( 'Exclude products or variants', 'tools-for-woocommerce' ) . '<select class="wc-product-search" multiple name="feed[exclude_products][]" data-action="woocommerce_json_search_products_and_variations" data-placeholder="' . esc_attr__( 'Search products by name or SKU', 'tools-for-woocommerce' ) . '">';
        if ( self::runtime() ) { foreach ( $c['exclude_products'] as $id ) { $product = wc_get_product( $id ); if ( $product ) { echo '<option selected value="' . esc_attr( $id ) . '">' . esc_html( $product->get_formatted_name() ) . '</option>'; } } }
        if ( ! self::runtime() ) { foreach ( $c['exclude_products'] as $saved_id ) { echo '<option selected value="' . esc_attr( $saved_id ) . '">#' . esc_html( $saved_id ) . '</option>'; } }
        echo '</select></label>';
        echo '</div><p class="description">' . esc_html__( 'Category filters include child categories. Excluding a parent product also excludes its variants. Hidden, password-protected, private, virtual and downloadable products are never included. Set mixed conditions in separate catalogs; this source uses the selected condition for every included item.', 'tools-for-woocommerce' ) . '</p><h3>' . esc_html__( '2. Map existing product data', 'tools-for-woocommerce' ) . '</h3><div class="tfwc-tools-grid">';
        foreach ( array( 'gtin' => __( 'GTIN / EAN / ISBN', 'tools-for-woocommerce' ), 'brand' => __( 'Brand / publisher (optional for books)', 'tools-for-woocommerce' ), 'mpn' => __( 'MPN (optional)', 'tools-for-woocommerce' ) ) as $field => $label ) {
            $choices = array( 'meta' => __( 'Product meta field', 'tools-for-woocommerce' ), 'attribute' => __( 'Product attribute', 'tools-for-woocommerce' ) );
            if ( $field === 'gtin' ) { $choices = array( 'native' => __( 'Native WooCommerce GTIN / EAN / ISBN field', 'tools-for-woocommerce' ) ) + $choices; }
            else { $choices = array( 'none' => __( 'Do not map', 'tools-for-woocommerce' ) ) + $choices; if ( $field === 'brand' ) { $choices['brand'] = __( 'WooCommerce brand taxonomy', 'tools-for-woocommerce' ); } }
            self::select( $field . '_source', $label, $choices, $c ); self::field( $field . '_key', __( 'Meta or attribute key (only for that source)', 'tools-for-woocommerce' ), $c[$field . '_key'] );
        }
        self::field( 'brand_default', __( 'Actual brand fallback (optional)', 'tools-for-woocommerce' ), $c['brand_default'] ); self::field( 'category', __( 'Default Google category ID or full path', 'tools-for-woocommerce' ), $c['category'] );
        echo '<details class="tfwc-feed-category-map"><summary>' . esc_html__( 'Category mapping (optional)', 'tools-for-woocommerce' ) . '</summary><p class="description">' . esc_html__( 'Blank uses the default category. The most specific matching shop category wins. Up to 200 category overrides can be configured.', 'tools-for-woocommerce' ) . '</p><div class="tfwc-tools-table"><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Shop category', 'tools-for-woocommerce' ) . '</th><th>' . esc_html__( 'Google category ID or full path', 'tools-for-woocommerce' ) . '</th></tr></thead><tbody>';
        $mapping_terms = array();
        if ( self::runtime() ) { foreach ( $c['category_map'] as $id => $value ) { $term = get_term( $id, 'product_cat' ); if ( $term && ! is_wp_error( $term ) ) { $mapping_terms[$id] = $term; } } foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) { if ( count( $mapping_terms ) >= 200 ) { break; } $mapping_terms[$term->term_id] = $term; } }
        if ( ! self::runtime() ) { foreach ( $c['category_map'] as $saved_id => $saved_value ) { echo '<input type="hidden" name="feed[category_map][' . esc_attr( $saved_id ) . ']" value="' . esc_attr( $saved_value ) . '">'; } }
        foreach ( $mapping_terms as $id => $term ) { echo '<tr><td>' . esc_html( $term->name ) . '</td><td><label class="screen-reader-text" for="tfwc-feed-category-' . esc_attr( $id ) . '">' . esc_html( $term->name ) . '</label><input id="tfwc-feed-category-' . esc_attr( $id ) . '" type="text" name="feed[category_map][' . esc_attr( $id ) . ']" value="' . esc_attr( $c['category_map'][$id] ?? '' ) . '"></td></tr>'; }
        echo '</tbody></table></div></details>';
        echo '</div><p class="description">' . esc_html__( 'Books use the actual ISBN-13 as gtin. Each edition or variant needs its own identifier; parent ISBNs are not inherited. Keep identifier fields as text to preserve leading zeroes. Titles, links, images, stock and prices come from WooCommerce. Texts are not translated automatically.', 'tools-for-woocommerce' ) . '</p><h3>' . esc_html__( '3. Save, check and preview', 'tools-for-woocommerce' ) . '</h3><p>' . esc_html__( 'Save the mapping, then use Check and build below. Invalid products are excluded with reasons; the XML contains only valid products. Review the preview before enabling publication.', 'tools-for-woocommerce' ) . '</p><h3>' . esc_html__( '4. Publish for scheduled fetch', 'tools-for-woocommerce' ) . '</h3><p><label><input type="checkbox" name="feed[enabled]" value="1" ' . checked( $c['enabled'], true, false ) . '> ' . esc_html__( 'Make the generated Google XML publicly available', 'tools-for-woocommerce' ) . '</label></p><p class="description">' . esc_html__( 'Off by default. Importing settings turns publication off. Disabling publication immediately closes the URL. Google fetches on its own schedule; generation uses WP-Cron hourly and after product changes. A stale or invalidated snapshot returns 503 until rebuilt.', 'tools-for-woocommerce' ) . '</p><button class="button button-primary">' . esc_html__( 'Save changes', 'tools-for-woocommerce' ) . '</button></form></section>';
        if ( self::runtime() ) { echo '<p class="description">' . esc_html__( 'Native shop currency', 'tools-for-woocommerce' ) . ': ' . esc_html( get_woocommerce_currency() ) . ' · ' . esc_html__( 'Base country', 'tools-for-woocommerce' ) . ': ' . esc_html( WC()->countries->get_base_country() ) . '</p>'; }
        self::status(); echo '</div></div>'; DDW_TWC_Settings::footer(); echo '</div>';
    }

    /** Render a labeled plain configuration field, never an executable template.
     * @param string $key Allowlisted field key.
     * @param string $label Localized label.
     * @param string $value Saved value.
     * @param bool $multiline Whether textarea is needed.
     * @return void
     */
    private static function field( string $key, string $label, string $value, bool $multiline = false ): void {
        echo '<label>' . esc_html( $label );
        if ( $multiline ) { echo '<textarea rows="4" name="feed[' . esc_attr( $key ) . ']">' . esc_textarea( $value ) . '</textarea>'; }
        else { echo '<input type="text" name="feed[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '">'; } echo '</label>';
    }

    /** Render an allowlisted configuration selector.
     * @param string $key Configuration key.
     * @param string $label Localized label.
     * @param array $choices Allowed values and localized labels.
     * @param array $config Current configuration.
     * @return void
     */
    private static function select( string $key, string $label, array $choices, array $config ): void {
        echo '<label>' . esc_html( $label ) . '<select name="feed[' . esc_attr( $key ) . ']">'; foreach ( $choices as $value => $text ) { echo '<option value="' . esc_attr( $value ) . '" ' . selected( $config[$key], $value, false ) . '>' . esc_html( $text ) . '</option>'; } echo '</select></label>';
    }

    /** Show freshness, diagnostics and the first three validated product rows.
     * @return void
     */
    private static function status(): void {
        $state = self::build_state();
        echo '<section class="tfwc-tools-card"><h3>' . esc_html__( 'Feed status and preview', 'tools-for-woocommerce' ) . '</h3><p><code class="tfwc-feed-url">' . esc_html( self::feed_url() ) . '</code></p><p>' . esc_html__( 'Add this URL in Merchant Center under Data sources → Add products from a file → Scheduled fetch. This does not submit products automatically or guarantee Google approval.', 'tools-for-woocommerce' ) . '</p><form id="tfwc-feed-build" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ddw_twc_google_feed"><input type="hidden" name="intent" value="build">'; wp_nonce_field( 'ddw_twc_google_feed' ); echo '<button class="button">' . esc_html__( 'Check and build saved configuration', 'tools-for-woocommerce' ) . '</button></form>';
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" target="_blank" rel="noopener"><input type="hidden" name="action" value="ddw_twc_google_feed_preview">';
        wp_nonce_field( 'ddw_twc_google_feed_preview' );
        echo '<button class="button">' . esc_html__( 'Open complete XML preview', 'tools-for-woocommerce' ) . '</button><p class="description">' . esc_html__( 'Opens the complete current feed as XML text in a new tab, for administrators only. Publication stays unchanged. Save and rebuild after changes; unsaved form values are not included.', 'tools-for-woocommerce' ) . '</p></form>';
        echo '<p class="description">' . esc_html__( 'Maximum 5,000 source products, 20 seconds and 8 MiB XML. A failed build never publishes partial XML. The first 100 issue rows and first three valid product rows are shown. Product changes require refresh; WP-Cron must run reliably.', 'tools-for-woocommerce' ) . '</p>';
        echo '<p><strong>' . esc_html( self::config()['enabled'] ? __( 'Publication enabled', 'tools-for-woocommerce' ) : __( 'Publication disabled', 'tools-for-woocommerce' ) ) . '</strong></p>';
        if ( ! $state ) { echo '<p>' . esc_html__( 'No feed has been built yet.', 'tools-for-woocommerce' ) . '</p></section>'; return; }
        if ( empty( $state['ok'] ) ) { echo '<p role="alert">' . esc_html( $state['error'] ?? __( 'Feed build failed.', 'tools-for-woocommerce' ) ) . '</p>'; }
        if ( isset( $state['time'] ) ) {
            echo '<dl class="tfwc-feed-stats">'; foreach ( array( __( 'Last successful build', 'tools-for-woocommerce' ) => wp_date( 'd.m.Y H:i', $state['time'] ), __( 'Included', 'tools-for-woocommerce' ) => $state['count'], __( 'Invalid and excluded', 'tools-for-woocommerce' ) => $state['excluded'], __( 'Outside scope / filters', 'tools-for-woocommerce' ) => $state['skipped'], __( 'Warnings', 'tools-for-woocommerce' ) => $state['warnings'] ) as $label => $value ) { echo '<dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $value ) . '</dd>'; } echo '</dl>';
            if ( ( $state['fingerprint'] ?? '' ) !== self::fingerprint( self::config() ) || time() - $state['time'] > 2 * HOUR_IN_SECONDS ) { echo '<p role="status">' . esc_html__( 'The snapshot needs refresh. The preview below belongs to the last successful build.', 'tools-for-woocommerce' ) . '</p>'; }
            echo '<div class="tfwc-tools-table"><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Product', 'tools-for-woocommerce' ) . '</th><th>' . esc_html__( 'Check results', 'tools-for-woocommerce' ) . '</th></tr></thead><tbody>';
            foreach ( $state['issues'] as $issue ) { echo '<tr><td>'; if ( current_user_can( 'edit_post', $issue['id'] ) ) { echo '<a href="' . esc_url( get_edit_post_link( $issue['id'], 'raw' ) ) . '">' . esc_html( $issue['name'] ) . '</a>'; } else { echo esc_html( $issue['name'] ); } echo '</td><td>' . esc_html( implode( ' ', array_merge( $issue['errors'], $issue['warnings'] ) ) ) . '</td></tr>'; } echo '</tbody></table></div>';
            foreach ( $state['sample'] as $row ) { echo '<details><summary>' . esc_html( $row['title'] ) . '</summary><pre class="tfwc-feed-preview">' . esc_html( wp_json_encode( $row, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) . '</pre></details>'; }
        }
        echo '</section>';
    }
}
