#!/bin/sh
set -eu
: "${LINKS_DATA:?}" "${LINKS_ORIGIN:?}"
domain=${LINKS_ORIGIN#https://}
case "$domain" in
  ''|*[!a-z0-9.-]*) echo "Nom de domaine HTTPS invalide" >&2; exit 1 ;;
esac
install -d -o www-data -g www-data -m 700 "$LINKS_DATA"
if [ ! -s /etc/apache2/links.key ] || [ ! -s /etc/apache2/links.crt ]; then
  openssl req -x509 -newkey ec -pkeyopt ec_paramgen_curve:prime256v1 -nodes -days 3650 \
    -subj '/CN=links' -addext "subjectAltName=DNS:links,DNS:$domain" \
    -keyout /etc/apache2/links.key -out /etc/apache2/links.crt
  chmod 600 /etc/apache2/links.key
fi
exec apache2-foreground
