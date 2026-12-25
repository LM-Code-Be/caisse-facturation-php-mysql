/**
 * Applique le thème (clair ou sombre) le plus tôt possible, avant l'affichage
 * de la page, pour éviter un flash blanc. Le choix est mémorisé dans le navigateur ;
 * sans choix, le thème du système d'exploitation est utilisé.
 */
(function () {
    'use strict';
    var saved = null;
    try { saved = localStorage.getItem('theme'); } catch (e) { /* stockage indisponible */ }
    var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    document.documentElement.setAttribute('data-bs-theme', saved || (prefersDark ? 'dark' : 'light'));
})();
