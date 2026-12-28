#!/bin/bash
# Double-clic depuis le Finder ou lancement depuis le dossier du projet.
set -euo pipefail
# La phrase de passe reste dans la session SSH du Terminal.
cd "$(dirname "$0")"
if [[ ! -f .env ]]; then
  echo "Copie .env.example dans .env puis renseigne les quatre valeurs." >&2
  exit 1
fi
# Lire les valeurs comme du texte, sans exécuter le contenu du fichier.
setting(){
  awk -v key="$1" 'index($0,key "=")==1 {sub(/\r$/, ""); print substr($0,length(key)+2)}' .env
}
domain=$(setting LINKS_HOST)
host=$(setting VM_HOST)
user=$(setting VM_USER)
key=$(setting SSH_KEY)
if [[ ! "$domain" =~ ^[a-z0-9][a-z0-9.-]*\.[a-z][a-z]+$ || "$domain" == *.example.com ||
      ! "$host" =~ ^[a-zA-Z0-9][a-zA-Z0-9.-]*$ || ! "$user" =~ ^[a-zA-Z0-9_][a-zA-Z0-9_-]*$ ]]; then
  echo "Vérifie LINKS_HOST, VM_HOST et VM_USER dans .env." >&2
  exit 1
fi
vm="$user@$host"
if [[ "$key" != /* ]]; then key="$HOME/$key"; fi
if [[ ! -f "$key" || ! -r "$key" ]]; then
  echo "Clé SSH introuvable. Vérifie SSH_KEY dans .env." >&2
  exit 1
fi
tmp=$(mktemp -d /tmp/links.XXXXXXXX)
control="$tmp/ssh"
cleanup(){
  if [[ -S "$control" ]]; then
    ssh -S "$control" -O exit "$vm" >/dev/null 2>&1 || true
  fi
  rm -f "$tmp/site.tar.gz" "$tmp/manifest"
  rmdir "$tmp"
}
trap cleanup EXIT
assets=(compose.yaml .dockerignore composer.json composer.lock
  deploy/Dockerfile deploy/apache.conf deploy/start.sh bin/setup.php src/*.php
  public/index.php public/favicon.ico public/assets/css/*.css public/assets/js/*.js
  public/assets/images/*.jpg public/assets/icons/*.png public/assets/icons/phosphor.json
  public/assets/fonts/*.woff2 public/assets/fonts/*-LICENSE.txt)
COPYFILE_DISABLE=1 tar -czf "$tmp/site.tar.gz" "${assets[@]}"
shasum -a 256 "${assets[@]}" > "$tmp/manifest"
echo "Connexion SSH à la VM Freebox. Si une phrase secrète est demandée, il s’agit de la clé SSH du Mac."
ssh -i "$key" -o IdentitiesOnly=yes -o PreferredAuthentications=publickey -o StrictHostKeyChecking=yes -o ConnectTimeout=8 -o ControlPersist=100 -M -S "$control" -fN "$vm"
staging=$(ssh -o BatchMode=yes -S "$control" "$vm" 'mktemp -d /tmp/links.XXXXXXXX')
[[ "$staging" =~ ^/tmp/links\.[a-zA-Z0-9]+$ ]]
scp -o BatchMode=yes -o StrictHostKeyChecking=yes -o ControlPath="$control" "$tmp/site.tar.gz" "$tmp/manifest" deploy/publish.sh "$vm:$staging/"
ssh -o BatchMode=yes -t -S "$control" "$vm" "cd $staging && bash publish.sh '$domain'"
echo "Proxy HTTPS : links sur le port 8195"
url=https://$domain
if curl -fsS --max-time 10 "$url/assets/js/passkey.js" | cmp -s - public/assets/js/passkey.js &&
   curl -fsS --max-time 10 "$url/?admin" | grep -q 'src="assets/js/passkey.js"'; then
  echo "Site vérifié : $url/"
  echo "Administration : $url/?admin"
else
  echo "Déploiement interne réussi. Vérifie le proxy et le certificat de $url."
fi
