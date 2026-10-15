<?php

$treatments = [
    ['Compte', 'Nom, adresse e-mail, mot de passe haché (Argon2id), date de confirmation de l\'e-mail, choix de la double authentification, date d\'inscription', 'Gérer votre compte et vous connecter', 'Exécution des conditions générales', 'Tant que le compte existe'],
    ['Codes de vérification', 'Code haché, usage, nombre d\'essais, date d\'expiration', 'Confirmer l\'e-mail, la connexion ou un nouveau mot de passe', 'Exécution des conditions générales', 'Utilisable 10 minutes ; supprimé dès qu\'il est utilisé ou remplacé'],
    ['Locations', 'Offre louée, dates de début, de fin et de résiliation, montant', 'Fournir le service et votre historique', 'Exécution des conditions générales', 'Tant que le compte existe'],
    ['Tentatives de connexion échouées', 'Empreinte SHA-256 de l\'adresse saisie (jamais l\'adresse en clair), adresse IP, date', 'Bloquer les attaques par essais de mots de passe', 'Intérêt légitime (sécurité)', 'Comptées sur une heure ; effacées quand le bon mot de passe est saisi'],
    ['Journal des actions sensibles', 'Action (mot de passe changé ou réinitialisé, double authentification, résiliation), adresse IP, date', 'Tracer les opérations sur le compte', 'Intérêt légitime (sécurité)', 'Conservé ; détaché du compte s\'il est supprimé'],
    ['Journal technique', 'Erreurs du site ; sans clé Mailjet, contenu des e-mails non envoyés (adresse, code)', 'Dépanner le site', 'Intérêt légitime (bon fonctionnement)', 'Un fichier par jour sur le poste'],
];
?>
<section class="px-4 py-10 sm:px-8 sm:py-14">
    <h1 class="text-4xl font-semibold tracking-tight sm:text-5xl">Politique<br><span class="text-faint">de confidentialité.</span></h1>
    <p class="mt-4 font-mono text-xs text-faint">Mise à jour le 15/10/2026</p>
</section>

<section class="border-t border-line px-4 py-10 sm:px-8">
    <div class="max-w-3xl space-y-10">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">Responsable du traitement</h2>
            <p class="mt-3 leading-relaxed text-muted">Olivier DUTOIT, éditeur de ce projet pédagogique (voir les <a href="<?= e(url('/legal')) ?>" class="link">mentions légales</a>). Contact : par le <a href="https://github.com/Teksya/cfai-tp2-sb-site" class="link">dépôt GitHub du projet</a>.</p>
        </div>

        <div>
            <h2 class="text-xl font-semibold tracking-tight">Données collectées</h2>
            <p class="mt-3 leading-relaxed text-muted">Le site ne collecte que les données nécessaires au service. Il ne fait ni publicité, ni mesure d'audience, ni revente de données.</p>
        </div>
    </div>

    <div class="mt-6 overflow-x-auto">
        <table class="w-full min-w-[48rem] border-collapse text-left text-sm">
            <thead class="font-mono text-xs text-faint">
                <tr class="border-b border-line">
                    <th class="py-3 pr-4 font-normal">Traitement</th>
                    <th class="py-3 pr-4 font-normal">Données</th>
                    <th class="py-3 pr-4 font-normal">Finalité</th>
                    <th class="py-3 pr-4 font-normal">Base légale</th>
                    <th class="py-3 font-normal">Conservation</th>
                </tr>
            </thead>
            <tbody class="text-muted">
                <?php foreach ($treatments as [$name, $data, $purpose, $basis, $retention]): ?>
                    <tr class="border-b border-line align-top">
                        <td class="py-3 pr-4 font-medium text-fg"><?= e($name) ?></td>
                        <td class="py-3 pr-4"><?= e($data) ?></td>
                        <td class="py-3 pr-4"><?= e($purpose) ?></td>
                        <td class="py-3 pr-4"><?= e($basis) ?></td>
                        <td class="py-3"><?= e($retention) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="mt-10 max-w-3xl space-y-10">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">Destinataires</h2>
            <ul class="mt-3 list-disc space-y-1 pl-5 leading-relaxed text-muted">
                <li><strong class="font-medium text-fg">Mailjet</strong>, sous-traitant pour l'envoi des e-mails : reçoit votre nom, votre adresse et le contenu du message. Uniquement si une clé d'API est configurée.</li>
                <li><strong class="font-medium text-fg">Google Fonts</strong> : pour afficher les polices et les icônes, votre navigateur contacte les serveurs de Google, qui reçoivent votre adresse IP. Google peut traiter ces données hors de l'Union européenne.</li>
            </ul>
            <p class="mt-3 leading-relaxed text-muted">Aucune autre personne ou société n'a accès à vos données.</p>
        </div>

        <div>
            <h2 class="text-xl font-semibold tracking-tight">Cookies et stockage local</h2>
            <ul class="mt-3 list-disc space-y-1 pl-5 leading-relaxed text-muted">
                <li>Un seul cookie, <span class="font-mono text-sm">PHPSESSID</span>, qui garde votre session ouverte. Il est indispensable, inaccessible au JavaScript et effacé à la fermeture du navigateur.</li>
                <li>Votre choix de thème clair ou sombre est gardé dans le stockage local de votre navigateur (<span class="font-mono text-sm">localStorage</span>) et n'est jamais envoyé au site.</li>
            </ul>
            <p class="mt-3 leading-relaxed text-muted">Aucun traceur n'étant utilisé, aucun consentement n'est demandé.</p>
        </div>

        <div>
            <h2 class="text-xl font-semibold tracking-tight">Sécurité</h2>
            <p class="mt-3 leading-relaxed text-muted">Mots de passe et codes sont hachés, jamais stockés en clair. Les formulaires sont protégés contre la falsification de requêtes, les tentatives de connexion sont limitées et le cookie de session devient sécurisé dès que le site est servi en HTTPS.</p>
        </div>

        <div>
            <h2 class="text-xl font-semibold tracking-tight">Vos droits</h2>
            <p class="mt-3 leading-relaxed text-muted">Vous pouvez accéder à vos données, les faire corriger ou effacer, en limiter le traitement, vous y opposer ou les récupérer dans un format lisible. Votre nom se modifie directement depuis votre <a href="<?= e(url('/profile')) ?>" class="link">profil</a> ; pour les autres demandes, dont la suppression du compte, écrivez-nous par le dépôt GitHub du projet.</p>
            <p class="mt-3 leading-relaxed text-muted">Si vous estimez que vos droits ne sont pas respectés, vous pouvez adresser une réclamation à la CNIL (<a href="https://www.cnil.fr" class="link">cnil.fr</a>).</p>
        </div>
    </div>
</section>
