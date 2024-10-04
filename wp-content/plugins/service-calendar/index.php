<?php
/**
 * Plugin Name:     Service Calendar
 * Description:     An example block written in Typescript.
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

	$asset_file = include( plugin_dir_path( __FILE__ ) . 'build/calendar.asset.php');

	wp_register_script(
		'service-calendar-editor',
		plugins_url( 'build/calendar.js', __FILE__ ),
		$asset_file['dependencies'],
		$asset_file['version']
	);

	function render_block_with_attributes( $attributes = [], $content = '' ) {
		return '<div class="wp-block-vifania-service-calendar"></div>';
	};

	function enqueue_frontend_script(): void {
		$script_path       = 'build/calendar.js';
		$script_asset_path = 'build/calendar.asset.php';
		$script_asset      = require( $script_asset_path );
		$script_url = plugins_url( $script_path, __FILE__ );
		wp_enqueue_script( 'calendar-script', $script_url, $script_asset['dependencies'], $script_asset['version'] );
	}

	register_block_type( 'vifania/service-calendar', [
		'editor_script' => 'service-calendar-editor',
		'render_callback' => 'render_block_with_attributes'
	]);

	enqueue_frontend_script();

} );
