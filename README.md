# Links

Une page de liens à héberger soi-même pour partager son portfolio, ses réseaux sociaux et ses coordonnées depuis une signature ou une bio. L’administration permet de modifier la page avec un aperçu en direct et de suivre les visites et les clics.

[Déploiement Freebox](#déploiement-sur-une-vm-freebox) · [Docker Compose](#déploiement-direct-avec-docker-compose) · [Activation de la clé d’accès](#première-connexion) · [Sauvegarde](#sauvegarde-et-mises-à-jour)

## Organisation du projet

```text
public/
  index.php      Entrée HTTP de la page et de l’administration
  assets/        Feuilles de style, scripts, polices, icônes et images
src/             Profil, administration, clés d’accès et statistiques
bin/             Initialisation et récupération du compte administrateur
deploy/          Dockerfile, configuration Apache et scripts de la VM
docs/images/     Captures de démonstration
```

Le serveur web doit utiliser **`public/` comme racine**. Les données restent dans le volume Docker. Le lanceur macOS, `compose.yaml` et les fichiers Composer se trouvent à la racine du projet.

### Développement local

Avec PHP 8.3, PDO SQLite, OpenSSL et Composer, exécute ces commandes depuis la racine du projet.

```bash
composer install
php bin/setup.php
php -S 127.0.0.1:8787 -t public
```

Ouvre [la page locale](http://127.0.0.1:8787/) ou [l’administration](http://127.0.0.1:8787/?admin). En local, sans `LINKS_ORIGIN`, la première initialisation affiche le mot de passe une seule fois. Les données locales se trouvent dans `~/.links-page/` par défaut. Le déploiement HTTPS utilise les clés d’accès.

## Aperçu

| Ordinateur | Mobile |
| --- | --- |
| [![Page publique sur ordinateur avec paysage et boutons de liens](docs/images/desktop.jpg)](docs/images/desktop.jpg) | [![Les cinq liens sur un écran de téléphone](docs/images/mobile.jpg)](docs/images/mobile.jpg) |

Ouvre une capture pour la voir en pleine taille. Le profil de Lucas Morel et les statistiques sont fictifs.

### Administration

Change les photos, les textes et le fond. Choisis parmi 1 530 icônes Phosphor, réorganise les liens et mets en avant un ou plusieurs boutons. Clique sur **Enregistrer** pour publier tes modifications.

![Éditeur du profil à gauche et aperçu de la page à droite](docs/images/admin.jpg)

### Statistiques

Le tableau de bord affiche les visiteurs estimés, les visites, les vues et les clics sur 1, 7, 30 ou 90 jours. Le tableau **Trajets** relie chaque provenance aux liens ouverts. Un clic indique que le visiteur a activé le lien. La suite de son activité sur le site de destination reste inconnue.

![Statistiques de démonstration sur sept jours, avec activité quotidienne, provenances et appareils](docs/images/stats.jpg)

Pour distinguer les visites depuis ta signature de celles de tes réseaux sociaux, génère une adresse par emplacement dans **Statistiques → Identifier une provenance**. Par exemple, utilise `https://links.example.com/?utm_source=signature-mail`. Sans ce paramètre, Links lit le domaine d’origine si le navigateur le fournit.

Les statistiques sont enregistrées dans SQLite. Le navigateur conserve un identifiant aléatoire pendant 90 jours. Une visite prend fin après 30 minutes d’inactivité. Les événements de plus de 90 jours sont supprimés lors de la collecte ou de la consultation des statistiques.

## Déploiement sur une VM Freebox

Le lanceur s’exécute sur le Mac. Il transfère les sources par SSH, construit l’image sur la VM Linux et vérifie que Nginx Proxy Manager peut joindre la page et l’administration. Docker s’exécute sur la VM.

### 1. Préparer la VM et le proxy

- Installe Docker et Docker Compose v2 sur la VM. Le compte SSH doit pouvoir utiliser `docker` ou `sudo -n docker`.
- Vérifie que le conteneur `nginx-proxy-manager` dispose de `curl` et appartient au réseau Docker externe `proxy`. Au besoin, crée le réseau avec `docker network create proxy` et rattache le conteneur avec `docker network connect proxy nginx-proxy-manager`.
- Fais pointer ton nom DNS vers le proxy. Dans **Proxy Hosts**, utilise les réglages ci-dessous pour l’ensemble du site.

| Champ Nginx Proxy Manager | Valeur |
| --- | --- |
| Domain Names | Ton domaine public, par exemple `links.example.com` |
| Scheme | `https` |
| Forward Hostname / IP | `links` |
| Forward Port | **8195** |
| SSL | Certificat valide pour le domaine public et **Force SSL** |

Le port 8195 est accessible sur le réseau Docker `proxy`. Le conteneur génère son certificat interne autosigné au démarrage. Si le proxy vérifie le certificat amont, il faut lui faire approuver ce certificat. Pour les photos volumineuses, règle la limite du proxy à `client_max_body_size 12m;` si tu rencontres une erreur 413.

### 2. Configurer le Mac

Depuis le dossier du projet, crée le fichier local au premier lancement.

```bash
cp -n .env.example .env
chmod 600 .env
```

Ouvre `.env` et remplace les exemples. Utilise une ligne par variable, sans guillemets ni espaces autour du signe égal.

| Variable | Valeur attendue |
| --- | --- |
| `LINKS_HOST` | Domaine public en minuscules, sans `https://`, port ni barre finale |
| `VM_HOST` | Adresse IPv4 ou nom DNS de la VM |
| `VM_USER` | Compte SSH sur la VM |
| `SSH_KEY` | Chemin de la clé privée sur le Mac, absolu ou relatif au dossier personnel, par exemple `.ssh/id_ed25519` |

Connecte-toi une première fois à la VM en SSH pour vérifier son empreinte et l’enregistrer dans les hôtes connus. Le lanceur exige une clé d’hôte déjà connue et une authentification par clé SSH. Il conserve les paramètres SSH sur le Mac et écrit uniquement `LINKS_HOST` dans le fichier de configuration de chaque version sur la VM.

### 3. Lancer le déploiement

Double-clique sur **Deploy-Freebox.command** dans le Finder ou exécute la commande suivante.

```bash
./Deploy-Freebox.command
```

Le lanceur installe les versions sous `~/links/releases/` et fait pointer `~/links/current` vers la version validée. À la première installation, il vérifie que le dossier, le conteneur `links` et le volume `links-data` sont disponibles. Garde le Terminal ouvert pour récupérer le code d’activation.

## Déploiement direct avec Docker Compose

Pour installer Links directement depuis un hôte Docker, utilise le même réseau et le même proxy. Copie `.env.example` dans `.env` et renseigne uniquement `LINKS_HOST`. Depuis le dossier du projet sur l’hôte, lance les commandes suivantes.

```bash
docker compose config -q
docker compose up -d --build --wait
docker compose exec -T -u www-data links php bin/setup.php
```

Composer installe les dépendances PHP pendant la construction de l’image. Les fichiers de configuration SSH et les captures du README sont exclus de l’image.

## Première connexion

1. Ouvre l’adresse affichée par le Terminal, par exemple `https://links.example.com/?admin`, sur ton iPhone.
2. Saisis le code à usage unique dans les **10 minutes** et sélectionne **Activer ma clé d’accès**.
3. Valide la création de la clé avec Face ID ou le déverrouillage proposé par ton appareil. Aux connexions suivantes, utilise la clé enregistrée sur ce domaine.
4. Remplace le profil et les liens de démonstration, enregistre puis vérifie la page publique à la racine du domaine.

Si le code expire avant l’inscription, relance la commande ci-dessous sur la VM, depuis `~/links/current` pour le lanceur Freebox ou depuis le dossier contenant `compose.yaml` pour une installation directe.

```bash
docker compose exec -T -u www-data links php bin/setup.php
```

Si tu as perdu la clé ou changé de domaine, la commande suivante révoque la clé existante et génère un nouveau code d’activation. Les sessions associées à l’ancienne clé perdent leur accès.

```bash
docker compose exec -T -u www-data links php bin/setup.php reset
```

## Sauvegarde et mises à jour

Le volume **`links-data`**, monté sous `/data`, contient le profil et ses images (`profile.json`), la clé publique d’administration (`admin.sqlite`) et les événements (`traffic.sqlite`). Sauvegarde ce volume avant toute migration. Pour une copie cohérente, arrête le service avec `docker compose stop links`, sauvegarde le volume puis relance-le avec `docker compose start links`.

Pour mettre à jour le site, relance le lanceur depuis le Mac ou exécute `docker compose up -d --build --wait` pour une installation directe. Le volume persiste entre les versions. La commande `docker compose down -v` supprime les données.

## Publication du code

Versionne [.env.example](.env.example), `composer.json` et `composer.lock`. Avant de publier, vérifie les fichiers préparés avec `git diff --cached --name-only`. Conserve les données, les sauvegardes et les fichiers d’accès en dehors du dépôt.

Les icônes et la police sont servies localement. Les licences de [Phosphor](public/assets/fonts/PHOSPHOR-LICENSE.txt) et de [DM Sans](public/assets/fonts/DM-LICENSE.txt) accompagnent les fichiers. L’authentification utilise [lbuchs/WebAuthn](https://github.com/lbuchs/WebAuthn).
