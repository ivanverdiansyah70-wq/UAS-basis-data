#!/bin/sh
set -eu
case "$DB_APP_PASSWORD" in
  ''|*[!a-zA-Z0-9]*) echo 'DB_APP_PASSWORD must contain alphanumeric characters only' >&2; exit 1;;
esac
mysql --protocol=socket -uroot -p"$MYSQL_ROOT_PASSWORD" <<SQL
CREATE USER IF NOT EXISTS 'roda_app'@'%' IDENTIFIED BY '$DB_APP_PASSWORD';
GRANT SELECT, INSERT, UPDATE, DELETE ON roda_uas.* TO 'roda_app'@'%';
SQL
