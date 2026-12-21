<?php
/**
 * Settings, verification codes for Search Console, Bing and others.
 *
 * @package MomentumLab\SEO
 * @var array $s   Settings.
 * @var bool  $pro Pro active.
 */

namespace MomentumLab\SEO;

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included inside Admin::part(), the variables are local.

?>
<?php Admin::part( 'search-console-status' ); ?>
<p class="mlab-seo-hint"><?php esc_html_e( 'Optional verification tags. If your website is already verified through DNS or another method, leave these fields empty. These codes do not connect a Google account or check the sitemap.', 'mlab-seo' ); ?></p>
<table class="form-table" role="presentation">
	<?php Fields::rows( array_keys( Settings::VERIFY ) ); ?>
</table>
