<?php

declare(strict_types=1);

namespace App\Domain\User;

/**
 * Les rôles de l'application.
 *
 * - Manager (gérant) : accès complet.
 * - Cashier (caissier) : encaisse, consulte les ventes et établit des factures.
 *   Il ne peut PAS modifier les prix, annuler une vente ni gérer les utilisateurs.
 */
enum Role: string
{
    case Manager = 'manager';
    case Cashier = 'cashier';

    public function label(): string
    {
        return match ($this) {
            self::Manager => 'Gérant',
            self::Cashier => 'Caissier',
        };
    }
}
