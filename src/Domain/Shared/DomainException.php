<?php

declare(strict_types=1);

namespace App\Domain\Shared;

/**
 * Erreur métier : une règle de gestion n'est pas respectée
 * (stock insuffisant, montant invalide, facture déjà émise...).
 *
 * Son message est pensé pour être affiché tel quel à l'utilisateur.
 */
class DomainException extends \RuntimeException
{
}
