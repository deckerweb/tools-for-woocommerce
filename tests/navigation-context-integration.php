<?php
/** Regression for section getters that mutate WooCommerce's global page context. */
if ( 'cli' !== PHP_SAPI ) { exit( 1 ); }
$wp_load = getenv( 'TFWC_TEST_WP_LOAD' );
if ( ! $wp_load || ! is_file( $wp_load ) ) { fwrite( STDERR, "Set TFWC_TEST_WP_LOAD to an isolated wp-load.php.\n" ); exit( 1 ); }
require $wp_load;
wp_set_current_user( 1 );
require_once dirname( DDW_TWC_FILE ) . '/includes/quicknav.php';
require_once dirname( DDW_TWC_FILE ) . '/includes/settings-map.php';
require_once WC_ABSPATH . 'includes/admin/class-wc-admin-settings.php';
( static function (): void {
    $saved = get_option( DDW_TWC_Settings::OPTION );
    $count = 0;
    $check = static function ( $test, $label ) use ( &$count ): void { if ( ! $test ) { throw new RuntimeException( $label ); } ++$count; };
    try {
        update_option( DDW_TWC_Settings::OPTION, array_replace( DDW_TWC_Settings::options(), array( 'quicknav_enabled' => true, 'quicknav_settings' => true ) ) );
        $items = new ReflectionMethod( DDW_TWC_QuickNav::class, 'items' );
        foreach ( array( '', 'classes', 'options', 'bacs', 'webhooks', null ) as $section ) {
            $GLOBALS['current_tab'] = 'shipping'; $GLOBALS['current_section'] = $section;
            $items->invoke( null );
            $check( 'shipping' === $GLOBALS['current_tab'] && $section === $GLOBALS['current_section'], 'QuickNav preserves section ' . var_export( $section, true ) );
            DDW_TWC_Settings_Map::groups();
            $check( 'shipping' === $GLOBALS['current_tab'] && $section === $GLOBALS['current_section'], 'Overview preserves section' );
        }
        unset( $GLOBALS['current_tab'], $GLOBALS['current_section'] );
        DDW_TWC_Settings_Map::groups();
        $check( ! array_key_exists( 'current_tab', $GLOBALS ) && ! array_key_exists( 'current_section', $GLOBALS ), 'Absent context remains absent' );
        $GLOBALS['current_tab'] = 'products'; $GLOBALS['current_section'] = '';
        try {
            DDW_TWC_Settings::read_wc_navigation( static function (): void { $GLOBALS['current_tab'] = 'integration'; $GLOBALS['current_section'] = 'changed'; throw new RuntimeException( 'fixture' ); } );
        } catch ( RuntimeException $e ) { $check( 'fixture' === $e->getMessage(), 'Original exception retained' ); }
        $check( 'products' === $GLOBALS['current_tab'] && '' === $GLOBALS['current_section'], 'Context restored after exception' );
        $pages = WC_Admin_Settings::get_settings_pages();
        foreach ( $pages as $page ) {
            if ( ! is_object( $page ) || ! in_array( $page->get_id(), array( 'general', 'products', 'account', 'advanced' ), true ) ) { continue; }
            $GLOBALS['current_tab'] = $page->get_id(); $GLOBALS['current_section'] = '';
            $items->invoke( null );
            ob_start(); $page->output(); $html = ob_get_clean();
            $check( str_contains( $html, '<input' ) || str_contains( $html, 'data-wc-settings-ui' ), 'Real settings output remains present: ' . $page->get_id() );
        }
        echo "$count navigation-context checks passed on WP " . $GLOBALS['wp_version'] . ' / WC ' . WC_VERSION . ".\n";
    } finally { update_option( DDW_TWC_Settings::OPTION, $saved ); }
} )();
