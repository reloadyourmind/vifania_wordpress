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

	public const FILTER_MARKER          = 'marker';
	public const FILTER_COLOR           = 'color';
	public const FILTER_MARKER_OR_COLOR = 'marker_or_color';

	public const COLOR_MAP = array(
		'1'  => '#7986CB',
		'2'  => '#33B679',
		'3'  => '#8E24AA',
		'4'  => '#E67C73',
		'5'  => '#F6BF26',
		'6'  => '#F4511E',
		'7'  => '#039BE5',
		'8'  => '#616161',
		'9'  => '#3F51B5',
		'10' => '#0B8043',
		'11' => '#D50000',
	);

	public const COLOR_LABELS = array(
		'1'  => 'Lavender',
		'2'  => 'Sage',
		'3'  => 'Grape',
		'4'  => 'Flamingo',
		'5'  => 'Banana',
		'6'  => 'Tangerine',
		'7'  => 'Peacock',
		'8'  => 'Graphite',
		'9'  => 'Blueberry',
		'10' => 'Basil',
		'11' => 'Tomato',
	);

	/**
	 * @return true|WP_Error
	 */
	public static function run() {
		$settings = Vifania_Service_Calendar_Settings::get_settings();

		if ( empty( $settings['calendar_id'] ) ) {
			return new WP_Error( 'no_calendar', __( 'Выберите Google Calendar для синхронизации.', 'vifania' ) );
		}

		$token = Vifania_Google_Calendar_OAuth::get_valid_access_token();

		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$events = self::fetch_google_events( $token, $settings['calendar_id'], $settings );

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
	 * @param array<string, mixed> $settings
	 * @return array<int, array<string, mixed>>|WP_Error
	 */
	private static function fetch_google_events( string $token, string $calendar_id, array $settings ) {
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
			if ( ! self::matches_filter( $item, $settings ) ) {
				continue;
			}

			$parsed = self::normalize_google_event( $item, $settings );

			if ( null !== $parsed ) {
				$normalized[] = $parsed;
			}
		}

		return $normalized;
	}

	/**
	 * @param array<string, mixed> $item
	 * @param array<string, mixed> $settings
	 */
	public static function matches_filter( array $item, array $settings ): bool {
		$filter_type     = $settings['filter_type'] ?? self::FILTER_MARKER;
		$marker          = (string) ( $settings['event_marker'] ?? '' );
		$filter_color_id = (string) ( $settings['filter_color_id'] ?? '' );

		$matches_marker = self::matches_marker( $item, $marker );
		$matches_color  = self::matches_color( $item, $filter_color_id );

		switch ( $filter_type ) {
			case self::FILTER_COLOR:
				return $matches_color;

			case self::FILTER_MARKER_OR_COLOR:
				return $matches_marker || $matches_color;

			case self::FILTER_MARKER:
			default:
				return $matches_marker;
		}
	}

	/**
	 * @param array<string, mixed> $item
	 */
	private static function matches_marker( array $item, string $marker ): bool {
		if ( '' === $marker ) {
			return true;
		}

		$haystack = strtolower(
			(string) ( $item['summary'] ?? '' ) . "\n" . (string) ( $item['description'] ?? '' )
		);

		return str_contains( $haystack, strtolower( $marker ) );
	}

	/**
	 * @param array<string, mixed> $item
	 */
	private static function matches_color( array $item, string $filter_color_id ): bool {
		if ( '' === $filter_color_id ) {
			return false;
		}

		return isset( $item['colorId'] ) && (string) $item['colorId'] === $filter_color_id;
	}

	/**
	 * @param array<string, mixed> $item
	 * @param array<string, mixed> $settings
	 * @return array<string, mixed>|null
	 */
	private static function normalize_google_event( array $item, array $settings ) {
		if ( empty( $item['id'] ) || empty( $item['summary'] ) ) {
			return null;
		}

		$start_raw = $item['start']['dateTime'] ?? $item['start']['date'] ?? '';
		if ( empty( $start_raw ) ) {
			return null;
		}

		$timezone = wp_timezone();
		$start    = new DateTimeImmutable( $start_raw, $timezone );

		$color_id = isset( $item['colorId'] ) ? (string) $item['colorId'] : '';
		$color    = self::COLOR_MAP[ $color_id ] ?? '#E2E9EE';

		$title = self::strip_marker_from_title( (string) $item['summary'], (string) ( $settings['event_marker'] ?? '' ) );

		return array(
			'id'               => (string) $item['id'],
			'name'             => $title,
			'event_date'       => $start->format( 'Y-m-d' ),
			'event_time'       => isset( $item['start']['dateTime'] ) ? $start->format( 'H:i' ) : '',
			'location'         => (string) ( $item['location'] ?? '' ),
			'background_color' => $color,
			'link'             => (string) ( $item['htmlLink'] ?? '' ),
			'is_recurring'     => ! empty( $item['recurringEventId'] ) || ! empty( $item['recurrence'] ),
		);
	}

	public static function strip_marker_from_title( string $title, string $marker ): string {
		if ( '' === $marker ) {
			return trim( $title );
		}

		$pattern = '/\s*' . preg_quote( $marker, '/' ) . '\s*/iu';

		return trim( (string) preg_replace( $pattern, ' ', $title ) );
	}
}
