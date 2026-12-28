#!/bin/bash
set -euo pipefail
umask 022
domain=${1:?Domaine manquant}
root="$HOME/links"
build=$(basename "$PWD")
trap "rm -f site.tar.gz manifest publish.sh" EXIT
# Utiliser uniquement les droits existants sur le moteur Docker de la VM.
docker_cmd=(docker)
if ! docker info >/dev/null 2>&1; then
  docker_cmd=(sudo -n docker)
  if ! sudo -n docker info >/dev/null; then
    echo "Accès Docker indisponible pour le compte SSH. Aucun déploiement effectué." >&2
    echo "Diagnostic sur la VM : sudo -n docker info" >&2
    exit 1
  fi
fi
vm_docker(){
  "${docker_cmd[@]}" "$@"
}
vm_docker network inspect proxy >/dev/null
vm_docker inspect --format '{{range $net, $cfg := .NetworkSettings.Networks}}{{println $net}}{{end}}' nginx-proxy-manager | grep -Fxq proxy || {
  echo "Nginx Proxy Manager doit être relié au réseau Docker proxy."
  exit 1
}
mkdir -p "$root"
if test ! -f "$root/.links-deployment"; then
  if test -n "$(ls -A "$root")" || vm_docker container inspect links >/dev/null 2>&1 || vm_docker volume inspect links-data >/dev/null 2>&1; then
    echo "Le dossier ou le conteneur links est déjà utilisé. Déploiement interrompu."
    exit 1
  fi
  touch "$root/.links-deployment"
fi
release="$root/releases/$build"
mkdir -p "$release"
tar -xzf site.tar.gz -C "$release"
(cd "$release" && sha256sum --quiet -c -) < manifest
chmod -R a+rX "$release"
# Seul le nom de domaine public est transmis à Compose.
(umask 077; printf 'LINKS_HOST=%s\n' "$domain" > "$release/.env")
rm -f site.tar.gz manifest publish.sh
trap - EXIT
stage="$PWD"
cd "$root"
rmdir "$stage"

compose(){
  vm_docker compose --env-file "$1/.env" -p links -f "$1/compose.yaml" "${@:2}"
}
compose "$release" config -q
echo "Construction de Links…"
compose "$release" build links
deploy(){
  compose "$1" up -d --force-recreate links || return 1
  for attempt in {1..20}; do
    if vm_docker exec nginx-proxy-manager curl -kfsS --max-time 4 \
      -H "Host: $domain" https://links:8195/ | grep -q 'id="page"' &&
      vm_docker exec nginx-proxy-manager curl -kfsS --max-time 4 \
      -H "Host: $domain" 'https://links:8195/?admin' | grep -q 'src="assets/js/passkey.js"'; then
      return 0
    fi
    sleep 2
  done
  return 1
}
if ! deploy "$release"; then
  echo "Vérification HTTPS interne en échec." >&2
  compose "$release" logs --tail 20 links
  if [[ -L current ]]; then
    compose current build links
    deploy current
  else
    compose "$release" down
  fi
  exit 1
fi
ln -s "releases/$build" "$build.link"
mv -Tf "$build.link" current
echo "HTTPS interne vérifié depuis Nginx Proxy Manager."
compose "$release" exec -T -u www-data links php bin/setup.php
