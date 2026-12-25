<?php

declare(strict_types=1);

/**
 * Tests d'attaque sur le VRAI site : un serveur PHP est lancé sur une base
 * temporaire, puis on tente les attaques classiques comme le ferait un pirate.
 */

$base = startTestServer();

test('une page protégée redirige vers la connexion', function () use ($base) {
    $r = (new HttpClient($base))->get('/sales');
    assertSame(303, $r['status']);
    assertSame('/login', $r['headers']['location'] ?? '');
});

test('l’API de caisse répond 401 en JSON sans session', function () use ($base) {
    $r = (new HttpClient($base))->request('POST', '/pos/checkout', [], ['Accept' => 'application/json']);
    assertTrue(in_array($r['status'], [401, 419], true), 'statut ' . $r['status']);
});

test('injection SQL dans le formulaire de connexion : refusée', function () use ($base) {
    $client = new HttpClient($base);
    foreach (["gerant' --", "' OR '1'='1", "gerant' OR 1=1 #"] as $payload) {
        $client->login($payload, "' OR '1'='1");
        $r = $client->get('/');
        assertSame(303, $r['status'], 'connexion obtenue avec « ' . $payload . ' »');
    }
});

test('envoi de formulaire sans jeton CSRF : refusé (419)', function () use ($base) {
    $client = new HttpClient($base);
    $client->login('gerant', 'Gerant2026!');
    $r = $client->request('POST', '/settings', ['company_name' => 'Pirate']);
    assertSame(419, $r['status']);
    $r = $client->request('POST', '/settings', ['_csrf' => 'faux-jeton', 'company_name' => 'Pirate']);
    assertSame(419, $r['status']);
});

test('l’identifiant de session change après la connexion (anti-fixation)', function () use ($base) {
    $client = new HttpClient($base);
    $client->get('/login');
    $before = $client->cookies['CAISSESESSID'] ?? '';
    $client->login('gerant', 'Gerant2026!');
    assertTrue($before !== '' && $before !== ($client->cookies['CAISSESESSID'] ?? ''), 'même identifiant avant et après');
});

test('un caissier n’accède pas aux pages du gérant (403)', function () use ($base) {
    $client = new HttpClient($base);
    $client->login('caissier', 'Caissier2026!');
    foreach (['/users', '/settings', '/products/new', '/reports/closing', '/reports/audit'] as $path) {
        assertSame(403, $client->get($path)['status'], $path);
    }
    $token = $client->csrfFrom('/sales/1');
    $r = $client->request('POST', '/sales/1/void', ['_csrf' => $token, 'reason' => 'Je tente ma chance']);
    assertSame(403, $r['status'], 'annulation par un caissier');
});

test('falsification du prix depuis le navigateur : le prix de la base s’applique', function () use ($base) {
    $client = new HttpClient($base);
    $client->login('caissier', 'Caissier2026!');
    $token = $client->csrfFrom('/');
    $products = json_decode($client->request('GET', '/pos/products', [], ['Accept' => 'application/json'])['body'], true)['products'];
    $giftCard = array_values(array_filter($products, fn ($p) => $p['name'] === 'Carte cadeau 25 €'))[0]['id'];
    // L'attaquant ajoute un faux prix de 1 centime à la « Carte cadeau 25 € ».
    $body = json_encode(['items' => [['productId' => $giftCard, 'quantity' => 1, 'price' => 1]], 'paymentMethod' => 'card', 'total' => 1]);
    $r = $client->request('POST', '/pos/checkout', [], ['Content-Type' => 'application/json', 'Accept' => 'application/json', 'X-CSRF-Token' => $token], $body);
    assertSame(200, $r['status'], $r['body']);
    assertSame('25,00 €', json_decode($r['body'], true)['total']);
});

test('panier piégé (quantité négative, types inattendus) : refusé proprement', function () use ($base) {
    $client = new HttpClient($base);
    $client->login('caissier', 'Caissier2026!');
    $token = $client->csrfFrom('/');
    $headers = ['Content-Type' => 'application/json', 'Accept' => 'application/json', 'X-CSRF-Token' => $token];
    foreach ([
        ['items' => [['productId' => 1, 'quantity' => -5]], 'paymentMethod' => 'card'],
        ['items' => [['productId' => '1 OR 1=1', 'quantity' => 1]], 'paymentMethod' => 'card'],
        ['items' => 'pas un tableau', 'paymentMethod' => 'card'],
        ['items' => [['productId' => 1, 'quantity' => 1]], 'paymentMethod' => 'bitcoin'],
        ['items' => [['productId' => 1, 'quantity' => 1]], 'paymentMethod' => 'card', 'discountPercent' => 250],
        ['items' => [['productId' => 1, 'quantity' => 1]], 'paymentMethod' => 'card', 'discountPercent' => '10 OR 1=1'],
        ['items' => [['productId' => 1, 'quantity' => 1]], 'paymentMethod' => 'card', 'customerId' => 999999],
    ] as $payload) {
        $r = $client->request('POST', '/pos/checkout', [], $headers, json_encode($payload));
        assertSame(422, $r['status'], json_encode($payload));
    }
});

test('XSS : un nom de produit piégé est affiché échappé, jamais exécuté', function () use ($base) {
    $client = new HttpClient($base);
    $client->login('gerant', 'Gerant2026!');
    $token = $client->csrfFrom('/products/new');
    $xss = '<script>alert("xss")</script><img src=x onerror=alert(1)>';
    $client->request('POST', '/products/new', ['_csrf' => $token, 'name' => $xss, 'price' => '1', 'vat' => '21', 'stock' => '', 'barcode' => '', 'active' => '1']);
    $page = $client->get('/products')['body'];
    assertNotContains('<script>alert("xss")', $page, 'script brut dans la page');
    assertNotContains('<img src=x', $page, 'balise img brute dans la page');
    assertContains('&lt;script&gt;', $page, 'le nom doit apparaître échappé');
});

test('en-têtes de sécurité et cookie de session protégés', function () use ($base) {
    $r = (new HttpClient($base))->get('/login');
    assertContains("script-src 'self'", $r['headers']['content-security-policy'] ?? '');
    assertSame('DENY', $r['headers']['x-frame-options'] ?? '');
    assertSame('nosniff', $r['headers']['x-content-type-options'] ?? '');
    $cookie = $r['headers']['set-cookie'] ?? '';
    assertContains('HttpOnly', $cookie);
    assertContains('SameSite=Lax', $cookie);
});

test('redirection ouverte vers un autre site : impossible', function () use ($base) {
    $client = new HttpClient($base);
    $client->login('gerant', 'Gerant2026!');
    $token = $client->csrfFrom('/customers/new');
    $r = $client->request('POST', '/customers/new', ['_csrf' => $token, 'name' => 'Test', 'address' => 'Rue 1', 'vat' => '', 'email' => '', 'return' => '//site-pirate.example']);
    $location = $r['headers']['location'] ?? '';
    assertTrue(str_starts_with($location, '/customers/'), 'redirection inattendue : ' . $location);
    assertNotContains('pirate', $location);
});

test('les fichiers sensibles ne sont pas accessibles depuis le navigateur', function () use ($base) {
    $client = new HttpClient($base);
    foreach (['/.env', '/../.env', '/assets/../../.env', '/bootstrap.php', '/storage/database/caisse.sqlite'] as $path) {
        $r = $client->get($path);
        assertNotContains('DB_DRIVER', $r['body'], $path);
        assertTrue(in_array($r['status'], [303, 404], true), $path . ' => ' . $r['status']);
    }
});

test('rapports, export CSV et catégories : réservés au gérant', function () use ($base) {
    $client = new HttpClient($base);
    $client->login('caissier', 'Caissier2026!');
    foreach (['/reports', '/reports/export', '/categories'] as $path) {
        assertSame(403, $client->get($path)['status'], $path);
    }
});

test('force brute : blocage après 5 mauvais mots de passe', function () use ($base) {
    $client = new HttpClient($base);
    for ($i = 0; $i < 5; $i++) {
        $client->login('caissier', 'mauvais' . $i);
    }
    $client->login('caissier', 'Caissier2026!');
    $page = $client->get('/login')['body'];
    assertContains('Trop de tentatives', $page);
});

test('une erreur interne n’affiche aucun détail technique', function () use ($base) {
    $client = new HttpClient($base);
    $client->login('gerant', 'Gerant2026!');
    $r = $client->get('/sales/999999');
    assertSame(404, $r['status']);
    assertNotContains('Stack trace', $r['body']);
    assertNotContains('PDOException', $r['body']);
});

test('l’assistant d’installation est inaccessible une fois l’application installée', function () use ($base) {
    $client = new HttpClient($base);
    $r = $client->get('/install');
    assertSame(303, $r['status']);
    assertSame('/login', $r['headers']['location'] ?? '');
    $token = $client->csrfFrom('/login');
    $r = $client->request('POST', '/install', ['_csrf' => $token, 'company_name' => 'Pirate', 'username' => 'pirate', 'password' => 'Pirate2026!!', 'password_confirm' => 'Pirate2026!!']);
    assertSame(303, $r['status']);
    assertSame('/login', $r['headers']['location'] ?? '');
});

test('envoi d’un faux logo (script PHP déguisé en image) : refusé', function () use ($base) {
    $client = new HttpClient($base);
    $client->login('gerant', 'Gerant2026!');
    $token = $client->csrfFrom('/settings');
    $file = tempnam(sys_get_temp_dir(), 'logo');
    file_put_contents($file, '<?php echo "pirate"; ?>');
    $ch = curl_init($base . '/settings');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_PROXY => '',
        CURLOPT_HTTPHEADER => ['Cookie: CAISSESESSID=' . $client->cookies['CAISSESESSID']],
        CURLOPT_POSTFIELDS => [
            '_csrf' => $token, 'company_name' => 'Commerce de test', 'low_stock_threshold' => '5',
            'logo' => new CURLFile($file, 'image/png', 'logo.png'),
        ],
    ]);
    curl_exec($ch);
    unlink($file);
    assertContains('Le logo doit être une image', $client->get('/settings')['body']);
    assertSame(404, $client->get('/company-logo')['status']);
});
