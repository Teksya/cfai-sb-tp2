<?php

declare(strict_types=1);

use App\Database;
use App\Mailer;
use App\Models\Rental;
use App\Models\Setting;
use App\Models\User;

const ADMIN_PAGES = ['/admin', '/admin/users', '/admin/password', '/admin/emails', '/admin/maintenance'];

return [
    'un visiteur est renvoyé vers la connexion depuis le panel' => function () {
        $browser = new Browser();

        foreach (ADMIN_PAGES as $page) {
            $response = $browser->get($page);
            assertSame(302, $response['status'], $page);
            assertSame('/login', $response['location'], $page);
        }

        assertSame(401, $browser->json('/api/admin/password', [])['status']);
    },

    'un utilisateur normal reçoit une erreur 403' => function () {
        $browser = loggedIn(createUser());

        foreach (ADMIN_PAGES as $page) {
            assertSame(403, $browser->get($page)['status'], $page);
        }

        assertSame(403, $browser->json('/api/admin/maintenance', ['enabled' => '1'])['status']);
        assertTrue(!str_contains($browser->get('/')['body'], 'admin_panel_settings'), 'Le lien Admin est caché aux utilisateurs.');
    },

    'un administrateur voit les cinq pages du panel et le lien Admin' => function () {
        $browser = loggedIn(createUser(['role' => 'admin']));

        foreach (ADMIN_PAGES as $page) {
            assertSame(200, $browser->get($page)['status'], $page);
        }

        assertTrue(str_contains($browser->get('/')['body'], 'admin_panel_settings'), "Le lien Admin s'affiche.");
    },

    "l'administrateur change le rôle d'un compte, mais pas le sien" => function () {
        $admin = createUser(['role' => 'admin']);
        $user = createUser();
        $browser = loggedIn($admin);

        assertSame(['redirect' => '/admin/users'], $browser->json("/api/admin/users/{$user['id']}/role", ['role' => 'admin'])['json']);
        assertSame('admin', User::find($user['id'])['role']);
        assertSame(422, $browser->json("/api/admin/users/{$user['id']}/role", ['role' => 'root'])['status']);
        assertSame(422, $browser->json("/api/admin/users/{$admin['id']}/role", ['role' => 'user'])['status']);
        assertSame('admin', User::find($admin['id'])['role']);
    },

    "un compte rétrogradé perd l'accès sans se reconnecter" => function () {
        $user = createUser(['role' => 'admin']);
        $browser = loggedIn($user);
        User::setRole($user['id'], 'user');

        assertSame(403, $browser->get('/admin')['status']);
    },

    "l'administrateur supprime un compte sans location, ni le sien ni un compte qui a loué" => function () {
        $admin = createUser(['role' => 'admin']);
        $user = createUser();
        $renter = createUser();
        Rental::create(1, $renter['id'], date('Y-m-d'), date('Y-m-d', strtotime('+1 month')), 10.0);
        $browser = loggedIn($admin);

        assertSame(['redirect' => '/admin/users'], $browser->json("/api/admin/users/{$user['id']}/delete")['json']);
        assertSame(null, User::find($user['id']));
        assertSame(422, $browser->json("/api/admin/users/{$renter['id']}/delete")['status']);
        assertSame(422, $browser->json("/api/admin/users/{$admin['id']}/delete")['status']);
        assertSame(404, $browser->json('/api/admin/users/999999/delete')['status']);
    },

    "l'administrateur définit le mot de passe d'un utilisateur" => function () {
        $user = createUser();
        $browser = loggedIn(createUser(['role' => 'admin']));

        assertSame(422, $browser->json('/api/admin/password', ['user_id' => $user['id'], 'password' => 'court'])['status']);
        assertSame(422, $browser->json('/api/admin/password', ['user_id' => 0, 'password' => 'nouveau-mdp'])['status']);
        assertSame(200, $browser->json('/api/admin/password', ['user_id' => $user['id'], 'password' => 'nouveau-mdp'])['status']);

        assertTrue(password_verify('nouveau-mdp', User::find($user['id'])['password_hash']), 'Le nouveau mot de passe est enregistré.');
        assertSame(['redirect' => '/rentals'], (new Browser())->json('/api/auth/login', ['email' => $user['email'], 'password' => 'nouveau-mdp'])['json']);
    },

    "l'e-mail de test est écrit dans le journal quand aucun envoi n'est configuré" => function () {
        $browser = loggedIn(createUser(['role' => 'admin']));

        assertSame(422, $browser->json('/api/admin/emails/test', ['email' => 'pas-une-adresse'])['status']);
        assertSame(
            ['message' => "Aucun envoi n'est configuré : l'e-mail a été écrit dans le journal (logs/)."],
            $browser->json('/api/admin/emails/test', ['email' => 'test@example.test'])['json']
        );
    },

    'la configuration SMTP est enregistrée et le mot de passe gardé quand le champ est vide' => function () {
        $browser = loggedIn(createUser(['role' => 'admin']));
        $smtp = ['host' => 'mail.example.test', 'port' => '465', 'encryption' => 'ssl', 'username' => 'site@example.test'];

        assertSame(422, $browser->json('/api/admin/emails/smtp', ['host' => 'smtp://mail.example.test'] + $smtp)['status']);
        assertSame(422, $browser->json('/api/admin/emails/smtp', ['username' => 'site'] + $smtp)['status']);
        assertSame(['redirect' => '/admin/emails'], $browser->json('/api/admin/emails/smtp', $smtp + ['password' => 'secret-smtp'])['json']);
        $browser->json('/api/admin/emails/smtp', ['port' => '587', 'encryption' => 'tls'] + $smtp + ['password' => '']);

        assertSame('587', Setting::get('smtp_port'));
        assertSame('secret-smtp', Setting::get('smtp_password'));
        assertSame('smtp', Mailer::transport());
        assertTrue(!str_contains($browser->get('/admin/emails')['body'], 'secret-smtp'), "Le mot de passe n'est jamais renvoyé à la page.");
    },

    "un serveur SMTP injoignable renvoie une erreur et n'interrompt pas le site" => function () {
        $browser = loggedIn(createUser(['role' => 'admin']));
        $browser->json('/api/admin/emails/smtp', ['host' => '127.0.0.1', 'port' => '1', 'encryption' => 'tls', 'username' => 'site@example.test']);

        assertSame(502, $browser->json('/api/admin/emails/test', ['email' => 'test@example.test'])['status']);
    },

    'la maintenance ferme le site aux visiteurs mais pas aux administrateurs' => function () {
        $admin = createUser(['role' => 'admin']);
        $adminBrowser = loggedIn($admin);
        $visitor = new Browser();
        $user = loggedIn(createUser());

        assertSame(['redirect' => '/admin/maintenance'], $adminBrowser->json('/api/admin/maintenance', ['enabled' => '1', 'message' => 'Retour vers 14 h.'])['json']);

        $page = $visitor->get('/servers');
        assertSame(503, $page['status']);
        assertTrue(str_contains($page['body'], 'Retour vers 14 h.'), 'Le message est affiché.');
        assertSame(503, $visitor->get('/api/servers')['status']);
        assertSame(503, $user->get('/rentals')['status']);
        assertSame(200, $visitor->get('/login')['status']);
        assertSame(200, $adminBrowser->get('/servers')['status']);
        assertTrue(str_contains($adminBrowser->get('/')['body'], 'Mode maintenance actif'), "L'administrateur voit le bandeau.");
        assertSame(['redirect' => '/rentals'], (new Browser())->json('/api/auth/login', ['email' => $admin['email'], 'password' => TEST_PASSWORD])['json']);

        $adminBrowser->json('/api/admin/maintenance', ['enabled' => '0']);
        assertSame(200, $visitor->get('/servers')['status']);
    },

    'les actions du panel sont inscrites dans le journal d\'audit' => function () {
        $user = createUser();
        $browser = loggedIn(createUser(['role' => 'admin']));
        $browser->json('/api/admin/password', ['user_id' => $user['id'], 'password' => 'nouveau-mdp']);
        $browser->json('/api/admin/maintenance', ['enabled' => '1']);

        assertSame(
            ['password_reset_by_admin', 'maintenance_enabled'],
            Database::connection()->query('SELECT action FROM audit_logs ORDER BY id')->fetchAll(PDO::FETCH_COLUMN)
        );
    },
];
