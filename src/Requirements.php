<?php
/**
 * Companion plugin requirement validation.
 *
 * @package SogSamlConf2027
 */

namespace SogSamlConf2027;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Checks wp-saml-auth runtime compatibility. */
class Requirements {
	/** Check the loaded companion plugin. */
	public static function check(): RequirementsResult {
		return self::from_values(
			class_exists( 'WP_SAML_Auth' ),
			false !== has_filter( 'wp_saml_auth_option', 'wpsa_filter_option' ),
			self::find_wp_saml_auth_version()
		);
	}

	/**
	 * Build a result from discovered values. Exposed for deterministic tests.
	 *
	 * @param bool        $class_available Expected class exists.
	 * @param bool        $filter_available Expected filter exists.
	 * @param string|null $version Installed version.
	 */
	public static function from_values( bool $class_available, bool $filter_available, ?string $version ): RequirementsResult {
		$errors = array();
		if ( ! $class_available ) {
			$errors[] = 'missing_wp_saml_auth';
		}
		if ( ! $filter_available ) {
			$errors[] = 'missing_wp_saml_auth_api';
		}
		if ( null === $version || '' === $version ) {
			$errors[] = 'unknown_wp_saml_auth_version';
		} elseif ( version_compare( $version, SOG_SAML_CONF_2027_MIN_WP_SAML_AUTH_VERSION, '<' ) ) {
			$errors[] = 'old_wp_saml_auth';
		}

		return new RequirementsResult( array_values( array_unique( $errors ) ) );
	}

	/**
	 * Read the version header of the active wp-saml-auth plugin.
	 *
	 * Runs on every request, so it reads a single plugin header found through the
	 * (autoloaded) active plugin lists instead of scanning every installed plugin
	 * with get_plugins().
	 */
	private static function find_wp_saml_auth_version(): ?string {
		$plugin_file = self::find_active_plugin_file(
			(array) get_option( 'active_plugins', array() ),
			is_multisite() ? array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) : array()
		);
		if ( null === $plugin_file ) {
			return null;
		}

		$path = WP_PLUGIN_DIR . '/' . $plugin_file;
		if ( ! is_readable( $path ) ) {
			return null;
		}

		$headers = get_file_data( $path, array( 'Version' => 'Version' ), 'plugin' );
		return '' !== $headers['Version'] ? (string) $headers['Version'] : null;
	}

	/**
	 * Find wp-saml-auth's main file among active plugins. Exposed for tests.
	 *
	 * @param array<mixed> $site_plugins Site-activated plugin files.
	 * @param array<mixed> $network_plugins Network-activated plugin files.
	 */
	public static function find_active_plugin_file( array $site_plugins, array $network_plugins ): ?string {
		foreach ( array_merge( $site_plugins, $network_plugins ) as $plugin_file ) {
			if ( is_string( $plugin_file ) && 'wp-saml-auth.php' === basename( $plugin_file ) ) {
				return $plugin_file;
			}
		}

		return null;
	}
}
