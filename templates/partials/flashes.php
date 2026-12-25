<?php /** Messages de confirmation ou d'erreur (pages sans menu). */ ?>
<?php foreach ($flashes ?? [] as $flash): ?>
    <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : e($flash['type']) ?>" role="status">
        <?= icon($flash['type'] === 'error' ? 'exclamation-triangle-fill' : 'info-circle-fill') ?>
        <div><?= e($flash['message']) ?></div>
    </div>
<?php endforeach; ?>
