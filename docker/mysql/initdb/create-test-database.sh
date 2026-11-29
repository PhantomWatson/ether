#!/bin/bash
# Creates the database used by the test suite and grants the app's MySQL user access to it.
#
# The database container runs this automatically when it initializes an empty data directory, and docker/build.sh runs
# it for existing data directories. It is safe to run repeatedly.
set -euo pipefail

: "${MYSQL_ROOT_PASSWORD:?}"
: "${MYSQL_TEST_DATABASE:?}"
: "${MYSQL_USER:?}"

# The test suite drops tables in this database, so it must not be the app's database
if [[ "$MYSQL_TEST_DATABASE" == "${MYSQL_DATABASE:-}" ]]; then
    echo "MYSQL_TEST_DATABASE must not be the same as MYSQL_DATABASE" >&2
    exit 1
fi

# In GRANT statements, an unescaped underscore in a database name is a wildcard
grant_database="${MYSQL_TEST_DATABASE//_/\\_}"

MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mariadb -uroot <<SQL
CREATE DATABASE IF NOT EXISTS \`${MYSQL_TEST_DATABASE}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON \`${grant_database}\`.* TO '${MYSQL_USER}'@'%';
SQL
