<div class="error-page">
    <div>
        <img src="/assets/img/lm-code-logo.webp" alt="" width="56" height="56" class="rounded-circle mb-4">
        <p class="error-code mb-2"><?= e($status) ?></p>
        <h1 class="h3 fw-bold"><?= e($title) ?></h1>
        <p class="text-muted mb-4"><?= e($message) ?></p>
        <a href="/" class="btn btn-primary btn-icon"><?= icon('house') ?>Retour à l’accueil</a>
    </div>
</div>
