/**
 * Écran de caisse.
 * Auteur : LM-Code (https://lm-code.be)
 *
 * Le panier vit dans le navigateur (variable « cart »). Au moment d'encaisser,
 * seuls les identifiants des produits, les quantités, la remise et le client
 * sont envoyés au serveur. Le serveur relit les prix en base de données :
 * modifier ce fichier ne permet donc pas de tricher sur les prix.
 *
 * Sécurité XSS : aucune donnée n'est insérée avec innerHTML ; les textes
 * (noms de produits, de clients) sont toujours insérés avec textContent.
 */
(function () {
    'use strict';

    var root = document.querySelector('[data-pos]');
    if (!root) { return; }

    // Préfixe des URL quand l'application est installée dans un sous-dossier.
    var base = document.documentElement.dataset.base || '';
    var csrf = root.dataset.csrf;

    var els = {
        search: root.querySelector('[data-search]'),
        grid: root.querySelector('[data-grid]'),
        lines: root.querySelector('[data-lines]'),
        subtotal: root.querySelector('[data-subtotal]'),
        discountRow: root.querySelector('[data-discount-row]'),
        discountLabel: root.querySelector('[data-discount-label]'),
        discountAmount: root.querySelector('[data-discount-amount]'),
        total: root.querySelector('[data-total]'),
        tendered: root.querySelector('[data-tendered]'),
        cashField: root.querySelector('[data-cash-field]'),
        change: root.querySelector('[data-change]'),
        changeAmount: root.querySelector('[data-change-amount]'),
        error: root.querySelector('[data-error]'),
        checkout: root.querySelector('[data-checkout]'),
        checkoutLabel: root.querySelector('[data-checkout-label]'),
        customerSearch: root.querySelector('[data-customer-search]'),
        customerInput: root.querySelector('[data-customer-input]'),
        customerResults: root.querySelector('[data-customer-results]'),
        customerChip: root.querySelector('[data-customer-chip]'),
        modal: document.querySelector('[data-success-modal]')
    };

    var state = {
        products: [],       // catalogue complet reçu du serveur
        category: '',       // catégorie affichée ('' = toutes)
        cart: [],           // [{ product, quantity }]
        discount: 0,        // remise en %
        customer: null,     // { id, name } ou null
        busy: false
    };

    // ---------- Outils ----------

    /** Formate des centimes en euros : 123450 -> « 1 234,50 € ». */
    function formatCents(cents) {
        var negative = cents < 0;
        var abs = Math.abs(cents);
        var euros = Math.floor(abs / 100).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        return (negative ? '-' : '') + euros + ',' + String(abs % 100).padStart(2, '0') + ' €';
    }

    /** Convertit une saisie « 12,50 » en centimes (1250), ou null si invalide. */
    function parseCents(text) {
        var value = String(text || '').trim().replace(/\s/g, '').replace(',', '.');
        if (!/^\d+(\.\d{1,2})?$/.test(value)) { return null; }
        var parts = value.split('.');
        return parseInt(parts[0], 10) * 100 + parseInt((parts[1] || '0').padEnd(2, '0'), 10);
    }

    /** Texte sans accents ni majuscules, pour une recherche tolérante. */
    function normalize(text) {
        return String(text || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
    }

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) { node.className = className; }
        if (text !== undefined) { node.textContent = text; }
        return node;
    }

    function iconEl(name, extra) {
        return el('i', 'bi bi-' + name + (extra ? ' ' + extra : ''));
    }

    /** Même calcul que le serveur : remise d'une ligne arrondie au centime. */
    function lineDiscount(gross) {
        return Math.floor((gross * state.discount + 50) / 100);
    }

    function totals() {
        var subtotal = 0;
        var discount = 0;
        state.cart.forEach(function (line) {
            var gross = line.product.price * line.quantity;
            subtotal += gross;
            discount += lineDiscount(gross);
        });
        return { subtotal: subtotal, discount: discount, total: subtotal - discount };
    }

    function method() {
        return root.querySelector('[data-method]:checked').value;
    }

    function showError(message) {
        els.error.textContent = message || '';
        els.error.hidden = !message;
    }

    function quantityInCart(productId) {
        var line = state.cart.find(function (l) { return l.product.id === productId; });
        return line ? line.quantity : 0;
    }

    // ---------- Catalogue ----------

    function loadProducts() {
        fetch(base + '/pos/products', { headers: { Accept: 'application/json' } })
            .then(function (r) {
                if (!r.ok) { throw new Error('Session expirée : rechargez la page.'); }
                return r.json();
            })
            .then(function (data) {
                state.products = data.products || [];
                // Les stocks du panier sont mis à jour avec les valeurs fraîches.
                state.cart.forEach(function (line) {
                    var fresh = state.products.find(function (p) { return p.id === line.product.id; });
                    if (fresh) { line.product = fresh; }
                });
                renderGrid();
            })
            .catch(function (err) { showError(err.message || 'Impossible de charger les produits.'); });
    }

    function visibleProducts() {
        var query = normalize(els.search.value.trim());
        return state.products.filter(function (p) {
            if (state.category !== '' && String(p.categoryId) !== state.category) { return false; }
            if (query === '') { return true; }
            return normalize(p.name).indexOf(query) !== -1 || (p.barcode && p.barcode.indexOf(query) !== -1);
        });
    }

    function renderGrid() {
        var products = visibleProducts();
        els.grid.replaceChildren();
        if (products.length === 0) {
            var empty = el('div', 'pos-empty');
            empty.append(iconEl('search'), el('span', '', state.products.length === 0
                ? 'Aucun produit en caisse. Ajoutez-en depuis le menu « Produits ».'
                : 'Aucun produit ne correspond à la recherche.'));
            els.grid.append(empty);
            return;
        }

        products.forEach(function (product) {
            var inCart = quantityInCart(product.id);
            var soldOut = product.stock !== null && product.stock <= 0;
            var button = el('button', 'pos-tile cat-' + product.color);
            button.type = 'button';
            button.disabled = soldOut;
            button.setAttribute('aria-label', product.name + ', ' + product.priceLabel);

            var head = el('span', 'cat-icon');
            head.append(iconEl(product.icon));
            button.append(head, el('span', 'pos-tile-name', product.name));

            var foot = el('span', 'pos-tile-foot');
            foot.append(el('span', 'pos-tile-price', product.priceLabel));
            if (product.stock !== null) {
                var low = product.stock <= 5;
                foot.append(el('span', 'pos-tile-stock' + (low ? ' low' : ''), soldOut ? 'Épuisé' : product.stock + ' en stock'));
            }
            button.append(foot);

            if (inCart > 0) { button.append(el('span', 'pos-tile-qty', String(inCart))); }
            button.addEventListener('click', function () { addToCart(product); });
            els.grid.append(button);
        });
    }

    // ---------- Panier ----------

    function addToCart(product) {
        var line = state.cart.find(function (l) { return l.product.id === product.id; });
        var next = (line ? line.quantity : 0) + 1;
        if (product.stock !== null && next > product.stock) {
            showError('Stock insuffisant pour « ' + product.name + ' » (' + product.stock + ' disponible(s)).');
            return;
        }
        if (line) { line.quantity = next; } else { state.cart.push({ product: product, quantity: 1 }); }
        showError('');
        render();
    }

    function changeQuantity(productId, delta) {
        var line = state.cart.find(function (l) { return l.product.id === productId; });
        if (!line) { return; }
        var next = line.quantity + delta;
        if (line.product.stock !== null && next > line.product.stock) {
            showError('Stock insuffisant pour « ' + line.product.name + ' ».');
            return;
        }
        showError('');
        line.quantity = next;
        if (line.quantity <= 0) {
            state.cart = state.cart.filter(function (l) { return l !== line; });
        }
        render();
    }

    function renderCart() {
        els.lines.replaceChildren();
        if (state.cart.length === 0) {
            var empty = el('li', 'pos-empty');
            empty.append(iconEl('cart3'), el('span', '', 'Touchez un produit pour l’ajouter au ticket.'));
            els.lines.append(empty);
        }

        state.cart.forEach(function (line) {
            var li = el('li', 'pos-line');
            li.append(el('span', 'pos-line-name', line.product.name));
            li.append(el('span', 'pos-line-total', formatCents(line.product.price * line.quantity)));

            var ctrl = el('span', 'pos-line-ctrl');
            var minus = el('button', 'qty-btn', '−');
            minus.type = 'button';
            minus.setAttribute('aria-label', 'Retirer un « ' + line.product.name + ' »');
            minus.addEventListener('click', function () { changeQuantity(line.product.id, -1); });

            var plus = el('button', 'qty-btn', '+');
            plus.type = 'button';
            plus.setAttribute('aria-label', 'Ajouter un « ' + line.product.name + ' »');
            plus.addEventListener('click', function () { changeQuantity(line.product.id, 1); });

            var remove = el('button', 'pos-line-remove');
            remove.type = 'button';
            remove.setAttribute('aria-label', 'Supprimer la ligne « ' + line.product.name + ' »');
            remove.append(iconEl('x-lg'));
            remove.addEventListener('click', function () { changeQuantity(line.product.id, -line.quantity); });

            ctrl.append(minus, el('span', 'qty-value', String(line.quantity)), plus, el('span', '', '× ' + line.product.priceLabel), remove);
            li.append(ctrl);
            els.lines.append(li);
        });

        var t = totals();
        els.subtotal.textContent = formatCents(t.subtotal);
        els.discountRow.hidden = t.discount === 0;
        els.discountLabel.textContent = 'Remise ' + state.discount + ' %';
        els.discountAmount.textContent = '− ' + formatCents(t.discount);
        els.total.textContent = formatCents(t.total);
    }

    function render() {
        renderCart();
        renderGrid();
        updatePayment();
    }

    // ---------- Remise ----------

    root.querySelectorAll('[data-discount]').forEach(function (button) {
        button.addEventListener('click', function () {
            state.discount = parseInt(button.dataset.discount, 10);
            root.querySelectorAll('[data-discount]').forEach(function (b) {
                b.classList.toggle('btn-primary', b === button);
                b.classList.toggle('btn-outline-secondary', b !== button);
            });
            render();
        });
    });

    // ---------- Client ----------

    var customerTimer = null;

    function searchCustomers() {
        var query = els.customerInput.value.trim();
        if (query.length < 2) {
            els.customerResults.hidden = true;
            return;
        }
        fetch(base + '/pos/customers?q=' + encodeURIComponent(query), { headers: { Accept: 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                els.customerResults.replaceChildren();
                var customers = data.customers || [];
                if (customers.length === 0) {
                    els.customerResults.append(el('button', 'text-muted', 'Aucun client trouvé'));
                }
                customers.forEach(function (customer) {
                    var button = el('button');
                    button.type = 'button';
                    button.append(el('strong', '', customer.name));
                    if (customer.detail) { button.append(el('small', '', customer.detail)); }
                    button.addEventListener('click', function () { selectCustomer(customer); });
                    els.customerResults.append(button);
                });
                els.customerResults.hidden = false;
            })
            .catch(function () { els.customerResults.hidden = true; });
    }

    function selectCustomer(customer) {
        state.customer = customer;
        els.customerInput.value = '';
        els.customerResults.hidden = true;
        els.customerSearch.hidden = customer !== null;
        els.customerChip.hidden = customer === null;
        if (customer) {
            els.customerChip.querySelector('[data-customer-name]').textContent = customer.name;
            els.customerChip.querySelector('[data-customer-initials]').textContent = customer.name
                .split(/\s+/).slice(0, 2).map(function (p) { return p.charAt(0); }).join('').toUpperCase();
        }
    }

    els.customerInput.addEventListener('input', function () {
        clearTimeout(customerTimer);
        customerTimer = setTimeout(searchCustomers, 250);
    });
    root.querySelector('[data-customer-remove]').addEventListener('click', function () { selectCustomer(null); });
    document.addEventListener('click', function (event) {
        if (!els.customerSearch.contains(event.target)) { els.customerResults.hidden = true; }
    });

    // ---------- Paiement ----------

    function updatePayment() {
        var isCash = method() === 'cash';
        var total = totals().total;
        var ready = state.cart.length > 0;

        els.cashField.hidden = !isCash;
        els.change.hidden = true;
        if (isCash && ready) {
            var tendered = parseCents(els.tendered.value);
            if (tendered === null || tendered < total) {
                ready = false;
            } else {
                els.changeAmount.textContent = formatCents(tendered - total);
                els.change.hidden = false;
            }
        }
        els.checkout.disabled = !ready || state.busy;
        els.checkoutLabel.textContent = state.busy
            ? 'Encaissement…'
            : (state.cart.length > 0 ? 'Encaisser ' + formatCents(total) : 'Encaisser');
    }

    root.querySelectorAll('[data-cash]').forEach(function (button) {
        button.addEventListener('click', function () {
            var total = totals().total;
            var value = button.dataset.cash === 'exact' ? total : parseInt(button.dataset.cash, 10) * 100;
            els.tendered.value = (value / 100).toFixed(2).replace('.', ',');
            updatePayment();
        });
    });

    function checkout() {
        if (state.busy || state.cart.length === 0 || els.checkout.disabled) { return; }
        state.busy = true;
        showError('');
        updatePayment();

        var payload = {
            items: state.cart.map(function (l) { return { productId: l.product.id, quantity: l.quantity }; }),
            paymentMethod: method(),
            amountTendered: method() === 'cash' ? els.tendered.value : null,
            discountPercent: state.discount,
            customerId: state.customer ? state.customer.id : null
        };

        fetch(base + '/pos/checkout', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-Token': csrf },
            body: JSON.stringify(payload)
        })
            .then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); })
            .then(function (res) {
                if (!res.ok) { throw new Error(res.data.error || 'Erreur lors de l’encaissement.'); }
                showSuccess(res.data);
            })
            .catch(function (err) { showError(err.message); })
            .finally(function () {
                state.busy = false;
                updatePayment();
            });
    }

    function showSuccess(data) {
        els.modal.querySelector('[data-success-number]').textContent = 'Ticket ' + data.number;
        els.modal.querySelector('[data-success-total]').textContent = data.total;
        els.modal.querySelector('[data-success-change]').textContent = data.paymentMethod === 'cash' ? 'À rendre : ' + data.change : '';
        els.modal.querySelector('[data-success-ticket]').href = base + data.ticketUrl + '?autoprint=1';
        els.modal.querySelector('[data-success-invoice]').href = base + data.invoiceUrl;
        window.bootstrap.Modal.getOrCreateInstance(els.modal).show();
    }

    function resetSale() {
        state.cart = [];
        state.discount = 0;
        root.querySelector('[data-discount="0"]').click();
        selectCustomer(null);
        els.tendered.value = '';
        els.search.value = '';
        root.querySelector('[data-method]').checked = true;
        loadProducts(); // recharge les stocks à jour
        render();
        els.search.focus();
    }

    // ---------- Événements ----------

    var searchTimer = null;
    els.search.addEventListener('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(renderGrid, 120);
    });
    els.search.addEventListener('keydown', function (event) {
        if (event.key !== 'Enter') { return; }
        // Les lecteurs de code-barres « tapent » le code puis la touche Entrée.
        event.preventDefault();
        var code = els.search.value.trim();
        var exact = state.products.find(function (p) { return p.barcode && p.barcode === code; });
        var visible = visibleProducts();
        var product = exact || (visible.length === 1 ? visible[0] : null);
        if (product) {
            addToCart(product);
            els.search.value = '';
            renderGrid();
        }
    });

    root.querySelectorAll('[data-category]').forEach(function (button) {
        button.addEventListener('click', function () {
            state.category = button.dataset.category;
            root.querySelectorAll('[data-category]').forEach(function (b) { b.classList.toggle('active', b === button); });
            renderGrid();
        });
    });

    els.tendered.addEventListener('input', updatePayment);
    els.tendered.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') { event.preventDefault(); checkout(); }
    });
    root.querySelectorAll('[data-method]').forEach(function (r) { r.addEventListener('change', updatePayment); });
    els.checkout.addEventListener('click', checkout);
    root.querySelector('[data-clear]').addEventListener('click', function () {
        if (state.cart.length === 0 || window.confirm('Vider le ticket en cours ?')) {
            state.cart = [];
            showError('');
            render();
        }
    });
    // La fermeture de la fenêtre de confirmation prépare une nouvelle vente.
    els.modal.addEventListener('hidden.bs.modal', resetSale);

    loadProducts();
    render();
    els.search.focus();
})();
