<?php
/**
 * Plugin Name:     Vifania Shared
 * Description:     Shared UI components and styles for Vifania plugins
 * Version:         0.1.0
 * Author:          Alexey Timchenko
 * License:         GPL-2.0-or-later
 * Text Domain:     vifania
 *
 * @package vifania
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'VIFANIA_SHARED_VERSION', '0.1.0' );

/**
 * Enqueue shared styles on frontend and in block editor.
 */
function vifania_shared_enqueue_styles(): void {
	$style_path = plugin_dir_path( __FILE__ ) . 'build/index.css';

	if ( ! file_exists( $style_path ) ) {
		return;
	}

	// Gilroy is not available on Google Fonts; Montserrat is the closest free alternative with Cyrillic.
	wp_enqueue_style(
		'vifania-fonts',
		'https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,300;0,400;0,500;0,600;0,700;0,900;1,400;1,500;1,600;1,700&display=swap',
		array(),
		null
	);

	wp_enqueue_style(
		'vifania-shared',
		plugins_url( 'build/index.css', __FILE__ ),
		array( 'vifania-fonts' ),
		(string) filemtime( $style_path )
	);
}

add_action( 'wp_enqueue_scripts', 'vifania_shared_enqueue_styles' );
add_action( 'enqueue_block_editor_assets', 'vifania_shared_enqueue_styles' );
