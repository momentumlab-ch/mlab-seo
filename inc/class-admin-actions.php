<?php
/**
 * Form handlers of the SEO screens (admin-post.php) and the notices after them.
 *
 * Every handler checks the capability and a nonce before it changes anything.
 *
 * @package MomentumLab\SEO
 */

namespace MomentumLab\SEO;

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.Security.NonceVerification.Missing -- Handlers call verify() before reading forms; undo uses its own nonce plus Rest::undo() per-page capability check.

/**
 * Handles settings, redirects, licence, access check, link check and imports.
 */
final class Admin_Actions {

	/**
	 * Registers hooks.
	 */
	public function hooks() {
		add_action( 'admin_post_mlab_seo_undo', array( $this, 'handle_undo' ) );
		add_action( 'admin_post_mlab_seo_export', array( $this, 'handle_export' ) );
		add_action( 'admin_post_mlab_seo_search_console', array( $this, 'handle_search_console' ) );
		add_action( 'admin_post_mlab_seo_save', array( $this, 'handle_settings' ) );
		add_action( 'admin_post_mlab_seo_redirects', array( $this, 'handle_redirects' ) );
		add_action( 'admin_post_mlab_seo_license', array( $this, 'handle_license' ) );
		add_action( 'admin_post_mlab_seo_check', array( $this, 'handle_check' ) );
		add_action( 'admin_post_mlab_seo_import', array( $this, 'handle_import' ) );
		add_action( 'admin_post_mlab_seo_redirect_import', array( $this, 'handle_redirect_import' ) );
		add_action( 'admin_post_mlab_seo_link_check', array( $this, 'handle_link_check' ) );
		add_action( 'admin_post_mlab_seo_bulk', array( $this, 'handle_bulk' ) );
		add_action( 'admin_post_mlab_seo_setup_done', array( $this, 'handle_setup_done' ) );
		add_action( 'admin_post_mlab_seo_ai_decide', array( $this, 'handle_ai_decide' ) );
		add_action( 'admin_post_mlab_seo_ai_model', array( $this, 'handle_ai_model' ) );
	}

	/** Decision about the replaced OpenAI model: keep the default or use the old model again. */
	public function handle_ai_model() {
		$this->verify( 'mlab_seo_ai_model', true );
		if ( isset( $_POST['decision'] ) && 'restore' === $_POST['decision'] ) {
			$this->back( 'mlab-seo-settings', 'ai', AI_Model_Switch::restore() ? 'ai_model_restored' : 'ai_model_refused' );
		}
		AI_Model_Switch::dismiss();
		$this->back( 'mlab-seo-settings', 'ai', 'ai_model_kept' );
	}

	/** Explicit, nonce-protected read using the existing Insights connection. */
	public function handle_search_console() {
		$this->verify( 'mlab_seo_search_console', true );
		$result = Search_Console_Status::refresh();
		$page = isset( $_POST['return_page'] ) ? sanitize_key( wp_unslash( $_POST['return_page'] ) ) : '';
		$segment = isset( $_POST['return_segment'] ) ? sanitize_key( wp_unslash( $_POST['return_segment'] ) ) : '';
		if ( ! in_array( $page, array( Admin::PAGE, 'mlab-seo-settings', 'mlab-seo-setup' ), true ) || ! isset( mlab_seo_admin_pages()[ $page ]['segments'][ $segment ] ) ) {
			$page = 'mlab-seo-settings';
			$segment = 'sitemap';
		}
		$this->back( $page, $segment, is_wp_error( $result ) ? 'console_wait' : 'console_checked' );
	}

	/** Downloads settings without API keys, licence secrets or the IndexNow key. */
	public function handle_export() {
		$this->verify( 'mlab_seo_export', true );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="mlab-seo-settings.json"' );
		echo wp_json_encode( Settings::export(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON download, not HTML.
		exit;
	}

	/** Restores one sheet edit after checking both the nonce and the page capability. */
	public function handle_undo() {
		check_admin_referer( 'mlab_seo_undo' );
		$result = Rest::undo( isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0 );
		if ( is_wp_error( $result ) ) { wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 409 ) ); }
		$this->back( Admin::PAGE, '', 'saved' );
	}

	/**
	 * Keys of a segment that saves settings, or null when the segment does not exist.
	 *
	 * @param string $page    Menu slug.
	 * @param string $segment Segment key.
	 * @return string[]|null
	 */
	public static function segment_keys( $page, $segment ) {
		$pages = mlab_seo_admin_pages();
		$keys  = $pages[ $page ]['segments'][ $segment ]['keys'] ?? null;
		return is_array( $keys ) ? array_values( array_filter( $keys, array( Admin::class, 'may_change' ) ) ) : null;
	}

	/**
	 * Whether a segment is for administrators only, even when editors may use the SEO screens.
	 *
	 * @param string $page    Menu slug.
	 * @param string $segment Segment key.
	 * @return bool
	 */
	public static function segment_admin_only( $page, $segment ) {
		return ! empty( mlab_seo_admin_pages()[ $page ]['segments'][ $segment ]['admin'] );
	}

	/**
	 * Redirect back to a screen with a notice.
	 *
	 * @param string $page    Menu slug.
	 * @param string $segment Segment key.
	 * @param string $notice  Notice key.
	 * @param array  $args    Extra query arguments.
	 */
	private function back( $page, $segment, $notice, array $args = array() ) {
		wp_safe_redirect( Admin::url( $page, $segment, array_merge( array( 'mlab_seo_notice' => $notice ), $args ) ) );
		exit;
	}

	/**
	 * Capability and nonce check for form handlers.
	 *
	 * @param string $action     Nonce action.
	 * @param bool   $admin_only Licence and import: administrators only.
	 */
	private function verify( $action, $admin_only = false ) {
		if ( ! current_user_can( $admin_only ? Admin::admin_capability() : Admin::capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'mlab-seo' ), 403 );
		}
		check_admin_referer( $action );
	}

	/**
	 * Saves the settings of one segment (fallback when JavaScript is off).
	 */
	public function handle_settings() {
		$page    = isset( $_POST['mlab_seo_page'] ) ? sanitize_key( wp_unslash( $_POST['mlab_seo_page'] ) ) : '';
		$segment = isset( $_POST['mlab_seo_segment'] ) ? sanitize_key( wp_unslash( $_POST['mlab_seo_segment'] ) ) : '';
		$this->verify( 'mlab_seo_save', self::segment_admin_only( $page, $segment ) );
		$keys    = self::segment_keys( $page, $segment );
		if ( null === $keys ) {
			wp_die( esc_html__( 'Unknown settings form.', 'mlab-seo' ), 400 );
		}
		$values = isset( $_POST['mlab_seo'] ) && is_array( $_POST['mlab_seo'] ) ? $_POST['mlab_seo'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Sanitised and unslashed in Settings::sanitize().
		Settings::save_keys( $values, $keys );
		$this->back( $page, $segment, 'saved' );
	}

	/**
	 * Approves or rejects an AI draft, and creates translation drafts after an approval.
	 */
	public function handle_ai_decide() {
		check_admin_referer( 'mlab_seo_ai_decide' );
		$post_id  = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$variant  = isset( $_POST['variant'] ) ? absint( $_POST['variant'] ) : 0;
		$decision = isset( $_POST['decision'] ) ? sanitize_key( wp_unslash( $_POST['decision'] ) ) : '';
		if ( ! $post_id || ! License::is_pro() || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'mlab-seo' ), 403 );
		}
		if ( 'reject' === $decision ) {
			AI_Suggestions::reject( $post_id );
			$this->back( 'mlab-seo-pages', 'ai', 'ai_rejected' );
		}
		if ( ! AI_Suggestions::approve( $post_id, $variant ) ) {
			$this->back( 'mlab-seo-pages', 'ai', 'ai_gone' );
		}
		if ( 'approve_translate' !== $decision ) {
			$this->back( 'mlab-seo-pages', 'ai', 'ai_approved' );
		}
		$result = AI_Suggestions::translate( $post_id );
		$ok     = count( array_filter( $result, fn ( $status ) => 'ok' === $status ) );
		$this->back(
			'mlab-seo-pages',
			'ai',
			'ai_translated',
			array(
				'mlab_seo_ok'   => $ok,
				'mlab_seo_fail' => count( $result ) - $ok,
			)
		);
	}

	/**
	 * Marks the quick setup as done and returns to the overview.
	 */
	public function handle_setup_done() {
		$this->verify( 'mlab_seo_setup_done' );
		update_option( Admin::SETUP_DONE, 1, false );
		$this->back( Admin::PAGE, '', 'setup_done' );
	}

	/**
	 * Saves the redirect rules, or handles one click in the 404 list (Pro).
	 */
	public function handle_redirects() {
		$this->verify( 'mlab_seo_redirects' );
		if ( License::is_pro() ) {
			$rows = self::posted_redirects();
			if ( null === $rows ) {
				$this->back( 'mlab-seo-redirects', '', 'redirects_cut' );
			}
			Settings::save_keys( array( 'auto_redirect' => empty( $_POST['mlab_seo_auto_redirect'] ) ? 0 : 1 ), array( 'auto_redirect' ) );
			Redirects::save( $rows );
			$this->handle_404_click();
		}
		if ( ! empty( $_POST['mlab_seo_clear_log'] ) ) {
			delete_option( Redirects::LOG );
		}
		$this->back( 'mlab-seo-redirects', '', 'saved', self::log_page() );
	}

	/**
	 * The page of the 404 list the form was sent from, as query argument.
	 *
	 * @return array<string,int>
	 */
	private static function log_page() {
		$page = isset( $_POST['mlab_seo_log_page'] ) ? absint( $_POST['mlab_seo_log_page'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in handle_redirects().
		return $page > 1 ? array( 'log_page' => $page ) : array();
	}

	/**
	 * Redirect rows of the form, slashed. The script sends them as one JSON field, because PHP silently drops
	 * fields above max_input_vars. Without the script a last field shows whether all rows have arrived.
	 *
	 * @return array|null Null when the list is incomplete and must not replace the stored rules.
	 */
	private static function posted_redirects() {
		if ( isset( $_POST['mlab_seo_redirects_json'] ) ) {
			$rows = json_decode( wp_unslash( $_POST['mlab_seo_redirects_json'] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitised in Redirects::save().
			return is_array( $rows ) ? wp_slash( array_filter( $rows, 'is_array' ) ) : null;
		}
		if ( ! isset( $_POST['mlab_seo_redirects_end'] ) ) {
			return null;
		}
		return isset( $_POST['mlab_seo_redirects'] ) && is_array( $_POST['mlab_seo_redirects'] ) ? $_POST['mlab_seo_redirects'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Sanitised and unslashed in Redirects::save().
	}

	/**
	 * One click in the 404 list: redirect to the suggested (or edited) target, stop logging one or all selected
	 * addresses, or move a technical request to the list.
	 * Nonce and capability are checked in handle_redirects().
	 */
	private function handle_404_click() {
		$fix = isset( $_POST['mlab_seo_404_fix'] ) ? sanitize_text_field( wp_unslash( $_POST['mlab_seo_404_fix'] ) ) : '';
		if ( '' !== $fix ) {
			$targets = isset( $_POST['mlab_seo_404_target'] ) && is_array( $_POST['mlab_seo_404_target'] ) ? wp_unslash( $_POST['mlab_seo_404_target'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitised in Redirects::fix().
			$target  = (string) ( $targets[ md5( $fix ) ] ?? '' );
			$this->back( 'mlab-seo-redirects', '', Redirects::fix( $fix, $target ) ? 'redirect_added' : 'no_target', self::log_page() );
		}
		$ignore = isset( $_POST['mlab_seo_404_ignore'] ) ? sanitize_text_field( wp_unslash( $_POST['mlab_seo_404_ignore'] ) ) : '';
		if ( '' !== $ignore ) {
			Redirects::ignore( $ignore );
			$this->back( 'mlab-seo-redirects', '', 'ignored', self::log_page() );
		}
		$keep = isset( $_POST['mlab_seo_404_keep'] ) ? sanitize_text_field( wp_unslash( $_POST['mlab_seo_404_keep'] ) ) : '';
		if ( '' !== $keep ) {
			Missing_Pages::keep( $keep );
			$this->back( 'mlab-seo-redirects', '', 'moved', self::log_page() );
		}
		if ( ! empty( $_POST['mlab_seo_404_ignore_picked'] ) ) {
			$picked = self::picked_404();
			array_map( array( Redirects::class, 'ignore' ), $picked );
			$this->back( 'mlab-seo-redirects', '', $picked ? 'ignored_picked' : 'none_picked', array( 'mlab_seo_count' => count( $picked ) ) + self::log_page() );
		}
	}

	/**
	 * Selected addresses of the 404 list. Nonce and capability are checked in handle_redirects().
	 *
	 * @return list<string>
	 */
	private static function picked_404() {
		$picked = isset( $_POST['mlab_seo_404_pick'] ) && is_array( $_POST['mlab_seo_404_pick'] ) ? array_filter( wp_unslash( $_POST['mlab_seo_404_pick'] ), 'is_string' ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitised in the next line.
		return array_values( array_filter( array_map( 'sanitize_text_field', $picked ) ) );
	}

	/**
	 * Activates or removes the licence key.
	 */
	public function handle_license() {
		$this->verify( 'mlab_seo_license', true );
		if ( ! empty( $_POST['mlab_seo_license_remove'] ) ) {
			License::deactivate();
			$this->back( 'mlab-seo-settings', 'license', 'license_removed' );
		}
		$key  = isset( $_POST['mlab_seo_license_key'] ) ? sanitize_text_field( wp_unslash( $_POST['mlab_seo_license_key'] ) ) : '';
		$data = License::activate( $key );
		$this->back( 'mlab-seo-settings', 'license', 'valid' === $data['status'] ? 'license_ok' : 'license_failed' );
	}

	/**
	 * Runs the crawler access check.
	 */
	public function handle_check() {
		$this->verify( 'mlab_seo_check' );
		set_transient( Admin::CHECK_TRANSIENT, array( time(), Crawlers::access_check() ), WEEK_IN_SECONDS );
		$this->back( 'mlab-seo-ai', 'crawlers', 'checked' );
	}

	/**
	 * Starts the broken link check now (Pro).
	 */
	public function handle_link_check() {
		$this->verify( 'mlab_seo_link_check' );
		if ( License::is_pro() && ! Link_Check::running() ) {
			Link_Check::start();
		}
		$this->back( 'mlab-seo-pages', 'content', 'links_started' );
	}

	/**
	 * Imports SEO data from another plugin.
	 */
	public function handle_import() {
		$this->verify( 'mlab_seo_import', true );
		$source = isset( $_POST['mlab_seo_import_source'] ) ? sanitize_key( wp_unslash( $_POST['mlab_seo_import_source'] ) ) : '';
		$result = Import::run( $source, ! empty( $_POST['mlab_seo_import_overwrite'] ) );
		Dashboard::flush_cache();
		$this->back(
			'mlab-seo-settings',
			'import',
			'imported',
			array(
				'mlab_seo_posts' => $result['posts'],
				'mlab_seo_terms' => $result['terms'],
			)
		);
	}

	/**
	 * Imports redirects from another plugin.
	 */
	public function handle_redirect_import() {
		$this->verify( 'mlab_seo_redirect_import', true );
		$source = isset( $_POST['mlab_seo_redirect_source'] ) ? sanitize_key( wp_unslash( $_POST['mlab_seo_redirect_source'] ) ) : '';
		$this->back( 'mlab-seo-settings', 'import', 'redirects_imported', array( 'mlab_seo_imported' => Redirect_Import::run( $source ) ) );
	}

	/**
	 * Bulk action of the page list: hide from or show in search engines.
	 * Needs the settings capability for the screen and edit rights for every single page.
	 */
	public function handle_bulk() {
		$this->verify( 'mlab_seo_bulk' );
		$action = isset( $_POST['mlab_seo_bulk_action'] ) ? sanitize_key( wp_unslash( $_POST['mlab_seo_bulk_action'] ) ) : '';
		$ids    = isset( $_POST['post'] ) && is_array( $_POST['post'] ) ? array_map( 'absint', wp_unslash( $_POST['post'] ) ) : array();
		$done   = 0;
		if ( in_array( $action, array( 'noindex', 'index' ), true ) ) {
			foreach ( array_slice( array_filter( $ids ), 0, 200 ) as $id ) {
				if ( current_user_can( 'edit_post', $id ) && in_array( get_post_type( $id ), Post_Meta::post_types(), true ) ) {
					Meta_Box::store( $id, 'noindex', 'noindex' === $action ? 1 : 0 );
					++$done;
				}
			}
			Dashboard::flush_cache();
			Crawlers::flush_cache();
		}
		$this->back( 'mlab-seo-pages', '', 'bulk_done', array( 'mlab_seo_count' => $done ) );
	}

	/**
	 * Prints the notice after a form was sent.
	 */
	public static function notice() {
		$notice   = isset( $_GET['mlab_seo_notice'] ) ? sanitize_key( wp_unslash( $_GET['mlab_seo_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$messages = self::notice_messages();
		if ( isset( $messages[ $notice ] ) ) {
			printf( '<div class="notice inline notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $messages[ $notice ][0] ), esc_html( $messages[ $notice ][1] ) );
		}
	}

	/**
	 * A number from the query string, for notices.
	 *
	 * @param string $key Query key.
	 * @return int
	 */
	private static function query_number( $key ) {
		return isset( $_GET[ $key ] ) ? absint( $_GET[ $key ] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
	}

	/**
	 * Notice texts by notice key: array( type, text ).
	 *
	 * @return array<string,array{0:string,1:string}>
	 */
	private static function notice_messages() {
		return array(
			'console_wait'       => array( 'info', __( 'No new check was started. Review the connection in Insights, or wait a minute if a refresh is already running.', 'mlab-seo' ) ),
			'console_checked'    => array( 'info', __( 'Check finished. The Google status is shown below.', 'mlab-seo' ) ),
			'saved'              => array( 'success', __( 'Settings saved.', 'mlab-seo' ) ),
			'ai_model_kept'      => array( 'success', __( 'The current default model stays in use.', 'mlab-seo' ) ),
			/* translators: 1: old model, 2: date. */
			'ai_model_restored'  => array( 'success', sprintf( __( '%1$s is in use again, until %2$s. Clear the field “Model” before then, otherwise AI writing stops working.', 'mlab-seo' ), AI_Model_Switch::OLD, AI_Model_Switch::last_day() ) ),
			'ai_model_refused'   => array( 'error', __( 'Nothing was changed: another model is already saved, or OpenAI no longer offers the previous one.', 'mlab-seo' ) ),
			'ai_approved'        => array( 'success', __( 'Approved. The texts are now the SEO title and description.', 'mlab-seo' ) ),
			'ai_rejected'        => array( 'success', __( 'Rejected. The draft was deleted.', 'mlab-seo' ) ),
			'ai_gone'            => array( 'error', __( 'This draft does not exist any more. Please reload the list.', 'mlab-seo' ) ),
			/* translators: 1: number of translation drafts created, 2: number that failed. */
			'ai_translated'      => array( 'success', sprintf( __( 'Approved. Translation drafts: %1$d created, %2$d not possible (no translation, no texts, or the AI provider refused). The drafts wait below for approval.', 'mlab-seo' ), self::query_number( 'mlab_seo_ok' ), self::query_number( 'mlab_seo_fail' ) ) ),
			'setup_done'         => array( 'success', __( 'Setup finished. You can run it again any time under Setup.', 'mlab-seo' ) ),
			'checked'            => array( 'success', __( 'Access check finished.', 'mlab-seo' ) ),
			'license_ok'         => array( 'success', __( 'Licence activated. Pro features are unlocked.', 'mlab-seo' ) ),
			'license_failed'     => array( 'error', License::data()['message'] ? License::data()['message'] : __( 'The licence could not be activated.', 'mlab-seo' ) ),
			'license_removed'    => array( 'success', __( 'Licence key removed.', 'mlab-seo' ) ),
			'redirect_added'     => array( 'success', __( 'Redirect added. The address was removed from the 404 list.', 'mlab-seo' ) ),
			'redirects_cut'      => array( 'error', __( 'Nothing was saved: the server did not receive the complete list of redirects. Your existing redirects are unchanged. Reload the page and try again.', 'mlab-seo' ) ),
			'no_target'          => array( 'error', __( 'Please enter a target for the redirect.', 'mlab-seo' ) ),
			'ignored'            => array( 'success', __( 'The address is not logged any more.', 'mlab-seo' ) ),
			/* translators: %d: number of addresses. */
			'ignored_picked'     => array( 'success', sprintf( _n( '%d address is not logged any more.', '%d addresses are not logged any more.', self::query_number( 'mlab_seo_count' ), 'mlab-seo' ), self::query_number( 'mlab_seo_count' ) ) ),
			'none_picked'        => array( 'error', __( 'Please select at least one address.', 'mlab-seo' ) ),
			'moved'              => array( 'success', __( 'The address is now in the list of pages not found.', 'mlab-seo' ) ),
			'links_started'      => array( 'success', __( 'The link check runs in the background and takes a few minutes. Reload this page later.', 'mlab-seo' ) ),
			/* translators: %d: number of redirects. */
			'redirects_imported' => array( 'success', sprintf( __( 'Import finished: %d redirects added.', 'mlab-seo' ), self::query_number( 'mlab_seo_imported' ) ) ),
			/* translators: 1: number of pages and posts, 2: number of categories and tags. */
			'imported'           => array( 'success', sprintf( __( 'Import finished: %1$d pages and posts, %2$d categories and tags updated.', 'mlab-seo' ), self::query_number( 'mlab_seo_posts' ), self::query_number( 'mlab_seo_terms' ) ) ),
			/* translators: %d: number of pages. */
			'bulk_done'          => array( 'success', sprintf( _n( '%d page changed.', '%d pages changed.', self::query_number( 'mlab_seo_count' ), 'mlab-seo' ), self::query_number( 'mlab_seo_count' ) ) ),
		);
	}
}
