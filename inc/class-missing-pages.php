<?php
/**
 * Sorts the 404 log: missing pages to look at, single requests that are mostly guesses of bots, and technical
 * requests where a 404 is the right answer (Pro).
 *
 * @package MomentumLab\SEO
 */

namespace MomentumLab\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Three lists from one log. The kind is never stored, so better rules also apply to recorded addresses.
 */
final class Missing_Pages {

	/**
	 * Option with paths that an administrator moved to the list of missing pages.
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
		'#/apple-app-site-association$|/(tel|mailto|sms|javascript):#', // Apps, and links that bots misread as pages.
		'#^/(bak|bk|bac|bc|backups?|old(-?(site|wp))?|wp(-?old)?|wordpress|sit(e|o|io)|main|tests?|staging|dev|te?mp|www)$#', // Search for forgotten copies of the website.
		'#~mv2\.|/quality_auto(/|$)#',                              // Images of Wix.
		'#/([whxy]_\d+|usm_[\d._]+|al_[a-z]{1,2}|blur_\d+|enc_(auto|avif))$#', // Image sizes of Wix, cut out of srcset.
	);

	/**
	 * Origin of bots that read an address in robots.txt.
	 */
	private const ROBOTS = '/robots.txt';

	/**
	 * Paths that robots.txt closes for all crawlers, read once for each sorting.
	 *
	 * @var list<string>
	 */
	private static $blocked = array();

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
	 * The log in three lists, each most frequent first. A single request without a link belongs to the missing
	 * pages when a published page has the same address name, for example after a move.
	 *
	 * @return array{pages:array,single:array,technical:array}
	 */
	public static function sorted() {
		$lists           = self::split( Redirects::log() );
		$found           = self::with_page( $lists['single'] );
		$lists['single'] = array_diff_key( $lists['single'], $found );
		$lists['pages'] += $found;
		return $lists;
	}

	/**
	 * Missing pages and files, most frequent first.
	 *
	 * @return array<string,array{count:int,last:int,ref?:string}>
	 */
	public static function pages() {
		return self::sorted()['pages'];
	}

	/**
	 * Addresses that were asked for once, without a link and without a page of the same name.
	 *
	 * @return array<string,array{count:int,last:int,ref?:string}>
	 */
	public static function single() {
		return self::sorted()['single'];
	}

	/**
	 * Technical requests, most frequent first.
	 *
	 * @return array<string,array{count:int,last:int,ref?:string}>
	 */
	public static function technical() {
		return self::sorted()['technical'];
	}

	/**
	 * Keeps the most recent entries of each kind, so bots never push out missing pages.
	 *
	 * @param array $log 404 log.
	 * @return array
	 */
	public static function trim( array $log ) {
		if ( count( $log ) <= Redirects::LOG_SIZE ) {
			return $log;
		}
		uasort( $log, fn ( $a, $b ) => $b['last'] <=> $a['last'] );
		$kept = array();
		foreach ( self::split( $log ) as $list ) {
			$kept += array_slice( $list, 0, Redirects::LOG_SIZE, true );
		}
		return $kept;
	}

	/**
	 * Moves a recorded address to the list of missing pages.
	 *
	 * @param string $path Path.
	 */
	public static function keep( $path ) {
		$path = Redirects::normalize( $path );
		$list = self::kept();
		if ( isset( Redirects::log()[ $path ] ) && ! in_array( $path, $list, true ) ) {
			$list[] = $path;
			update_option( self::REAL, array_slice( $list, -200 ), false );
		}
	}

	/**
	 * Where a visitor came from, or nothing when the request only names its own address, as many bots do. robots.txt
	 * holds no links: bots read paths there and name it as their origin.
	 *
	 * @param string $path Missing path.
	 * @param string $ref  Recorded origin: a path of this website or another host.
	 * @return string
	 */
	public static function origin( $path, $ref ) {
		$ref = explode( ', ', $ref )[0];
		return in_array( $ref, array( $path, self::ROBOTS ), true ) || self::is_own_host( $ref ) ? '' : $ref;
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
	 * Entries whose address name belongs to a published page. One query for all of them.
	 *
	 * @param array $log Entries.
	 * @return array
	 */
	private static function with_page( array $log ) {
		$names = array();
		foreach ( array_keys( $log ) as $path ) {
			$names[ $path ] = sanitize_title( basename( (string) $path ) );
		}
		$names = array_filter( $names );
		if ( ! $names ) {
			return array();
		}
		$posts = get_posts(
			array(
				'post_name__in'          => array_values( array_unique( $names ) ),
				'post_type'              => array_values( get_post_types( array( 'public' => true ) ) ),
				'post_status'            => 'publish',
				'posts_per_page'         => 200,
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
		return array_intersect_key( $log, array_intersect( $names, wp_list_pluck( $posts, 'post_name' ) ) );
	}

	/**
	 * List an entry belongs to by what is recorded.
	 *
	 * @param string $path  Path.
	 * @param array  $entry Log entry.
	 * @return string pages, single or technical.
	 */
	private static function kind( $path, array $entry ) {
		$ref = (string) ( $entry['ref'] ?? '' );
		if ( self::is_technical( $path ) || str_starts_with( $ref . ',', self::ROBOTS . ',' ) ) {
			return 'technical';
		}
		if ( '' !== self::origin( $path, $ref ) ) {
			return 'pages';
		}
		if ( self::is_blocked( $path ) ) {
			return 'technical';
		}
		return (int) ( $entry['count'] ?? 0 ) < 2 ? 'single' : 'pages';
	}

	/**
	 * Whether robots.txt asks all crawlers to stay away from a path.
	 *
	 * @param string $path Path.
	 * @return bool
	 */
	private static function is_blocked( $path ) {
		foreach ( self::$blocked as $blocked ) {
			if ( str_starts_with( $path . '/', $blocked . '/' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Closed paths in the text of a robots.txt. Rules for the whole website and patterns say nothing about one address
	 * and are left out.
	 *
	 * @param string $robots Text of robots.txt.
	 * @return list<string>
	 */
	private static function parse( $robots ) {
		$paths = array();
		$all   = false;
		$rules = false;
		foreach ( (array) preg_split( '/\R/', $robots ) as $line ) {
			if ( ! preg_match( '/^\s*(user-agent|(?:dis)?allow)\s*:\s*([^\s#]*)/i', $line, $rule ) ) {
				continue;
			}
			if ( 'user-agent' === strtolower( $rule[1] ) ) {
				$all   = '*' === $rule[2] || ( $all && ! $rules ); // Several names in a row share their rules.
				$rules = false;
				continue;
			}
			$rules = true;
			if ( $all && 'disallow' === strtolower( $rule[1] ) && ! preg_match( '/[*$]/', $rule[2] ) ) {
				$paths[] = Redirects::site_path( $rule[2] );
			}
		}
		return array_values( array_diff( array_unique( $paths ), array( '/' ) ) );
	}

	/**
	 * Text of robots.txt: the file on the server, or what WordPress and plugins put together.
	 *
	 * @return string
	 */
	private static function robots() {
		$file = ABSPATH . 'robots.txt';
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Local file, filter of WordPress.
		return (string) ( is_readable( $file ) ? file_get_contents( $file ) : apply_filters( 'robots_txt', '', (bool) get_option( 'blog_public' ) ) );
	}

	/**
	 * Splits a log by what is recorded, without a query. The order stays.
	 *
	 * @param array $log 404 log.
	 * @return array{pages:array,single:array,technical:array}
	 */
	private static function split( array $log ) {
		$lists = array(
			'pages'     => array(),
			'single'    => array(),
			'technical' => array(),
		);
		$kept  = self::kept();

		self::$blocked = self::parse( self::robots() );
		foreach ( $log as $path => $entry ) {
			$path = (string) $path;
			$kind = in_array( $path, $kept, true ) ? 'pages' : self::kind( $path, $entry );

			$lists[ $kind ][ $path ] = $entry;
		}
		return $lists;
	}
}
