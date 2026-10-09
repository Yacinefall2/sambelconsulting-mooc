# Journal d'installation — Plateforme MOOC Biomédicale ENABEL / Sambel Consulting

Ce journal trace, composant par composant et lot par lot, ce qui est installé et
configuré, et sa correspondance avec les exigences du Cahier des charges MOOC Biomédical
ENABEL (mai 2026), des caractéristiques MOOC (juillet 2026), du catalogue de formation PFTMH
(édition 2027) et du plan d'action (v6, 16 septembre 2026).

Les réglages faits dans l'interface Moodle ne sont pas dans Git (ils vivent dans la base
de données) : ce journal est leur seule trace écrite. Chaque entrée a été vérifiée dans la
base Moodle (`mdl_config_log`, `mdl_logstore_standard_log` et tables concernées).

## Avancement

Plan d'action v6 : **phase 1** configuration du site (lots 0 à 6), **phase 2** modules
(lots 7 et 8), **phase 3** déploiement et production (lots 9 à 12). Aucun déploiement avant
l'intégration de tous les modules.

| Phase | Lot | Contenu | État au 09/10/2026 |
|---|---|---|---|
| 1 | 0 | Socle technique reproductible | ✅ Terminé |
| 1 | 1 | Architecture pédagogique | ✅ Terminé |
| 1 | 2 | Utilisateurs, rôles, inscriptions, réglages Niger | ✅ Terminé — voir « Points reportés du lot 2 » |
| 1 | 3 | Réglages des activités et de l'évaluation | ✅ Terminé |
| 1 | 4 | Certification et outils de session | ✅ Terminé (18/09/2026) |
| 1 | 5 | Identité visuelle, tableaux de bord, accessibilité | ✅ Terminé (21/09/2026) |
| 1 | 6 | Préparation de la production | ✅ Terminé (25/09/2026) |
| 2 | 7 | Création des cours | En attente des réponses de Sambel |
| 2 | 8 | Intégration des contenus | En attente des contenus |
| 3 | 9–12 | Déploiement, classes virtuelles, audit, production | Après la phase 2 |

## Décisions de cadrage

| Date | Décision | Conséquences |
|---|---|---|
| 15/09/2026 | **Document de référence en cas de désaccord** : le **catalogue de formation PFTMH** (corrigé 20/07/2026) fait foi pour tout ce qui est pédagogique (modules, durées, évaluation, seuils, certification) ; les **caractéristiques MOOC** et le **plan d'action** font foi pour la technique. Le cahier des charges (mai 2026) ne s'applique que là où ces documents sont muets. | **Seuil** : un module est validé à **12/20 (60 %)** de note globale, condition de délivrance de l'attestation de réussite du module (remplace les 70 % / 80 % du cahier des charges et de la décision D2 du plan d'action, et les 50 % des caractéristiques MOOC). **Certification** : attestation de réussite par module validé (capitalisable) et certificat global en fin de programme, avec reconnaissance du MS/HP du Niger (remplace le modèle à trois niveaux du cahier des charges). **Public** : celui du catalogue (déjà appliqué au champ « Catégorie professionnelle »). |
| 15/09/2026 | **Structure des cours** : catégorie « Programme PFTMH » > une sous-catégorie par **bloc** ; un **cours par module** (M01…M27, MFF1…MFF4) ; une **section par thème** du catalogue (code, durée, lieu théorique / atelier de Dosso). Section 0 : présentation du module et **pré-test** diagnostique ; **quiz formatif non noté à la fin de chaque thème** ; section d'**évaluation sommative** (modalités de la fiche, validation à 12/20) ; section **Ressources** (bibliographie, webographie). | Conforme aux deux documents : les 4 niveaux du cahier des charges (§4.1 : parcours = bloc, module = cours, séquence = thème, activité) et son quiz après chaque séquence (§4.3) ; l'organisation par thèmes et le pré-test / formatif / sommatif du catalogue. Les tutoriels (7 étapes Accueil → Synthèse des caractéristiques MOOC §7.1) sont intégrés comme activités dans le thème concerné. Le gabarit ADDIE 7 sections (`gabarits/`) n'est pas utilisé pour les modules ; son usage (modèle de tutoriel) sera décidé plus tard. Écart de durée accepté : modules de 12 à 30 h (catalogue) au lieu de 3 à 6 h (cahier des charges). |
| 15/09/2026 | **Tutoriels non encore fournis** : leur emplacement est **réservé tel quel** dans le thème concerné, sans contenu de remplacement, jusqu'à la livraison des fichiers (vidéo, livret, quiz). | Un emplacement par tutoriel de la liste du catalogue (§11 : 8 T-P MINDRAY, 3 T-N districts), placé dans le thème correspondant (rattachement proposé, à confirmer par Sambel pour les cas sans thème évident). Emplacements visibles des formateurs et administrateurs, non affichés aux apprenants tant qu'ils sont vides. |
| 15/09/2026 | **Nom des cours** : intitulé de la **fiche du module** dans le catalogue (ex. M24 « Maintenance des Équipements de Laboratoire »), et non celui du tableau des crédits ni le nom abrégé de la vue d'ensemble. | Les intitulés divergents des autres parties du catalogue sont signalés à Sambel. |
| 15/09/2026 | **Codes des thèmes de M17** : les 6 thèmes sont renumérotés **`PFTMH-M17-001` à `PFTMH-M17-006`** dans l'ordre de la fiche (le catalogue attribue `M17-001` à deux thèmes). | Correction à signaler à Sambel pour mettre le catalogue à jour. |
| 15/09/2026 | **Format unique des codes** : `PFTMH-Mxx-nnn` pour les modules et `PFTMH-MFFx-nnn` pour la formation de formateurs. M19 : `PFTMH-5S-00n` → **`PFTMH-M19-00n`** ; MFF1 à MFF4 : `PFTMH-FF0x-00n` → **`PFTMH-MFFx-00n`**. | Tri et recherche cohérents dans les cours et les rapports (plateforme prévue jusqu'à 5 000 utilisateurs). Correction à signaler à Sambel. |
| 15/09/2026 | **Fautes de frappe du catalogue corrigées dans Moodle** (ex. « Référenciel » → « Référentiel technique », « MM10 » → « M10 »). | Liste des fautes transmise à Sambel pour correction du PDF. |
| 15/09/2026 | **Durée de M17 (provisoire)** : **30 h**, somme des 6 thèmes de la fiche (le tableau des crédits et le Gantt indiquent 12 h). | Valeur provisoire en attendant la réponse de Sambel. |
| 15/09/2026 | **Durée de M04 (provisoire)** : **16 h**, somme des 4 thèmes de la fiche (le tableau des crédits et le Gantt indiquent 20 h). | Valeur provisoire en attendant la réponse de Sambel. |
| 15/09/2026 | **Crédits** : **aucun crédit affiché** dans les cours ni sur les attestations tant que le système n'est pas validé (le catalogue donne « 17 à 20 crédits ECTS » pour le programme au §2 et « 1 crédit par module », équivalence CNFMH de Diourbel indiquée comme indicative et à valider, au §14). | Question posée à Sambel ; affichage à ajouter une fois le système validé. |
| 15/09/2026 | **Liens web des ressources — langue** : quand la ressource citée par le catalogue n'existe plus qu'en anglais et qu'un équivalent en français existe chez le même éditeur, le cours donne **l'équivalent en français** ; le lien anglais n'est utilisé que faute d'équivalent français. | Public de techniciens francophones. S'applique au remplacement des liens cassés du catalogue (ex. M06, M19, M26 : aide-mémoire et publications OMS en français). |
| 17/09/2026 | **Certificat global — condition (décision Sambel)** : le certificat global de fin de programme est délivré à l'apprenant qui a **validé les 27 modules du programme** (M01 à M27). Les 4 modules de formation de formateurs (MFF1 à MFF4, autre public) n'entrent pas dans cette condition. | Le badge de certification de fin de programme suit la même condition. |
| 17/09/2026 | **Documents de certification** : conformément au catalogue, une **attestation de réussite par module validé** (12/20) et un **certificat global** en fin de programme ; chaque document n'est délivré qu'une fois à chaque apprenant. Attestation : A4 paysage, logos Enabel et Sambel, République du Niger – MS/HP, programme PFTMH, nom de l'apprenant, module (code, intitulé, durée), note sur 20, compétences validées, date, signature de M. Mohamed Sambel Cissé (Directeur général), code et QR code de vérification. **Délivrance automatique** dès 12/20 (PDF envoyé par e-mail, téléchargeable) ; **vérification publique sans compte**. | Voir lot 4. |
| 17/09/2026 | **Badges Open Badges 2.0** : un **badge par module validé** et un **badge de certification** de fin de programme (même condition que le certificat global). Émetteur « Groupe Sambel Consulting — Programme PFTMH », contact ceo@sambelconsulting.com. | Badges de module créés par le script du lot 7. |
| 15/09/2026 | **Langue** : contenus des cours en **français** (catalogue) ; interface Moodle disponible en **français et en haoussa** (caractéristiques MOOC), au choix de l'utilisateur. | Pack de langue `ha` (Moodle 4.5) à installer ; les contenus pédagogiques ne sont pas traduits. |
| 15/09/2026 | **Volume et évolution** : formation organisée en **sessions de 20 participants** (catalogue), **une cohorte par session** ; plateforme conçue pour **500 comptes actifs et 100 connexions simultanées** au démarrage (caractéristiques MOOC) et **devant pouvoir atteindre 5 000 utilisateurs** (cahier des charges §3.3, caractéristiques MOOC « extensible à 5 000 »). | Toute organisation doit tenir à 5 000 comptes et plusieurs centaines de sessions : nommage des cohortes par session et par district, inscriptions par cohorte ou import CSV (jamais manuelles une à une), rapports filtrables par cohorte. Côté technique, dimensionnement à revoir aux lots 4-bis, 8 et 9 (workers PHP-FPM, cache applicatif, taille du VPS, envoi d'e-mails déjà budgété pour 5 000 apprenants dans le plan d'action). |
| 22/09/2026 | **Hébergement : VPS** (serveur privé virtuel loué ; cahier des charges §6.2 et plan d'action §9 : 4 cœurs, 8 Go de RAM, Ubuntu 22.04). Le serveur physique ML30 des caractéristiques MOOC n'est pas retenu. | Lot 6 dimensionné pour 8 Go (montée en gamme chez le même hébergeur pour 5 000 utilisateurs) ; sauvegardes chiffrées copiées **hors du VPS** (pas de NAS) ; procédure de déploiement pour un VPS Ubuntu. Hébergeur et pays des données à préciser avant la commande (question Q15). |
| 22/09/2026 | **Nom de domaine : `mooc-sambelconsulting.com`**, domaine propre à la plateforme, **à acheter** (et non le sous-domaine `mooc.sambelconsulting.com` du cahier des charges ni `mooc-pftmh.org` des caractéristiques MOOC). | Site en production : `https://mooc-sambelconsulting.com` (variable `MOODLE_WWWROOT`) ; adresse d'envoi `noreply@mooc-sambelconsulting.com` (domaine à vérifier dans Amazon SES, avec SPF et DKIM). L'achat doit précéder le lot 9 : HTTPS, e-mails et QR codes des attestations en dépendent. |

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
| `date.timezone` | Africa/Niamey (Africa/Dakar jusqu'au 15/09/2026) | Plateforme destinée au Niger (UTC+1) |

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
| 11:03 | Fuseau horaire | Africa/Dakar — **remplacé le 15/09 par Africa/Niamey**, voir « Réglages régionaux » ci-dessous |
| 15/09 | Pays par défaut (`country`) | Non défini → **Niger (NE)** |
| 11:03 | Auto-création de compte (`registerauth`) | Désactivée — **réactivée le 15/09**, voir lot 2 |
| 11:03 | Adresse de support | yacinefall@esp.sn |
| 15/09 | Nom de support (`supportname`) | « Admin Utilisateur » → **« L'équipe Sambel Consulting »** (`scripts/lot2-nom-support.php`) — signature et nom d'expéditeur des e-mails |
| 11:03 | Adresse d'expédition (`noreplyaddress`) | noreply@sambelconsulting-mooc.com |

### Réglages régionaux : Niger (15/09/2026)

La plateforme est destinée au Niger (catalogue de formation PFTMH, caractéristiques MOOC).
Réglages appliqués par `scripts/reglages-niger.php`, chaque changement étant tracé dans le
journal de configuration Moodle.

**Fuseau horaire** : passage de `Africa/Dakar` (UTC+0) à **`Africa/Niamey` (UTC+1)**. Sans
ce changement, toutes les dates et échéances (quiz, devoirs, calendrier) auraient été
décalées d'une heure pour les apprenants.

| Niveau | Avant | Après | Moyen |
|---|---|---|---|
| Moodle — fuseau du site | Africa/Dakar | Africa/Niamey | `scripts/reglages-niger.php` |
| Moodle — comptes | 30 comptes importés en `Africa/Dakar` en dur | Les 37 comptes suivent le fuseau du site (`99`) | Même script |
| PHP (`mooc_php`, `mooc_cron`) | Africa/Dakar | Africa/Niamey | `docker/php/php.ini`, images reconstruites |
| MySQL | UTC | Inchangé | Moodle enregistre les dates en horodatage universel |

Le choix du fuseau par l'utilisateur (`forcetimezone`) reste celui de Moodle par défaut.
Vérifié : heure affichée par Moodle = UTC + 1 pour l'administrateur, un apprenant importé
et un compte de test.

**Pays par défaut** (`country`) : non défini → **Niger (`NE`)**. Vérifié : le Niger est
présélectionné dans le formulaire de création de compte.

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
| Décerner un badge / créer un badge | — | — / — ¹ | ✅ / ✅ | ✅ / ✅ |
| Créer, importer, modifier des comptes ; gérer les cohortes | — | — | — | — |
| Créer des cours et des catégories, rapports du site | — | — | — | ✅ |
| Définir les rôles, configurer le site | — | — | — | — |

¹ Retiré au tuteur le 18/09/2026 (lot 4) : les badges sont délivrés automatiquement.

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
| `categorieprofessionnelle` | Catégorie professionnelle | Menu déroulant | Techniciens de maintenance hospitalière · Techniciens supérieurs biomédicaux · Ingénieurs biomédicaux · Électrotechniciens hospitaliers · Électromécaniciens en milieu de santé · Techniciens polyvalents de maintenance (TPM) |

Non obligatoire, non verrouillé, non affiché à l'inscription.

Le 15/09/2026, les options ont été alignées sur le **public cible du catalogue de formation
PFTMH** (§2), dans l'ordre du catalogue, par `scripts/lot2-champ-categorie-professionnelle.php`.
Les options initiales venaient du cahier des charges (§3.1 : techniciens de laboratoire,
ingénieurs biomédicaux, gestionnaires d'équipements, personnels en reconversion) et ne
correspondaient pas au public nigérien du programme. Aucun compte n'avait de valeur
enregistrée : changement sans perte de données. Seule adaptation de forme : « Technicien
Polyvalent de Maintenance » mis au pluriel comme les autres options, avec son sigle (TPM).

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

## Lot 3 — Réglages des activités et de l'évaluation (16/09/2026)

Réglages du **site** (valeurs par défaut reprises par tous les cours créés ensuite). Les
règles propres à chaque cours (seuil du module, pondérations, critère d'achèvement) sont
définies et testées ici, puis appliquées par le script de création des cours (lot 7).
Appliqué par `scripts/lot3-reglages-activites-evaluation.php` (tracé dans le journal de
configuration Moodle) et `scripts/lot3-modeles-questionnaires.php`.

### État initial conservé (conforme)

Activités disponibles (devoir, quiz, SCORM, H5P, page, fichier, dossier, URL, livre, leçon,
forum, feedback…) ; taille des fichiers limitée par PHP à 512 Mo ; types de questions (QCM,
QCU, vrai/faux, texte à trous, appariement…) ; grilles et guides d'évaluation ; valeurs par
défaut SCORM (meilleure note, tentatives illimitées) ; formats MP4 et VTT reconnus.

### Décisions et réglages

| # | Décision | Réglage appliqué | Source |
|---|---|---|---|
| P1 | Lecteur Vimeo en plus de YouTube | `media_vimeo` activé (ordre : Video.js, Vimeo, YouTube) | Cahier des charges §6.2, plan §10.5 |
| P2 | Sous-titres au format **VTT** ; fichiers SRT convertis en VTT à l'intégration | Aucun (VTT reconnu nativement ; les navigateurs ne lisent pas le SRT) | Caractéristiques MOOC (« VTT/SRT »), WCAG |
| P3 | Types de contenu H5P installés sans attendre la tâche mensuelle | Tâche `h5p_get_content_types_task` exécutée : **33 types de contenu** (145 bibliothèques) | Caractéristiques MOOC (H5P) |
| P4 | **Achèvement par défaut** des activités | Page, fichier, URL, livre : consultation · quiz, H5P : obtention d'une note · SCORM : statut « terminé » ou « réussi » · devoir : remise · feedback : envoi | Catalogue (suivi de progression) |
| P5 | Notes sur 20 ; note du cours en **moyenne pondérée** ; quiz formatifs sans effet sur la note | `gradepointdefault` 100 → 20 ; `grade_aggregation` somme des points → moyenne pondérée (ajoutée aux modes proposés) ; formatifs en poids 0 (script du lot 7) | Catalogue (note sur 20, pondérations par fiche) |
| P6 | Quiz : **correction immédiate** et note sur 20 par défaut ; sommatifs en correction différée | `quiz/preferredbehaviour` → `immediatefeedback` ; `quiz/maximumgrade` 10 → 20 ; sommatifs réglés par le script du lot 7 | Caractéristiques MOOC (« feedback immédiat ») |
| P7 | Devoirs : correcteurs prévenus, fichier de retour, nouvelle remise jusqu'à validation | `assign/sendnotifications` → 1 ; `assignfeedback_file/default` → 1 ; `assign/maxattempts` → illimité ; réouverture « jusqu'à réussite » | Catalogue §13.2 (« Validé / Non validé / À représenter ») |
| P8 | Questionnaires du catalogue en **modèles réutilisables** | Catégorie cachée « Administration de la plateforme » (`PFTMH-ADMIN`) et cours caché « Modèles de la plateforme » (`PFTMH-MODELES`) ; modèles publics « PFTMH — Satisfaction à chaud (apprenant) » (7 critères notés 1 à 5 + commentaire) et « PFTMH — Évaluation du formateur (anonyme) » (8 critères + commentaire) | Catalogue §13.2 et §13.3 |

### Règles par cours définies pour le lot 7

- Total du cours sur **20**, seuil de passage **12** ; critère d'achèvement du cours : note du
  cours ≥ 12 (module validé).
- Évaluations sommatives : poids selon la fiche du module ; quiz sommatif en correction
  différée ; seuil de réussite 12 sur l'étude de cas (réouverture tant qu'il n'est pas atteint).
- Quiz formatifs, H5P et SCORM de thème : poids 0.
- Questionnaire « Évaluation du formateur » ajouté en mode anonyme.

### Tests (cours de test `TEST-LOT3`)

| Vérification | Résultat |
|---|---|
| Apprenant A : QCM sommatif 12/20, étude de cas 12/20 | Total **12/20 → module validé**, cours achevé, e-mail « Cours terminé » |
| Apprenant B : QCM sommatif 12/20, étude de cas 10/20 | Total **11/20 → non validé**, étude de cas **rouverte** (tentative 2) |
| Quiz formatif, H5P, SCORM (poids 0) | Notes remontées au carnet (20/20, 16/20, 80/100) sans effet sur le total |
| Quiz formatif / sommatif | Correction immédiate / différée |
| Achèvement des activités | Déclenché selon les règles par défaut |
| Notifications | Formateur et tuteur prévenus de chaque remise ; apprenants informés de la remise et de la correction |
| Interfaces formateur et tuteur | Vérifiées par l'utilisatrice |

Le cours de test `TEST-LOT3` (catégorie de test) est **conservé** pour les lots suivants, avec
ses inscrits (`apprenant.test`, `adiallo`, `formateur.test`, `tuteur.test`) ; il fait partie
des données de test à supprimer avant la mise en ligne.

---

## Lot 4 — Certification et outils de session (17/09/2026)

Décisions : voir « Décisions de cadrage » (certificat global, documents de certification,
badges). Sauvegarde de la base effectuée avant l'installation des plugins.

### Plugins installés (`scripts/installer-plugins.sh`)

Versions déclarées compatibles Moodle 4.5 dans l'annuaire moodle.org, figées sur un commit.
Le code Moodle n'étant pas versionné, ce script est la trace reproductible des plugins.

| Plugin | Version | Commit | Rôle | Source |
|---|---|---|---|---|
| `mod_customcert` | 4.4.14 (2024042223) | `1708958` (tag v4.4.14) | Attestations et certificats PDF, QR code, vérification | Cahier des charges §6.3, caractéristiques MOOC |
| `mod_attendance` | 2024082404 | `b069403` (branche MOODLE_405_STABLE) | Suivi des présences | Cahier des charges §6.3, caractéristiques MOOC |
| `block_sharing_cart` | 5.1 r1 (2026020901) | `72845fc` (branche MOODLE_42_STABLE) | Copie d'éléments entre cours | Cahier des charges §6.3 |
| `availability_coursecompleted` | v4.4.2 (2024100700) | `0c42c28` (tag v4.4.2) | Restriction d'accès par achèvement de cours (certificat global) | Aucune condition native équivalente dans Moodle 4.5 |

### Réglages (`scripts/lot4-certification.php`)

| # | Réglage | Valeur |
|---|---|---|
| P3 | Certificats : envoi par e-mail aux apprenants (défaut des nouvelles activités) | `customcert/emailstudents` = 1 |
| P4 | Vérification publique : par défaut sur chaque certificat, et de tous les certificats du site | `customcert/verifyany` = 1, `customcert/verifyallcertificates` = 1 |
| P5 | Émetteur des badges | « Groupe Sambel Consulting — Programme PFTMH », ceo@sambelconsulting.com |
| P5 | Accès aux badges : lien **« Mes badges »** ajouté au menu utilisateur, après « Notes » (aucun lien vers les badges dans les menus par défaut ; constaté par l'utilisatrice lors de sa vérification) | `customusermenuitems` += `mybadges,badges|/badges/mybadges.php` |
| P5 | Tuteur : droits « décerner » et « retirer » un badge **retirés** (badges délivrés automatiquement ; décision du 18/09/2026). Il voit toujours les badges délivrés | `moodle/badges:awardbadge`, `moodle/badges:revokebadge` non accordés au rôle `teacher` |
| P6 | États de présence par défaut (ordre d'affichage = ordre des identifiants) | Présent (P) · En retard (R) · Excusé (E) · Absent (A) ; activités de présence créées **sans note** |
| P7 | BigBlueButton préparé, **module désactivé** jusqu'au lot 10 | Enregistrement par défaut, attente du modérateur, message d'accueil en français |
| P2 | Champs de cours, catégorie « Programme PFTMH » (verrouillés, visibles de tous) | `pftmh_code` (code du module), `pftmh_duree` (durée), `pftmh_competences` (compétences validées) |
| P2 | Logos et fonds dans la zone d'images des certificats (contexte site) ; un fichier régénéré remplace l'ancien | `assets/logos/enabel-detoure.png`, `assets/logos/sambel-consulting.png`, `assets/certificats/fond-attestation.png`, `assets/certificats/fond-certificat.png` |
| P2 | Modèle de site « PFTMH — Attestation de réussite du module » (A4 paysage, 26 éléments) | Fond (cadre doré, filigrane de lauriers, accent bleu, sceau du badge de module), logos, en-tête MS/HP et PFTMH, titre, nom, module, durée, note sur 20, compétences, « Délivrée le » (date en toutes lettres), code et QR code, signature (emplacement réservé), M. Mohamed Sambel Cissé, Directeur général |
| P8 | Modèle de site « PFTMH — Certificat de fin de programme » (A4 paysage, 20 éléments) | Même charte, accent vert, sceau du badge de certification ; « pour avoir validé l'ensemble des 27 modules », reconnaissance MS/HP |

Montage ajouté dans `docker-compose.yml` : `./assets:/var/www/assets:ro` (conteneur PHP).
### Visuels : badges, attestation et certificat (validés par l'utilisatrice le 18/09/2026)

| Visuel | Description | Fichier |
|---|---|---|
| Badge de module | Sceau doré dentelé, anneau bleu étoilé, bandeau vert « MODULE VALIDÉ », logos Sambel et Enabel | `assets/badges/badge-module.png` |
| Badge de certification | Médaille dorée, lauriers, étoiles, deux rubans verts, « CERTIFICATION — Programme PFTMH », logos Sambel et Enabel | `assets/badges/badge-certification.png` |
| Fond de l'attestation | A4 paysage : cadre doré à double filet, coins ornés, couronne de lauriers en filigrane, filet étoilé sous le titre, accent bleu, sceau du badge de module en bas au centre | `assets/certificats/fond-attestation.png` |
| Fond du certificat | Même composition, accent vert, médaille du badge de certification | `assets/certificats/fond-certificat.png` |

Dessins originaux, inspirés des exemples fournis par l'utilisatrice (sceau « approved » pour le
module, médaille à rubans pour la certification). Sources Python dans `assets/sources/`
(`generer_badges.py`, `generer_fonds.py`) ; régénération : `bash assets/sources/generer.sh`
(Python + Docker pour le rendu SVG → PNG), puis `lot4-certification.php --recreer-modeles`.
Les activités déjà créées gardent leur copie du modèle : la recharger si le modèle change.
Logo Enabel détouré (fond transparent) : `assets/logos/enabel-detoure.png`, tiré de `enabel.jpg`.

### Règles par cours définies pour le lot 7

- **Attestation de module** : activité certificat créée depuis le modèle de site, visible à partir
  de **60 % du total du cours** (12/20), envoi par e-mail, vérification publique ; champs de cours
  `pftmh_code`, `pftmh_duree`, `pftmh_competences` renseignés depuis la fiche du catalogue.
- **Badge de module** : badge de cours, critère « achèvement du cours », image `assets/badges/badge-module.png`
  copiée pour chaque badge (Moodle supprime le fichier source après import).
- **Présences** : activité avec note = aucune.
- **Certification** : cours « Certification PFTMH » dont le critère d'achèvement est l'achèvement
  des 27 cours de modules ; certificat de fin de programme restreint par « cours achevé » ;
  badge de site « Certification PFTMH », critère « ensemble de cours » (les 27 modules).

### Tests (cours `TEST-LOT3` et `TEST-CERTIF`)

| Vérification | Résultat |
|---|---|
| Apprenant à 12/20 | Attestation délivrée automatiquement et reçue par e-mail (PDF joint) ; badge de module délivré |
| Apprenant à 11/20 | Ni attestation ni badge |
| Certificat global (`TEST-CERTIF` exige l'achèvement de `TEST-LOT3`) | Cours de certification achevé automatiquement ; certificat de fin de programme délivré et envoyé à l'apprenant validé seulement ; badge de certification délivré |
| Vérification publique | Sans connexion, le lien du QR code affiche « Vérifié » (nom, cours, certificat) ; un faux code n'est pas vérifié |
| Rendu PDF | A4 paysage conforme au modèle validé ; date « 17 septembre 2026 » ; accords « Délivrée / Délivré » |
| Présences | Appel enregistré (Présent / Absent) ; aucun élément de note créé |
| Vérification par l'utilisatrice (18/09/2026) | Interfaces apprenant, formateur, tuteur et administrateur ; badges visibles dans « Mes badges » ; design des badges et des documents validé |

Corrections faites pendant les tests : ordre des états de présence (pas de colonne d'ordre dans
le plugin), format de date et accords des modèles, image de badge générée pour chaque badge,
lien « Mes badges », nouveaux visuels (badges et fonds ; une image de badge remplacée reste
affichée jusqu'à 1 h par le navigateur, qui la garde en cache : Ctrl + F5).

Le cours `TEST-CERTIF` (catégorie de test) est conservé avec `TEST-LOT3` ; à supprimer avant
la mise en ligne.

---

## Lot 5 — Identité visuelle, tableaux de bord, accessibilité (18-21/09/2026)

Décisions prises avec l'utilisatrice au fil du lot ; couleurs et logos **provisoires** en
attendant la charte graphique du prestataire design.

### Identité visuelle (`scripts/lot5-identite-visuelle.php`, `assets/theme/pftmh.scss`)

| # | Réglage | Valeur |
|---|---|---|
| T1 | Couleur principale du thème Boost | Bleu Sambel foncé **#0B5E8C** (le bleu du logo #179BD7 n'atteint pas le contraste AA sur blanc) ; vert Sambel **#0F6B3C** en accent (`$success`) |
| T1 | Habillage (SCSS versionné) | Fond de page gris très clair, liseré vert sous la barre du haut, blocs arrondis avec ombre légère, liens soulignés dans le texte (WCAG 1.4.1) |
| T2 | Logos | Barre du haut : logo Sambel seul ; page de connexion et page d'accueil : logos Sambel et Enabel côte à côte (`assets/logos/logos-sambel-enabel.png`) ; icône d'onglet : symbole « S » de Sambel (`favicon-sambel.png`) |
| A1 | Page d'accueil **publique** | Bandeau dégradé bleu-vert (logos, sigle PFTMH, titre, MS/HP, Enabel, boutons « Créer un compte » / « Se connecter »), 4 chiffres clés, objectif, 3 cartes (public visé, programme, certification) — textes du catalogue ; cours rangés par catégorie (`frontpage` = liste combinée ; connecté : « Mes cours » d'abord) ; en-tête de page en double masqué |
| A1 | Témoignages | Emplacement **caché** sur la page d'accueil, à remplir puis rendre visible |
| A1 | Cours gabarit `GABARIT-ADDIE-01` | Caché aux apprenants et visiteurs (visible des formateurs et administrateurs) ; le .mbz n'est pas refait (sections inchangées) |
| C1 | Page de connexion (modèle : page de connexion de l'UNCHK, choisi par l'utilisatrice) | Photo plein écran (salle de scanner, Pexels, libre de droits, provisoire : `assets/theme/SOURCES.md`) ; carte en verre dépoli avec liseré bleu ; titre « Connexion » (chaîne `loginto` personnalisée en fr) et « Bienvenue ! Connectez-vous à votre compte » ; libellés visibles ; œil du mot de passe sur tous les écrans (`loginpasswordtoggle` = 1) ; bouton vert pleine largeur |
| C1 | Bouton « Accéder en tant qu'anonyme » | Retiré (`guestloginbutton` = 0) : aucun cours ouvert aux visiteurs anonymes |
| L1 | Langues | Pack **haoussa** (`ha`) installé ; menu des langues : Français, Hausa et English (`langlist` = `fr,ha,en` ; anglais ajouté le 21/09/2026 à la demande de l'utilisatrice) ; **toujours français à l'arrivée** quelle que soit la langue du navigateur (`autolang` = 0 : sinon un navigateur anglais recevait l'interface et les e-mails standard en anglais, sans nos textes) ; le pack ne traduit que ≈ 1 % de l'interface (526 textes) : langue parente **français** écrite dans `moodledata/lang/ha/langconfig.php` (Moodle ne la lit que là ; à réappliquer après une mise à jour du pack en relançant le script) |

Essais écartés par l'utilisatrice pour la page de connexion : fond clair, dégradé en transparence,
page d'accueil en fond, effet verre sur dégradé ; retenu : le modèle UNCHK adapté.

### Tableaux de bord et rapports (`scripts/lot5-tableaux-de-bord.php`)

| # | Réglage | Valeur |
|---|---|---|
| D1 | Tableau de bord **commun** à tous, personnalisation interdite (`moodle/my:manageblocks` retiré à l'utilisateur authentifié ; tableaux personnels remis au modèle) | Vue d'ensemble des cours (cours en cours et progression), derniers badges, chronologie (échéances), éléments récents, calendrier — tous dans la colonne principale (dans Boost, la colonne de côté est un tiroir replié : les badges n'y étaient pas visibles, corrigé le 21/09/2026) — cahier des charges §7.2 et caractéristiques MOOC |
| D2 | Bloc « Statistiques du programme » | Visible des seuls gestionnaires et administrateurs (bloc réservé par permission) ; liens vers les rapports ci-dessous |
| D3 | 5 rapports personnalisés, réservés aux gestionnaires, exportables CSV/Excel | Comptes inscrits et dernière connexion ; taux d'achèvement et de réussite par module ; réussite par cohorte ; badges et certifications délivrés ; suivi des apprenants par module (cohortes, progression, note, dernier accès, module validé) |
| — | Formateur et tuteur | Pas de bloc dédié (un bloc du tableau de bord ne peut être réservé qu'à un rôle du site ; « formateur » est un rôle de cours) : rapports natifs de chaque cours (achèvement, carnet de notes, participants) |

Indicateurs du cahier des charges §11 non mesurables dans Moodle : disponibilité de la
plateforme (supervision, lots 6 et 11) et temps de connexion hebdomadaire (Moodle ne mesure pas
le temps passé). Exigences de « reporting ENABEL » non précisées : question à Sambel.

### Messages personnalisés (`scripts/lot5-messages.php`, textes dans `scripts/textes-messages-pftmh.php`)

| Message | Mise en place |
|---|---|
| Bienvenue sur la plateforme (création de compte, avec le lien de confirmation) | Chaînes `emailconfirmation` et `emailconfirmationsubject` personnalisées en français (validé le 21/09/2026) : présentation du PFTMH, lien « Confirmer mon compte », premières étapes, signature du support |
| Bienvenue dans un module | Texte de l'inscription manuelle (dont import CSV) et de l'auto-inscription, posé sur chaque cours (lot 7 pour les modules) ; l'inscription **par cohorte** n'envoie aucun message (limite de Moodle) |
| Félicitations — badge de module / badge de certification | Objet et message de chaque badge (lot 7 pour les badges des modules, **nommés d'après le module**) |
| Envoi de l'attestation et du certificat | Chaînes du plugin de certificat personnalisées en français (pack `fr_local`) |

Rappels : notifications natives d'échéance et alertes d'inactivité (lot 3), sans changement.
Tests : les 6 messages reçus dans Mailpit avec les nouveaux textes (création de compte testée par
le formulaire d'inscription, comptes de test supprimés ensuite).

### Création de compte et de cours (`scripts/lot5-inscription.php`)

| # | Réglage | Valeur |
|---|---|---|
| I1 | « Catégorie professionnelle » | Demandée à la création de compte et **obligatoire** ; liste = publics du catalogue (aucune option « personnel ») ; modifiable ensuite par l'apprenant ; **aucun effet sur les droits** (information de suivi, colonne et filtre des rapports) |
| I2 | Comptes existants sans catégorie | Préremplis « Techniciens polyvalents de maintenance (TPM) » (36 comptes en local ; en production, seul le compte admin) pour ne pas être bloqués à la connexion |
| I3 | Défaut de Moodle 4.5 | Le formulaire d'inscription retire l'option vide des listes obligatoires (première catégorie présélectionnée) : script de page (`additionalhtmlfooter`) qui remet « Choisissez votre catégorie… » ; envoi refusé par le serveur sans catégorie (testé) |
| I3 | Présentation | Astérisque bleu au lieu des icônes rouges « requis », mention « * champ obligatoire » |
| I4 | Demandes de création de cours | Désactivées (`enablecourserequests` = 0) : les modules sont créés par script au lot 7 |

Création des comptes en production : les apprenants créent leur compte eux-mêmes et le
confirment par e-mail, **sans validation ni import par l'administrateur** (décision du 21/09/2026) ;
le personnel est créé par l'administrateur, qui attribue seul les rôles de formateur, tuteur et
gestionnaire.

### Accès automatique aux modules (plugin maison `local_pftmh`, `plugins/local_pftmh/`)

Les apprenants suivent tout le programme (pas de choix de module). À sa **première connexion**,
un compte créé par l'inscription en ligne (méthode « email », donc confirmé) est ajouté à la
cohorte **« Tous les Apprenants »** ; la synchronisation de cohorte l'inscrit aux modules.
Une seule fois par compte (préférence utilisateur) : un compte retiré de la cohorte par
l'administrateur n'y est pas remis ; les comptes créés par l'administrateur ne sont pas concernés.
Moodle n'a pas d'événement de confirmation d'e-mail, d'où la première connexion. Plugin préféré à
`local_profilecohort`, qui classe selon un champ de profil et aurait inscrit aussi le personnel.
Installé par `scripts/installer-plugins.sh` (copie de `plugins/` monté sur `/var/www/plugins`).
Test complet le 21/09/2026 (inscription, e-mail, confirmation, connexion) : compte ajouté à la
cohorte et inscrit au cours synchronisé. Démonstration (22/09/2026) : synchronisation « Tous les
Apprenants » ajoutée au cours de test `TEST-LOT3`, où le compte de test `aminata.test` (créé par le
formulaire d'inscription) voit le cours sur son tableau de bord. **Au lot 7** : synchronisation de la cohorte « Tous les
Apprenants » sur les 27 modules (pas sur les MFF) ; comme elle n'envoie pas le message « Bienvenue
dans un module », les apprenants reçoivent seulement le message de création de compte.

### Reporté au lot 7

**Bannières et visuels pour chaque parcours** (cahier des charges §7.1) : une image par bloc et par
module, posée à la création des cours ; à produire avec la charte graphique ou à partir de photos
libres de droits.

### Accessibilité (`scripts/audit-accessibilite.js`)

Audit automatique **axe-core** (WCAG 2.1 A et AA) sur 8 pages : accueil, connexion, création de
compte, tableau de bord, « Mes cours » et « Mes badges » (apprenant), tableau de bord et rapports
(gestionnaire). Un défaut trouvé et corrigé (liens non soulignés dans le texte, contraste 2,3:1 < 3:1) ;
**0 défaut** au second passage. L'audit formel (clavier, lecteur d'écran, sous-titres) reste au lot 11.

---

## Lot 6 — Préparation de la production (22-25/09/2026)

Cible : **VPS Ubuntu 4 cœurs / 8 Go** (décision du 22/09), domaine `mooc-sambelconsulting.com`.
Tout est testé en local ; rien n'est déployé.

### Configuration externalisée (`docker/moodle/config.php`, `.env.example`)

`config.php` est désormais **versionné et sans secret** : adresse du site, base de données,
SMTP, Redis, permissions et mode (`dev` / `prod`) viennent des variables du fichier `.env`
(jamais versionné ; modèle complet et commenté dans `.env.example`). Passer en production ne
demande donc **aucune modification de fichier**, seulement un `.env` différent. En mode `prod` :
débogage masqué et installation de plugins depuis l'interface interdite.

### Deux modes (`docker/php/Dockerfile`, `docker-compose.prod.yml`)

| Étape de l'image | Contenu |
|---|---|
| `base` | PHP 8.2-FPM, extensions Moodle, `imagick` et `redis` (versions figées), réglages PHP et pool FPM |
| `dev` | le code Moodle vient du poste (volume) ; OPcache relit les fichiers modifiés |
| `prod` | **Moodle 4.5.13+ figé au commit `11b691c`** et les 5 plugins installés dans l'image ; OPcache sans revérification ; fichiers appartenant à `www-data` |
| `web` | Nginx 1.24 avec le même code, HTTPS, HTTP/2, redirection et HSTS |

`docker-compose.prod.yml` : ports 80/443, certificat **Let's Encrypt renouvelé automatiquement**
(service `certbot`, toutes les 12 h), **pas de Mailpit** (SMTP réel), base et Redis non exposés,
cron sous l'utilisateur `www-data`, journaux limités à 50 Mo par service.

### Performance (caractéristiques MOOC §3.2 à §3.4)

| Élément | Avant | Après |
|---|---|---|
| PHP-FPM | 5 processus (défaut) | **5 à 30**, recyclage toutes les 500 requêtes, `imagick` + `ghostscript`, OPcache 256 Mo / 20 000 fichiers |
| Cache applicatif et sessions | fichiers sur disque | **Redis** (service dédié, 256 Mo, sans éviction) — sessions dans `config.php`, caches par `scripts/lot6-cache-redis.php` (la configuration du cache vit dans `moodledata`, à rejouer après restauration) |
| MySQL | réglages par défaut | cache InnDB réglé par `.env` (512 Mo en dev, **2 Go** en prod), 150 connexions, journaux binaires **7 jours** (restauration à un instant précis), requêtes > 2 s consignées |
| Nginx | aucun réglage | gzip, cache navigateur 30 jours, en-têtes de sécurité (CSP, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, HSTS en HTTPS), versions masquées, **X-Accel-Redirect** (fichiers de cours envoyés par Nginx, sans passer par PHP) |

Réglages MySQL passés **en paramètres de démarrage** : un fichier `.cnf` monté depuis Windows
apparaît modifiable par tous et MySQL l'ignore. `http2 on;` n'existe qu'à partir de Nginx 1.25 :
écriture `listen 443 ssl http2;`.

### Sauvegarde et restauration (`scripts/sauvegarde.sh`, `scripts/restauration.sh`)

- **Sauvegarde** : base (`mysqldump --single-transaction`, sans blocage du site) et `moodledata`
  (hors caches et sessions), compressées puis **chiffrées AES-256** avec la phrase secrète du
  `.env` ; manifeste (version de Moodle, tailles, empreintes SHA-256) ; **rétention 30 jours** ;
  copie hors du serveur si `BACKUP_DESTINATION_DISTANTE` est renseignée (le VPS n'a pas de NAS).
- **Restauration** : base, fichiers, mise à jour éventuelle de la base, caches Redis, droits
  `www-data`, redémarrage ; résumé (site, comptes, cours).
- **Test du critère de fin du plan d'action** (restauration complète sur installation vierge,
  cible < 4 h) : **2 min 25 s** le 25/09/2026, pile de production avec HTTPS, 38 comptes,
  4 cours, 2 badges, 2 attestations, 5 446 fichiers ; connexion formateur, tableau de bord,
  cours, attestation et badges vérifiés, sans erreur.

Défauts corrigés pendant les essais : caches créés par root inaccessibles au serveur web (cron en
`www-data` + remise des droits en fin de restauration) ; MySQL interrogé avant d'avoir fini de
créer ses comptes (attente d'une vraie requête) ; Git Bash convertissait les chemins
`/var/www/...` en chemins Windows (`MSYS_NO_PATHCONV` dans les scripts, sans effet sous Linux).

### Application mobile (`scripts/lot6-mobile.php`)

Services web et service « Moodle Mobile » activés (le réglage seul ne suffit pas : le script
reproduit ce que fait la page d'administration, y compris le protocole REST et le droit de
l'utiliser), **téléchargement des contenus de cours** autorisé et activé par défaut pour les
nouveaux cours. Testé : jeton délivré, 438 fonctions, cours téléchargeables hors ligne.
Notifications « push » : enregistrement du site sur moodle.net depuis une adresse publique,
à faire au lot 9.

### Déploiement (`PROCEDURE-DEPLOIEMENT.md`, `scripts/lot6-supprimer-donnees-test.php`)

Procédure en 13 étapes, du serveur nu à l'exploitation courante : sécurisation (SSH par clé, UFW,
mises à jour automatiques, fuseau Africa/Niamey), Docker, DNS, `.env`, construction des images,
certificat Let's Encrypt, démarrage, reprise des données depuis une sauvegarde locale,
vérifications avant ouverture (HTTPS, **e-mail réel hors spam**, QR code, mobile), sauvegarde
nocturne par cron, suppression des données de test, mises à jour et retour arrière.

Le script de suppression des données de test **liste d'abord** et ne supprime qu'avec
`--confirmer` : 36 comptes de test et fictifs, les cours `TEST-LOT3` et `TEST-CERTIF`, les
10 cohortes régionales fictives. Il **conserve** la cohorte « Tous les Apprenants » (cohorte de
production du plugin `local_pftmh`), le cours gabarit, la catégorie cachée `PFTMH-ADMIN` et les
modèles d'attestation et de certificat.

---

## Charte graphique et nouvelle page d'accueil (25/09/2026)

### Charte Sambel appliquée partout

Couleurs validées : bleu `#0C9EDA`, vert `#0E6A3A`, anthracite `#121718`, police Segoe UI.
Le bleu de la charte ne donne que **3,0:1** sur blanc : il sert aux **surfaces et au décor**,
jamais à porter du texte. Les textes, liens et boutons utilisent la même teinte assombrie
`#0978A6` (4,94:1 sur blanc, 4,60:1 au pire sur les gris de Moodle). Appliquée au thème
(`assets/theme/pftmh.scss`), aux badges (`assets/badges/`) et aux attestations et certificats
(`scripts/lot4-certification.php`, `assets/certificats/`).

### Page d'accueil refaite d'après la maquette validée

Maquette construite puis validée le 25/09/2026 (remise dans le dossier SAMBEL-CONSULTING :
`Maquette-accueil-PFTMH.html` et ses deux aperçus). Appliquée par
`scripts/lot5-identite-visuelle.php` :

- bandeau **vert `#0E6A3A`** sur deux colonnes — présentation à gauche, mosaïque de quatre photos
  de la brochure Sambel à droite (`assets/accueil/`, provenance dans `assets/accueil/SOURCES.md`) ;
- cinq arguments du programme, puis un panneau bleu listant les domaines couverts par les
  27 modules. Le panneau précise **« Aucun domaine à choisir : chaque apprenant suit les
  27 modules »** : l'apprenant ne compose pas son parcours ;
- texte du panneau en anthracite (6,0:1) et non en blanc (3,0:1 : sous le seuil AA) ;
- menu du haut : « Le programme » (ancre vers les cartes) et « Les 27 modules »
  (`/course/index.php`). Pas d'entrée « Certification » : la page n'existe pas encore. Ces deux
  entrées, comme les boutons « Créer un compte » / « Se connecter », ne s'affichent **que pour les
  visiteurs** — Moodle n'ayant pas de réglage pour cela, elles sont masquées en CSS pour les
  utilisateurs connectés (barre du haut, menu « Plus » et tiroir de gauche), qui disposent de
  « Tableau de bord » et « Mes cours ».

**Chiffres retirés faute de source fiable** (voir `Questions-catalogue-PFTMH-2026-09-15.md`) :

| Retiré | Pourquoi |
|---|---|
| « 6 mois » | Q3 : le catalogue annonce 24 semaines (p. 11), 6 mois (p. 12) et ~17 semaines au Gantt (p. 78) |
| « 60 % de pratique » | Q4 : 40/60 annoncé p. 11, mais les thèmes des 27 fiches donnent 54 % de théorie |
| « 12 / 8 / 7 modules par bloc » | Q16 (ajoutée le 25/09/2026) : le tableau des modules dit 12/8/7, celui des coûts p. 80 dit 7/13/7 |

Reste affiché : 27 modules, 3 blocs, ≈ 500 h, 12/20 — chiffres constants dans le catalogue.

Audit axe-core (WCAG 2.1 A et AA) de la page d'accueil en 1440 px et 412 px : **0 règle en échec**.

---

## Poste de développement déplacé dans WSL (28/09/2026)

**Symptôme.** Plateforme lente en local : 1 à 2 s pour afficher la page d'accueil, plusieurs
minutes pour les opérations qui lisent beaucoup de fichiers.

**Cause mesurée.** Le projet était sur le disque Windows (`C:\Users\...\Documents`), monté dans
les conteneurs. Chaque accès fichier traverse la frontière Windows/Linux :

| Lire les fichiers PHP de `moodle/lib` | Temps |
|---|---|
| Disque Windows monté | 22,0 s |
| Disque du conteneur | 0,33 s |

**Correction.** Le projet, le code Moodle et `moodledata` ont été copiés dans le système de
fichiers d'Ubuntu (WSL 2), à `~/mooc-pftmh-docker-lot0/mooc-pftmh-docker`. La base de données
n'a pas bougé : elle vit dans un volume Docker.

| Page | Avant | Après |
|---|---|---|
| Accueil | 1,0 à 2,3 s | 0,06 s |
| Connexion | 0,56 à 1,3 s | 0,025 s |

**Vérifications après déplacement** : 29 846 fichiers de code et 4 310 fichiers de données
copiés, structure de la base « ok », Moodle 4.5.13+ (Build 20260911), page d'accueil complète
(logo, photos, menu), connexion apprenant et tableau de bord avec ses badges.

**Effet de bord bénéfique pour le déploiement** : le poste de développement tourne désormais sous
le même système que le VPS. Les contournements propres à Windows (`MSYS_NO_PATHCONV` dans les
scripts de sauvegarde, réglages MySQL passés en paramètres de démarrage, envoi des fichiers par
Nginx désactivé en développement) n'ont plus lieu d'être et pourront être retirés ou éprouvés
pour de vrai avant la mise en ligne.

**L'ancien dossier Windows est conservé** tel quel, le temps de valider ; il ne doit plus servir
à démarrer la plateforme.

## Corrections après le passage sous WSL (09/10/2026)

**Adresse d'expédition des e-mails.** Depuis l'installation (11/09), l'adresse no-reply était
`noreply@sambelconsulting-mooc.com` : les deux parties du nom de domaine sont inversées par
rapport au domaine retenu le 22/09, `mooc-sambelconsulting.com`. Sans effet en développement
(Mailpit capte tout), mais en production Amazon SES refuserait d'envoyer depuis un domaine non
vérifié. Corrigé dans `.env.example` : `MOODLE_NOREPLY_ADDRESS=noreply@mooc-sambelconsulting.com`.
Le `.env` local (non versionné) est corrigé de la même façon. Les mentions de l'ancienne adresse
plus haut dans ce journal sont conservées : elles décrivent ce qui était réglé à ces dates.

**Commentaires propres à Windows mis à jour** (`.env.example`, `docker-compose.yml`,
`docker/moodle/config.php`) : ils présentaient comme actuelles des contraintes du disque Windows.
Aucun réglage n'est modifié.

**Reste à faire avant la mise en ligne** : tester l'envoi des fichiers par Nginx
(`MOODLE_XSENDFILE=1`) en local sous WSL, puis l'activer en développement s'il fonctionne, pour que
le poste de développement corresponde à la production.

## Modules — ce qui manque pour les mettre en ligne (état au 16/09/2026)

Le catalogue de formation PFTMH fournit le **cadre** des modules (titres, thèmes, durées,
objectifs, évaluation, bibliographie) mais pas leur **contenu**. Questions correspondantes
envoyées à Sambel : fichier `Questions-catalogue-PFTMH-2026-09-15.md` (dossier SAMBEL-CONSULTING).

### Contenus pédagogiques (27 modules + 4 modules de formation de formateurs)

| Élément manquant | Quantité | Fournisseur |
|---|---|---|
| Syllabus détaillé | 31 | Formateurs, selon le canevas-type à fournir par Sambel (Q12) |
| Supports de cours (présentations, polycopiés, fiches mémo) | 125 thèmes des 27 modules + thèmes des MFF | Formateurs / Sambel |
| Questions du pré-test | 31 | Formateurs |
| Questions des quiz formatifs | ≈ 145 (un par thème) | Formateurs |
| Évaluations sommatives (QCM + étude de cas ou TP selon la fiche) | 31 | Formateurs |
| Grilles d'évaluation des thèmes pratiques (atelier de Dosso) | 1 par thème pratique | Formateurs |
| Grille d'observation pratique à 20 critères (caractéristiques MOOC) | 1 modèle | Sambel |

### Tutoriels

| Élément manquant | Détail |
|---|---|
| Fichiers des 8 tutoriels MINDRAY | Vidéo, livret PDF, quiz et format (SCORM / H5P) ; liste à confirmer (Q9) |
| 3 tutoriels « districts » | Aspirateur, bistouri, hématologie : à produire ; choix à confirmer (Q10) |
| Rattachement de 3 tutoriels | Compresseur (T-P03), ventilateur (T-P04), management de projet (T-P08) (Q11) |

### Ressources en ligne

| Élément | État |
|---|---|
| 23 liens cassés ou absents | Reconstitués et vérifiés (décisions « liens web » ci-dessus) |
| 4 liens probablement en panne | Guide 5S Santé Guinée (M19), ULB-Coopération ×2 (M11, M14), Powering Health (M06, M09, M10) : remplaçants à rechercher |
| 7 liens non vérifiés (sites bloquant les tests automatiques) | Canada (M02), Schneider NF C 15-100 (M03), Schneider accueil (M06, M09), electrical-installation.org (M03, M08), Electronics Tutorials (M04), Microchip (M15), CDC (M20) : à ouvrir dans un navigateur |
| 2 vidéos HUMATEM (SpO2, PNI) | Intégration impossible : lien seulement |
| ≈ 340 références bibliographiques | Ouvrages sous droits : citées, non diffusées |
| Liste des liens corrigés pour Sambel | À rédiger |

### Réponses de Sambel qui touchent les modules

Durées de M17 et M04 (Q1, Q2) · durée du programme (Q3) · répartition théorie / pratique (Q4) ·
crédits (Q5) · intitulés (Q6) · module « Instruments biométriques » (Q7) · 27 ou 31 modules (Q8) ·
paquets SCORM OpenWHO (Q14).

### Éléments de certification et d'organisation non définis

- ~~Condition de délivrance du **certificat global**~~ — **réglé le 17/09/2026** : validation des
  27 modules du programme (décision Sambel).
- **Charte graphique** ENABEL / Sambel pour le thème (lot 5) ; attestations et badges faits
  avec les logos disponibles (validés le 18/09/2026).
- **Signature du Directeur général de Sambel Consulting, M. Mohamed Sambel Cissé** (image),
  à apposer sur les attestations : à fournir par l'utilisatrice ; emplacement réservé en
  attendant.
- Logos récupérés le 17/09/2026 (dans `assets/logos/`) : **Sambel Consulting**
  (`sambel-consulting.png`, 2098 × 792 px, extrait de la présentation
  « Presentation-SAMBEL-CONSULTING-Partenaires.pptx ») et **Enabel** (`enabel.jpg`,
  1200 × 630 px, logo couleur officiel, lien fourni par l'utilisatrice ; version détourée
  `enabel-detoure.png`). Fichiers vectoriels
  de la charte graphique toujours attendus du prestataire design.
- **Liste réelle des participants et des sessions**, avec leurs districts sanitaires (cohortes).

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
| `reglages-niger.php` | Fuseau du site Africa/Niamey, comptes alignés sur le fuseau du site, pays par défaut Niger |
| `lot2-champ-categorie-professionnelle.php` | Options du champ « Catégorie professionnelle » = public cible du catalogue PFTMH |
| `lot3-reglages-activites-evaluation.php` | Lecteur Vimeo, achèvement par défaut, notes sur 20 en moyenne pondérée, quiz et devoirs par défaut |
| `lot3-modeles-questionnaires.php` | Cours caché « Modèles de la plateforme » et modèles de questionnaires du catalogue (§13.2, §13.3) |
| `installer-plugins.sh` | Plugins additionnels en versions figées (certificat, présences, Sharing Cart, restriction par achèvement de cours) |
| `lot4-certification.php` | Réglages certificats, badges, présences, BigBlueButton ; champs de cours PFTMH ; logos ; modèles d'attestation et de certificat (`--recreer-modeles`) |
| `lot5-identite-visuelle.php` | Thème (couleurs, SCSS `assets/theme/pftmh.scss`, logos, icône d'onglet), page d'accueil publique, page de connexion, cours gabarit caché, langues français et haoussa |
| `lot5-tableaux-de-bord.php` | Tableau de bord commun non personnalisable, bloc « Statistiques du programme », 5 rapports personnalisés (`--recreer-rapports`) |
| `lot5-messages.php` / `textes-messages-pftmh.php` | Messages de bienvenue, de badge et d'envoi des certificats (textes réutilisés au lot 7) |
| `lot5-inscription.php` | Catégorie professionnelle obligatoire à la création de compte, demandes de création de cours désactivées |
| `lot6-cache-redis.php` | Caches applicatifs de Moodle dans Redis (à rejouer après une restauration) |
| `lot6-mobile.php` | Application mobile : services web, service Moodle Mobile, téléchargement hors ligne |
| `lot6-supprimer-donnees-test.php` | Liste (et supprime avec `--confirmer`) les comptes, cours et cohortes de test |
| `sauvegarde.sh` / `restauration.sh` | Sauvegarde chiffrée AES-256 (base + fichiers, rétention 30 jours) et restauration complète |
| `audit-accessibilite.js` | Audit WCAG 2.1 A/AA (axe-core) des pages principales (réutilisé au lot 11) |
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

*Journal démarré le 10 septembre 2026, mis à jour le 9 octobre 2026. Une entrée est
ajoutée à chaque composant installé ou réglage modifié, dans l'ordre chronologique réel
des opérations.*
