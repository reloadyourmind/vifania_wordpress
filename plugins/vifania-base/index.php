<?php
/**
 * Plugin Name:     Vifania Base
 * Description:     Plugin for service calendar, donation button and etc
 * Version:         0.1.0
 * Author:          Alexey Timchenko
 * Author URI:      https://t.me/reloadyourmind
 * License:         GPL-2.0-or-later
 * License URI:     https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:     vifania
 *
 * @package         vifania
 */

add_action( 'init', function() {
	$dir = dirname( __FILE__ );

	$asset_file = include( plugin_dir_path( __FILE__ ) . 'build/vifania-base.asset.php');

	wp_register_script(
		'vifania-base-editor',
		plugins_url( 'build/vifania-base.js', __FILE__ ),
		$asset_file['dependencies'],
		$asset_file['version']
	);

	function enqueue_frontend_script(): void {
		$script_path       = 'build/vifania-base.js';
		$script_asset_path = 'build/vifania-base.asset.php';
		$script_asset      = require( $script_asset_path );
		$script_url = plugins_url( $script_path, __FILE__ );
		wp_enqueue_script( 'vifania-base-script', $script_url, $script_asset['dependencies'], $script_asset['version'] );
	}

	enqueue_frontend_script();
} );
