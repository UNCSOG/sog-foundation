<?php
/**
 * SAML option construction.
 * 
 * Updates: Nov 20 2026 - JPC - Updated settings for Cirrus SSO system
 *
 * @package SogSamlConf2027
 */

namespace SogSamlConf2027;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Builds shared SAML defaults with small environment overrides. */
class SamlConfiguration {
	/**
	 * Validated runtime environment.
	 *
	 * @var Environment
	 */
	private $environment;

	/**
	 * Store the validated environment.
	 *
	 * @param Environment $environment Validated environment.
	 */
	public function __construct( Environment $environment ) {
		$this->environment = $environment;
	}

	/**
	 * Build options for wp-saml-auth.
	 *
	 * @return array<string, mixed>
	 */
	public function get_options(): array {
		$entity_id = $this->environment->is_local() ? home_url() : $this->environment->get_entity_id();

		return array(
			'connection_type'        => 'internal',
			'internal_config'        => array(
				'strict'  => true,
				'debug'   => defined( 'WP_DEBUG' ) && WP_DEBUG,
				'baseurl' => home_url(),
				'sp'      => array(
					'entityId'                 => $entity_id,
					'assertionConsumerService' => array(
						'url'     => home_url( '/wp-login.php?action=wp-saml-auth' ),
						'binding' => 'urn:oasis:names:tc:SAML:2.0:bindings:HTTP-POST',
					),
				),
				'idp'     => array(
					'entityId'                 => 'https://sog.unc.edu/idp',
					'singleSignOnService'      => array(
						'url'     => 'https://unc-sog.proxy.cirrusidentity.com/saml2/idp/SSOService.php',
						'binding' => 'urn:oasis:names:tc:SAML:2.0:bindings:HTTP-Redirect',
					),
					'singleLogoutService'      => array(
						'url'     => 'https://unc-sog.proxy.cirrusidentity.com/saml2/idp/SingleLogoutService.php',
						'binding' => 'urn:oasis:names:tc:SAML:2.0:bindings:HTTP-Redirect',
					),
					'x509cert'                 => '',
					'certFingerprint'          => '39:99:79:4E:33:D2:E7:73:57:BD:C4:77:E5:07:74:C0:E3:81:65:DA:51:C6:E8:0D:F2:8A:B6:86:90:EC:6C:ED',
					'certFingerprintAlgorithm' => 'sha256',
				),
			),
			'auth_source'            => 'default-sp',
			'auto_provision'         => true,
			'permit_wp_login'        => $this->permits_wp_login(),
			'get_user_by'            => 'email',
			'user_login_attribute'   => 'urn:oid:0.9.2342.19200300.100.1.1',
			'user_email_attribute'   => 'urn:oid:0.9.2342.19200300.100.1.3',
			'display_name_attribute' => 'urn:oid:2.16.840.1.113730.3.1.241',
			'first_name_attribute'   => 'urn:oid:2.5.4.42',
			'last_name_attribute'    => 'urn:oid:2.5.4.4',
			'default_role'           => get_option( 'default_role' ),
		);
	}

	/**
	 * Whether native WordPress password login stays available.
	 *
	 * Local DDEV and Pantheon dev/test permit it; Pantheon live and anything
	 * unexpected do not (fail closed).
	 */
	private function permits_wp_login(): bool {
		if ( $this->environment->is_local() ) {
			return true;
		}

		return $this->environment->is_pantheon()
			&& in_array( $this->environment->get_pantheon_environment(), array( 'dev', 'test' ), true );
	}
}
