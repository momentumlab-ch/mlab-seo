<?php
/**
 * One SEO screen: title, segments, and per segment either a settings form or a part with own forms.
 *
 * @package MomentumLab\SEO
 * @var string $slug       Menu slug.
 * @var array  $admin_page Page definition from inc/admin-pages.php.
 * @var bool   $pro        Pro active.
 */

namespace MomentumLab\SEO;

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included inside Admin::part(), the variables are local.

$segments = array_filter( $admin_page['segments'], fn ( $segment ) => empty( $segment['admin'] ) || current_user_can( Admin::admin_capability() ) );
$first    = (string) array_key_first( $segments );
$selected = isset( $_GET['segment'] ) ? sanitize_key( wp_unslash( $_GET['segment'] ) ) : $first; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection.
$selected = isset( $segments[ $selected ] ) ? $selected : $first;
$group = $segments[ $selected ]['group'] ?? '';
$has_groups = ! empty( $admin_page['groups'] );
?>
<div class="wrap mlab-seo-app" data-page="<?php echo esc_attr( $slug ); ?>">
	<hr class="wp-header-end" /><?php // WordPress places notices of other plugins and of the core here, above our header. ?>
	<header class="mlab-seo-head">
		<div>
			<h1><?php echo esc_html( $admin_page['title'] ); ?> <span class="mlab-seo-tag is-plan<?php echo $pro ? ' is-pro' : ''; ?>"><?php echo $pro ? 'Pro' : 'Free'; ?></span></h1>
			<?php if ( '' !== $admin_page['intro'] ) : ?>
				<p class="mlab-seo-head__intro"><?php echo esc_html( $admin_page['intro'] ); ?></p>
			<?php endif; ?>
		</div>
		<span class="mlab-seo-saved" role="status" aria-live="polite"></span>
		<span class="mlab-seo-savedlast"></span>
	</header>
	<nav class="mlab-seo-nav" aria-label="<?php esc_attr_e( 'MomentumLab SEO', 'mlab-seo' ); ?>">
		<?php foreach ( mlab_seo_admin_pages() as $nav_slug => $nav_page ) : ?>
			<?php if ( ! empty( $nav_page['hidden'] ) ) { continue; } ?>
			<a href="<?php echo esc_url( Admin::url( $nav_slug ) ); ?>" <?php echo $nav_slug === $slug ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $nav_page['menu'] ); ?></a>
		<?php endforeach; ?>
	</nav>
	<?php Admin_Actions::notice(); ?>
	<?php AI_Model_Switch::notice( $slug, $selected ); ?>

	<?php if ( $has_groups ) : ?>
		<nav class="mlab-seo-groups" aria-label="<?php esc_attr_e( 'Settings categories', 'mlab-seo' ); ?>">
			<?php foreach ( $admin_page['groups'] as $group_key => $group_label ) : ?>
				<?php $group_segments = array_filter( $segments, fn ( $item ) => $group_key === $item['group'] ); if ( ! $group_segments ) { continue; } ?>
				<a href="<?php echo esc_url( Admin::url( $slug, (string) array_key_first( $group_segments ) ) ); ?>" <?php echo $group_key === $group ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $group_label ); ?></a>
			<?php endforeach; ?>
		</nav>
	<?php endif; ?>

	<?php if ( count( $segments ) > 1 ) : ?>
		<nav class="mlab-seo-seg" aria-label="<?php echo esc_attr( $admin_page['title'] ); ?>">
			<?php foreach ( $segments as $key => $segment ) : ?>
				<?php if ( $has_groups && $group !== $segment['group'] ) { continue; } ?>
				<a href="<?php echo esc_url( Admin::url( $slug, $key ) ); ?>" data-segment="<?php echo esc_attr( $key ); ?>" <?php echo $key === $selected ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $segment['label'] ); ?></a>
			<?php endforeach; ?>
		</nav>
	<?php endif; ?>

	<?php foreach ( $segments as $key => $segment ) : ?>
		<?php if ( $key !== $selected ) { continue; } ?>
		<section class="mlab-seo-segment" id="mlab-seo-<?php echo esc_attr( $key ); ?>" data-segment="<?php echo esc_attr( $key ); ?>">
			<?php if ( isset( $segment['keys'] ) ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mlab-seo-autosave" data-page="<?php echo esc_attr( $slug ); ?>" data-segment="<?php echo esc_attr( $key ); ?>">
					<input type="hidden" name="action" value="mlab_seo_save" />
					<input type="hidden" name="mlab_seo_page" value="<?php echo esc_attr( $slug ); ?>" />
					<input type="hidden" name="mlab_seo_segment" value="<?php echo esc_attr( $key ); ?>" />
					<?php wp_nonce_field( 'mlab_seo_save' ); ?>
					<?php Admin::part( $segment['part'] ); ?>
					<p class="mlab-seo-submit"><?php submit_button( __( 'Save', 'mlab-seo' ), 'primary', 'submit', false ); ?></p>
				</form>
			<?php else : ?>
				<?php Admin::part( $segment['part'] ); ?>
			<?php endif; ?>
			<?php if ( ! empty( $admin_page['wizard'] ) ) : ?>
				<?php $keys_list = array_keys( $segments ); $pos = (int) array_search( $key, $keys_list, true ); ?>
				<p class="mlab-seo-steps">
					<?php if ( $pos > 0 ) : ?>
						<a class="mlab-seo-btn" href="<?php echo esc_url( Admin::url( $slug, $keys_list[ $pos - 1 ] ) ); ?>" data-go="<?php echo esc_attr( $keys_list[ $pos - 1 ] ); ?>"><?php esc_html_e( 'Back', 'mlab-seo' ); ?></a>
					<?php endif; ?>
					<?php if ( isset( $keys_list[ $pos + 1 ] ) ) : ?>
						<a class="mlab-seo-btn is-primary" href="<?php echo esc_url( Admin::url( $slug, $keys_list[ $pos + 1 ] ) ); ?>" data-go="<?php echo esc_attr( $keys_list[ $pos + 1 ] ); ?>"><?php esc_html_e( 'Next', 'mlab-seo' ); ?></a>
						<a href="<?php echo esc_url( Admin::url( $slug, $keys_list[ $pos + 1 ] ) ); ?>" data-go="<?php echo esc_attr( $keys_list[ $pos + 1 ] ); ?>"><?php esc_html_e( 'Skip', 'mlab-seo' ); ?></a>
					<?php endif; ?>
				</p>
			<?php endif; ?>
			<?php
			if ( isset( $segment['after'] ) ) {
				Admin::part( $segment['after'] );
			}
			?>
		</section>
	<?php endforeach; ?>

	<?php if ( Search_Console_Status::can_refresh() ) : ?>
		<form method="post" id="mlab-seo-console-check" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="mlab_seo_search_console" />
			<input type="hidden" name="return_page" value="<?php echo esc_attr( $slug ); ?>" />
			<input type="hidden" name="return_segment" value="<?php echo esc_attr( $selected ); ?>" />
			<?php wp_nonce_field( 'mlab_seo_search_console', '_wpnonce', false ); ?>
		</form>
	<?php endif; ?>

	<p class="mlab-seo-credit"><?php esc_html_e( 'MomentumLab SEO by MomentumLab', 'mlab-seo' ); ?> · <a href="https://momentumlab.ch/" target="_blank" rel="noopener">momentumlab.ch</a> · <?php echo esc_html( MLAB_SEO_VERSION ); ?></p>
</div>
