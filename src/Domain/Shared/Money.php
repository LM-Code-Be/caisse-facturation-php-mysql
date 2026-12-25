<?php

declare(strict_types=1);

namespace App\Domain\Shared;

/**
 * Un montant d'argent, stocké en CENTIMES (entier).
 *
 * Pourquoi des centimes ? Parce que les nombres à virgule (float) font des
 * erreurs d'arrondi : 0.1 + 0.2 ne vaut pas exactement 0.3 en PHP.
 * Avec des entiers, 10 + 20 vaut toujours 30. C'est la règle d'or en compta.
 */
final class Money
{
    private function __construct(public readonly int $cents)
    {
    }

    public static function fromCents(int $cents): self
    {
        return new self($cents);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    /**
     * Convertit une saisie utilisateur ("12,50", "12.5", "12") en Money.
     * Refuse tout ce qui n'est pas un montant valide (lettres, 3 décimales...).
     */
    public static function fromInput(string $input): self
    {
        $value = str_replace([' ', ','], ['', '.'], trim($input));

        if (!preg_match('/^-?\d+(\.\d{1,2})?$/', $value)) {
            throw new DomainException('Montant invalide : « ' . $input . ' ».');
        }

        // On découpe en partie entière et décimale pour éviter tout float.
        $negative = str_starts_with($value, '-');
        $value = ltrim($value, '-');
        [$euros, $decimals] = array_pad(explode('.', $value), 2, '0');
        $cents = (int) $euros * 100 + (int) str_pad($decimals, 2, '0');

        return new self($negative ? -$cents : $cents);
    }

    public function add(self $other): self
    {
        return new self($this->cents + $other->cents);
    }

    public function subtract(self $other): self
    {
        return new self($this->cents - $other->cents);
    }

    public function multiply(int $quantity): self
    {
        return new self($this->cents * $quantity);
    }

    public function isNegative(): bool
    {
        return $this->cents < 0;
    }

    public function isLessThan(self $other): bool
    {
        return $this->cents < $other->cents;
    }

    public function equals(self $other): bool
    {
        return $this->cents === $other->cents;
    }

    /** Format français : "1 234,50 €". */
    public function format(): string
    {
        $sign = $this->cents < 0 ? '-' : '';
        $abs = abs($this->cents);

        return $sign . number_format(intdiv($abs, 100), 0, ',', ' ')
            . ',' . str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT) . ' €';
    }

    /** Format pour un champ de formulaire : "12.50". */
    public function toInput(): string
    {
        $sign = $this->cents < 0 ? '-' : '';
        $abs = abs($this->cents);

        return $sign . intdiv($abs, 100) . '.' . str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
    }
}
