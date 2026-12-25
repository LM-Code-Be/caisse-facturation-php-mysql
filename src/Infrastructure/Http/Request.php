<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

/**
 * Représente la requête HTTP entrante, sans jamais lire directement
 * $_GET / $_POST ailleurs dans le code.
 */
final class Request
{
    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $post
     * @param array<string, string> $headers
     * @param array<string, mixed> $files fichiers envoyés ($_FILES)
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query,
        public readonly array $post,
        public readonly array $headers,
        public readonly string $ip,
        public readonly string $body = '',
        public readonly array $files = [],
    ) {
    }

    public static function fromGlobals(): self
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $base = defined('BASE_PATH') ? BASE_PATH : '';
        if ($base !== '' && ($path === $base || str_starts_with($path, $base . '/'))) {
            $path = substr($path, strlen($base)) ?: '/';
        }
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $headers[strtolower(str_replace('_', '-', substr($key, 5)))] = (string) $value;
            }
        }
        if (isset($_SERVER['CONTENT_TYPE'])) {
            $headers['content-type'] = (string) $_SERVER['CONTENT_TYPE'];
        }

        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            '/' . trim($path, '/'),
            $_GET,
            $_POST,
            $headers,
            $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
            (string) file_get_contents('php://input'),
            $_FILES,
        );
    }

    /** Lit un champ texte du formulaire (toujours une chaîne, jamais un tableau). */
    public function input(string $key, string $default = ''): string
    {
        $value = $this->post[$key] ?? $default;

        return is_string($value) ? $value : $default;
    }

    /**
     * Fichier envoyé par un formulaire (multipart), ou null si aucun fichier.
     *
     * @return array{tmp_name:string, error:int, size:int, name:string}|null
     */
    public function file(string $key): ?array
    {
        $file = $this->files[$key] ?? null;
        if (!is_array($file) || !is_string($file['tmp_name'] ?? null) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        return [
            'tmp_name' => $file['tmp_name'],
            'error' => (int) $file['error'],
            'size' => (int) ($file['size'] ?? 0),
            'name' => (string) ($file['name'] ?? ''),
        ];
    }

    public function queryString(string $key, string $default = ''): string
    {
        $value = $this->query[$key] ?? $default;

        return is_string($value) ? mb_substr($value, 0, 200) : $default;
    }

    /** @return array<string, mixed> */
    public function json(): array
    {
        if (!str_contains($this->headers['content-type'] ?? '', 'application/json') || strlen($this->body) > 100_000) {
            return [];
        }
        $data = json_decode($this->body, true);

        return is_array($data) ? $data : [];
    }

    public function header(string $name): string
    {
        return $this->headers[strtolower($name)] ?? '';
    }
}
