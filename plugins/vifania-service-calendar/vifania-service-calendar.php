<?php
/**
 * Plugin Name:     Vifania Service Calendar
 * Description:     Gutenberg block for the weekly service calendar with Google Calendar sync
 * Version:         0.2.0
 * Author:          Alexey Timchenko
 * License:         GPL-2.0-or-later
 * Text Domain:     vifania
 *
 * @package vifania
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'VIFANIA_SERVICE_CALENDAR_VERSION', '0.2.0' );
define( 'VIFANIA_SERVICE_CALENDAR_DIR', plugin_dir_path( __FILE__ ) );

require_once VIFANIA_SERVICE_CALENDAR_DIR . 'includes/class-encryption.php';
require_once VIFANIA_SERVICE_CALENDAR_DIR . 'includes/class-service-types.php';
require_once VIFANIA_SERVICE_CALENDAR_DIR . 'includes/class-google-oauth.php';
require_once VIFANIA_SERVICE_CALENDAR_DIR . 'includes/class-google-sync.php';
require_once VIFANIA_SERVICE_CALENDAR_DIR . 'includes/class-rest-api.php';
require_once VIFANIA_SERVICE_CALENDAR_DIR . 'includes/class-settings.php';

add_action(
	'init',
	function () {
		register_block_type( __DIR__ );
	}
);

add_action(
	'plugins_loaded',
	function () {
		Vifania_Service_Calendar_Settings::init();
		Vifania_Service_Calendar_Rest_Api::init();
	}
);

register_deactivation_hook(
	__FILE__,
	function () {
		$timestamp = wp_next_scheduled( Vifania_Service_Calendar_Settings::CRON_HOOK );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, Vifania_Service_Calendar_Settings::CRON_HOOK );
		}
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( array $links ): array {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'options-general.php?page=' . Vifania_Service_Calendar_Settings::PAGE_SLUG ) ),
			esc_html__( 'Настройки', 'vifania' )
		);

		array_unshift( $links, $settings_link );

		return $links;
	}
);
