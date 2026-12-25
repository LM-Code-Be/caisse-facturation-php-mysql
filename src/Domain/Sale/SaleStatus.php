<?php

declare(strict_types=1);

namespace App\Domain\Sale;

/**
 * Une vente n'est JAMAIS supprimée : elle est soit validée, soit annulée.
 * L'annulation garde une trace (qui, quand, pourquoi). C'est indispensable
 * pour une comptabilité honnête et pour détecter les fraudes.
 */
enum SaleStatus: string
{
    case Completed = 'completed';
    case Voided = 'voided';

    public function label(): string
    {
        return match ($this) {
            self::Completed => 'Validée',
            self::Voided => 'Annulée',
        };
    }
}
