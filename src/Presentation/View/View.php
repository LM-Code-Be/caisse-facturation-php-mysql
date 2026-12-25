<?php

declare(strict_types=1);

namespace App\Presentation\View;

/**
 * Affiche un gabarit PHP du dossier templates/ dans une mise en page.
 * Les variables passées dans $data deviennent des variables du gabarit.
 */
final class View
{
    /** @param array<string, mixed> $shared données disponibles dans tous les gabarits (utilisateur, chemin...) */
    public function __construct(private readonly string $templatesDir, private array $shared = [])
    {
    }

    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    /** @param array<string, mixed> $data */
    public function render(string $template, array $data = [], string $layout = 'layout/app'): string
    {
        $content = $this->renderFile($template, $data);

        return $layout === '' ? $content : $this->renderFile($layout, $data + ['content' => $content]);
    }

    /** @param array<string, mixed> $data */
    private function renderFile(string $template, array $data): string
    {
        $file = $this->templatesDir . '/' . $template . '.php';
        if (!preg_match('#^[a-z_/]+$#', $template) || !is_file($file)) {
            throw new \RuntimeException('Gabarit introuvable : ' . $template);
        }

        extract($this->shared + $data, EXTR_SKIP);
        ob_start();
        try {
            require $file;

            return (string) ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
    }
}
