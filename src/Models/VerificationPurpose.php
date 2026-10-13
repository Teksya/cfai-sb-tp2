<?php

declare(strict_types=1);

namespace App\Models;

enum VerificationPurpose: string
{
    case Register = 'register';
    case Login = 'login';
    case ResetPassword = 'reset_password';

    // Sujet et phrase d'introduction de l'e-mail qui porte le code.
    public function mail(): array
    {
        return match ($this) {
            self::Register => ['Confirmez votre adresse e-mail', 'Voici votre code pour confirmer votre inscription :'],
            self::Login => ['Votre code de connexion', 'Voici votre code pour vous connecter :'],
            self::ResetPassword => ['Réinitialisation de votre mot de passe', 'Voici votre code pour choisir un nouveau mot de passe :'],
        };
    }
}
