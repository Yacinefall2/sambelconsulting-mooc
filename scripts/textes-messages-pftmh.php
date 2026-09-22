<?php
// Textes des messages PFTMH validés le 18/09/2026, révisés le 21/09/2026 (sans pré-test ni choix de module) (lot 5). Inclus par lot5-messages.php et par
// le script de création des cours du lot 7, qui les pose sur chaque module et chaque badge.
//
//   bienvenue      message envoyé à l'inscription dans un module (inscription manuelle, import
//                  CSV, auto-inscription ; l'inscription par cohorte n'envoie pas de message)
//                  Variables Moodle : {$a->firstname}, {$a->coursename}…
//   badge_module / badge_certification   objet et corps du message joint au badge
//                  Variables Moodle : %username%, %badgename%, %badgelink%
//   certificat     chaînes du plugin de certificat (texte commun à l'attestation et au certificat)

defined('MOODLE_INTERNAL') || die();

return [
    'bienvenue' => <<<'TXT'
<p>Bonjour {$a->firstname},</p>
<p>Vous êtes inscrit(e) au module « {$a->coursename} » du Programme de Formation des Techniciens de Maintenance Hospitalière (PFTMH).</p>
<p>Suivez les thèmes dans l'ordre ; un quiz d'entraînement termine chaque thème. Le module est validé avec une <strong>note globale d'au moins 12/20</strong> : vous recevez alors votre attestation de réussite et votre badge.</p>
<p>Votre progression s'affiche sur votre tableau de bord. Pour toute question, écrivez à votre formateur par la messagerie de la plateforme.</p>
<p>Bonne formation,<br>L'équipe Sambel Consulting</p>
TXT,

    'badge_module' => [
        'objet' => 'Félicitations, vous avez validé un module du PFTMH !',
        'message' => <<<'TXT'
<p>Bonjour %username%,</p>
<p>Félicitations ! Vous avez validé le module « %badgename% » du Programme de Formation des Techniciens de Maintenance Hospitalière.</p>
<p>Votre badge numérique vous a été délivré. Il est vérifiable en ligne et vous pouvez le partager sur LinkedIn : %badgelink%</p>
<p>Votre attestation de réussite (PDF) vous parvient dans un message séparé.</p>
<p>Poursuivez votre parcours : le certificat de fin de programme est délivré après la validation des 27 modules.</p>
<p>L'équipe Sambel Consulting</p>
TXT,
    ],

    'badge_certification' => [
        'objet' => 'Félicitations, vous avez terminé le programme PFTMH !',
        'message' => <<<'TXT'
<p>Bonjour %username%,</p>
<p>Félicitations ! Vous avez validé l'ensemble des 27 modules du Programme de Formation des Techniciens de Maintenance Hospitalière. Cette formation est reconnue par le Ministère de la Santé Publique et de l'Hygiène Publique du Niger.</p>
<p>Votre badge de certification vous a été délivré : %badgelink%</p>
<p>Votre certificat de fin de programme (PDF) vous parvient dans un message séparé.</p>
<p>L'équipe Sambel Consulting</p>
TXT,
    ],

    // Message envoyé à la création d'un compte (confirmation de l'adresse), validé le 21/09/2026.
    // Chaînes du cœur de Moodle ; variables : {$a->firstname}, {$a->link}, {$a->admin} (signature du
    // support : « L'équipe Sambel Consulting », réglée au lot 2).
    'confirmation' => [
        'emailconfirmationsubject' => 'Bienvenue dans le programme PFTMH : confirmez votre compte',
        'emailconfirmation' => 'Bonjour {$a->firstname},

Bienvenue sur la plateforme de formation du <strong>Programme de Formation des Techniciens de Maintenance Hospitalière (PFTMH)</strong>.

Pour activer votre compte, cliquez sur le lien ci-dessous :

<a href="{$a->link}">Confirmer mon compte</a>

Une fois votre compte activé, l\'équipe du programme vous inscrit aux modules de votre session. Ils apparaîtront alors sur votre tableau de bord.

Chaque module validé avec une note d\'au moins 12/20 vous donne une attestation de réussite et un badge ; la validation des 27 modules vous donne le certificat de fin de programme.

Si vous n\'avez pas demandé ce compte, ignorez simplement ce message.

{$a->admin}',
    ],

    'certificat' => [
        'emailstudentsubject' => '{$a->certificatename} — {$a->coursefullname}',
        'emailstudentgreeting' => 'Bonjour {$a},',
        'emailstudentbody' => 'Veuillez trouver ci-joint votre document « {$a->certificatename} » pour « {$a->coursefullname} ».'
            . '<br><br>Il porte un QR code et un code de vérification : toute personne, un employeur par exemple, '
            . 'peut en vérifier l\'authenticité en ligne, sans compte.',
        'emailstudentbodyplaintext' => 'Veuillez trouver ci-joint votre document « {$a->certificatename} » pour « {$a->coursefullname} ».'
            . "\n\nIl porte un QR code et un code de vérification : toute personne, un employeur par exemple, "
            . 'peut en vérifier l\'authenticité en ligne, sans compte.',
        'emailstudentcertificatelinktext' => 'Voir et télécharger votre document',
    ],
];
