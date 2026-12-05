<?php
/** Privileged account behavior tests. */

use Brain\Monkey;
use Brain\Monkey\Functions;
use Mockery as M;
use PHPUnit\Framework\TestCase;
use SogSamlConf2027\Environment;
use SogSamlConf2027\Plugin;

/** @covers \SogSamlConf\Plugin */
class PluginTest extends TestCase {
	/** Start WordPress function interception. */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
	}

	/** Stop WordPress function interception. */
	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function testInvalidEnvironmentOnlyRegistersDeprovisioning(): void {
		$plugin = new Plugin( array(), $this->environment( array() ) );

		Functions\expect( 'add_action' )
			->once()
			->with( 'init', M::on( static function ( array $callback ): bool {
				return 'disable_local_admin' === $callback[1];
			} ) );
		Functions\expect( 'add_filter' )->never();

		$plugin->register_hooks( true );
		$this->addToAssertionCount( 1 );
	}

	/** @dataProvider creationErrors */
	public function testCreationErrorsAreLoggedSafely( string $error_code ): void {
		$plugin = new Plugin( array(), $this->local_environment() );

		Functions\expect( 'get_user_by' )->once()->andReturn( false );
		Functions\expect( 'wp_create_user' )->once()->andReturn( new WP_Error( $error_code ) );
		Functions\expect( 'is_wp_error' )->once()->andReturn( true );
		Functions\expect( 'wp_trigger_error' )
			->once()
			->with( M::type( 'string' ), 'Unable to create the local SOG administrator account.', E_USER_WARNING );

		$plugin->enable_local_admin();
		$this->addToAssertionCount( 1 );
	}

	/** @return array<string, array{string}> */
	public function creationErrors(): array {
		return array(
			'duplicate username' => array( 'existing_user_login' ),
			'invalid input'      => array( 'empty_user_login' ),
			'database failure'   => array( 'db_insert_error' ),
		);
	}

	public function testFailedLookupAfterCreationIsLoggedSafely(): void {
		$plugin = new Plugin( array(), $this->local_environment() );

		Functions\expect( 'get_user_by' )->once()->andReturn( false );
		Functions\expect( 'wp_create_user' )->once()->andReturn( 123 );
		Functions\expect( 'is_wp_error' )->once()->andReturn( false );
		Functions\expect( 'get_userdata' )->once()->with( 123 )->andReturn( false );
		Functions\expect( 'wp_trigger_error' )->once();

		$plugin->enable_local_admin();
		$this->addToAssertionCount( 1 );
	}

	public function testSuccessfulCreationAddsAdministratorRole(): void {
		$user   = M::mock();
		$plugin = new Plugin( array(), $this->local_environment() );

		Functions\expect( 'get_user_by' )->once()->andReturn( false );
		Functions\expect( 'wp_create_user' )->once()->andReturn( 123 );
		Functions\expect( 'is_wp_error' )->once()->andReturn( false );
		Functions\expect( 'get_userdata' )->once()->with( 123 )->andReturn( $user );
		$user->shouldReceive( 'add_role' )->once()->with( 'administrator' );

		$plugin->enable_local_admin();
		$this->addToAssertionCount( 1 );
	}

	public function testExistingLocalUserIsReconciled(): void {
		$user                  = M::mock();
		$user->ID              = 123;
		$user->data            = new stdClass();
		$user->data->user_pass = 'old-hash';
		$plugin                = new Plugin( array(), $this->local_environment() );

		Functions\expect( 'get_user_by' )->once()->andReturn( $user );
		Functions\expect( 'wp_check_password' )->once()->with( 'livelaughlove', 'old-hash', 123 )->andReturn( false );
		Functions\expect( 'wp_set_password' )->once()->with( 'livelaughlove', 123 );
		$user->shouldReceive( 'add_role' )->once()->with( 'administrator' );

		$plugin->enable_local_admin();
		$this->addToAssertionCount( 1 );
	}

	public function testAdminGrantIsOnlyHookedToSamlProvisioning(): void {
		$plugin = new Plugin( array( 'allowed' ), $this->local_environment() );
		$hooks  = array();

		Functions\when( 'home_url' )->justReturn( 'https://example.ddev.site' );
		Functions\when( 'wp_login_url' )->justReturn( 'https://example.ddev.site/wp-login.php' );
		Functions\when( 'get_option' )->justReturn( 'subscriber' );
		Functions\when( 'add_filter' )->justReturn( true );
		Functions\when( 'add_action' )->alias( static function ( string $hook ) use ( &$hooks ): bool {
			$hooks[] = $hook;
			return true;
		} );

		$plugin->register_hooks( true );

		$this->assertContains( 'wp_saml_auth_new_user_authenticated', $hooks );
		$this->assertNotContains( 'user_register', $hooks );
	}

	public function testMissingProvisionedUserIsLoggedSafely(): void {
		$plugin = new Plugin( array( 'allowed' ), $this->local_environment() );

		Functions\expect( 'wp_trigger_error' )->once();

		$plugin->grant_sog_admin_role( false );
		$this->addToAssertionCount( 1 );
	}

	public function testAllowlistedSamlUserReceivesAdministratorRole(): void {
		$user             = M::mock( WP_User::class );
		$user->user_login = 'allowed';
		$plugin           = new Plugin( array( 'allowed' ), $this->local_environment() );

		$user->shouldReceive( 'add_role' )->once()->with( 'administrator' );

		$plugin->grant_sog_admin_role( $user );
		$this->addToAssertionCount( 1 );
	}

	public function testNonAllowlistedSamlUserIsUnchanged(): void {
		$user             = M::mock( WP_User::class );
		$user->user_login = 'other';
		$plugin           = new Plugin( array( 'allowed' ), $this->local_environment() );

		$user->shouldNotReceive( 'add_role' );

		$plugin->grant_sog_admin_role( $user );
		$this->addToAssertionCount( 1 );
	}

	public function testUnknownEnvironmentRemovesExistingLocalRole(): void {
		$user        = M::mock( WP_User::class );
		$user->roles = array( 'administrator' );
		$plugin      = new Plugin( array(), $this->environment( array() ) );

		Functions\expect( 'get_user_by' )->once()->andReturn( $user );
		$user->shouldReceive( 'set_role' )->once()->with( '' );

		$plugin->disable_local_admin();
		$this->addToAssertionCount( 1 );
	}

	public function testLocalAccountWithoutRolesIsLeftAlone(): void {
		$user        = M::mock( WP_User::class );
		$user->roles = array();
		$plugin      = new Plugin( array(), $this->environment( array() ) );

		Functions\expect( 'get_user_by' )->once()->andReturn( $user );
		$user->shouldNotReceive( 'set_role' );

		$plugin->disable_local_admin();
		$this->addToAssertionCount( 1 );
	}

	/** @return Environment */
	private function local_environment(): Environment {
		return $this->environment( array( 'IS_DDEV_PROJECT' => 'true' ) );
	}

	/**
	 * @param array<string, string> $values Environment values.
	 * @return Environment
	 */
	private function environment( array $values ): Environment {
		return Environment::detect( static function ( string $name ) use ( $values ) {
			return array_key_exists( $name, $values ) ? $values[ $name ] : false;
		} );
	}
}
