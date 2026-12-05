<?php
/** SAML configuration tests. */

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use SogSamlConf2027\Environment;
use SogSamlConf2027\SamlConfiguration;

/** @covers \SogSamlConf2027\SamlConfiguration */
class SamlConfigurationTest extends TestCase {
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'home_url' )->justReturn( 'https://example.test' );
		Functions\when( 'wp_login_url' )->justReturn( 'https://example.test/wp-login.php' );
		Functions\when( 'get_option' )->justReturn( 'subscriber' );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function testPantheonEntityIdUsesValidatedGetenvValues(): void {
		$values      = array( 'PANTHEON_ENVIRONMENT' => 'test', 'PANTHEON_SITE_NAME' => 'sog-site' );
		$environment = Environment::detect( static function ( string $name ) use ( $values ) {
			return isset( $values[ $name ] ) ? $values[ $name ] : false;
		} );
		$options     = ( new SamlConfiguration( $environment ) )->get_options();

		$this->assertSame( 'sog-site.test', $options['internal_config']['sp']['entityId'] );
		$this->assertTrue( $options['permit_wp_login'] );
	}

	public function testLiveDisablesNativeWordPressLogin(): void {
		$values      = array( 'PANTHEON_ENVIRONMENT' => 'live', 'PANTHEON_SITE_NAME' => 'sog-site' );
		$environment = Environment::detect( static function ( string $name ) use ( $values ) {
			return isset( $values[ $name ] ) ? $values[ $name ] : false;
		} );
		$options     = ( new SamlConfiguration( $environment ) )->get_options();

		$this->assertFalse( $options['permit_wp_login'] );
	}

	public function testPantheonDevPermitsNativeWordPressLogin(): void {
		$values      = array( 'PANTHEON_ENVIRONMENT' => 'dev', 'PANTHEON_SITE_NAME' => 'sog-site' );
		$environment = Environment::detect( static function ( string $name ) use ( $values ) {
			return isset( $values[ $name ] ) ? $values[ $name ] : false;
		} );
		$options     = ( new SamlConfiguration( $environment ) )->get_options();

		$this->assertTrue( $options['permit_wp_login'] );
	}

	public function testLocalPermitsNativeWordPressLoginAndUsesHomeUrlEntityId(): void {
		$environment = Environment::detect( static function ( string $name ) {
			return 'IS_DDEV_PROJECT' === $name ? 'true' : false;
		} );
		$options     = ( new SamlConfiguration( $environment ) )->get_options();

		$this->assertTrue( $options['permit_wp_login'] );
		$this->assertSame( 'https://example.test', $options['internal_config']['sp']['entityId'] );
	}
}
