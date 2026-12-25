<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

/**
 * En-têtes HTTP de sécurité envoyés sur chaque page.
 */
final class SecurityHeaders
{
    /** @return array<string, string> */
    public static function all(bool $https): array
    {
        $headers = [
            // Seuls nos propres fichiers CSS/JS/images sont autorisés : un script
            // injecté dans la page (XSS) ne pourra pas s'exécuter.
            'Content-Security-Policy' => "default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; "
                . "form-action 'self'; frame-ancestors 'none'; base-uri 'none'; object-src 'none'",
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'same-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
            'Cache-Control' => 'no-store',
        ];
        if ($https) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000';
        }

        return $headers;
    }
}
