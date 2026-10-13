<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Mailer;
use App\Models\AuditLog;
use App\Models\LoginAttempt;
use App\Models\User;
use App\Models\VerificationCode;

final class AuthController
{
    private const CODE_MAILS = [
        'register' => ['Confirmez votre adresse e-mail', 'Voici votre code pour confirmer votre inscription :'],
        'login' => ['Votre code de connexion', 'Voici votre code pour vous connecter :'],
        'reset_password' => ['Réinitialisation de votre mot de passe', 'Voici votre code pour choisir un nouveau mot de passe :'],
    ];

    public function me(): void
    {
        json(['user' => Auth::user()]);
    }

    public function register(): void
    {
        $data = requestBody();
        $name = trim((string) ($data['name'] ?? ''));
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');

        if ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($password) < 8) {
            json(['error' => 'Nom, email valide et mot de passe de 8 caractères minimum sont requis.'], 422);
        }

        if (User::findByEmail($email) !== null) {
            json(['error' => 'Cet email est déjà utilisé.'], 409);
        }

        $userId = User::create($name, $email, password_hash($password, User::PASSWORD_ALGORITHM));
        $this->startVerification(['id' => $userId, 'name' => $name, 'email' => $email], 'register');

        json(['redirect' => '/verify'], 201);
    }

    public function login(): void
    {
        $data = requestBody();
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');
        $ipAddress = $_SERVER['REMOTE_ADDR'];
        $secondsToWait = LoginAttempt::secondsToWait($email, $ipAddress);

        if ($secondsToWait > 0) {
            $minutes = (int) ceil($secondsToWait / 60);
            json(['error' => "Trop de tentatives de connexion. Réessayez dans {$minutes} minute" . ($minutes > 1 ? 's.' : '.')], 429);
        }

        $user = User::findByEmail($email);

        if ($user === null || !password_verify($password, $user['password_hash'])) {
            LoginAttempt::record($email, $ipAddress);
            json(['error' => 'Email ou mot de passe incorrect.'], 401);
        }

        LoginAttempt::clear($email);

        if (password_needs_rehash($user['password_hash'], User::PASSWORD_ALGORITHM)) {
            User::updatePassword($user['id'], password_hash($password, User::PASSWORD_ALGORITHM));
        }

        if ($user['email_verified_at'] === null) {
            $this->startVerification($user, 'register');
            json(['redirect' => '/verify']);
        }

        if ($user['two_factor_enabled']) {
            $this->startVerification($user, 'login');
            json(['redirect' => '/verify']);
        }

        Auth::login($user);

        json(['redirect' => '/rentals']);
    }

    public function verify(): void
    {
        $pending = $_SESSION['pending'] ?? null;
        $code = trim((string) (requestBody()['code'] ?? ''));

        if ($pending === null || $pending['purpose'] === 'reset_password') {
            json(['error' => 'Aucune vérification en cours.'], 400);
        }

        if (!VerificationCode::verify($pending['user_id'], $pending['purpose'], $code)) {
            json(['error' => 'Code invalide ou expiré.'], 422);
        }

        unset($_SESSION['pending']);
        $user = User::find($pending['user_id']);

        if ($pending['purpose'] === 'register') {
            User::markVerified($user['id']);
            Mailer::send($user['email'], $user['name'], 'Bienvenue sur Spawnly', 'welcome', ['name' => $user['name']]);
        }

        Auth::login($user);

        json(['redirect' => '/rentals']);
    }

    public function resend(): void
    {
        $pending = $_SESSION['pending'] ?? null;

        if ($pending === null) {
            json(['error' => 'Aucune vérification en cours.'], 400);
        }

        if ($pending['user_id'] !== null) {
            if (VerificationCode::sentRecently($pending['user_id'], $pending['purpose'])) {
                json(['error' => 'Patientez une minute avant de demander un nouveau code.'], 429);
            }

            $this->startVerification(User::find($pending['user_id']), $pending['purpose']);
        }

        json(['message' => 'Un nouveau code vous a été envoyé.']);
    }

    public function forgotPassword(): void
    {
        $email = strtolower(trim((string) (requestBody()['email'] ?? '')));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            json(['error' => 'Adresse e-mail invalide.'], 422);
        }

        $user = User::findByEmail($email);

        if ($user === null) {
            // Même parcours qu'un compte existant, pour ne pas révéler quelles adresses sont inscrites.
            $_SESSION['pending'] = ['user_id' => null, 'purpose' => 'reset_password', 'email' => $email];
        } else {
            $this->startVerification($user, 'reset_password');
        }

        json(['redirect' => '/reset-password']);
    }

    public function resetPassword(): void
    {
        $pending = $_SESSION['pending'] ?? null;
        $data = requestBody();
        $code = trim((string) ($data['code'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($pending === null || $pending['purpose'] !== 'reset_password') {
            json(['error' => 'Aucune réinitialisation en cours.'], 400);
        }

        if (strlen($password) < 8) {
            json(['error' => 'Le mot de passe doit faire 8 caractères minimum.'], 422);
        }

        if ($pending['user_id'] === null || !VerificationCode::verify($pending['user_id'], 'reset_password', $code)) {
            json(['error' => 'Code invalide ou expiré.'], 422);
        }

        unset($_SESSION['pending']);
        User::updatePassword($pending['user_id'], password_hash($password, User::PASSWORD_ALGORITHM));
        User::markVerified($pending['user_id']);
        AuditLog::record($pending['user_id'], 'password_reset');

        json(['redirect' => '/login?reset=1']);
    }

    public function logout(): void
    {
        Auth::logout();

        json(['redirect' => '/']);
    }

    private function startVerification(array $user, string $purpose): void
    {
        $_SESSION['pending'] = ['user_id' => (int) $user['id'], 'purpose' => $purpose, 'email' => $user['email']];

        // Le code envoyé il y a moins d'une minute est encore valide : on évite de spammer la boîte mail.
        if (VerificationCode::sentRecently((int) $user['id'], $purpose)) {
            return;
        }

        [$subject, $intro] = self::CODE_MAILS[$purpose];
        $code = VerificationCode::create((int) $user['id'], $purpose);

        Mailer::send($user['email'], $user['name'], $subject, 'code', [
            'name' => $user['name'],
            'intro' => $intro,
            'code' => $code,
        ]);
    }
}
