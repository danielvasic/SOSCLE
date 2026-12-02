#!/bin/sh
# Primijeni migracije iz deploy/migracije koje jos nisu u tablici `migracije`.
# Upotreba: [DOCKER="sudo docker"] sh migriraj.sh [--oznaci]   (--oznaci samo upise sve kao primijenjene, za svjezi soscle.sql)
set -e
cd "$(dirname "$0")"
DOCKER=${DOCKER:-docker}
DB=$(grep '^SOSCLE_NAME=' .env 2>/dev/null | cut -d= -f2); DB=${DB:-soscle}-db
sql() { $DOCKER exec -i "$DB" sh -c 'mariadb -N -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"'; }
echo "CREATE TABLE IF NOT EXISTS migracije (naziv varchar(100) PRIMARY KEY, vrijeme datetime NOT NULL);" | sql
for f in migracije/*.sql; do
  n=$(basename "$f")
  if [ -z "$(echo "SELECT naziv FROM migracije WHERE naziv='$n';" | sql)" ]; then
    if [ "$1" != "--oznaci" ]; then echo "primjenjujem $n"; sql < "$f"; fi
    echo "INSERT INTO migracije VALUES ('$n', NOW());" | sql
  fi
done
echo "migracije: gotovo"
