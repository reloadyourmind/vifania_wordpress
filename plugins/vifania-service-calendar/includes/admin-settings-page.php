<?php
/**
 * Admin settings page template.
 *
 * @package vifania
 *
 * @var array<string, mixed> $settings
 * @var bool                 $is_connected
 * @var array<int, array{id: string, summary: string}>|WP_Error $calendars
 * @var string               $redirect_uri
 * @var bool                 $credentials_set
 * @var bool                 $has_secret
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$filter_types = array(
	Vifania_Google_Calendar_Sync::FILTER_MARKER          => __( 'Только по маркеру в названии или описании', 'vifania' ),
	Vifania_Google_Calendar_Sync::FILTER_COLOR           => __( 'Только по цвету события в Google Calendar', 'vifania' ),
	Vifania_Google_Calendar_Sync::FILTER_MARKER_OR_COLOR => __( 'По маркеру или по цвету', 'vifania' ),
);
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Календарь служений — Google Calendar', 'vifania' ); ?></h1>

	<p class="description">
		<?php esc_html_e( 'Календарь служений полностью работает через Google Calendar. Записи WordPress и другие модули не используются.', 'vifania' ); ?>
	</p>

	<h2><?php esc_html_e( '1. Учётные данные Google Cloud', 'vifania' ); ?></h2>
	<p>
		<?php
		printf(
			/* translators: %s: Google Cloud Console URL */
			esc_html__( 'Создайте OAuth 2.0 Client ID в %s (тип: Web application).', 'vifania' ),
			'<a href="https://console.cloud.google.com/apis/credentials" target="_blank" rel="noopener noreferrer">Google Cloud Console</a>'
		);
		?>
	</p>
	<p>
		<strong><?php esc_html_e( 'Authorized redirect URI:', 'vifania' ); ?></strong>
		<code><?php echo esc_html( $redirect_uri ); ?></code>
	</p>
	<p class="description"><?php esc_html_e( 'Client ID, Client Secret и OAuth-токены хранятся в базе данных в зашифрованном виде (AES-256-GCM).', 'vifania' ); ?></p>

	<form method="post">
		<?php wp_nonce_field( 'vifania_gcal_settings', 'vifania_gcal_nonce' ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="client_id"><?php esc_html_e( 'Client ID', 'vifania' ); ?></label></th>
				<td><input type="text" class="regular-text" id="client_id" name="client_id" value="<?php echo esc_attr( $settings['client_id'] ); ?>" autocomplete="off" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="client_secret"><?php esc_html_e( 'Client Secret', 'vifania' ); ?></label></th>
				<td>
					<input
						type="password"
						class="regular-text"
						id="client_secret"
						name="client_secret"
						value=""
						placeholder="<?php echo esc_attr( $has_secret ? __( 'Сохранён — оставьте пустым, чтобы не менять', 'vifania' ) : '' ); ?>"
						autocomplete="new-password"
					/>
				</td>
			</tr>
		</table>
		<?php submit_button( __( 'Сохранить учётные данные', 'vifania' ), 'secondary', 'save_credentials' ); ?>
	</form>

	<hr />

	<h2><?php esc_html_e( '2. Подключение Google аккаунта', 'vifania' ); ?></h2>

	<?php if ( ! $credentials_set ) : ?>
		<p><?php esc_html_e( 'Сначала сохраните Client ID и Client Secret.', 'vifania' ); ?></p>
	<?php elseif ( $is_connected ) : ?>
		<p>
			<?php
			printf(
				/* translators: %s: email address */
				esc_html__( 'Подключён аккаунт: %s', 'vifania' ),
				esc_html( $settings['connected_email'] ?: __( '(email неизвестен)', 'vifania' ) )
			);
			?>
		</p>
		<form method="post" style="display:inline-block;margin-right:8px;">
			<?php wp_nonce_field( 'vifania_gcal_settings', 'vifania_gcal_nonce' ); ?>
			<?php submit_button( __( 'Отключить Google', 'vifania' ), 'delete', 'disconnect', false ); ?>
		</form>
	<?php else : ?>
		<p><a class="button button-primary" href="<?php echo esc_url( Vifania_Google_Calendar_OAuth::get_authorization_url() ); ?>"><?php esc_html_e( 'Подключить Google', 'vifania' ); ?></a></p>
	<?php endif; ?>

	<hr />

	<h2><?php esc_html_e( '3. Календарь и фильтрация событий', 'vifania' ); ?></h2>

	<?php if ( $is_connected ) : ?>
		<?php if ( is_wp_error( $calendars ) ) : ?>
			<div class="notice notice-error inline"><p><?php echo esc_html( $calendars->get_error_message() ); ?></p></div>
		<?php else : ?>
			<form method="post">
				<?php wp_nonce_field( 'vifania_gcal_settings', 'vifania_gcal_nonce' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="calendar_id"><?php esc_html_e( 'Google Calendar', 'vifania' ); ?></label></th>
						<td>
							<select name="calendar_id" id="calendar_id">
								<option value=""><?php esc_html_e( '— Выберите календарь —', 'vifania' ); ?></option>
								<?php foreach ( $calendars as $calendar ) : ?>
									<option value="<?php echo esc_attr( $calendar['id'] ); ?>" <?php selected( $settings['calendar_id'], $calendar['id'] ); ?>>
										<?php echo esc_html( $calendar['summary'] ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Сохранить календарь', 'vifania' ), 'secondary', 'save_calendar' ); ?>
			</form>

			<form method="post" style="margin-top: 1em;">
				<?php wp_nonce_field( 'vifania_gcal_settings', 'vifania_gcal_nonce' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="event_marker"><?php esc_html_e( 'Маркер в событии', 'vifania' ); ?></label></th>
						<td>
							<input
								type="text"
								class="regular-text"
								id="event_marker"
								name="event_marker"
								value="<?php echo esc_attr( $settings['event_marker'] ); ?>"
							/>
							<p class="description">
								<?php esc_html_e( 'Событие попадает в календарь, если маркер есть в названии или описании. Маркер убирается из отображаемого названия. Пример: [vifania]', 'vifania' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="filter_type"><?php esc_html_e( 'Способ фильтрации', 'vifania' ); ?></label></th>
						<td>
							<select name="filter_type" id="filter_type">
								<?php foreach ( $filter_types as $value => $label ) : ?>
									<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['filter_type'], $value ); ?>>
										<?php echo esc_html( $label ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="filter_color_id"><?php esc_html_e( 'Цвет в Google Calendar', 'vifania' ); ?></label></th>
						<td>
							<select name="filter_color_id" id="filter_color_id">
								<option value=""><?php esc_html_e( '— Не выбран —', 'vifania' ); ?></option>
								<?php foreach ( Vifania_Google_Calendar_Sync::COLOR_LABELS as $color_id => $label ) : ?>
									<option value="<?php echo esc_attr( $color_id ); ?>" <?php selected( $settings['filter_color_id'], (string) $color_id ); ?>>
										<?php echo esc_html( $label ); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<p class="description">
								<?php esc_html_e( 'Альтернатива маркеру: назначьте событию цвет в Google Calendar и выберите его здесь.', 'vifania' ); ?>
							</p>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Сохранить фильтр', 'vifania' ), 'secondary', 'save_filter' ); ?>
			</form>
		<?php endif; ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Подключите Google аккаунт, чтобы выбрать календарь.', 'vifania' ); ?></p>
	<?php endif; ?>

	<hr />

	<h2><?php esc_html_e( '4. Синхронизация', 'vifania' ); ?></h2>

	<?php if ( ! empty( $settings['last_sync'] ) ) : ?>
		<p>
			<?php
			printf(
				/* translators: %s: formatted datetime */
				esc_html__( 'Последняя синхронизация: %s', 'vifania' ),
				esc_html( wp_date( 'd.m.Y H:i', (int) $settings['last_sync'] ) )
			);
			?>
		</p>
	<?php endif; ?>

	<?php
	$cached = get_option( Vifania_Google_Calendar_Sync::CACHE_KEY, array() );
	$cached_count = is_array( $cached ) && isset( $cached['events'] ) && is_array( $cached['events'] )
		? count( $cached['events'] )
		: 0;
	?>
	<p>
		<?php
		printf(
			/* translators: %d: number of cached events */
			esc_html__( 'Событий в кэше: %d', 'vifania' ),
			(int) $cached_count
		);
		?>
	</p>

	<?php if ( ! empty( $settings['last_sync_error'] ) ) : ?>
		<div class="notice notice-error inline"><p><?php echo esc_html( $settings['last_sync_error'] ); ?></p></div>
	<?php endif; ?>

	<p class="description"><?php esc_html_e( 'Автоматическая синхронизация выполняется каждый час. Данные хранятся в кэше плагина и отдаются блоку календаря.', 'vifania' ); ?></p>

	<?php if ( $is_connected && ! empty( $settings['calendar_id'] ) ) : ?>
		<form method="post">
			<?php wp_nonce_field( 'vifania_gcal_settings', 'vifania_gcal_nonce' ); ?>
			<?php submit_button( __( 'Синхронизировать сейчас', 'vifania' ), 'primary', 'sync_now' ); ?>
		</form>
	<?php endif; ?>
</div>
