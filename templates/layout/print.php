<?php /** Mise en page pour l'impression : ticket, facture et clôture de caisse. */ ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="author" content="LM-Code — https://lm-code.be">
    <title><?= e($title ?? '') ?></title>
    <link rel="icon" href="/favicon.png" type="image/png">
    <link rel="stylesheet" href="/assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/css/print.css">
    <script src="/assets/js/print.js" defer></script>
</head>
<body>
    <div class="print-toolbar no-print">
        <a href="/" class="btn-ghost" data-back><i class="bi bi-arrow-left"></i> Retour</a>
        <button type="button" class="btn-primary" data-print><i class="bi bi-printer"></i> Imprimer / Enregistrer en PDF</button>
    </div>
    <?= $content ?>
</body>
</html>
