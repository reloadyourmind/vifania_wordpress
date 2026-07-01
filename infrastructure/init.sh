#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DUMP_FILE="${ROOT_DIR}/infrastructure/dump.sql"

if [[ ! -f "${DUMP_FILE}" ]]; then
	echo "Error: ${DUMP_FILE} not found." >&2
	echo "Copy your database dump to infrastructure/dump.sql (see dump.sql.example)." >&2
	exit 1
fi

echo "Importing ${DUMP_FILE} into MySQL..."
docker compose -f "${ROOT_DIR}/docker-compose.yml" exec -T db \
	mysql -uwordpress -pwordpress wordpress < "${DUMP_FILE}"

echo "Database import completed."

echo "Migrating block names from vifania-base to vifania-service-calendar..."
docker compose -f "${ROOT_DIR}/docker-compose.yml" exec -T db \
	mysql -uwordpress -pwordpress wordpress \
	-e "UPDATE wp_posts SET post_content = REPLACE(post_content, 'vifania/vifania-base', 'vifania/service-calendar');"

echo "Done. Site: http://localhost:8080"
