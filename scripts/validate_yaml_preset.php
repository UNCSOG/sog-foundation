<?php
/**
 * Validate a preset export file against the plugin's YAML parser.
 *
 * Usage:
 *   php scripts/validate_yaml_preset.php /path/to/preset.yaml
 */

define( 'ABSPATH', dirname( __DIR__ ) . '/' );

if ( ! function_exists( '__' ) ) {
	function __( $text, $domain = null ) {
		return $text;
	}
}

if ( ! function_exists( 'get_bloginfo' ) ) {
	function get_bloginfo( $show = '', $filter = 'raw' ) {
		return '';
	}
}

require_once dirname( __DIR__ ) . '/includes/core/class-yaml.php';
require_once dirname( __DIR__ ) . '/includes/admin/class-settings.php';

use SOG\Rebrand\Admin\Settings;
use SOG\Rebrand\Core\Yaml;

$path = $argv[1] ?? '';

$settings = new Settings();
$coverage = $settings->validate_default_key_coverage();

if ( ! empty( $coverage['missing_from_allowed'] ) || ! empty( $coverage['unexpected_in_allowed'] ) ) {
	fwrite( STDERR, "Default key coverage mismatch. Missing from allowed list: " . implode( ', ', $coverage['missing_from_allowed'] ) . "\n" );
	fwrite( STDERR, "Unexpected in allowed list: " . implode( ', ', $coverage['unexpected_in_allowed'] ) . "\n" );
	exit( 1 );
}

$defaults = $settings->get_defaults();
$reparsed = Yaml::parse( Yaml::dump( $defaults ) );

if ( count( array_diff_key( $defaults, $reparsed ) ) > 0 ) {
	fwrite( STDERR, "The YAML round-trip dropped one or more settings from the defaults.\n" );
	exit( 1 );
}

if ( '' === $path ) {
	echo "Default settings round-trip validation passed.\n";
	exit( 0 );
}

if ( ! is_readable( $path ) ) {
	fwrite( STDERR, "Preset file not found or unreadable: {$path}\n" );
	exit( 1 );
}

$yaml = file_get_contents( $path );

if ( false === $yaml ) {
	fwrite( STDERR, "Unable to read preset file: {$path}\n" );
	exit( 1 );
}

$parsed = Yaml::parse( $yaml );

if ( ! isset( $parsed['settings'] ) || ! is_array( $parsed['settings'] ) ) {
	fwrite( STDERR, "Preset file does not contain a top-level settings map.\n" );
	exit( 1 );
}

$settings_map = $parsed['settings'];

if ( isset( $settings_map['custom_import_setting'] ) ) {
	if ( 'custom-value' !== $settings_map['custom_import_setting'] ) {
		fwrite( STDERR, "Expected custom_import_setting to preserve a custom setting value.\n" );
		exit( 1 );
	}
}

$color_checks = array(
	'header_core_background_color'                 => '#1e3a57',
	'header_school_name_color'                     => '#ffffff',
	'header_text_color'                            => '#ffffff',
	'header_subtext_color'                         => '#d0d7e2',
	'header_separator_color'                       => '#d0d7e2',
	'header_bottom_background_color'               => '#1e3a57',
	'header_bottom_text_color'                     => '#ffffff',
	'header_bottom_text_hover_color'               => '#d0d7e2',
	'header_bottom_text_active_color'              => '#ffffff',
	'header_bottom_text_click_color'               => '#afafaf',
	'header_bottom_hover_color'                    => '#4b9cd3',
	'header_mobile_menu_indicator_color'           => '#ffffff',
	'header_mobile_menu_active_indicator_color'    => '#4b9cd3',
	'header_mobile_menu_text_color'                => '#ffffff',
	'header_mobile_menu_text_hover_color'          => '#d0d7e2',
	'header_mobile_menu_text_click_color'          => '#afafaf',
	'header_mobile_menu_hover_color'               => '#d0d7e2',
	'header_mobile_menu_background_color'          => '#1e3a57',
	'header_submenu_menu_indicator_color'         => '#ffffff',
	'header_submenu_menu_background_color'         => '#1e3a57',
	'header_submenu_menu_hover_color'              => '#d0d7e2',
	'header_submenu_menu_text_color'               => '#ffffff',
	'header_submenu_menu_text_hover_color'         => '#d0d7e2',
	'header_give_button_background_color'          => '#4b9cd3',
	'header_give_button_hover_color'               => '#1e3a57',
	'header_give_button_text_color'                => '#ffffff',
	'header_give_button_text_hover_color'          => '#ffffff',
	'header_give_button_border_color'              => '#4b9cd3',
	'header_special_button_background_color'       => '#4b9cd3',
	'header_special_button_hover_color'            => '#1e3a57',
	'header_special_button_text_color'             => '#ffffff',
	'header_special_button_text_hover_color'       => '#ffffff',
	'header_special_button_border_color'           => '#4b9cd3',
	'header_site_search_border_color'              => '#999999',
	'header_site_search_background_color'          => '#ffffff',
	'header_site_search_button_background_color'   => '#ffffff',
	'header_site_search_button_hover_color'        => '#1e3a57',
	'header_site_search_button_text_color'         => '#999999',
	'header_site_search_button_text_hover_color'   => '#ffffff',
	'header_site_search_button_border_color'       => '#999999',
	'footer_background_color'                      => '#1e3a57',
	'utility_bar_background_color'                 => '#414141',
);

foreach ( $color_checks as $key => $expected ) {
	if ( ! array_key_exists( $key, $settings_map ) ) {
		continue;
	}

	$value = $settings_map[ $key ];
	if ( ! is_string( $value ) || strtolower( $value ) !== strtolower( $expected ) ) {
		fwrite( STDERR, "Expected {$key} to parse as {$expected}, got " . var_export( $value, true ) . "\n" );
		exit( 1 );
	}
}

$mobile_checks = array(
	'footer_column_1_hide_mobile' => true,
	'footer_column_2_hide_mobile' => true,
	'footer_column_3_hide_mobile' => true,
	'footer_menus_hide_mobile'     => true,
);

foreach ( $mobile_checks as $key => $expected ) {
	if ( ! array_key_exists( $key, $settings_map ) ) {
		continue;
	}

	$value = $settings_map[ $key ];
	if ( ! is_bool( $value ) || $value !== $expected ) {
		fwrite( STDERR, "Expected {$key} to parse as a boolean true, got " . var_export( $value, true ) . "\n" );
		exit( 1 );
	}
}

$links = $settings_map['footer_social_links'] ?? null;
if ( ! is_array( $links ) || count( $links ) < 1 ) {
	fwrite( STDERR, "Expected footer_social_links to parse as a list of links.\n" );
	exit( 1 );
}

if ( (string) ( $links[0]['name'] ?? '' ) !== 'Facebook' ) {
	fwrite( STDERR, "Expected the first social link to parse as Facebook, got " . var_export( $links[0]['name'] ?? null, true ) . "\n" );
	exit( 1 );
}

echo "YAML preset validation passed for {$path}\n";
exit( 0 );
