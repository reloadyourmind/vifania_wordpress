<?php

/**
 * Service type definitions (marker → color + page).
 *
 * @package vifania
 */

if (! defined('ABSPATH')) {
	exit;
}

class Vifania_Service_Calendar_Service_Types
{
	public const CALENDAR_NAME = 'Расписание служений';

	/**
	 * @return array<int, array{marker: string, color: string, page_id: int, label: string}>
	 */
	public static function default_types(): array
	{
		return [
			[
				'marker'  => '[утро]',
				'label'   => __('Утреннее служение', 'vifania'),
				'color'   => '#008DD2',
				'page_id' => 0,
			],
			[
				'marker'  => '[вечер]',
				'label'   => __('Вечернее служение', 'vifania'),
				'color'   => '#5856D6',
				'page_id' => 0,
			],
			[
				'marker'  => '[молодежь]',
				'label'   => __('Молодёжное служение', 'vifania'),
				'color'   => '#34C759',
				'page_id' => 0,
			],
		];
	}

	/**
	 * @param array<int, array<string, mixed>>|mixed $types
	 * @return array<int, array{marker: string, color: string, page_id: int, label: string}>
	 */
	public static function sanitize_types($types): array
	{
		if (! is_array($types)) {
			return self::default_types();
		}

		$sanitized = [];

		foreach ($types as $type) {
			if (! is_array($type)) {
				continue;
			}

			$marker = isset($type['marker']) ? sanitize_text_field((string) $type['marker']) : '';

			if ('' === $marker) {
				continue;
			}

			$color = isset($type['color']) ? sanitize_hex_color((string) $type['color']) : '';
			$label = isset($type['label']) ? sanitize_text_field((string) $type['label']) : '';

			$sanitized[] = [
				'marker'  => $marker,
				'label'   => $label,
				'color'   => $color ? $color : '#E2E9EE',
				'page_id' => isset($type['page_id']) ? absint($type['page_id']) : 0,
			];
		}

		return $sanitized;
	}

	/**
	 * @param array<string, mixed>                                                          $item Google Calendar event.
	 * @param array<int, array{marker: string, color: string, page_id: int, label: string}> $service_types
	 * @return array{marker: string, color: string, page_id: int, label: string}|null
	 */
	public static function match_event(array $item, array $service_types): ?array
	{
		$haystack = strtolower(
			(string) ($item['summary'] ?? '') . "\n" . (string) ($item['description'] ?? '')
		);

		foreach ($service_types as $type) {
			if (str_contains($haystack, strtolower($type['marker']))) {
				return $type;
			}
		}

		return null;
	}

	/**
	 * @param string                                                                        $title
	 * @param array<int, array{marker: string, color: string, page_id: int, label: string}> $service_types
	 */
	public static function strip_markers_from_title(string $title, array $service_types): string
	{
		$result = $title;

		foreach ($service_types as $type) {
			$pattern = '/\s*' . preg_quote($type['marker'], '/') . '\s*/iu';
			$result  = (string) preg_replace($pattern, ' ', $result);
		}

		return trim(preg_replace('/\s{2,}/', ' ', $result));
	}

	/**
	 * @param array{marker: string, color: string, page_id: int, label: string} $service_type
	 */
	public static function get_page_link(array $service_type): string
	{
		if (empty($service_type['page_id'])) {
			return '';
		}

		$permalink = get_permalink((int) $service_type['page_id']);

		return is_string($permalink) ? $permalink : '';
	}

	/**
	 * @param array<int, array{id: string, summary: string}> $calendars
	 */
	public static function find_schedule_calendar_id(array $calendars): string
	{
		foreach ($calendars as $calendar) {
			if (self::CALENDAR_NAME === ($calendar['summary'] ?? '')) {
				return (string) $calendar['id'];
			}
		}

		foreach ($calendars as $calendar) {
			if (str_contains((string) ($calendar['summary'] ?? ''), self::CALENDAR_NAME)) {
				return (string) $calendar['id'];
			}
		}

		return '';
	}
}
