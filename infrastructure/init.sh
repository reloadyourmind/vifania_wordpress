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

MYSQL=( docker compose -f "${ROOT_DIR}/docker-compose.yml" exec -T db mysql -uwordpress -pwordpress wordpress )

echo "Migrating block names from vifania-base to vifania-service-calendar..."
"${MYSQL[@]}" -e "UPDATE wp_posts SET post_content = REPLACE(post_content, 'vifania/vifania-base', 'vifania/service-calendar');"

echo "Wrapping legacy donate-button HTML divs as Gutenberg blocks..."
"${MYSQL[@]}" -e "
UPDATE wp_posts
SET post_content = REPLACE(
	post_content,
	'<div class=\"wp-block-vifania-donate-button\"></div>',
	'<!-- wp:vifania/donate-button --><div class=\"wp-block-vifania-donate-button\"></div><!-- /wp:vifania/donate-button -->'
)
WHERE post_content LIKE '%<div class=\"wp-block-vifania-donate-button\"></div>%'
  AND post_content NOT LIKE '%<!-- wp:vifania/donate-button -->%';
"

echo "Wrapping legacy service-calendar HTML divs as Gutenberg blocks..."
"${MYSQL[@]}" -e "
UPDATE wp_posts
SET post_content = REPLACE(
	post_content,
	'<div class=\"wp-block-vifania-service-calendar\"></div>',
	'<!-- wp:vifania/service-calendar --><div class=\"wp-block-vifania-service-calendar\"></div><!-- /wp:vifania/service-calendar -->'
)
WHERE post_content LIKE '%<div class=\"wp-block-vifania-service-calendar\"></div>%'
  AND post_content NOT LIKE '%<!-- wp:vifania/service-calendar -->%';
"

echo "Done. Site: http://localhost:8080"
