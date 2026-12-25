<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

final class Response
{
    /** @param array<string, string> $headers */
    public function __construct(
        public readonly string $body = '',
        public readonly int $status = 200,
        public readonly array $headers = [],
    ) {
    }

    public static function html(string $html, int $status = 200): self
    {
        return new self($html, $status, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    public static function json(array $data, int $status = 200): self
    {
        return new self(
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            $status,
            ['Content-Type' => 'application/json; charset=utf-8'],
        );
    }

    /** Redirection après un POST (évite de renvoyer le formulaire en rafraîchissant). */
    public static function redirect(string $path): self
    {
        // On n'accepte que des chemins internes : impossible de rediriger vers un autre site.
        if (!str_starts_with($path, '/') || str_starts_with($path, '//')) {
            $path = '/';
        }

        return new self('', 303, ['Location' => (defined('BASE_PATH') ? BASE_PATH : '') . $path]);
    }

    public function send(): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }
        echo $this->withBasePath($this->body);
    }

    /** Préfixe les liens internes (href="/…", action="/…", src="/…") quand le site est dans un sous-dossier. */
    private function withBasePath(string $body): string
    {
        $base = defined('BASE_PATH') ? BASE_PATH : '';
        if ($base === '' || !str_starts_with($this->headers['Content-Type'] ?? '', 'text/html')) {
            return $body;
        }
        $body = (string) preg_replace('#\b(href|action|src)="/(?!/)#', '$1="' . $base . '/', $body);

        return (string) preg_replace('#<html\b#', '<html data-base="' . htmlspecialchars($base, ENT_QUOTES) . '"', $body, 1);
    }
}
