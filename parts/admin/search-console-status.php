<?php
/** Read-only Google evidence, shared by the sitemap, overview, verification and setup. */
namespace MomentumLab\SEO;
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Local to Admin::part().
$console_status = Search_Console_Status::get();
$console_state = $console_status['state'];
$console_property = str_starts_with( $console_status['property'], 'sc-domain:' ) ? substr( $console_status['property'], 10 ) : $console_status['property'];
$console_link = add_query_arg( 'page', 'mlab-insights', admin_url( 'admin.php' ) );
$console_config = in_array( $console_state, array( 'not_connected', 'wrong_property', 'site_moved' ), true );
$console_link = add_query_arg( 'view', $console_config ? 'settings' : 'index', $console_link );
?>
<section class="mlab-seo-card mlab-seo-console" aria-label="<?php esc_attr_e( 'Google Search Console status', 'mlab-seo' ); ?>">
	<h2><?php esc_html_e( 'Google Search Console', 'mlab-seo' ); ?></h2>
	<p><span class="mlab-seo-dot is-<?php echo esc_attr( Search_Console_Status::tone( $console_state ) ); ?>" aria-hidden="true"></span> <strong><?php echo esc_html( Search_Console_Status::label( $console_state ) ); ?></strong></p>
	<?php if ( $console_status['property'] && ! in_array( $console_state, array( 'restricted', 'site_moved' ), true ) ) : ?>
		<p class="description"><?php esc_html_e( 'Website selected in Insights:', 'mlab-seo' ); ?> <code><?php echo esc_html( $console_property ); ?></code></p>
	<?php endif; ?>
	<?php if ( $console_status['checked'] ) : ?>
		<p class="description"><?php esc_html_e( 'Last check:', 'mlab-seo' ); ?> <?php echo esc_html( wp_date( get_option( 'date_format' ) . ' H:i', $console_status['checked'] ) ); ?> · <?php echo 'insights' === $console_status['source'] ? esc_html__( 'Saved result from Insights', 'mlab-seo' ) : esc_html__( 'Checked through Insights', 'mlab-seo' ); ?></p>
	<?php endif; ?>
	<?php if ( $console_status['downloaded'] ) : ?>
		<p class="description"><?php esc_html_e( 'Last read by Google:', 'mlab-seo' ); ?> <?php echo esc_html( wp_date( get_option( 'date_format' ) . ' H:i', $console_status['downloaded'] ) ); ?></p>
	<?php endif; ?>
	<p class="description"><?php esc_html_e( 'A recorded sitemap does not mean that all pages are indexed.', 'mlab-seo' ); ?></p>
	<p class="mlab-seo-steps">
		<?php if ( Search_Console_Status::can_refresh() ) : ?>
			<button type="submit" form="mlab-seo-console-check" class="mlab-seo-btn"><?php esc_html_e( 'Check now', 'mlab-seo' ); ?></button>
		<?php endif; ?>
		<?php if ( defined( 'MLAB_INSIGHTS_VERSION' ) && 'restricted' !== $console_state ) : ?>
			<a class="mlab-seo-btn" href="<?php echo esc_url( $console_link ); ?>"><?php echo $console_config ? esc_html__( 'Configure in Insights', 'mlab-seo' ) : esc_html__( 'Details in Insights', 'mlab-seo' ); ?></a>
		<?php endif; ?>
		<a class="mlab-seo-btn" href="https://search.google.com/search-console/sitemaps" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open Search Console', 'mlab-seo' ); ?></a>
	</p>
</section>
