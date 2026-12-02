<?php
/**
 * Converts WPBakery content to block markup: parses it, hands every element to its converter, and
 * keeps anything it cannot convert as a Shortcode block, so nothing on the page is lost.
 *
 * @package Bakeout
 */

namespace Bakeout;

defined( 'ABSPATH' ) || exit;

final class Converter {

	/**
	 * WPBakery elements Bakeout Pro converts (listed here so the free scan can say so).
	 *
	 * @var string[]
	 */
	const PRO_TAGS = array(
		'vc_tta_tabs', 'vc_tta_tour', 'vc_tta_pageable', 'vc_tta_toggle', 'vc_tabs', 'vc_tour', 'vc_tab',
		'vc_message', 'vc_cta', 'vc_cta_button', 'vc_cta_button2', 'vc_text_separator', 'vc_zigzag',
		'vc_hoverbox', 'vc_progress_bar', 'vc_pie',
		'vc_basic_grid', 'vc_masonry_grid', 'vc_media_grid', 'vc_masonry_media_grid', 'vc_posts_slider', 'vc_carousel',
		'vc_goo_maps', 'vc_gmaps', 'vc_raw_js', 'vc_googleplus',
		'vc_wp_search', 'vc_wp_meta', 'vc_wp_recentcomments', 'vc_wp_calendar', 'vc_wp_pages', 'vc_wp_tagcloud',
		'vc_wp_text', 'vc_wp_posts', 'vc_wp_categories', 'vc_wp_archives', 'vc_wp_rss',
	);

	/**
	 * Shortcodes WordPress itself registers; they keep working after WPBakery is gone.
	 *
	 * @var string[]
	 */
	const WP_TAGS = array( 'caption', 'wp_caption', 'gallery', 'audio', 'video', 'playlist', 'embed' );

	/**
	 * Theme shortcode prefixes we recognise, for the theme-dependency warning.
	 *
	 * @var array<string,string>
	 */
	const THEME_PREFIXES = array(
		'nectar_'   => 'Salient',
		'us_'       => 'Impreza',
		'uncode_'   => 'Uncode',
		'dt_'       => 'The7',
		'mk_'       => 'Jupiter',
		'qode_'     => 'Bridge',
		'vcex_'     => 'Total',
		'woodmart_' => 'Woodmart',
		'ult_'      => 'Ultimate Addons',
		'ultimate_' => 'Ultimate Addons',
		'bsf-'      => 'Ultimate Addons',
		'templatera' => 'Templatera',
	);

	/**
	 * Converters by tag: array( 'fn' => callable, 'tier' => 'free'|'pro' ).
	 *
	 * @var array<string,array>
	 */
	private $registry;

	/**
	 * Build with the free converters plus anything added on the bakeout_converters filter.
	 */
	public function __construct() {
		$registry = Elements::register( array() );
		if ( function_exists( 'apply_filters' ) ) {
			/**
			 * Add or replace element converters. Each entry: tag => array( 'fn' => callable( $node, $ctx, $conv ), 'tier' => 'free'|'pro' ).
			 *
			 * @param array $registry Converters.
			 */
			$registry = apply_filters( 'bakeout_converters', $registry );
		}
		$this->registry = $registry;
	}

	/**
	 * Add a converter (tests and packs).
	 *
	 * @param string   $tag  Tag.
	 * @param callable $fn   Converter.
	 * @param string   $tier free|pro.
	 * @return void
	 */
	public function add( $tag, $fn, $tier = 'pro' ) {
		$this->registry[ $tag ] = array(
			'fn'   => $fn,
			'tier' => $tier,
		);
	}

	/**
	 * Whether this tag is converted natively in this context.
	 *
	 * @param string  $tag Tag.
	 * @param Context $ctx Context.
	 * @return bool
	 */
	public function handles( $tag, Context $ctx ) {
		return isset( $this->registry[ $tag ] ) && ( 'free' === $this->registry[ $tag ]['tier'] || $ctx->pro );
	}

	/**
	 * Convert content.
	 *
	 * @param string  $content Post content.
	 * @param Context $ctx     Context.
	 * @return array{markup:string,blocks:array[],report:array}
	 */
	public function convert( $content, Context $ctx ) {
		$blocks = $this->nodes( Parser::parse( $content ), $ctx );
		if ( function_exists( 'apply_filters' ) ) {
			/**
			 * The converted blocks of a page, before its page CSS is added (add-ons may add blocks here).
			 *
			 * @param array[] $blocks Blocks.
			 * @param Context $ctx    Context.
			 */
			$blocks = apply_filters( 'bakeout_blocks', $blocks, $ctx );
		}
		$style = $ctx->css ? Blocks::style( $ctx->css ) : null;
		if ( $style ) {
			$blocks[] = $style;
		}
		return array(
			'markup' => Blocks::serialize( $blocks ),
			'blocks' => $blocks,
			'report' => $ctx->report,
		);
	}

	/**
	 * Blocks for a list of nodes.
	 *
	 * @param array[] $nodes Nodes.
	 * @param Context $ctx   Context.
	 * @return array[]
	 */
	public function nodes( array $nodes, Context $ctx ) {
		$blocks = array();
		foreach ( $nodes as $node ) {
			if ( 'text' === $node['type'] ) {
				$blocks = array_merge( $blocks, Html::to_blocks( $node['text'] ) );
				continue;
			}
			$blocks = array_merge( $blocks, $this->node( $node, $ctx ) );
		}
		return $blocks;
	}

	/**
	 * Blocks for one shortcode.
	 *
	 * @param array   $node Node.
	 * @param Context $ctx  Context.
	 * @return array[]
	 */
	public function node( array $node, Context $ctx ) {
		$tag = $node['tag'];
		if ( $this->handles( $tag, $ctx ) ) {
			$out = call_user_func( $this->registry[ $tag ]['fn'], $node, $ctx, $this );
			if ( null !== $out ) {
				$ctx->count( 'converted', $tag );
				return $out;
			}
		}
		return $this->fallback( $node, $ctx );
	}

	/**
	 * Keep a shortcode we cannot convert: render it to static HTML when allowed and possible, else
	 * keep it as a Shortcode block.
	 *
	 * @param array   $node Node.
	 * @param Context $ctx  Context.
	 * @return array[]
	 */
	public function fallback( array $node, Context $ctx ) {
		$tag = $node['tag'];
		if ( in_array( $tag, self::WP_TAGS, true ) ) {
			return array( Blocks::shortcode( $node['raw'] ) );
		}
		if ( $ctx->render && $ctx->renderer && self::is_builder_tag( $tag ) ) {
			$html = call_user_func( $ctx->renderer, $node['raw'] );
			if ( is_string( $html ) && '' !== trim( $html ) ) {
				$ctx->count( 'rendered', $tag );
				return array( Blocks::html( $html ) );
			}
		}
		$ctx->count( 'kept', $tag );
		return array( Blocks::shortcode( $node['raw'] ) );
	}

	/**
	 * Whether a tag belongs to WPBakery or a page-builder add-on (rather than a plugin that stays).
	 *
	 * @param string $tag Tag.
	 * @return bool
	 */
	public static function is_builder_tag( $tag ) {
		return 0 === strpos( $tag, 'vc_' ) || '' !== self::theme_of( $tag );
	}

	/**
	 * The theme or add-on a shortcode belongs to, if we know it.
	 *
	 * @param string $tag Tag.
	 * @return string
	 */
	public static function theme_of( $tag ) {
		foreach ( self::THEME_PREFIXES as $prefix => $name ) {
			if ( 0 === strpos( $tag, $prefix ) ) {
				return $name;
			}
		}
		return '';
	}

	/**
	 * The child shortcode nodes of a node with one of these tags.
	 *
	 * @param array    $node Node.
	 * @param string[] $tags Tags.
	 * @return array[]
	 */
	public static function children( array $node, array $tags ) {
		$out = array();
		foreach ( $node['children'] as $child ) {
			if ( 'shortcode' === $child['type'] && in_array( $child['tag'], $tags, true ) ) {
				$out[] = $child;
			}
		}
		return $out;
	}

	/**
	 * An attribute, with a default.
	 *
	 * @param array  $node    Node.
	 * @param string $name    Name.
	 * @param string $default Default.
	 * @return string
	 */
	public static function att( array $node, $name, $default = '' ) {
		return isset( $node['atts'][ $name ] ) ? (string) $node['atts'][ $name ] : $default;
	}

	/**
	 * Classes from el_class that are safe to keep.
	 *
	 * @param string $classes Classes.
	 * @return string
	 */
	public static function classes( $classes ) {
		$keep = array();
		foreach ( preg_split( '/\s+/', trim( (string) $classes ) ) as $c ) {
			if ( preg_match( '/^-?[A-Za-z_][\w\-]*$/', $c ) ) {
				$keep[] = $c;
			}
		}
		return implode( ' ', array_unique( $keep ) );
	}

	/**
	 * A valid anchor from el_id.
	 *
	 * @param string $id Id.
	 * @return string
	 */
	public static function anchor( $id ) {
		$id = trim( (string) $id );
		return preg_match( '/^[A-Za-z][\w\-:.]*$/', $id ) ? $id : '';
	}
}
