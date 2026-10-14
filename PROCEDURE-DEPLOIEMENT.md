# Procédure de déploiement — Plateforme MOOC PFTMH

Installation de la plateforme sur le VPS, pas à pas. Écrite au lot 6, à dérouler au lot 9.

**Durée** : environ 3 heures la première fois, dont 1 heure d'attente (DNS, construction des
images). La restauration des données elle-même prend moins de 5 minutes (testée : 2 min 25 s).

**Avant de commencer, il faut** :

| Élément | Détail | Qui |
|---|---|---|
| VPS | 4 cœurs, 8 Go de RAM, 100 Go de disque, Ubuntu 22.04 ou 24.04, adresse IP fixe | Sambel (commande) |
| Accès | Connexion SSH avec clé, compte administrateur (`sudo`) | Fournisseur du VPS |
| Domaine | `mooc-sambelconsulting.com` acheté, avec accès à la zone DNS | Sambel |
| E-mails | Compte Amazon SES **sorti du bac à sable**, domaine vérifié (SPF et DKIM), identifiants SMTP | Sambel |
| Sauvegarde | Sauvegarde de la plateforme locale, faite juste avant le déploiement | Équipe technique |
| Secrets | Mots de passe de la base et phrase secrète des sauvegardes, conservés hors du serveur | Équipe technique |

---

## 1. Préparer le serveur

Connexion en SSH, puis :

```bash
# Mises à jour et fuseau horaire du Niger
sudo apt update && sudo apt upgrade -y
sudo timedatectl set-timezone Africa/Niamey

# Mises à jour de sécurité automatiques (caractéristiques MOOC §3.1)
sudo apt install -y unattended-upgrades
sudo dpkg-reconfigure --priority=low unattended-upgrades

# Pare-feu : seuls SSH, HTTP et HTTPS sont ouverts
sudo apt install -y ufw
sudo ufw allow OpenSSH
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw --force enable
```

**Sécuriser l'accès SSH** (`/etc/ssh/sshd_config`) : `PasswordAuthentication no`,
`PermitRootLogin no`, puis `sudo systemctl restart ssh`. Vérifier qu'une **deuxième session SSH
fonctionne** avant de fermer la première.

Facultatif : changer le port SSH (`Port 2222` par exemple) réduit le bruit des tentatives
automatiques. Dans ce cas, ouvrir ce port dans le pare-feu (`sudo ufw allow 2222/tcp`) **avant**
de redémarrer SSH, puis fermer le 22 (`sudo ufw delete allow OpenSSH`).

## 2. Installer Docker

```bash
curl -fsSL https://get.docker.com | sudo sh
sudo usermod -aG docker "$USER"   # se déconnecter/reconnecter ensuite
docker --version && docker compose version
```

## 3. Pointer le domaine vers le serveur

Dans la zone DNS du domaine, créer un enregistrement **A** : `mooc-sambelconsulting.com` →
adresse IP du VPS. Attendre la propagation, puis vérifier depuis le serveur :

```bash
dig +short mooc-sambelconsulting.com   # doit renvoyer l'IP du VPS
```

**Le certificat HTTPS ne peut pas être délivré avant que cette vérification réussisse.**

## 4. Récupérer le projet et écrire la configuration

```bash
git clone https://github.com/Yacinefall2/sambelconsulting-mooc.git
cd sambelconsulting-mooc/mooc-pftmh-docker
cp .env.example .env
nano .env
```

Valeurs à renseigner dans `.env` (les autres gardent leur valeur par défaut) :

```
MOODLE_ENV=prod
MYSQL_ROOT_PASSWORD=<mot de passe long, généré>
MYSQL_PASSWORD=<mot de passe long, généré>
MOODLE_WWWROOT=https://mooc-sambelconsulting.com
MOODLE_DOMAINE=mooc-sambelconsulting.com
MOODLE_DIRPERMS=02770
MYSQL_INNODB_BUFFER_POOL=2G
MOODLE_SMTP_HOSTS=email-smtp.<region>.amazonaws.com:587
MOODLE_SMTP_SECURE=tls
MOODLE_SMTP_USER=<identifiant SES>
MOODLE_SMTP_PASS=<mot de passe SES>
MOODLE_NOREPLY_ADDRESS=noreply@mooc-sambelconsulting.com
MOODLE_XSENDFILE=1
IMAGE_TAG=<date du déploiement, par exemple 2026-11-15>
BACKUP_PASSPHRASE=<phrase secrète longue, conservée hors du serveur>
BACKUP_DESTINATION_DISTANTE=<copie hors VPS, obligatoire : utilisateur@serveur:/chemin>
```

- `MOODLE_XSENDFILE=1` : les fichiers (vidéos, PDF) sont servis directement par Nginx, sans
  occuper PHP. **À vérifier après le démarrage** : ouvrir un PDF d'un module et une attestation.
- `IMAGE_TAG` : une étiquette par déploiement permet de revenir aux images précédentes (étape 12).
- `BACKUP_DESTINATION_DISTANTE` : en production, la sauvegarde sort en erreur si elle est vide.

Le projet Docker s'appelle `mooc-pftmh-docker` quel que soit le dossier du clone (fixé dans
`docker-compose.prod.yml`) : les noms de volumes de l'étape 6 restent valables.

```bash
chmod 600 .env   # lisible seulement par son propriétaire
```

## 5. Construire les images

```bash
docker compose -f docker-compose.prod.yml build   # 10 à 20 minutes
```

Les images contiennent Moodle à la version figée et les 5 plugins : rien à installer à la main.

## 6. Obtenir le certificat HTTPS

Le modèle Nginx exige le certificat au démarrage : on l'obtient d'abord avec un serveur
temporaire.

```bash
# Serveur temporaire pour la validation Let's Encrypt
docker run --rm -d --name certbot-temp -p 80:80 \
  -v "$PWD/certbot-www:/usr/share/nginx/html" nginx:1.24

docker run --rm -v mooc-pftmh-docker_letsencrypt:/etc/letsencrypt \
  -v "$PWD/certbot-www:/var/www/certbot" certbot/certbot:v3.0.1 certonly --webroot \
  -w /var/www/certbot -d mooc-sambelconsulting.com \
  --email <adresse d'administration> --agree-tos --no-eff-email

docker stop certbot-temp
```

Le renouvellement est ensuite automatique (service `certbot` de la pile, toutes les 12 h). Nginx
doit être rechargé pour prendre le nouveau certificat : c'est la tâche cron de l'étape 10.

## 7. Démarrer la plateforme

```bash
docker compose -f docker-compose.prod.yml up -d
docker compose -f docker-compose.prod.yml ps   # 6 services « Up »
```

## 8. Installer les données

**Cas normal : reprise de la plateforme construite en local.**

Sur le poste de développement, **après avoir effacé les traces de test** (étape 9, « Après les
tests ») — sinon elles partent en production avec la sauvegarde :

```bash
bash scripts/sauvegarde.sh
scp sauvegardes/pftmh-<horodatage>* <utilisateur>@<ip-vps>:~/sambelconsulting-mooc/mooc-pftmh-docker/sauvegardes/
```

Sur le VPS :

```bash
COMPOSE="docker compose -f docker-compose.prod.yml" \
  bash scripts/restauration.sh sauvegardes/pftmh-<horodatage>
```

Mettre tout de suite le site en **maintenance** : il ne doit pas être ouvert avant les
vérifications de l'étape 9.

```bash
docker compose -f docker-compose.prod.yml exec php \
  php /var/www/moodle/admin/cli/maintenance.php --enable
```

L'adresse du site vient de `MOODLE_WWWROOT` (fichier `.env`), pas de la base. En revanche, la base
contient des liens écrits en dur vers `http://localhost:8080` (page d'accueil, badges…) : on les
remplace, puis on régénère la page d'accueil.

```bash
docker compose -f docker-compose.prod.yml exec php \
  php /var/www/moodle/admin/tool/replace/cli/replace.php --non-interactive \
  --search=http://localhost:8080 --replace=https://mooc-sambelconsulting.com
docker compose -f docker-compose.prod.yml exec php \
  php /var/www/scripts/lot5-identite-visuelle.php
docker compose -f docker-compose.prod.yml exec php \
  php /var/www/moodle/admin/cli/purge_caches.php
```

**Cas d'une installation vierge** (sans reprise) : `admin/cli/install_database.php`, puis
rejouer dans l'ordre les scripts des lots 2 à 8, dans l'ordre donné par le README. La cohorte
« Tous les Apprenants » est créée par `lot2-cohorte-apprenants.php`, à lancer avant le lot 7.

## 9. Vérifications avant ouverture

| Vérification | Comment | Attendu |
|---|---|---|
| Site en HTTPS | `https://mooc-sambelconsulting.com` | Page d'accueil, cadenas valide |
| Redirection | `http://mooc-sambelconsulting.com` | Redirigé vers HTTPS |
| Certificat | https://www.ssllabs.com/ssltest/ | Note A ou A+ |
| Connexion | Compte administrateur | Tableau de bord |
| **E-mail réel** | Importer (étape 11 bis) un compte de test avec une **vraie adresse** et un identifiant en `.test` (ex. `verif.test`), pour qu'il soit supprimé à l'étape 11 | Message avec identifiants reçu, **hors spam** |
| Fichiers servis par Nginx | Ouvrir un PDF d'un module et télécharger une attestation | Le fichier s'ouvre (sinon remettre `MOODLE_XSENDFILE=` vide) |
| Sécurité du compte | `php /var/www/scripts/lot6-securite.php` | Verrouillage après 10 échecs ; **aucun administrateur nommé « admin »** |
| Adresses de contact | Administration → Serveur → Support ; profil de l'administrateur | Adresse de support du programme, pas une adresse personnelle |
| Création de compte fermée | Ouvrir `/login/signup.php` | Renvoi vers la page de connexion (reCAPTCHA inutile tant que l'inscription en ligne reste fermée) |
| Attestation | Ouvrir une attestation, scanner son QR code | Page « Vérifié » |
| Application mobile | Appli Moodle → saisir l'adresse du site | Connexion et cours visibles |
| Santé du site | Administration → Rapports → Vérifications de sécurité | Aucun problème grave |
| Notifications mobiles | Administration → Mobile → enregistrer le site sur moodle.net | Site enregistré |

### Visibilité des modules : elle suit le contenu

Décision du 13/10/2026 : **un module n'est ouvert aux apprenants qu'une fois ses contenus
intégrés.** Un apprenant ne doit jamais tomber sur un module vide.

```bash
docker compose -f docker-compose.prod.yml exec php \
  php /var/www/scripts/lot7-visibilite-cours.php                  # état actuel
docker compose -f docker-compose.prod.yml exec php \
  php /var/www/scripts/lot7-visibilite-cours.php --selon-contenu  # ouvre les modules remplis
```

À relancer **après chaque intégration de contenu**. Un module est considéré comme rempli dès qu'il
contient au moins une activité pédagogique — page, quiz, devoir, livre, leçon, fichier ou lien.
Le forum d'annonces, l'attestation et les étiquettes d'emplacement réservé ne comptent pas : ils
sont posés par la structure, pas par les contenus.

Les modules de formation de formateurs (catégorie `PFTMH-MFF`) restent cachés en toutes
circonstances : ils ne s'adressent pas aux techniciens.

### Après les tests, avant l'ouverture

Les tests du parcours apprenant laissent des traces dans la base — tentatives, notes, achèvements,
badges délivrés aux comptes de test. Elles doivent être effacées **module par module** avant
l'ouverture :

```bash
docker compose -f docker-compose.prod.yml exec php \
  php /var/www/scripts/lot8-test-parcours.php M01 apprenant.test --nettoyer
```

La suppression des comptes de test eux-mêmes est traitée à l'étape 11.

### Ouverture

Une fois toutes les vérifications faites et les données de test supprimées (étape 11) :

```bash
docker compose -f docker-compose.prod.yml exec php \
  php /var/www/moodle/admin/cli/maintenance.php --disable
```

## 10. Sauvegardes automatiques

Sauvegarde toutes les nuits à 3 h, avec journal, et rechargement de Nginx chaque nuit pour qu'il
prenne le certificat HTTPS renouvelé :

```bash
crontab -e
```

```
0 3 * * * cd /home/<utilisateur>/sambelconsulting-mooc/mooc-pftmh-docker && COMPOSE="docker compose -f docker-compose.prod.yml" bash scripts/sauvegarde.sh >> /home/<utilisateur>/pftmh-sauvegarde.log 2>&1
30 4 * * * docker exec mooc_nginx nginx -s reload
```

- `COMPOSE=…` est indispensable : sans lui, le script vise la pile de développement.
- Le journal est dans le dossier personnel : l'utilisateur n'a pas le droit d'écrire dans
  `/var/log`.
- La copie hors du serveur (`BACKUP_DESTINATION_DISTANTE`) passe par `rsync` : la clé SSH de
  l'utilisateur doit être acceptée par le serveur distant, sans mot de passe. Le lendemain,
  vérifier dans le journal la ligne « copie terminée ».

**Vérifier une fois par mois** que la restauration fonctionne, sur une copie, et **conserver la
phrase secrète hors du serveur** : sans elle, les sauvegardes sont illisibles.

## 11. Supprimer les données de test

Avant l'ouverture aux apprenants :

```bash
docker compose -f docker-compose.prod.yml exec php \
  php /var/www/scripts/lot6-supprimer-donnees-test.php            # liste ce qui sera supprimé
docker compose -f docker-compose.prod.yml exec php \
  php /var/www/scripts/lot6-supprimer-donnees-test.php --confirmer
```

Sont supprimés : les comptes de test (identifiant en `.test`) et les 30 apprenants fictifs, avec
leurs traces dans les vrais modules (tentatives, achèvements, badges, attestations) ; les cours
`TEST-LOT3` et `TEST-CERTIF` avec leurs badges et attestations ; le badge de site de test ; les
cohortes de test ; l'inscription du gabarit par la cohorte « Tous les Apprenants » (sinon chaque
apprenant serait inscrit au cours modèle).

## 11 bis. Inscrire les admis

Décision du 14/10/2026, conforme au catalogue (p. 11) : seuls les candidats retenus par le comité
de sélection ont un compte. La création de compte en ligne est **fermée** ; l'équipe importe la
liste des admis à chaque session.

1. Préparer un fichier CSV (UTF-8, séparateur virgule) à partir de la liste du comité :

   ```
   username,firstname,lastname,email,profile_field_categorieprofessionnelle,cohort1
   imoussa,Issa,Moussa,issa.moussa@exemple.ne,<catégorie exacte de la liste>,tous-apprenants
   ```

   `cohort1=tous-apprenants` ouvre les modules. Une cohorte de session (colonne `cohort2`) pourra
   s'ajouter quand les sessions seront définies. Si la catégorie professionnelle est absente,
   l'admis la choisit lui-même à sa première connexion.
2. Administration › Utilisateurs › **Importer des utilisateurs**, ou en ligne de commande :

   ```bash
   docker compose -f docker-compose.prod.yml exec php \
     php /var/www/moodle/admin/tool/uploaduser/cli/uploaduser.php \
     --file=/var/www/sauvegardes/admis-session-1.csv --delimiter_name=comma --uupasswordnew=1
   ```

3. Chaque admis reçoit par e-mail son identifiant et un mot de passe provisoire (envoyé par le
   cron dans la minute), qu'il doit changer à la première connexion.

Testé en local le 14/10/2026 avec un compte fictif : e-mail reçu, changement du mot de passe
imposé, profil à compléter, M01 et le cours de certification visibles. L'adresse
`/login/signup.php` renvoie vers la page de connexion (Nginx).

## 12. Mettre à jour la plateforme

Toute modification (nouveau plugin, nouvelle version de Moodle, correctif) suit le même chemin :

```bash
COMPOSE="docker compose -f docker-compose.prod.yml" \
  bash scripts/sauvegarde.sh                                 # 1. sauvegarder d'abord
git pull                                                      # 2. récupérer le code
docker compose -f docker-compose.prod.yml build               # 3. reconstruire les images
docker compose -f docker-compose.prod.yml up -d               # 4. redémarrer
docker compose -f docker-compose.prod.yml exec php \
  php /var/www/moodle/admin/cli/upgrade.php --non-interactive  # 5. mettre la base à jour
```

**Revenir en arrière** : remettre l'étiquette d'image précédente (`IMAGE_TAG` dans `.env`),
redémarrer, et restaurer la sauvegarde de l'étape 1 si la base a changé.

## 13. Exploitation courante

```bash
docker compose -f docker-compose.prod.yml ps                 # état des services
docker compose -f docker-compose.prod.yml logs -f --tail=100 # journaux en direct
docker compose -f docker-compose.prod.yml exec php \
  php /var/www/moodle/admin/cli/cron.php                     # forcer le cron
df -h && free -m                                             # disque et mémoire
```

Les journaux sont limités à 50 Mo par service (10 Mo × 5 fichiers) : pas de saturation du disque.

---

## Ce qui reste hors de cette procédure

| Sujet | Où | Quand |
|---|---|---|
| Serveur BigBlueButton (classes virtuelles) | Serveur dédié, adresse à renseigner dans Moodle | Lot 10 |
| Audit d'accessibilité complet, test de charge | Sur le serveur, avec de vrais contenus | Lot 11 |
| Environnement de recette (copie pour les mises à jour) | Deuxième VPS ou sous-domaine | Lot 12 |
| Supervision (disponibilité > 99 %) | Service externe de surveillance | Lots 11 et 12 |
