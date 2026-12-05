<?php
/**
 * Runtime environment resolution.
 *
 * @package SogSamlConf2027
 */

namespace SogSamlConf2027;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Immutable result of resolving the hosting environment. */
class Environment {
	public const TYPE_INVALID  = 'invalid';
	public const TYPE_LOCAL    = 'local';
	public const TYPE_PANTHEON = 'pantheon';

	/**
	 * Environment type.
	 *
	 * @var string
	 */
	private $type;
	/**
	 * Pantheon environment name.
	 *
	 * @var string
	 */
	private $pantheon_environment;
	/**
	 * Pantheon site name.
	 *
	 * @var string
	 */
	private $pantheon_site_name;
	/**
	 * Validation error code.
	 *
	 * @var string
	 */
	private $error_code;

	/**
	 * Store a resolved environment.
	 *
	 * @param string $type Environment type.
	 * @param string $pantheon_environment Pantheon environment name.
	 * @param string $pantheon_site_name Pantheon site name.
	 * @param string $error_code Validation error code.
	 */
	private function __construct( string $type, string $pantheon_environment = '', string $pantheon_site_name = '', string $error_code = '' ) {
		$this->type                 = $type;
		$this->pantheon_environment = $pantheon_environment;
		$this->pantheon_site_name   = $pantheon_site_name;
		$this->error_code           = $error_code;
	}

	/**
	 * Resolve environment variables using getenv() or an injected reader.
	 *
	 * @param callable|null $reader Receives an environment variable name.
	 */
	public static function detect( ?callable $reader = null ): self {
		$reader = null === $reader ? 'getenv' : $reader;
		$ddev   = self::read_value( $reader, 'IS_DDEV_PROJECT' );
		$env    = strtolower( self::read_value( $reader, 'PANTHEON_ENVIRONMENT' ) );
		$site   = self::read_value( $reader, 'PANTHEON_SITE_NAME' );

		$ddev_enabled      = in_array( strtolower( $ddev ), array( '1', 'true', 'yes', 'on' ), true );
		$has_pantheon_data = '' !== $env || '' !== $site;

		if ( $ddev_enabled && $has_pantheon_data ) {
			return new self( self::TYPE_INVALID, '', '', 'conflicting_environment' );
		}
		if ( $ddev_enabled ) {
			return new self( self::TYPE_LOCAL );
		}
		if ( ! $has_pantheon_data ) {
			return new self( self::TYPE_INVALID, '', '', 'unknown_environment' );
		}
		if ( ! in_array( $env, array( 'dev', 'test', 'live' ), true ) ) {
			return new self( self::TYPE_INVALID, '', '', 'unsupported_pantheon_environment' );
		}
		if ( '' === $site || 1 !== preg_match( '/^[A-Za-z0-9-]+$/', $site ) ) {
			return new self( self::TYPE_INVALID, '', '', 'invalid_pantheon_site' );
		}

		return new self( self::TYPE_PANTHEON, $env, $site );
	}

	/** Determine whether environment validation succeeded. */
	public function is_valid(): bool {
		return self::TYPE_INVALID !== $this->type;
	}

	/** Determine whether the environment is local DDEV. */
	public function is_local(): bool {
		return self::TYPE_LOCAL === $this->type;
	}

	/** Determine whether the environment is Pantheon. */
	public function is_pantheon(): bool {
		return self::TYPE_PANTHEON === $this->type;
	}

	/** Get the validated Pantheon environment name. */
	public function get_pantheon_environment(): string {
		return $this->pantheon_environment;
	}

	/** Get the validated Pantheon service-provider entity ID. */
	public function get_entity_id(): string {
		return $this->pantheon_site_name . '.' . $this->pantheon_environment;
	}

	/** Get the environment validation error code. */
	public function get_error_code(): string {
		return $this->error_code;
	}

	/**
	 * Read and normalize one environment value.
	 *
	 * @param callable $reader Environment reader.
	 * @param string   $name Variable name.
	 */
	private static function read_value( callable $reader, string $name ): string {
		$value = call_user_func( $reader, $name );
		return is_string( $value ) || is_numeric( $value ) ? trim( (string) $value ) : '';
	}
}
