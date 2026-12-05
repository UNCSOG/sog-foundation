<?php
/**
 * SAML option construction.
 *
 * @package SogSamlConf
 */

namespace SogSamlConf;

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
						'url'     => wp_login_url(),
						'binding' => 'urn:oasis:names:tc:SAML:2.0:bindings:HTTP-POST',
					),
				),
				'idp'     => array(
					'entityId'                 => 'https://sso.sog.unc.edu/simplesaml/saml2/idp/metadata.php',
					'singleSignOnService'      => array(
						'url'     => 'https://sso.sog.unc.edu/simplesaml/saml2/idp/SSOService.php',
						'binding' => 'urn:oasis:names:tc:SAML:2.0:bindings:HTTP-Redirect',
					),
					'singleLogoutService'      => array(
						'url'     => 'https://sso.sog.unc.edu/user/logout?ReturnTo=/logout-complete',
						'binding' => 'urn:oasis:names:tc:SAML:2.0:bindings:HTTP-Redirect',
					),
					'x509cert'                 => '',
					'certFingerprint'          => '11:e1:09:4e:e3:7c:5e:56:1d:9a:10:1a:e4:ec:c0:c5:df:28:cf:c7',
					'certFingerprintAlgorithm' => '',
				),
			),
			'auth_source'            => 'default-sp',
			'auto_provision'         => true,
			'permit_wp_login'        => $this->permits_wp_login(),
			'get_user_by'            => 'email',
			'user_login_attribute'   => 'cn',
			'user_email_attribute'   => 'mail',
			'display_name_attribute' => 'display_name',
			'first_name_attribute'   => 'first_name',
			'last_name_attribute'    => 'last_name',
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
