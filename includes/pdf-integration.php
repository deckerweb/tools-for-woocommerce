<?php
/** Read WP Overnight document settings without generating attachments. */
defined( 'ABSPATH' ) || exit;

final class DDW_TWC_PDF_Integration {
    public static function settings_url( string $document = '' ): string {
        $pdf = function_exists( 'WPO_WCPDF' ) ? WPO_WCPDF() : null;
        $settings = $pdf->settings ?? null;
        if ( ! is_callable( array( $settings, 'user_can_manage_settings' ) ) || ! $settings->user_can_manage_settings() ) {
            return '';
        }

        $args = array( 'page' => 'wpo_wcpdf_options_page', 'tab' => 'documents' );
        if ( '' !== $document ) { $args['section'] = $document; }
        return add_query_arg( $args, admin_url( 'admin.php' ) );
    }

    /** Index configured PDF attachments by WooCommerce email ID. */
    public static function attachments(): array {
        if ( ! self::settings_url() ) { return array(); }

        $registry = WPO_WCPDF()->documents ?? null;
        if ( ! is_callable( array( $registry, 'get_documents' ) ) ) { return array(); }

        $attachments = array();
        foreach ( $registry->get_documents( 'enabled' ) as $document ) {
            if ( ! is_callable( array( $document, 'get_attach_to_email_ids' ) ) ) { continue; }

            $type = $document->get_type();
            if ( 'packing-slip' === $type && ! function_exists( 'WPO_WCPDF_Pro' ) ) { continue; }
            $entry = array( 'title' => wp_strip_all_tags( $document->get_title() ), 'url' => self::settings_url( $type ) );
            foreach ( $document->get_attach_to_email_ids( 'pdf' ) as $email_id ) {
                if ( ! is_string( $email_id ) || '' === $email_id ) { continue; }
                if ( in_array( $email_id, array( 'completed', 'processing' ), true ) ) {
                    $email_id = 'customer_' . $email_id . '_order';
                }
                $attachments[$email_id][] = $entry;
            }
        }
        return $attachments;
    }
}
