<?php
/** Process/connection-owned serialization of website writes; no expiring option lease. */
defined( 'ABSPATH' ) || exit;

/** Hold a nonblocking site mutex until completion or process/connection termination. */
final class DDW_TWC_Write_Lock {
    /** @var array<string,bool> Prevent reentrant named locks on the same connection. */
    private static array $held = array();

    /** Serialize a callback without stealing an active long-running writer's lock.
     * MySQL/MariaDB release named locks on disconnect. The SQLite fallback uses an
     * OS file lock next to its database; the empty lock file must not be unlinked
     * while workers can use it, otherwise separate inodes could become parallel locks.
     * @param callable $write Website-local mutation to execute once exclusively.
     * @return mixed|WP_Error Callback result, contention, unavailable lock or failed release.
     */
    public static function run( callable $write ) {
        global $wpdb;
        $name = 'ddw_twc_' . substr( hash( 'sha256', DB_NAME . ':' . $wpdb->options ), 0, 48 );
        if ( isset( self::$held[$name] ) ) { return self::busy(); }
        $file = null;
        $sqlite = defined( 'DB_ENGINE' ) && DB_ENGINE === 'sqlite';
        if ( $sqlite ) {
            if ( ! defined( 'FQDBDIR' ) || ! is_dir( FQDBDIR ) ) { return self::unavailable(); }
            // Stable database-local identity, never a request parameter or an expiring lease.
            $file = @fopen( rtrim( FQDBDIR, '/\\' ) . '/' . $name . '.lock', 'c' );
            if ( ! is_resource( $file ) ) { return self::unavailable(); }
            if ( ! flock( $file, LOCK_EX | LOCK_NB ) ) { fclose( $file ); return self::busy(); }
        } else {
            $acquired = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $name ) );
            if ( (string) $acquired !== '1' ) { return (string) $acquired === '0' ? self::busy() : self::unavailable(); }
        }
        self::$held[$name] = true;
        $released = false;
        $release = static function () use ( $wpdb, $name, $file, &$released ): bool {
            if ( $released ) { return true; }
            $ok = is_resource( $file ) ? flock( $file, LOCK_UN ) : (string) $wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $name ) ) === '1';
            if ( $ok ) {
                if ( is_resource( $file ) ) { fclose( $file ); }
                unset( self::$held[$name] ); $released = true;
            }
            return $ok;
        };
        register_shutdown_function( static function () use ( $release ): void {
            if ( ! $release() ) { error_log( 'Tools for WooCommerce: write mutex release failed; connection/process termination is required.' ); }
        } );
        try {
            foreach ( array( 'alloptions', 'notoptions', DDW_TWC_Settings::OPTION, DDW_TWC_Email_Designer::OPTION ) as $cache_key ) { wp_cache_delete( $cache_key, 'options' ); }
            $result = $write();
        } finally {
            $released_ok = $release();
        }
        if ( ! $released_ok ) {
            error_log( 'Tools for WooCommerce: write mutex release failed; the write may already have completed.' );
            return new WP_Error( 'ddw_twc_lock_release', __( 'The save may have completed, but its lock could not be released. Reload before trying again.', 'tools-for-woocommerce' ), array( 'status' => 500 ) );
        }
        return $result;
    }

    /** @return WP_Error A nonblocking conflict, without changing another writer. */
    private static function busy(): WP_Error {
        return new WP_Error( 'ddw_twc_busy', __( 'Another save is in progress. Please try again.', 'tools-for-woocommerce' ), array( 'status' => 409 ) );
    }

    /** @return WP_Error Fail closed when this database cannot supply a mutex. */
    private static function unavailable(): WP_Error {
        return new WP_Error( 'ddw_twc_lock_unavailable', __( 'A safe save lock is unavailable. No changes were started.', 'tools-for-woocommerce' ), array( 'status' => 500 ) );
    }
}
