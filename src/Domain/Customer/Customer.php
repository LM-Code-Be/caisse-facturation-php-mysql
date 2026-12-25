<?php

declare(strict_types=1);

namespace App\Domain\Customer;

use App\Domain\Shared\DomainException;

/**
 * Un client du commerce.
 *
 * Seul le nom est obligatoire : un salon peut enregistrer une cliente avec
 * son téléphone et une note (« couleur 6.1 »). L'adresse devient obligatoire
 * uniquement au moment d'établir une facture.
 */
final class Customer
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $name,
        public readonly ?string $address,
        public readonly ?string $vatNumber,
        public readonly ?string $email,
        public readonly ?string $phone = null,
        public readonly ?string $notes = null,
    ) {
        if (trim($name) === '' || mb_strlen($name) > 150) {
            throw new DomainException('Le nom du client est obligatoire (150 caractères maximum).');
        }
        if ($address !== null && mb_strlen($address) > 300) {
            throw new DomainException('L’adresse ne peut pas dépasser 300 caractères.');
        }
        if ($phone !== null && !preg_match('/^[0-9+\/.() \-]{6,30}$/', $phone)) {
            throw new DomainException('Numéro de téléphone invalide.');
        }
        if ($notes !== null && mb_strlen($notes) > 500) {
            throw new DomainException('Les notes ne peuvent pas dépasser 500 caractères.');
        }
        if ($email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new DomainException('Adresse e-mail invalide.');
        }
        if ($vatNumber !== null && !self::isValidVatFormat($vatNumber)) {
            throw new DomainException('Numéro de TVA invalide (format attendu : BE0123456789).');
        }
    }

    /** Une facture exige l'adresse complète du client. */
    public function canBeInvoiced(): bool
    {
        return $this->address !== null && trim($this->address) !== '';
    }

    /**
     * Vérifie le FORMAT d'un numéro de TVA européen (2 lettres + 2 à 13 caractères).
     * Pour les numéros belges (BE), le chiffre de contrôle (modulo 97) est également vérifié.
     * Remarque : cela ne prouve pas que l'entreprise existe (voir le service VIES).
     */
    public static function isValidVatFormat(string $vat): bool
    {
        $vat = strtoupper(str_replace([' ', '.', '-'], '', $vat));

        if (!preg_match('/^[A-Z]{2}[0-9A-Z]{2,13}$/', $vat)) {
            return false;
        }
        if (str_starts_with($vat, 'BE')) {
            if (!preg_match('/^BE[01]\d{9}$/', $vat)) {
                return false;
            }
            $base = (int) substr($vat, 2, 8);
            $check = (int) substr($vat, 10, 2);

            return 97 - ($base % 97) === $check;
        }

        return true;
    }

    public static function normalizeVat(?string $vat): ?string
    {
        if ($vat === null || trim($vat) === '') {
            return null;
        }

        return strtoupper(str_replace([' ', '.', '-'], '', $vat));
    }
}
