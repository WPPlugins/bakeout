<?php
/**
 * The free converters: layout (rows, columns, sections), text, headings, images, galleries,
 * buttons, separators, spacing, video, raw HTML, toggles and accordions.
 *
 * @package Bakeout
 */

namespace Bakeout;

defined( 'ABSPATH' ) || exit;

final class Elements {

	/**
	 * WPBakery's named button colours, as hex.
	 *
	 * @var array<string,string>
	 */
	const PALETTE = array(
		'blue'          => '#5472d2',
		'turquoise'     => '#00c1cf',
		'pink'          => '#fe6c61',
		'violet'        => '#8d6dc4',
		'peacoc'        => '#4cadc9',
		'chino'         => '#cec2ab',
		'mulled-wine'   => '#50485b',
		'vista-blue'    => '#75d69c',
		'black'         => '#2a2a2a',
		'grey'          => '#ebebeb',
		'orange'        => '#f7be68',
		'sky'           => '#5aa1e3',
		'green'         => '#6dab3c',
		'juicy-pink'    => '#f4524d',
		'sandy-brown'   => '#f79468',
		'purple'        => '#b97ebb',
		'white'         => '#ffffff',
		'danger'        => '#ff675b',
		'warning'       => '#ff9300',
		'success'       => '#6dab3c',
		'info'          => '#58b9da',
		'primary'       => '#08c',
		'inverse'       => '#555',
	);

	/**
	 * Register the free converters.
	 *
	 * @param array $registry Registry.
	 * @return array
	 */
	public static function register( array $registry ) {
		$free = array(
			'vc_row'             => array( __CLASS__, 'row' ),
			'vc_row_inner'       => array( __CLASS__, 'row' ),
			'vc_section'         => array( __CLASS__, 'section' ),
			'vc_column'          => array( __CLASS__, 'lone_column' ),
			'vc_column_inner'    => array( __CLASS__, 'lone_column' ),
			'vc_column_text'     => array( __CLASS__, 'text' ),
			'vc_custom_heading'  => array( __CLASS__, 'custom_heading' ),
			'vc_single_image'    => array( __CLASS__, 'single_image' ),
			'vc_gallery'         => array( __CLASS__, 'gallery' ),
			'vc_images_carousel' => array( __CLASS__, 'gallery' ),
			'vc_btn'             => array( __CLASS__, 'btn' ),
			'vc_button'          => array( __CLASS__, 'btn' ),
			'vc_button2'         => array( __CLASS__, 'btn' ),
			'vc_separator'       => array( __CLASS__, 'separator' ),
			'vc_empty_space'     => array( __CLASS__, 'empty_space' ),
			'vc_video'           => array( __CLASS__, 'video' ),
			'vc_raw_html'        => array( __CLASS__, 'raw_html' ),
			'vc_gutenberg'       => array( __CLASS__, 'gutenberg' ),
			'vc_toggle'          => array( __CLASS__, 'toggle' ),
			'vc_tta_accordion'   => array( __CLASS__, 'accordion' ),
			'vc_accordion'       => array( __CLASS__, 'accordion' ),
			'vc_tta_section'     => array( __CLASS__, 'section_panel' ),
			'vc_accordion_tab'   => array( __CLASS__, 'section_panel' ),
		);
		foreach ( $free as $tag => $fn ) {
			$registry[ $tag ] = array(
				'fn'   => $fn,
				'tier' => 'free',
			);
		}
		return $registry;
	}

	/* ----- Layout ----- */

	/**
	 * A row: a group (keeping its spacing, background, width and id) around columns.
	 *
	 * @param array     $node Node.
	 * @param Context   $ctx  Context.
	 * @param Converter $conv Converter.
	 * @return array[]
	 */
	public static function row( array $node, Context $ctx, Converter $conv ) {
		if ( 'yes' === Converter::att( $node, 'disable_element' ) ) {
			$ctx->count( 'dropped', $node['tag'] );
			$ctx->note( __( 'A row hidden in WPBakery ("Disable row") was left out, as it was not shown on the page.', 'bakeout' ) );
			return array();
		}
		$columns = Converter::children( $node, array( 'vc_column', 'vc_column_inner' ) );
		$valign  = self::valign( Converter::att( $node, 'columns_placement', Converter::att( $node, 'content_placement' ) ) );
		$inner   = array();
		if ( $columns ) {
			$cols = array();
			foreach ( $columns as $col ) {
				$cols[] = self::column( $col, $ctx, $conv );
				$ctx->count( 'converted', $col['tag'] );
			}
			$single = 1 === count( $cols ) && empty( $cols[0]['attrs'] ) ;
			if ( $single ) {
				$inner = $cols[0]['inner'];
			} else {
				$extra = array();
				if ( 'true' === Converter::att( $node, 'rtl_reverse' ) || 'yes' === Converter::att( $node, 'rtl_reverse' ) ) {
					$extra['className'] = 'bakeout-rtl-reverse';
				}
				/**
				 * Columns block options for a row (Bakeout Pro sets responsive stacking here).
				 *
				 * @param array   $extra Extra.
				 * @param array   $node  Row node.
				 * @param Context $ctx   Context.
				 */
				$extra   = apply_filters( 'bakeout_columns_extra', $extra, $node, $ctx );
				$inner[] = Blocks::columns( $cols, $valign, $extra );
			}
		} else {
			// Content directly in a row (hand-written or broken markup): convert it as it is.
			$inner = $conv->nodes( $node['children'], $ctx );
		}
		$is_inner = 'vc_row_inner' === $node['tag'];
		$design   = Design::resolve( Converter::att( $node, 'css' ), $ctx );
		$extra    = self::extra( $node, $design );
		if ( '' !== Converter::att( $node, 'full_width' ) && ! $is_inner ) {
			$extra['align'] = 'full';
		}
		if ( 'yes' === Converter::att( $node, 'full_height' ) && $ctx->pro ) {
			$design['style']['dimensions']['minHeight'] = '100vh';
		}
		$plain = ! $design['style'] && empty( $extra['className'] ) && empty( $extra['anchor'] ) && empty( $extra['align'] );
		if ( $is_inner && $plain ) {
			$out = $inner;
		} else {
			$out = array( Blocks::group( $inner, $design['style'], $extra ) );
		}
		/**
		 * The blocks for a row (Bakeout Pro turns rows with a background image, parallax or video into a Cover).
		 *
		 * @param array[] $out    Blocks.
		 * @param array   $node   Row node.
		 * @param Context $ctx    Context.
		 * @param array   $design Design Options as mapped.
		 * @param array[] $inner  The row's content blocks.
		 */
		return apply_filters( 'bakeout_row', $out, $node, $ctx, $design, $inner );
	}

	/**
	 * A section: a group around its rows.
	 *
	 * @param array     $node Node.
	 * @param Context   $ctx  Context.
	 * @param Converter $conv Converter.
	 * @return array[]
	 */
	public static function section( array $node, Context $ctx, Converter $conv ) {
		if ( 'yes' === Converter::att( $node, 'disable_element' ) ) {
			$ctx->count( 'dropped', $node['tag'] );
			return array();
		}
		$inner  = $conv->nodes( $node['children'], $ctx );
		$design = Design::resolve( Converter::att( $node, 'css' ), $ctx );
		$extra  = self::extra( $node, $design );
		if ( '' !== Converter::att( $node, 'full_width' ) ) {
			$extra['align'] = 'full';
		}
		$extra['tagName'] = 'section';
		$out              = array( Blocks::group( $inner, $design['style'], $extra ) );
		return apply_filters( 'bakeout_row', $out, $node, $ctx, $design, $inner );
	}

	/**
	 * A column inside a row.
	 *
	 * @param array     $node Column node.
	 * @param Context   $ctx  Context.
	 * @param Converter $conv Converter.
	 * @return array Column block.
	 */
	public static function column( array $node, Context $ctx, Converter $conv ) {
		$inner  = $conv->nodes( $node['children'], $ctx );
		$offset = Decode::offset( Converter::att( $node, 'offset' ) );
		$width  = isset( $offset['width']['sm'] ) ? $offset['width']['sm'] : Decode::width( Converter::att( $node, 'width' ) );
		if ( null !== $width && $width >= 100 ) {
			$width = null;
		}
		$design = Design::resolve( Converter::att( $node, 'css' ), $ctx, array( 'padding', 'background', 'border' ) );
		$extra  = self::extra( $node, $design );
		/**
		 * Column options (Bakeout Pro adds responsive widths, offsets and hiding here).
		 *
		 * @param array   $extra  className, anchor, valign.
		 * @param array   $node   Column node.
		 * @param Context $ctx    Context.
		 * @param array   $offset Decoded responsive classes.
		 */
		$extra = apply_filters( 'bakeout_column_extra', $extra, $node, $ctx, $offset );
		if ( ! $ctx->pro && ( $offset['hidden'] || $offset['offset'] || count( $offset['width'] ) > 1 ) ) {
			$ctx->note( __( 'Some columns have their own width, offset or visibility per device; Bakeout Pro keeps those.', 'bakeout' ) );
		}
		return Blocks::column( $inner, $width, $design['style'], $extra );
	}

	/**
	 * A column found outside a row: its content.
	 *
	 * @param array     $node Node.
	 * @param Context   $ctx  Context.
	 * @param Converter $conv Converter.
	 * @return array[]
	 */
	public static function lone_column( array $node, Context $ctx, Converter $conv ) {
		return $conv->nodes( $node['children'], $ctx );
	}

	/* ----- Text ----- */

	/**
	 * A text block.
	 *
	 * @param array     $node Node.
	 * @param Context   $ctx  Context.
	 * @param Converter $conv Converter.
	 * @return array[]
	 */
	public static function text( array $node, Context $ctx, Converter $conv ) {
		$blocks = self::html_with_shortcodes( (string) $node['inner'], $ctx, $conv );
		return self::wrap( $node, $ctx, $blocks );
	}

	/**
	 * HTML from a text element, with any WPBakery shortcodes inside it converted too.
	 *
	 * @param string    $html HTML.
	 * @param Context   $ctx  Context.
	 * @param Converter $conv Converter.
	 * @return array[]
	 */
	public static function html_with_shortcodes( $html, Context $ctx, Converter $conv ) {
		if ( false === strpos( $html, '[vc_' ) ) {
			return Html::to_blocks( $html );
		}
		return $conv->nodes( Parser::parse( $html ), $ctx );
	}

	/**
	 * A custom heading.
	 *
	 * @param array   $node Node.
	 * @param Context $ctx  Context.
	 * @return array[]
	 */
	public static function custom_heading( array $node, Context $ctx ) {
		$text = Converter::att( $node, 'text', 'This is custom heading element' );
		$font = Decode::multi( Converter::att( $node, 'font_container', 'tag:h2|text_align:left' ) );
		$tag  = isset( $font['tag'] ) ? strtolower( $font['tag'] ) : 'h2';
		$html = Blocks::esc_html( $text );
		$html = nl2br( $html, false );
		$link = Decode::link( Converter::att( $node, 'link' ) );
		if ( '' !== $link['url'] ) {
			$html = '<a href="' . Blocks::esc_attr( $link['url'] ) . '"' . ( '' !== $link['target'] ? ' target="' . Blocks::esc_attr( $link['target'] ) . '"' : '' ) . ( '' !== $link['rel'] ? ' rel="' . Blocks::esc_attr( $link['rel'] ) . '"' : '' ) . '>' . $html . '</a>';
		}
		$align = isset( $font['text_align'] ) ? $font['text_align'] : '';
		$extra = array();
		if ( $ctx->pro ) {
			$decl = array();
			if ( ! empty( $font['color'] ) && '' !== Decode::color( $font['color'] ) ) {
				$decl['color'] = Decode::color( $font['color'] );
			}
			if ( ! empty( $font['font_size'] ) && '' !== Decode::length( $font['font_size'] ) ) {
				$decl['font-size'] = Decode::length( $font['font_size'] );
			}
			if ( ! empty( $font['line_height'] ) && preg_match( '/^[\d.]+(px|em|rem|%)?$/', $font['line_height'] ) ) {
				$decl['line-height'] = $font['line_height'];
			}
			if ( $decl ) {
				$extra['className'] = Design::page_css( $ctx, $decl );
			}
		}
		$block = preg_match( '/^h([1-6])$/', $tag, $m )
			? Blocks::heading( $html, (int) $m[1], $align, $extra )
			: Blocks::paragraph( $html, $align, $extra );
		return self::wrap( $node, $ctx, array( $block ) );
	}

	/* ----- Media ----- */

	/**
	 * A single image.
	 *
	 * @param array   $node Node.
	 * @param Context $ctx  Context.
	 * @return array[]|null
	 */
	public static function single_image( array $node, Context $ctx ) {
		$source = Converter::att( $node, 'source', 'media_library' );
		$size   = self::size( Converter::att( $node, 'img_size', 'thumbnail' ) );
		$out    = self::title( $node );
		if ( 'featured_image' === $source ) {
			$out[] = Blocks::make( 'core/post-featured-image', array(), array( 'void' => true ) );
			return self::wrap( $node, $ctx, $out );
		}
		$id  = (int) Converter::att( $node, 'image' );
		$url = '';
		$alt = Converter::att( $node, 'alt' );
		if ( 'external_link' === $source ) {
			$url = Converter::att( $node, 'custom_src' );
			$id  = 0;
		} elseif ( $id > 0 ) {
			$url = $ctx->image( $id, $size );
			if ( '' === $alt ) {
				$alt = $ctx->attachment( $id, 'alt' );
			}
		}
		if ( '' === $url ) {
			$ctx->note( __( 'An image whose file is no longer in the media library was left out.', 'bakeout' ) );
			$ctx->count( 'dropped', $node['tag'] );
			return array();
		}
		$onclick = Converter::att( $node, 'onclick', '' );
		$link    = '';
		if ( 'custom_link' === $onclick || ( '' === $onclick && '' !== Converter::att( $node, 'link' ) ) ) {
			$l    = Decode::link( Converter::att( $node, 'link' ) );
			$link = $l['url'];
		} elseif ( in_array( $onclick, array( 'img_link_large', 'link_image', 'zoom' ), true ) && $id > 0 ) {
			$link = $ctx->attachment( $id, 'full' );
		}
		$caption = '';
		if ( in_array( Converter::att( $node, 'add_caption' ), array( 'yes', 'true' ), true ) && $id > 0 ) {
			$caption = Blocks::esc_html( $ctx->attachment( $id, 'caption' ) );
		}
		$align  = Converter::att( $node, 'alignment', 'left' );
		$design = Design::resolve( Converter::att( $node, 'css' ), $ctx );
		$out[]  = Blocks::image(
			$id,
			$url,
			array(
				'alt'       => $alt,
				'size'      => $id > 0 ? $size : '',
				'link'      => $link,
				'target'    => '' !== $link ? self::target( Converter::att( $node, 'img_link_target' ) ) : '',
				'caption'   => $caption,
				'align'     => in_array( $align, array( 'center', 'right' ), true ) ? $align : '',
				'className' => trim( Converter::classes( Converter::att( $node, 'el_class' ) ) . ' ' . $design['className'] ),
			)
		);
		return $out;
	}

	/**
	 * A gallery or image carousel: a Gallery block.
	 *
	 * @param array   $node Node.
	 * @param Context $ctx  Context.
	 * @return array[]
	 */
	public static function gallery( array $node, Context $ctx ) {
		$size   = self::size( Converter::att( $node, 'img_size', 'thumbnail' ) );
		$images = array();
		foreach ( Decode::ids( Converter::att( $node, 'images' ) ) as $id ) {
			$url = $ctx->image( $id, $size );
			if ( '' === $url ) {
				continue;
			}
			$images[] = Blocks::image( $id, $url, array( 'alt' => $ctx->attachment( $id, 'alt' ), 'size' => $size ) );
		}
		$out = self::title( $node );
		if ( ! $images ) {
			$ctx->note( __( 'A gallery with no images left in the media library was left out.', 'bakeout' ) );
			return $out;
		}
		$columns = 'vc_images_carousel' === $node['tag'] ? (int) Converter::att( $node, 'slides_per_view', '1' ) : 3;
		if ( 'vc_images_carousel' === $node['tag'] ) {
			$ctx->note( __( 'Image carousels became galleries: the block editor has no slider block.', 'bakeout' ) );
		}
		$out[] = Blocks::gallery( $images, max( 1, min( count( $images ), $columns ) ) );
		return self::wrap( $node, $ctx, $out );
	}

	/**
	 * A video: an Embed block.
	 *
	 * @param array   $node Node.
	 * @param Context $ctx  Context.
	 * @return array[]
	 */
	public static function video( array $node, Context $ctx ) {
		$url = trim( Converter::att( $node, 'link', 'https://vimeo.com/51589652' ) );
		if ( ! preg_match( '#^https?://#i', $url ) ) {
			return array();
		}
		$out   = self::title( $node );
		$out[] = Blocks::embed( $url );
		return self::wrap( $node, $ctx, $out );
	}

	/* ----- Buttons and dividers ----- */

	/**
	 * A button (vc_btn and the older vc_button / vc_button2).
	 *
	 * @param array   $node Node.
	 * @param Context $ctx  Context.
	 * @return array[]
	 */
	public static function btn( array $node, Context $ctx ) {
		$title = Converter::att( $node, 'title', 'Text on the button' );
		if ( 'vc_button' === $node['tag'] ) {
			$link = array(
				'url'    => Converter::att( $node, 'href' ),
				'target' => self::target( Converter::att( $node, 'target' ) ),
				'title'  => '',
				'rel'    => '',
			);
		} else {
			$link = Decode::link( Converter::att( $node, 'link' ) );
		}
		$style  = Converter::att( $node, 'style', 'modern' );
		$colors = array(
			'background' => '',
			'color'      => '',
		);
		if ( 'custom' === $style ) {
			$colors['background'] = Decode::color( Converter::att( $node, 'custom_background', '#ededed' ) );
			$colors['color']      = Decode::color( Converter::att( $node, 'custom_text', '#666' ) );
		} elseif ( 0 !== strpos( $style, 'outline' ) ) {
			$name = Converter::att( $node, 'color', 'grey' );
			if ( isset( self::PALETTE[ $name ] ) ) {
				$colors['background'] = self::PALETTE[ $name ];
				$colors['color']      = in_array( $name, array( 'white', 'grey', 'chino' ), true ) ? '#2a2a2a' : '#ffffff';
			}
		}
		$shape  = Converter::att( $node, 'shape', 'rounded' );
		$radius = 'square' === $shape ? '0px' : ( 'round' === $shape ? '2em' : '' );
		$button = Blocks::button(
			Blocks::esc_html( $title ),
			array(
				'url'        => $link['url'],
				'target'     => $link['target'],
				'rel'        => $link['rel'],
				'title'      => $link['title'],
				'background' => $colors['background'],
				'color'      => $colors['color'],
				'radius'     => $radius,
				'className'  => Converter::classes( Converter::att( $node, 'el_class' ) ),
			)
		);
		$align = Converter::att( $node, 'align', 'inline' );
		return array( Blocks::buttons( array( $button ), in_array( $align, array( 'left', 'center', 'right' ), true ) ? $align : '' ) );
	}

	/**
	 * A separator.
	 *
	 * @param array   $node Node.
	 * @param Context $ctx  Context.
	 * @return array[]
	 */
	public static function separator( array $node, Context $ctx ) {
		$extra = array();
		$cls   = Converter::classes( Converter::att( $node, 'el_class' ) );
		if ( '' !== $cls ) {
			$extra['className'] = $cls;
		}
		return array( Blocks::separator( $extra ) );
	}

	/**
	 * Empty space.
	 *
	 * @param array $node Node.
	 * @return array[]
	 */
	public static function empty_space( array $node ) {
		$h = Decode::length( Converter::att( $node, 'height', '32px' ) );
		return array( Blocks::spacer( '' === $h ? '32px' : $h ) );
	}

	/* ----- Code ----- */

	/**
	 * Raw HTML: a Custom HTML block.
	 *
	 * @param array $node Node.
	 * @return array[]
	 */
	public static function raw_html( array $node ) {
		$html = Decode::raw_html( (string) $node['inner'] );
		return '' === trim( $html ) ? array() : array( Blocks::html( $html ) );
	}

	/**
	 * A "Gutenberg" element: its blocks, as they are.
	 *
	 * @param array $node Node.
	 * @return array[]
	 */
	public static function gutenberg( array $node ) {
		$inner = trim( (string) $node['inner'] );
		if ( false === strpos( $inner, '<!--' ) && false !== strpos( $inner, '%3C' ) ) {
			$inner = rawurldecode( $inner );
		}
		if ( '' === $inner ) {
			return array();
		}
		return false !== strpos( $inner, '<!-- wp:' ) ? array( Blocks::raw( $inner ) ) : Html::to_blocks( $inner );
	}

	/* ----- Show/hide ----- */

	/**
	 * A toggle (FAQ): a Details block.
	 *
	 * @param array     $node Node.
	 * @param Context   $ctx  Context.
	 * @param Converter $conv Converter.
	 * @return array[]
	 */
	public static function toggle( array $node, Context $ctx, Converter $conv ) {
		$title = Converter::att( $node, 'title', 'Toggle title' );
		$inner = self::html_with_shortcodes( (string) $node['inner'], $ctx, $conv );
		return array( Blocks::details( Blocks::esc_html( $title ), $inner, 'true' === Converter::att( $node, 'open' ) ) );
	}

	/**
	 * An accordion (current or old): one Details block per section, the active one open.
	 *
	 * @param array     $node Node.
	 * @param Context   $ctx  Context.
	 * @param Converter $conv Converter.
	 * @return array[]
	 */
	public static function accordion( array $node, Context $ctx, Converter $conv ) {
		$sections = Converter::children( $node, array( 'vc_tta_section', 'vc_accordion_tab' ) );
		$active   = (int) Converter::att( $node, 'vc_tta_accordion' === $node['tag'] ? 'active_section' : 'active_tab', 'vc_tta_accordion' === $node['tag'] ? '' : '1' );
		$out      = array();
		$i        = 0;
		foreach ( $sections as $section ) {
			++$i;
			$ctx->count( 'converted', $section['tag'] );
			$out[] = Blocks::details( Blocks::esc_html( Converter::att( $section, 'title', 'Section' ) ), $conv->nodes( $section['children'], $ctx ), $i === $active );
		}
		$title = Converter::att( $node, 'title' );
		if ( '' !== $title ) {
			array_unshift( $out, Blocks::heading( Blocks::esc_html( $title ), 2 ) );
		}
		$extra = array();
		$cls   = Converter::classes( Converter::att( $node, 'el_class' ) );
		if ( '' !== $cls ) {
			$extra['className'] = $cls;
		}
		$anchor = Converter::anchor( Converter::att( $node, 'el_id' ) );
		if ( '' !== $anchor ) {
			$extra['anchor'] = $anchor;
		}
		return $extra ? array( Blocks::group( $out, array(), $extra ) ) : $out;
	}

	/**
	 * A tab/accordion section met on its own: its title and content.
	 *
	 * @param array     $node Node.
	 * @param Context   $ctx  Context.
	 * @param Converter $conv Converter.
	 * @return array[]
	 */
	public static function section_panel( array $node, Context $ctx, Converter $conv ) {
		$out   = array();
		$title = Converter::att( $node, 'title' );
		if ( '' !== $title ) {
			$out[] = Blocks::heading( Blocks::esc_html( $title ), 3 );
		}
		return array_merge( $out, $conv->nodes( $node['children'], $ctx ) );
	}

	/* ----- Helpers ----- */

	/**
	 * Wrap blocks in a group when the element had Design Options, a class or an id.
	 *
	 * @param array   $node   Node.
	 * @param Context $ctx    Context.
	 * @param array[] $blocks Blocks.
	 * @return array[]
	 */
	public static function wrap( array $node, Context $ctx, array $blocks ) {
		$design = Design::resolve( Converter::att( $node, 'css' ), $ctx );
		$extra  = self::extra( $node, $design );
		if ( ! $blocks || ( ! $design['style'] && ! $extra ) ) {
			return $blocks;
		}
		return array( Blocks::group( $blocks, $design['style'], $extra ) );
	}

	/**
	 * className (el_class + page CSS class) and anchor (el_id).
	 *
	 * @param array $node   Node.
	 * @param array $design Resolved design.
	 * @return array
	 */
	public static function extra( array $node, array $design ) {
		$extra = array();
		$cls   = trim( Converter::classes( Converter::att( $node, 'el_class' ) ) . ' ' . $design['className'] );
		if ( '' !== $cls ) {
			$extra['className'] = $cls;
		}
		$anchor = Converter::anchor( Converter::att( $node, 'el_id' ) );
		if ( '' !== $anchor ) {
			$extra['anchor'] = $anchor;
		}
		return $extra;
	}

	/**
	 * A heading for an element's "title" (WPBakery shows it as a widget title).
	 *
	 * @param array $node Node.
	 * @return array[]
	 */
	public static function title( array $node ) {
		$title = trim( Converter::att( $node, 'title' ) );
		return '' === $title ? array() : array( Blocks::heading( Blocks::esc_html( $title ), 2 ) );
	}

	/**
	 * An image size slug WordPress knows; custom sizes ("300x200") become "large".
	 *
	 * @param string $size Size.
	 * @return string
	 */
	public static function size( $size ) {
		$size = strtolower( trim( (string) $size ) );
		if ( preg_match( '/^[a-z0-9_\-]+$/', $size ) && ! preg_match( '/^\d+x\d+$/', $size ) ) {
			return $size;
		}
		return 'large';
	}

	/**
	 * A link target.
	 *
	 * @param string $target Target.
	 * @return string
	 */
	public static function target( $target ) {
		return in_array( $target, array( '_blank', 'blank', 'new' ), true ) ? '_blank' : '';
	}

	/**
	 * Vertical alignment of columns.
	 *
	 * @param string $placement top|middle|bottom|stretch.
	 * @return string
	 */
	public static function valign( $placement ) {
		$map = array(
			'top'    => 'top',
			'middle' => 'center',
			'bottom' => 'bottom',
		);
		return isset( $map[ $placement ] ) ? $map[ $placement ] : '';
	}
}
