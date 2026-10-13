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
BACKUP_PASSPHRASE=<phrase secrète longue, conservée hors du serveur>
BACKUP_DESTINATION_DISTANTE=<dossier de copie hors VPS, ou vide>
```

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

Le renouvellement est ensuite automatique (service `certbot` de la pile, toutes les 12 h).

## 7. Démarrer la plateforme

```bash
docker compose -f docker-compose.prod.yml up -d
docker compose -f docker-compose.prod.yml ps   # 6 services « Up »
```

## 8. Installer les données

**Cas normal : reprise de la plateforme construite en local.**

Sur le poste de développement :

```bash
bash scripts/sauvegarde.sh
scp sauvegardes/pftmh-<horodatage>* <utilisateur>@<ip-vps>:~/sambelconsulting-mooc/mooc-pftmh-docker/sauvegardes/
```

Sur le VPS :

```bash
COMPOSE="docker compose -f docker-compose.prod.yml" \
  bash scripts/restauration.sh sauvegardes/pftmh-<horodatage>
```

Puis mettre l'adresse du site à jour dans la base (elle vient de `localhost:8080`) :

```bash
docker compose -f docker-compose.prod.yml exec php \
  php /var/www/moodle/admin/cli/cfg.php --name=wwwroot --set=https://mooc-sambelconsulting.com
docker compose -f docker-compose.prod.yml exec php \
  php /var/www/moodle/admin/cli/purge_caches.php
```

**Cas d'une installation vierge** (sans reprise) : `admin/cli/install_database.php`, puis
rejouer dans l'ordre les scripts des lots 2 à 6 (voir README).

## 9. Vérifications avant ouverture

| Vérification | Comment | Attendu |
|---|---|---|
| Site en HTTPS | `https://mooc-sambelconsulting.com` | Page d'accueil, cadenas valide |
| Redirection | `http://mooc-sambelconsulting.com` | Redirigé vers HTTPS |
| Certificat | https://www.ssllabs.com/ssltest/ | Note A ou A+ |
| Connexion | Compte administrateur | Tableau de bord |
| **E-mail réel** | Créer un compte de test avec une **vraie adresse** | Message reçu, **hors spam** |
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

## 10. Sauvegardes automatiques

Sauvegarde toutes les nuits à 3 h, avec journal :

```bash
crontab -e
```

```
0 3 * * * cd /home/<utilisateur>/sambelconsulting-mooc/mooc-pftmh-docker && bash scripts/sauvegarde.sh >> /var/log/pftmh-sauvegarde.log 2>&1
```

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

Sont supprimés : les comptes de test et les 30 apprenants fictifs, les cours `TEST-LOT3` et
`TEST-CERTIF` avec leurs badges et attestations, et les cohortes de test.

## 12. Mettre à jour la plateforme

Toute modification (nouveau plugin, nouvelle version de Moodle, correctif) suit le même chemin :

```bash
bash scripts/sauvegarde.sh                                   # 1. sauvegarder d'abord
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
