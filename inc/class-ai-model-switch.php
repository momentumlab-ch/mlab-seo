<?php
/**
 * One-time replacement of a saved OpenAI model that the provider switches off, with a notice and a way back.
 *
 * @package MomentumLab\SEO
 */

namespace MomentumLab\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Clears the saved model gpt-4o-mini, so the website follows the default of the plugin.
 */
final class AI_Model_Switch {

	/**
	 * Flag after the replacement. Exists only until an administrator has decided.
	 */
	const OPTION = 'mlab_seo_ai_model_replaced';

	/**
	 * The only model that is replaced. Other saved models are a choice of the website and stay.
	 */
	const OLD = 'gpt-4o-mini';

	/**
	 * First day (UTC) without the old model: shutdown_date of GET /v1/models/gpt-4o-mini, checked on 2027-01-01.
	 */
	const SHUTDOWN = '2027-01-14';

	/**
	 * Replaces the old model. Called once by the upgrade to 1.19.1.
	 */
	public static function run() {
		if ( self::OLD !== trim( (string) Settings::get( 'ai_model' ) ) ) {
			return;
		}
		self::set_model( '' );
		update_option( self::OPTION, 1, false );
	}

	/**
	 * Whether the old model can be used again: still offered, and no newer choice was saved.
	 *
	 * @param int|null $now Time, for tests.
	 * @return bool
	 */
	public static function can_restore( $now = null ) {
		return self::pending() && ( $now ?? time() ) < self::shutdown();
	}

	/**
	 * Saves the old model again.
	 *
	 * @param int|null $now Time, for tests.
	 * @return bool False when nothing was changed.
	 */
	public static function restore( $now = null ) {
		if ( ! self::can_restore( $now ) ) {
			return false;
		}
		self::set_model( self::OLD );
		self::dismiss();
		return true;
	}

	/**
	 * Ends the notice and keeps the new default.
	 */
	public static function dismiss() {
		delete_option( self::OPTION );
	}

	/**
	 * Notice for administrators on the overview and the AI settings.
	 *
	 * @param string $page    Menu slug.
	 * @param string $segment Segment key.
	 */
	public static function notice( $page, $segment ) {
		$here = Admin::PAGE === $page || ( 'mlab-seo-settings' === $page && 'ai' === $segment );
		if ( $here && current_user_can( Admin::admin_capability() ) && self::pending() ) {
			Admin::part( 'ai-model-switch' );
		}
	}

	/**
	 * Last day on which the old model is offered, in the date format of the website.
	 *
	 * @return string
	 */
	public static function last_day() {
		return (string) wp_date( (string) get_option( 'date_format' ), self::shutdown() - DAY_IN_SECONDS, new \DateTimeZone( 'UTC' ) );
	}

	/**
	 * Start of the first day without the old model.
	 *
	 * @return int
	 */
	private static function shutdown() {
		return (int) strtotime( self::SHUTDOWN . ' UTC' );
	}

	/**
	 * Whether the model was replaced, nobody has decided yet and the field is still empty.
	 *
	 * @return bool
	 */
	private static function pending() {
		return (bool) get_option( self::OPTION ) && '' === trim( (string) Settings::get( 'ai_model' ) );
	}

	/**
	 * Saves only the model, all other settings stay as stored.
	 *
	 * @param string $model Model name or an empty string for the default.
	 */
	private static function set_model( $model ) {
		Settings::save_keys( array( 'ai_model' => $model ), array( 'ai_model' ) );
	}
}
