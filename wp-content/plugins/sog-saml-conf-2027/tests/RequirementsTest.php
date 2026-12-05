<?php
/** Dependency requirement tests. */

use PHPUnit\Framework\TestCase;
use SogSamlConf2027\Requirements;

/** @covers \SogSamlConf2027\Requirements */
class RequirementsTest extends TestCase {
	public function testAcceptsSupportedCompanion(): void {
		$this->assertTrue( Requirements::from_values( true, true, '2.3.4' )->is_valid() );
	}

	public function testRejectsOldCompanion(): void {
		$this->assertContains( 'old_wp_saml_auth', Requirements::from_values( true, true, '2.3.3' )->get_errors() );
	}

	public function testRejectsMissingCompanionAndApi(): void {
		$errors = Requirements::from_values( false, false, null )->get_errors();
		$this->assertContains( 'missing_wp_saml_auth', $errors );
		$this->assertContains( 'missing_wp_saml_auth_api', $errors );
		$this->assertContains( 'unknown_wp_saml_auth_version', $errors );
	}

	public function testFindsSiteActivatedCompanion(): void {
		$this->assertSame(
			'wp-saml-auth/wp-saml-auth.php',
			Requirements::find_active_plugin_file( array( 'akismet/akismet.php', 'wp-saml-auth/wp-saml-auth.php' ), array() )
		);
	}

	public function testFindsNetworkActivatedCompanionInCustomDirectory(): void {
		$this->assertSame(
			'vendor-saml/wp-saml-auth.php',
			Requirements::find_active_plugin_file( array(), array( 'vendor-saml/wp-saml-auth.php' ) )
		);
	}

	public function testReturnsNullWhenCompanionInactive(): void {
		$this->assertNull( Requirements::find_active_plugin_file( array( 'akismet/akismet.php', 'not-wp-saml-auth.php.bak' ), array() ) );
	}
}
