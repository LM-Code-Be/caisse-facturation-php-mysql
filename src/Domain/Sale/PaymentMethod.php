<?php

declare(strict_types=1);

namespace App\Domain\Sale;

/**
 * Moyens de paiement acceptés en caisse.
 *
 * Seules les espèces donnent lieu à un rendu de monnaie : pour un paiement
 * électronique (carte, paiement mobile), le montant payé est toujours égal au total.
 */
enum PaymentMethod: string
{
    case Cash = 'cash';
    case Card = 'card';
    case Mobile = 'mobile';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Espèces',
            self::Card => 'Carte bancaire',
            self::Mobile => 'Paiement mobile',
        };
    }

    /** Nom de l'icône Bootstrap Icons associée. */
    public function icon(): string
    {
        return match ($this) {
            self::Cash => 'cash-coin',
            self::Card => 'credit-card',
            self::Mobile => 'phone',
        };
    }

    public function isElectronic(): bool
    {
        return $this !== self::Cash;
    }
}
