/**
 * Comportements communs à toutes les pages.
 * Auteur : LM-Code (https://lm-code.be)
 */
(function () {
    'use strict';

    // Bouton de thème : bascule clair <-> sombre et mémorise le choix.
    document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var root = document.documentElement;
            var next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
            root.setAttribute('data-bs-theme', next);
            try { localStorage.setItem('theme', next); } catch (e) { /* stockage indisponible */ }
        });
    });

    // Formulaires sensibles (annulation, suppression...) : demande une confirmation.
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    // Bouton « œil » : affiche ou masque un mot de passe.
    document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.querySelector(button.dataset.togglePassword);
            if (!input) { return; }
            var visible = input.type === 'text';
            input.type = visible ? 'password' : 'text';
            button.querySelector('.bi').className = 'bi ' + (visible ? 'bi-eye' : 'bi-eye-slash');
        });
    });

    // Bouton d'envoi avec indicateur de chargement (installation, opérations longues).
    document.querySelectorAll('button[data-loading-text]').forEach(function (button) {
        button.form && button.form.addEventListener('submit', function () {
            button.disabled = true;
            button.textContent = button.dataset.loadingText;
        });
    });

    // Listes déroulantes qui se soumettent dès qu'on change la valeur (filtres).
    document.querySelectorAll('select[data-autosubmit]').forEach(function (select) {
        select.addEventListener('change', function () { select.form.submit(); });
    });

    // Fenêtres modales Bootstrap ouvertes avec un bouton qui transmet une valeur
    // (ex. : réapprovisionner un produit précis).
    document.querySelectorAll('[data-restock-modal]').forEach(function (modal) {
        modal.addEventListener('show.bs.modal', function (event) {
            var trigger = event.relatedTarget;
            if (!trigger) { return; }
            modal.querySelector('form').action = trigger.dataset.action;
            modal.querySelector('[data-restock-name]').textContent = trigger.dataset.name;
            modal.querySelector('[data-restock-stock]').textContent = trigger.dataset.stock;
        });
        modal.addEventListener('shown.bs.modal', function () {
            modal.querySelector('input[name="quantity"]').focus();
        });
    });

    // Impression automatique des pages d'impression ouvertes avec ?autoprint=1.
    if (new URLSearchParams(window.location.search).get('autoprint') === '1') {
        window.addEventListener('load', function () { window.print(); });
    }
})();
