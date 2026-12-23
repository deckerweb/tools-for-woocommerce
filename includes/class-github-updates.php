<?php
/**
 * Integrate the shared deckerweb updater with plugin-scoped safeguards.
 *
 * @package ToolsForWooCommerce
 */

namespace Deckerweb\ToolsForWooCommerce;

defined( 'ABSPATH' ) || exit;

/** Configure shared update artwork and isolate plugin-specific safeguards. */
final class GitHubUpdates {
	/** Public release repository; never taken from user input. */
	private const REPOSITORY = 'https://github.com/deckerweb/tools-for-woocommerce';

	/** Register after WordPress initializes translations. @return void */
	public function register(): void {
		add_action( 'init', array( $this, 'boot' ) );
		add_filter( 'plugin_row_meta', array( $this, 'details_link' ), 10, 3 );
        add_filter( 'plugin_row_meta', array( $this, 'newsletter_link' ), 20, 2 );
		add_filter( 'plugins_api', array( $this, 'details' ), 21, 3 );
	}

    /** Add the locale-specific project newsletter without replacing native plugin links. */
    public function newsletter_link( array $links, string $file ): array {
        if ( plugin_basename( DDW_TWC_FILE ) === $file ) {
            $lang = str_starts_with( determine_locale(), 'de' ) ? 'de' : 'en';
            $url = 'https://deckerwebplugins.com/' . $lang . '/newsletter/?source=tools-for-woocommerce&platform=website&lang=' . $lang;
            $links[] = '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Newsletter', 'tools-for-woocommerce' ) . '</a>';
        }
        return $links;
    }

	/** Use the native WordPress modal for the installed plugin. */
	public function details_link( array $links, string $file, array $data ): array {
		if ( plugin_basename( DDW_TWC_FILE ) !== $file || ! current_user_can( 'install_plugins' ) || isset( $data['slug'] ) ) {
			return $links;
		}

		$url = network_admin_url( 'plugin-install.php?tab=plugin-information&plugin=tools-for-woocommerce&TB_iframe=true&width=600&height=550' );
		$link = sprintf(
			'<a href="%s" class="thickbox open-plugin-details-modal" aria-label="%s" data-title="Tools for WooCommerce">%s</a>',
			esc_url( $url ),
			esc_attr( sprintf( __( 'More information about %s' ), 'Tools for WooCommerce' ) ),
			esc_html__( 'View details' )
		);

		if ( ! empty( $data['PluginURI'] ) ) {
			foreach ( $links as $index => $meta ) {
				if ( str_contains( $meta, 'href="' . esc_url( $data['PluginURI'] ) . '"' ) ) {
					$links[ $index ] = $link;
					return $links;
				}
			}
		}
		$links[] = $link;
		return $links;
	}

	/** Use the bundled description and changelog, including without release metadata. */
	public function details( $response, string $action, $args ) {
		if ( 'plugin_information' !== $action || 'tools-for-woocommerce' !== ( $args->slug ?? '' ) ) {
			return $response;
		}

		$headers = get_plugin_data( DDW_TWC_FILE, false );
		$filename = str_starts_with( determine_locale(), 'de_' ) ? 'changelog-de.txt' : 'changelog.txt';
		$changelog = file_get_contents( dirname( DDW_TWC_FILE ) . '/docs/' . $filename );
		$info = is_object( $response ) && ! is_wp_error( $response ) ? clone $response : (object) array(
			'name'    => $headers['Name'],
			'slug'    => 'tools-for-woocommerce',
			'version' => $headers['Version'],
			'author'  => $headers['Author'],
		);
		$info->homepage = $headers['PluginURI'];
		$info->banners  = $this->artwork()['banners'];
		$info->sections = array(
			'description' => esc_html( $headers['Description'] ),
			'changelog'   => wpautop( nl2br( esc_html( (string) $changelog ), false ) ),
		);
		return $info;
	}

	/** Load the shared versioned class once, including beside other deckerweb plugins. @return void */
	public function boot(): void {
		$updater_class = require __DIR__ . '/deckerweb-github-release-updater-v2.php';
		try {
			$supports_translation = defined( $updater_class . '::SUPPORTS_HOST_TRANSLATIONS' );
			$translator = require dirname( DDW_TWC_FILE ) . '/' . 'includes/updater-translations.php';
			if ( ! $supports_translation ) {
				add_action( 'admin_notices', static function(): void {
					$screen = get_current_screen();
					if ( current_user_can( 'update_plugins' ) && $screen && 'settings_page_tools-for-woocommerce' === $screen->id ) {
						echo '<div class="notice notice-info"><p>' . esc_html__( 'Update the other active deckerweb plugins to use the current shared update component and translated update messages.', 'tools-for-woocommerce' ) . '</p></div>';
					}
				} );
			}
			$updater = new $updater_class(
				DDW_TWC_FILE,
				self::REPOSITORY,
				'Tools for WooCommerce',
				__( 'Modular tools for WooCommerce: store administration, email design, customers and purchases, cart notices and reports.', 'tools-for-woocommerce' ),
				$this->artwork(),
				$supports_translation ? [ 'translate' => $translator ] : []
			);
		} catch ( \InvalidArgumentException $error ) {
			// An unsupported directory must not break the admin or login design.
			return;
		}
		$updater->register();
		add_filter( 'http_request_args', array( $this, 'request_limits' ), 20, 2 );
		add_filter( 'upgrader_source_selection', array( $this, 'validate_source' ), 30, 4 );
	}

	/**
	 * Provide bundled artwork matching the current administrator's language.
	 *
	 * @return array<string,array<string,string>> WordPress icon and banner maps.
	 */
	public function artwork(): array {
		$language = 1 === preg_match( '/^de(?:_|$)/i', determine_locale() ) ? 'de-' : '';
		return array(
			'icons'   => array(
				'svg' => plugins_url( 'assets/artwork/icon.svg', DDW_TWC_FILE ),
				'1x'  => plugins_url( 'assets/artwork/icon-128x128.png', DDW_TWC_FILE ),
				'2x'  => plugins_url( 'assets/artwork/icon-256x256.png', DDW_TWC_FILE ),
			),
			'banners' => array(
				'low'  => plugins_url( 'assets/artwork/banner-' . $language . '772x250.png', DDW_TWC_FILE ),
				'high' => plugins_url( 'assets/artwork/banner-' . $language . '1544x500.png', DDW_TWC_FILE ),
			),
		);
	}

	/**
	 * Bound only this repository's metadata requests; do not change package downloads.
	 *
	 * @param array  $args WordPress HTTP arguments.
	 * @param string $url Requested URL.
	 * @return array
	 */
	public function request_limits( array $args, string $url ): array {
		if ( 'https://api.github.com/repos/deckerweb/tools-for-woocommerce/releases/latest' === $url ) {
			$args['limit_response_size'] = 512 * 1024;
			$args['timeout']             = 6;
			$args['redirection']         = 0;
			$args['sslverify']           = true;
			$args['reject_unsafe_urls']  = true;
		}
		return $args;
	}

	/**
	 * Validate the actual candidate before WordPress removes the installed plugin.
	 * Requirements in installed headers cannot describe a future release reliably.
	 *
	 * @param mixed $source Normalized directory or WP_Error from the shared updater.
	 * @param mixed $remote_source Unused extraction root.
	 * @param mixed $upgrader Unused WordPress upgrader instance.
	 * @param array $hook_extra Upgrade context.
	 * @return mixed Original source or localized WP_Error.
	 */
	public function validate_source( $source, $remote_source, $upgrader, array $hook_extra ) {
		if ( ( $hook_extra['plugin'] ?? '' ) !== plugin_basename( DDW_TWC_FILE ) || ( isset( $hook_extra['type'] ) && 'plugin' !== $hook_extra['type'] ) || ( isset( $hook_extra['action'] ) && 'update' !== $hook_extra['action'] ) || ( ! isset( $hook_extra['type'], $hook_extra['action'] ) && ! ( $upgrader instanceof \Plugin_Upgrader && true === $upgrader->bulk ) ) ) {
			return $source;
		}
		if ( is_wp_error( $source ) ) {
			$messages = array(
				'ddw_ghru_filesystem' => __( 'The update filesystem is unavailable. Please try again.', 'tools-for-woocommerce' ),
				'ddw_ghru_archive'    => __( 'The GitHub package does not contain the Tools for WooCommerce plugin file.', 'tools-for-woocommerce' ),
				'ddw_ghru_rename'     => __( 'The GitHub package could not be prepared. The installed version has been kept.', 'tools-for-woocommerce' ),
			);
			$code     = $source->get_error_code();
			return isset( $messages[ $code ] ) ? new \WP_Error( $code, $messages[ $code ], $source->get_error_data( $code ) ) : $source;
		}
		global $wp_filesystem;
		if ( ! is_string( $source ) || ! $wp_filesystem ) {
			return new \WP_Error( 'ddw_twc_update_source', __( 'The update package could not be checked.', 'tools-for-woocommerce' ) );
		}
		$main = trailingslashit( $source ) . basename( DDW_TWC_FILE );
		if ( ! $wp_filesystem->is_file( $main ) || $wp_filesystem->size( $main ) > 1024 * 1024 ) {
			return new \WP_Error( 'ddw_twc_update_source', __( 'The update package could not be checked.', 'tools-for-woocommerce' ) );
		}
		$text = $wp_filesystem->get_contents( $main );
		if ( ! is_string( $text ) ) {
			return new \WP_Error( 'ddw_twc_update_source', __( 'The update package could not be checked.', 'tools-for-woocommerce' ) );
		}
		$headers = array();
		foreach ( array( 'Plugin Name', 'Version', 'Update URI', 'Requires PHP', 'Requires at least' ) as $header ) {
			$headers[ $header ] = preg_match( '/^[ \t\/*#@]*' . preg_quote( $header, '/' ) . ':(.*)$/mi', str_replace( "\r", "\n", substr( $text, 0, 8192 ) ), $match ) ? trim( $match[1] ) : '';
		}
		if ( 'Tools for WooCommerce' !== $headers['Plugin Name'] || self::REPOSITORY !== $headers['Update URI'] || ! preg_match( '/^\d+\.\d+\.\d+(?:-rc\.?[0-9]+)?$/D', $headers['Version'] ) || version_compare( $headers['Version'], \DDW_TWC_VERSION, '<=' ) ) {
			return new \WP_Error( 'ddw_twc_update_identity', __( 'The package identity or version does not match a newer Tools for WooCommerce release.', 'tools-for-woocommerce' ) );
		}
		$current  = get_site_transient( 'update_plugins' );
		$expected = is_object( $current ) ? ( $current->response[ plugin_basename( DDW_TWC_FILE ) ]->new_version ?? '' ) : '';
		if ( ! is_string( $expected ) || '' === $expected || $headers['Version'] !== $expected ) {
			return new \WP_Error( 'ddw_twc_update_version', __( 'The package version differs from the offered update. Please check for updates again.', 'tools-for-woocommerce' ) );
		}
		foreach ( array( 'Requires PHP', 'Requires at least' ) as $header ) {
			if ( ! preg_match( '/^\d+\.\d+(?:\.\d+)?$/D', $headers[ $header ] ) ) {
				return new \WP_Error( 'ddw_twc_update_requirements', __( 'The update package has missing or invalid WordPress/PHP requirements.', 'tools-for-woocommerce' ) );
			}
		}
		if ( ! is_php_version_compatible( $headers['Requires PHP'] ) || ! is_wp_version_compatible( $headers['Requires at least'] ) ) {
			return new \WP_Error( 'ddw_twc_update_compatibility', __( 'This release requires a newer WordPress or PHP version. The installed version has been kept.', 'tools-for-woocommerce' ) );
		}
		return $source;
	}
}
