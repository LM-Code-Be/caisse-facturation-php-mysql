<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Application\Auth\LoginUser;
use App\Application\Category\ManageCategories;
use App\Application\Customer\SaveCustomer;
use App\Application\Invoice\CreateInvoiceFromSale;
use App\Application\Product\SaveProduct;
use App\Application\Report\DailyClosingReport;
use App\Application\Report\DashboardOverview;
use App\Application\Report\PeriodReport;
use App\Application\Sale\CheckoutSale;
use App\Application\Sale\VoidSale;
use App\Application\User\ManageUsers;
use App\Domain\Shared\Clock;
use App\Infrastructure\Database\Connection;
use App\Infrastructure\Database\PdoTransactionManager;
use App\Infrastructure\Database\SystemClock;
use App\Infrastructure\Persistence\PdoAuditLog;
use App\Infrastructure\Persistence\PdoCategoryRepository;
use App\Infrastructure\Persistence\PdoCustomerRepository;
use App\Infrastructure\Persistence\PdoInvoiceRepository;
use App\Infrastructure\Persistence\PdoProductRepository;
use App\Infrastructure\Persistence\PdoReportQueries;
use App\Infrastructure\Persistence\PdoSaleRepository;
use App\Infrastructure\Persistence\PdoSettings;
use App\Infrastructure\Persistence\PdoUserRepository;
use App\Infrastructure\Security\PdoLoginThrottle;
use App\Infrastructure\Setup\Installer;
use App\Infrastructure\Storage\LogoStorage;
use PDO;

/**
 * Le conteneur assemble les pièces de l'application : il crée chaque objet
 * une seule fois, au moment où il est nécessaire, avec ses dépendances.
 * C'est le SEUL endroit qui connaît les classes concrètes (Pdo...).
 */
final class Container
{
    /** @var array<string, object> */
    private array $instances = [];

    /** @param array<string, mixed> $config */
    public function __construct(public readonly array $config, ?PDO $pdo = null, ?Clock $clock = null)
    {
        if ($pdo !== null) {
            $this->instances[PDO::class] = $pdo;
        }
        if ($clock !== null) {
            $this->instances[Clock::class] = $clock;
        }
    }

    public function pdo(): PDO
    {
        return $this->once(PDO::class, fn () => Connection::create($this->config['database']));
    }

    public function clock(): Clock
    {
        return $this->once(Clock::class, fn () => new SystemClock());
    }

    public function products(): PdoProductRepository
    {
        return $this->once(__FUNCTION__, fn () => new PdoProductRepository($this->pdo()));
    }

    public function categories(): PdoCategoryRepository
    {
        return $this->once(__FUNCTION__, fn () => new PdoCategoryRepository($this->pdo()));
    }

    public function reports(): PdoReportQueries
    {
        return $this->once(__FUNCTION__, fn () => new PdoReportQueries($this->pdo()));
    }

    public function logos(): LogoStorage
    {
        return $this->once(__FUNCTION__, fn () => new LogoStorage(APP_ROOT . '/storage/uploads'));
    }

    public function installer(): Installer
    {
        return new Installer($this);
    }

    public function customers(): PdoCustomerRepository
    {
        return $this->once(__FUNCTION__, fn () => new PdoCustomerRepository($this->pdo()));
    }

    public function users(): PdoUserRepository
    {
        return $this->once(__FUNCTION__, fn () => new PdoUserRepository($this->pdo()));
    }

    public function sales(): PdoSaleRepository
    {
        return $this->once(__FUNCTION__, fn () => new PdoSaleRepository($this->pdo()));
    }

    public function invoices(): PdoInvoiceRepository
    {
        return $this->once(__FUNCTION__, fn () => new PdoInvoiceRepository($this->pdo()));
    }

    public function audit(): PdoAuditLog
    {
        return $this->once(__FUNCTION__, fn () => new PdoAuditLog($this->pdo()));
    }

    public function settings(): PdoSettings
    {
        return $this->once(__FUNCTION__, fn () => new PdoSettings($this->pdo()));
    }

    public function transaction(): PdoTransactionManager
    {
        return $this->once(__FUNCTION__, fn () => new PdoTransactionManager($this->pdo()));
    }

    // --- Cas d'usage ---

    public function checkoutSale(): CheckoutSale
    {
        return new CheckoutSale($this->products(), $this->sales(), $this->customers(), $this->audit(), $this->transaction(), $this->clock());
    }

    public function voidSale(): VoidSale
    {
        return new VoidSale($this->sales(), $this->invoices(), $this->products(), $this->users(), $this->audit(), $this->transaction(), $this->clock());
    }

    public function createInvoice(): CreateInvoiceFromSale
    {
        return new CreateInvoiceFromSale($this->sales(), $this->customers(), $this->invoices(), $this->audit(), $this->transaction(), $this->clock());
    }

    public function closingReport(): DailyClosingReport
    {
        return new DailyClosingReport($this->sales());
    }

    public function periodReport(): PeriodReport
    {
        return new PeriodReport($this->reports());
    }

    public function dashboardOverview(): DashboardOverview
    {
        return new DashboardOverview($this->reports());
    }

    public function manageCategories(): ManageCategories
    {
        return new ManageCategories($this->categories(), $this->audit());
    }

    public function loginUser(): LoginUser
    {
        return new LoginUser($this->users(), new PdoLoginThrottle($this->pdo()), $this->audit());
    }

    public function saveProduct(): SaveProduct
    {
        return new SaveProduct($this->products(), $this->categories(), $this->audit());
    }

    public function saveCustomer(): SaveCustomer
    {
        return new SaveCustomer($this->customers(), $this->audit());
    }

    public function manageUsers(): ManageUsers
    {
        return new ManageUsers($this->users(), $this->audit());
    }

    /**
     * @template T of object
     * @param callable(): T $factory
     * @return T
     */
    private function once(string $key, callable $factory): object
    {
        return $this->instances[$key] ??= $factory();
    }
}
