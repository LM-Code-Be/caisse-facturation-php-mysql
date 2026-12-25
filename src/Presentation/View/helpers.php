<?php

declare(strict_types=1);

/**
 * Fonctions utilisées dans les gabarits (templates/).
 *
 * Règle absolue : TOUT texte venant de la base ou de l'utilisateur passe par e()
 * avant d'être affiché. C'est ce qui protège l'application des failles XSS.
 */

use App\Domain\Shared\Money;
use App\Infrastructure\Security\Csrf;

/** Échappe un texte pour l'afficher sans risque dans du HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Montant au format français : 1 234,50 €. */
function money(Money|int $amount): string
{
    return e(($amount instanceof Money ? $amount : Money::fromCents($amount))->format());
}

/** Champ caché contenant le jeton anti-CSRF, à placer dans chaque formulaire POST. */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

/** Date au format jour/mois/année : 17/11/2026 14:05. */
function date_fr(\DateTimeInterface|string|null $date, bool $withTime = true): string
{
    if ($date === null || $date === '') {
        return '';
    }
    $date = is_string($date) ? new \DateTimeImmutable($date) : $date;

    return e($date->format($withTime ? 'd/m/Y H:i' : 'd/m/Y'));
}

/** Date en toutes lettres : « lundi 17 novembre 2026 » (sans dépendre de l'extension intl). */
function date_long(\DateTimeInterface $date, bool $withWeekday = true): string
{
    $days = ['', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'];
    $months = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $text = (int) $date->format('j') . ' ' . $months[(int) $date->format('n')] . ' ' . $date->format('Y');

    return e($withWeekday ? $days[(int) $date->format('N')] . ' ' . $text : $text);
}

/** Classe « active » pour le lien du menu correspondant à la page affichée. */
function nav_active(string $currentPath, string $prefix): string
{
    $active = $currentPath === $prefix || ($prefix !== '/' && str_starts_with($currentPath, $prefix . '/'));

    return $active ? ' active' : '';
}

/** Icône Bootstrap Icons (https://icons.getbootstrap.com). */
function icon(string $name, string $class = ''): string
{
    if (!preg_match('/^[a-z0-9-]+$/', $name)) {
        return '';
    }

    return '<i class="bi bi-' . $name . ($class !== '' ? ' ' . e($class) : '') . '" aria-hidden="true"></i>';
}

/** Initiales d'un nom, pour les avatars : « Marie Dupont » => « MD ». */
function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = array_map(fn ($p) => mb_substr($p, 0, 1), array_slice($parts, 0, 2));

    return e(mb_strtoupper(implode('', $letters)) ?: '?');
}

/** Accorde un mot au pluriel : plural(3, 'vente') => « 3 ventes ». */
function plural(int $count, string $singular, ?string $pluralForm = null): string
{
    return e($count . ' ' . ($count > 1 ? ($pluralForm ?? $singular . 's') : $singular));
}

/** Badge d'évolution en pourcentage (vert si hausse, rouge si baisse). */
function trend_badge(?float $percent, string $comparedTo): string
{
    if ($percent === null) {
        return '<span class="trend trend-neutral">— ' . e($comparedTo) . '</span>';
    }
    $up = $percent >= 0;

    return '<span class="trend ' . ($up ? 'trend-up' : 'trend-down') . '">'
        . icon($up ? 'arrow-up-right' : 'arrow-down-right') . ' '
        . e(($up ? '+' : '') . number_format($percent, 1, ',', ' ')) . ' % '
        . '<span class="trend-label">' . e($comparedTo) . '</span></span>';
}

/**
 * Graphique en barres verticales, dessiné en SVG côté serveur.
 * Aucune bibliothèque JavaScript n'est nécessaire et le rendu est net à toutes les tailles.
 *
 * @param array<string, int> $values libellé => montant en centimes
 * @param callable(string): string $label transforme une clé en libellé d'axe
 */
function bar_chart(array $values, callable $label, string $highlightKey = ''): string
{
    if ($values === []) {
        return '';
    }
    $width = 720;
    $height = 220;
    $top = 16;
    $bottom = 28;
    $count = count($values);
    $max = max(1, max($values));
    $slot = $width / $count;
    $barWidth = max(4, $slot * 0.62);
    $chartHeight = $height - $top - $bottom;
    $labelEvery = (int) ceil($count / 16); // au plus 16 libellés lisibles sur l'axe

    $svg = '<svg class="chart" viewBox="0 0 ' . $width . ' ' . $height . '" role="img" aria-label="Graphique des ventes">';
    // Lignes de repère horizontales (25 %, 50 %, 75 %, 100 %).
    for ($i = 1; $i <= 4; $i++) {
        $y = $top + $chartHeight - $chartHeight * $i / 4;
        $svg .= '<line class="chart-grid" x1="0" x2="' . $width . '" y1="' . round($y, 1) . '" y2="' . round($y, 1) . '"/>';
    }

    $index = 0;
    foreach ($values as $key => $cents) {
        $barHeight = $cents > 0 ? max(2, $chartHeight * $cents / $max) : 0;
        $x = $index * $slot + ($slot - $barWidth) / 2;
        $y = $top + $chartHeight - $barHeight;
        $class = (string) $key === $highlightKey ? 'chart-bar chart-bar-current' : 'chart-bar';
        $svg .= '<rect class="' . $class . '" x="' . round($x, 1) . '" y="' . round($y, 1) . '" width="' . round($barWidth, 1)
            . '" height="' . round($barHeight, 1) . '" rx="4"><title>' . e($label((string) $key)) . ' : ' . money($cents) . '</title></rect>';
        if ($index % $labelEvery === 0) {
            $svg .= '<text class="chart-label" x="' . round($x + $barWidth / 2, 1) . '" y="' . ($height - 8) . '" text-anchor="middle">'
                . e($label((string) $key)) . '</text>';
        }
        $index++;
    }

    return $svg . '</svg>';
}

/** Barre de progression horizontale en SVG (compatible avec la politique de sécurité CSP). */
function progress_bar(float $percent, string $colorClass = ''): string
{
    $percent = max(0, min(100, $percent));

    return '<svg class="hbar ' . e($colorClass) . '" viewBox="0 0 100 8" preserveAspectRatio="none" aria-hidden="true">'
        . '<rect class="hbar-track" width="100" height="8" rx="4"/>'
        . '<rect class="hbar-fill" width="' . round($percent, 2) . '" height="8" rx="4"/></svg>';
}
