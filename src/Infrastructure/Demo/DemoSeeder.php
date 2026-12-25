<?php

declare(strict_types=1);

namespace App\Infrastructure\Demo;

use App\Domain\Sale\PaymentMethod;
use App\Domain\Sale\Sale;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\Money;
use App\Infrastructure\Container;

/**
 * Remplit la base avec des données de démonstration réalistes :
 * catégories, produits, clients, un compte caissier et plusieurs semaines
 * de ventes, pour présenter l'application avec des graphiques déjà remplis.
 *
 * Deux profils sont disponibles : « shop » (boutique) et « salon » (salon de coiffure).
 * Toutes les ventes passent par les VRAIS cas d'usage (CheckoutSale...) :
 * les règles métier, la numérotation et le stock sont donc respectés.
 */
final class DemoSeeder
{
    public const PRESETS = [
        'shop' => 'Boutique / commerce de détail',
        'salon' => 'Salon de coiffure / institut',
    ];

    public const CASHIER_USERNAME = 'caissier';
    public const CASHIER_PASSWORD = 'Caissier2026!';

    public function __construct(private readonly Container $c)
    {
    }

    /**
     * @return array{products:int, customers:int, sales:int} ce qui a été créé
     */
    public function run(string $preset, int $managerId, int $days = 92): array
    {
        $data = match ($preset) {
            'shop' => self::shop(),
            'salon' => self::salon(),
            default => throw new DomainException('Profil de démonstration inconnu.'),
        };
        if ($this->c->products()->search('') !== []) {
            throw new DomainException('La base contient déjà des produits : les données de démonstration n’ont pas été ajoutées.');
        }

        mt_srand(2026); // résultats identiques à chaque génération

        // Entreprise
        $this->c->settings()->update($data['company'] + ['low_stock_threshold' => '5']);

        // Catégories et produits. Pendant la génération de l'historique, le stock est
        // volontairement très élevé ; le stock « réel » du profil est appliqué à la fin.
        $productIds = [];
        $finalStock = [];
        $position = 0;
        foreach ($data['catalog'] as [$category, $color, $icon, $products]) {
            $categoryId = $this->c->manageCategories()->save(null, [
                'name' => $category, 'color' => $color, 'icon' => $icon, 'position' => (string) ++$position, 'active' => '1',
            ], $managerId);
            foreach ($products as [$name, $price, $vat, $stock, $weight]) {
                $input = [
                    'name' => $name,
                    'category' => (string) $categoryId,
                    'barcode' => $stock === null ? '' : '54' . str_pad((string) (1000000000 + count($productIds) * 7919), 11, '0', STR_PAD_LEFT),
                    'price' => $price,
                    'vat' => (string) $vat,
                    'stock' => $stock === null ? '' : '100000',
                    'active' => '1',
                ];
                $id = $this->c->saveProduct()->execute(null, $input, $managerId);
                $productIds[$id] = $weight; // poids = popularité relative du produit
                if ($stock !== null) {
                    $finalStock[$id] = ['stock' => (string) $stock] + $input;
                }
            }
        }

        // Clients
        $customerIds = [];
        foreach ($data['customers'] as $customer) {
            $customerIds[] = $this->c->saveCustomer()->execute(null, $customer, $managerId);
        }

        // Compte caissier
        $cashierId = $this->c->users()->findByUsername(self::CASHIER_USERNAME)?->id
            ?? $this->c->manageUsers()->create(self::CASHIER_USERNAME, $data['cashier'], self::CASHIER_PASSWORD, 'cashier', $managerId);

        $sales = $this->generateSales(array_keys($productIds), array_values($productIds), $customerIds, [$managerId, $cashierId], $managerId, $days);

        // Stock final du profil (dont quelques produits sous le seuil d'alerte).
        foreach ($finalStock as $id => $input) {
            $this->c->saveProduct()->execute($id, $input, $managerId);
        }

        return ['products' => count($productIds), 'customers' => count($customerIds), 'sales' => $sales];
    }

    /**
     * Génère l'historique de ventes, du plus ancien au plus récent
     * (la numérotation des tickets reste ainsi chronologique).
     *
     * @param int[] $productIds
     * @param int[] $weights
     * @param int[] $customerIds
     * @param int[] $sellers
     */
    private function generateSales(array $productIds, array $weights, array $customerIds, array $sellers, int $managerId, int $days): int
    {
        $now = $this->c->clock()->now();
        $clock = new DemoClock($now);
        $demo = new Container($this->c->config, $this->c->pdo(), $clock);

        $count = 0;
        $completed = [];
        for ($d = $days; $d >= 0; $d--) {
            $day = $now->setTime(0, 0)->modify("-{$d} days");
            $weekday = (int) $day->format('N');
            if ($weekday === 7) {
                continue; // fermé le dimanche
            }
            // Plus de monde en fin de semaine, moins le lundi.
            $volume = [1 => 9, 2 => 12, 3 => 13, 4 => 14, 5 => 17, 6 => 22][$weekday] + mt_rand(-2, 4);

            $times = [];
            for ($i = 0; $i < $volume; $i++) {
                $times[] = mt_rand(9 * 60 + 15, 18 * 60 + 30);
            }
            sort($times);

            foreach ($times as $minutes) {
                $at = $day->setTime(intdiv($minutes, 60), $minutes % 60, mt_rand(0, 59));
                if ($at > $now) {
                    break; // pas de vente dans le futur
                }
                $clock->set($at);

                // Panier : 1 à 3 articles, en écartant ceux dont le stock est épuisé.
                $quantities = [];
                for ($n = mt_rand(1, 3); $n > 0; $n--) {
                    $id = $this->pick($productIds, $weights);
                    $quantities[$id] = ($quantities[$id] ?? 0) + (mt_rand(1, 10) > 8 ? 2 : 1);
                }
                $discount = mt_rand(1, 100) <= 8 ? [5, 10, 10, 15, 20][mt_rand(0, 4)] : 0;
                $items = [];
                $total = 0;
                foreach ($quantities as $id => $quantity) {
                    $product = $demo->products()->find($id);
                    if ($product !== null && $product->hasEnoughStock($quantity)) {
                        $items[] = ['productId' => $id, 'quantity' => $quantity];
                        $gross = $product->price->multiply($quantity);
                        $total += $gross->subtract(Sale::discountFor($gross, $discount))->cents;
                    }
                }
                if ($items === []) {
                    continue;
                }

                $method = [PaymentMethod::Card, PaymentMethod::Card, PaymentMethod::Card, PaymentMethod::Cash, PaymentMethod::Cash, PaymentMethod::Mobile][mt_rand(0, 5)];
                $customer = $customerIds !== [] && mt_rand(1, 100) <= 35 ? $customerIds[mt_rand(0, count($customerIds) - 1)] : null;

                try {
                    // Espèces : le client donne l'appoint ou un billet (5, 10, 20 ou 50 €).
                    $tendered = $method === PaymentMethod::Cash ? Money::fromCents($this->banknote($total)) : null;
                    $sale = $demo->checkoutSale()->execute($items, $method, $tendered, $sellers[mt_rand(0, 1)], $discount, $customer);
                    $completed[] = $sale;
                    $count++;
                } catch (DomainException) {
                    // Stock épuisé : la vente est simplement ignorée, comme en magasin.
                }
            }
        }

        $this->addInvoicesAndVoids($demo, $clock, $completed, $managerId);

        return $count;
    }

    /**
     * Quelques factures (clients professionnels) et cinq annulations, pour montrer
     * toutes les fonctionnalités.
     *
     * @param Sale[] $sales
     */
    private function addInvoicesAndVoids(Container $demo, DemoClock $clock, array $sales, int $managerId): void
    {
        $invoiceable = array_values(array_filter(
            $sales,
            fn ($s) => $s->customerId !== null && $demo->customers()->find($s->customerId)?->canBeInvoiced(),
        ));
        foreach (array_slice($invoiceable, -12) as $sale) {
            $clock->set($sale->createdAt->modify('+2 minutes'));
            $demo->createInvoice()->execute($sale->id, $sale->customerId, $managerId);
        }

        $voidable = array_values(array_filter($sales, fn ($s) => $s->customerId === null));
        $voids = [
            [0.15, 'Erreur de saisie, vente recommencée'],
            [0.35, 'Article retourné par le client'],
            [0.55, 'Mauvais moyen de paiement encodé'],
            [0.75, 'Erreur de saisie, vente recommencée'],
            [0.92, 'Paiement par carte refusé'],
        ];
        foreach ($voids as [$position, $reason]) {
            $index = (int) (count($voidable) * $position);
            if (isset($voidable[$index])) {
                $clock->set($voidable[$index]->createdAt->modify('+5 minutes'));
                $demo->voidSale()->execute($voidable[$index]->id, $managerId, $reason);
            }
        }
    }

    /** Montant remis par le client : l'appoint, ou le plus petit billet suffisant. */
    private function banknote(int $totalCents): int
    {
        if (mt_rand(1, 4) === 1) {
            return $totalCents;
        }
        foreach ([500, 1000, 2000, 5000, 10000, 20000] as $note) {
            if ($note >= $totalCents) {
                return $note;
            }
        }

        return (int) ceil($totalCents / 5000) * 5000;
    }

    /**
     * Tire un produit au hasard selon sa popularité.
     *
     * @param int[] $ids
     * @param int[] $weights
     */
    private function pick(array $ids, array $weights): int
    {
        $roll = mt_rand(1, array_sum($weights));
        foreach ($ids as $i => $id) {
            $roll -= $weights[$i];
            if ($roll <= 0) {
                return $id;
            }
        }

        return $ids[0];
    }

    /** Profil « boutique » : un concept store (épicerie fine, déco, cadeaux). */
    private static function shop(): array
    {
        return [
            'company' => [
                'company_name' => 'Le Comptoir de Léa',
                'company_address' => "Rue des Carmes 24\n5000 Namur",
                'company_vat' => 'BE0123456749',
                'company_iban' => 'BE68 5390 0754 7034',
                'company_phone' => '081 22 33 44',
                'company_email' => 'bonjour@comptoirdelea.be',
                'company_website' => 'www.comptoirdelea.be',
                'ticket_footer' => 'Merci pour votre visite et à bientôt !',
                'invoice_footer' => 'Facture payable au comptant. Merci pour votre confiance.',
            ],
            'cashier' => 'Julie Martin',
            // [catégorie, couleur, icône, [[nom, prix TTC, TVA, stock (null = non suivi), popularité]]]
            'catalog' => [
                ['Épicerie fine', 'amber', 'basket', [
                    ['Confiture artisanale fraise', '6.50', 6, 40, 8],
                    ['Miel de Wallonie 250 g', '8.90', 6, 30, 7],
                    ['Chocolat noir 72 % bio', '4.20', 6, 60, 12],
                    ['Biscuits au beurre', '5.50', 6, 45, 9],
                    ['Huile d’olive extra vierge', '14.90', 6, 3, 4],
                    ['Pralines assorties 250 g', '18.50', 6, 25, 6],
                ]],
                ['Boissons', 'teal', 'cup-hot', [
                    ['Café en grains 500 g', '12.90', 6, 35, 7],
                    ['Thé vert jasmin', '7.80', 6, 30, 5],
                    ['Jus de pomme artisanal 1 L', '4.50', 6, 48, 9],
                    ['Bière blonde locale 33 cl', '3.20', 21, 96, 11],
                ]],
                ['Décoration', 'purple', 'house', [
                    ['Bougie parfumée', '19.90', 21, 24, 6],
                    ['Vase en céramique', '29.00', 21, 4, 3],
                    ['Coussin en lin', '34.90', 21, 10, 3],
                    ['Cadre photo bois', '15.50', 21, 18, 4],
                ]],
                ['Papeterie', 'blue', 'pen', [
                    ['Carnet A5 ligné', '9.90', 21, 40, 7],
                    ['Carte de vœux', '3.50', 21, 80, 10],
                    ['Stylo plume', '24.00', 21, 2, 2],
                    ['Agenda 2027', '16.90', 21, 15, 4],
                ]],
                ['Cadeaux', 'pink', 'gift', [
                    ['Coffret gourmand', '39.00', 6, 0, 4],
                    ['Carte cadeau 25 €', '25.00', 0, null, 3],
                    ['Carte cadeau 50 €', '50.00', 0, null, 2],
                ]],
                ['Services', 'slate', 'stars', [
                    ['Emballage cadeau', '2.50', 21, null, 8],
                    ['Livraison à domicile', '6.00', 21, null, 2],
                ]],
            ],
            'customers' => [
                ['name' => 'Boulangerie Dubois SRL', 'address' => "Avenue de la Gare 12\n5000 Namur", 'phone' => '081 45 67 89', 'vat' => 'BE0477472701', 'email' => 'compta@boulangerie-dubois.be', 'notes' => 'Commande des coffrets en fin d’année.'],
                ['name' => 'Atelier Renard & Fils', 'address' => "Chaussée de Louvain 88\n5000 Namur", 'phone' => '081 30 20 10', 'vat' => '', 'email' => 'contact@atelier-renard.be', 'notes' => ''],
                ['name' => 'Sophie Lambert', 'address' => '', 'phone' => '0475 12 34 56', 'vat' => '', 'email' => '', 'notes' => 'Aime les bougies parfumées.'],
                ['name' => 'Marc Petit', 'address' => '', 'phone' => '0498 76 54 32', 'vat' => '', 'email' => '', 'notes' => ''],
                ['name' => 'Claire Moreau', 'address' => '', 'phone' => '0477 11 22 33', 'vat' => '', 'email' => 'claire.moreau@example.com', 'notes' => 'Cliente fidèle depuis 2024.'],
                ['name' => 'Fleurs & Cie SRL', 'address' => "Rue de Fer 31
5000 Namur", 'phone' => '081 23 45 01', 'vat' => 'BE0412345614', 'email' => 'compta@fleursetcie.be', 'notes' => 'Achète des cartes et emballages pour ses bouquets.'],
                ['name' => 'Cabinet Dr Gilson', 'address' => "Boulevard Cauchy 9
5000 Namur", 'phone' => '081 74 12 90', 'vat' => '', 'email' => 'secretariat@cabinet-gilson.be', 'notes' => 'Cadeaux de fin d’année pour le personnel.'],
                ['name' => 'Hôtel Les Tanneurs SA', 'address' => "Rue des Tanneries 13
5000 Namur", 'phone' => '081 24 00 24', 'vat' => 'BE0435781012', 'email' => 'achats@lestanneurs.be', 'notes' => 'Confitures et miel pour les petits-déjeuners.'],
                ['name' => 'Émilie Rousseau', 'address' => '', 'phone' => '0479 45 12 78', 'vat' => '', 'email' => '', 'notes' => 'Offre souvent des coffrets.'],
                ['name' => 'Pierre Durand', 'address' => '', 'phone' => '0496 22 18 40', 'vat' => '', 'email' => '', 'notes' => ''],
                ['name' => 'Laura Lambotte', 'address' => '', 'phone' => '0472 61 09 33', 'vat' => '', 'email' => 'laura.lambotte@example.com', 'notes' => 'Fan de thé vert et de papeterie.'],
                ['name' => 'Nicolas Fontaine', 'address' => '', 'phone' => '0485 70 32 11', 'vat' => '', 'email' => '', 'notes' => ''],
                ['name' => 'Chantal Mertens', 'address' => '', 'phone' => '0478 90 55 21', 'vat' => '', 'email' => '', 'notes' => 'Préfère être appelée avant la livraison.'],
                ['name' => 'Kevin Masson', 'address' => '', 'phone' => '0493 14 66 02', 'vat' => '', 'email' => '', 'notes' => ''],
                ['name' => 'Anne-Sophie Collard', 'address' => '', 'phone' => '0476 38 47 90', 'vat' => '', 'email' => 'annesophie.collard@example.com', 'notes' => 'Cliente fidèle, carte cadeau chaque mois.'],
                ['name' => 'Bernard Hubert', 'address' => '', 'phone' => '0471 02 93 64', 'vat' => '', 'email' => '', 'notes' => ''],
                ['name' => 'Sarah Lemaire', 'address' => '', 'phone' => '0487 55 61 18', 'vat' => '', 'email' => '', 'notes' => 'Aime les bougies et les vases.'],
                ['name' => 'Olivier Renard', 'address' => '', 'phone' => '0499 27 80 45', 'vat' => '', 'email' => '', 'notes' => ''],
                ['name' => 'Isabelle Pirard', 'address' => '', 'phone' => '0474 83 26 59', 'vat' => '', 'email' => 'isabelle.pirard@example.com', 'notes' => ''],
                ['name' => 'Mathieu Lecomte', 'address' => '', 'phone' => '0488 46 72 30', 'vat' => '', 'email' => '', 'notes' => 'Achète le café en grains chaque semaine.'],
            ],
        ];
    }

    /** Profil « salon » : un salon de coiffure avec prestations et produits de soin. */
    private static function salon(): array
    {
        return [
            'company' => [
                'company_name' => 'Salon Élégance',
                'company_address' => "Place Saint-Lambert 7\n4000 Liège",
                'company_vat' => 'BE0123456749',
                'company_iban' => 'BE68 5390 0754 7034',
                'company_phone' => '04 222 33 44',
                'company_email' => 'rdv@salon-elegance.be',
                'company_website' => 'www.salon-elegance.be',
                'ticket_footer' => 'Merci et à très bientôt au salon !',
                'invoice_footer' => 'Facture payable au comptant. Merci pour votre confiance.',
            ],
            'cashier' => 'Emma Leroy',
            'catalog' => [
                ['Coupes femme', 'pink', 'scissors', [
                    ['Shampoing + coupe + brushing', '45.00', 21, null, 12],
                    ['Brushing', '28.00', 21, null, 8],
                    ['Coupe enfant (- 12 ans)', '18.00', 21, null, 4],
                ]],
                ['Coupes homme', 'blue', 'scissors', [
                    ['Coupe homme', '25.00', 21, null, 12],
                    ['Coupe + taille de barbe', '35.00', 21, null, 7],
                    ['Taille de barbe', '15.00', 21, null, 4],
                ]],
                ['Couleur', 'purple', 'palette', [
                    ['Coloration racines', '42.00', 21, null, 6],
                    ['Balayage', '85.00', 21, null, 4],
                    ['Mèches', '70.00', 21, null, 3],
                ]],
                ['Soins', 'teal', 'droplet', [
                    ['Soin profond kératine', '22.00', 21, null, 5],
                    ['Massage crânien', '12.00', 21, null, 3],
                ]],
                ['Produits', 'amber', 'bag', [
                    ['Shampoing réparateur 250 ml', '16.90', 21, 24, 4],
                    ['Masque nourrissant 200 ml', '21.50', 21, 4, 3],
                    ['Huile sublimatrice', '24.90', 21, 0, 2],
                    ['Laque fixation forte', '13.50', 21, 3, 2],
                    ['Cire coiffante homme', '14.00', 21, 18, 3],
                ]],
                ['Bons cadeaux', 'green', 'gift', [
                    ['Bon cadeau 30 €', '30.00', 0, null, 2],
                    ['Bon cadeau 60 €', '60.00', 0, null, 1],
                ]],
            ],
            'customers' => [
                ['name' => 'Isabelle Dupont', 'address' => '', 'phone' => '0475 98 76 54', 'vat' => '', 'email' => '', 'notes' => 'Coloration 6.1, toutes les 5 semaines.'],
                ['name' => 'Thomas Lejeune', 'address' => '', 'phone' => '0486 55 44 33', 'vat' => '', 'email' => '', 'notes' => 'Dégradé court, sabot 2 sur les côtés.'],
                ['name' => 'Nathalie Simon', 'address' => '', 'phone' => '0472 33 22 11', 'vat' => '', 'email' => 'nathalie.simon@example.com', 'notes' => 'Allergie au PPD : utiliser la gamme sans ammoniaque.'],
                ['name' => 'Julien Bernard', 'address' => '', 'phone' => '0494 12 12 12', 'vat' => '', 'email' => '', 'notes' => ''],
                ['name' => 'Agence Lumière SRL', 'address' => "Boulevard d’Avroy 45\n4000 Liège", 'phone' => '04 250 60 70', 'vat' => 'BE0477472701', 'email' => 'admin@agence-lumiere.be', 'notes' => 'Bons cadeaux pour le personnel.'],
                ['name' => 'Institut Belle Ligne SRL', 'address' => "Rue Saint-Gilles 120
4000 Liège", 'phone' => '04 223 45 67', 'vat' => 'BE0451237862', 'email' => 'contact@belleligne.be', 'notes' => 'Achète des produits de soin à la revente.'],
                ['name' => 'Marie Lejeune', 'address' => '', 'phone' => '0476 12 98 34', 'vat' => '', 'email' => '', 'notes' => 'Brushing tous les samedis.'],
                ['name' => 'Sophie Gérard', 'address' => '', 'phone' => '0472 40 51 62', 'vat' => '', 'email' => '', 'notes' => 'Mèches blondes, vérifier le temps de pose.'],
                ['name' => 'Lucas Martin', 'address' => '', 'phone' => '0489 63 12 07', 'vat' => '', 'email' => '', 'notes' => 'Coupe enfant, aime les bonbons.'],
                ['name' => 'Valérie Henrard', 'address' => '', 'phone' => '0478 20 33 15', 'vat' => '', 'email' => 'valerie.henrard@example.com', 'notes' => 'Coloration 7.3 toutes les 6 semaines.'],
                ['name' => 'David Lambert', 'address' => '', 'phone' => '0495 81 44 26', 'vat' => '', 'email' => '', 'notes' => 'Barbe taillée à chaque passage.'],
                ['name' => 'Céline Thiry', 'address' => '', 'phone' => '0473 15 70 88', 'vat' => '', 'email' => '', 'notes' => ''],
                ['name' => 'Hugo Petit', 'address' => '', 'phone' => '0486 92 03 41', 'vat' => '', 'email' => '', 'notes' => ''],
                ['name' => 'Aurélie Delvaux', 'address' => '', 'phone' => '0477 56 21 90', 'vat' => '', 'email' => 'aurelie.delvaux@example.com', 'notes' => 'Cheveux fins, éviter le volume.'],
                ['name' => 'Patrick Lefèvre', 'address' => '', 'phone' => '0491 33 47 12', 'vat' => '', 'email' => '', 'notes' => ''],
            ],
        ];
    }
}
