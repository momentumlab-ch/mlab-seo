<?php
/**
 * Crawlers and AI: robots.txt, llms.txt, llms-full.txt and the access check.
 *
 * @package MomentumLab\SEO
 */

namespace MomentumLab\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Makes the site readable for search engines and AI assistants.
 */
final class Crawlers {

	/**
	 * Transient caching llms-full.txt.
	 */
	const FULL_CACHE = 'mlab_seo_llms_full';

	/**
	 * Transient with the text of llms.txt per language, so repeated requests cost no database work.
	 */
	const LLMS_CACHE = 'mlab_seo_llms';

	/**
	 * Registers hooks.
	 */
	public function hooks() {
		add_filter( 'robots_txt', array( $this, 'robots_txt' ), 20, 2 );
		add_action( 'parse_request', array( $this, 'serve' ), 0 );
		add_action( 'save_post', array( self::class, 'flush_cache' ) );
		add_action( 'deleted_post', array( self::class, 'flush_cache' ) );
		foreach ( array( 'blog_public', 'blogname', 'blogdescription', 'permalink_structure', 'home' ) as $option ) {
			add_action( 'update_option_' . $option, array( self::class, 'flush_cache' ) );
		}
		foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $hook ) {
			add_action( $hook, array( self::class, 'meta_changed' ), 10, 3 );
		}
		add_action( 'update_option_' . Settings::OPTION, array( self::class, 'flush_cache' ) );
	}

	/**
	 * URL of llms.txt.
	 *
	 * @return string
	 */
	public static function llms_url() {
		return home_url( '/llms.txt' );
	}

	/**
	 * Clears the llms-full.txt cache.
	 */
	public static function meta_changed( $meta_id, $post_id, $key ) {
		if ( in_array( $key, array( Post_Meta::PREFIX . 'noindex', Post_Meta::PREFIX . 'llms', Post_Meta::PREFIX . 'canonical', Post_Meta::PREFIX . 'title', Post_Meta::PREFIX . 'description' ), true ) ) {
			self::flush_cache();
		}
		if ( in_array( $key, array( Post_Meta::PREFIX . 'noindex', Post_Meta::PREFIX . 'description', Post_Meta::PREFIX . 'score' ), true ) ) {
			Dashboard::flush_cache();
		}
		if ( in_array( $key, array( Post_Meta::PREFIX . 'noindex', Post_Meta::PREFIX . 'canonical' ), true ) ) {
			Content_Audit::flush_cache();
		}
	}

	/** Clears exported content after visibility, content or settings change. */
	public static function flush_cache() {
		delete_transient( self::FULL_CACHE );
		delete_transient( self::LLMS_CACHE );
		Media::flush_cache();
	}

	/**
	 * Builds robots.txt with explicit rules for AI crawlers.
	 *
	 * Only effective when WordPress runs at the root of its domain.
	 *
	 * @param string $output Core output.
	 * @param bool   $is_public Whether the site is public.
	 * @return string
	 */
	public function robots_txt( $output, $is_public ) {
		if ( ! $is_public ) {
			return $output;
		}
		$out = rtrim( $output ) . "\n";

		$out .= self::ai_bot_rules();

		$extra = trim( (string) Settings::get( 'robots_extra' ) );
		if ( '' !== $extra ) {
			$out .= "\n" . $extra . "\n";
		}
		if ( get_option( 'blog_public' ) ) {
			$urls = array_merge( array( home_url( '/wp-sitemap.xml' ) ), Media::sitemap_urls() );
			// WordPress itself already lists its sitemap.
			$urls = array_filter( $urls, fn ( $url ) => ! preg_match( '#^Sitemap:\s*' . preg_quote( $url, '#' ) . '\s*$#mi', $out ) );
			$out .= $urls ? "\nSitemap: " . implode( "\nSitemap: ", $urls ) . "\n" : '';
		}
		return $out;
	}

	/**
	 * Blocked AI crawler groups. Allowed crawlers inherit upstream rules.
	 *
	 * @return string
	 */
	private static function ai_bot_rules() {
		$blocked = array();
		foreach ( (array) Settings::get( 'ai_bots' ) as $bot => $allow ) {
			if ( isset( Settings::AI_BOTS[ $bot ] ) ) {
				if ( ! $allow ) {
					$blocked[] = $bot;
				}
			}
		}
		$out = '';

		if ( $blocked ) {
			$out .= "\n# AI crawlers: blocked\nUser-agent: " . implode( "\nUser-agent: ", $blocked ) . "\nDisallow: /\n";
		}
		return $out;
	}

	/**
	 * Serves /llms.txt and /llms-full.txt.
	 */
	public function serve() {
		if ( ! Settings::get( 'llms_enabled' ) || ! get_option( 'blog_public' ) ) {
			return;
		}
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$path = trim( (string) wp_parse_url( $uri, PHP_URL_PATH ), '/' );
		$base = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
		$file = '' === $base ? $path : ( str_starts_with( $path, $base . '/' ) ? substr( $path, strlen( $base ) + 1 ) : '' );

		if ( 'llms.txt' === $file ) {
			$body = self::llms_cached();
		} elseif ( 'llms-full.txt' === $file && Settings::get( 'llms_full' ) && License::is_pro() ) {
			$body = self::llms_full();
		} else {
			return;
		}
		status_header( 200 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		header( 'Cache-Control: public, max-age=3600' );
		echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text file.
		exit;
	}

	/**
	 * Published, unprotected posts of the sitemap post types.
	 *
	 * @return \WP_Post[]
	 */
	private static function query_listed_posts() {
		$types = Sitemap::post_types();
		if ( ! get_option( 'blog_public' ) || ! $types ) {
			return array();
		}
		return get_posts(
			array_merge(
				array(
					'post_type'      => $types,
					'post_status'    => 'publish',
					'posts_per_page' => 100 * max( 1, count( Multilingual::languages() ) ),
					'orderby'        => array(
						'post_type'  => 'ASC',
						'menu_order' => 'ASC',
						'date'       => 'DESC',
					),
					'has_password'   => false,
				),
				Multilingual::all_languages_args()
			)
		);
	}

	/**
	 * Posts listed in llms.txt, grouped.
	 *
	 * @return array{main:\WP_Post[],optional:\WP_Post[]}
	 */
	public static function listed_posts() {
		$privacy = (int) get_option( 'wp_page_for_privacy_policy' );
		$groups  = array(
			'main'     => array(),
			'optional' => array(),
		);
		$posts   = self::query_listed_posts();
		foreach ( $posts as $post ) {
			if ( Context::for_post( $post->ID )['noindex'] ) {
				continue;
			}
			$mode = Post_Meta::get( $post->ID, 'llms' );
			if ( 'hide' === $mode ) {
				continue;
			}
			$group              = 'optional' === $mode || $privacy === $post->ID ? 'optional' : 'main';
			$groups[ $group ][] = $post;
		}
		$groups['main'] = self::front_first( $groups['main'] );
		return $groups;
	}

	/**
	 * Puts the front page first; on multilingual websites the one of every language.
	 *
	 * @param \WP_Post[] $posts Posts.
	 * @return \WP_Post[]
	 */
	private static function front_first( array $posts ) {
		$homes = array_map( 'trailingslashit', array_merge( array( home_url( '/' ) ), array_map( array( Multilingual::class, 'home_url' ), array_keys( Multilingual::languages() ) ) ) );
		$front = (int) get_option( 'page_on_front' );
		$rank  = function ( $post ) use ( $homes, $front ) {
			return (int) ( $post->ID === $front || ( 'page' === $post->post_type && in_array( trailingslashit( (string) get_permalink( $post ) ), $homes, true ) ) );
		};
		usort(
			$posts,
			function ( $a, $b ) use ( $rank ) {
				return $rank( $b ) - $rank( $a );
			}
		);
		return $posts;
	}

	/**
	 * Text of llms.txt from the cache. Flushed whenever a page or a setting changes.
	 *
	 * @return string
	 */
	private static function llms_cached() {
		$cache = get_transient( self::LLMS_CACHE );
		$cache = is_array( $cache ) ? $cache : array();
		$key   = md5( home_url( '/' ) . '|' . get_locale() . '|' . Multilingual::current() );
		if ( ! isset( $cache[ $key ] ) ) {
			$cache[ $key ] = self::llms();
			set_transient( self::LLMS_CACHE, $cache, HOUR_IN_SECONDS );
		}
		return $cache[ $key ];
	}

	/**
	 * Builds llms.txt (Markdown, see llmstxt.org).
	 *
	 * @return string
	 */
	public static function llms() {
		$summary = self::llms_summary();

		$t = '# ' . Settings::site_name() . "\n\n";
		if ( '' !== $summary ) {
			$t .= '> ' . preg_replace( '/\s*\R\s*/', ' ', $summary ) . "\n\n";
		}

		$t .= self::llms_facts();

		$groups = self::listed_posts();
		$t     .= self::llms_pages( $groups['main'] );
		$t     .= self::llms_optional( $groups['optional'] );

		/**
		 * Filters the llms.txt content.
		 *
		 * @param string $t Markdown.
		 */
		return (string) apply_filters( 'mlab_seo_llms_txt', $t );
	}

	/**
	 * The "Pages" section of llms.txt, on multilingual websites one sub-section per language.
	 *
	 * @param \WP_Post[] $posts Posts in the main group.
	 * @return string
	 */
	private static function llms_pages( array $posts ) {
		if ( ! $posts ) {
			return '';
		}
		$names  = Multilingual::languages();
		$groups = Multilingual::group_posts( $posts );
		$t      = '## ' . __( 'Pages', 'mlab-seo' ) . "\n\n";
		foreach ( $groups as $code => $list ) {
			if ( count( $groups ) > 1 ) {
				$t .= '### ' . ( $names[ $code ] ?? $code ) . "\n\n";
			}
			foreach ( $list as $post ) {
				$t .= self::llms_line( $post );
			}
			$t .= "\n";
		}
		return $t;
	}

	/**
	 * Summary line: explicit setting, then home description, then tagline.
	 *
	 * @return string
	 */
	private static function llms_summary() {
		$summary = trim( (string) Settings::get( 'llms_summary' ) );
		if ( '' === $summary ) {
			$summary = (string) Settings::get( 'home_description' );
		}
		if ( '' === $summary ) {
			$summary = wp_strip_all_tags( get_bloginfo( 'description' ) );
		}
		return $summary;
	}

	/**
	 * The "Key facts" section of llms.txt.
	 *
	 * @return string
	 */
	private static function llms_facts() {
		$facts = Settings::lines( 'llms_facts' );
		if ( ! $facts ) {
			return '';
		}
		$t = '## ' . __( 'Key facts', 'mlab-seo' ) . "\n\n";
		foreach ( $facts as $fact ) {
			$t .= '- ' . ltrim( $fact, '-* ' ) . "\n";
		}
		return $t . "\n";
	}

	/**
	 * The "Optional" section of llms.txt with the fixed links and profiles.
	 *
	 * @param \WP_Post[] $posts Posts in the optional group.
	 * @return string
	 */
	private static function llms_optional( $posts ) {
		$t = '## ' . __( 'Optional', 'mlab-seo' ) . "\n\n";
		foreach ( $posts as $post ) {
			$t .= self::llms_line( $post );
		}
		if ( Settings::get( 'llms_full' ) && License::is_pro() ) {
			$t .= '- [llms-full.txt](' . home_url( '/llms-full.txt' ) . '): ' . __( 'full text of all pages in one file', 'mlab-seo' ) . "\n";
		}
		$t .= '- [' . __( 'Sitemap', 'mlab-seo' ) . '](' . home_url( '/wp-sitemap.xml' ) . '): ' . __( 'all pages as an XML sitemap', 'mlab-seo' ) . "\n";
		foreach ( Settings::lines( 'org_same_as' ) as $url ) {
			$host = (string) wp_parse_url( $url, PHP_URL_HOST );
			$t   .= '- [' . preg_replace( '/^www\./', '', $host ) . '](' . $url . ")\n";
		}
		return $t;
	}

	/**
	 * One list line: [Title](url): description.
	 *
	 * @param \WP_Post $post Post.
	 * @return string
	 */
	private static function llms_line( $post ) {
		$seo  = Context::for_post( $post->ID );
		$name = Context::plain_title( $post );
		return '- [' . $name . '](' . $seo['url'] . ')' . ( '' !== $seo['description'] ? ': ' . $seo['description'] : '' ) . "\n";
	}

	/**
	 * Builds llms-full.txt: the text of every listed page as Markdown (Pro).
	 *
	 * @return string
	 */
	public static function llms_full() {
		if ( ! get_option( 'blog_public' ) ) {
			return '';
		}
		$cached = get_transient( self::FULL_CACHE );
		if ( is_string( $cached ) ) {
			return $cached;
		}
		$groups = self::listed_posts();
		$t      = '# ' . Settings::site_name() . "\n\n";
		foreach ( array_merge( $groups['main'], $groups['optional'] ) as $post ) {
			$seo = Context::for_post( $post->ID );
			$t  .= "\n---\n\n# " . Context::plain_title( $post ) . "\n\n";
			$t  .= 'URL: ' . $seo['url'] . "\n";
			if ( '' !== $seo['description'] ) {
				$t .= '> ' . $seo['description'] . "\n";
			}
			$t .= "\n" . self::to_markdown( do_blocks( $post->post_content ) ) . "\n";
		}
		set_transient( self::FULL_CACHE, $t, 12 * HOUR_IN_SECONDS );
		return $t;
	}

	/**
	 * Small HTML to Markdown conversion for readable plain text.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	public static function to_markdown( $html ) {
		$html = self::remove_noise( Context::strip_shortcodes( $html ) );
		$html = preg_replace( '#<(script|style|form|svg|noscript)\b.*?</\1>#is', '', $html );
		$html = preg_replace( '#<br\s*/?>#i', ' ', $html );
		$html = preg_replace( '#<summary[^>]*>(.*?)</summary>#is', '<h3>$1</h3>', $html );
		$html = preg_replace( '#</(span|small|time|div|p|li|td|th|h[1-6])>#i', '$0 ', $html );
		$html = preg_replace_callback(
			'#<h([1-6])[^>]*>(.*?)</h\1>#is',
			function ( $m ) {
				$text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( preg_replace( '#<[^>]+>#', ' ', $m[2] ) ) ) );
				return "\n\n" . str_repeat( '#', min( 6, (int) $m[1] + 1 ) ) . ' ' . $text . "\n\n";
			},
			$html
		);
		$html = preg_replace_callback(
			'#<a\s[^>]*href=("|\')(.*?)\1[^>]*>(.*?)</a>#is',
			function ( $m ) {
				$text = trim( wp_strip_all_tags( $m[3] ) );
				return '' === $text ? '' : '[' . $text . '](' . html_entity_decode( $m[2] ) . ')';
			},
			$html
		);
		$html = preg_replace( '#<li[^>]*>#i', "\n- ", $html );
		$html = preg_replace( '#<(td|th)[^>]*>#i', ' | ', $html );
		$html = preg_replace( '#<(/p|/div|/tr|/ul|/ol|/figure|/blockquote|/section)\s*>#i', "\n", $html );
		$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = preg_replace( '/[ \t]+/', ' ', $text );
		$text = preg_replace( '/ *\n */', "\n", $text );
		return trim( preg_replace( "/\n{3,}/", "\n\n", $text ) );
	}

	/**
	 * Removes live widgets (timers), hidden and decorative elements before the text export.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	private static function remove_noise( $html ) {
		if ( '' === trim( $html ) || ! class_exists( '\DOMDocument' ) ) {
			return $html;
		}
		$doc      = new \DOMDocument();
		$previous = libxml_use_internal_errors( true );
		$doc->loadHTML( '<?xml encoding="utf-8"?><div id="mlab-seo-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		$xpath = new \DOMXPath( $doc );
		$nodes = $xpath->query( '//*[@role="timer" or @aria-hidden="true" or @hidden or self::script or self::style or self::form or self::svg or self::noscript or self::template]' );
		foreach ( iterator_to_array( $nodes ) as $node ) {
			$node->parentNode->removeChild( $node ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		}
		$root = $doc->getElementById( 'mlab-seo-root' );
		if ( ! $root ) {
			return $html;
		}
		$out = '';
		foreach ( $root->childNodes as $child ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$out .= $doc->saveHTML( $child );
		}
		return $out;
	}

	/**
	 * Requests the home page with the user agents of major crawlers.
	 *
	 * Shows whether a firewall or bot protection on the server blocks them.
	 *
	 * @return array<string,int|string> User agent => HTTP status or error.
	 */
	public static function access_check() {
		$agents  = array(
			'Googlebot'     => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
			'Bingbot'       => 'Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)',
			'GPTBot'        => 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; GPTBot/1.2; +https://openai.com/gptbot)',
			'OAI-SearchBot' => 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko); compatible; OAI-SearchBot/1.0; +https://openai.com/searchbot',
			'ClaudeBot'     => 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; ClaudeBot/1.0; +claudebot@anthropic.com)',
			'PerplexityBot' => 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; PerplexityBot/1.0; +https://perplexity.ai/perplexitybot)',
		);
		$results = array();
		foreach ( $agents as $name => $agent ) {
			$response         = wp_remote_get(
				home_url( '/' ),
				array(
					'timeout'     => 8,
					'redirection' => 2,
					'user-agent'  => $agent,
				)
			);
			$results[ $name ] = is_wp_error( $response ) ? $response->get_error_message() : (int) wp_remote_retrieve_response_code( $response );
		}
		return $results;
	}
}
