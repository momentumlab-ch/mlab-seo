<?php
/**
 * Visible, editor-authored answers and citations. No invisible AI-only content.
 *
 * @package MomentumLab\SEO
 */

namespace MomentumLab\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * A dynamic answer block with matching WebPage properties in the existing graph.
 */
final class Answer {

	const BLOCK = 'mlab-seo/answer';

	/** Registers the block and graph extension. */
	public function hooks() {
		add_action( 'init', array( $this, 'register' ) );
		add_filter( 'mlab_seo_schema_graph', array( $this, 'schema' ), 10, 2 );
	}

	/** Registers the editor script; no front-end JavaScript is required. */
	public function register() {
		wp_register_script( 'mlab-seo-answer-block', MLAB_SEO_URL . 'assets/js/answer-block.js', array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ), Admin::asset_version( 'assets/js/answer-block.js' ), true );
		wp_set_script_translations( 'mlab-seo-answer-block', 'mlab-seo', MLAB_SEO_DIR . 'languages' );
		register_block_type(
			self::BLOCK,
			array(
				'api_version'     => 3,
				'editor_script'   => 'mlab-seo-answer-block',
				'render_callback' => array( self::class, 'render' ),
				'attributes'      => array(
					'heading'  => array( 'type' => 'string', 'default' => '' ),
					'answer'   => array( 'type' => 'string', 'default' => '' ),
					'sources'  => array( 'type' => 'array', 'default' => array() ),
					'reviewed' => array( 'type' => 'string', 'default' => '' ),
				),
				'supports'        => array( 'html' => false, 'anchor' => true ),
			)
		);
	}

	/**
	 * Normalises untrusted editor attributes and provider output.
	 *
	 * @param array $attributes Attributes.
	 * @return array
	 */
	public static function clean( array $attributes ) {
		$text = fn ( $key, $max ) => mb_substr( sanitize_textarea_field( is_string( $attributes[ $key ] ?? null ) ? $attributes[ $key ] : '' ), 0, $max );
		$out  = array( 'heading' => $text( 'heading', 180 ), 'answer' => $text( 'answer', 4000 ), 'sources' => array(), 'reviewed' => '' );
		foreach ( array_slice( is_array( $attributes['sources'] ?? null ) ? $attributes['sources'] : array(), 0, 10 ) as $source ) {
			if ( ! is_array( $source ) || ! is_string( $source['url'] ?? null ) ) {
				continue;
			}
			$url = esc_url_raw( mb_substr( $source['url'], 0, 2000 ), array( 'https', 'http' ) );
			if ( ! in_array( wp_parse_url( $url, PHP_URL_SCHEME ), array( 'http', 'https' ), true ) || ! wp_parse_url( $url, PHP_URL_HOST ) ) {
				continue;
			}
			$label            = is_string( $source['label'] ?? null ) ? mb_substr( sanitize_text_field( $source['label'] ), 0, 180 ) : '';
			$out['sources'][] = array( 'url' => $url, 'label' => '' !== $label ? $label : $url );
		}
		$date = is_string( $attributes['reviewed'] ?? null ) ? $attributes['reviewed'] : '';
		if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts ) && checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) && $date <= wp_date( 'Y-m-d' ) ) {
			$out['reviewed'] = $date;
		}
		return $out;
	}

	/**
	 * Renders exactly the information also offered to the schema graph.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render( $attributes ) {
		$data = self::clean( $attributes );
		if ( '' === $data['answer'] ) {
			return '';
		}
		$html = '' !== $data['heading'] ? '<h2>' . esc_html( $data['heading'] ) . '</h2>' : '';
		$html .= wpautop( esc_html( $data['answer'] ) );
		if ( $data['sources'] ) {
			$html .= '<p><strong>' . esc_html__( 'Sources', 'mlab-seo' ) . '</strong></p><ul>';
			foreach ( $data['sources'] as $source ) {
				$html .= '<li><a href="' . esc_url( $source['url'] ) . '">' . esc_html( $source['label'] ) . '</a></li>';
			}
			$html .= '</ul>';
		}
		if ( '' !== $data['reviewed'] ) {
			$html .= '<p><small>' . esc_html__( 'Last reviewed:', 'mlab-seo' ) . ' <time datetime="' . esc_attr( $data['reviewed'] ) . '">' . esc_html( $data['reviewed'] ) . '</time></small></p>';
		}
		return '<section ' . get_block_wrapper_attributes( array( 'class' => 'mlab-seo-answer' ) ) . '>' . $html . '</section>';
	}

	/**
	 * Direct/nested answer blocks. Reusable blocks and template conditions are deliberately not resolved.
	 *
	 * @param array $blocks Parsed blocks.
	 * @return array
	 */
	public static function collect( array $blocks ) {
		$out = array();
		foreach ( $blocks as $block ) {
			if ( self::BLOCK === ( $block['blockName'] ?? '' ) ) {
				$data = self::clean( (array) ( $block['attrs'] ?? array() ) );
				if ( '' !== $data['answer'] ) {
					$out[] = $data;
				}
			}
			if ( ! empty( $block['innerBlocks'] ) ) {
				$out = array_merge( $out, self::collect( $block['innerBlocks'] ) );
			}
		}
		return $out;
	}

	/**
	 * Adds citations and a summary only to the page node, never fabricates FAQ or review schema.
	 *
	 * @param array $graph Existing graph.
	 * @param array $seo   Request context.
	 * @return array
	 */
	public function schema( $graph, $seo ) {
		$id = (int) ( $seo['post_id'] ?? 0 );
		if ( ! $id || ! empty( $seo['noindex'] ) || post_password_required( $id ) || ! is_post_publicly_viewable( $id ) ) {
			return $graph;
		}
		$content = (string) get_post_field( 'post_content', $id );
		if ( ! has_block( self::BLOCK, $content ) ) {
			return $graph;
		}
		$answers = self::collect( parse_blocks( $content ) );
		if ( ! $answers ) {
			return $graph;
		}
		$url = ! empty( $seo['url'] ) ? $seo['url'] : (string) get_permalink( $id );
		foreach ( $graph as &$node ) {
			if ( ( $node['@id'] ?? '' ) !== $url . '#webpage' ) {
				continue;
			}
			$node['abstract'] = $answers[0]['answer'];
			$citations        = array();
			foreach ( $answers as $answer ) {
				$citations = array_merge( $citations, array_column( $answer['sources'], 'url' ) );
			}
			if ( $citations ) {
				$node['citation'] = array_values( array_unique( array_merge( (array) ( $node['citation'] ?? array() ), $citations ) ) );
			}
			// A block's reviewed date describes that answer, not necessarily the whole page.
		}
		unset( $node );
		return $graph;
	}
}
