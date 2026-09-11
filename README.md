# Lot 0 — Installation du socle technique

Suis ces étapes dans l'ordre, sur ta machine (pas dans le chat). Dis-moi le résultat de
chaque étape avant de passer à la suivante.

## Étape 1 — Vérifier Docker

```bash
docker --version
docker compose version
```

Les deux commandes doivent répondre avec un numéro de version. Si l'une échoue,
Docker Desktop n'est pas démarré.

## Étape 2 — Placer les fichiers

Décompresse l'archive fournie dans un dossier de travail, par exemple :

```bash
mkdir -p ~/projets/mooc-pftmh
cd ~/projets/mooc-pftmh
# décompresse ici le contenu de l'archive reçue
git init
```

## Étape 3 — Configurer les secrets

```bash
cp .env.example .env
```

Ouvre `.env` et remplace les deux mots de passe par des valeurs réelles (pas besoin de
les retenir par cœur, ils resteront dans ce fichier local, jamais versionné).

## Étape 4 — Récupérer le code source de Moodle 4.5 LTS

C'est la branche exacte citée dans le plan d'action : `MOODLE_405_STABLE`.

```bash
git clone --branch MOODLE_405_STABLE --depth 1 https://github.com/moodle/moodle.git moodle
```

*(Le dépôt GitHub officiel de Moodle est un miroir exact de git.moodle.org — même code,
même branche.)*

## Étape 5 — Créer le dossier de données Moodle

Ce dossier doit être **en dehors** du dossier `moodle/` servi par le web, pour des
raisons de sécurité (c'est déjà le cas ici, au même niveau).

```bash
mkdir moodledata
```

## Étape 6 — Construire les images

```bash
docker compose build
```

Ça peut prendre quelques minutes la première fois (installation des extensions PHP).

## Étape 7 — Démarrer la pile

```bash
docker compose up -d
```

## Étape 8 — Vérifier que tout tourne

```bash
docker compose ps
```

Tu dois voir 4 conteneurs à l'état `Up` : `mooc_nginx`, `mooc_php`, `mooc_cron`,
`mooc_mysql`.

## Étape 9 — Lancer l'installation Moodle

Ouvre ton navigateur sur :

```
http://localhost:8080
```

L'assistant d'installation Moodle doit se lancer. Aux étapes de configuration de la
base de données, utilise :

- **Hôte** : `mysql` *(le nom du service Docker, pas `localhost`)*
- **Nom de la base** : la valeur de `MYSQL_DATABASE` dans ton `.env`
- **Utilisateur** : la valeur de `MYSQL_USER`
- **Mot de passe** : la valeur de `MYSQL_PASSWORD`
- **Préfixe des tables** : `mdl_`

Dis-moi ce que tu obtiens à cette étape — en particulier la page de vérification du
serveur (elle doit être quasiment toute verte, vu que les extensions et réglages ont été
préparés à l'avance).
