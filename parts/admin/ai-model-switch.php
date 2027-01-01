<?php
/**
 * Notice after the saved OpenAI model was replaced: keep the default or use the old model again.
 *
 * @package MomentumLab\SEO
 */

namespace MomentumLab\SEO;

defined( 'ABSPATH' ) || exit;

?>
<div class="notice inline notice-info">
	<p>
		<?php
		/* translators: 1: old model, 2: date, 3: new model. */
		echo esc_html( sprintf( __( 'OpenAI offers the model %1$s only until %2$s. This website now uses the current default %3$s. You do not have to do anything.', 'mlab-seo' ), AI_Model_Switch::OLD, AI_Model_Switch::last_day(), AI::MODELS['openai'] ) );
		?>
	</p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="mlab_seo_ai_model" />
		<?php wp_nonce_field( 'mlab_seo_ai_model', '_wpnonce', false ); ?>
		<p class="mlab-seo-steps">
			<button type="submit" class="mlab-seo-btn is-primary" name="decision" value="dismiss"><?php esc_html_e( 'Got it', 'mlab-seo' ); ?></button>
			<?php if ( AI_Model_Switch::can_restore() ) : ?>
				<button type="submit" class="mlab-seo-btn" name="decision" value="restore">
					<?php
					/* translators: %s: model name. */
					echo esc_html( sprintf( __( 'Use %s again', 'mlab-seo' ), AI_Model_Switch::OLD ) );
					?>
				</button>
			<?php endif; ?>
		</p>
	</form>
</div>
