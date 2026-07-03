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
 * @var array<int, array{marker: string, color: string, page_id: int, label: string}> $service_types
 * @var string               $schedule_calendar_id
 */

if (! defined('ABSPATH')) {
	exit;
}

$service_type_rows = $service_types;
$row_count         = max(8, count($service_type_rows));

while (count($service_type_rows) < $row_count) {
	$service_type_rows[] = [
		'marker'  => '',
		'label'   => '',
		'color'   => '#E2E9EE',
		'page_id' => 0,
	];
}
?>
<div class="wrap">
	<h1><?php esc_html_e('Календарь служений — Google Calendar', 'vifania'); ?></h1>

	<p class="description">
		<?php
		printf(
			/* translators: %s: calendar name */
			esc_html__('Используйте отдельный Google Calendar «%s». Маркер в событии определяет тип служения, цвет карточки и ссылку на страницу с описанием.', 'vifania'),
			esc_html(Vifania_Service_Calendar_Service_Types::CALENDAR_NAME)
		);
?>
	</p>

	<h2><?php esc_html_e('1. Учётные данные Google Cloud', 'vifania'); ?></h2>
	<p>
		<?php
printf(
	esc_html__('Создайте OAuth 2.0 Client ID в %s (тип: Web application).', 'vifania'),
	'<a href="https://console.cloud.google.com/apis/credentials" target="_blank" rel="noopener noreferrer">Google Cloud Console</a>'
);
?>
	</p>
	<p>
		<strong><?php esc_html_e('Authorized redirect URI:', 'vifania'); ?></strong>
		<code><?php echo esc_html($redirect_uri); ?></code>
	</p>

	<form method="post">
		<?php wp_nonce_field('vifania_gcal_settings', 'vifania_gcal_nonce'); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="client_id"><?php esc_html_e('Client ID', 'vifania'); ?></label></th>
				<td><input type="text" class="regular-text" id="client_id" name="client_id" value="<?php echo esc_attr($settings['client_id']); ?>" autocomplete="off" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="client_secret"><?php esc_html_e('Client Secret', 'vifania'); ?></label></th>
				<td>
					<input
						type="password"
						class="regular-text"
						id="client_secret"
						name="client_secret"
						value=""
						placeholder="<?php echo esc_attr($has_secret ? __('Сохранён — оставьте пустым, чтобы не менять', 'vifania') : ''); ?>"
						autocomplete="new-password"
					/>
				</td>
			</tr>
		</table>
		<?php submit_button(__('Сохранить учётные данные', 'vifania'), 'secondary', 'save_credentials'); ?>
	</form>

	<hr />

	<h2><?php esc_html_e('2. Подключение Google аккаунта', 'vifania'); ?></h2>

	<?php if (! $credentials_set) : ?>
		<p><?php esc_html_e('Сначала сохраните Client ID и Client Secret.', 'vifania'); ?></p>
	<?php elseif ($is_connected) : ?>
		<p>
			<?php
	printf(
		esc_html__('Подключён аккаунт: %s', 'vifania'),
		esc_html($settings['connected_email'] ?: __('(email неизвестен)', 'vifania'))
	);
		?>
		</p>
		<form method="post" style="display:inline-block;">
			<?php wp_nonce_field('vifania_gcal_settings', 'vifania_gcal_nonce'); ?>
			<?php submit_button(__('Отключить Google', 'vifania'), 'delete', 'disconnect', false); ?>
		</form>
	<?php else : ?>
		<p><a class="button button-primary" href="<?php echo esc_url_raw(Vifania_Google_Calendar_OAuth::get_authorization_url()); ?>"><?php esc_html_e('Подключить Google', 'vifania'); ?></a></p>
	<?php endif; ?>

	<hr />

	<h2><?php esc_html_e('3. Календарь «Расписание служений»', 'vifania'); ?></h2>

	<?php if ($is_connected) : ?>
		<?php if (is_wp_error($calendars)) : ?>
			<div class="notice notice-error inline">
				<p><?php echo esc_html($calendars->get_error_message()); ?></p>
				<p class="description">
					<?php
					printf(
						/* translators: %s: Google Cloud Console URL */
						esc_html__('Проверьте, что в Google Cloud включён %s, а OAuth-токен выдан с доступом к Calendar. При смене прав отключите и подключите Google заново.', 'vifania'),
						'<a href="https://console.cloud.google.com/apis/library/calendar-json.googleapis.com" target="_blank" rel="noopener noreferrer">Google Calendar API</a>'
					);
					?>
				</p>
			</div>
		<?php else : ?>
			<?php if ('' !== $schedule_calendar_id && $settings['calendar_id'] !== $schedule_calendar_id) : ?>
				<div class="notice notice-info inline">
					<p>
						<?php esc_html_e('Найден календарь «Расписание служений» — рекомендуется выбрать его.', 'vifania'); ?>
					</p>
				</div>
			<?php endif; ?>
			<form method="post">
				<?php wp_nonce_field('vifania_gcal_settings', 'vifania_gcal_nonce'); ?>
				<select name="calendar_id" id="calendar_id">
					<option value=""><?php esc_html_e('— Выберите календарь —', 'vifania'); ?></option>
					<?php foreach ($calendars as $calendar) : ?>
						<option value="<?php echo esc_attr($calendar['id']); ?>" <?php selected($settings['calendar_id'], $calendar['id']); ?>>
							<?php echo esc_html($calendar['summary']); ?>
						</option>
					<?php endforeach; ?>
				</select>
				<?php submit_button(__('Сохранить календарь', 'vifania'), 'secondary', 'save_calendar', false); ?>
			</form>
		<?php endif; ?>
	<?php else : ?>
		<p><?php esc_html_e('Подключите Google аккаунт.', 'vifania'); ?></p>
	<?php endif; ?>

	<hr />

	<h2><?php esc_html_e('4. Типы служений (маркер → цвет → страница)', 'vifania'); ?></h2>
	<p class="description">
		<?php esc_html_e('Добавьте маркер в название или описание события в Google Calendar. Маркер убирается на сайте. Цвет карточки и ссылка берутся из настроек ниже.', 'vifania'); ?>
	</p>
	<p class="description">
		<?php esc_html_e('Пример в Google Calendar: «Воскресное служение [утро]»', 'vifania'); ?>
	</p>

	<form method="post">
		<?php wp_nonce_field('vifania_gcal_settings', 'vifania_gcal_nonce'); ?>
		<table class="widefat striped" style="max-width: 960px;">
			<thead>
				<tr>
					<th><?php esc_html_e('Маркер', 'vifania'); ?></th>
					<th><?php esc_html_e('Название типа', 'vifania'); ?></th>
					<th><?php esc_html_e('Цвет карточки', 'vifania'); ?></th>
					<th><?php esc_html_e('Страница с описанием', 'vifania'); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($service_type_rows as $index => $row) : ?>
					<tr>
						<td>
							<input
								type="text"
								name="service_types[<?php echo esc_attr((string) $index); ?>][marker]"
								value="<?php echo esc_attr($row['marker']); ?>"
								placeholder="[утро]"
								class="regular-text"
							/>
						</td>
						<td>
							<input
								type="text"
								name="service_types[<?php echo esc_attr((string) $index); ?>][label]"
								value="<?php echo esc_attr($row['label']); ?>"
								placeholder="<?php esc_attr_e('Утреннее служение', 'vifania'); ?>"
								class="regular-text"
							/>
						</td>
						<td>
							<input
								type="color"
								name="service_types[<?php echo esc_attr((string) $index); ?>][color]"
								value="<?php echo esc_attr($row['color'] ?: '#E2E9EE'); ?>"
							/>
						</td>
						<td>
							<?php
						wp_dropdown_pages(
							[
								'name'              => 'service_types[' . $index . '][page_id]',
								'selected'          => (int) $row['page_id'],
								'show_option_none'  => __('— Не выбрана —', 'vifania'),
								'option_none_value' => '0',
							]
						);
					?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php submit_button(__('Сохранить типы служений', 'vifania'), 'secondary', 'save_service_types'); ?>
	</form>

	<hr />

	<h2><?php esc_html_e('5. Синхронизация', 'vifania'); ?></h2>

	<?php if (! empty($settings['last_sync'])) : ?>
		<p>
			<?php
			printf(
				esc_html__('Последняя синхронизация: %s', 'vifania'),
				esc_html(wp_date('d.m.Y H:i', (int) $settings['last_sync']))
			);
		?>
		</p>
	<?php endif; ?>

	<?php
	$cached       = get_option(Vifania_Google_Calendar_Sync::CACHE_KEY, []);
$cached_count = is_array($cached) && isset($cached['events']) && is_array($cached['events'])
	? count($cached['events'])
	: 0;
?>
	<p><?php printf(esc_html__('Событий в кэше: %d', 'vifania'), (int) $cached_count); ?></p>

	<?php if (! empty($settings['last_sync_error'])) : ?>
		<div class="notice notice-error inline"><p><?php echo esc_html($settings['last_sync_error']); ?></p>
		<?php if (! empty($settings['last_sync_error_code']) || ! empty($settings['last_sync_error_data'])) : ?>
			<div style="margin-top:8px;">
				<?php if (! empty($settings['last_sync_error_code'])) : ?>
					<strong><?php esc_html_e('Код ошибки:', 'vifania'); ?></strong>
					<code><?php echo esc_html($settings['last_sync_error_code']); ?></code>
				<?php endif; ?>
				<?php if (! empty($settings['last_sync_error_data'])) : ?>
					<div style="margin-top:6px;">
						<strong><?php esc_html_e('Детали ошибки:', 'vifania'); ?></strong>
						<pre style="white-space:pre-wrap;background:#fff;padding:8px;border:1px solid #ddd;max-width:100%;overflow:auto;"><?php echo esc_html($settings['last_sync_error_data']); ?></pre>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ($is_connected && ! empty($settings['calendar_id'])) : ?>
		<form method="post">
			<?php wp_nonce_field('vifania_gcal_settings', 'vifania_gcal_nonce'); ?>
			<?php submit_button(__('Синхронизировать сейчас', 'vifania'), 'primary', 'sync_now'); ?>
		</form>
	<?php endif; ?>
</div>
