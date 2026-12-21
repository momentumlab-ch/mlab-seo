<?php
/**
 * AEO/GEO checks and optional, manually adopted AI drafts.
 *
 * @package MomentumLab\SEO
 */

namespace MomentumLab\SEO;

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Local to Meta_Box::render().
?>
<div class="mlab-seo__panel" data-panel="aeo" role="tabpanel" hidden>
	<p><?php esc_html_e( 'Checks use the last saved content. Save and reload to refresh. These editorial signals are not a visibility score or a guarantee of AI citations.', 'mlab-seo' ); ?></p>
	<?php Visibility::report( $post ); ?>
	<h3><?php esc_html_e( 'Optional AI assistance', 'mlab-seo' ); ?> <span class="mlab-seo__pro">Pro</span></h3>
	<?php if ( AI::enabled() ) : ?>
		<div class="mlab-seo-visibility-ai" data-post-id="<?php echo (int) $id; ?>">
			<p><?php esc_html_e( 'Create an answer, related FAQs and improvement ideas with the configured Claude or OpenAI API. Only the saved page title, language, up to 6,000 characters of text and up to 10 existing reference links are sent. Links are not fetched. No content is published automatically. Review every fact and source.', 'mlab-seo' ); ?></p>
			<p><label><input type="checkbox" class="mlab-seo-visibility-consent" /> <?php esc_html_e( 'Send this saved content to the configured AI provider for a draft.', 'mlab-seo' ); ?></label></p>
			<p><button type="button" class="button mlab-seo-visibility-generate" disabled><?php esc_html_e( 'Create AI draft', 'mlab-seo' ); ?></button> <button type="button" class="button-link mlab-seo-visibility-load"><?php esc_html_e( 'Load saved draft', 'mlab-seo' ); ?></button></p>
			<p class="mlab-seo-visibility-status" role="status" aria-live="polite"></p>
			<div class="mlab-seo-visibility-result" hidden>
				<label class="mlab-seo__label"><?php esc_html_e( 'Draft for review (copy in the classic editor)', 'mlab-seo' ); ?><textarea class="widefat mlab-seo-visibility-text" rows="12" readonly></textarea></label>
				<p><button type="button" class="button mlab-seo-visibility-insert"><?php esc_html_e( 'Insert answer and FAQs into block editor', 'mlab-seo' ); ?></button> <button type="button" class="button-link mlab-seo-visibility-discard"><?php esc_html_e( 'Discard saved draft', 'mlab-seo' ); ?></button></p>
			</div>
		</div>
	<?php else : ?>
		<p><?php esc_html_e( 'Manual checks and blocks work without an API key. For optional AI drafts, enable Pro and configure a provider, key, consent and monthly limit under Settings › AI writing. Claude.ai and ChatGPT subscriptions are separate from API access and billing.', 'mlab-seo' ); ?></p>
	<?php endif; ?>
</div>
