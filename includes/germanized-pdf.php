<?php
/** Native Germanized PDF design snapshots. SPDX-License-Identifier: GPL-2.0-or-later */
defined( 'ABSPATH' ) || exit;

/** Copies native document templates and applies explicitly reviewed design snapshots. */
final class DDW_TWC_Germanized_PDF {
    private const META = '_ddw_twc_pdf_design';
    private static ?array $preview_profile = null;

    /** Register optional integration and authenticated admin actions. @return void */
    public static function register(): void {
        add_action( 'admin_post_ddw_twc_pdf_design', array( self::class, 'handle' ) );
        add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
        add_filter( 'wp_insert_post_data', array( self::class, 'guard_publication' ), 10, 2 );
        add_filter( 'storeabill_default_document_template_id', array( self::class, 'guard_default' ) );
        foreach ( array( 'invoice', 'invoice_cancellation', 'packing_slip' ) as $type ) { add_filter( 'storeabill_' . $type . '_template', array( self::class, 'guard_document' ) ); }
        add_action( 'admin_notices', array( self::class, 'incomplete_notice' ) );
        add_filter( 'render_block_storeabill/document-title', array( self::class, 'title' ) );
        add_filter( 'storeabill_mpdf_setup_args', array( self::class, 'pdf_args' ), 10, 3 );
        add_action( 'storeabill_document_enqueue_scripts', array( self::class, 'styles' ), 100 );
    }

    /** Load the native media picker only on this module's settings screen. @param string $hook Current admin screen. @return void */
    public static function assets( string $hook ): void {
        if ( ! str_contains( $hook, 'tools-for-woocommerce' ) || ! isset( $_GET['tab'] ) || 'pdf' !== $_GET['tab'] ) { return; }
        wp_enqueue_media();
        wp_enqueue_script( 'ddw-twc-pdf-design', plugins_url( 'assets/germanized-pdf.js', DDW_TWC_FILE ), array( 'media-views' ), DDW_TWC_VERSION . '.' . filemtime( dirname( DDW_TWC_FILE ) . '/assets/germanized-pdf.js' ), true );
    }

    /** Return conservative, site-local configuration defaults. @return array */
    public static function defaults(): array {
        return array( 'pdf_enabled' => false, 'pdf_logo' => 0, 'pdf_accent' => '#33412a', 'pdf_ink' => '#20221d', 'pdf_font' => 'sans', 'pdf_layout' => 'plain', 'pdf_density' => 'regular', 'pdf_margin' => 15 );
    }

    /** Normalize one known profile field. @param string $key Field name. @param mixed $value Submitted value. @return mixed */
    public static function sanitize( string $key, $value ) {
        $defaults = self::defaults();
        if ( 'pdf_logo' === $key ) { return is_scalar( $value ) ? absint( $value ) : 0; }
        if ( in_array( $key, array( 'pdf_accent', 'pdf_ink' ), true ) ) { return is_string( $value ) ? ( sanitize_hex_color( $value ) ?: $defaults[$key] ) : $defaults[$key]; }
        if ( 'pdf_margin' === $key ) { return is_numeric( $value ) ? max( 10, min( 30, (int) $value ) ) : 15; }
        $allowed = array( 'pdf_font' => array( 'sans', 'serif' ), 'pdf_layout' => array( 'plain', 'ruled' ), 'pdf_density' => array( 'regular', 'compact' ) );
        return isset( $allowed[$key] ) ? ( in_array( $value, $allowed[$key], true ) ? $value : $defaults[$key] ) : in_array( $value, array( true, 1, '1' ), true );
    }

    /** Verify the tested public Pro/StoreaBill API without calling absent dependencies. @return bool */
    public static function available(): bool {
        return defined( 'WC_VERSION' ) && version_compare( WC_VERSION, '11.1.2', '>=' ) && defined( 'WC_GERMANIZED_PRO_VERSION' ) && defined( 'SAB_VERSION' )
            && version_compare( WC_GERMANIZED_PRO_VERSION, '4.3.10', '>=' ) && version_compare( SAB_VERSION, '3.7.3', '>=' )
            && did_action( 'storeabill_registered_core_document_types' ) && function_exists( 'sab_get_document_templates' )
            && function_exists( 'sab_duplicate_document_template' ) && function_exists( 'sab_get_document_preview' )
            && function_exists( 'sab_document_add_inline_style' );
    }

    /** Resolve relocated shipment settings through the native API, retaining 4.x URLs. @param string $section Native legacy section. @param string $fallback Existing section URL. @return string */
    public static function settings_url( string $section, string $fallback ): string {
        $types = array( 'packing_slips' => 'packing_slip', 'commercial_invoices' => 'commercial_invoice' );
        $api = '\\Vendidero\\StoreaBill\\Shipments\\Settings';
        if ( isset( $types[$section] ) && is_callable( array( $api, 'get_registered_sections' ) ) && is_callable( array( $api, 'get_settings_url' ) ) ) {
            $registered = $api::get_registered_sections();
            if ( isset( $registered[$types[$section]] ) ) { return $api::get_settings_url( $types[$section] ); }
        }
        return $fallback;
    }

    /** Return the module URL. @return string */
    public static function url(): string { return add_query_arg( 'tab', 'pdf', DDW_TWC_Settings::url() ); }

    /** Get the normalized, currently saved design profile. @return array */
    public static function profile(): array { return array_intersect_key( DDW_TWC_Settings::options(), self::defaults() ); }

    /** Hash template content and metadata to reject overlapping edits. @param int $id Template ID. @return string */
    public static function revision( int $id ): string {
        $post = get_post( $id );
        $child = get_posts( array( 'post_type' => 'document_template', 'post_parent' => $id, 'post_status' => array( 'draft', 'publish' ), 'numberposts' => 2 ) );
        $children = array_map( static fn( $p ) => array( $p->to_array(), get_post_meta( $p->ID ) ), $child );
        return hash( 'sha256', serialize( array( $post ? $post->to_array() : null, get_post_meta( $id ), $children, self::profile() ) ) );
    }

    /** Check a template's document type and per-object permission. @param int $id Template ID. @return object|WP_Error */
    public static function template( int $id ): object {
        if ( ! self::available() || 'document_template' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) { return new WP_Error( 'tfwc_pdf_permission', __( 'The PDF template is not available or cannot be edited.', 'tools-for-woocommerce' ) ); }
        if ( self::incomplete( $id ) ) { return new WP_Error( 'tfwc_pdf_incomplete', __( 'This PDF draft has an incomplete design operation and cannot be published or used. Create a fresh copy from the original template.', 'tools-for-woocommerce' ) ); }
        $template = sab_get_document_template( $id );
        if ( ! $template || ! in_array( $template->get_document_type(), array( 'invoice', 'invoice_cancellation', 'packing_slip' ), true ) ) { return new WP_Error( 'tfwc_pdf_type', __( 'This document type is not supported.', 'tools-for-woocommerce' ) ); }
        return $template;
    }

    /** Generate original, constrained print CSS; no external fonts or arbitrary CSS. @param array $profile Saved snapshot. @return string */
    public static function css( array $profile ): string {
        $p = array();
        foreach ( self::defaults() as $key => $default ) { $p[$key] = self::sanitize( $key, $profile[$key] ?? $default ); }
        $font = 'serif' === $p['pdf_font'] ? 'dejavuserif' : 'dejavusans';
        $padding = 'compact' === $p['pdf_density'] ? '4px' : '7px';
        return 'body{color:' . $p['pdf_ink'] . ';font-family:"' . $font . '"!important;line-height:1.4}h1,h2,h3,.ddw-twc-document-title{color:' . $p['pdf_accent'] . '}table{table-layout:fixed;width:100%}th,td{overflow-wrap:break-word;padding-top:' . $padding . ';padding-bottom:' . $padding . '}thead{display:table-header-group}tr{page-break-inside:avoid}img{max-width:100%;height:auto}'
            . ( 'ruled' === $p['pdf_layout'] ? 'thead th{border-bottom:2px solid ' . $p['pdf_accent'] . '}' : '' );
    }

    /** Enqueue a copied template's frozen profile through StoreaBill's public API. @return void */
    public static function styles(): void {
        if ( ! self::available() || ! DDW_TWC_Commerce::enabled( 'pdf_enabled' ) ) { return; }
        if ( ! function_exists( 'sab_get_current_document_template' ) ) { return; }
        $template = sab_get_current_document_template();
        if ( ! $template ) { return; }
        $id = $template->is_first_page() ? $template->get_parent_id() : $template->get_id();
        $profile = self::$preview_profile ?? get_post_meta( $id, self::META, true );
        if ( ! is_array( $profile ) || ! $profile ) { return; }
        sab_document_register_style( 'ddw-twc-document-design', false, array( 'storeabill' ), DDW_TWC_VERSION );
        sab_document_enqueue_style( 'ddw-twc-document-design' );
        sab_document_add_inline_style( 'ddw-twc-document-design', self::css( $profile ) );
    }

    /** Mark only a snapshot-owned document title for accent styling. @param string $content Native rendered block. @return string */
    public static function title( string $content ): string {
        if ( ! DDW_TWC_Commerce::enabled( 'pdf_enabled' ) || ! function_exists( 'sab_get_current_document_template' ) ) { return $content; }
        $template = sab_get_current_document_template();
        if ( ! $template ) { return $content; }
        $id = $template->is_first_page() ? $template->get_parent_id() : $template->get_id();
        $profile = self::$preview_profile ?? get_post_meta( $id, self::META, true );
        if ( ! is_array( $profile ) || ! $profile ) { return $content; }
        $tags = new WP_HTML_Tag_Processor( $content );
        if ( $tags->next_tag( 'P' ) ) { $tags->add_class( 'ddw-twc-document-title' ); }
        return $tags->get_updated_html();
    }

    /** Enable the locally bundled, licensed Unicode fonts for a snapshot-owned template. @param array $args Native mPDF configuration. @param array $defaults Original configuration. @param object $renderer Native renderer. @return array */
    public static function pdf_args( array $args, array $defaults, object $renderer ): array {
        if ( ! self::available() || ! DDW_TWC_Commerce::enabled( 'pdf_enabled' ) || ! is_callable( array( $renderer, 'get_template' ) ) ) { return $args; }
        $template = $renderer->get_template();
        if ( ! $template ) { return $args; }
        $id = $template->is_first_page() ? $template->get_parent_id() : $template->get_id();
        $profile = self::$preview_profile ?? get_post_meta( $id, self::META, true );
        if ( ! is_array( $profile ) || ! $profile ) { return $args; }
        $args['fontDir'][] = dirname( DDW_TWC_FILE ) . '/assets/fonts';
        $args['fontdata']['dejavusans'] = array( 'R' => 'DejaVuSans.ttf', 'B' => 'DejaVuSans-Bold.ttf', 'I' => 'DejaVuSans-Oblique.ttf', 'BI' => 'DejaVuSans-BoldOblique.ttf' );
        $args['fontdata']['dejavuserif'] = array( 'R' => 'DejaVuSerif.ttf', 'B' => 'DejaVuSerif-Bold.ttf', 'I' => 'DejaVuSerif-Italic.ttf', 'BI' => 'DejaVuSerif-BoldItalic.ttf' );
        $args['default_font'] = 'serif' === ( $profile['pdf_font'] ?? '' ) ? 'dejavuserif' : 'dejavusans';
        return $args;
    }

    /** Update only existing native logo blocks; preserve all document and tax blocks. @param array $blocks Parsed blocks. @param array $profile Profile to apply. @return array */
    public static function logo_blocks( array $blocks, array $profile ): array {
        $id = (int) $profile['pdf_logo'];
        if ( ! $id ) { return $blocks; }
        $url = wp_get_attachment_url( $id );
        $size = wp_getimagesize( get_attached_file( $id ) );
        $width = $size && $size[1] > 0 ? max( 1, min( 160, (int) round( 60 * $size[0] / $size[1] ) ) ) : 160;
        foreach ( $blocks as &$block ) {
            if ( 'storeabill/logo' === $block['blockName'] ) {
                $block['attrs']['id'] = $id;
                $block['attrs']['width'] = $width;
                $block['attrs']['height'] = null;
                foreach ( $block['innerContent'] as &$html ) {
                    if ( ! is_string( $html ) ) { continue; }
                    $tags = new WP_HTML_Tag_Processor( $html );
                    while ( $tags->next_tag( 'IMG' ) ) {
                        $tags->set_attribute( 'src', $url );
                        $tags->set_attribute( 'width', (string) $width );
                        $tags->remove_attribute( 'height' );
                        $tags->remove_attribute( 'srcset' );
                        $tags->remove_attribute( 'sizes' );
                        $tags->set_attribute( 'class', 'wp-image-' . $id );
                        $tags->set_attribute( 'alt', (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
                    }
                    $html = $tags->get_updated_html();
                }
                unset( $html );
                $block['innerHTML'] = implode( '', array_filter( $block['innerContent'], 'is_string' ) );
            }
            $block['innerBlocks'] = self::logo_blocks( $block['innerBlocks'], $profile );
        }
        unset( $block );
        return $blocks;
    }

    /** Validate a local raster logo before any template change. @param array $profile Design profile. @return true|WP_Error */
    private static function valid_logo( array $profile ) {
        $id = (int) $profile['pdf_logo'];
        if ( ! $id ) { return true; }
        $file = get_attached_file( $id );
        if ( 'attachment' !== get_post_type( $id ) || ! current_user_can( 'read_post', $id ) || ! in_array( get_post_mime_type( $id ), array( 'image/png', 'image/jpeg' ), true ) || ! $file || ! is_file( $file ) ) {
            return new WP_Error( 'tfwc_pdf_logo', __( 'Choose an available PNG or JPEG logo from this media library. Convert SVG logos to a suitable raster copy first.', 'tools-for-woocommerce' ) );
        }
        return true;
    }

    /** Change an in-memory native template using its public setters. @param object $template Native template. @param array $profile Validated profile. @return void */
    private static function decorate( object $template, array $profile ): void {
        $template->set_content( serialize_blocks( self::logo_blocks( parse_blocks( $template->get_content( 'edit' ) ), $profile ) ) );
        $cm = (string) ( $profile['pdf_margin'] / 10 );
        $template->set_margins( array_fill_keys( array( 'top', 'right', 'bottom', 'left' ), $cm ) );
        if ( is_callable( array( $template, 'set_color' ) ) ) { $template->set_color( $profile['pdf_ink'] ); }
    }

    /** Create or apply a draft copy without changing the default template. @param string $operation copy or apply. @param int $id Template ID. @param string $revision Expected form revision. @return int|WP_Error */
    public static function change( string $operation, int $id, string $revision ) {
        return DDW_TWC_Write_Lock::run( static function () use ( $operation, $id, $revision ) {
            if ( ! DDW_TWC_Commerce::enabled( 'pdf_enabled' ) ) { return new WP_Error( 'tfwc_pdf_disabled', __( 'Enable the Germanized PDF module first.', 'tools-for-woocommerce' ) ); }
            $template = self::template( $id );
            if ( is_wp_error( $template ) ) { return $template; }
            if ( ! hash_equals( self::revision( $id ), $revision ) ) { return new WP_Error( 'tfwc_pdf_stale', __( 'The template or design profile changed. Reload before continuing.', 'tools-for-woocommerce' ) ); }
            if ( 'copy' === $operation ) {
                if ( ! current_user_can( 'create_document_templates' ) ) { return new WP_Error( 'tfwc_pdf_permission', __( 'You cannot create PDF template copies.', 'tools-for-woocommerce' ) ); }
                $copy = sab_duplicate_document_template( $id );
                if ( ! $copy || ! $copy->get_id() || $copy->get_id() === $id || 'draft' !== $copy->get_status() ) { return new WP_Error( 'tfwc_pdf_copy', __( 'Could not create a PDF template copy.', 'tools-for-woocommerce' ) ); }
                update_post_meta( $copy->get_id(), '_ddw_twc_pdf_source', $id );
                if ( (int) get_post_meta( $copy->get_id(), '_ddw_twc_pdf_source', true ) !== $id ) { return new WP_Error( 'tfwc_pdf_copy', __( 'Could not mark the PDF template copy.', 'tools-for-woocommerce' ) ); }
                return $copy->get_id();
            }
            if ( 'apply' !== $operation || 'draft' !== $template->get_status() || ! get_post_meta( $id, '_ddw_twc_pdf_source', true ) ) { return new WP_Error( 'tfwc_pdf_draft', __( 'Apply design only to an unpublished copy created by this module. Published and original templates are protected.', 'tools-for-woocommerce' ) ); }
            $profile = self::profile();
            $valid = self::valid_logo( $profile );
            if ( is_wp_error( $valid ) ) { return $valid; }
            $templates = array( $template );
            if ( $template->has_custom_first_page() ) { $templates[] = $template->get_first_page(); }
            foreach ( $templates as $part ) {
                if ( ! current_user_can( 'edit_post', $part->get_id() ) || 'draft' !== $part->get_status() ) { return new WP_Error( 'tfwc_pdf_permission', __( 'Every page template must be an editable draft.', 'tools-for-woocommerce' ) ); }
            }
            return self::save_design( $id, $templates, $profile );
        } );
    }

    /** Resolve an incomplete root, including its custom first page.
     * @param int $id Native template ID.
     * @return bool Whether a verified completion is missing.
     */
    private static function incomplete( int $id ): bool {
        if ( $id < 1 ) { return false; }
        return (bool) get_post_meta( $id, '_ddw_twc_pdf_pending', true ) || (bool) get_post_meta( wp_get_post_parent_id( $id ), '_ddw_twc_pdf_pending', true );
    }

    /** Keep an interrupted draft out of native publication.
     * @param array $data Native normalized post data.
     * @param array $postarr Submitted post fields.
     * @return array Data retaining draft status for incomplete owned templates.
     */
    public static function guard_publication( array $data, array $postarr ): array {
        if ( ( $data['post_type'] ?? '' ) === 'document_template' && self::incomplete( (int) ( $postarr['ID'] ?? 0 ) ) ) { $data['post_status'] = 'draft'; }
        return $data;
    }

    /** Never select an incomplete draft as an outgoing default.
     * @param mixed $id Selected native default ID.
     * @return int Safe original source ID, or zero for the native fallback.
     */
    public static function guard_default( $id ): int {
        $id = absint( $id );
        if ( ! self::incomplete( $id ) ) { return $id; }
        $source = (int) get_post_meta( $id, '_ddw_twc_pdf_source', true );
        return $source && $source !== $id && ! self::incomplete( $source ) && get_post_type( $source ) === 'document_template' ? $source : 0;
    }

    /** Block an explicitly assigned incomplete document template as well as native defaults.
     * @param mixed $template Selected native object.
     * @return mixed Safe source template or false, preserving native error handling.
     */
    public static function guard_document( $template ) {
        if ( ! is_object( $template ) || ! self::incomplete( $template->get_id() ) ) { return $template; }
        $id = self::guard_default( $template->get_id() );
        return $id ? sab_get_document_template( $id ) : false;
    }

    /** Describe the quarantined draft on the native edit screen.
     * @return void
     */
    public static function incomplete_notice(): void {
        $id = isset( $_GET['post'] ) && is_scalar( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
        if ( $id && current_user_can( 'edit_post', $id ) && self::incomplete( $id ) ) {
            echo '<div class="notice notice-error"><p>' . esc_html__( 'This PDF draft has an incomplete design operation and cannot be published or used. Create a fresh copy from the original template.', 'tools-for-woocommerce' ) . '</p></div>';
        }
    }

    /** Snapshot actual stored rows for rollback verification, excluding the operation marker.
     * @param array $parts Validated native editable drafts.
     * @return array Stored posts and metadata keyed by ID.
     */
    private static function stored_parts( array $parts ): array {
        $out = array();
        foreach ( $parts as $part ) {
            $id = $part->get_id(); clean_post_cache( $id );
            $meta = get_post_meta( $id ); unset( $meta['_ddw_twc_pdf_pending'] ); ksort( $meta );
            $post = get_post( $id ); $out[$id] = array( $post ? $post->to_array() : null, $meta );
        }
        return $out;
    }

    /** Open an isolated savepoint without committing a caller's existing transaction.
     * @return array|WP_Error Ownership of a new transaction, or unsupported storage.
     */
    private static function begin_design() {
        global $wpdb;
        $sqlite = defined( 'DB_ENGINE' ) && DB_ENGINE === 'sqlite'; $own = false;
        if ( ! $sqlite ) {
            $tables = $wpdb->get_results( $wpdb->prepare( 'SHOW TABLE STATUS WHERE Name IN (%s,%s)', $wpdb->posts, $wpdb->postmeta ) );
            if ( count( $tables ) !== 2 || array_filter( $tables, static fn( $v ) => strtolower( $v->Engine ?? '' ) !== 'innodb' ) ) { return new WP_Error( 'tfwc_pdf_transaction', __( 'PDF design changes require transactional template storage. No template changes were started.', 'tools-for-woocommerce' ) ); }
        }
        // MySQL (and the SQLite compatibility driver) discard standalone savepoints.
            $wpdb->query( 'SAVEPOINT ddw_twc_pdf_probe' );
            $active = $wpdb->query( 'RELEASE SAVEPOINT ddw_twc_pdf_probe' ) !== false;
            if ( ! $active ) { if ( $wpdb->query( 'START TRANSACTION' ) === false ) { return new WP_Error( 'tfwc_pdf_transaction', __( 'PDF design changes require transactional template storage. No template changes were started.', 'tools-for-woocommerce' ) ); } $own = true; }
        if ( $wpdb->query( 'SAVEPOINT ddw_twc_pdf_design' ) === false ) { if ( $own ) { $wpdb->query( 'ROLLBACK' ); } return new WP_Error( 'tfwc_pdf_transaction', __( 'PDF design changes require transactional template storage. No template changes were started.', 'tools-for-woocommerce' ) ); }
        return array( 'own' => $own );
    }

    /** Finish only this savepoint; preserve a caller's enclosing transaction.
     * @param array $transaction Transaction ownership.
     * @param bool $commit Whether all verified changes should be kept.
     * @return bool Whether the database confirmed completion.
     */
    private static function end_design( array $transaction, bool $commit ): bool {
        global $wpdb;
        $ok = $commit || $wpdb->query( 'ROLLBACK TO SAVEPOINT ddw_twc_pdf_design' ) !== false;
        $ok = $wpdb->query( 'RELEASE SAVEPOINT ddw_twc_pdf_design' ) !== false && $ok;
        if ( $transaction['own'] ) { $ended = $wpdb->query( $commit && $ok ? 'COMMIT' : 'ROLLBACK' ) !== false; if ( ! $ended ) { $wpdb->query( 'ROLLBACK' ); } $ok = $ended && $ok; }
        return $ok;
    }

    /** Apply all native parts and the design profile as one verified database operation.
     * @param int $id Owned root draft ID.
     * @param array $parts Editable native root and optional first page.
     * @param array $profile Validated frozen design profile.
     * @return int|WP_Error Draft ID only after complete verified persistence.
     */
    private static function save_design( int $id, array $parts, array $profile ) {
        global $wpdb;
        $before = self::stored_parts( $parts ); $marker = wp_generate_uuid4();
        update_post_meta( $id, '_ddw_twc_pdf_pending', $marker );
        if ( get_post_meta( $id, '_ddw_twc_pdf_pending', true ) !== $marker ) { return new WP_Error( 'tfwc_pdf_save', __( 'Could not prepare a safe PDF design operation. No template changes were started.', 'tools-for-woocommerce' ) ); }
        $errors = $wpdb->suppress_errors( true ); $transaction = null; $success = false; $restored = false;
        try {
            $transaction = self::begin_design();
            if ( is_wp_error( $transaction ) ) { return $transaction; }
            foreach ( $parts as $part ) {
                self::decorate( $part, $profile );
                $expected = array( $part->get_content( 'edit' ), $part->get_margins( 'edit' ), is_callable( array( $part, 'get_color' ) ) ? $part->get_color( 'edit' ) : null );
                if ( ! $part->save() ) { throw new RuntimeException( 'template-save' ); }
                clean_post_cache( $part->get_id() ); $fresh = sab_get_document_template( $part->get_id(), true );
                $actual = $fresh ? array( $fresh->get_content( 'edit' ), $fresh->get_margins( 'edit' ), is_callable( array( $fresh, 'get_color' ) ) ? $fresh->get_color( 'edit' ) : null ) : null;
                ksort( $expected[1] ); if ( is_array( $actual ) ) { ksort( $actual[1] ); }
                if ( $actual !== $expected ) { throw new RuntimeException( 'template-readback' ); }
            }
            update_post_meta( $id, self::META, $profile ); wp_cache_delete( $id, 'post_meta' );
            if ( get_post_meta( $id, self::META, true ) !== $profile ) { throw new RuntimeException( 'profile-readback' ); }
            $success = self::end_design( $transaction, true ); $transaction = null;
        } catch ( Throwable $error ) {
            if ( is_array( $transaction ) ) { $rolled = self::end_design( $transaction, false ); $transaction = null; $restored = $rolled && self::stored_parts( $parts ) === $before; }
        } finally {
            if ( is_array( $transaction ) ) { self::end_design( $transaction, false ); }
            foreach ( $parts as $part ) { clean_post_cache( $part->get_id() ); }
            if ( $success || $restored || is_wp_error( $transaction ) ) { delete_post_meta( $id, '_ddw_twc_pdf_pending', $marker ); }
            $wpdb->suppress_errors( $errors );
        }
        if ( $success && ! self::incomplete( $id ) ) { return $id; }
        return new WP_Error( 'tfwc_pdf_save', $restored ? __( 'The PDF design could not be saved. All template parts were restored.', 'tools-for-woocommerce' ) : __( 'This PDF draft has an incomplete design operation and cannot be published or used. Create a fresh copy from the original template.', 'tools-for-woocommerce' ) );
    }

    /** Prevent native renderer fallback saves from modifying previewed templates. @param object $source Native template. @return object */
    private static function readonly_template( object $source ): object {
        return new class( $source ) extends \Vendidero\StoreaBill\Document\DefaultTemplate {
            private object $ddw_first_page;
            /** Read the native data without sharing mutable first-page objects. @param object $source Native template. @return void */
            public function __construct( object $source ) {
                $this->ddw_first_page = $this;
                parent::__construct( $source );
                if ( $source->has_custom_first_page() ) {
                    $this->ddw_first_page = new class( $source->get_first_page() ) extends \Vendidero\StoreaBill\Document\FirstPageTemplate {
                        /** Preview objects never persist. @return false */
                        public function save() { return false; }
                        /** Preview objects never delete. @param bool $force_delete Native deletion flag. @return false */
                        public function delete( $force_delete = false ) { return false; }
                    };
                }
            }
            /** Return the isolated first-page object. @return object */
            public function get_first_page() { return $this->ddw_first_page; }
            /** Preview objects never persist. @return false */
            public function save() { return false; }
            /** Preview objects never delete. @param bool $force_delete Native deletion flag. @return false */
            public function delete( $force_delete = false ) { return false; }
        };
    }

    /** Handle nonce-protected native copy, preview and apply requests. @return void */
    public static function handle(): void {
        try { self::dispatch(); } catch ( Throwable $error ) {
            wp_die( esc_html__( 'The PDF design action failed. No original template was changed. Review the draft before using it.', 'tools-for-woocommerce' ), '', array( 'response' => 500 ) );
        }
    }

    /** Dispatch an authenticated design operation. @return void */
    private static function dispatch(): void {
        if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'manage_woocommerce' ) ) { wp_die( esc_html__( 'You cannot manage document designs.', 'tools-for-woocommerce' ), '', array( 'response' => 403 ) ); }
        check_admin_referer( 'ddw_twc_pdf_design' );
        $operation = isset( $_POST['operation'] ) && is_string( $_POST['operation'] ) ? sanitize_key( wp_unslash( $_POST['operation'] ) ) : '';
        $id = isset( $_POST['template'] ) && is_scalar( $_POST['template'] ) ? absint( $_POST['template'] ) : 0;
        $revision = isset( $_POST['revision'] ) && is_string( $_POST['revision'] ) ? sanitize_text_field( wp_unslash( $_POST['revision'] ) ) : '';
        if ( in_array( $operation, array( 'mail', 'from-mail', 'apply' ), true ) && ( ! isset( $_POST['confirmed'] ) || '1' !== $_POST['confirmed'] ) ) {
            wp_die( esc_html__( 'Confirm which values will be replaced before continuing. No changes were made.', 'tools-for-woocommerce' ), '', array( 'response' => 409 ) );
        }
        if ( 'mail' === $operation ) {
            $result = self::mail_draft( $revision );
        } elseif ( 'from-mail' === $operation ) {
            $result = self::from_mail( $revision );
        } elseif ( in_array( $operation, array( 'preview', 'preview-template' ), true ) ) {
            $template = self::template( $id );
            $profile = self::profile();
            $valid = 'preview' === $operation ? self::valid_logo( $profile ) : true;
            $renderable = ! is_wp_error( $template ) && is_file( sab_locate_template( str_replace( '_', '-', $template->get_document_type() ) . '/page.php' ) ) && ( 'packing_slip' !== $template->get_document_type() || function_exists( 'wc_stc_get_shipment' ) );
            if ( $renderable && ! is_wp_error( $template ) && ! is_wp_error( $valid ) && DDW_TWC_Commerce::enabled( 'pdf_enabled' ) && hash_equals( self::revision( $id ), $revision ) ) {
                $preview = sab_get_document_preview( $template->get_document_type(), false );
                if ( $preview && is_callable( array( $preview, 'set_template' ) ) ) {
                    $template = self::readonly_template( $template );
                    if ( 'preview' === $operation ) {
                        self::decorate( $template, $profile );
                        if ( $template->has_custom_first_page() ) { self::decorate( $template->get_first_page(), $profile ); }
                    }
                    $preview->set_template( $template );
                    self::$preview_profile = 'preview' === $operation ? $profile : null;
                    sab_maybe_define_constant( 'SAB_IS_EDITOR_PREVIEW', false );
                    $result = $preview->preview();
                    if ( ! is_wp_error( $result ) ) { exit; }
                }
            }
            $result = new WP_Error( 'tfwc_pdf_preview', __( 'The PDF preview is unavailable. Save the profile and check that the required native document features and, for packing slips, Shiptastic are enabled.', 'tools-for-woocommerce' ) );
        } else { $result = self::change( $operation, $id, $revision ); }
        if ( is_wp_error( $result ) ) { wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 409 ) ); }
        wp_safe_redirect( add_query_arg( array( 'pdf-result' => $operation, 'pdf-template' => is_int( $result ) ? $result : $id ), self::url() ) );
        exit;
    }

    /** Copy shared values into the email draft, never into its published version. @param string $revision Expected email/profile hash. @return bool|WP_Error */
    public static function mail_draft( string $revision ) {
        if ( ! defined( 'WC_VERSION' ) ) { return new WP_Error( 'tfwc_pdf_dependency', __( 'WooCommerce is required for email branding transfer.', 'tools-for-woocommerce' ) ); }
        return DDW_TWC_Write_Lock::run( static function () use ( $revision ) {
            $state = DDW_TWC_Email_Designer::export_state();
            if ( ! hash_equals( hash( 'sha256', serialize( array( $state, self::profile() ) ) ), $revision ) ) { return new WP_Error( 'tfwc_pdf_stale', __( 'The template or design profile changed. Reload before continuing.', 'tools-for-woocommerce' ) ); }
            $profile = self::profile();
            $valid = self::valid_logo( $profile );
            if ( is_wp_error( $valid ) ) { return $valid; }
            $design = $state['draft'] ?? $state['live'] ?? array( 'style' => 'studio', 'templates' => array() );
            $design['accent'] = $profile['pdf_accent']; $design['ink'] = $profile['pdf_ink']; $design['typeface'] = $profile['pdf_font'];
            if ( $profile['pdf_logo'] ) { $design['header_logo'] = wp_get_attachment_url( $profile['pdf_logo'] ); }
            return DDW_TWC_Email_Designer::import_draft( array( 'draft' => $design ) );
        } );
    }

    /** Import effective email branding into the central profile without publishing. @param string $revision Expected state/profile hash. @return bool|WP_Error */
    public static function from_mail( string $revision ) {
        if ( ! defined( 'WC_VERSION' ) ) { return new WP_Error( 'tfwc_pdf_dependency', __( 'WooCommerce is required for email branding transfer.', 'tools-for-woocommerce' ) ); }
        return DDW_TWC_Write_Lock::run( static function () use ( $revision ) {
            $state = DDW_TWC_Email_Designer::export_state();
            if ( ! hash_equals( hash( 'sha256', serialize( array( $state, self::profile() ) ) ), $revision ) ) { return new WP_Error( 'tfwc_pdf_stale', __( 'The template or design profile changed. Reload before continuing.', 'tools-for-woocommerce' ) ); }
            $brand = DDW_TWC_Email_Designer::shared_branding();
            $settings = DDW_TWC_Settings::options();
            $settings['pdf_accent'] = $brand['accent']; $settings['pdf_ink'] = $brand['ink']; $settings['pdf_font'] = $brand['font'];
            $id = $brand['logo'] ? attachment_url_to_postid( $brand['logo'] ) : 0;
            if ( $id && in_array( get_post_mime_type( $id ), array( 'image/png', 'image/jpeg' ), true ) ) { $settings['pdf_logo'] = $id; }
            update_option( DDW_TWC_Settings::OPTION, $settings );
            return get_option( DDW_TWC_Settings::OPTION ) === $settings ? true : new WP_Error( 'tfwc_pdf_save', __( 'Could not save the shared design profile.', 'tools-for-woocommerce' ) );
        } );
    }

    /** Render editable configuration even while the Pro dependency is unavailable. @param array $options Current settings. @return void */
    public static function fields( array $options ): void {
        echo '<p>' . esc_html__( 'Shared branding, separate layouts: save logo, colors and typography here. Transfer them deliberately to an email draft or to a native PDF template copy.', 'tools-for-woocommerce' ) . '</p>';
        self::native_links();
        if ( ! self::available() ) {
            echo '<p role="status"><strong>' . esc_html__( 'PDF actions paused: Germanized Pro 4.3.10+ with StoreaBill 3.7.3+ is required. Profile settings remain editable and are kept.', 'tools-for-woocommerce' ) . '</strong></p>';
        }
        echo '<p><label><input type="hidden" name="ddw_twc_settings[pdf_enabled]" value="0"><input type="checkbox" name="ddw_twc_settings[pdf_enabled]" value="1" ' . checked( $options['pdf_enabled'], true, false ) . '> ' . esc_html__( 'Enable Germanized PDF design', 'tools-for-woocommerce' ) . '</label></p>';
        foreach ( array( 'pdf_logo' => __( 'Shared logo', 'tools-for-woocommerce' ), 'pdf_accent' => __( 'Accent color', 'tools-for-woocommerce' ), 'pdf_ink' => __( 'Text color', 'tools-for-woocommerce' ), 'pdf_margin' => __( 'PDF page margins in mm (10–30)', 'tools-for-woocommerce' ) ) as $key => $label ) {
            $type = in_array( $key, array( 'pdf_logo', 'pdf_margin' ), true ) ? 'number' : 'color';
            if ( 'pdf_logo' === $key ) {
                echo '<p><strong>' . esc_html__( 'Shared logo', 'tools-for-woocommerce' ) . '</strong><br><input id="pdf_logo" type="hidden" name="ddw_twc_settings[pdf_logo]" value="' . esc_attr( $options['pdf_logo'] ) . '"><span id="tfwc-pdf-logo-name">' . esc_html( $options['pdf_logo'] ? get_the_title( $options['pdf_logo'] ) : __( 'No logo selected', 'tools-for-woocommerce' ) ) . '</span><br><button type="button" class="button" id="tfwc-pdf-logo-pick">' . esc_html__( 'Choose PNG or JPEG', 'tools-for-woocommerce' ) . '</button> <button type="button" class="button" id="tfwc-pdf-logo-clear" data-empty="' . esc_attr__( 'No logo selected', 'tools-for-woocommerce' ) . '">' . esc_html__( 'Clear logo', 'tools-for-woocommerce' ) . '</button></p>';
                continue;
            }
            echo '<p><label for="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label><br><input id="' . esc_attr( $key ) . '" type="' . esc_attr( $type ) . '" name="ddw_twc_settings[' . esc_attr( $key ) . ']" value="' . esc_attr( $options[$key] ) . '"' . ( 'number' === $type ? ' min="10" max="30"' : '' ) . '></p>';
        }
        foreach ( array( 'pdf_font' => array( __( 'Typography', 'tools-for-woocommerce' ), array( 'sans' => __( 'Sans serif', 'tools-for-woocommerce' ), 'serif' => __( 'Serif', 'tools-for-woocommerce' ) ) ), 'pdf_layout' => array( __( 'PDF base layout', 'tools-for-woocommerce' ), array( 'plain' => __( 'Clean', 'tools-for-woocommerce' ), 'ruled' => __( 'Accent rule', 'tools-for-woocommerce' ) ) ), 'pdf_density' => array( __( 'Order table spacing', 'tools-for-woocommerce' ), array( 'regular' => __( 'Regular', 'tools-for-woocommerce' ), 'compact' => __( 'Compact', 'tools-for-woocommerce' ) ) ) ) as $key => [ $label, $choices ] ) {
            echo '<p><label for="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label><br><select id="' . esc_attr( $key ) . '" name="ddw_twc_settings[' . esc_attr( $key ) . ']">';
            foreach ( $choices as $value => $title ) { echo '<option value="' . esc_attr( $value ) . '" ' . selected( $options[$key], $value, false ) . '>' . esc_html( $title ) . '</option>'; }
            echo '</select></p>';
        }
        echo '<p class="description">' . esc_html__( 'Only existing logo blocks are updated. Dynamic amounts, addresses, taxes and document fields are preserved. SVG needs a separate PNG/JPEG copy for reliable PDF rendering.', 'tools-for-woocommerce' ) . '</p>';
    }

    /** Show native settings links without changing configuration. @return void */
    private static function native_links(): void {
        if ( ! defined( 'WC_GERMANIZED_PRO_ABSPATH' ) || ! current_user_can( 'manage_woocommerce' ) ) { return; }
        $base = admin_url( 'admin.php?page=wc-settings&tab=germanized-storeabill' );
        $links = array(
            array( __( 'Invoice settings', 'tools-for-woocommerce' ), $base ),
            array( __( 'Cancellation settings', 'tools-for-woocommerce' ), add_query_arg( 'section', 'invoice_cancellations', $base ) ),
            array( __( 'Packing slip settings', 'tools-for-woocommerce' ), self::settings_url( 'packing_slips', add_query_arg( 'section', 'packing_slips', $base ) ) ),
        );
        echo '<nav class="ddw-twc-pdf-links" aria-label="' . esc_attr__( 'Germanized document settings', 'tools-for-woocommerce' ) . '"><strong>' . esc_html__( 'Germanized settings:', 'tools-for-woocommerce' ) . '</strong> ';
        foreach ( $links as [ $label, $url ] ) { echo '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>'; }
        echo '</nav>';
    }

    /** Render read-only preview separately from template changes and optional email transfer. @return void */
    public static function actions(): void {
        $messages = array(
            'copy' => __( 'A new draft copy was created. The default template is unchanged.', 'tools-for-woocommerce' ),
            'apply' => __( 'Design saved in this draft copy. It was not published or selected as the default.', 'tools-for-woocommerce' ),
            'mail' => __( 'Branding copied into the email draft. Published emails are unchanged.', 'tools-for-woocommerce' ),
            'from-mail' => __( 'Email branding copied into the saved PDF design settings. No PDF template was changed.', 'tools-for-woocommerce' ),
        );
        $result = isset( $_GET['pdf-result'] ) && is_string( $_GET['pdf-result'] ) ? sanitize_key( wp_unslash( $_GET['pdf-result'] ) ) : '';
        if ( isset( $messages[$result] ) ) { echo '<div class="notice notice-success inline" role="status"><p>' . esc_html( $messages[$result] ) . '</p></div>'; }
        if ( self::available() && DDW_TWC_Commerce::enabled( 'pdf_enabled' ) ) { self::template_actions(); }
        if ( class_exists( 'DDW_TWC_Email_Designer', false ) && defined( 'WC_VERSION' ) ) { self::branding_actions(); }
    }

    /** Render a native template picker and the safe preview card. @return void */
    private static function template_actions(): void {
        $templates = sab_get_document_templates( array( 'invoice', 'invoice_cancellation', 'packing_slip' ), true, array( 'posts_per_page' => 100 ) );
        $requested = isset( $_GET['pdf-template'] ) && is_scalar( $_GET['pdf-template'] ) ? absint( $_GET['pdf-template'] ) : 0;
        $selected_template = null;
        echo '<section class="ddw-twc-pdf-panel" aria-labelledby="ddw-twc-pdf-view"><div class="ddw-twc-pdf-panel-heading"><h3 id="ddw-twc-pdf-view">' . esc_html__( 'View a PDF', 'tools-for-woocommerce' ) . '</h3><span class="ddw-twc-pdf-readonly">' . esc_html__( 'View only · no changes', 'tools-for-woocommerce' ) . '</span></div><p>' . esc_html__( 'Choose a template to view with sample data. This does not change a template or create an invoice.', 'tools-for-woocommerce' ) . '</p>';
        echo '<form class="ddw-twc-pdf-picker" method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '"><input type="hidden" name="page" value="tools-for-woocommerce"><input type="hidden" name="tab" value="pdf"><label for="tfwc-pdf-template">' . esc_html__( 'Document template', 'tools-for-woocommerce' ) . '</label><div><select id="tfwc-pdf-template" name="pdf-template">';
        foreach ( $templates as $template ) {
            if ( ! $template || ! current_user_can( 'edit_post', $template->get_id() ) ) { continue; }
            if ( ! $selected_template || $requested === $template->get_id() ) { $selected_template = $template; }
            echo '<option value="' . esc_attr( $template->get_id() ) . '" ' . selected( $requested, $template->get_id(), false ) . '>' . esc_html( $template->get_title() . ' (#' . $template->get_id() . ')' ) . '</option>';
        }
        echo '</select> <button class="button">' . esc_html__( 'Show selection', 'tools-for-woocommerce' ) . '</button></div><p class="description">' . esc_html__( 'Selecting a template does not activate it or change the default.', 'tools-for-woocommerce' ) . '</p></form>';
        if ( ! $selected_template ) { echo '<p>' . esc_html__( 'No editable document templates are available. Open the Germanized settings to set up a native template first.', 'tools-for-woocommerce' ) . '</p></section>'; return; }
        $template = $selected_template;
        $id = $template->get_id();
        $owned = (bool) get_post_meta( $id, '_ddw_twc_pdf_source', true );
        $draft = in_array( $template->get_status(), array( 'draft', 'auto-draft' ), true );
        echo '<div class="ddw-twc-pdf-selection"><strong>' . esc_html( $template->get_title() ) . '</strong> <span class="ddw-twc-pdf-status">' . esc_html( $draft ? __( 'Draft', 'tools-for-woocommerce' ) : __( 'Published', 'tools-for-woocommerce' ) ) . '</span>';
        if ( function_exists( 'sab_get_default_document_template' ) ) {
            $default = sab_get_default_document_template( $template->get_document_type() );
            if ( $default && ! $draft && $default->get_id() === $id ) { echo ' <span class="ddw-twc-pdf-status">' . esc_html__( 'Default for this document type', 'tools-for-woocommerce' ) . '</span>'; }
        }
        echo '</div><div class="ddw-twc-pdf-preview-grid"><div><h4>' . esc_html__( 'Saved template', 'tools-for-woocommerce' ) . '</h4><p>' . esc_html__( 'Shows the selected template as saved, with sample data. Opens in a new tab.', 'tools-for-woocommerce' ) . '</p>';
        self::template_form( $id );
        echo '<button class="button button-primary" name="operation" value="preview-template" formtarget="_blank">' . esc_html__( 'Open PDF preview ↗', 'tools-for-woocommerce' ) . '</button></form></div><div><h4>' . esc_html__( 'Try the saved TfWC design', 'tools-for-woocommerce' ) . '</h4><p>' . esc_html__( 'Shows how the saved logo, colors and layout above would look on this template. Save changes above first. Nothing is applied to the template.', 'tools-for-woocommerce' ) . '</p>';
        self::template_form( $id );
        echo '<button class="button" name="operation" value="preview" formtarget="_blank">' . esc_html__( 'Preview with TfWC design ↗', 'tools-for-woocommerce' ) . '</button></form></div></div></section>';
        echo '<section class="ddw-twc-pdf-panel" aria-labelledby="ddw-twc-pdf-edit"><h3 id="ddw-twc-pdf-edit">' . esc_html__( 'Create and edit a template copy', 'tools-for-woocommerce' ) . '</h3><p>' . esc_html__( 'Create a new draft copy to make changes. This keeps the selected template and its default assignment unchanged.', 'tools-for-woocommerce' ) . '</p>';
        self::template_form( $id );
        echo '<button class="button" name="operation" value="copy">' . esc_html__( 'Create new template copy', 'tools-for-woocommerce' ) . '</button></form>';
        if ( $owned && 'draft' === $template->get_status() ) {
            self::template_form( $id );
            /* translators: %s: Selected draft template title. */
            $confirm = sprintf( __( 'Replace the logo, colors, font style, page margins and table spacing in the draft "%s" with the saved TfWC design? This changes only this draft copy.', 'tools-for-woocommerce' ), $template->get_title() );
            echo '<p>' . esc_html__( 'Apply saves the design values above in this draft copy. It does not publish the copy or select it as the default.', 'tools-for-woocommerce' ) . '</p><button class="button" name="operation" value="apply" data-confirm="' . esc_attr( $confirm ) . '">' . esc_html__( 'Apply TfWC design to this draft', 'tools-for-woocommerce' ) . '</button></form>';
        } else {
            echo '<p class="description">' . esc_html__( 'To apply TfWC design values, create a draft copy first. Original and published templates are protected here.', 'tools-for-woocommerce' ) . '</p>';
        }
        echo '<p><a href="' . esc_url( $template->get_edit_url() ) . '" target="_blank" rel="noopener">' . esc_html__( 'Open Germanized template editor ↗', 'tools-for-woocommerce' ) . '</a></p><p class="description">' . esc_html__( 'The editor opens in a new tab. Changes there take effect when you save them. Publish and choose the default there only after reviewing every page. Archived PDFs are not regenerated.', 'tools-for-woocommerce' ) . '</p></section>';
    }

    /** Render two explicitly confirmed, optional branding transfers. @return void */
    private static function branding_actions(): void {
        $revision = hash( 'sha256', serialize( array( DDW_TWC_Email_Designer::export_state(), self::profile() ) ) );
        echo '<details class="ddw-twc-pdf-panel ddw-twc-pdf-transfer"><summary>' . esc_html__( 'Optional: share branding with emails', 'tools-for-woocommerce' ) . '</summary><p>' . esc_html__( 'These actions replace saved design values. Email texts, PDF fields and published email designs are not changed.', 'tools-for-woocommerce' ) . '</p><div class="ddw-twc-pdf-preview-grid"><div><h4>' . esc_html__( 'Email design → PDF design settings', 'tools-for-woocommerce' ) . '</h4><p>' . esc_html__( 'Replaces the saved accent color, text color and font style above with the current email design. A locally available PNG/JPEG logo is also copied. No PDF template is changed.', 'tools-for-woocommerce' ) . '</p>';
        self::form_start();
        echo '<input type="hidden" name="revision" value="' . esc_attr( $revision ) . '"><button class="button" name="operation" value="from-mail" data-confirm="' . esc_attr__( 'Replace the saved PDF design colors and font style with the current email design? Its logo will also be copied when a local PNG/JPEG is available. Existing PDF templates are not changed.', 'tools-for-woocommerce' ) . '">' . esc_html__( 'Copy email branding to PDF settings', 'tools-for-woocommerce' ) . '</button></form></div><div><h4>' . esc_html__( 'PDF design settings → email draft', 'tools-for-woocommerce' ) . '</h4><p>' . esc_html__( 'Replaces the email draft’s accent color, text color and font style with the saved values above. The selected logo is also copied. Review the result in the Email Designer before publishing.', 'tools-for-woocommerce' ) . '</p>';
        self::form_start();
        echo '<input type="hidden" name="revision" value="' . esc_attr( $revision ) . '"><button class="button" name="operation" value="mail" data-confirm="' . esc_attr__( 'Replace the email draft’s colors and font style with the saved PDF design values? The selected logo will also be copied. The published email design is unchanged.', 'tools-for-woocommerce' ) . '">' . esc_html__( 'Copy PDF branding to email draft', 'tools-for-woocommerce' ) . '</button></form><p><a href="' . esc_url( DDW_TWC_Email_Designer::url() ) . '">' . esc_html__( 'Open Email Designer', 'tools-for-woocommerce' ) . '</a></p></div></div><noscript><p>' . esc_html__( 'Enable JavaScript to confirm these changes. Without confirmation, no transfer is performed.', 'tools-for-woocommerce' ) . '</p></noscript></details>';
    }

    /** Open an authenticated form for a selected native template. @param int $id Template ID. @return void */
    private static function template_form( int $id ): void {
        self::form_start();
        echo '<input type="hidden" name="template" value="' . esc_attr( $id ) . '"><input type="hidden" name="revision" value="' . esc_attr( self::revision( $id ) ) . '">';
    }

    /** Open a small CSRF-protected action form. @return void */
    private static function form_start(): void {
        echo '<form class="ddw-twc-pdf-action" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ddw_twc_pdf_design"><input type="hidden" name="confirmed" value="0">';
        wp_nonce_field( 'ddw_twc_pdf_design' );
    }
}
