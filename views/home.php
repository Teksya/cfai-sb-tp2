<section class="px-4 pt-14 pb-10 sm:px-8 sm:pt-20">
    <p class="flex items-center gap-2 font-mono text-xs text-ok"><span class="status-dot animate-pulse"></span><?= (int) $stockCount ?> serveurs disponibles maintenant</p>
    <h1 class="mt-5 animate-[fade-up_0.6s_ease-out] text-4xl font-semibold tracking-tight sm:text-6xl">
        Vos serveurs de jeu,<br><span class="text-faint">prêts en quelques minutes.</span>
    </h1>
    <div class="mt-8 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
        <p class="max-w-[46ch] text-lg text-muted">Louez un serveur dédié pour Minecraft, Valheim, Rust et plus. Ressources garanties, sauvegardes automatiques, résiliable à tout moment.</p>
        <div class="flex flex-wrap gap-3">
            <a href="<?= e(url('/servers')) ?>" class="btn btn-primary">Voir les serveurs</a>
            <a href="<?= e(url('/register')) ?>" class="btn btn-ghost">Créer un compte</a>
        </div>
    </div>
</section>

<section class="px-2 pb-14 sm:px-8">
    <div data-console class="card overflow-hidden shadow-2xl shadow-accent/10">
        <div class="flex items-center gap-3 border-b border-line px-4 py-3 font-mono text-sm">
            <span>minecraft-survie</span>
            <span class="text-faint max-sm:hidden">· Paris · :25565</span>
            <span class="ml-auto flex items-center gap-2 text-ok"><span class="status-dot animate-pulse"></span>en ligne</span>
        </div>
        <div class="grid grid-cols-3 border-b border-line font-mono text-sm">
            <p class="border-r border-line px-4 py-3"><span class="block text-xs text-faint">cpu</span><span data-stat="9-22">14</span> %</p>
            <p class="border-r border-line px-4 py-3"><span class="block text-xs text-faint">mémoire</span>1,2 / 4 Go</p>
            <p class="px-4 py-3"><span class="block text-xs text-faint">joueurs</span><span data-stat="10-14">12</span> / 20</p>
        </div>
        <div class="space-y-1 bg-neutral-950 px-4 py-4 font-mono text-sm text-neutral-400">
            <p data-line><span class="text-neutral-600">[08:12:01]</span> <span data-text>Démarrage du serveur Minecraft 1.21</span></p>
            <p data-line><span class="text-neutral-600">[08:12:03]</span> <span data-text>Chargement du monde "survie"</span></p>
            <p data-line><span class="text-neutral-600">[08:12:06]</span> <span data-text>Serveur prêt en 3,1 s</span></p>
            <p data-line><span class="text-neutral-600">[08:12:40]</span> <span data-text>Alex a rejoint la partie</span></p>
            <p data-line><span class="text-neutral-600">[08:14:02]</span> <span data-text>Sauvegarde automatique terminée</span></p>
            <p class="text-neutral-100"><span class="text-blue-400">&gt;</span> <span class="animate-pulse">_</span></p>
        </div>
    </div>
</section>

<section class="flex flex-wrap border-t border-line font-mono text-sm">
    <p class="flex items-center gap-2 border-r border-line px-4 py-3 sm:px-8"><span class="text-faint">jeux</span><span data-count="<?= (int) $gameCount ?>"><?= (int) $gameCount ?></span></p>
    <p class="flex items-center gap-2 border-r border-line px-4 py-3 sm:px-8"><span class="text-faint">datacenters</span><span data-count="<?= (int) $datacenterCount ?>"><?= (int) $datacenterCount ?></span></p>
    <p class="flex items-center gap-2 border-r border-line px-4 py-3 sm:px-8"><span class="text-faint">en stock</span><span data-count="<?= (int) $stockCount ?>"><?= (int) $stockCount ?></span></p>
    <?php if ($minPrice !== null): ?>
        <p class="flex items-center gap-2 px-4 py-3 sm:px-8"><span class="text-faint">dès</span><?= price($minPrice) ?><span class="text-faint">/ mois</span></p>
    <?php endif; ?>
</section>

<section class="overflow-hidden border-t border-line [mask-image:linear-gradient(90deg,transparent,#000_8%,#000_92%,transparent)]" aria-label="Jeux disponibles">
    <ul class="flex w-max animate-[marquee_40s_linear_infinite] hover:[animation-play-state:paused] motion-reduce:animate-none">
        <?php foreach ([false, true] as $isCopy): ?>
            <?php foreach ($servers as $server): ?>
                <li class="w-56 shrink-0 border-r border-line" <?= $isCopy ? 'aria-hidden="true"' : '' ?>>
                    <a href="<?= e(url('/servers/' . $server['id'])) ?>" class="group flex flex-col gap-8 p-5 transition-colors hover:bg-raised" <?= $isCopy ? 'tabindex="-1"' : '' ?>>
                        <span class="icon text-2xl text-faint transition-colors group-hover:text-accent"><?= e($server['icon']) ?></span>
                        <span>
                            <span class="block truncate text-sm"><?= e($server['game']) ?></span>
                            <span class="font-mono text-xs text-faint">:<?= (int) $server['port'] ?></span>
                        </span>
                    </a>
                </li>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </ul>
</section>

<section data-reveal class="grid border-t border-line lg:grid-cols-[5fr_7fr]">
    <div class="flex flex-col p-6 sm:p-8 lg:py-16">
        <p class="flex items-center gap-2 font-mono text-xs text-violet"><span class="status-dot"></span>isolation</p>
        <h2 class="mt-4 text-3xl font-semibold tracking-tight sm:text-4xl">Voisins bruyants,<br><span class="text-faint">sous contrôle.</span></h2>
        <p class="mt-5 max-w-[46ch] text-muted">Chaque serveur tourne dans son propre conteneur, avec un quota de processeur et de mémoire. Quand la fête bat son plein chez l'un, il est freiné à sa limite : ses voisins gardent toute leur puissance.</p>
        <p class="mt-auto pt-8 font-mono text-xs text-faint">Cliquez sur une maison pour y déplacer la fête.</p>
    </div>
    <figure data-street class="border-t border-line lg:border-t-0 lg:border-l">
        <canvas data-street-canvas width="224" height="156" role="img" aria-label="Trois maisons représentent trois serveurs. La fête passe de l'une à l'autre et seule la maison qui la reçoit atteint son quota de processeur." class="block h-auto w-full cursor-pointer [image-rendering:pixelated]"></canvas>
        <ul class="grid grid-cols-3 divide-x divide-line border-t border-line font-mono text-xs">
            <?php foreach ([['minecraft-survie', 200], ['rust-hardcore', 400], ['valheim-viking', 200]] as $index => [$name, $limit]): ?>
                <li data-meter data-limit="<?= $limit ?>" class="min-w-0 p-3 sm:p-4">
                    <p class="flex items-baseline justify-between gap-2">
                        <button type="button" data-house="<?= $index ?>" class="cursor-pointer truncate text-fg transition-colors hover:text-accent"><?= $name ?></button>
                        <span data-state class="shrink-0 text-faint max-sm:hidden">au repos</span>
                    </p>
                    <canvas data-spark width="72" height="16" class="mt-3 block h-8 w-full [image-rendering:pixelated]"></canvas>
                    <p class="mt-2 text-faint"><span data-pct class="text-muted">5</span> % <span class="max-sm:hidden">sur <?= $limit ?> %</span></p>
                </li>
            <?php endforeach; ?>
        </ul>
    </figure>
</section>

<section data-reveal class="border-t border-line">
    <div class="flex items-baseline justify-between gap-4 px-4 py-6 sm:px-8">
        <h2>Serveurs populaires</h2>
        <a href="<?= e(url('/servers')) ?>" class="link text-sm text-muted">Tout le catalogue</a>
    </div>
    <div class="grid gap-4 px-4 pb-10 sm:grid-cols-2 sm:px-8 lg:grid-cols-3">
        <?php foreach (array_slice($servers, 0, 3) as $server): ?>
            <?php require ROOT_PATH . '/views/partials/server-card.php'; ?>
        <?php endforeach; ?>
    </div>
</section>

<section data-reveal class="grid gap-px border-t border-line bg-line sm:grid-cols-2">
    <div class="bg-bg p-6 sm:p-8">
        <p class="flex items-center gap-2 font-mono text-xs text-ok"><span class="status-dot"></span>europe</p>
        <h3 class="mt-4 text-2xl font-semibold tracking-tight">Hébergé en Europe,<br><span class="text-faint">au plus près de vous.</span></h3>
        <p class="mt-3 text-muted">Paris, Francfort, Londres ou Amsterdam : choisissez le datacenter le plus proche de vos joueurs.</p>
    </div>
    <div class="bg-bg p-6 sm:p-8">
        <p class="flex items-center gap-2 font-mono text-xs text-accent"><span class="status-dot"></span>sauvegardes</p>
        <h3 class="mt-4 text-2xl font-semibold tracking-tight">Sauvegardes<br><span class="text-faint">automatiques.</span></h3>
        <p class="mt-3 text-muted">Une sauvegarde quotidienne de votre monde, gardée en sécurité dans un autre datacenter.</p>
    </div>
    <div class="bg-bg p-6 sm:p-8">
        <p class="flex items-center gap-2 font-mono text-xs text-violet"><span class="status-dot"></span>sécurité</p>
        <h3 class="mt-4 text-2xl font-semibold tracking-tight">Compte protégé<br><span class="text-faint">à chaque étape.</span></h3>
        <p class="mt-3 text-muted">Adresse e-mail vérifiée, double authentification par code et réinitialisation sécurisée du mot de passe.</p>
    </div>
    <div class="bg-bg p-6 sm:p-8">
        <p class="flex items-center gap-2 font-mono text-xs text-warn"><span class="status-dot"></span>sans engagement</p>
        <h3 class="mt-4 text-2xl font-semibold tracking-tight">Résiliable<br><span class="text-faint">à tout moment.</span></h3>
        <p class="mt-3 text-muted">Louez de 1 à 12 mois et résiliez en un clic depuis votre espace client.</p>
    </div>
</section>

<section data-reveal class="border-t border-line px-4 py-14 sm:px-8">
    <h2 class="text-3xl font-semibold tracking-tight sm:text-4xl">Trois étapes<br><span class="text-faint">pour jouer.</span></h2>
    <ol class="mt-10 grid gap-8 sm:grid-cols-3">
        <li class="grid grid-cols-[2rem_1fr] gap-x-3">
            <span class="font-mono text-sm text-faint">01</span>
            <div>
                <p class="font-medium">Créez votre compte</p>
                <p class="mt-1 text-sm text-muted">Un e-mail, un mot de passe et un code de confirmation.</p>
            </div>
        </li>
        <li class="grid grid-cols-[2rem_1fr] gap-x-3">
            <span class="font-mono text-sm text-faint">02</span>
            <div>
                <p class="font-medium">Choisissez un serveur</p>
                <p class="mt-1 text-sm text-muted">Votre jeu, votre datacenter et la durée de location.</p>
            </div>
        </li>
        <li class="grid grid-cols-[2rem_1fr] gap-x-3">
            <span class="font-mono text-sm text-faint">03</span>
            <div>
                <p class="font-medium">Invitez vos amis</p>
                <p class="mt-1 text-sm text-muted">Partagez l'adresse affichée dans votre espace et lancez la partie.</p>
            </div>
        </li>
    </ol>
</section>

<section id="faq" data-reveal class="scroll-mt-20 border-t border-line px-4 py-14 sm:px-8">
    <h2 class="text-3xl font-semibold tracking-tight sm:text-4xl">Questions<br><span class="text-faint">fréquentes.</span></h2>
    <div class="mt-8 divide-y divide-line border-y border-line">
        <?php foreach ([
            ['Combien de temps pour avoir mon serveur ?', 'Le serveur vous est réservé dès la validation de la location. Son adresse de connexion apparaît aussitôt dans votre espace client.'],
            ['Comment mes amis rejoignent-ils le serveur ?', 'Ouvrez le détail de votre location : l\'adresse et le port y sont affichés, avec un bouton pour les copier.'],
            ['Puis-je résilier quand je veux ?', 'Oui. Depuis « Mon espace », ouvrez la location et cliquez sur « Résilier la location ». Le serveur est libéré immédiatement.'],
            ['Comment sécuriser mon compte ?', 'Activez la double authentification dans votre profil : un code à 6 chiffres vous sera envoyé par e-mail à chaque connexion.'],
        ] as [$question, $answer]): ?>
            <details class="group py-4">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-medium [&::-webkit-details-marker]:hidden">
                    <?= e($question) ?>
                    <span class="icon text-faint transition-transform group-open:rotate-45">add</span>
                </summary>
                <p class="mt-3 max-w-[70ch] animate-[fade-up_0.3s_ease-out] text-muted"><?= e($answer) ?></p>
            </details>
        <?php endforeach; ?>
    </div>
</section>

<section data-reveal class="relative overflow-hidden border-t border-line bg-[radial-gradient(ellipse_at_bottom,rgba(61,123,253,0.18),transparent_60%)] px-4 py-24 text-center sm:px-8 sm:py-32">
    <h2 class="mx-auto max-w-[16ch] text-4xl font-semibold tracking-tight sm:text-6xl">Lancez votre serveur <span class="text-accent">avec Spawnly.</span></h2>
    <p class="mx-auto mt-6 max-w-[46ch] text-lg text-muted">Sans engagement, prêt en quelques minutes, résiliable depuis votre espace client.</p>
    <div class="mt-9 flex flex-wrap justify-center gap-3">
        <a href="<?= e(url('/servers')) ?>" class="btn btn-primary">Voir les serveurs</a>
        <a href="<?= e(url('/register')) ?>" class="btn btn-ghost">Créer un compte</a>
    </div>
</section>

<script type="module" src="<?= e(url('/assets/js/home.js')) ?>"></script>
