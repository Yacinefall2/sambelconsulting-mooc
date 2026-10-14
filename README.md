# Plateforme MOOC Biomédicale — ENABEL / Sambel Consulting

Moodle 4.5 LTS conteneurisé : Nginx 1.24, PHP 8.2-FPM, MySQL 8, cron Moodle et SMTP de
test Mailpit. Environnement de développement local, identique à la future production.

- Suivi détaillé des installations et réglages : [JOURNAL-INSTALLATION.md](JOURNAL-INSTALLATION.md)
- Référence : plan d'action v5 (8 septembre 2026) et Cahier des charges MOOC Biomédical ENABEL (mai 2026)

## État d'avancement

| Lot | Contenu | État |
|---|---|---|
| 0 | Socle Docker / Moodle | ✅ Terminé |
| 1 | Architecture pédagogique | ✅ Terminé |
| 2 | Utilisateurs, rôles et permissions, cohortes, inscriptions, e-mails, réglages Niger | ✅ Terminé |
| 3 | Réglages des activités et de l'évaluation : vidéo, H5P, achèvement, notes sur 20, quiz, devoirs, modèles de questionnaires | ✅ Terminé |
| 4 | Certification et outils de session : attestations et certificat global avec QR code, badges, présences, Sharing Cart, BigBlueButton préparé | ✅ Terminé |
| 5 | Identité visuelle, tableaux de bord, accessibilité | ✅ Terminé |
| 6 | Préparation de la production : modes dev/production, HTTPS, Redis, sauvegardes chiffrées, application mobile, procédure de déploiement | ✅ Terminé |
| 7 | Création des cours : 31 modules, structure par thèmes, certification, ressources du catalogue | ✅ Terminé |
| 8 | Intégration des contenus : M01 écrit en module pilote, certificat global de fin de programme | En cours — 26 modules encore sans contenu |
| 9–12 | Déploiement et production (phase 3) | Après l'intégration des modules |

## Services

| Service | Conteneur | Rôle | Accès depuis le poste |
|---|---|---|---|
| `nginx` | `mooc_nginx` | Serveur web | http://localhost:8080 |
| `php` | `mooc_php` | PHP 8.2-FPM, exécute Moodle | — |
| `cron` | `mooc_cron` | Cron Moodle toutes les 60 s | — |
| `mysql` | `mooc_mysql` | MySQL 8.0, utf8mb4 | — (hôte `mysql` dans le réseau Docker) |
| `mailpit` | `mooc_mailpit` | SMTP de test (v1.31.1) : capte tous les e-mails, n'envoie rien sur Internet, messages conservés dans le volume `mailpit_data` | http://localhost:8025 |

## Arborescence

```
docker-compose.yml       pile Docker
docker/php/              Dockerfile et php.ini
docker/nginx/            configuration Nginx
scripts/                 scripts CLI de configuration Moodle (montés dans mooc_php)
plugins/                 plugins Moodle maison (local_pftmh), copiés dans moodle/ par installer-plugins.sh
assets/                  logos, badges, fonds d'attestation et leurs sources (montés dans mooc_php)
sauvegardes/             sauvegardes chiffrées produites par scripts/sauvegarde.sh (non versionnées)
docker-compose.prod.yml  pile de production (VPS) : images figées, HTTPS, sans Mailpit
PROCEDURE-DEPLOIEMENT.md procédure de déploiement pas à pas sur le VPS
gabarits/                sauvegardes .mbz des gabarits de cours (versionnées)
.env.example             modèle des secrets → copier en .env (jamais versionné)
moodle/                  code Moodle 4.5 (cloné, non versionné)
moodledata/              données Moodle (non versionnées)
```

## Installation sur un poste vierge

Prérequis : Docker Desktop démarré (Windows 11 Pro avec WSL2, ou Linux) et Git.

> **Sous Windows : installer le projet dans WSL, pas dans `C:\Users\...`.**
>
> Docker lit les fichiers depuis Linux. Quand le projet est posé sur le disque Windows, chaque
> lecture traverse la frontière Windows/Linux : mesuré sur ce projet, lire les fichiers PHP d'un
> seul dossier de Moodle prend **22 s** depuis le disque Windows contre **0,33 s** depuis le
> disque d'Ubuntu, et la page d'accueil passe de **1 à 2 s** à **0,06 s**.
>
> Le projet vit donc dans `~/mooc-pftmh-docker-lot0/mooc-pftmh-docker` sous Ubuntu (WSL 2).
> On l'ouvre dans l'explorateur Windows par `\\wsl$\Ubuntu\home\<utilisateur>\...`, et dans
> VS Code avec l'extension « WSL ». Toutes les commandes de ce fichier se lancent depuis Ubuntu.

### 1. Vérifier Docker

```bash
docker --version
docker compose version
```

Les deux commandes doivent répondre avec un numéro de version.

### 2. Récupérer le dépôt

```bash
git clone <url-du-depot> mooc-pftmh-docker
cd mooc-pftmh-docker
```

### 3. Configurer les secrets

```bash
cp .env.example .env
```

Remplacer les deux mots de passe dans `.env` par des valeurs réelles. Ce fichier reste
local et n'est jamais versionné.

### 4. Récupérer le code source de Moodle 4.5 LTS

Branche imposée par le plan d'action : `MOODLE_405_STABLE`.

```bash
git clone --branch MOODLE_405_STABLE --depth 1 https://github.com/moodle/moodle.git moodle
```

Le dépôt GitHub officiel de Moodle est un miroir exact de git.moodle.org.

### 5. Créer le dossier de données Moodle

Il doit rester **en dehors** du dossier `moodle/` servi par le web.

```bash
mkdir moodledata
```

### 6. Construire et démarrer la pile

```bash
docker compose build
docker compose up -d
docker compose ps
```

La première construction prend quelques minutes (extensions PHP). Les 5 conteneurs
doivent être à l'état `Up` : `mooc_nginx`, `mooc_php`, `mooc_cron`, `mooc_mysql`,
`mooc_mailpit`.

### 7. Installer Moodle

Ouvrir http://localhost:8080 et suivre l'assistant. Paramètres de base de données :

- **Hôte** : `mysql` *(le nom du service Docker, pas `localhost`)*
- **Nom de la base** : valeur de `MYSQL_DATABASE` dans `.env`
- **Utilisateur** : valeur de `MYSQL_USER`
- **Mot de passe** : valeur de `MYSQL_PASSWORD`
- **Préfixe des tables** : `mdl_`

La page de vérification du serveur doit être entièrement verte : extensions et réglages
PHP sont déjà préparés.

### 8. Configurer l'envoi d'e-mails vers Mailpit

Administration du site › Serveur › Courriel › Configuration du courriel sortant :

- **Serveur SMTP** : `mailpit:1025`
- Sécurité SMTP et authentification : aucune

Les e-mails envoyés par Moodle apparaissent sur http://localhost:8025.

### 9. Restaurer le gabarit de module

Administration du site › Cours › Restaurer un cours, puis importer
`gabarits/gabarit-addie-v1-final-2026-09-15.mbz`.

### 10. Appliquer les réglages des lots 2 à 8 par script, dans cet ordre

```bash
docker exec mooc_php php /var/www/scripts/lot2-permissions-roles.php --dry-run   # prévisualiser
docker exec mooc_php php /var/www/scripts/lot2-permissions-roles.php             # permissions des rôles
docker exec mooc_php php /var/www/scripts/lot2-auto-inscription.php              # création de compte en ligne fermée (comptes des admis)
docker exec mooc_php php /var/www/scripts/lot2-nom-support.php                   # signature des e-mails : « L'équipe Sambel Consulting »
docker exec mooc_php php /var/www/scripts/reglages-niger.php                     # fuseau Africa/Niamey et pays par défaut Niger
docker exec mooc_php php /var/www/scripts/lot2-champ-categorie-professionnelle.php  # options = public cible du catalogue PFTMH
docker exec mooc_php php /var/www/scripts/lot3-reglages-activites-evaluation.php    # vidéo, achèvement, notes, quiz, devoirs
docker exec mooc_php php admin/cli/scheduled_task.php --execute='\core\task\h5p_get_content_types_task'  # types de contenu H5P (≈ 10 min)
docker exec mooc_php php /var/www/scripts/lot3-modeles-questionnaires.php           # modèles de questionnaires du catalogue
docker exec mooc_php bash /var/www/scripts/installer-plugins.sh                     # plugins additionnels (versions figées)
docker exec mooc_php php /var/www/scripts/lot4-certification.php                    # certificats, badges, présences, BigBlueButton
bash assets/sources/generer.sh    # (hôte) régénère badges et fonds, puis lot4-certification.php --recreer-modeles
docker exec mooc_php php /var/www/scripts/lot5-identite-visuelle.php                # thème, accueil, connexion, langues fr, haoussa, anglais
docker exec mooc_php php /var/www/scripts/lot5-tableaux-de-bord.php                 # tableau de bord commun, statistiques, rapports
docker exec mooc_php php /var/www/scripts/lot5-messages.php                         # messages de bienvenue, badges, certificats
docker exec mooc_php php /var/www/scripts/lot5-inscription.php                      # catégorie professionnelle à l'inscription
docker exec mooc_php php /var/www/scripts/lot6-cache-redis.php                      # caches Moodle dans Redis
docker exec mooc_php php /var/www/scripts/lot6-mobile.php                           # application mobile et hors ligne
docker exec mooc_php php /var/www/scripts/lot6-securite.php                         # verrouillage après 10 échecs de connexion
docker exec mooc_php php /var/www/scripts/lot2-cohorte-apprenants.php               # cohorte « Tous les Apprenants » (si absente)
docker exec mooc_php php /var/www/scripts/lot7-creation-cours.php                   # 31 cours, sections par thème
docker exec mooc_php php /var/www/scripts/lot7-certification-cours.php              # inscription par cohorte, validation, attestation, badge
docker exec mooc_php php /var/www/scripts/lot7-ressources-modules.php               # ressources du catalogue (section « Ressources »)
docker exec mooc_php php /var/www/scripts/lot7-tutoriels-emplacements.php           # emplacements réservés des 11 tutoriels
docker exec mooc_php php /var/www/scripts/lot8-contenu-module.php M01               # contenus d'un module (un appel par module rédigé)
docker exec mooc_php php /var/www/scripts/lot8-certificat-global.php                # certificat de fin de programme (27 modules)
docker exec mooc_php php /var/www/scripts/lot7-visibilite-cours.php --selon-contenu # n'ouvre que les modules qui ont du contenu
bash scripts/sauvegarde.sh          # (hôte) sauvegarde chiffrée : base + fichiers, rétention 30 jours
bash scripts/restauration.sh sauvegardes/pftmh-<horodatage>   # (hôte) restauration complète
```

Les autres réglages de l'interface (site, noms des rôles, cohortes, champ de profil,
méthodes d'inscription) sont décrits dans [JOURNAL-INSTALLATION.md](JOURNAL-INSTALLATION.md).

## Scripts de configuration

| Script | Rôle |
|---|---|
| `scripts/lot2-permissions-roles.php` | Retire gestion des comptes, inscriptions et droits d'accès aux rôles autres qu'Administrateur (cahier des charges §8.1) |
| `scripts/lot2-verifier-permissions.php` | Affiche la matrice des permissions par rôle |
| `scripts/lot2-auto-inscription.php` | Ferme la création de compte en ligne : comptes créés par l'équipe à partir de la liste des admis (décision du 14/10/2026) ; `--ouvrir` la rouvre |
| `scripts/lot2-nom-support.php` | Nom affiché en signature et comme expéditeur des e-mails (`--name=...`) |
| `scripts/reglages-niger.php` | Réglages régionaux : fuseau Africa/Niamey (comptes alignés dessus) et pays par défaut Niger |
| `scripts/lot2-champ-categorie-professionnelle.php` | Options du champ « Catégorie professionnelle » reprises du public cible du catalogue PFTMH |
| `scripts/lot3-reglages-activites-evaluation.php` | Lecteur Vimeo, achèvement par défaut, notes sur 20 en moyenne pondérée, quiz et devoirs par défaut |
| `scripts/lot3-modeles-questionnaires.php` | Cours caché « Modèles de la plateforme » et modèles de questionnaires du catalogue |
| `scripts/installer-plugins.sh` | Plugins additionnels en versions figées (certificat, présences, Sharing Cart, restriction par achèvement de cours) et plugin maison `local_pftmh` (accès automatique des apprenants aux modules) |
| `scripts/lot4-certification.php` | Certificats (envoi, vérification publique), badges, présences, BigBlueButton préparé, champs de cours, logos, modèles d'attestation et de certificat |
| `scripts/lot5-identite-visuelle.php` | Thème (couleurs, habillage `assets/theme/pftmh.scss`, logos), page d'accueil publique, page de connexion, langues français, haoussa et anglais |
| `scripts/lot5-tableaux-de-bord.php` | Tableau de bord commun, bloc « Statistiques du programme », rapports personnalisés exportables |
| `scripts/lot5-messages.php` | Messages de bienvenue, de badge et d'envoi des certificats (textes : `scripts/textes-messages-pftmh.php`) |
| `scripts/lot5-inscription.php` | Catégorie professionnelle obligatoire à l'inscription ; demandes de création de cours désactivées |
| `scripts/lot6-cache-redis.php` | Caches applicatifs de Moodle dans Redis (à rejouer après restauration) |
| `scripts/lot6-mobile.php` | Application mobile : services web et téléchargement hors ligne |
| `scripts/lot6-securite.php` | Verrouillage du compte après 10 échecs ; signale un administrateur nommé « admin » (et l'absence de reCAPTCHA si l'inscription est rouverte) |
| `scripts/lot6-supprimer-donnees-test.php` | Données de test (comptes, cours, badges, traces, inscription du gabarit) : liste, puis suppression avec `--confirmer` |
| `scripts/lot2-cohorte-apprenants.php` | Crée la cohorte « Tous les Apprenants » sur une installation vierge |
| `scripts/lot7-creation-cours.php` | 31 cours du catalogue : description, objectifs, compétences, sections par thème (`--verifier`) |
| `scripts/lot7-certification-cours.php` | Par cours : inscription par cohorte, critères de validation, attestation, badge (`--verifier`) |
| `scripts/lot7-ressources-modules.php` | Section « Ressources » : liens vérifiés, inventaire §10, bibliographie (`--verifier`) |
| `scripts/lot7-tutoriels-emplacements.php` | Étiquettes cachées réservant la place des 11 tutoriels (rattachements à confirmer) |
| `scripts/lot7-visibilite-cours.php` | Visibilité des modules : `--selon-contenu` n'ouvre que les modules remplis |
| `scripts/lot8-contenu-module.php` | Contenus d'un module depuis `scripts/contenu/<code>/` : pages, quiz, évaluation sommative (`--verifier`, `--reconstruire`) |
| `scripts/lot8-certificat-global.php` | Cours de certification, certificat global et badge « Certification PFTMH » |
| `scripts/lot8-test-parcours.php`, `scripts/lot8-test-certificat-global.php` | Tests de la certification d'un module et du certificat global, avec `--nettoyer` |
| `scripts/lot8-retirer-activite.php` | Retire une activité, sauf si un apprenant y a déjà travaillé |
| `scripts/sauvegarde.sh`, `scripts/restauration.sh` | Sauvegarde chiffrée AES-256 et restauration complète (testée : 2 min 25 s) |
| `scripts/audit-accessibilite.js` | Audit WCAG 2.1 A/AA (axe-core) des pages principales |
| `scripts/lot2-comptes-test-roles.php` | Crée un compte de test par rôle : `apprenant.test`, `tuteur.test`, `formateur.test`, `gestionnaire.test` (`--password=...`) |
| `scripts/sauvegarder-gabarit.php` | Sauvegarde `.mbz` d'un cours gabarit, sans utilisateurs (`--course=... --output=...`) |

Exemple — refaire la sauvegarde du gabarit après modification :

```bash
docker exec mooc_php php /var/www/scripts/sauvegarder-gabarit.php --course=GABARIT-ADDIE-01 --output=/var/www/moodledata/gabarit.mbz
docker cp mooc_php:/var/www/moodledata/gabarit.mbz gabarits/gabarit-addie-v1-final-AAAA-MM-JJ.mbz
```

## Commandes utiles

```bash
docker compose up -d              # démarrer
docker compose stop               # arrêter sans rien supprimer
docker compose ps                 # état des conteneurs
docker compose logs -f php        # journaux d'un service
docker exec -it mooc_php php admin/cli/purge_caches.php   # vider les caches Moodle
```

`docker compose down -v` supprime aussi le volume de la base : toutes les données Moodle
sont alors perdues.
