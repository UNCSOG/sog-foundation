<?php
/** PHPUnit bootstrap. */

define( 'ABSPATH', dirname( __DIR__ ) . '/' );
define( 'SOG_SAML_CONF_2027_MIN_WP_SAML_AUTH_VERSION', '2.3.4' );

require dirname( __DIR__ ) . '/vendor/autoload.php';

if ( ! class_exists( 'WP_Error' ) ) {
	/** Minimal WP_Error test double. */
	class WP_Error {
		/** @var string */
		public $code;

		/** @param string $code Error code. */
		public function __construct( string $code = '' ) {
			$this->code = $code;
		}
	}
}

if ( ! class_exists( 'WP_User' ) ) {
	/** Minimal WP_User test double; tests mock its role methods. */
	class WP_User {
		/** @var int */
		public $ID = 0;

		/** @var string */
		public $user_login = '';

		/** @var string[] */
		public $roles = array();

		/** @param string $role Role name. */
		public function add_role( $role ) {}

		/** @param string $role Role name. */
		public function set_role( $role ) {}
	}
}
