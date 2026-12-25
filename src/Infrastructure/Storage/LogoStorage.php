<?php

declare(strict_types=1);

namespace App\Infrastructure\Storage;

use App\Domain\Shared\DomainException;

/**
 * Stockage du logo de l'entreprise (affiché sur les tickets et les factures).
 *
 * Sécurité :
 * - le fichier est rangé dans storage/uploads/, HORS du dossier public ;
 * - seuls les vrais fichiers image PNG, JPEG ou WebP sont acceptés (vérification
 *   du contenu, pas seulement de l'extension) ;
 * - le nom du fichier est imposé par l'application, jamais par l'utilisateur.
 */
final class LogoStorage
{
    private const MAX_BYTES = 1_048_576; // 1 Mo
    private const TYPES = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_WEBP => 'webp'];
    private const MIME = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp'];

    public function __construct(private readonly string $directory)
    {
    }

    /**
     * Enregistre un fichier envoyé par formulaire et renvoie son nom (ex. : « logo.png »).
     *
     * @param array{tmp_name:string, error:int, size:int} $upload élément de $_FILES
     */
    public function store(array $upload): string
    {
        if ($upload['error'] === UPLOAD_ERR_INI_SIZE || $upload['error'] === UPLOAD_ERR_FORM_SIZE || $upload['size'] > self::MAX_BYTES) {
            throw new DomainException('Le logo ne doit pas dépasser 1 Mo.');
        }
        if ($upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {
            throw new DomainException('L’envoi du logo a échoué. Réessayez.');
        }

        $info = @getimagesize($upload['tmp_name']);
        $extension = $info !== false ? (self::TYPES[$info[2]] ?? null) : null;
        if ($extension === null) {
            throw new DomainException('Le logo doit être une image PNG, JPEG ou WebP.');
        }

        if (!is_dir($this->directory) && !mkdir($this->directory, 0775, true) && !is_dir($this->directory)) {
            throw new \RuntimeException('Impossible de créer le dossier ' . $this->directory);
        }
        $this->delete();
        $filename = 'logo.' . $extension;
        if (!move_uploaded_file($upload['tmp_name'], $this->directory . '/' . $filename)) {
            throw new DomainException('Impossible d’enregistrer le logo sur le disque.');
        }

        return $filename;
    }

    /** Chemin complet du logo, ou null s'il n'existe pas. */
    public function path(string $filename): ?string
    {
        if (!preg_match('/^logo\.(png|jpg|webp)$/', $filename)) {
            return null;
        }
        $path = $this->directory . '/' . $filename;

        return is_file($path) ? $path : null;
    }

    public function mimeType(string $filename): string
    {
        return self::MIME[pathinfo($filename, PATHINFO_EXTENSION)] ?? 'application/octet-stream';
    }

    /** Supprime le logo actuel, quel que soit son format. */
    public function delete(): void
    {
        foreach (self::TYPES as $extension) {
            $path = $this->directory . '/logo.' . $extension;
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
