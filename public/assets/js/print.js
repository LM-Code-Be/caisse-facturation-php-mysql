/**
 * Pages d'impression (ticket, facture, clôture) : boutons « Imprimer » et « Retour ».
 * Avec ?autoprint=1 dans l'adresse, la fenêtre d'impression s'ouvre automatiquement.
 */
(function () {
    'use strict';

    var printButton = document.querySelector('[data-print]');
    if (printButton) {
        printButton.addEventListener('click', function () { window.print(); });
    }

    var back = document.querySelector('[data-back]');
    if (back) {
        back.addEventListener('click', function (event) {
            // Ouvert dans un nouvel onglet : on le ferme. Sinon : page précédente.
            event.preventDefault();
            if (window.history.length > 1) { window.history.back(); } else { window.close(); }
        });
    }

    if (new URLSearchParams(window.location.search).get('autoprint') === '1') {
        window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });
    }
})();
