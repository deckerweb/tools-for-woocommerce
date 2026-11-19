<?php
// Run only against a disposable test database; this test temporarily substitutes foreign connection data.
if ( 'cli' !== PHP_SAPI || '1' !== getenv( 'TFWC_ALLOW_CONNECTION_FIXTURES' ) ) { exit( 1 ); }
$wp_load = getenv( 'TFWC_TEST_WP_LOAD' );
if ( ! $wp_load || ! is_file( $wp_load ) ) { fwrite( STDERR, "Set TFWC_TEST_WP_LOAD to the test installation's wp-load.php.\n" ); exit( 1 ); }
require $wp_load;
wp_set_current_user( 1 );
( static function (): void {
    $saved = get_option( DDW_TWC_Settings::OPTION );
    $foreign = array( get_option( 'jetpack_options' ), get_option( 'jetpack_private_options' ) );
    $n = 0;
    $check = static function ( $test, $label ) use ( &$n ): void { if ( ! $test ) { throw new RuntimeException( $label ); } ++$n; };
    try {
        $server = rest_get_server();
        $paths = array( 'verify_registration', 'remote_authorize', 'remote_provision', 'remote_register', 'remote_connect', 'connection/register', 'connection/reconnect', 'connection/authorize_url', 'user-token' );
        $routes = array();
        $calls = 0;
        $endpoint = array( 'methods' => array( 'GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE' ), 'permission_callback' => '__return_true', 'callback' => static function () use ( &$calls ) { ++$calls; return array( 'local_test_only' => true ); } );
        foreach ( $paths as $path ) { register_rest_route( 'jetpack/v4', '/' . $path, $endpoint, true ); $routes[] = '/jetpack/v4/' . $path; }
        register_rest_route( 'wc-admin', '/onboarding/plugins/jetpack-authorization-url', $endpoint, true );
        $routes[] = '/wc-admin/onboarding/plugins/jetpack-authorization-url';
        // Real REST dispatch to local-only callbacks proves restrictions run before endpoint execution.
        foreach ( array( false, true ) as $enabled ) {
            update_option( DDW_TWC_Settings::OPTION, array_replace( DDW_TWC_Settings::options(), array( 'block_wpcom_connections' => $enabled ) ) );
            foreach ( $routes as $route ) {
                foreach ( array( $route, strtoupper( $route ), str_replace( 'connection', 'ConNeCtIoN', $route ) . '/' ) as $variant ) {
                    foreach ( array( 'GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE' ) as $method ) {
                        $before = $calls;
                        $response = rest_do_request( new WP_REST_Request( $method, $variant ) );
                        $expected = $enabled ? 403 : ( str_ends_with( $variant, '/' ) ? 404 : 200 );
                        $check( $response->get_status() === $expected, "$method $variant enabled=$enabled" );
                        $check( $calls === $before + ( 200 === $expected ? 1 : 0 ), 'No blocked endpoint execution' );
                        if ( $enabled ) { $check( 'tfwc_wpcom_connection_disabled' === $response->get_data()['code'], 'Own scoped restriction' ); }
                    }
                }
            }
            $sentinel = new WP_Error( 'previous', 'Keep earlier errors.' );
            $check( $enabled || DDW_TWC_WPCom_Controls::registration( $sentinel ) === $sentinel, 'Off preserves previous result' );
            foreach ( array( '/jetpack/v4/connection', '/jetpack/v4/connection/user', '/jetpack/v4/connection/data', '/wc-admin/woocommerce-com/connection', '/wp/v2/users' ) as $path ) {
                $check( $sentinel === DDW_TWC_WPCom_Controls::rest( $sentinel, $server, new WP_REST_Request( 'POST', $path ) ), 'Unrelated request preserved ' . $path );
            }
            $url = apply_filters( 'jetpack_build_authorize_url', 'https://wordpress.com/jetpack/connect' );
            $check( $enabled ? str_starts_with( $url, admin_url( 'admin.php' ) ) : 'https://wordpress.com/jetpack/connect' === $url, 'Authorization URL' );
        }
        // Stop the actual Manager legacy authorization before roles, token parsing or remote work.
        $die_filter = static fn() => static function ( $message, $title, $args ): void { throw new RuntimeException( 'blocked-status-' . $args['response'] ); };
        add_filter( 'wp_die_handler', $die_filter );
        add_filter( 'wp_die_json_handler', $die_filter );
        try {
            ( new Automattic\Jetpack\Connection\Manager( 'woocommerce' ) )->authorize( array() );
            $check( false, 'Legacy authorization must stop' );
        } catch ( RuntimeException $e ) { $check( 'blocked-status-403' === $e->getMessage(), 'Real legacy authorization blocked' ); }
        finally { remove_filter( 'wp_die_handler', $die_filter ); remove_filter( 'wp_die_json_handler', $die_filter ); }
        $check( $foreign === array( get_option( 'jetpack_options' ), get_option( 'jetpack_private_options' ) ), 'Foreign tokens and options unchanged' );
        // Nonempty foreign data must survive both presentation switches and the connection restriction.
        $saved_jp = get_option( 'jetpack_options', null );
        $saved_private = get_option( 'jetpack_private_options', null );
        $sentinel_options = array( 'id' => 987654321, 'tfwc_test_only' => 'keep' );
        $sentinel_private = array( 'blog_token' => 'local-test-only', 'user_tokens' => array( 1 => 'local-test-only' ) );
        try {
            update_option( 'jetpack_options', $sentinel_options );
            update_option( 'jetpack_private_options', $sentinel_private );
            foreach ( array( false, true ) as $enabled ) {
                update_option( DDW_TWC_Settings::OPTION, array_replace( DDW_TWC_Settings::options(), array( 'hide_wpcom_column' => $enabled, 'hide_wpcom_prompts' => $enabled, 'block_wpcom_connections' => $enabled ) ) );
                DDW_TWC_WPCom_Controls::columns( array( 'user_jetpack' => 'Account' ) );
                DDW_TWC_WPCom_Controls::registration( null );
                DDW_TWC_WPCom_Controls::rest( null, $server, new WP_REST_Request( 'POST', '/jetpack/v4/connection/reconnect' ) );
                $check( get_option( 'jetpack_options' ) === $sentinel_options, 'Nonempty site data retained' );
                $check( get_option( 'jetpack_private_options' ) === $sentinel_private, 'Nonempty tokens retained' );
            }
        } finally {
            if ( null === $saved_jp ) { delete_option( 'jetpack_options' ); } else { update_option( 'jetpack_options', $saved_jp ); }
            if ( null === $saved_private ) { delete_option( 'jetpack_private_options' ); } else { update_option( 'jetpack_private_options', $saved_private ); }
        }
        echo "$n extended connection checks passed on WP " . $GLOBALS['wp_version'] . ' / WC ' . WC_VERSION . ".\n";
    } finally {
        update_option( DDW_TWC_Settings::OPTION, $saved );
        if ( get_option( DDW_TWC_Settings::OPTION ) !== $saved ) { throw new RuntimeException( 'Original settings were not restored' ); }
    }
} )();
