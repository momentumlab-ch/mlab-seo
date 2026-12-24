<?php
/**
 * Tells MomentumLab Monitor about SEO problems of the website. Without the monitor nothing happens.
 *
 * @package MomentumLab\SEO
 */

namespace MomentumLab\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Only signal codes and counts, no addresses. Sending and rating them is up to the monitor and its hub.
 */
final class Monitor_Signals {

	/**
	 * Registers the hooks.
	 */
	public function hooks() {
		add_filter( 'mlab_mon_signals', array( __CLASS__, 'collect' ) );
		foreach ( array( 'blog_public', 'show_on_front', 'page_on_front' ) as $option ) {
			add_action( 'update_option_' . $option, array( __CLASS__, 'announce' ), 10, 0 );
		}
		foreach ( array( 'added', 'updated', 'deleted' ) as $change ) {
			add_action( $change . '_post_meta', array( __CLASS__, 'meta_changed' ), 10, 3 );
		}
	}

	/**
	 * Adds the current signals to the report of the monitor.
	 *
	 * @param array<string,int> $signals Counts by signal code.
	 * @return array<string,int>
	 */
	public static function collect( $signals ) {
		$public = (bool) get_option( 'blog_public' );
		$own    = array(
			'seo_site_noindex' => $public ? 0 : 1,
			'seo_home_noindex' => $public && self::home_hidden() ? 1 : 0,
		);
		if ( License::is_pro() ) {
			$own['seo_new_404']      = Redirects::count_new( WEEK_IN_SECONDS );
			$own['seo_broken_links'] = count( Link_Check::broken() );
		}
		return array_merge( (array) $signals, array_filter( $own ) );
	}

	/**
	 * Whether the static home page is hidden from search engines.
	 *
	 * @return bool
	 */
	private static function home_hidden() {
		$front = (int) get_option( 'page_on_front' );
		return $front && Context::is_front( $front ) && Context::for_post( $front )['noindex'];
	}

	/**
	 * Asks the monitor for a report soon, so a hidden website does not wait for the next regular one.
	 */
	public static function announce() {
		do_action( 'mlab_mon_signals_changed' );
	}

	/**
	 * Announces a changed noindex setting of the home page.
	 *
	 * @param int|int[] $meta_id Meta ID, a list of IDs after deleting.
	 * @param int       $post_id Post ID.
	 * @param string    $key     Meta key.
	 */
	public static function meta_changed( $meta_id, $post_id, $key ) {
		if ( Post_Meta::PREFIX . 'noindex' === $key && Context::is_front( $post_id ) ) {
			self::announce();
		}
	}
}
