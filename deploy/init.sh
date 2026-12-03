#!/bin/sh
# Prva instalacija u Dockeru: tajne u .env, kontejneri, baza, prava na direktorije.
# Korak 1 web instalacije (baza) time je gotov; administratora (i SMTP, ako nije u .env)
# postavlja se kroz /index.php/instalacija.
# Upotreba: cd deploy && SOSCLE_BASE_URL=https://soscle.example.org/ sh init.sh
#           (bez prava na docker: DOCKER="sudo docker" sh init.sh)
set -e
cd "$(dirname "$0")"
DOCKER=${DOCKER:-docker}
umask 077
if [ ! -f .env ]; then
  {
    echo "SOSCLE_NAME=${SOSCLE_NAME:-soscle}"
    echo "SOSCLE_BASE_URL=${SOSCLE_BASE_URL:?postavi SOSCLE_BASE_URL}"
    echo "SOSCLE_BIND=${SOSCLE_BIND:-127.0.0.1:8090}"
    echo "SOSCLE_ENCRYPTION_KEY=$(openssl rand -hex 16)"
    echo "MARIADB_ROOT_PASSWORD=$(openssl rand -hex 24)"
    echo "MARIADB_DATABASE=soscle"
    echo "MARIADB_USER=soscle"
    echo "MARIADB_PASSWORD=$(openssl rand -hex 24)"
  } > .env
fi
# Kljuc izmedju PHP-a i posluzitelja za razgovor uzivo (deploy/ws); dodaje se i u stare .env datoteke.
grep -q '^SOSCLE_WS_KLJUC=' .env || echo "SOSCLE_WS_KLJUC=$(openssl rand -hex 32)" >> .env
umask 022
NAME=$(grep '^SOSCLE_NAME=' .env | cut -d= -f2); NAME=${NAME:-soscle}
mkdir -p ../scorms/paketi ../application/cache/sessions
sudo chown -R 33:33 ../application/config ../application/logs ../application/cache ../avatari ../scorms
$DOCKER compose -p "$NAME" up -d --build
for i in $(seq 1 30); do
  $DOCKER exec "$NAME-db" sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" -e "select 1" "$MARIADB_DATABASE"' >/dev/null 2>&1 && break
  sleep 2
done
$DOCKER exec -i "$NAME-db" sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' < ../soscle.sql
# soscle.sql je vec u stanju svih migracija, pa se samo upisuju kao primijenjene.
DOCKER="$DOCKER" sh migriraj.sh --oznaci
# Stanje instalacije je lokalno (installer ga prepisuje), pa ga git ne prati.
sudo perl -pi -e 's/(\$config\[.instalirana_baza.\]\s*=\s*)"FALSE"/${1}"TRUE"/' ../application/config/instalacija.php
git -C .. update-index --skip-worktree application/config/instalacija.php
echo "Gotovo. Dovrsi instalaciju na ${SOSCLE_BASE_URL:-adresi iz .env}index.php/instalacija"
