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

The service calendar uses a dedicated Google Calendar named **«Расписание служений»**.

### How it works

1. Create events in the «Расписание служений» calendar.
2. Add a **service type marker** to the event title or description (e.g. `[утро]`).
3. The plugin matches the marker to a configured service type and sets:
   - **Card color** on the weekly calendar
   - **Link** to a WordPress page with service details (location, direction, etc.)
4. The marker is removed from the displayed event name.

### Default service markers

| Marker | Type | Default color |
|--------|------|---------------|
| `[утро]` | Morning service | `#008DD2` |
| `[вечер]` | Evening service | `#5856D6` |
| `[молодежь]` | Youth service | `#34C759` |

Configure markers, colors, and linked pages in **Settings → Календарь служений → Типы служений**.

### Example in Google Calendar

```
Title: Воскресное служение [утро]
Time:  10:00, every Sunday
```

On the site: card **«Воскресное служение»** in blue, links to the morning service page.

### Setup

1. Create OAuth client in Google Cloud Console and enable Calendar API.
2. **Settings → Календарь служений** — connect Google, select calendar «Расписание служений».
3. Configure service types (marker, color, description page).
4. Click **Синхронизировать сейчас**.

API: `GET /wp-json/vifania/v1/service-calendar/events`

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
