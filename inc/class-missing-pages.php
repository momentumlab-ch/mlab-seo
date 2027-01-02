<?php
/**
 * Sorts the 404 log: missing pages to look at, and technical requests where a 404 is the right answer (Pro).
 *
 * @package MomentumLab\SEO
 */

namespace MomentumLab\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Two lists from one log. The kind is never stored, so better rules also apply to recorded addresses.
 */
final class Missing_Pages {

	/**
	 * Option with technical looking paths that an administrator moved to the list of missing pages.
	 */
	const REAL = 'mlab_seo_404_real';

	/**
	 * Requests of bots, browsers and developer tools, and image remains of old website builders. Paths are lowercase.
	 */
	const TECHNICAL = array(
		'#/\.#',                                                    // Hidden files and folders.
		'#[*{}<>|\\\\]#',                                           // Patterns and placeholders, never an address.
		'#\.(m?js|map|css|json|lock|ya?ml|toml|ini|log|conf|xml|txt|webmanifest)$#', // Files for programs.
		'#/(apple-touch-icon[\w.-]*|favicon[\w-]*)\.(png|ico|svg)$#', // Icons that browsers ask for unasked.
		'#^/(_profiler|_ignition|_next|_debugbar|actuator|cgi-bin|telescope|phpmyadmin)(/|$)#', // Developer tools.
		'#^/(vendor|node_modules)/#',
		'#~mv2\.|/quality_auto(/|$)#',                              // Images of Wix.
		'#/([whxy]_\d+|usm_[\d._]+|al_[a-z]{1,2}|blur_\d+|enc_(auto|avif))$#', // Image sizes of Wix, cut out of srcset.
	);

	/**
	 * Whether nobody has to look at a missing address.
	 *
	 * @param string $path Normalised path.
	 * @return bool
	 */
	public static function is_technical( $path ) {
		foreach ( self::TECHNICAL as $pattern ) {
			if ( preg_match( $pattern, $path ) ) {
				return ! in_array( $path, self::kept(), true );
			}
		}
		return false;
	}

	/**
	 * Missing pages and files, most frequent first.
	 *
	 * @return array<string,array{count:int,last:int,ref?:string}>
	 */
	public static function pages() {
		return self::split( Redirects::log() )[0];
	}

	/**
	 * Technical requests, most frequent first.
	 *
	 * @return array<string,array{count:int,last:int,ref?:string}>
	 */
	public static function technical() {
		return self::split( Redirects::log() )[1];
	}

	/**
	 * Keeps the most recent entries of each kind, so technical requests never push out missing pages.
	 *
	 * @param array $log 404 log.
	 * @return array
	 */
	public static function trim( array $log ) {
		if ( count( $log ) <= Redirects::LOG_SIZE ) {
			return $log;
		}
		uasort( $log, fn ( $a, $b ) => $b['last'] <=> $a['last'] );
		list( $pages, $technical ) = self::split( $log );
		return array_slice( $pages, 0, Redirects::LOG_SIZE, true ) + array_slice( $technical, 0, Redirects::LOG_SIZE, true );
	}

	/**
	 * Moves a technical looking address to the list of missing pages.
	 *
	 * @param string $path Path.
	 */
	public static function keep( $path ) {
		$path = Redirects::normalize( $path );
		$list = self::kept();
		if ( self::is_technical( $path ) ) {
			$list[] = $path;
			update_option( self::REAL, array_slice( $list, -200 ), false );
		}
	}

	/**
	 * Where a visitor came from, or nothing when the request only names its own address, as many bots do.
	 *
	 * @param string $path Missing path.
	 * @param string $ref  Recorded origin: a path of this website or another host.
	 * @return string
	 */
	public static function origin( $path, $ref ) {
		$ref = explode( ', ', $ref )[0];
		return $ref === $path || self::is_own_host( $ref ) ? '' : $ref;
	}

	/**
	 * Whether a host is this website, with or without www.
	 *
	 * @param string $host Host.
	 * @return bool
	 */
	public static function is_own_host( $host ) {
		$own = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		return '' !== $host && preg_replace( '/^www\./i', '', strtolower( $host ) ) === preg_replace( '/^www\./i', '', strtolower( $own ) );
	}

	/**
	 * Paths an administrator moved to the list of missing pages.
	 *
	 * @return list<string>
	 */
	private static function kept() {
		$list = get_option( self::REAL, array() );
		return is_array( $list ) ? array_values( $list ) : array();
	}

	/**
	 * Splits a log into missing pages and technical requests. The order stays.
	 *
	 * @param array $log 404 log.
	 * @return array{0:array,1:array}
	 */
	private static function split( array $log ) {
		$technical = array_filter( $log, fn ( $path ) => self::is_technical( (string) $path ), ARRAY_FILTER_USE_KEY );
		return array( array_diff_key( $log, $technical ), $technical );
	}
}
