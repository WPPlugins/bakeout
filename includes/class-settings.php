<?php
/**
 * Settings.
 *
 * @package Bakeout
 */

namespace Bakeout;

defined( 'ABSPATH' ) || exit;

final class Settings {

	const OPTION = 'bakeout_settings';

	/**
	 * Settings with defaults.
	 *
	 * @return array{render:bool,post_types:string[]}
	 */
	public static function get() {
		$saved = function_exists( 'get_option' ) ? get_option( self::OPTION, array() ) : array();
		$saved = is_array( $saved ) ? $saved : array();
		return array(
			'render'     => ! empty( $saved['render'] ),
			'post_types' => isset( $saved['post_types'] ) && is_array( $saved['post_types'] ) ? array_values( array_map( 'strval', $saved['post_types'] ) ) : array(),
		);
	}

	/**
	 * Save from the settings form.
	 *
	 * @param array $input Raw input.
	 * @return void
	 */
	public static function save( array $input ) {
		update_option(
			self::OPTION,
			array(
				'render'     => ! empty( $input['render'] ),
				'post_types' => array(),
			),
			false
		);
	}
}
