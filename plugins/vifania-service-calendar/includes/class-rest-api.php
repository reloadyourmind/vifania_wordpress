<?php
/**
 * Public REST API for the service calendar block.
 *
 * @package vifania
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Vifania_Service_Calendar_Rest_Api {

	public static function init(): void {
		add_action( 'rest_api_init', array( self::class, 'register_routes' ) );
	}

	public static function register_routes(): void {
		register_rest_route(
			'vifania/v1',
			'/service-calendar/events',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( self::class, 'get_events' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * @return WP_REST_Response
	 */
	public static function get_events() {
		$events = Vifania_Google_Calendar_Sync::get_events();

		return rest_ensure_response( $events );
	}
}
