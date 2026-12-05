<?php
/** Environment resolver tests. */

use PHPUnit\Framework\TestCase;
use SogSamlConf2027\Environment;

/** @covers \SogSamlConf2027\Environment */
class EnvironmentTest extends TestCase {
	/**
	 * @dataProvider ddevTrueValues
	 * @param string $value True-like value.
	 */
	public function testRecognizesTrueDdevValues( string $value ): void {
		$environment = Environment::detect( $this->reader( array( 'IS_DDEV_PROJECT' => $value ) ) );
		$this->assertTrue( $environment->is_local() );
	}

	/** @return array<string, array{string}> */
	public function ddevTrueValues(): array {
		return array(
			'one'   => array( '1' ),
			'true'  => array( 'TRUE' ),
			'yes'   => array( 'yes' ),
			'on'    => array( 'On' ),
		);
	}

	/**
	 * @dataProvider nonLocalDdevValues
	 * @param mixed $value Missing, false-like, or unexpected value.
	 */
	public function testDoesNotTreatFalseLikeOrUnexpectedDdevValuesAsLocal( $value ): void {
		$environment = Environment::detect( $this->reader( array( 'IS_DDEV_PROJECT' => $value ) ) );
		$this->assertFalse( $environment->is_valid() );
		$this->assertSame( 'unknown_environment', $environment->get_error_code() );
	}

	/** @return array<string, array{mixed}> */
	public function nonLocalDdevValues(): array {
		return array(
			'missing' => array( false ),
			'empty'   => array( '' ),
			'zero'    => array( '0' ),
			'false'   => array( 'false' ),
			'no'      => array( 'no' ),
			'off'     => array( 'off' ),
			'odd'     => array( 'sometimes' ),
		);
	}

	/** @dataProvider pantheonEnvironments */
	public function testRecognizesPantheonEnvironments( string $name ): void {
		$environment = Environment::detect( $this->reader( array( 'PANTHEON_ENVIRONMENT' => $name, 'PANTHEON_SITE_NAME' => 'sog-site-1' ) ) );
		$this->assertTrue( $environment->is_pantheon() );
		$this->assertSame( 'sog-site-1.' . $name, $environment->get_entity_id() );
	}

	/** @return array<string, array{string}> */
	public function pantheonEnvironments(): array {
		return array( 'dev' => array( 'dev' ), 'test' => array( 'test' ), 'live' => array( 'live' ) );
	}

	public function testRejectsUnsupportedPantheonEnvironment(): void {
		$environment = Environment::detect( $this->reader( array( 'PANTHEON_ENVIRONMENT' => 'production', 'PANTHEON_SITE_NAME' => 'site' ) ) );
		$this->assertSame( 'unsupported_pantheon_environment', $environment->get_error_code() );
	}

	/** @dataProvider invalidSiteNames */
	public function testRejectsInvalidPantheonSite( string $site ): void {
		$environment = Environment::detect( $this->reader( array( 'PANTHEON_ENVIRONMENT' => 'live', 'PANTHEON_SITE_NAME' => $site ) ) );
		$this->assertSame( 'invalid_pantheon_site', $environment->get_error_code() );
	}

	/** @return array<string, array{string}> */
	public function invalidSiteNames(): array {
		return array( 'empty' => array( '' ), 'spaces' => array( 'bad site' ), 'punctuation' => array( 'bad.site' ) );
	}

	public function testRejectsConflictingIndicators(): void {
		$environment = Environment::detect( $this->reader( array( 'IS_DDEV_PROJECT' => 'true', 'PANTHEON_ENVIRONMENT' => 'dev', 'PANTHEON_SITE_NAME' => 'site' ) ) );
		$this->assertSame( 'conflicting_environment', $environment->get_error_code() );
	}

	public function testReadsGetenvWithoutDependingOnEnvSuperglobal(): void {
		$old_environment = getenv( 'PANTHEON_ENVIRONMENT' );
		$old_site        = getenv( 'PANTHEON_SITE_NAME' );
		$old_ddev        = getenv( 'IS_DDEV_PROJECT' );
		$old_superglobal = $_ENV;

		try {
			putenv( 'PANTHEON_ENVIRONMENT=dev' );
			putenv( 'PANTHEON_SITE_NAME=getenv-only' );
			putenv( 'IS_DDEV_PROJECT' );
			unset( $_ENV['PANTHEON_ENVIRONMENT'], $_ENV['PANTHEON_SITE_NAME'], $_ENV['IS_DDEV_PROJECT'] );

			$environment = Environment::detect();
			$this->assertTrue( $environment->is_pantheon() );
			$this->assertSame( 'getenv-only.dev', $environment->get_entity_id() );
		} finally {
			$this->restoreEnvironment( 'PANTHEON_ENVIRONMENT', $old_environment );
			$this->restoreEnvironment( 'PANTHEON_SITE_NAME', $old_site );
			$this->restoreEnvironment( 'IS_DDEV_PROJECT', $old_ddev );
			$_ENV = $old_superglobal;
		}
	}

	/**
	 * @param array<string, mixed> $values Environment values.
	 * @return callable
	 */
	private function reader( array $values ): callable {
		return static function ( string $name ) use ( $values ) {
			return array_key_exists( $name, $values ) ? $values[ $name ] : false;
		};
	}

	/**
	 * @param string       $name Environment variable name.
	 * @param string|false $value Previous value.
	 */
	private function restoreEnvironment( string $name, $value ): void {
		putenv( false === $value ? $name : $name . '=' . $value );
	}
}
