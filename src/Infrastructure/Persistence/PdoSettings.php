<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Customer\Customer;
use App\Domain\Shared\DomainException;
use PDO;

/**
 * Paramètres de l'entreprise : coordonnées imprimées sur les tickets et
 * les factures, logo et préférences de la caisse.
 * Stockés sous forme de paires clé / valeur dans la table « settings ».
 */
final class PdoSettings
{
    /** Clés modifiables depuis le formulaire, avec leur libellé et leur longueur maximale. */
    public const FIELDS = [
        'company_name' => ['Nom de l’entreprise', 120],
        'company_address' => ['Adresse', 300],
        'company_vat' => ['Numéro de TVA', 20],
        'company_iban' => ['IBAN', 34],
        'company_phone' => ['Téléphone', 30],
        'company_email' => ['E-mail', 190],
        'company_website' => ['Site web', 120],
        'ticket_footer' => ['Message en bas du ticket', 200],
        'invoice_footer' => ['Mentions en bas de facture', 400],
        'low_stock_threshold' => ['Seuil d’alerte de stock', 4],
    ];

    /** Clés gérées par l'application (pas par le formulaire). */
    private const INTERNAL = ['company_logo'];

    /** @var array<string, string>|null cache de la requête en cours */
    private ?array $cache = null;

    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array<string, string> */
    public function all(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }
        $values = array_fill_keys([...array_keys(self::FIELDS), ...self::INTERNAL], '');
        $values['low_stock_threshold'] = '5';
        foreach ($this->pdo->query('SELECT name, value FROM settings')->fetchAll() as $row) {
            if (array_key_exists($row['name'], $values)) {
                $values[$row['name']] = $row['value'];
            }
        }

        return $this->cache = $values;
    }

    public function get(string $key): string
    {
        return $this->all()[$key] ?? '';
    }

    /** Sous ce nombre d'unités, un produit apparaît dans les alertes de stock. */
    public function lowStockThreshold(): int
    {
        return (int) $this->get('low_stock_threshold');
    }

    /** @param array<string, mixed> $input */
    public function update(array $input): void
    {
        $vat = Customer::normalizeVat((string) ($input['company_vat'] ?? ''));
        if ($vat !== null && !Customer::isValidVatFormat($vat)) {
            throw new DomainException('Numéro de TVA de l’entreprise invalide.');
        }
        $email = trim((string) ($input['company_email'] ?? ''));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new DomainException('E-mail de l’entreprise invalide.');
        }
        $threshold = trim((string) ($input['low_stock_threshold'] ?? '5'));
        if (!ctype_digit($threshold) || (int) $threshold > 1000) {
            throw new DomainException('Le seuil d’alerte de stock doit être un nombre entre 0 et 1000.');
        }

        foreach (self::FIELDS as $key => [$label, $max]) {
            $value = match ($key) {
                'company_vat' => (string) $vat,
                'low_stock_threshold' => (string) (int) $threshold,
                default => trim((string) ($input[$key] ?? '')),
            };
            if (mb_strlen($value) > $max) {
                throw new DomainException($label . ' : ' . $max . ' caractères maximum.');
            }
            $this->set($key, $value);
        }
    }

    /** Enregistre une valeur (création ou mise à jour). */
    public function set(string $key, string $value): void
    {
        $driver = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $sql = $driver === 'mysql'
            ? 'INSERT INTO settings (name, value) VALUES (:n, :v) ON DUPLICATE KEY UPDATE value = VALUES(value)'
            : 'INSERT INTO settings (name, value) VALUES (:n, :v) ON CONFLICT(name) DO UPDATE SET value = excluded.value';
        $this->pdo->prepare($sql)->execute(['n' => $key, 'v' => $value]);
        $this->cache = null;
    }
}
