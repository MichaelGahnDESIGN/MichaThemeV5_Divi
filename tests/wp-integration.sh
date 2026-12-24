#!/usr/bin/env bash
# Test in echtem WordPress (Docker). Als "Divi" dient eine leere Attrappe, keine echten Divi Dateien.
#   bash tests/wp-integration.sh
set -euo pipefail

HIER="$(cd "$(dirname "$0")/.." && pwd)"
ID="mtdivi-test-$$"
PW="$(openssl rand -hex 16)"
WPIMG="${WPIMG:-wordpress:latest}"

aufraeumen() {
  docker rm -f -v "$ID-wp" "$ID-db" >/dev/null 2>&1 || true
  docker network rm "$ID" >/dev/null 2>&1 || true
}
trap aufraeumen EXIT

docker network create "$ID" >/dev/null
docker run -d --name "$ID-db" --network "$ID" -e MARIADB_RANDOM_ROOT_PASSWORD=1 \
  -e MARIADB_DATABASE=wp -e MARIADB_USER=wp -e MARIADB_PASSWORD="$PW" mariadb:11 >/dev/null
docker run -d --name "$ID-wp" --network "$ID" -e WORDPRESS_DB_HOST="$ID-db" -e WORDPRESS_DB_NAME=wp \
  -e WORDPRESS_DB_USER=wp -e WORDPRESS_DB_PASSWORD="$PW" "$WPIMG" >/dev/null

wpc() {
  docker run --rm --network "$ID" --volumes-from "$ID-wp" --user 33:33 \
    -e WORDPRESS_DB_HOST="$ID-db" -e WORDPRESS_DB_NAME=wp -e WORDPRESS_DB_USER=wp -e WORDPRESS_DB_PASSWORD="$PW" \
    wordpress:cli wp "$@"
}

# warten bis WP und Datenbank da sind
bereit=0
for _ in $(seq 1 60); do
  if wpc core install --url=http://localhost --title=Test --admin_user=tester \
       --admin_password="$PW" --admin_email=test@example.com --skip-email >/dev/null 2>&1; then bereit=1; break; fi
  sleep 2
done
[ "$bereit" = 1 ] || { echo "WordPress startet nicht"; exit 1; }

docker cp "$HIER/michachildv5" "$ID-wp:/var/www/html/wp-content/themes/"

# Attrappe mit beliebiger Versionsnummer
attrappe() {
  docker exec "$ID-wp" sh -c "mkdir -p /var/www/html/wp-content/themes/Divi \
    && printf '/*\nTheme Name: Divi\nVersion: $1\n*/\n' > /var/www/html/wp-content/themes/Divi/style.css \
    && printf '<?php wp_head(); wp_footer();\n' > /var/www/html/wp-content/themes/Divi/index.php"
}

fehler=0
pruefe() { if [ "$2" = "$3" ]; then echo "  ok    $1"; else echo "  FEHLT $1 (erwartet '$3', war '$2')"; fehler=1; fi; }

VORHER="$(wpc option get stylesheet)"

# Divi zu alt
attrappe 4.27.4
wpc theme activate michachildv5 >/dev/null
AUSGABE="$(wpc --user=1 eval 'mt_divi_pruefen(); do_action("admin_notices");')"
pruefe "Divi 4: altes Theme wieder aktiv" "$(wpc option get stylesheet)" "$VORHER"
pruefe "Divi 4: Hinweis da" "$(printf '%s' "$AUSGABE" | grep -c 'elegantthemes.com' || true)" "1"

# Divi 5
attrappe 5.16.0
wpc theme activate michachildv5 >/dev/null
AUSGABE="$(wpc --user=1 eval 'mt_divi_pruefen(); do_action("admin_notices");')"
pruefe "Divi 5: Child bleibt aktiv" "$(wpc option get stylesheet)" "michachildv5"
pruefe "Divi 5: kein Hinweis" "$(printf '%s' "$AUSGABE" | grep -c 'elegantthemes.com' || true)" "0"

SEITE="$(docker exec "$ID-wp" curl -s -H 'Host: localhost' http://127.0.0.1/)"
pruefe "style.css mit eigener Version" "$(printf '%s' "$SEITE" | grep -c 'michachildv5/style.css?ver=0.1.1' || true)" "1"

# Einstellungen speichern + Seite in echtem WP
AUSGABE="$(wpc --user=1 eval 'require_once ABSPATH . "wp-admin/includes/admin.php"; mc5_option_anmelden();
  update_option("michachildv5", ["art" => "<b>", "modus" => "dunkel"]); echo implode(",", get_option("michachildv5")), "\n"; mc5_seite_zeigen();')"
pruefe "Option wird gesäubert" "$(printf '%s' "$AUSGABE" | head -1)" "website,dunkel"
pruefe "Einrichtungsseite da" "$(printf '%s' "$AUSGABE" | grep -c 'name="michachildv5\[modus\]"' || true)" "1"
SEITE="$(docker exec "$ID-wp" curl -s -H 'Host: localhost' http://127.0.0.1/)"
pruefe "Farbmodus Skript im Frontend" "$(printf '%s' "$SEITE" | grep -c 'assets/farbmodus.js?ver=' || true)" "1"

[ "$fehler" = 0 ] && echo "Integrationstest grün" || { echo "Integrationstest ROT"; exit 1; }
