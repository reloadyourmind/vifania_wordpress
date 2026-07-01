<?php
/**
 * Google Calendar sync — cache only, no WordPress CPT.
 *
 * @package vifania
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Vifania_Google_Calendar_Sync {

	public const CACHE_KEY = 'vifania_gcal_events_cache';
	public const SYNC_DAYS = 90;

	/**
	 * @return true|WP_Error
	 */
	public static function run() {
		$settings = Vifania_Service_Calendar_Settings::get_settings();

		if ( empty( $settings['calendar_id'] ) ) {
			return new WP_Error( 'no_calendar', __( 'Выберите календарь «Расписание служений».', 'vifania' ) );
		}

		$service_types = Vifania_Service_Calendar_Service_Types::sanitize_types(
			$settings['service_types'] ?? array()
		);

		if ( empty( $service_types ) ) {
			return new WP_Error(
				'no_service_types',
				__( 'Настройте хотя бы один тип служения с маркером.', 'vifania' )
			);
		}

		$token = Vifania_Google_Calendar_OAuth::get_valid_access_token();

		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$events = self::fetch_google_events( $token, $settings['calendar_id'], $service_types );

		if ( is_wp_error( $events ) ) {
			return $events;
		}

		update_option(
			self::CACHE_KEY,
			array(
				'updated_at' => time(),
				'events'     => $events,
			),
			false
		);

		Vifania_Service_Calendar_Settings::update_settings(
			array(
				'last_sync'       => time(),
				'last_sync_error' => '',
			)
		);

		return true;
	}

	public static function clear_cache(): void {
		delete_option( self::CACHE_KEY );
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_events(): array {
		$cache = get_option( self::CACHE_KEY, array() );

		if ( is_array( $cache ) && ! empty( $cache['events'] ) && is_array( $cache['events'] ) ) {
			return $cache['events'];
		}

		if ( Vifania_Service_Calendar_Settings::is_connected() ) {
			$result = self::run();

			if ( ! is_wp_error( $result ) ) {
				$cache = get_option( self::CACHE_KEY, array() );

				if ( is_array( $cache ) && ! empty( $cache['events'] ) && is_array( $cache['events'] ) ) {
					return $cache['events'];
				}
			}
		}

		return array();
	}

	/**
	 * @param array<int, array{marker: string, color: string, page_id: int, label: string}> $service_types
	 * @return array<int, array<string, mixed>>|WP_Error
	 */
	private static function fetch_google_events( string $token, string $calendar_id, array $service_types ) {
		$timezone = wp_timezone();
		$start    = new DateTimeImmutable( 'now', $timezone );
		$end      = $start->modify( '+' . self::SYNC_DAYS . ' days' );

		$url = add_query_arg(
			array(
				'timeMin'      => $start->format( DateTimeInterface::ATOM ),
				'timeMax'      => $end->format( DateTimeInterface::ATOM ),
				'singleEvents' => 'true',
				'orderBy'      => 'startTime',
				'maxResults'   => 250,
				'timeZone'     => wp_timezone_string(),
			),
			'https://www.googleapis.com/calendar/v3/calendars/' . rawurlencode( $calendar_id ) . '/events'
		);

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 45,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $code || ! is_array( $body ) || ! isset( $body['items'] ) ) {
			return new WP_Error(
				'events_fetch_failed',
				__( 'Не удалось загрузить события из Google Calendar.', 'vifania' )
			);
		}

		$normalized = array();

		foreach ( $body['items'] as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$parsed = self::normalize_google_event( $item, $service_types );

			if ( null !== $parsed ) {
				$normalized[] = $parsed;
			}
		}

		return $normalized;
	}

	/**
	 * @param array<string, mixed> $item
	 * @param array<int, array{marker: string, color: string, page_id: int, label: string}> $service_types
	 * @return array<string, mixed>|null
	 */
	private static function normalize_google_event( array $item, array $service_types ) {
		if ( empty( $item['id'] ) || empty( $item['summary'] ) ) {
			return null;
		}

		$service_type = Vifania_Service_Calendar_Service_Types::match_event( $item, $service_types );

		if ( null === $service_type ) {
			return null;
		}

		$start_raw = $item['start']['dateTime'] ?? $item['start']['date'] ?? '';
		if ( empty( $start_raw ) ) {
			return null;
		}

		$timezone = wp_timezone();
		$start    = new DateTimeImmutable( $start_raw, $timezone );

		$title = Vifania_Service_Calendar_Service_Types::strip_markers_from_title(
			(string) $item['summary'],
			$service_types
		);

		if ( '' === $title && ! empty( $service_type['label'] ) ) {
			$title = $service_type['label'];
		}

		return array(
			'id'               => (string) $item['id'],
			'name'             => $title,
			'service_type'     => $service_type['marker'],
			'service_label'    => $service_type['label'],
			'event_date'       => $start->format( 'Y-m-d' ),
			'event_time'       => isset( $item['start']['dateTime'] ) ? $start->format( 'H:i' ) : '',
			'location'         => (string) ( $item['location'] ?? '' ),
			'background_color' => $service_type['color'],
			'link'             => Vifania_Service_Calendar_Service_Types::get_page_link( $service_type ),
			'is_recurring'     => ! empty( $item['recurringEventId'] ) || ! empty( $item['recurrence'] ),
		);
	}
}
