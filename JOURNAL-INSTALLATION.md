# Journal d'installation — Plateforme MOOC Biomédicale ENABEL / Sambel Consulting

Ce journal trace, composant par composant et lot par lot, ce qui est installé et
configuré, et sa correspondance avec les exigences du Cahier des charges MOOC Biomédical
ENABEL (mai 2026), des caractéristiques MOOC (juillet 2026) et du plan d'action (v5,
8 septembre 2026).

Les réglages faits dans l'interface Moodle ne sont pas dans Git (ils vivent dans la base
de données) : ce journal est leur seule trace écrite. Chaque entrée a été vérifiée dans la
base Moodle (`mdl_config_log`, `mdl_logstore_standard_log` et tables concernées).

## Avancement

| Lot | Contenu | État au 15/09/2026 |
|---|---|---|
| 0 | Socle technique reproductible | ✅ Terminé |
| 1 | Architecture pédagogique | ✅ Terminé |
| 2 | Utilisateurs, rôles, inscriptions | ✅ Terminé — voir « Points reportés du lot 2 » |
| 3A | Contenus de base (fichiers, vidéo, SCORM, achèvement) | ⏳ À faire |
| 4A | Évaluation native (questions, quiz, notes, devoirs) | ⏳ À faire |

---

## Lot 0 — Socle technique reproductible (10–11/09/2026)

| Composant | Version installée | Exigence du cahier des charges | Conforme |
|---|---|---|---|
| Serveur web | Nginx 1.24 (image officielle `nginx:1.24`) | Nginx 1.24.x | ✅ |
| Runtime | PHP 8.2-FPM (image officielle `php:8.2-fpm`) | PHP 8.2-FPM | ✅ |
| Base de données | MySQL 8.0 (image officielle `mysql:8.0`) | MySQL 8.x, utf8mb4, InnoDB | ✅ |
| LMS | Moodle 4.5 LTS, branche `MOODLE_405_STABLE` — installé : **4.5.13+ (Build 20260911)** | Moodle 4.5 LTS (support jusqu'à déc. 2027) | ✅ |
| Conteneurisation | Docker + Docker Compose | Décision D1 du plan d'action | ✅ |
| SMTP de test | Mailpit (`axllent/mailpit`) — ajouté au lot 2, voir plus bas | Plan d'action, lot 2 | ✅ |

### Réglages PHP appliqués (`docker/php/php.ini`)

| Réglage | Valeur | Exigence |
|---|---|---|
| `upload_max_filesize` | 512M | Cahier des charges §6.1 |
| `post_max_size` | 512M | Cohérent avec upload_max_filesize |
| `max_execution_time` | 300s | Cahier des charges §6.1 |
| `memory_limit` | 512M | Cahier des charges §6.1 |
| `opcache.enable` | 1 | Recommandé par la vérification serveur Moodle |
| `zend.exception_ignore_args` | On | Recommandé (sécurité) par la vérification serveur Moodle |
| `max_input_vars` | 5000 | Requis par la vérification serveur Moodle |
| `date.timezone` | Africa/Dakar | Fuseau des apprenants |

### Extensions PHP installées

mysqli, gd, intl, zip, xsl, soap, opcache, exif, sodium, mbstring, curl, xml, dom,
simplexml, iconv, ctype, fileinfo, filter, hash, json, tokenizer, pcre
(les six dernières sont incluses nativement dans l'image `php:8.2-fpm`).

### Base de données

- Moteur : InnoDB (par défaut sur MySQL 8)
- Jeu de caractères : `utf8mb4`
- Interclassement : `utf8mb4_unicode_ci`
- Préfixe des tables Moodle : `mdl_`

### Cron Moodle

Service dédié `cron`, dans le même environnement PHP que l'application, exécutant
`admin/cli/cron.php` toutes les 60 secondes. Sans ce service : aucun e-mail automatique,
aucun badge délivré, aucune sauvegarde planifiée — et l'absence est silencieuse (pas
d'erreur visible), d'où l'attention particulière à sa présence dès le Lot 0.
Vérifié le 15/09 : les tâches planifiées tournent chaque minute, aucune en échec.

### Installation web et réglages du site (11/09/2026)

| Heure | Réglage | Valeur |
|---|---|---|
| 09:50 | Installation Moodle (assistant web) | Base `moodle`, hôte `mysql`, préfixe `mdl_` |
| — | Nom complet du site | Plateforme de Formation et Certification Biomédicale — ENABEL / Groupe Sambel Consulting |
| — | Nom abrégé | MOOC-SAMBEL |
| — | Langue par défaut | Français (`fr`) |
| 10:03 | Filtres activés | Liens automatiques vers les activités, H5P, émoticônes, MathJax, multimédia, conversion des URL en liens |
| 10:23 | Éditeur TinyMCE | Extension `tiny_noautolink` désactivée |
| 11:03 | Fuseau horaire | Africa/Dakar |
| 11:03 | Auto-création de compte (`registerauth`) | Désactivée — **réactivée le 15/09**, voir lot 2 |
| 11:03 | Adresse de support | yacinefall@esp.sn |
| 15/09 | Nom de support (`supportname`) | « Admin Utilisateur » → **« L'équipe Sambel Consulting »** (`scripts/lot2-nom-support.php`) — signature et nom d'expéditeur des e-mails |
| 11:03 | Adresse d'expédition (`noreplyaddress`) | noreply@sambelconsulting-mooc.com |

Réglages par défaut conservés et utiles pour la suite : achèvement des cours activé (et
affichage des conditions), badges activés, outils d'accessibilité activés, services web et
application mobile désactivés (à activer au lot 7), thème Boost.

---

## Lot 1 — Architecture pédagogique (11/09/2026)

Correspondance avec le plan d'action : Parcours = catégorie, Module = cours,
Séquence = section, Activité = activité.

| Élément | Objet Moodle | Détail |
|---|---|---|
| Parcours | Catégorie « Maintenance des équipements biomédicaux » | Créée 12:17 |
| Module gabarit | Cours « Module 1 — Gabarit ADDIE » (`GABARIT-ADDIE-01`) | Format thématique, du 12/09/2026 au 12/09/2027, sections cachées invisibles pour les apprenants |
| Séquences | 7 sections ADDIE | Accueil, Objectifs, Présentation, Démonstration, Manipulation guidée, Quiz, Synthèse |
| Activités | 1 page par section (7 pages, du même nom que la section) + forum Annonces | Structure vide : chaque page contient « Contenu à venir » |

### Achèvement

- Achèvement d'activité : chaque page est **achevée à la consultation** (achèvement
  automatique, condition « voir »).
- Achèvement du cours : **toutes** les 7 pages doivent être achevées.
- Testé le 13/09 avec le compte administrateur : 7 pages consultées → cours marqué terminé
  à 18:23, notification « Cours terminé » générée.

### Gabarit versionné

| Date | Fichier | Détail |
|---|---|---|
| 11/09/2026 | `gabarit-addie-v1-final-2026-09-11.mbz` | Sauvegarde manuelle (4 essais entre 13:35 et 22:28). **Ne contenait aucun critère d'achèvement du cours** (`completion.xml` vide) — remplacée |
| 15/09/2026 | `gabarit-addie-v1-final-2026-09-15.mbz` | Correction de la faute « Contenue » dans 6 pages, puis sauvegarde par `scripts/sauvegarder-gabarit.php`. Mêmes options que la sauvegarde du 11/09 (sans utilisateurs), **7 critères d'achèvement du cours inclus** |

Options de sauvegarde : activités, blocs, fichiers, filtres et banque de questions ; ni
utilisateurs, ni attributions de rôles, ni badges, ni événements du calendrier, ni journaux.

Le 15/09, la catégorie par défaut « Catégorie 1 », vide, a été supprimée. La catégorie
« Maintenance des équipements biomédicaux » et le cours gabarit sont des éléments de test,
qui servent à produire le `.mbz`.

Critère de fin du plan d'action (« un module vide se crée en moins de 10 minutes, suivi
d'achèvement inclus ») : atteint par restauration du `.mbz`.

---

## Lot 2 — Utilisateurs, rôles et inscriptions (11–14/09/2026)

### Rôles

| Rôle Moodle (archétype) | Nom affiché | Exigence plan d'action |
|---|---|---|
| student | **Apprenant** | ✅ |
| editingteacher | **Formateur** | ✅ |
| teacher | **Tuteur** | ✅ |
| manager | Gestionnaire (nom par défaut) | ✅ |
| Administrateur du site | Compte `admin` | ✅ |

### Permissions (15/09/2026)

**Règle appliquée — uniquement ce qui est écrit dans les documents de référence :**

- Cahier des charges §8.1 : l'**Administrateur Moodle** (Sambel Consulting) a la charge de la
  « gestion utilisateurs, inscriptions, droits d'accès ». Ces trois prérogatives sont
  **retirées à tous les autres rôles**.
- Cahier des charges §8.1 et caractéristiques MOOC : les **Formateurs** animent les sessions
  live, corrigent les projets finaux, modèrent les forums, échangent par messagerie avec les
  apprenants et suivent complétion, scores et derniers accès. Tout cela est natif et conservé.
- **Tuteur** et **Gestionnaire** sont cités dans les caractéristiques MOOC sans description :
  leurs permissions natives sont conservées, hors les trois prérogatives de l'Administrateur.

Appliqué par `scripts/lot2-permissions-roles.php` (retrait d'autorisations au niveau du
site, aucune interdiction ajoutée, réversible par « Réinitialiser » dans la définition du
rôle) :

| Rôle | Permissions retirées |
|---|---|
| Formateur | 20 — inscriptions (`enrol/*:enrol`, `unenrol`, `config`, `manage`, `moodle/course:enrolconfig`) et attribution de rôles (`moodle/role:assign`, `moodle/role:safeoverride`) |
| Gestionnaire | 40 — inscriptions (idem), droits d'accès (`moodle/role:assign`, `role:manage`, `role:override`) et gestion des utilisateurs (`moodle/user:create`, `update`, `delete`, `editprofile`, `editmessageprofile`, `loginas`, `moodle/site:uploadusers`, `moodle/cohort:manage`, `cohort:assign`) |
| Tuteur, Apprenant | Aucune (n'avaient aucune de ces permissions ; « se désinscrire soi-même » conservé) |

**Vérification** par `scripts/lot2-verifier-permissions.php` (interroge `has_capability()`
pour un compte de test par rôle) :

| Capacité | Apprenant | Tuteur | Formateur | Gestionnaire |
|---|---|---|---|---|
| Voir les participants / envoyer des messages | ✅ | ✅ | ✅ | ✅ |
| Voir les e-mails des participants | — | ✅ | ✅ | ✅ |
| Modifier le cours et ses activités, sauvegarder, restaurer | — | — | ✅ | ✅ |
| Voir les activités cachées | — | ✅ | ✅ | ✅ |
| Inscrire / désinscrire, configurer les inscriptions | — | — | — | — |
| Attribuer des rôles, modifier les permissions | — | — | — | — |
| Rapports de progression et d'achèvement, journaux | — | ✅ | ✅ | ✅ |
| Valider ou forcer l'achèvement | — | ✅ | ✅ | ✅ |
| Voir toutes les notes, corriger les devoirs, résultats des quiz | — | ✅ | ✅ | ✅ |
| Modifier les notes du carnet | — | — | ✅ | ✅ |
| Recevoir les alertes d'inactivité | — | ✅ | ✅ | ✅ |
| Publier une annonce, modérer les forums | — | ✅ | ✅ | ✅ |
| Décerner un badge / créer un badge | — | ✅ / — | ✅ / ✅ | ✅ / ✅ |
| Créer, importer, modifier des comptes ; gérer les cohortes | — | — | — | — |
| Créer des cours et des catégories, rapports du site | — | — | — | ✅ |
| Définir les rôles, configurer le site | — | — | — | — |

Gestion des comptes, inscriptions et droits : **Administrateur du site uniquement**.

### Utilisateurs de test

- **30 apprenants fictifs** importés par CSV (Administration › Utilisateurs › Importer des
  utilisateurs) le 12/09 à 11:05. Comptes manuels, adresses `@exemple.local`, répartis dans
  les cohortes régionales via la colonne `cohort1`. Fichier source hors dépôt :
  `import-30-apprenants-test.csv`.
- **4 comptes de test, un par rôle** (15/09), créés par `scripts/lot2-comptes-test-roles.php` :
  `apprenant.test`, `tuteur.test`, `formateur.test` (inscrits au cours gabarit avec leur
  rôle) et `gestionnaire.test` (rôle attribué au niveau du site).
- `inscription.test` (15/09) : compte créé par le test de l'auto-inscription, voir ci-dessous.
- Tous ces comptes ne servent qu'aux tests et seront supprimés avant la production.

### Création de compte par l'apprenant (15/09/2026)

Caractéristiques MOOC, « Création de comptes » : « inscription manuelle, auto-inscription
ou import CSV par lot, activation par e-mail ».

| Réglage | Valeur |
|---|---|
| Méthode d'authentification | « Auto-inscription par courriel » (`auth_email`) — déjà activée |
| Création de compte (`registerauth`) | `email` — appliqué par `scripts/lot2-auto-inscription.php` (tracé dans le journal de configuration Moodle) |
| reCAPTCHA | Non activé |

Test de bout en bout (15/09, 10:46) : création du compte `inscription.test` (non confirmé)
→ e-mail « confirmation de l'ouverture du compte » reçu dans Mailpit, expédié par
`noreply@sambelconsulting-mooc.com` → lien de confirmation suivi → compte confirmé. Le lien
« Créer un compte » apparaît sur la page de connexion.

Les trois modes de création de compte prévus sont donc en place : manuel, import CSV,
auto-inscription avec activation par e-mail.

### Cohortes (contexte système)

| Cohorte | Identifiant | Membres |
|---|---|---|
| Dakar, Thies, Ziguinchor, Kaolack, SaintLouis, Tambacounda, Kolda, Fatick, Louga, Matam | identique au nom | 3 chacune |
| Tous les Apprenants | `tous-apprenants` | 30 |

### Méthodes d'inscription du cours gabarit

| Méthode | État | Réglages |
|---|---|---|
| Manuelle | Active | Rôle Apprenant, **message de bienvenue personnalisé** (Sambel Consulting / ENABEL), envoyé depuis l'adresse no-reply |
| Auto-inscription | Active | Rôle Apprenant, **clé d'inscription**, nouvelles inscriptions autorisées, message de bienvenue par défaut |
| Synchronisation de cohorte | Active | Cohorte « Tous les Apprenants » → rôle Apprenant, sans groupe |
| Accès anonyme | Désactivé | — |

Historique : le 12/09, une synchronisation par cohorte régionale (10 méthodes) ; le 14/09
à 10:09, remplacées par une synchronisation unique sur « Tous les Apprenants ». Les 30
apprenants sont inscrits au cours gabarit.

### Champ de profil personnalisé (14/09/2026, 09:33)

| Nom abrégé | Nom | Type | Options |
|---|---|---|---|
| `categorieprofessionnelle` | Catégorie professionnelle | Menu déroulant | Techniciens de laboratoire · Ingénieurs biomédicaux · Gestionnaires d'équipements · Personnels en reconversion |

Non obligatoire, non verrouillé, non affiché à l'inscription.

### E-mails

| Élément | Réglage |
|---|---|
| Serveur SMTP de test | **Mailpit** ajouté à `docker-compose.yml` le 13/09 (service `mailpit`, interface web sur http://localhost:8025) |
| SMTP Moodle (`smtphosts`) | `mailpit:1025` (13/09, 17:38), sans authentification ni chiffrement |
| Bienvenue | Message natif d'inscription manuelle personnalisé — testé le 13/09 (18:19) avec le compte `yacinefall` : **e-mail reçu** |
| Félicitations | Notification native « Cours terminé » — testée le 13/09 (18:23) avec le même compte : **e-mail reçu** |
| Rappels d'échéances | Natif : modèle Analytics « Échéances à venir » (actif par défaut) et notifications « échéance proche » des devoirs et quiz. Vérifiable au lot 4A, quand des activités auront des dates |
| Alerte d'inactivité | Natif : modèles Analytics « Pas d'accès depuis le début du cours » et « Pas d'accès récent » (actifs par défaut), adressés aux Tuteurs et Formateurs. Vérifiable un mois après le début d'un cours |

Mailpit capte **tous** les e-mails sortants, quel que soit le domaine du destinataire :
rien ne part sur Internet. Les 5 échecs d'envoi journalisés les 11 et 12/09 sont
antérieurs à sa mise en place.

Le 15/09 : version épinglée (`axllent/mailpit:v1.31.1` au lieu de `latest`, pour la
reproductibilité) et messages conservés dans le volume `mailpit_data` (auparavant perdus à
chaque redémarrage du conteneur).

La synchronisation de cohorte de Moodle 4.5 n'envoie pas de message de bienvenue : seule
l'inscription manuelle (ou l'import CSV avec colonne `course1`) en envoie un.

### Points reportés du lot 2

| Sujet | Décision |
|---|---|
| Cohortes « par district sanitaire » (plan d'action) | Cohortes de test par région conservées ; découpage à revoir avec les vrais utilisateurs |
| Rappels et alertes d'inactivité | Mécanismes natifs en place ; si insuffisants, solution avancée plus tard, conformément au principe « natif d'abord » |
| Champ « Catégorie professionnelle » | Non renseigné pour les comptes fictifs ; sera rempli à l'import des vrais apprenants |

---

## Versionnement Git

Versionnés dans Git : `docker-compose.yml`, `docker/`, `scripts/`, `.env.example`,
`.gitignore`, `gabarits/`, `README.md`, ce journal. Non versionnés (`.gitignore`) : `.env`
(secrets), `/moodle/` (code tiers, cloné séparément), `/moodledata/` (données, pas du code).

## Scripts de configuration (`scripts/`)

Monté en lecture seule dans le conteneur PHP (`/var/www/scripts`) depuis le 15/09. Ils
rendent rejouables, sur un poste vierge ou sur le serveur, les réglages faits par script.

| Script | Rôle |
|---|---|
| `lot2-permissions-roles.php` | Applique la règle des permissions du lot 2 (`--dry-run` pour prévisualiser) |
| `lot2-verifier-permissions.php` | Affiche la matrice des permissions par rôle (lecture seule) |
| `lot2-comptes-test-roles.php` | Crée les 4 comptes de test par rôle (`--password=...`) |
| `lot2-auto-inscription.php` | Active la création de compte par l'apprenant avec activation par e-mail |
| `lot2-nom-support.php` | Nom de support utilisé en signature des e-mails (`--name=...`) |
| `sauvegarder-gabarit.php` | Sauvegarde `.mbz` d'un gabarit, sans utilisateurs |

## Notes

- Moodle signale la disponibilité de la version 5.2.2 : **non appliquée**, la décision D3
  impose Moodle 4.5 LTS.
- `docker-compose.yml` : attribut `version` obsolète retiré le 15/09 (il produisait un
  avertissement à chaque commande).
- Signature des e-mails : le 15/09, le nom de support « Admin Utilisateur » (valeur de
  l'installation) est remplacé par « L'équipe Sambel Consulting ». Vérifié sur un e-mail de
  confirmation de compte reçu dans Mailpit : signature et expéditeur « L'équipe Sambel
  Consulting (via MOOC-SAMBEL) <noreply@sambelconsulting-mooc.com> ».

---

*Journal démarré le 10 septembre 2026, mis à jour le 15 septembre 2026. Une entrée est
ajoutée à chaque composant installé ou réglage modifié, dans l'ordre chronologique réel
des opérations.*
