<?php
/**
 * Requirement-check result.
 *
 * @package SogSamlConf2027
 */

namespace SogSamlConf2027;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Immutable prerequisite validation result. */
class RequirementsResult {
	/**
	 * Requirement error codes.
	 *
	 * @var string[]
	 */
	private $errors;

	/**
	 * Store requirement errors.
	 *
	 * @param string[] $errors Requirement error codes.
	 */
	public function __construct( array $errors ) {
		$this->errors = $errors;
	}

	/** Determine whether all requirements are satisfied. */
	public function is_valid(): bool {
		return array() === $this->errors;
	}

	/**
	 * Get requirement error codes.
	 *
	 * @return string[]
	 */
	public function get_errors(): array {
		return $this->errors;
	}
}
