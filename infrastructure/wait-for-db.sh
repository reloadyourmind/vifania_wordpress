#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
MAX_ATTEMPTS=30
ATTEMPT=0

echo "Waiting for MySQL..."

until docker compose -f "${ROOT_DIR}/docker-compose.yml" exec -T db \
	mysqladmin ping -h localhost -uroot -prootpassword --silent; do
	ATTEMPT=$((ATTEMPT + 1))
	if [[ ${ATTEMPT} -ge ${MAX_ATTEMPTS} ]]; then
		echo "MySQL did not become ready in time." >&2
		exit 1
	fi
	sleep 2
done

echo "MySQL is ready."
