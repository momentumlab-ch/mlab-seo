<?php
/**
 * Local AEO/GEO checks. These are editorial signals, never a ranking prediction.
 *
 * @package MomentumLab\SEO
 */

namespace MomentumLab\SEO;

defined( 'ABSPATH' ) || exit;

/** Checks saved content without rendering third-party blocks or making HTTP calls. */
final class Visibility {

	/**
	 * A small checklist for a single saved page; intentionally no composite score.
	 *
	 * @param \WP_Post $post Post.
	 * @return array
	 */
	public static function checks( $post ) {
		$seo     = Context::for_post( $post->ID );
		$answers = Answer::collect( parse_blocks( $post->post_content ) );
		$text    = self::text( $post );
		$index   = (bool) get_option( 'blog_public' ) && is_post_publicly_viewable( $post ) && '' === $post->post_password && ! $seo['noindex'];
		$robots  = Post_Meta::robots( $post->ID );
		$rows    = array(
			self::item( $index, __( 'Indexing eligibility', 'mlab-seo' ), __( 'Check publication, password protection, WordPress search visibility and noindex. This does not confirm indexing or firewall access.', 'mlab-seo' ), true ),
			self::item( ! in_array( 'nosnippet', $robots, true ), __( 'Snippet permission', 'mlab-seo' ), __( 'nosnippet limits previews. Also check HTTP headers, CDN rules and any data-nosnippet attributes on the live page.', 'mlab-seo' ), true ),
			self::item( '' === Post_Meta::get( $post->ID, 'canonical' ) || $seo['url'] === get_permalink( $post ), __( 'Canonical ownership', 'mlab-seo' ), __( 'A canonical pointing elsewhere asks search engines to consolidate this page into another URL.', 'mlab-seo' ), true ),
			self::item( '' !== trim( $text ), __( 'Readable saved content', 'mlab-seo' ), __( 'Review the live HTML too: template, reusable and page-builder content may not be represented in this check.', 'mlab-seo' ) ),
			self::item( (bool) $answers || (bool) preg_match( '/<p\b[^>]*>\s*\S[\s\S]*?<\/p>/i', $post->post_content ), __( 'Clear answer or introduction', 'mlab-seo' ), __( 'Check whether the introduction directly meets the visitor’s need. An Answer & sources block is optional; there is no required length or special AI format.', 'mlab-seo' ) ),
			self::item( (bool) preg_match( '/<h[2-3]\b/i', $post->post_content ) || (bool) FAQ::for_post( $post->ID ), __( 'Structure and related questions', 'mlab-seo' ), __( 'Use useful headings and answer real follow-up questions when relevant. FAQ markup does not guarantee a rich result or an AI citation.', 'mlab-seo' ) ),
			self::item( (bool) self::sources( $post ), __( 'References to verify', 'mlab-seo' ), __( 'Links are candidates, not verified evidence. Check primary sources, original experience, figures and claims yourself.', 'mlab-seo' ) ),
			self::item( (bool) array_filter( array_column( $answers, 'reviewed' ) ), __( 'Explicit answer review date', 'mlab-seo' ), __( 'Optional: record a real fact check in an Answer & sources block. An edit timestamp alone does not prove accuracy or freshness.', 'mlab-seo' ) ),
		);
		return $rows;
	}

	/**
	 * A single checklist row.
	 *
	 * @param bool   $pass    Signal found.
	 * @param string $label   Label.
	 * @param string $help    Explanation.
	 * @param bool   $blocker Whether a failed signal is an eligibility issue.
	 * @return array
	 */
	private static function item( $pass, $label, $help, $blocker = false ) {
		return array( 'status' => $pass ? 'found' : ( $blocker ? 'check' : 'review' ), 'label' => $label, 'help' => $help );
	}

	/**
	 * Plain saved text, including dynamic answer and FAQ attributes; never executes blocks/shortcodes.
	 *
	 * @param \WP_Post $post Post.
	 * @return string
	 */
	public static function text( $post ) {
		$text = excerpt_remove_blocks( Context::strip_shortcodes( $post->post_content ) );
		foreach ( Answer::collect( parse_blocks( $post->post_content ) ) as $answer ) {
			$text .= ' ' . $answer['heading'] . ' ' . $answer['answer'];
		}
		foreach ( FAQ::for_post( $post->ID ) as $faq ) {
			$text .= ' ' . $faq['question'] . ' ' . $faq['answer'];
		}
		return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
	}

	/**
	 * Existing HTTP(S) links only. No network requests, no provider-invented references.
	 *
	 * @param \WP_Post $post Post.
	 * @return array
	 */
	public static function sources( $post ) {
		$sources = array();
		foreach ( Answer::collect( parse_blocks( $post->post_content ) ) as $answer ) {
			$sources = array_merge( $sources, $answer['sources'] );
		}
		$processor = new \WP_HTML_Tag_Processor( $post->post_content );
		while ( count( $sources ) < 30 && $processor->next_tag( 'a' ) ) {
			$href = $processor->get_attribute( 'href' );
			if ( is_string( $href ) ) {
				$sources = array_merge( $sources, Answer::clean( array( 'sources' => array( array( 'url' => $href ) ) ) )['sources'] );
			}
		}
		$unique = array();
		foreach ( $sources as $source ) {
			$unique[ $source['url'] ] = $source;
		}
		return array_slice( array_values( $unique ), 0, 30 );
	}

	/**
	 * Prints a shared admin/editor report.
	 *
	 * @param \WP_Post $post Post.
	 */
	public static function report( $post ) {
		echo '<table class="widefat striped mlab-seo-visibility"><thead><tr><th>' . esc_html__( 'Check', 'mlab-seo' ) . '</th><th>' . esc_html__( 'Status', 'mlab-seo' ) . '</th><th>' . esc_html__( 'Next step', 'mlab-seo' ) . '</th></tr></thead><tbody>';
		foreach ( self::checks( $post ) as $row ) {
			$labels = array( 'found' => __( 'Signal found', 'mlab-seo' ), 'check' => __( 'Check eligibility', 'mlab-seo' ), 'review' => __( 'Review if relevant', 'mlab-seo' ) );
			echo '<tr><th scope="row">' . esc_html( $row['label'] ) . '</th><td>' . esc_html( $labels[ $row['status'] ] ) . '</td><td>' . esc_html( $row['help'] ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
}
