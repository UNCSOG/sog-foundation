<?php
/**
 * Plugin Name: SOG SAML Conf 2027
 * Version: 0.1.0
 * Description: Auto provision users from SAML, adds apps team as admins
 * Author: Matias Silva
 * Text Domain: sog-saml-conf-2027
 * Requires at least: 6.4
 * Requires PHP: 8.3
 * Requires Plugins: wp-saml-auth
 *
 * @package SogSamlConf2027
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SOG_SAML_CONF_2027_PLUGIN_FILE', __FILE__ );
define( 'SOG_SAML_CONF_2027_MIN_WP_VERSION', '6.4' );
define( 'SOG_SAML_CONF_2027_MIN_WP_SAML_AUTH_VERSION', '2.3.4' );

// Load plugin classes directly. The plugin has no runtime Composer dependencies,
// so it must never require a generated vendor/ directory at runtime.
require_once __DIR__ . '/src/RequirementsResult.php';
require_once __DIR__ . '/src/Requirements.php';
require_once __DIR__ . '/src/Environment.php';
require_once __DIR__ . '/src/SamlConfiguration.php';
require_once __DIR__ . '/src/Admins.php';
require_once __DIR__ . '/src/Plugin.php';

/**
 * Runtime diagnostic codes.
 *
 * @var string[] $sog_saml_conf_2027_errors
 */
$sog_saml_conf_2027_errors = array();

/**
 * Convert a diagnostic code into a translatable administrator message.
 *
 * @param string $code Diagnostic code.
 * @return string
 */
function sog_saml_conf_2027_issue_message( string $code ): string {
	$messages = array(
		/* translators: %s: Minimum WordPress version. */
		'old_wordpress'                    => sprintf( __( 'SOG SAML Conf 2027 requires WordPress %s or newer.', 'sog-saml-conf-2027' ), SOG_SAML_CONF_2027_MIN_WP_VERSION ),
		'missing_wp_saml_auth'             => __( 'SOG SAML Conf requires the WP SAML Auth plugin to be installed and active.', 'sog-saml-conf-2027' ),
		'missing_wp_saml_auth_api'         => __( 'WP SAML Auth is active but its expected configuration API is unavailable.', 'sog-saml-conf-2027' ),
		'unknown_wp_saml_auth_version'     => __( 'SOG SAML Conf could not determine the installed WP SAML Auth version.', 'sog-saml-conf-2027' ),
		/* translators: %s: Minimum WP SAML Auth version. */
		'old_wp_saml_auth'                 => sprintf( __( 'SOG SAML Conf requires WP SAML Auth %s or newer.', 'sog-saml-conf-2027' ), SOG_SAML_CONF_2027_MIN_WP_SAML_AUTH_VERSION ),
		'unknown_environment'              => __( 'SOG SAML Conf could not identify a supported DDEV or Pantheon environment. SAML initialization and local administrator activation are disabled.', 'sog-saml-conf-2027' ),
		'conflicting_environment'          => __( 'SOG SAML Conf found conflicting DDEV and Pantheon environment indicators. SAML initialization and local administrator activation are disabled.', 'sog-saml-conf-2027' ),
		'unsupported_pantheon_environment' => __( 'SOG SAML Conf found an unsupported Pantheon environment. Expected dev, test, or live.', 'sog-saml-conf-2027' ),
		'invalid_pantheon_site'            => __( 'SOG SAML Conf requires a valid Pantheon site name containing only letters, numbers, and hyphens.', 'sog-saml-conf-2027' ),
	);

	return isset( $messages[ $code ] ) ? $messages[ $code ] : __( 'SOG SAML Conf encountered an unknown configuration error.', 'sog-saml-conf-2027' );
}

/**
 * Add an error for administrative display and operational logging.
 *
 * @param string $code Diagnostic code.
 */
function sog_saml_conf_2027_add_error( string $code ): void {
	global $sog_saml_conf_2027_errors;

	if ( ! in_array( $code, $sog_saml_conf_2027_errors, true ) ) {
		$sog_saml_conf_2027_errors[] = $code;
	}

	$message = sog_saml_conf_2027_issue_message( $code );
	if ( function_exists( 'wp_trigger_error' ) ) {
		wp_trigger_error( __FUNCTION__, $message, E_USER_WARNING );
	} else {
		trigger_error( esc_html( $message ), E_USER_WARNING ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_trigger_error
	}
}

/** Render capability-gated configuration notices. */
function sog_saml_conf_2027_admin_notices(): void {
	global $sog_saml_conf_2027_errors;

	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	foreach ( $sog_saml_conf_2027_errors as $code ) {
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html( sog_saml_conf_2027_issue_message( $code ) )
		);
	}
}

/**
 * Return WordPress version errors.
 *
 * The PHP minimum is enforced by WordPress itself through the plugin's
 * Requires PHP header, which blocks activation on older runtimes.
 *
 * @return string[]
 */
function sog_saml_conf_2027_platform_errors(): array {
	global $wp_version;

	$errors = array();
	if ( version_compare( (string) $wp_version, SOG_SAML_CONF_2027_MIN_WP_VERSION, '<' ) ) {
		$errors[] = 'old_wordpress';
	}

	return $errors;
}

/**
 * Return all currently detectable requirement errors.
 *
 * @param SogSamlConf2027\RequirementsResult|null $requirements Already-checked requirements, if any.
 * @param SogSamlConf2027\Environment|null        $environment  Already-resolved environment, if any.
 * @return string[]
 */
function sog_saml_conf_2027_detect_errors( ?SogSamlConf2027\RequirementsResult $requirements = null, ?SogSamlConf2027\Environment $environment = null ): array {
	$requirements = $requirements ?? SogSamlConf2027\Requirements::check();
	$environment  = $environment ?? SogSamlConf2027\Environment::detect();
	$errors       = array_merge( sog_saml_conf_2027_platform_errors(), $requirements->get_errors() );
	if ( ! $environment->is_valid() ) {
		$errors[] = $environment->get_error_code();
	}

	return array_values( array_unique( $errors ) );
}

/** Stop activation when required runtime conditions are unavailable. */
function sog_saml_conf_2027_validate_activation(): void {
	$errors = sog_saml_conf_2027_detect_errors();
	if ( array() === $errors ) {
		return;
	}

	$messages = array_map( 'sog_saml_conf_2027_issue_message', $errors );
	wp_die(
		wp_kses_post( implode( '<br>', $messages ) ),
		esc_html__( 'SOG SAML Conf activation failed', 'sog-saml-conf-2027' ),
		array( 'back_link' => true )
	);
}

/**
 * Register direct Site Health prerequisite tests.
 *
 * @param array<string, array<string, mixed>> $tests Existing tests.
 * @return array<string, array<string, mixed>>
 */
function sog_saml_conf_2027_register_site_health_tests( array $tests ): array {
	$tests['direct']['sog_saml_conf_2027_prerequisites'] = array(
		'label' => __( 'SOG SAML Conf prerequisites', 'sog-saml-conf-2027' ),
		'test'  => 'sog_saml_conf_2027_site_health_result',
	);
	return $tests;
}

/**
 * Return the Site Health result for plugin prerequisites.
 *
 * @return array<string, mixed>
 */
function sog_saml_conf_2027_site_health_result(): array {
	$errors = sog_saml_conf_2027_detect_errors();
	$good   = array() === $errors;

	return array(
		'label'       => $good ? __( 'SOG SAML Conf prerequisites are available', 'sog-saml-conf-2027' ) : __( 'SOG SAML Conf prerequisites need attention', 'sog-saml-conf-2027' ),
		'status'      => $good ? 'good' : 'critical',
		'badge'       => array(
			'label' => __( 'Security', 'sog-saml-conf-2027' ),
			'color' => 'blue',
		),
		'description' => $good
			? '<p>' . esc_html__( 'The environment and SAML dependency checks passed.', 'sog-saml-conf-2027' ) . '</p>'
			: '<p>' . esc_html( implode( ' ', array_map( 'sog_saml_conf_2027_issue_message', $errors ) ) ) . '</p>',
		'test'        => 'sog_saml_conf_2027_prerequisites',
	);
}

/** Bootstrap the plugin after all active plugins have loaded. */
function sog_saml_conf_2027_bootstrap(): void {
	$platform_errors = sog_saml_conf_2027_platform_errors();
	foreach ( $platform_errors as $error ) {
		sog_saml_conf_2027_add_error( $error );
	}
	if ( array() !== $platform_errors ) {
		return;
	}

	$requirements = SogSamlConf2027\Requirements::check();
	$environment  = SogSamlConf2027\Environment::detect();

	foreach ( sog_saml_conf_2027_detect_errors( $requirements, $environment ) as $error ) {
		sog_saml_conf_2027_add_error( $error );
	}

	$plugin = new SogSamlConf2027\Plugin( SogSamlConf2027\Admins::get(), $environment );
	$plugin->register_hooks( $requirements->is_valid() );
}

register_activation_hook( __FILE__, 'sog_saml_conf_2027_validate_activation' );
add_action( 'admin_notices', 'sog_saml_conf_2027_admin_notices' );
add_filter( 'site_status_tests', 'sog_saml_conf_2027_register_site_health_tests' );
add_action( 'plugins_loaded', 'sog_saml_conf_2027_bootstrap', 20 );
