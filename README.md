# Vifania WordPress

WordPress theme and Gutenberg plugins for the Vifania church website.

## Structure

```
plugins/
  vifania-shared/              # Shared UI components and global styles
  vifania-service-calendar/    # Service calendar Gutenberg block
  vifania-donate-button/       # Donation button Gutenberg block
themes/
  modern-blocks/               # FSE block theme (events CPT, REST API)
infrastructure/
  dump.sql                     # Your database dump (not committed)
```

## Quickstart

### 1. Place database dump

```bash
cp /path/to/backup.sql infrastructure/dump.sql
```

### 2. Install dependencies and build plugins

```bash
make install
make build
```

### 3. Start Docker and import database

```bash
make init
```

Site: [http://localhost:8080](http://localhost:8080)

### 4. Development

```bash
make dev
```

Starts Docker and runs `yarn start` (watch mode) for all plugins.

## Make commands

| Command | Description |
|---------|-------------|
| `make install` | Install Yarn dependencies (all workspaces) |
| `make build` | Production build: shared → calendar → donate |
| `make build-shared` | Build shared styles |
| `make build-calendar` | Build service calendar block |
| `make build-donate` | Build donate button block |
| `make dev` | Docker up + watch all plugins |
| `make up` | Start Docker containers |
| `make down` | Stop Docker containers |
| `make logs` | Follow Docker logs |
| `make init` | Start Docker, wait for MySQL, import `infrastructure/dump.sql` |
| `make clean` | Remove `node_modules` and `build/` directories |

## Required plugins

After import, activate these plugins in wp-admin (or ensure they are active in your dump):

- **Vifania Shared** — required for global styles
- **Vifania Service Calendar**
- **Vifania Donate Button**

Theme: **Modern Blocks**

## Migration from vifania-base

If your database dump references the old monolithic plugin:

1. Deactivate and remove `vifania-base`
2. Activate the three new plugins listed above
3. Block name migration runs automatically during `make init`:

```sql
UPDATE wp_posts
SET post_content = REPLACE(post_content, 'vifania/vifania-base', 'vifania/service-calendar');
```

Frontend CSS classes are unchanged:

- `.wp-block-vifania-service-calendar`
- `.wp-block-vifania-donate-button`

## Production URL replacement

If importing a dump from production, replace URLs after import:

```bash
docker compose run --rm wpcli search-replace 'https://example.com' 'http://localhost:8080' --all-tables
```

## Block development

Each block plugin uses `@wordpress/scripts` with `block.json` (apiVersion 3):

- `editorScript` — block registration and editor UI
- `viewScript` — frontend hydration (only loaded when block is present)

Shared components are imported via webpack alias `@vifania/shared` pointing to `plugins/vifania-shared/assets`.

## Google Calendar sync

The service calendar is **fully driven by Google Calendar**. WordPress `event` posts and other modules are not used.

### How events are selected

Only events from the chosen Google Calendar that match the filter are shown:

1. **Marker (default)** — add `[vifania]` to the event title or description in Google Calendar. The marker is stripped from the displayed name.
2. **Color** — assign a color to the event in Google Calendar and select the same color in plugin settings.
3. **Marker or color** — either condition is enough.

### Setup

1. In [Google Cloud Console](https://console.cloud.google.com/apis/credentials), create an OAuth 2.0 **Web application** client.
2. Enable the **Google Calendar API** for the project.
3. Add the authorized redirect URI shown on the settings page.
4. In wp-admin go to **Settings → Календарь служений**.
5. Enter **Client ID** and **Client Secret** — stored encrypted in the database.
6. Click **Подключить Google** and authorize read-only calendar access.
7. Select the Google Calendar, configure the marker/filter, and click **Синхронизировать сейчас**.

### Example in Google Calendar

| Title | Shown on site |
|-------|----------------|
| `Вечернее служение [vifania]` | `Вечернее служение` |
| `Молитвенное собрание` + `[vifania]` in description | `Молитвенное собрание` |

Sync runs automatically every hour. Events are cached inside the plugin and served to the block via `GET /wp-json/vifania/v1/service-calendar/events`.

## Production deploy (GitHub Actions)

On push to `main`, [`.github/workflows/deploy.yml`](.github/workflows/deploy.yml) builds plugins and deploys `plugins/` and `themes/` to shared hosting via rsync over SSH.

Add these repository secrets (`Settings → Secrets and variables → Actions`):

| Secret | Description |
|--------|-------------|
| `SSH_HOST` | Hosting SSH hostname |
| `SSH_USER` | SSH username |
| `SSH_KEY` | Private deploy key |
| `DEPLOY_PATH` | Path to `wp-content` on the server, e.g. `/home/user/domains/example.com/public_html/wp-content` |
| `SSH_PORT` | Optional, default `22` |

Generate a deploy key and add the public part to the server's `~/.ssh/authorized_keys`.
