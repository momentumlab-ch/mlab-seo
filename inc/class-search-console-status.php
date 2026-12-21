<?php
/**
 * Read-only Search Console status through the existing MomentumLab Insights connection.
 * No credentials are read or copied. Screen rendering never contacts Google.
 *
 * @package MomentumLab\SEO
 */

namespace MomentumLab\SEO;

defined( 'ABSPATH' ) || exit;

/** A bounded, read-only bridge to the existing Insights connection. */
final class Search_Console_Status {
	const MAX_AGE = DAY_IN_SECONDS;
	const COOLDOWN = 'mlab_seo_gsc_cooldown_';
	const CACHE = 'mlab_seo_gsc_v1_';

	/** Empty, deliberately neutral result. */
	private static function empty_status() {
		return array( 'state' => 'unavailable', 'checked' => 0, 'downloaded' => 0, 'errors' => 0, 'warnings' => 0, 'property' => '', 'sitemap' => home_url( '/wp-sitemap.xml' ), 'source' => '', 'key' => '' );
	}

	/** Read access respects both plugins' configured roles. */
	private static function allowed() {
		$cap = function_exists( 'mlab_insights_refresh_capability' ) ? \mlab_insights_refresh_capability() : 'manage_options';
		return current_user_can( Admin::capability() ) && is_string( $cap ) && current_user_can( $cap );
	}

	/** Local configuration only, never service-account keys or tokens. */
	private static function context() {
		$out = self::empty_status();
		if ( ! defined( 'MLAB_INSIGHTS_VERSION' ) || ! function_exists( 'mlab_insights_settings' ) || ! function_exists( 'mlab_insights_report' ) ) {
			return $out;
		}
		if ( ! self::allowed() ) {
			$out['state'] = 'restricted';
			return $out;
		}
		if ( function_exists( 'mlab_insights_site_moved' ) && \mlab_insights_site_moved() ) {
			$out['state'] = 'site_moved';
			return $out;
		}
		$s = \mlab_insights_settings();
		$out['property'] = is_string( $s['property'] ?? null ) ? $s['property'] : '';
		if ( '' === $out['property'] || empty( $s['email'] ) ) {
			$out['state'] = 'not_connected';
			return $out;
		}
		if ( ! self::covers( $out['property'], home_url( '/' ) ) ) {
			$out['state'] = 'wrong_property';
			return $out;
		}
		$out['state'] = 'not_checked';
		$out['key'] = md5( wp_json_encode( array( get_current_blog_id(), home_url( '/' ), $out['property'], $s['email'] ) ) );
		return $out;
	}

	/** Normalise international hostnames without merging distinct ß/ss domains. */
	private static function host( $host ) {
		$host = strtolower( rtrim( $host, '.' ) );
		if ( function_exists( 'idn_to_ascii' ) && defined( 'IDNA_NONTRANSITIONAL_TO_ASCII' ) ) {
			$ascii = idn_to_ascii( $host, IDNA_NONTRANSITIONAL_TO_ASCII, INTL_IDNA_VARIANT_UTS46 );
			if ( false !== $ascii ) { $host = strtolower( $ascii ); }
		}
		return $host;
	}

	/** URL identity keeps scheme, port and path boundaries; www is not silently discarded. */
	private static function url_parts( $url ) {
		$p = wp_parse_url( $url );
		if ( ! is_array( $p ) || ! in_array( $p['scheme'] ?? '', array( 'https', 'http' ), true ) || empty( $p['host'] ) || isset( $p['user'] ) || isset( $p['pass'] ) || isset( $p['query'] ) || isset( $p['fragment'] ) ) {
			return null;
		}
		return array( 'scheme' => $p['scheme'], 'host' => self::host( $p['host'] ), 'port' => (int) ( $p['port'] ?? ( 'https' === $p['scheme'] ? 443 : 80 ) ), 'path' => '/' . ltrim( $p['path'] ?? '', '/' ) );
	}

	/** Whether a configured domain or URL-prefix property covers this website. */
	public static function covers( $property, $home ) {
		$site = self::url_parts( $home );
		if ( ! $site ) { return false; }
		if ( str_starts_with( $property, 'sc-domain:' ) ) {
			$domain = self::host( substr( $property, 10 ) );
			return '' !== $domain && ( $site['host'] === $domain || str_ends_with( $site['host'], '.' . $domain ) );
		}
		$p = self::url_parts( $property );
		return $p && $p['scheme'] === $site['scheme'] && $p['host'] === $site['host'] && $p['port'] === $site['port'] && str_starts_with( trailingslashit( $site['path'] ), trailingslashit( $p['path'] ) );
	}

	/** Interpret normalised rows returned by Insights; listing does not prove indexing. */
	public static function assess( array $base, array $maps, $checked, $source ) {
		$out = $base;
		$out['checked'] = max( 0, (int) $checked );
		$out['source'] = $source;
		$out['state'] = $maps ? 'different_sitemap' : 'not_submitted';
		if ( count( $maps ) > 1000 ) { $out['state'] = 'not_checked'; return $out; }
		foreach ( $maps as $map ) {
			if ( ! is_array( $map ) || ! is_string( $map['path'] ?? null ) ) { $out['state'] = 'check_failed'; continue; }
			$parts = self::url_parts( $map['path'] );
			if ( ! $parts || $parts !== self::url_parts( $out['sitemap'] ) ) { continue; }
			$out['errors'] = max( 0, (int) ( $map['errors'] ?? 0 ) );
			$out['warnings'] = max( 0, (int) ( $map['warnings'] ?? 0 ) );
			$out['downloaded'] = max( 0, (int) ( $map['downloaded'] ?? 0 ) );
			$out['state'] = $out['errors'] ? 'errors' : ( ! empty( $map['pending'] ) ? 'pending' : ( $out['warnings'] ? 'warnings' : ( $out['downloaded'] ? 'ok' : 'submitted' ) ) );
			break;
		}
		return $out;
	}

	/** Last reliable observation, read locally. Unknown and stale never become a green success. */
	public static function get() {
		$base = self::context();
		if ( 'not_checked' !== $base['state'] ) { return $base; }
		$out = $base;
		$cached = get_transient( self::CACHE . $base['key'] );
		if ( is_array( $cached ) && ( $cached['property'] ?? '' ) === $base['property'] && ( $cached['sitemap'] ?? '' ) === $base['sitemap'] ) {
			$out = array_merge( $base, $cached );
		}
		$report = \mlab_insights_report();
		$time = (int) ( $report['generated'] ?? 0 );
		// A report from another selected property may contain retained sitemap rows. Never reuse it.
		if ( ( $report['data']['site'] ?? '' ) === $base['property'] && $time > 0 && $time > $out['checked'] ) {
			if ( ! empty( $report['sitemaps_error'] ) || ! empty( $report['error'] ) ) {
				$out = array_merge( $base, array( 'state' => 'check_failed', 'checked' => $time, 'source' => 'insights' ) );
			} elseif ( is_array( $report['sitemaps'] ?? null ) ) {
				$out = self::assess( $base, $report['sitemaps'], $time, 'insights' );
			}
		}
		if ( $out['checked'] && ( time() - $out['checked'] > self::MAX_AGE || $out['checked'] > time() + 60 ) ) {
			$out['state'] = 'stale';
		}
		return $out;
	}

	/** Whether the explicit check button can be offered. Rendering remains entirely local. */
	public static function can_refresh() {
		return current_user_can( Admin::admin_capability() ) && 'not_checked' === self::context()['state'] && function_exists( 'mlab_insights_search_console' ) && function_exists( 'mlab_insights_lock' ) && function_exists( 'mlab_insights_unlock' );
	}

	/** An explicit administrator action; reuses Insights' transport and lock, never a second sign-in. */
	public static function refresh() {
		$base = self::context();
		if ( ! current_user_can( Admin::admin_capability() ) || 'not_checked' !== $base['state'] ) {
			return new \WP_Error( 'mlab_seo_gsc_unavailable', __( 'Check the connection in Insights first.', 'mlab-seo' ) );
		}
		foreach ( array( 'mlab_insights_search_console', 'mlab_insights_lock', 'mlab_insights_unlock' ) as $function ) {
			if ( ! function_exists( $function ) ) { return new \WP_Error( 'mlab_seo_gsc_unavailable', __( 'Update Insights to enable this check.', 'mlab-seo' ) ); }
		}
		if ( get_transient( self::COOLDOWN . $base['key'] ) || ! \mlab_insights_lock( 'refresh', 120 ) ) {
			return new \WP_Error( 'mlab_seo_gsc_busy', __( 'A check is running or was just completed. Please wait a minute.', 'mlab-seo' ) );
		}
		try {
			set_transient( self::COOLDOWN . $base['key'], 1, MINUTE_IN_SECONDS );
			$client = \mlab_insights_search_console();
			$maps = $client ? $client->sitemaps( $base['property'] ) : null;
			$out = is_array( $maps ) ? self::assess( $base, $maps, time(), 'live' ) : array_merge( $base, array( 'state' => 'check_failed', 'checked' => time(), 'source' => 'live' ) );
		} catch ( \Throwable $error ) {
			$out = array_merge( $base, array( 'state' => 'check_failed', 'checked' => time(), 'source' => 'live' ) );
		} finally {
			\mlab_insights_unlock( 'refresh' );
		}
		// Store only bounded status metadata, never keys, tokens or provider error messages.
		set_transient( self::CACHE . $base['key'], $out, 7 * DAY_IN_SECONDS );
		return $out;
	}

	/** Human wording shared by sitemap, setup and dashboard. */
	public static function label( $state ) {
		$labels = array(
			'unavailable' => __( 'Search Console status is not checked here. Connect through Insights to check it.', 'mlab-seo' ),
			'restricted' => __( 'An administrator can check the Search Console connection in Insights.', 'mlab-seo' ),
			'not_connected' => __( 'Choose and connect this website in Insights first.', 'mlab-seo' ),
			'site_moved' => __( 'This installation has a different address. Review the connection in Insights first.', 'mlab-seo' ),
			'wrong_property' => __( 'The website selected in Insights does not match this website.', 'mlab-seo' ),
			'not_checked' => __( 'Configured in Insights. The sitemap status has not been checked yet.', 'mlab-seo' ),
			'stale' => __( 'The last check is out of date. Check again for a current status.', 'mlab-seo' ),
			'check_failed' => __( 'The status could not be checked. This does not mean your website is missing from Google.', 'mlab-seo' ),
			'not_submitted' => __( 'Google lists no submitted sitemap for this website.', 'mlab-seo' ),
			'different_sitemap' => __( 'Google lists another sitemap address. Compare the details in Insights.', 'mlab-seo' ),
			'pending' => __( 'Sitemap submitted. Google is still processing it.', 'mlab-seo' ),
			'submitted' => __( 'Sitemap submitted. No Google download has been reported yet.', 'mlab-seo' ),
			'errors' => __( 'Google reports errors for this sitemap. Review the details in Insights.', 'mlab-seo' ),
			'warnings' => __( 'Sitemap found. Google reports warnings; review them in Insights.', 'mlab-seo' ),
			'ok' => __( 'Sitemap recorded and read by Google. No sitemap errors reported.', 'mlab-seo' ),
		);
		return $labels[ $state ] ?? $labels['not_checked'];
	}

	/** Only fresh, successful Google evidence gets a positive status. */
	public static function tone( $state ) {
		return 'ok' === $state ? 'good' : ( in_array( $state, array( 'errors', 'warnings', 'wrong_property', 'not_submitted', 'site_moved' ), true ) ? 'ok' : 'neutral' );
	}
}
