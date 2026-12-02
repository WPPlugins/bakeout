<?php
/**
 * Uninstall: forget the scan and the settings. Converted pages stay converted; their backups are
 * kept, so reinstalling Bakeout can still undo them.
 *
 * @package Bakeout
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'bakeout_scan' );
delete_option( 'bakeout_settings' );
