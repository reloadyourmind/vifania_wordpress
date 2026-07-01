<?php
/**
 * Plugin Name:     Vifania Service Calendar
 * Description:     Gutenberg block for the weekly service calendar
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
