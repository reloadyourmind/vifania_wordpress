<?php

/**
 * Google OAuth 2.0 flow.
 *
 * @package vifania
 */

if (! defined('ABSPATH')) {
	exit;
}

class Vifania_Google_Calendar_OAuth
{
	private const AUTH_URL          = 'https://accounts.google.com/o/oauth2/v2/auth';
	private const TOKEN_URL         = 'https://oauth2.googleapis.com/token';
	private const USERINFO_URL      = 'https://www.googleapis.com/oauth2/v2/userinfo';
	private const CALENDAR_LIST_URL = 'https://www.googleapis.com/calendar/v3/users/me/calendarList';
	private const SCOPES            = 'https://www.googleapis.com/auth/calendar.readonly https://www.googleapis.com/auth/userinfo.email';

	public static function has_credentials(): bool
	{
		$settings = Vifania_Service_Calendar_Settings::get_settings();

		return ! empty($settings['client_id']) && ! empty($settings['client_secret']);
	}

	public static function get_redirect_uri(): string
	{
		return add_query_arg(
			[
				'page'   => Vifania_Service_Calendar_Settings::PAGE_SLUG,
				'action' => 'oauth_callback',
			],
			admin_url('options-general.php')
		);
	}

	public static function get_authorization_url(): string
	{
		$settings = Vifania_Service_Calendar_Settings::get_settings();
		$state    = wp_create_nonce('vifania_gcal_oauth');

		// Diagnostic: log which scopes the deployed build requests and for which client.
		self::log_debug(
			'auth_url_built',
			[
				'client_id'      => $settings['client_id'],
				'requested_scopes' => self::SCOPES,
				'redirect_uri'   => self::get_redirect_uri(),
			]
		);

		return self::build_auth_url(
			[
				'client_id'     => $settings['client_id'],
				'redirect_uri'  => self::get_redirect_uri(),
				'response_type' => 'code',
				'scope'         => self::SCOPES,
				'access_type'   => 'offline',
				'prompt'        => 'consent',
				'state'         => $state,
			]
		);
	}

	public static function handle_callback(): void
	{
		if (! current_user_can('manage_options')) {
			wp_die(esc_html__('Недостаточно прав.', 'vifania'));
		}

		$state = isset($_GET['state']) ? sanitize_text_field(wp_unslash($_GET['state'])) : '';
		$code  = isset($_GET['code']) ? sanitize_text_field(wp_unslash($_GET['code'])) : '';
		$error = isset($_GET['error']) ? sanitize_text_field(wp_unslash($_GET['error'])) : '';

		if ($error || ! wp_verify_nonce($state, 'vifania_gcal_oauth') || empty($code)) {
			self::log_debug(
				'oauth_callback_rejected',
				[
					'google_error' => $error,
					'has_code'     => ! empty($code),
					'nonce_valid'  => wp_verify_nonce($state, 'vifania_gcal_oauth') ? 'yes' : 'no',
				]
			);
			self::redirect_notice('oauth_error');
		}

		$result = self::exchange_code($code);

		if (is_wp_error($result)) {
			Vifania_Service_Calendar_Settings::update_settings(
				[ 'last_sync_error' => $result->get_error_message() ]
			);
			self::redirect_notice('oauth_error');
		}

		// Diagnostic: Google returns the actually granted scopes in the token response.
		// If the calendar scope is missing from the grant, this is the root cause of
		// "Request had insufficient authentication scopes" (HTTP 403) errors later.
		$granted_scopes = isset($result['scope']) ? (string) $result['scope'] : '';

		if ('' !== $granted_scopes && false === strpos($granted_scopes, 'auth/calendar.readonly')) {
			self::log_debug(
				'granted_scope_missing_calendar',
				[ 'granted_scopes' => $granted_scopes ]
			);
		}

		$email = self::fetch_user_email($result['access_token']);

		Vifania_Service_Calendar_Settings::update_settings(
			[
				'access_token'    => $result['access_token'],
				'refresh_token'   => $result['refresh_token'] ?? Vifania_Service_Calendar_Settings::get_settings()['refresh_token'],
				'token_expires'   => time() + (int) ($result['expires_in'] ?? 3600),
				'connected_email' => $email,
				'last_sync_error' => '',
			]
		);

		$settings = Vifania_Service_Calendar_Settings::get_settings();
		if (empty($settings['calendar_id'])) {
			$calendars = self::list_calendars();
			if (is_array($calendars)) {
				$schedule_id = Vifania_Service_Calendar_Service_Types::find_schedule_calendar_id($calendars);
				if ('' !== $schedule_id) {
					Vifania_Service_Calendar_Settings::update_settings(
						[ 'calendar_id' => $schedule_id ]
					);
				}
			}
		}

		self::redirect_notice('oauth_success');
	}

	/**
	 * @return array<string, mixed>|WP_Error
	 */
	private static function exchange_code(string $code)
	{
		$settings = Vifania_Service_Calendar_Settings::get_settings();

		return self::parse_token_response(
			self::post_token_request(
				[
					'code'          => $code,
					'client_id'     => $settings['client_id'],
					'client_secret' => $settings['client_secret'],
					'redirect_uri'  => self::get_redirect_uri(),
					'grant_type'    => 'authorization_code',
				]
			),
			'oauth_code_exchange'
		);
	}

	/**
	 * @return string|WP_Error
	 */
	public static function get_valid_access_token()
	{
		$settings = Vifania_Service_Calendar_Settings::get_settings();

		if (empty($settings['refresh_token']) && empty($settings['access_token'])) {
			return new WP_Error('not_connected', __('Google аккаунт не подключён.', 'vifania'));
		}

		if (! empty($settings['access_token']) && (int) $settings['token_expires'] > time() + 60) {
			return $settings['access_token'];
		}

		return self::refresh_access_token();
	}

	/**
	 * @return string|WP_Error
	 */
	private static function refresh_access_token()
	{
		$settings = Vifania_Service_Calendar_Settings::get_settings();

		if (empty($settings['refresh_token'])) {
			return new WP_Error('no_refresh_token', __('Требуется повторная авторизация Google.', 'vifania'));
		}

		$result = self::parse_token_response(
			self::post_token_request(
				[
					'client_id'     => $settings['client_id'],
					'client_secret' => $settings['client_secret'],
					'refresh_token' => $settings['refresh_token'],
					'grant_type'    => 'refresh_token',
				]
			),
			'token_refresh'
		);

		if (is_wp_error($result)) {
			return $result;
		}

		Vifania_Service_Calendar_Settings::update_settings(
			[
				'access_token'  => $result['access_token'],
				'token_expires' => time() + (int) ($result['expires_in'] ?? 3600),
			]
		);

		return $result['access_token'];
	}

	/**
	 * @return array<int, array{id: string, summary: string}>|WP_Error
	 */
	public static function list_calendars()
	{
		$calendars = [];
		$page_token = '';

		do {
			$url = add_query_arg(
				[
					'maxResults' => 250,
				],
				self::CALENDAR_LIST_URL
			);

			if ('' !== $page_token) {
				$url = add_query_arg('pageToken', $page_token, $url);
			}

			$response = self::api_get($url);

			if (is_wp_error($response)) {
				return $response;
			}

			$code = wp_remote_retrieve_response_code($response);
			$body = json_decode(wp_remote_retrieve_body($response), true);

			if (200 !== $code || ! is_array($body)) {
				$error_data = [
					'http_code'   => $code,
					'body_raw'    => wp_remote_retrieve_body($response),
					'body_json'   => is_array($body) ? $body : null,
					'request_url' => $url,
				];

				self::log_debug('calendar_list_failed', $error_data);

				$error_data['log_file'] = self::get_log_file();

				return new WP_Error(
					'calendar_list_failed',
					self::format_api_error_message(
						$response,
						__('Не удалось получить список календарей Google.', 'vifania')
					),
					$error_data
				);
			}

			$items = $body['items'] ?? [];

			if (! is_array($items)) {
				$error_data = [
					'http_code'   => $code,
					'body_raw'    => wp_remote_retrieve_body($response),
					'body_json'   => is_array($body) ? $body : null,
					'request_url' => $url,
				];

				self::log_debug('calendar_list_failed_items', $error_data);

				$error_data['log_file'] = self::get_log_file();

				return new WP_Error(
					'calendar_list_failed',
					self::format_api_error_message(
						$response,
						__('Не удалось получить список календарей Google.', 'vifania')
					),
					$error_data
				);
			}

			foreach ($items as $item) {
				if (! is_array($item) || empty($item['id'])) {
					continue;
				}

				$calendars[] = [
					'id'      => (string) $item['id'],
					'summary' => (string) ($item['summary'] ?? $item['id']),
				];
			}

			$page_token = isset($body['nextPageToken']) ? (string) $body['nextPageToken'] : '';
		} while ('' !== $page_token);

		return $calendars;
	}

	/**
	 * Authenticated GET request to Google APIs with one retry after token refresh on 401.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	public static function api_get(string $url, int $timeout = 30, bool $allow_retry = true)
	{
		$token = self::get_valid_access_token();

		if (is_wp_error($token)) {
			return $token;
		}

		$response = wp_remote_get(
			$url,
			[
				'timeout' => $timeout,
				'headers' => [
					'Authorization' => 'Bearer ' . $token,
				],
			]
		);

		if (is_wp_error($response)) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code($response);

		if (401 === $code && $allow_retry) {
			$refreshed = self::refresh_access_token();

			if (! is_wp_error($refreshed)) {
				return self::api_get($url, $timeout, false);
			}

			return new WP_Error(
				'google_auth_failed',
				self::format_api_error_message(
					$response,
					$refreshed->get_error_message()
				)
			);
		}

		return $response;
	}

	/**
	 * @param array<string, mixed>|WP_Error $response
	 */
	public static function format_api_error_message($response, string $fallback): string
	{
		if (is_wp_error($response)) {
			return $response->get_error_message();
		}

		$code = (int) wp_remote_retrieve_response_code($response);
		$body = json_decode(wp_remote_retrieve_body($response), true);

		if (is_array($body) && isset($body['error']['message'])) {
			$message = (string) $body['error']['message'];

			if (isset($body['error']['status'])) {
				$message .= ' [' . (string) $body['error']['status'] . ']';
			}

			return $code > 0 ? $message . ' (HTTP ' . $code . ')' : $message;
		}

		if (is_array($body) && isset($body['error_description'])) {
			$message = (string) $body['error_description'];

			return $code > 0 ? $message . ' (HTTP ' . $code . ')' : $message;
		}

		return $code > 0 ? $fallback . ' (HTTP ' . $code . ')' : $fallback;
	}

	/**
	 * Parse the Google token endpoint response.
	 *
	 * @param array<string, mixed>|WP_Error $response
	 * @param string                        $context Diagnostic context name for the log.
	 * @return array<string, mixed>|WP_Error
	 */
	private static function parse_token_response($response, string $context = 'token_request')
	{
		if (is_wp_error($response)) {
			self::log_debug($context . '_wp_error', [ 'message' => $response->get_error_message() ]);

			return $response;
		}

		$code = wp_remote_retrieve_response_code($response);
		$body = json_decode(wp_remote_retrieve_body($response), true);

		if (200 !== $code || ! is_array($body) || empty($body['access_token'])) {
			$message = is_array($body) && isset($body['error_description'])
				? (string) $body['error_description']
				: __('Ошибка обмена OAuth-токена.', 'vifania');

			// Error bodies never contain tokens, but sanitize anyway before logging.
			self::log_debug(
				$context . '_failed',
				[
					'http_code' => $code,
					'body'      => is_array($body) ? self::sanitize_token_body($body) : wp_remote_retrieve_body($response),
				]
			);

			return new WP_Error('token_error', $message);
		}

		// Success: log the granted scope so it can be compared with the requested one.
		// Access/refresh/id tokens are stripped before logging.
		self::log_debug($context . '_success', self::sanitize_token_body($body));

		return $body;
	}

	private static function fetch_user_email(string $access_token): string
	{
		$response = wp_remote_get(
			self::USERINFO_URL,
			[
				'timeout' => 15,
				'headers' => [
					'Authorization' => 'Bearer ' . $access_token,
				],
			]
		);

		if (is_wp_error($response)) {
			return '';
		}

		$body = json_decode(wp_remote_retrieve_body($response), true);

		return is_array($body) && ! empty($body['email']) ? (string) $body['email'] : '';
	}

	/**
	 * @param array<string, scalar|null> $params
	 */
	private static function build_auth_url(array $params): string
	{
		return self::AUTH_URL . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
	}

	/**
	 * @param array<string, scalar|null> $body
	 * @return array<string, mixed>|WP_Error
	 */
	private static function post_token_request(array $body)
	{
		return wp_remote_post(
			self::TOKEN_URL,
			[
				'timeout' => 30,
				'headers' => [
					'Content-Type' => 'application/x-www-form-urlencoded',
				],
				'body'    => http_build_query($body, '', '&', PHP_QUERY_RFC3986),
			]
		);
	}

	private static function redirect_notice(string $notice): void
	{
		wp_safe_redirect(
			add_query_arg(
				[
					'page'   => Vifania_Service_Calendar_Settings::PAGE_SLUG,
					'notice' => $notice,
				],
				admin_url('options-general.php')
			)
		);
		exit;
	}

	/**
	 * Resolve the diagnostic log file path (same file the sync errors are logged to).
	 */
	private static function get_log_file(): string
	{
		return defined('WP_CONTENT_DIR') ? rtrim(WP_CONTENT_DIR, '/') . '/vifania-gcal.log' : sys_get_temp_dir() . '/vifania-gcal.log';
	}

	/**
	 * Append a JSON diagnostic entry to the log file.
	 *
	 * Never log tokens or client_secret — callers must sanitize before passing data.
	 *
	 * @param array<string, mixed> $data
	 */
	private static function log_debug(string $context, array $data): void
	{
		$entry = [
			'timestamp' => time(),
			'context'   => $context,
			'data'      => $data,
		];

		@file_put_contents(self::get_log_file(), wp_json_encode($entry) . PHP_EOL, FILE_APPEND | LOCK_EX);
	}

	/**
	 * Strip secret fields from a token response body before logging.
	 *
	 * @param array<string, mixed> $body
	 * @return array<string, mixed>
	 */
	private static function sanitize_token_body(array $body): array
	{
		unset($body['access_token'], $body['refresh_token'], $body['id_token']);

		return $body;
	}
}
