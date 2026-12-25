<?php

declare(strict_types=1);

/**
 * Outils partagés par les tests : assertions, base en mémoire, client HTTP.
 */

use App\Domain\Shared\Clock;
use App\Infrastructure\Container;
use App\Infrastructure\Database\Connection;
use App\Infrastructure\Database\Migrator;

function test(string $name, callable $fn): void
{
    $GLOBALS['__tests'][] = [$name, $fn];
}

function assertSame(mixed $expected, mixed $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        throw new \RuntimeException(($message ? $message . ' : ' : '') . 'attendu ' . var_export($expected, true) . ', obtenu ' . var_export($actual, true));
    }
}

function assertTrue(bool $condition, string $message = 'la condition devrait être vraie'): void
{
    if (!$condition) {
        throw new \RuntimeException($message);
    }
}

function assertContains(string $needle, string $haystack, string $message = ''): void
{
    if (!str_contains($haystack, $needle)) {
        throw new \RuntimeException(($message ?: 'texte attendu introuvable') . ' : « ' . mb_substr($needle, 0, 80) . ' »');
    }
}

function assertNotContains(string $needle, string $haystack, string $message = ''): void
{
    if (str_contains($haystack, $needle)) {
        throw new \RuntimeException(($message ?: 'texte interdit trouvé') . ' : « ' . mb_substr($needle, 0, 80) . ' »');
    }
}

/** Vérifie qu'une fonction lève bien une exception (et éventuellement son message). */
function assertThrows(string $class, callable $fn, string $messagePart = ''): void
{
    try {
        $fn();
    } catch (\Throwable $e) {
        if (!$e instanceof $class) {
            throw new \RuntimeException('exception ' . $class . ' attendue, ' . $e::class . ' reçue : ' . $e->getMessage());
        }
        if ($messagePart !== '' && !str_contains($e->getMessage(), $messagePart)) {
            throw new \RuntimeException('message attendu « ' . $messagePart . ' », reçu « ' . $e->getMessage() . ' »');
        }

        return;
    }
    throw new \RuntimeException('une exception ' . $class . ' était attendue');
}

/** Horloge figée, pour tester les dates (changement d'année...). */
final class FixedClock implements Clock
{
    public function __construct(public \DateTimeImmutable $now)
    {
    }

    public function now(): \DateTimeImmutable
    {
        return $this->now;
    }
}

/** Crée une application complète sur une base SQLite en mémoire, vide et migrée. */
function makeApp(?FixedClock $clock = null): Container
{
    $pdo = Connection::create(['driver' => 'sqlite', 'sqlite_path' => ':memory:']);
    (new Migrator($pdo, APP_ROOT . '/database/migrations'))->migrate();
    $c = new Container(['app' => ['name' => 'Test', 'https' => false], 'database' => []], $pdo, $clock ?? new FixedClock(new \DateTimeImmutable('2026-11-17 10:00:00')));
    $c->manageUsers()->create('gerant', 'Gérant Test', 'Gerant2026!', 'manager', null);
    $c->manageUsers()->create('caissier', 'Caissier Test', 'Caissier2026!', 'cashier', null);

    return $c;
}

/** Ajoute un produit et renvoie son identifiant. */
function addProduct(Container $c, string $name, string $price, int $vat = 21, ?int $stock = null, ?int $categoryId = null): int
{
    return $c->saveProduct()->execute(null, [
        'name' => $name, 'barcode' => '', 'price' => $price, 'vat' => (string) $vat,
        'stock' => $stock === null ? '' : (string) $stock, 'active' => '1', 'category' => (string) ($categoryId ?? ''),
    ], 1);
}

/**
 * Petit client HTTP avec gestion des cookies, pour tester le vrai site
 * à travers le serveur intégré de PHP.
 */
final class HttpClient
{
    /** @var array<string, string> */
    public array $cookies = [];

    public function __construct(private readonly string $base)
    {
    }

    /** @return array{status:int, headers:array<string,string>, body:string} */
    public function request(string $method, string $path, array $form = [], array $headers = [], ?string $rawBody = null): array
    {
        $ch = curl_init($this->base . $path);
        $sendHeaders = [];
        foreach ($headers as $k => $v) {
            $sendHeaders[] = $k . ': ' . $v;
        }
        if ($this->cookies !== []) {
            $sendHeaders[] = 'Cookie: ' . implode('; ', array_map(fn ($k, $v) => $k . '=' . $v, array_keys($this->cookies), $this->cookies));
        }
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => $sendHeaders,
            CURLOPT_PROXY => '',
            CURLOPT_NOPROXY => '*',
        ]);
        if ($rawBody !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $rawBody);
        } elseif ($form !== []) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($form));
        }
        $response = (string) curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);

        $rawHeaders = substr($response, 0, $headerSize);
        $parsed = [];
        foreach (explode("\r\n", $rawHeaders) as $line) {
            if (str_contains($line, ':')) {
                [$k, $v] = explode(':', $line, 2);
                $k = strtolower(trim($k));
                $parsed[$k] = isset($parsed[$k]) ? $parsed[$k] . "\n" . trim($v) : trim($v);
                if ($k === 'set-cookie' && preg_match('/^([^=]+)=([^;]*)/', trim($v), $m)) {
                    $this->cookies[$m[1]] = $m[2];
                }
            }
        }

        return ['status' => $status, 'headers' => $parsed, 'body' => substr($response, $headerSize)];
    }

    public function get(string $path): array
    {
        return $this->request('GET', $path);
    }

    /** Récupère le jeton CSRF affiché dans une page. */
    public function csrfFrom(string $path): string
    {
        $body = $this->get($path)['body'];
        preg_match('/name="_csrf" value="([a-f0-9]+)"/', $body, $m);

        return $m[1] ?? '';
    }

    public function login(string $username, string $password): array
    {
        $token = $this->csrfFrom('/login');

        return $this->request('POST', '/login', ['_csrf' => $token, 'username' => $username, 'password' => $password]);
    }
}

/**
 * Démarre le site sur un port libre avec une base SQLite temporaire et les
 * données de démonstration (profil « boutique »). Fonctionne sous Windows,
 * macOS et Linux. Le serveur est arrêté automatiquement à la fin des tests.
 */
function startTestServer(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $db = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'caisse-test-' . bin2hex(random_bytes(4)) . '.sqlite';

    // Installation directement en PHP, sur la base temporaire.
    $pdo = Connection::create(['driver' => 'sqlite', 'sqlite_path' => $db]);
    $c = new Container(['app' => ['name' => 'Test', 'https' => false], 'database' => ['driver' => 'sqlite']], $pdo);
    $c->installer()->install([
        'company_name' => 'Commerce de test',
        'display_name' => 'Gérant Test',
        'username' => 'gerant',
        'password' => 'Gerant2026!',
        'password_confirm' => 'Gerant2026!',
        'demo' => 'shop',
    ]);
    unset($c, $pdo);

    // Serveur intégré de PHP ; la base temporaire est transmise par variables d'environnement.
    $port = random_int(20000, 40000);
    $env = array_merge(getenv(), ['DB_DRIVER' => 'sqlite', 'DB_SQLITE_PATH' => $db, 'APP_ENV' => 'production']);
    $null = DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null';
    $proc = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', 'public'],
        [0 => ['file', $null, 'r'], 1 => ['file', $null, 'w'], 2 => ['file', $null, 'w']],
        $pipes,
        APP_ROOT,
        $env,
    );
    if (!is_resource($proc)) {
        throw new RuntimeException('Impossible de démarrer le serveur de test.');
    }
    register_shutdown_function(static function () use ($proc, $db): void {
        proc_terminate($proc);
        proc_close($proc);
        foreach (glob($db . '*') ?: [] as $file) {
            @unlink($file);
        }
    });
    for ($i = 0; $i < 50; $i++) {
        if (@fsockopen('127.0.0.1', $port)) {
            break;
        }
        usleep(100_000);
    }

    return $base = 'http://127.0.0.1:' . $port;
}
