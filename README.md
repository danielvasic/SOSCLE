SOSCLE
======

SCORM compliant learning management system


Docker
------

SOSCLE je pisan za PHP 5.3 i stari `mysql_*` API, pa u `deploy/` vrti na PHP 5.6 + Apache uz MariaDB.

    cd deploy
    SOSCLE_BASE_URL=https://soscle.example.org/ SOSCLE_BIND=127.0.0.1:8090 sh init.sh

`init.sh` napravi `deploy/.env` s nasumicnim lozinkama i kljucem sesija (`.env` se ne commita),
digne kontejnere, uveze `soscle.sql` i oznaci da je baza postavljena. Administratora i SMTP
zatim se postavlja kroz `/index.php/instalacija`. Ispred treba proxy s TLS-om koji salje
`X-Forwarded-Proto`; primjer za k3s/traefik je `deploy/k8s.yaml`.

Bez Dockera: `encryption_key` u `application/config/config.php` vise nije zadan u repozitoriju,
treba ga postaviti (ili okolinu `SOSCLE_ENCRYPTION_KEY`), inace sesije ne rade.
