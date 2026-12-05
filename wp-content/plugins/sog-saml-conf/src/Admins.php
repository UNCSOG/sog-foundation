<?php
/**
 * SOG administrator allowlist.
 *
 * @package SogSamlConf
 */

namespace SogSamlConf;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Provides the SOG administrator username allowlist. */
class Admins {
	/**
	 * Get the SOG administrator usernames.
	 *
	 * @return string[]
	 */
	public static function get(): array {
		return array(
			'smatias',
			'goroski',
			'lalice',
			'chancef',
			'leo1',
			'cisarano',
			'haciali',
			'vanton',
		);
	}
}
