<?php
/** Read-only, administrator-only navigation to WooCommerce diagnostics. */
defined( 'ABSPATH' ) || exit;
final class DDW_TWC_System_Navigation {
    /** Restrict new diagnostic entry points to administrators with shop access. @return bool */
    public static function allowed(): bool { return current_user_can( 'manage_options' ) && current_user_can( 'manage_woocommerce' ); }

    /** Discover registered native status tabs without executing their content or tools.
     * @return array<string,array> Label, URL and optional parent key.
     */
    public static function links(): array {
        if ( ! self::allowed() ) { return array(); }
        $base = admin_url( 'admin.php?page=wc-status' );
        $tabs = apply_filters( 'woocommerce_admin_status_tabs', array( 'status' => __( 'System status', 'tools-for-woocommerce' ), 'tools' => __( 'Tools', 'tools-for-woocommerce' ), 'logs' => __( 'Logs', 'tools-for-woocommerce' ) ) );
        $links = array();
        foreach ( $tabs as $key => $label ) {
            if ( ! is_string( $key ) || ! preg_match( '/^[a-z0-9_-]+$/D', $key ) || ! is_string( $label ) ) { continue; }
            $id = 'system-' . $key;
            $links[$id] = array( wp_strip_all_tags( $label ), add_query_arg( 'tab', $key, $base ), 'system' );
            if ( 'action-scheduler' === $key && class_exists( 'ActionScheduler_Store' ) ) {
                $url = add_query_arg( 'tab', $key, $base );
                $links[$id . '-all'] = array( __( 'All', 'tools-for-woocommerce' ), $url, $id );
                foreach ( ActionScheduler::store()->get_status_labels() as $status => $name ) {
                    if ( ! is_string( $status ) || ! preg_match( '/^[a-z0-9_-]+$/D', $status ) ) { continue; }
                    $links[$id . '-' . $status] = array( wp_strip_all_tags( $name ), add_query_arg( 'status', $status, $url ), $id );
                }
                $links[$id . '-past-due'] = array( __( 'Past-due', 'tools-for-woocommerce' ), add_query_arg( 'status', 'past-due', $url ), $id );
            }
        }
        return $links;
    }

    /** Render the diagnostic card using the same authorized native link collection. @return void */
    public static function card(): void {
        if ( ! self::allowed() ) { return; }
        echo '<section class="tfwc-system-card">';
        DDW_TWC_Settings_Map::origin_badge( 'core' );
        echo '<h2><a href="' . esc_url( admin_url( 'admin.php?page=wc-status' ) ) . '">' . esc_html__( 'System & Diagnostics', 'tools-for-woocommerce' ) . '</a></h2><p>' . esc_html__( 'System report, tools, logs and scheduled actions. Administrators only.', 'tools-for-woocommerce' ) . '</p><ul>';
        $links = self::links();
        foreach ( $links as $id => $link ) {
            if ( 'system' !== $link[2] ) { continue; }
            echo '<li><a href="' . esc_url( $link[1] ) . '">' . esc_html( $link[0] ) . '</a>';
            $children = array_filter( $links, static fn( $row ) => $id === $row[2] );
            if ( $children ) {
                echo '<details><summary>' . esc_html__( 'Filtered views', 'tools-for-woocommerce' ) . '</summary><ul>';
                foreach ( $children as $child ) { echo '<li><a href="' . esc_url( $child[1] ) . '">' . esc_html( $child[0] ) . '</a></li>'; }
                echo '</ul></details>';
            }
            echo '</li>';
        }
        echo '</ul></section>';
    }
}
