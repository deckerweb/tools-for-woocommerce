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
        add_filter( 'render_block_storeabill/document-title', array( self::class, 'title' ) );
        add_filter( 'storeabill_mpdf_setup_args', array( self::class, 'pdf_args' ), 10, 3 );
        add_action( 'storeabill_document_enqueue_scripts', array( self::class, 'styles' ), 100 );
    }

    /** Load the native media picker only on this module's settings screen. @param string $hook Current admin screen. @return void */
    public static function assets( string $hook ): void {
        if ( ! str_contains( $hook, 'tools-for-woocommerce' ) || ! isset( $_GET['tab'] ) || 'pdf' !== $_GET['tab'] ) { return; }
        wp_enqueue_media();
        wp_enqueue_script( 'ddw-twc-pdf-design', plugins_url( 'assets/germanized-pdf.js', DDW_TWC_FILE ), array( 'media-views' ), DDW_TWC_VERSION, true );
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
            foreach ( $templates as $part ) { self::decorate( $part, $profile ); if ( ! $part->save() || get_post_field( 'post_content', $part->get_id() ) !== $part->get_content( 'edit' ) ) { return new WP_Error( 'tfwc_pdf_save', __( 'Could not save the PDF design. Review the draft before using it.', 'tools-for-woocommerce' ) ); } }
            update_post_meta( $id, self::META, $profile );
            if ( get_post_meta( $id, self::META, true ) !== $profile ) { return new WP_Error( 'tfwc_pdf_save', __( 'Could not save the PDF design. Review the draft before using it.', 'tools-for-woocommerce' ) ); }
            return $id;
        } );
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
        if ( 'mail' === $operation ) {
            $result = self::mail_draft( $revision );
        } elseif ( 'from-mail' === $operation ) {
            $result = self::from_mail( $revision );
        } elseif ( 'preview' === $operation ) {
            $template = self::template( $id );
            $profile = self::profile();
            $valid = self::valid_logo( $profile );
            $renderable = ! is_wp_error( $template ) && is_file( sab_locate_template( str_replace( '_', '-', $template->get_document_type() ) . '/page.php' ) ) && ( 'packing_slip' !== $template->get_document_type() || function_exists( 'wc_stc_get_shipment' ) );
            if ( $renderable && ! is_wp_error( $template ) && ! is_wp_error( $valid ) && DDW_TWC_Commerce::enabled( 'pdf_enabled' ) && hash_equals( self::revision( $id ), $revision ) ) {
                $preview = sab_get_document_preview( $template->get_document_type(), false );
                if ( $preview && is_callable( array( $preview, 'set_template' ) ) ) {
                    $template = clone $template;
                    self::decorate( $template, $profile );
                    if ( $template->has_custom_first_page() ) { self::decorate( $template->get_first_page(), $profile ); }
                    $preview->set_template( $template );
                    self::$preview_profile = $profile;
                    sab_maybe_define_constant( 'SAB_IS_EDITOR_PREVIEW', false );
                    $result = $preview->preview();
                    if ( ! is_wp_error( $result ) ) { exit; }
                }
            }
            $result = new WP_Error( 'tfwc_pdf_preview', __( 'The PDF preview is unavailable. Save the profile and check that the required native document features and, for packing slips, Shiptastic are enabled.', 'tools-for-woocommerce' ) );
        } else { $result = self::change( $operation, $id, $revision ); }
        if ( is_wp_error( $result ) ) { wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 409 ) ); }
        wp_safe_redirect( add_query_arg( array( 'pdf-result' => 'saved', 'pdf-template' => is_int( $result ) ? $result : $id ), self::url() ) );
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

    /** Render standalone forms after the ordinary settings form, never nested. @return void */
    public static function actions(): void {
        if ( isset( $_GET['pdf-result'] ) && 'saved' === $_GET['pdf-result'] ) { echo '<div class="notice notice-success inline" role="status"><p>' . esc_html__( 'Changes saved. Review the draft before publishing.', 'tools-for-woocommerce' ) . '</p></div>'; }
        echo '<h3>' . esc_html__( 'Review and transfer', 'tools-for-woocommerce' ) . '</h3><p>' . esc_html__( 'Save the profile above first. Create a draft copy, preview it, then apply the saved design. Publish and select the default only in the native editor after checking. Archived PDFs are not regenerated.', 'tools-for-woocommerce' ) . '</p>';
        if ( class_exists( 'DDW_TWC_Email_Designer', false ) && defined( 'WC_VERSION' ) ) {
            self::form_start();
            echo '<input type="hidden" name="revision" value="' . esc_attr( hash( 'sha256', serialize( array( DDW_TWC_Email_Designer::export_state(), self::profile() ) ) ) ) . '">';
            echo '<button class="button" name="operation" value="mail">' . esc_html__( 'Transfer branding to email draft', 'tools-for-woocommerce' ) . '</button> <button class="button" name="operation" value="from-mail">' . esc_html__( 'Use email branding for this profile', 'tools-for-woocommerce' ) . '</button></form><p class="description">' . esc_html__( 'The published email design stays unchanged. Review and publish the draft in the Email Designer.', 'tools-for-woocommerce' ) . '</p>';
        }
        if ( ! self::available() || ! DDW_TWC_Commerce::enabled( 'pdf_enabled' ) ) { return; }
        $templates = sab_get_document_templates( array( 'invoice', 'invoice_cancellation', 'packing_slip' ), true, array( 'posts_per_page' => 100 ) );
        $requested = isset( $_GET['pdf-template'] ) && is_scalar( $_GET['pdf-template'] ) ? absint( $_GET['pdf-template'] ) : 0;
        $selected_template = null;
        echo '<form method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '"><input type="hidden" name="page" value="tools-for-woocommerce"><input type="hidden" name="tab" value="pdf"><label for="tfwc-pdf-template">' . esc_html__( 'Document template', 'tools-for-woocommerce' ) . '</label> <select id="tfwc-pdf-template" name="pdf-template">';
        foreach ( $templates as $template ) {
            if ( ! $template || ! current_user_can( 'edit_post', $template->get_id() ) ) { continue; }
            if ( ! $selected_template || $requested === $template->get_id() ) { $selected_template = $template; }
            echo '<option value="' . esc_attr( $template->get_id() ) . '" ' . selected( $requested, $template->get_id(), false ) . '>' . esc_html( $template->get_title() . ' (#' . $template->get_id() . ')' ) . '</option>';
        }
        echo '</select> <button class="button">' . esc_html__( 'Select template', 'tools-for-woocommerce' ) . '</button></form>';
        if ( $selected_template ) {
            $template = $selected_template;
            $id = $template->get_id();
            $owned = (bool) get_post_meta( $id, '_ddw_twc_pdf_source', true );
            echo '<h4>' . esc_html( $template->get_title() ) . ' · ' . esc_html( 'draft' === $template->get_status() ? __( 'Draft', 'tools-for-woocommerce' ) : __( 'Published', 'tools-for-woocommerce' ) ) . '</h4>';
            self::form_start();
            echo '<input type="hidden" name="template" value="' . esc_attr( $id ) . '"><input type="hidden" name="revision" value="' . esc_attr( self::revision( $id ) ) . '">';
            echo '<button class="button" name="operation" value="copy">' . esc_html__( 'Create draft copy', 'tools-for-woocommerce' ) . '</button> <button class="button" name="operation" value="preview" formtarget="_blank">' . esc_html__( 'Preview saved profile as PDF', 'tools-for-woocommerce' ) . '</button> ';
            if ( $owned && 'draft' === $template->get_status() ) { echo '<button class="button button-secondary" name="operation" value="apply">' . esc_html__( 'Apply to this draft copy', 'tools-for-woocommerce' ) . '</button> '; }
            echo '<a href="' . esc_url( $template->get_edit_url() ) . '">' . esc_html__( 'Open native editor', 'tools-for-woocommerce' ) . '</a></form>';
        }
    }

    /** Open a small CSRF-protected action form. @return void */
    private static function form_start(): void {
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ddw_twc_pdf_design">';
        wp_nonce_field( 'ddw_twc_pdf_design' );
    }
}
