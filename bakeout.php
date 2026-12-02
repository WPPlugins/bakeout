<?php
/**
 * Plugin Name:       Bakeout – Page Builder to Blocks Migration
 * Plugin URI:        https://bekservice.uk/bakeout/
 * Description:       Move pages built with the WPBakery page builder onto native blocks: a whole-site scan, a side-by-side preview, a backup of every page and one-click undo.
 * Version:           0.1.2
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Bek Service Ltd
 * Author URI:        https://bekservice.uk/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bakeout
 *
 * @package Bakeout
 */

defined( 'ABSPATH' ) || exit;

define( 'BAKEOUT_VERSION', '0.1.2' );
define( 'BAKEOUT_FILE', __FILE__ );
define( 'BAKEOUT_DIR', plugin_dir_path( __FILE__ ) );
define( 'BAKEOUT_URL', plugin_dir_url( __FILE__ ) );

require BAKEOUT_DIR . 'includes/autoload.php';

add_action(
	'plugins_loaded',
	static function () {
		\Bakeout\Preview::init();
		if ( is_admin() ) {
			\Bakeout\Admin::init();
		}
		/**
		 * Bakeout has loaded (Bakeout Pro hooks in here).
		 */
		do_action( 'bakeout_loaded' );
	}
);
