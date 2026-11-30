<?php
/**
 * Dashboard updates for Chetaru plugins, which are not hosted on WordPress.org.
 *
 * CANONICAL COPY. Edit only shared/class-chetaru-plugin-updater.php — `py build-zips.py` copies it
 * into every plugin's includes/ folder (a runtime test fails if the copies drift).
 *
 * How it works: each plugin declares `Update URI: https://github.com/<REPO>` and calls
 * Chetaru_Plugin_Updater::register( __FILE__ ). WordPress (5.8+) then asks the
 * `update_plugins_github.com` filter about it during its normal update check. We answer from one
 * manifest (updates.json) attached to the latest GitHub release of REPO, which build-zips.py writes.
 * Several Chetaru plugins share this class and a single cached manifest request.
 *
 * @package Chetaru
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Chetaru_Plugin_Updater', false ) ) {

	/**
	 * Supplies update data for registered plugins from the GitHub release manifest.
	 */
	final class Chetaru_Plugin_Updater {

		/** Public GitHub repository whose releases carry the zips + updates.json. */
		const REPO = 'chetaru-digital/wordpress-custom-plugins';

		/** Hostname of every registered plugin's Update URI header. */
		const HOST = 'github.com';

		/** Site transient holding the decoded manifest (shared by all Chetaru plugins). */
		const CACHE_KEY = 'chetaru_plugin_updates';

		/** Seconds to cache a good manifest (6 hours) and a failed fetch (1 hour). */
		const CACHE_TTL = 21600;
		const ERROR_TTL = 3600;

		/** @var array<string,string> Plugin basename => slug. */
		private static $plugins = array();

		/** @var bool */
		private static $hooked = false;

		/**
		 * Register a plugin for dashboard updates. Call from the main plugin file.
		 *
		 * @param string $file The main plugin file (__FILE__).
		 */
		public static function register( $file ) {
			$basename                   = plugin_basename( (string) $file );
			self::$plugins[ $basename ] = dirname( $basename );

			if ( self::$hooked ) {
				return;
			}
			self::$hooked = true;
			add_filter( 'update_plugins_' . self::HOST, array( __CLASS__, 'check_update' ), 10, 3 );
			add_filter( 'plugins_api', array( __CLASS__, 'plugin_info' ), 20, 3 );
			// "Check again" on Dashboard → Updates and finished upgrades clear core's cache; clear ours too.
			add_action( 'delete_site_transient_update_plugins', array( __CLASS__, 'flush' ) );
		}

		/** URL of the manifest attached to the latest (non-draft, non-prerelease) release. */
		public static function manifest_url() {
			return 'https://github.com/' . self::REPO . '/releases/latest/download/updates.json';
		}

		/**
		 * Filter: update_plugins_github.com.
		 *
		 * @param mixed $update      False, or data another filter already supplied.
		 * @param mixed $plugin_data Plugin headers.
		 * @param mixed $plugin_file Plugin basename, e.g. ct-sitemap-page/ct-sitemap-page.php.
		 * @return mixed
		 */
		public static function check_update( $update, $plugin_data = array(), $plugin_file = '' ) {
			if ( ! is_string( $plugin_file ) || '' === $plugin_file ) {
				return $update;
			}
			// Active plugins registered themselves; inactive ones are recognised by their Update URI header,
			// so a deactivated Chetaru plugin still gets updates while any other Chetaru plugin is active.
			$uri = is_array( $plugin_data ) && isset( $plugin_data['UpdateURI'] ) ? (string) $plugin_data['UpdateURI'] : '';
			if ( ! isset( self::$plugins[ $plugin_file ] ) && ! self::is_our_uri( $uri ) ) {
				return $update;
			}
			$slug = dirname( $plugin_file );
			if ( '.' === $slug ) {
				return $update; // Single-file plugins are never ours.
			}
			$info = self::info( $slug );
			if ( ! $info ) {
				return $update;
			}
			// Core compares 'version' with the installed one and shows "Update now" when it is newer.
			return array(
				'slug'         => $slug,
				'version'      => $info['version'],
				'url'          => 'https://github.com/' . self::REPO,
				'package'      => $info['download_url'],
				'tested'       => $info['tested'],
				'requires'     => $info['requires'],
				'requires_php' => $info['requires_php'],
			);
		}

		/**
		 * Filter: plugins_api — fills the "View version x.y details" popup for our slugs.
		 *
		 * @param mixed $result Result so far (false = ask WordPress.org).
		 * @param mixed $action API action.
		 * @param mixed $args   Request arguments (object with ->slug).
		 * @return mixed
		 */
		public static function plugin_info( $result, $action = '', $args = null ) {
			if ( 'plugin_information' !== $action || ! is_object( $args ) || empty( $args->slug ) ) {
				return $result;
			}
			$slug = (string) $args->slug;
			if ( ! in_array( $slug, self::$plugins, true ) && ! self::is_installed_inactive( $slug ) ) {
				return $result;
			}
			$info = self::info( $slug );
			if ( ! $info ) {
				return $result;
			}
			$release = 'https://github.com/' . self::REPO . '/releases';
			if ( preg_match( '#/releases/download/([^/]+)/#', $info['download_url'], $m ) ) {
				$release .= '/tag/' . $m[1]; // Already restricted to [A-Za-z0-9._-] by info().
			}
			return (object) array(
				'name'          => $info['name'],
				'slug'          => $slug,
				'version'       => $info['version'],
				'author'        => '<a href="https://www.chetaru.com/">Chetaru Team</a>',
				'homepage'      => 'https://www.chetaru.com/',
				'requires'      => $info['requires'],
				'tested'        => $info['tested'],
				'requires_php'  => $info['requires_php'],
				'download_link' => $info['download_url'],
				'sections'      => array(
					'description' => '<p>' . esc_html( $info['description'] ) . '</p>',
					'changelog'   => '<p><a href="' . esc_url( $release ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( 'Release notes on GitHub' ) . '</a></p>',
				),
			);
		}

		/**
		 * Whether an Update URI header points at our repository.
		 *
		 * @param string $uri Header value.
		 * @return bool
		 */
		private static function is_our_uri( $uri ) {
			return '' !== $uri && untrailingslashit( strtolower( trim( $uri ) ) ) === strtolower( 'https://github.com/' . self::REPO );
		}

		/**
		 * Whether an installed (but not registered, i.e. inactive) plugin in folder $slug declares our Update URI.
		 *
		 * @param string $slug Plugin folder name.
		 * @return bool
		 */
		private static function is_installed_inactive( $slug ) {
			if ( ! function_exists( 'get_plugins' ) ) {
				return false; // Only loaded in wp-admin, which is where "View details" is requested.
			}
			foreach ( get_plugins() as $file => $data ) {
				if ( dirname( $file ) === $slug && self::is_our_uri( isset( $data['UpdateURI'] ) ? (string) $data['UpdateURI'] : '' ) ) {
					return true;
				}
			}
			return false;
		}

		/** Forget the cached manifest so the next update check fetches it again. */
		public static function flush() {
			delete_site_transient( self::CACHE_KEY );
		}

		/**
		 * Validated manifest entry for one plugin, or null.
		 *
		 * @param string $slug Plugin folder name.
		 * @return array|null
		 */
		private static function info( $slug ) {
			$manifest = self::manifest();
			$entry    = isset( $manifest[ $slug ] ) && is_array( $manifest[ $slug ] ) ? $manifest[ $slug ] : null;
			if ( ! $entry ) {
				return null;
			}
			$version = isset( $entry['version'] ) ? (string) $entry['version'] : '';
			$package = isset( $entry['download_url'] ) ? (string) $entry['download_url'] : '';
			// Only install zips from this repository's own release assets, over HTTPS.
			$prefix = 'https://github.com/' . self::REPO . '/releases/download/';
			if ( ! preg_match( '/^\d+(\.\d+){0,3}$/', $version )
				|| 0 !== strpos( $package, $prefix )
				|| ! preg_match( '#^[A-Za-z0-9][A-Za-z0-9._-]*/[A-Za-z0-9][A-Za-z0-9._-]*\.zip$#', substr( $package, strlen( $prefix ) ) ) ) {
				return null;
			}
			$ver = function ( $key ) use ( $entry ) {
				$v = isset( $entry[ $key ] ) ? (string) $entry[ $key ] : '';
				return preg_match( '/^\d+(\.\d+){0,2}$/', $v ) ? $v : '';
			};
			return array(
				'version'      => $version,
				'download_url' => $package,
				'name'         => isset( $entry['name'] ) ? sanitize_text_field( (string) $entry['name'] ) : $slug,
				'description'  => isset( $entry['description'] ) ? sanitize_text_field( (string) $entry['description'] ) : '',
				'requires'     => $ver( 'requires' ),
				'tested'       => $ver( 'tested' ),
				'requires_php' => $ver( 'requires_php' ),
			);
		}

		/**
		 * The decoded manifest, fetched at most once per CACHE_TTL for all Chetaru plugins.
		 *
		 * @return array
		 */
		private static function manifest() {
			$cached = get_site_transient( self::CACHE_KEY );
			if ( is_array( $cached ) ) {
				return $cached;
			}
			$response = wp_remote_get(
				self::manifest_url(),
				array(
					'timeout'             => 10,
					'limit_response_size' => 262144,
					'headers'             => array( 'Accept' => 'application/json' ),
				)
			);
			$data = null;
			if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
				$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
			}
			if ( ! is_array( $data ) ) {
				// Network error, missing release or bad JSON: "no update", and don't retry on every check.
				set_site_transient( self::CACHE_KEY, array(), self::ERROR_TTL );
				return array();
			}
			set_site_transient( self::CACHE_KEY, $data, self::CACHE_TTL );
			return $data;
		}
	}
}
