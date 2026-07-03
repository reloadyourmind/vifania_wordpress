<?php

/**
 * Plugin settings and admin page.
 *
 * @package vifania
 */

if (! defined('ABSPATH')) {
	exit;
}

class Vifania_Service_Calendar_Settings
{
	public const OPTION_KEY = 'vifania_gcal_settings';
	public const PAGE_SLUG  = 'vifania-service-calendar';
	public const CRON_HOOK  = 'vifania_gcal_scheduled_sync';

	public static function init(): void
	{
		add_action('admin_menu', [ self::class, 'register_menu' ]);
		add_action('admin_init', [ self::class, 'handle_actions' ]);
		add_action('admin_notices', [ self::class, 'render_notices' ]);
		add_action(self::CRON_HOOK, [ 'Vifania_Google_Calendar_Sync', 'run' ]);
		add_action('plugins_loaded', [ self::class, 'maybe_migrate_legacy_credentials' ], 20);

		if (! wp_next_scheduled(self::CRON_HOOK)) {
			wp_schedule_event(time(), 'hourly', self::CRON_HOOK);
		}
	}

	public static function register_menu(): void
	{
		add_options_page(
			__('Календарь служений', 'vifania'),
			__('Календарь служений', 'vifania'),
			'manage_options',
			self::PAGE_SLUG,
			[ self::class, 'render_page' ]
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function default_settings(): array
	{
		return [
			'client_id'       => '',
			'client_secret'   => '',
			'access_token'    => '',
			'refresh_token'   => '',
			'token_expires'   => 0,
			'calendar_id'     => '',
			'connected_email' => '',
			'service_types'   => Vifania_Service_Calendar_Service_Types::default_types(),
			'last_sync'       => 0,
			'last_sync_error' => '',
		];
	}

	/**
	 * Read encrypted option from the database.
	 *
	 * @return array<string, mixed>
	 */
	private static function get_stored_settings(): array
	{
		$stored = get_option(self::OPTION_KEY, []);

		if (! is_array($stored)) {
			return self::default_settings();
		}

		return array_merge(self::default_settings(), $stored);
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function get_settings(): array
	{
		return Vifania_Google_Calendar_Encryption::decrypt_settings(self::get_stored_settings());
	}

	/**
	 * @param array<string, mixed> $data
	 */
	public static function update_settings(array $data): void
	{
		$merged = array_merge(self::get_settings(), $data);

		update_option(
			self::OPTION_KEY,
			Vifania_Google_Calendar_Encryption::encrypt_settings($merged),
			false
		);
	}

	public static function has_client_secret(): bool
	{
		$settings = self::get_settings();

		return ! empty($settings['client_secret']);
	}

	public static function is_connected(): bool
	{
		$settings = self::get_settings();

		return ! empty($settings['refresh_token']);
	}

	/**
	 * Import wp-config constants or re-encrypt legacy plain-text values.
	 */
	public static function maybe_migrate_legacy_credentials(): void
	{
		$stored    = self::get_stored_settings();
		$decrypted = Vifania_Google_Calendar_Encryption::decrypt_settings($stored);
		$updated   = false;

		if (
			defined('VIFANIA_GCAL_CLIENT_ID')
			&& defined('VIFANIA_GCAL_CLIENT_SECRET')
			&& (empty($decrypted['client_id']) || empty($decrypted['client_secret']))
		) {
			$decrypted['client_id']     = (string) VIFANIA_GCAL_CLIENT_ID;
			$decrypted['client_secret'] = (string) VIFANIA_GCAL_CLIENT_SECRET;
			$updated                    = true;
		}

		foreach (Vifania_Google_Calendar_Encryption::SENSITIVE_KEYS as $key) {
			if (! isset($stored[ $key ]) || ! is_string($stored[ $key ]) || '' === $stored[ $key ]) {
				continue;
			}

			if (! Vifania_Google_Calendar_Encryption::is_encrypted($stored[ $key ])) {
				$updated = true;
			}
		}

		if (! $updated) {
			return;
		}

		update_option(
			self::OPTION_KEY,
			Vifania_Google_Calendar_Encryption::encrypt_settings($decrypted),
			false
		);
	}

	public static function handle_actions(): void
	{
		if (! current_user_can('manage_options')) {
			return;
		}

		$page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : '';

		if (self::PAGE_SLUG !== $page) {
			return;
		}

		$action = isset($_GET['action']) ? sanitize_text_field(wp_unslash($_GET['action'])) : '';

		if ('oauth_callback' === $action) {
			Vifania_Google_Calendar_OAuth::handle_callback();

			return;
		}

		if (! isset($_POST['vifania_gcal_nonce'])) {
			return;
		}

		if (! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['vifania_gcal_nonce'])), 'vifania_gcal_settings')) {
			wp_die(esc_html__('Неверный nonce.', 'vifania'));
		}

		if (isset($_POST['save_credentials'])) {
			self::save_credentials();
		}

		if (isset($_POST['save_calendar'])) {
			self::save_calendar();
		}

		if (isset($_POST['save_service_types'])) {
			self::save_service_types();
		}

		if (isset($_POST['sync_now'])) {
			self::sync_now();
		}

		if (isset($_POST['disconnect'])) {
			self::disconnect();
		}
	}

	private static function save_credentials(): void
	{
		$client_id           = isset($_POST['client_id']) ? sanitize_text_field(wp_unslash($_POST['client_id'])) : '';
		$client_secret_input = isset($_POST['client_secret'])
			? sanitize_text_field(wp_unslash($_POST['client_secret']))
			: '';

		$payload = [
			'client_id' => $client_id,
		];

		if ('' !== $client_secret_input) {
			$payload['client_secret'] = $client_secret_input;
		}

		self::update_settings($payload);
		self::redirect_with_notice('credentials_saved');
	}

	private static function save_calendar(): void
	{
		$calendar_id = isset($_POST['calendar_id']) ? sanitize_text_field(wp_unslash($_POST['calendar_id'])) : '';

		self::update_settings([ 'calendar_id' => $calendar_id ]);
		Vifania_Google_Calendar_Sync::clear_cache();
		self::redirect_with_notice('calendar_saved');
	}

	private static function save_service_types(): void
	{
		$raw_types = isset($_POST['service_types']) && is_array($_POST['service_types'])
			? wp_unslash($_POST['service_types'])
			: [];

		self::update_settings(
			[
				'service_types' => Vifania_Service_Calendar_Service_Types::sanitize_types($raw_types),
			]
		);

		Vifania_Google_Calendar_Sync::clear_cache();
		self::redirect_with_notice('service_types_saved');
	}

	private static function sync_now(): void
	{
		$result = Vifania_Google_Calendar_Sync::run();

		if (is_wp_error($result)) {
			// Save human-readable message and additional diagnostics (code + data)
			$error_message = $result->get_error_message();
			$error_code = (string) $result->get_error_code();
			$error_data = $result->get_error_data();

			// Convert data to string for storage
			$error_data_serialized = '';
			if (is_array($error_data) || is_object($error_data)) {
				$error_data_serialized = wp_json_encode($error_data);
			} elseif (is_scalar($error_data)) {
				$error_data_serialized = (string) $error_data;
			}

			self::update_settings(
				[ 
					'last_sync_error' => $error_message,
					'last_sync_error_code' => $error_code,
					'last_sync_error_data' => $error_data_serialized,
				]
			);

			self::redirect_with_notice('sync_error');
		}

		self::update_settings(
			[
				'last_sync'       => time(),
				'last_sync_error' => '',
				'last_sync_error_code' => '',
				'last_sync_error_data' => '',
			]
		);

		self::redirect_with_notice('sync_success');
	}

	private static function disconnect(): void
	{
		Vifania_Google_Calendar_Sync::clear_cache();

		self::update_settings(
			[
				'access_token'    => '',
				'refresh_token'   => '',
				'token_expires'   => 0,
				'calendar_id'     => '',
				'connected_email' => '',
				'last_sync_error' => '',
			]
		);

		self::redirect_with_notice('disconnected');
	}

	private static function redirect_with_notice(string $notice): void
	{
		wp_safe_redirect(
			add_query_arg(
				[
					'page'   => self::PAGE_SLUG,
					'notice' => $notice,
				],
				admin_url('options-general.php')
			)
		);
		exit;
	}

	public static function render_notices(): void
	{
		if (! isset($_GET['page']) || self::PAGE_SLUG !== $_GET['page']) {
			return;
		}

		if (! isset($_GET['notice'])) {
			return;
		}

		$notice = sanitize_text_field(wp_unslash($_GET['notice']));

        $messages = [
			'credentials_saved'   => [ 'success', __('Учётные данные Google сохранены в зашифрованном виде.', 'vifania') ],
			'calendar_saved'      => [ 'success', __('Календарь выбран.', 'vifania') ],
			'service_types_saved' => [ 'success', __('Типы служений сохранены.', 'vifania') ],
			'sync_success'        => [ 'success', __('Синхронизация с Google Calendar выполнена.', 'vifania') ],
			'sync_error'          => [ 'error', __('Ошибка синхронизации. Подробности на странице настроек.', 'vifania') ],
			'disconnected'        => [ 'success', __('Google аккаунт отключён.', 'vifania') ],
			'oauth_success'       => [ 'success', __('Google аккаунт успешно подключён.', 'vifania') ],
			'oauth_error'         => [ 'error', __('Не удалось подключить Google аккаунт.', 'vifania') ],
		];

		if (! isset($messages[ $notice ])) {
			return;
		}

		list($type, $message) = $messages[ $notice ];

		if ('oauth_error' === $notice) {
			$settings = self::get_settings();
			if (! empty($settings['last_sync_error'])) {
				$message .= ' ' . $settings['last_sync_error'];
			}
		}

		if ('sync_error' === $notice) {
			$settings = self::get_settings();
			if (! empty($settings['last_sync_error'])) {
				$message .= ' ' . $settings['last_sync_error'];
			}
			if (! empty($settings['last_sync_error_code'])) {
				$message .= ' (code: ' . esc_html($settings['last_sync_error_code']) . ')';
			}
		}

		printf(
			'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr($type),
			esc_html($message)
		);
	}

	public static function render_page(): void
	{
		if (! current_user_can('manage_options')) {
			return;
		}

		$settings             = self::get_settings();
		$is_connected         = self::is_connected();
		$calendars            = $is_connected ? Vifania_Google_Calendar_OAuth::list_calendars() : [];
		$redirect_uri         = Vifania_Google_Calendar_OAuth::get_redirect_uri();
		$credentials_set      = Vifania_Google_Calendar_OAuth::has_credentials();
		$has_secret           = self::has_client_secret();
		$service_types        = Vifania_Service_Calendar_Service_Types::sanitize_types(
			$settings['service_types'] ?? []
		);
		$schedule_calendar_id = is_array($calendars)
			? Vifania_Service_Calendar_Service_Types::find_schedule_calendar_id($calendars)
			: '';

		include __DIR__ . '/admin-settings-page.php';
	}
}
