<?php
/**
 * Plugin Name:     Vifania Donate Button
 * Description:     Gutenberg block for the donation button with bank details dialog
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

add_action(
	'init',
	function () {
		register_block_type( __DIR__ );
	}
);
