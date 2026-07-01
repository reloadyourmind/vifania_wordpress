<?php
/**
 * Plugin settings and admin page.
 *
 * @package vifania
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Vifania_Service_Calendar_Settings {

	public const OPTION_KEY   = 'vifania_gcal_settings';
	public const PAGE_SLUG    = 'vifania-service-calendar';
	public const CRON_HOOK    = 'vifania_gcal_scheduled_sync';

	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'register_menu' ) );
		add_action( 'admin_init', array( self::class, 'handle_actions' ) );
		add_action( 'admin_notices', array( self::class, 'render_notices' ) );
		add_action( self::CRON_HOOK, array( 'Vifania_Google_Calendar_Sync', 'run' ) );
		add_action( 'plugins_loaded', array( self::class, 'maybe_migrate_legacy_credentials' ), 20 );

		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time(), 'hourly', self::CRON_HOOK );
		}
	}

	public static function register_menu(): void {
		add_options_page(
			__( 'Календарь служений', 'vifania' ),
			__( 'Календарь служений', 'vifania' ),
			'manage_options',
			self::PAGE_SLUG,
			array( self::class, 'render_page' )
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function default_settings(): array {
		return array(
			'client_id'       => '',
			'client_secret'   => '',
			'access_token'    => '',
			'refresh_token'   => '',
			'token_expires'   => 0,
			'calendar_id'     => '',
			'connected_email' => '',
			'event_marker'    => '[vifania]',
			'filter_type'     => Vifania_Google_Calendar_Sync::FILTER_MARKER,
			'filter_color_id' => '',
			'last_sync'       => 0,
			'last_sync_error' => '',
		);
	}

	/**
	 * Read encrypted option from the database.
	 *
	 * @return array<string, mixed>
	 */
	private static function get_stored_settings(): array {
		$stored = get_option( self::OPTION_KEY, array() );

		if ( ! is_array( $stored ) ) {
			return self::default_settings();
		}

		return array_merge( self::default_settings(), $stored );
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function get_settings(): array {
		return Vifania_Google_Calendar_Encryption::decrypt_settings( self::get_stored_settings() );
	}

	/**
	 * @param array<string, mixed> $data
	 */
	public static function update_settings( array $data ): void {
		$merged = array_merge( self::get_settings(), $data );

		update_option(
			self::OPTION_KEY,
			Vifania_Google_Calendar_Encryption::encrypt_settings( $merged ),
			false
		);
	}

	public static function has_client_secret(): bool {
		$settings = self::get_settings();

		return ! empty( $settings['client_secret'] );
	}

	public static function is_connected(): bool {
		$settings = self::get_settings();

		return ! empty( $settings['refresh_token'] );
	}

	/**
	 * Import wp-config constants or re-encrypt legacy plain-text values.
	 */
	public static function maybe_migrate_legacy_credentials(): void {
		$stored    = self::get_stored_settings();
		$decrypted = Vifania_Google_Calendar_Encryption::decrypt_settings( $stored );
		$updated   = false;

		if (
			defined( 'VIFANIA_GCAL_CLIENT_ID' )
			&& defined( 'VIFANIA_GCAL_CLIENT_SECRET' )
			&& ( empty( $decrypted['client_id'] ) || empty( $decrypted['client_secret'] ) )
		) {
			$decrypted['client_id']     = (string) VIFANIA_GCAL_CLIENT_ID;
			$decrypted['client_secret'] = (string) VIFANIA_GCAL_CLIENT_SECRET;
			$updated                    = true;
		}

		foreach ( Vifania_Google_Calendar_Encryption::SENSITIVE_KEYS as $key ) {
			if ( ! isset( $stored[ $key ] ) || ! is_string( $stored[ $key ] ) || '' === $stored[ $key ] ) {
				continue;
			}

			if ( ! Vifania_Google_Calendar_Encryption::is_encrypted( $stored[ $key ] ) ) {
				$updated = true;
			}
		}

		if ( ! $updated ) {
			return;
		}

		update_option(
			self::OPTION_KEY,
			Vifania_Google_Calendar_Encryption::encrypt_settings( $decrypted ),
			false
		);
	}

	public static function handle_actions(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';

		if ( self::PAGE_SLUG !== $page ) {
			return;
		}

		$action = isset( $_GET['action'] ) ? sanitize_text_field( wp_unslash( $_GET['action'] ) ) : '';

		if ( 'oauth_callback' === $action ) {
			Vifania_Google_Calendar_OAuth::handle_callback();
			return;
		}

		if ( ! isset( $_POST['vifania_gcal_nonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['vifania_gcal_nonce'] ) ), 'vifania_gcal_settings' ) ) {
			wp_die( esc_html__( 'Неверный nonce.', 'vifania' ) );
		}

		if ( isset( $_POST['save_credentials'] ) ) {
			self::save_credentials();
		}

		if ( isset( $_POST['save_calendar'] ) ) {
			self::save_calendar();
		}

		if ( isset( $_POST['save_filter'] ) ) {
			self::save_filter();
		}

		if ( isset( $_POST['sync_now'] ) ) {
			self::sync_now();
		}

		if ( isset( $_POST['disconnect'] ) ) {
			self::disconnect();
		}
	}

	private static function save_credentials(): void {
		$client_id = isset( $_POST['client_id'] ) ? sanitize_text_field( wp_unslash( $_POST['client_id'] ) ) : '';
		$client_secret_input = isset( $_POST['client_secret'] )
			? sanitize_text_field( wp_unslash( $_POST['client_secret'] ) )
			: '';

		$payload = array(
			'client_id' => $client_id,
		);

		if ( '' !== $client_secret_input ) {
			$payload['client_secret'] = $client_secret_input;
		}

		self::update_settings( $payload );
		self::redirect_with_notice( 'credentials_saved' );
	}

	private static function save_calendar(): void {
		$calendar_id = isset( $_POST['calendar_id'] ) ? sanitize_text_field( wp_unslash( $_POST['calendar_id'] ) ) : '';

		self::update_settings( array( 'calendar_id' => $calendar_id ) );
		Vifania_Google_Calendar_Sync::clear_cache();
		self::redirect_with_notice( 'calendar_saved' );
	}

	private static function save_filter(): void {
		$event_marker = isset( $_POST['event_marker'] )
			? sanitize_text_field( wp_unslash( $_POST['event_marker'] ) )
			: '';

		$filter_type = isset( $_POST['filter_type'] )
			? sanitize_text_field( wp_unslash( $_POST['filter_type'] ) )
			: Vifania_Google_Calendar_Sync::FILTER_MARKER;

		$allowed_types = array(
			Vifania_Google_Calendar_Sync::FILTER_MARKER,
			Vifania_Google_Calendar_Sync::FILTER_COLOR,
			Vifania_Google_Calendar_Sync::FILTER_MARKER_OR_COLOR,
		);

		if ( ! in_array( $filter_type, $allowed_types, true ) ) {
			$filter_type = Vifania_Google_Calendar_Sync::FILTER_MARKER;
		}

		$filter_color_id = isset( $_POST['filter_color_id'] )
			? sanitize_text_field( wp_unslash( $_POST['filter_color_id'] ) )
			: '';

		self::update_settings(
			array(
				'event_marker'    => $event_marker,
				'filter_type'     => $filter_type,
				'filter_color_id' => $filter_color_id,
			)
		);

		Vifania_Google_Calendar_Sync::clear_cache();
		self::redirect_with_notice( 'filter_saved' );
	}

	private static function sync_now(): void {
		$result = Vifania_Google_Calendar_Sync::run();

		if ( is_wp_error( $result ) ) {
			self::update_settings( array( 'last_sync_error' => $result->get_error_message() ) );
			self::redirect_with_notice( 'sync_error' );
		}

		self::update_settings(
			array(
				'last_sync'       => time(),
				'last_sync_error' => '',
			)
		);

		self::redirect_with_notice( 'sync_success' );
	}

	private static function disconnect(): void {
		Vifania_Google_Calendar_Sync::clear_cache();

		self::update_settings(
			array(
				'access_token'    => '',
				'refresh_token'   => '',
				'token_expires'   => 0,
				'calendar_id'     => '',
				'connected_email' => '',
				'last_sync_error' => '',
			)
		);

		self::redirect_with_notice( 'disconnected' );
	}

	private static function redirect_with_notice( string $notice ): void {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => self::PAGE_SLUG,
					'notice' => $notice,
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	public static function render_notices(): void {
		if ( ! isset( $_GET['page'] ) || self::PAGE_SLUG !== $_GET['page'] ) {
			return;
		}

		if ( ! isset( $_GET['notice'] ) ) {
			return;
		}

		$notice = sanitize_text_field( wp_unslash( $_GET['notice'] ) );

		$messages = array(
			'credentials_saved' => array( 'success', __( 'Учётные данные Google сохранены в зашифрованном виде.', 'vifania' ) ),
			'calendar_saved'    => array( 'success', __( 'Календарь выбран.', 'vifania' ) ),
			'filter_saved'      => array( 'success', __( 'Настройки фильтрации сохранены.', 'vifania' ) ),
			'sync_success'      => array( 'success', __( 'Синхронизация с Google Calendar выполнена.', 'vifania' ) ),
			'sync_error'        => array( 'error', __( 'Ошибка синхронизации. Подробности на странице настроек.', 'vifania' ) ),
			'disconnected'      => array( 'success', __( 'Google аккаунт отключён.', 'vifania' ) ),
			'oauth_success'     => array( 'success', __( 'Google аккаунт успешно подключён.', 'vifania' ) ),
			'oauth_error'       => array( 'error', __( 'Не удалось подключить Google аккаунт.', 'vifania' ) ),
		);

		if ( ! isset( $messages[ $notice ] ) ) {
			return;
		}

		list( $type, $message ) = $messages[ $notice ];

		printf(
			'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr( $type ),
			esc_html( $message )
		);
	}

	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings        = self::get_settings();
		$is_connected    = self::is_connected();
		$calendars       = $is_connected ? Vifania_Google_Calendar_OAuth::list_calendars() : array();
		$redirect_uri    = Vifania_Google_Calendar_OAuth::get_redirect_uri();
		$credentials_set = Vifania_Google_Calendar_OAuth::has_credentials();
		$has_secret      = self::has_client_secret();

		include __DIR__ . '/admin-settings-page.php';
	}
}
