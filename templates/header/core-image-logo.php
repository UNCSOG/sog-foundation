<?php
/**
 * Image logo header core template.
 *
 * @package SOGUNCRebrand
 *
 * @var array<string, mixed> $settings
 * @var string $site_name
 * @var string $logo_url
 * @var string $header_main_menu
 * @var string $header_bottom_menu
 * @var string $mobile_nav_id
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$settings           = isset( $args['settings'] ) && is_array( $args['settings'] ) ? $args['settings'] : array();
$site_name          = isset( $args['site_name'] ) ? (string) $args['site_name'] : '';
$logo_url           = isset( $args['logo_url'] ) ? (string) $args['logo_url'] : '';
$header_main_menu   = isset( $args['header_main_menu'] ) ? (string) $args['header_main_menu'] : '';
$header_bottom_menu = isset( $args['header_bottom_menu'] ) ? (string) $args['header_bottom_menu'] : '';
$mobile_nav_id      = isset( $args['mobile_nav_id'] ) ? (string) $args['mobile_nav_id'] : 'sog-rebrand-mobile-nav';
$navigation_styles  = isset( $args['navigation_styles'] ) ? (string) $args['navigation_styles'] : '';

$show_mobile_toggle = ! empty( $header_main_menu ) || ! empty( $header_bottom_menu );
$mobile_toggle_alignment_styles = isset( $args['mobile_toggle_alignment_styles'] ) ? (string) $args['mobile_toggle_alignment_styles'] : '';
$mobile_toggle_location = isset( $args['mobile_toggle_location'] ) ? (string) $args['mobile_toggle_location'] : 'bottom';
?>
<div class="sog-rebrand__header-core sog-rebrand__header-core--image">
	<div class="sog-rebrand__inner">
		<div class="sog-rebrand__header-shell">
			<?php if ( $show_mobile_toggle && $mobile_toggle_location == 'top' ) : ?>
				<button class="sog-rebrand__menu-toggle" type="button" aria-expanded="false" aria-controls="<?php echo esc_attr( $mobile_nav_id ); ?>" data-mobile-toggle-location="<?php echo esc_attr( $mobile_toggle_location ); ?>" style="<?php echo $navigation_styles; ?>">
					<?php if ( $mobile_menu_text_enabled ) : ?><span class="sog-rebrand__menu-toggle-label" style="<?php echo $mobile_toggle_alignment_styles; ?>"><?php echo esc_html__( 'Menu', 'sog-unc-rebrand' ); ?></span><?php endif; ?>
					<span class="sog-rebrand__menu-toggle-bars" aria-hidden="true"></span>
				</button>
			<?php endif; ?>

			<div class="sog-rebrand__brand-cluster">
				<?php if ( ! empty( $settings['header_logo_image_url'] ) ) : ?>
					<?php if ( $logo_url ) : ?>
						<a class="sog-rebrand__brand-link" href="<?php echo esc_url( $logo_url ); ?>">
							<img class="sog-rebrand__brand-image" src="<?php echo esc_url( (string) $settings['header_logo_image_url'] ); ?>" alt="<?php echo esc_attr( $site_name ); ?>" />
						</a>
					<?php else : ?>
						<img class="sog-rebrand__brand-image" src="<?php echo esc_url( (string) $settings['header_logo_image_url'] ); ?>" alt="<?php echo esc_attr( $site_name ); ?>" />
					<?php endif; ?>
				<?php else : ?>
					<span class="sog-rebrand__brand-title"><?php echo esc_html( $site_name ); ?></span>
				<?php endif; ?>

				<?php if ( $show_mobile_toggle && $mobile_toggle_location == 'align with site name' ) : ?>
					<button class="sog-rebrand__menu-toggle" type="button" aria-expanded="false" aria-controls="<?php echo esc_attr( $mobile_nav_id ); ?>" data-mobile-toggle-location="<?php echo esc_attr( $mobile_toggle_location ); ?>" style="<?php echo $navigation_styles; ?>">
						<?php if ( $mobile_menu_text_enabled ) : ?><span class="sog-rebrand__menu-toggle-label" style="<?php echo $mobile_toggle_alignment_styles; ?>"><?php echo esc_html__( 'Menu', 'sog-unc-rebrand' ); ?></span><?php endif; ?>
						<span class="sog-rebrand__menu-toggle-bars" aria-hidden="true"></span>
					</button>
				<?php endif; ?>
			</div>

			<?php if ( $header_main_menu ) : ?>
				<div class="sog-rebrand__desktop-nav sog-rebrand__navigation-cluster" style="<?php echo $navigation_styles; ?>">
					<nav class="sog-rebrand__nav" aria-label="<?php echo esc_attr__( 'Header menu', 'sog-unc-rebrand' ); ?>">
						<?php echo wp_kses_post( $header_main_menu ); ?>
					</nav>
				</div>
			<?php endif; ?>

			<?php if ( $show_mobile_toggle && $mobile_toggle_location == 'bottom' ) : ?>
				<button class="sog-rebrand__menu-toggle" type="button" aria-expanded="false" aria-controls="<?php echo esc_attr( $mobile_nav_id ); ?>" data-mobile-toggle-location="<?php echo esc_attr( $mobile_toggle_location ); ?>" style="<?php echo $navigation_styles; ?>">
					<?php if ( $mobile_menu_text_enabled ) : ?><span class="sog-rebrand__menu-toggle-label" style="<?php echo $mobile_toggle_alignment_styles; ?>"><?php echo esc_html__( 'Menu', 'sog-unc-rebrand' ); ?></span><?php endif; ?>
					<span class="sog-rebrand__menu-toggle-bars" aria-hidden="true"></span>
				</button>
			<?php endif; ?>
		</div>
	</div>
</div>

<?php if ( $header_bottom_menu || ( ! empty( $settings['display_site_search_enabled'] ) && ! empty( $settings['display_site_search_inline_with_nav'] ) ) ) : ?>
	<?php load_template( SOG_UNC_REBRAND_PATH . 'templates/header/bottom-nav.php', false, array( 'settings' => $settings, 'header_bottom_menu' => $header_bottom_menu ) ); ?>
<?php endif; ?>
