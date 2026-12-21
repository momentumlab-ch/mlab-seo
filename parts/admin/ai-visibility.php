<?php
/**
 * AEO/GEO workspace: practical checks, existing settings and honest measurement.
 *
 * @package MomentumLab\SEO
 */

namespace MomentumLab\SEO;

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Local to Admin::part().

$page_number = isset( $_GET['visibility_page'] ) ? max( 1, absint( $_GET['visibility_page'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only pagination.
$pages       = get_posts( array( 'post_type' => Post_Meta::post_types(), 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => 21, 'offset' => ( $page_number - 1 ) * 20, 'orderby' => 'ID', 'order' => 'DESC', 'no_found_rows' => true ) );
$selected_id = isset( $_GET['visibility_post'] ) ? absint( $_GET['visibility_post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only report; per-post capability checked below.
$selected    = $selected_id ? get_post( $selected_id ) : null;
?>
<p class="mlab-seo-hint"><?php esc_html_e( 'AEO helps people find clear answers. GEO concerns visibility in generative search. Both rely on accessible, useful and trustworthy content. These checks use saved content and settings; they do not measure rankings, citations or live crawler access.', 'mlab-seo' ); ?></p>
<div class="mlab-seo-grid is-2">
	<div>
		<h2><?php esc_html_e( '1. Access and identity', 'mlab-seo' ); ?></h2>
		<p><?php echo get_option( 'blog_public' ) ? esc_html__( 'WordPress search visibility is enabled. Check individual noindex rules and your CDN/firewall too.', 'mlab-seo' ) : esc_html__( 'Search visibility is disabled in WordPress. Review Settings › Reading before expecting discovery.', 'mlab-seo' ); ?></p>
		<p><a href="<?php echo esc_url( Admin::url( 'mlab-seo-ai', 'crawlers' ) ); ?>"><?php esc_html_e( 'Search and training crawler permissions', 'mlab-seo' ); ?></a> · <a href="<?php echo esc_url( Admin::url( 'mlab-seo-search', 'publisher' ) ); ?>"><?php esc_html_e( 'Organisation, local facts and official profiles', 'mlab-seo' ); ?></a></p>
	</div>
	<div>
		<h2><?php esc_html_e( '2. Answers people can trust', 'mlab-seo' ); ?></h2>
		<p><?php esc_html_e( 'Use original knowledge, clear explanations and references where claims need support. Add the Answer & sources block or the existing FAQ block in the editor. Visible content and structured data stay aligned. No special AI schema is required.', 'mlab-seo' ); ?></p>
		<p><a href="<?php echo esc_url( Admin::url( 'mlab-seo-settings', 'ai' ) ); ?>"><?php esc_html_e( 'Configure Claude or OpenAI for optional draft assistance', 'mlab-seo' ); ?></a></p>
	</div>
</div>
<h2><?php esc_html_e( '3. Check a page', 'mlab-seo' ); ?></h2>
<p><?php esc_html_e( 'Open AEO & GEO in a page’s SEO box for checks and optional AI drafts. Existing content is never rewritten automatically.', 'mlab-seo' ); ?></p>
<?php if ( $selected && in_array( $selected->post_type, Post_Meta::post_types(), true ) && current_user_can( 'edit_post', $selected->ID ) ) : ?>
	<h3><?php echo esc_html( Context::plain_title( $selected ) ); ?></h3>
	<?php Visibility::report( $selected ); ?>
<?php endif; ?>
<table class="widefat striped">
	<thead><tr><th><?php esc_html_e( 'Published page', 'mlab-seo' ); ?></th><th><?php esc_html_e( 'Actions', 'mlab-seo' ); ?></th></tr></thead>
	<tbody>
	<?php foreach ( array_slice( $pages, 0, 20 ) as $visibility_post ) : ?>
		<?php if ( ! current_user_can( 'edit_post', $visibility_post->ID ) ) { continue; } ?>
		<tr><th scope="row"><?php echo esc_html( Context::plain_title( $visibility_post ) ); ?></th><td><a href="<?php echo esc_url( add_query_arg( array( 'visibility_post' => $visibility_post->ID, 'visibility_page' => $page_number ), Admin::url( 'mlab-seo-ai' ) ) . '#visibility' ); ?>"><?php esc_html_e( 'Check', 'mlab-seo' ); ?></a> · <a href="<?php echo esc_url( (string) get_edit_post_link( $visibility_post->ID ) ); ?>"><?php esc_html_e( 'Edit', 'mlab-seo' ); ?></a></td></tr>
	<?php endforeach; ?>
	</tbody>
</table>
<p>
	<?php if ( $page_number > 1 ) : ?><a href="<?php echo esc_url( add_query_arg( 'visibility_page', $page_number - 1, Admin::url( 'mlab-seo-ai' ) ) . '#visibility' ); ?>"><?php esc_html_e( 'Previous', 'mlab-seo' ); ?></a><?php endif; ?>
	<?php if ( count( $pages ) > 20 ) : ?><a href="<?php echo esc_url( add_query_arg( 'visibility_page', $page_number + 1, Admin::url( 'mlab-seo-ai' ) ) . '#visibility' ); ?>"><?php esc_html_e( 'Next', 'mlab-seo' ); ?></a><?php endif; ?>
</p>
<h2><?php esc_html_e( '4. Measure outcomes', 'mlab-seo' ); ?></h2>
<p><?php esc_html_e( 'Compare Search Console and Bing performance, qualified enquiries and bookings. In your analytics tool, segment referrals from ChatGPT, Claude, Perplexity and other assistants. Referral visits are not the same as all AI mentions; missing referrers and zero-click answers create gaps. This plugin does not install tracking or claim to measure AI market share.', 'mlab-seo' ); ?></p>
<p><?php esc_html_e( 'Keep business listings, merchant/product data, images, video descriptions, accessibility and internal links consistent. IndexNow can notify participating engines of updates; it does not guarantee indexing. llms.txt remains optional and does not improve Google rankings.', 'mlab-seo' ); ?></p>
<p><a href="https://developers.google.com/search/docs/fundamentals/ai-optimization-guide" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Google’s AI search guidance', 'mlab-seo' ); ?></a> · <a href="https://developers.openai.com/api/docs/bots" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'OpenAI crawler documentation', 'mlab-seo' ); ?></a></p>
