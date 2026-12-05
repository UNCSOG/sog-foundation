<?php
/**
 * Main plugin orchestration.
 *
 * @package SogSamlConf2027
 */

namespace SogSamlConf2027;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Registers SAML configuration and manages privileged SOG accounts. */
class Plugin {
	/**
	 * SOG administrator usernames.
	 *
	 * @var string[]
	 */
	private $sog_admins;

	/**
	 * Validated runtime environment.
	 *
	 * @var Environment
	 */
	private $environment;

	/**
	 * Environment-specific SAML options.
	 *
	 * @var array<string, mixed>
	 */
	private $saml_options = array();

	/**
	 * Store plugin dependencies.
	 *
	 * @param string[]    $sog_admins SOG administrator usernames.
	 * @param Environment $environment Validated runtime environment.
	 */
	public function __construct( array $sog_admins, Environment $environment ) {
		$this->sog_admins  = $sog_admins;
		$this->environment = $environment;
	}

	/**
	 * Register hooks appropriate for the current environment.
	 *
	 * @param bool $prerequisites_met Whether wp-saml-auth is supported.
	 */
	public function register_hooks( bool $prerequisites_met ): void {
		if ( ! $this->environment->is_valid() ) {
			add_action( 'init', array( $this, 'disable_local_admin' ) );
			return;
		}

		if ( ! $prerequisites_met ) {
			if ( $this->environment->is_pantheon() ) {
				add_action( 'init', array( $this, 'disable_local_admin' ) );
			}
			return;
		}

		$this->saml_options = ( new SamlConfiguration( $this->environment ) )->get_options();
		add_filter( 'wp_saml_auth_option', array( $this, 'filter_saml_option' ), 10, 2 );
		add_action( 'wp_saml_auth_new_user_authenticated', array( $this, 'grant_sog_admin_role' ), 10, 1 );

		if ( $this->environment->is_local() ) {
			add_action( 'init', array( $this, 'enable_local_admin' ) );
		} else {
			add_action( 'init', array( $this, 'disable_local_admin' ) );
		}
	}

	/**
	 * Supply an environment-specific wp-saml-auth option.
	 *
	 * @param mixed  $value Existing option value.
	 * @param string $option_name Option name.
	 * @return mixed
	 */
	public function filter_saml_option( $value, string $option_name ) {
		return array_key_exists( $option_name, $this->saml_options ) ? $this->saml_options[ $option_name ] : $value;
	}

	/**
	 * Grant the administrator role to allowlisted users provisioned by SAML.
	 *
	 * Hooked to wp-saml-auth's new-user action rather than user_register, so an
	 * account created any other way (self-registration, imports, other plugins)
	 * never becomes an administrator just because its username is allowlisted.
	 *
	 * @param \WP_User|false $user User created from the SAML response.
	 */
	public function grant_sog_admin_role( $user ): void {
		if ( ! $user instanceof \WP_User ) {
			$this->log_error( 'Unable to assign a SOG role because the SAML-provisioned user could not be loaded.' );
			return;
		}

		if ( in_array( $user->user_login, $this->sog_admins, true ) ) {
			$user->add_role( 'administrator' );
		}
	}

	/** Ensure the development administrator exists in a validated DDEV environment. */
	public function enable_local_admin(): void {
		$password = 'livelaughlove';
		$user     = get_user_by( 'login', 'sog_apps' );

		if ( false === $user ) {
			$user_id = wp_create_user( 'sog_apps', $password );
			if ( is_wp_error( $user_id ) ) {
				$this->log_error( 'Unable to create the local SOG administrator account.' );
				return;
			}

			$user = get_userdata( $user_id );
			if ( false === $user ) {
				$this->log_error( 'The local SOG administrator was created but could not be loaded.' );
				return;
			}

			$user->add_role( 'administrator' );
			return;
		}

		if ( ! wp_check_password( $password, $user->data->user_pass, $user->ID ) ) {
			wp_set_password( $password, $user->ID );
		}
		$user->add_role( 'administrator' );
	}

	/**
	 * Remove all roles from the local development account outside DDEV.
	 *
	 * Skips accounts that already have no roles: set_role() rewrites user meta
	 * and fires set_user_role even when nothing changes, and this runs on init.
	 */
	public function disable_local_admin(): void {
		$user = get_user_by( 'login', 'sog_apps' );
		if ( false !== $user && array() !== $user->roles ) {
			$user->set_role( '' );
		}
	}

	/**
	 * Log a fixed, non-sensitive operational error.
	 *
	 * @param string $message Error message.
	 */
	private function log_error( string $message ): void {
		wp_trigger_error( __METHOD__, $message, E_USER_WARNING );
	}
}
