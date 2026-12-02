<?php
/**
 * Loads the plugin's classes.
 *
 * @package Bakeout
 */

defined( 'ABSPATH' ) || exit;

spl_autoload_register(
	static function ( $class ) {
		$map = array(
			'Bakeout\\Parser'    => 'class-parser.php',
			'Bakeout\\Decode'    => 'class-decode.php',
			'Bakeout\\Blocks'    => 'class-blocks.php',
			'Bakeout\\Html'      => 'class-html.php',
			'Bakeout\\Context'   => 'class-context.php',
			'Bakeout\\Design'    => 'class-design.php',
			'Bakeout\\Converter' => 'class-converter.php',
			'Bakeout\\Elements'  => 'converters/class-elements.php',
			'Bakeout\\Settings'  => 'class-settings.php',
			'Bakeout\\Scanner'   => 'class-scanner.php',
			'Bakeout\\Store'     => 'class-store.php',
			'Bakeout\\Preview'   => 'class-preview.php',
			'Bakeout\\Admin'     => 'class-admin.php',
		);
		if ( isset( $map[ $class ] ) ) {
			require __DIR__ . '/' . $map[ $class ];
		}
	}
);
