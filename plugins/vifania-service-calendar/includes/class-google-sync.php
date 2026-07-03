<?php

/**
 * Google Calendar sync — cache only, no WordPress CPT.
 *
 * @package vifania
 */

if (! defined('ABSPATH')) {
	exit;
}

class Vifania_Google_Calendar_Sync
{
	public const CACHE_KEY = 'vifania_gcal_events_cache';
	public const SYNC_DAYS = 90;

	/**
	 * @return true|WP_Error
	 */
	public static function run()
	{
		$settings = Vifania_Service_Calendar_Settings::get_settings();

		if (empty($settings['calendar_id'])) {
			return new WP_Error('no_calendar', __('Выберите календарь «Расписание служений».', 'vifania'));
		}

		$service_types = Vifania_Service_Calendar_Service_Types::sanitize_types(
			$settings['service_types'] ?? []
		);

		if (empty($service_types)) {
			return new WP_Error(
				'no_service_types',
				__('Настройте хотя бы один тип служения с маркером.', 'vifania')
			);
		}

		$events = self::fetch_google_events($settings['calendar_id'], $service_types);

		if (is_wp_error($events)) {
			return $events;
		}

		update_option(
			self::CACHE_KEY,
			[
				'updated_at' => time(),
				'events'     => $events,
			],
			false
		);

		Vifania_Service_Calendar_Settings::update_settings(
			[
				'last_sync'       => time(),
				'last_sync_error' => '',
			]
		);

		return true;
	}

	public static function clear_cache(): void
	{
		delete_option(self::CACHE_KEY);
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_events(): array
	{
		$cache = get_option(self::CACHE_KEY, []);

		if (is_array($cache) && ! empty($cache['events']) && is_array($cache['events'])) {
			return $cache['events'];
		}

		if (Vifania_Service_Calendar_Settings::is_connected()) {
			$result = self::run();

			if (! is_wp_error($result)) {
				$cache = get_option(self::CACHE_KEY, []);

				if (is_array($cache) && ! empty($cache['events']) && is_array($cache['events'])) {
					return $cache['events'];
				}
			}
		}

		return [];
	}

	/**
	 * @param array<int, array{marker: string, color: string, page_id: int, label: string}> $service_types
	 * @return array<int, array<string, mixed>>|WP_Error
	 */
	private static function fetch_google_events(string $calendar_id, array $service_types)
	{
		$timezone = wp_timezone();
		$start    = new DateTimeImmutable('now', $timezone);
		$end      = $start->modify('+' . self::SYNC_DAYS . ' days');

		$query_args = [
			'timeMin'      => $start->format(DateTimeInterface::ATOM),
			'timeMax'      => $end->format(DateTimeInterface::ATOM),
			'singleEvents' => 'true',
			'orderBy'      => 'startTime',
			'maxResults'   => 250,
		];

		// WordPress may return a numeric timezone offset like "+03:00" via wp_timezone_string().
		// Google Calendar API expects an IANA timezone name (e.g. "Europe/Minsk"); sending an
		// offset causes a 400 Bad Request. Try to resolve offset to an IANA name as a best-effort
		// fallback. Only include timeZone if it's a proper name or we successfully resolved one.
		$tz_string = wp_timezone_string();
		$resolved_tz = null;

		if (preg_match('/^[+-]\d{2}:?\d{2}$/', $tz_string)) {
			// convert "+03:00" -> seconds
			$sign = $tz_string[0] === '-' ? -1 : 1;
			$parts = preg_split('/[:]/', substr($tz_string, 1));
			$hours = isset($parts[0]) ? (int) $parts[0] : 0;
			$minutes = isset($parts[1]) ? (int) $parts[1] : 0;
			$offsetSeconds = $sign * ($hours * 3600 + $minutes * 60);

			// Try to find a timezone name from offset. Try both DST flags.
			$tz = timezone_name_from_abbr('', $offsetSeconds, 0);
			if (false === $tz) {
				$tz = timezone_name_from_abbr('', $offsetSeconds, 1);
			}

			if (false !== $tz) {
				$resolved_tz = $tz;
			}
		} else {
			$resolved_tz = $tz_string;
		}

		if (! empty($resolved_tz)) {
			$query_args['timeZone'] = $resolved_tz;
		}

		$url = add_query_arg(
			$query_args,
			'https://www.googleapis.com/calendar/v3/calendars/' . rawurlencode($calendar_id) . '/events'
		);

		$response = Vifania_Google_Calendar_OAuth::api_get($url, 45);

		if (is_wp_error($response)) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code($response);
		$body = json_decode(wp_remote_retrieve_body($response), true);

		if (200 !== $code || ! is_array($body) || ! isset($body['items'])) {
			$error_data = [
				'http_code'   => $code,
				'body_raw'    => wp_remote_retrieve_body($response),
				'body_json'   => is_array($body) ? $body : null,
				'request_url' => $url,
				'time_zone_sent' => $query_args['timeZone'] ?? null,
			];

			// Log full response to file for easier inspection (do not rely solely on options storage)
			$log_entry = [
				'timestamp' => time(),
				'context'   => 'events_fetch_failed',
				'data'      => $error_data,
			];

			$log_file = defined('WP_CONTENT_DIR') ? rtrim(WP_CONTENT_DIR, '/') . '/vifania-gcal.log' : sys_get_temp_dir() . '/vifania-gcal.log';
			@file_put_contents($log_file, wp_json_encode($log_entry) . PHP_EOL, FILE_APPEND | LOCK_EX);

			$error_data['log_file'] = $log_file;

			return new WP_Error(
				'events_fetch_failed',
				Vifania_Google_Calendar_OAuth::format_api_error_message(
					$response,
					__('Не удалось загрузить события из Google Calendar.', 'vifania')
				),
				$error_data
			);
		}

		$normalized = [];

		foreach ($body['items'] as $item) {
			if (! is_array($item)) {
				continue;
			}

			$parsed = self::normalize_google_event($item, $service_types);

			if (null !== $parsed) {
				$normalized[] = $parsed;
			}
		}

		return $normalized;
	}

	/**
	 * @param array<string, mixed>                                                          $item
	 * @param array<int, array{marker: string, color: string, page_id: int, label: string}> $service_types
	 * @return array<string, mixed>|null
	 */
	private static function normalize_google_event(array $item, array $service_types)
	{
		if (empty($item['id']) || empty($item['summary'])) {
			return null;
		}

		$service_type = Vifania_Service_Calendar_Service_Types::match_event($item, $service_types);

		if (null === $service_type) {
			return null;
		}

		$start_raw = $item['start']['dateTime'] ?? $item['start']['date'] ?? '';
		if (empty($start_raw)) {
			return null;
		}

		$timezone = wp_timezone();
		$start    = new DateTimeImmutable($start_raw, $timezone);

		$title = Vifania_Service_Calendar_Service_Types::strip_markers_from_title(
			(string) $item['summary'],
			$service_types
		);

		if ('' === $title && ! empty($service_type['label'])) {
			$title = $service_type['label'];
		}

		return [
			'id'               => (string) $item['id'],
			'name'             => $title,
			'service_type'     => $service_type['marker'],
			'service_label'    => $service_type['label'],
			'event_date'       => $start->format('Y-m-d'),
			'event_time'       => isset($item['start']['dateTime']) ? $start->format('H:i') : '',
			'location'         => (string) ($item['location'] ?? ''),
			'background_color' => $service_type['color'],
			'link'             => Vifania_Service_Calendar_Service_Types::get_page_link($service_type),
			'is_recurring'     => ! empty($item['recurringEventId']) || ! empty($item['recurrence']),
		];
	}
}
