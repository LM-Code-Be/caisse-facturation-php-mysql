<?php
/**
 * Champs du formulaire catégorie, partagés par l'ajout et la modification.
 * Variables attendues : $editing (?Category), $formAction, $old
 */
use App\Domain\Category\Category;

$v = fn (string $key, string $default) => $old[$key] ?? $default;
$color = $v('color', $editing->color ?? 'blue');
$selectedIcon = $v('icon', $editing->icon ?? 'tag');
$active = $v('active', $editing === null || $editing->active ? '1' : '0');
?>
<form method="post" action="<?= e($formAction) ?>" class="vstack gap-3">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-8">
            <label class="form-label" for="cat-name">Nom</label>
            <input class="form-control" id="cat-name" name="name" value="<?= e($v('name', $editing->name ?? '')) ?>" required maxlength="60" placeholder="Ex. : Soins">
        </div>
        <div class="col-4">
            <label class="form-label" for="cat-position">Ordre</label>
            <input class="form-control" id="cat-position" name="position" type="number" min="0" max="999" value="<?= e($v('position', (string) ($editing->position ?? 0))) ?>">
        </div>
    </div>

    <fieldset>
        <legend class="form-label">Couleur</legend>
        <div class="color-swatches">
            <?php foreach (Category::COLORS as $key => $label): ?>
                <label class="color-swatch cat-<?= e($key) ?>" title="<?= e($label) ?>">
                    <input type="radio" name="color" value="<?= e($key) ?>" <?= $color === $key ? 'checked' : '' ?>>
                    <span><span class="visually-hidden"><?= e($label) ?></span></span>
                </label>
            <?php endforeach; ?>
        </div>
    </fieldset>

    <fieldset>
        <legend class="form-label">Icône</legend>
        <div class="icon-grid">
            <?php foreach (Category::ICONS as $iconName): ?>
                <label class="icon-choice" title="<?= e($iconName) ?>">
                    <input type="radio" name="icon" value="<?= e($iconName) ?>" <?= $selectedIcon === $iconName ? 'checked' : '' ?>>
                    <span><?= icon($iconName) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </fieldset>

    <div class="form-check form-switch">
        <input class="form-check-input" type="checkbox" role="switch" id="cat-active" name="active" value="1" <?= $active === '1' ? 'checked' : '' ?>>
        <label class="form-check-label" for="cat-active">Catégorie active (visible en caisse)</label>
    </div>

    <button class="btn btn-primary btn-icon justify-content-center"><?= icon('check-lg') ?><?= $editing ? 'Enregistrer' : 'Ajouter la catégorie' ?></button>
</form>
