<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Domain\Shared\DomainException;
use App\Domain\User\User;
use App\Infrastructure\Http\Request;
use App\Infrastructure\Http\Response;
use App\Infrastructure\Persistence\PdoSettings;

/**
 * Paramètres de l'entreprise : coordonnées, logo et préférences de la caisse.
 */
final class SettingsController extends Controller
{
    public function show(Request $request, array $params, ?User $user): Response
    {
        return $this->render('settings/index', [
            'title' => 'Paramètres',
            'values' => $this->c->settings()->all(),
        ]);
    }

    public function save(Request $request, array $params, ?User $user): Response
    {
        $input = [];
        foreach (array_keys(PdoSettings::FIELDS) as $key) {
            $input[$key] = $request->input($key);
        }

        try {
            $this->c->settings()->update($input);
            $upload = $request->file('logo');
            if ($upload !== null) {
                $this->c->settings()->set('company_logo', $this->c->logos()->store($upload));
            }
            $this->c->audit()->record($user->id, 'settings.updated', ['logo' => $upload !== null]);
        } catch (DomainException $e) {
            return $this->back('/settings', $e->getMessage(), $input);
        }

        return $this->success('/settings', 'Paramètres enregistrés.');
    }

    public function deleteLogo(Request $request, array $params, ?User $user): Response
    {
        $this->c->logos()->delete();
        $this->c->settings()->set('company_logo', '');
        $this->c->audit()->record($user->id, 'settings.logo_deleted');

        return $this->success('/settings', 'Logo supprimé.');
    }

    /** Sert le logo de l'entreprise (stocké hors du dossier public). */
    public function logo(Request $request, array $params, ?User $user): Response
    {
        $filename = $this->c->settings()->get('company_logo');
        $path = $this->c->logos()->path($filename);
        if ($path === null) {
            return $this->notFound();
        }

        return new Response((string) file_get_contents($path), 200, ['Content-Type' => $this->c->logos()->mimeType($filename)]);
    }
}
