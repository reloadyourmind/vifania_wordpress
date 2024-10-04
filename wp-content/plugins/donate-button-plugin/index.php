<?php
/**
 * Plugin Name:     Donate button plugin
 * Description:     An example donate button written in Typescript.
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

	$asset_file = include( plugin_dir_path( __FILE__ ) . 'build/index.asset.php');

	wp_register_script(
		'donate-button-editor',
		plugins_url( 'build/index.js', __FILE__ ),
		$asset_file['dependencies'],
		$asset_file['version']
	);

	function render_donate_block_with_attributes( $attributes = [], $content = '' ) {
		return '<div class="wp-block-interactive-block-donate-button"></div>';
	};

	function enqueue_donate_frontend_script(): void {
		$script_path       = 'build/index.js';
		$script_asset_path = 'build/index.asset.php';
		$script_asset      = require( $script_asset_path );
		$script_url = plugins_url( $script_path, __FILE__ );
		wp_enqueue_script( 'donate-script', $script_url, $script_asset['dependencies'], $script_asset['version'] );
	}

	register_block_type( 'vifania/donate-button', [
		'editor_script' => 'donate-button-editor',
		'render_callback' => 'render_donate_block_with_attributes'
	]);

	enqueue_donate_frontend_script();
} );
