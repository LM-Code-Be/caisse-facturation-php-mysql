<p align="center">
  <img src="public/assets/img/lm-code-logo.jpg" alt="Logo LM-Code" width="110">
</p>

<h1 align="center">Caisse LM</h1>

<p align="center">
  <strong>Logiciel de caisse et de facturation pour les boutiques, salons de coiffure et petits commerces.</strong><br>
  Simple à installer, agréable à utiliser, avec la TVA ventilée sur chaque ticket.
</p>

<p align="center">
  <img alt="PHP 8.2+" src="https://img.shields.io/badge/PHP-8.2%2B-777bb4">
  <img alt="Bootstrap 5.3" src="https://img.shields.io/badge/Bootstrap-5.3-7952b3">
  <img alt="SQLite ou MySQL" src="https://img.shields.io/badge/base-SQLite%20%7C%20MySQL-0f80cc">
  <img alt="Tests" src="https://img.shields.io/badge/tests-65%20r%C3%A9ussis-22c55e">
  <img alt="Licence MIT" src="https://img.shields.io/badge/licence-MIT-blue">
</p>

<p align="center">
  Une création <a href="https://lm-code.be"><strong>LM-Code</strong></a> · <a href="https://lm-code.be">lm-code.be</a>
</p>

![Tableau de bord de Caisse LM](docs/screenshots/tableau-de-bord.png)

---

## Sommaire

1. [Fonctionnalités](#1-fonctionnalités)
2. [Captures d’écran](#2-captures-décran)
3. [Installation](#3-installation)
4. [Premiers pas](#4-premiers-pas)
5. [Utiliser MySQL au lieu de SQLite](#5-utiliser-mysql-au-lieu-de-sqlite)
6. [Sauvegarde des données](#6-sauvegarde-des-données)
7. [Sécurité](#7-sécurité)
8. [Pour les développeurs](#8-pour-les-développeurs)
9. [Problèmes fréquents](#9-problèmes-fréquents)
10. [Licence et crédits](#10-licence-et-crédits)

---

## 1. Fonctionnalités

| | |
|---|---|
| **Caisse tactile** | Boutons produits colorés par catégorie, recherche instantanée, lecteur de code-barres, quantités et suppression en un geste. |
| **Paiements** | Espèces avec calcul du rendu de monnaie (boutons « Appoint », 5, 10, 20, 50 €), carte bancaire, paiement mobile. |
| **Remises** | Remise de 5, 10, 15 ou 20 % sur le ticket, répartie correctement par taux de TVA. |
| **Fichier clients** | Coordonnées, notes (préférences, allergies, références de couleur…), historique d’achats, total dépensé, dernière visite. Le client peut être associé à la vente dès la caisse. |
| **Tickets et factures** | Ticket 80 mm pour imprimante thermique, facture A4 avec logo, numérotation continue (T2026-000001, F2026-0001), PDF via le navigateur. |
| **TVA** | Taux de 0, 6, 12 et 21 %, ventilation HT / TVA / TTC sur chaque ticket, facture et rapport. |
| **Produits et prestations** | Catégories avec couleur et icône, stock optionnel (une prestation n’a pas de stock), alertes de stock faible, réception de marchandise. |
| **Tableau de bord** | Chiffre d’affaires du jour, de la semaine et du mois avec comparaison, graphique sur 14 jours, ventes par catégorie, meilleures ventes, alertes de stock. |
| **Rapports** | Toute période (aujourd’hui, 7 jours, mois, année ou dates libres) : panier moyen, remises, paiements, catégories, top 10, récapitulatif TVA, affluence par heure. |
| **Export comptable** | Export CSV de toutes les lignes de vente, prêt pour Excel et pour le comptable. |
| **Clôture de caisse** | Rapport Z journalier imprimable, avec le montant d’espèces attendu dans le tiroir. |
| **Équipe** | Comptes gérant et caissier, droits adaptés, journal d’audit de toutes les actions sensibles. |
| **Confort** | Thème clair ou sombre, interface adaptée à l’ordinateur, à la tablette et au téléphone. |
| **Installation guidée** | Assistant au premier lancement, données de démonstration « boutique » ou « salon de coiffure ». |

---

## 2. Captures d’écran

| Écran de caisse | Rapports |
|---|---|
| ![Caisse](docs/screenshots/caisse.png) | ![Rapports](docs/screenshots/rapports.png) |
| **Fiche client** | **Mode sombre** |
| ![Fiche client](docs/screenshots/fiche-client.png) | ![Mode sombre](docs/screenshots/mode-sombre.png) |

---

## 3. Installation

**Prérequis** : PHP 8.2 ou plus récent, avec les extensions `pdo_sqlite` et `mbstring`
(elles sont activées par défaut dans XAMPP, WampServer et Laragon).
Aucune base de données à installer : par défaut, Caisse LM utilise SQLite.

### Option A : Windows, en double-cliquant (le plus simple)

1. Téléchargez le projet : bouton vert **Code** puis **Download ZIP**, et décompressez-le.
   Avec Git : `git clone https://github.com/LM-Code-Be/caisse-facturation-php-mysql.git caisse-facturation`
2. Si PHP n’est pas encore installé, installez [XAMPP](https://www.apachefriends.org/fr/) **ou** téléchargez
   [PHP pour Windows](https://windows.php.net/download) (version « VS16 x64 Thread Safe », fichier Zip)
   et décompressez-le dans un dossier nommé `php` à l’intérieur du projet.
3. Double-cliquez sur **`demarrer.bat`**.
4. Le navigateur s’ouvre sur l’assistant d’installation : indiquez le nom de votre commerce,
   créez votre compte gérant, choisissez éventuellement des données de démonstration. C’est prêt.

> Gardez la fenêtre noire ouverte pendant l’utilisation de la caisse. Pour l’arrêter, fermez-la.
> La prochaine fois, double-cliquez simplement sur `demarrer.bat`.

### Option B : macOS ou Linux

```bash
# macOS : brew install php      Ubuntu / Debian : sudo apt install php-cli php-sqlite3 php-mbstring
./demarrer.sh
```

Le navigateur s’ouvre sur `http://localhost:8000` et l’assistant d’installation démarre.

### Option C : WampServer, XAMPP ou Laragon (Apache)

1. Copiez le dossier du projet dans le dossier web (`C:\wamp64\www\caisse-facturation`,
   `C:\xampp\htdocs\caisse-facturation`…).
2. Ouvrez `http://localhost/caisse-facturation` : l’assistant d’installation démarre.

Le fichier `.htaccess` à la racine renvoie automatiquement toutes les adresses vers le dossier `public/` :
le code, la base de données et la configuration restent inaccessibles depuis le navigateur.
Le module Apache `mod_rewrite` doit être actif (c’est le cas par défaut avec WampServer et XAMPP).

> **Hébergement en ligne** : faites pointer la racine du site (DocumentRoot) vers le dossier `public/`.

### Option D : en ligne de commande

```bash
php bin/install.php                       # questions posées une à une
php bin/install.php --company="Salon Élégance" --name="Marie Dupont" \
                    --username=gerant --password=MotDePasse2026 --demo=salon
php -S localhost:8000 -t public           # démarre le serveur
```

---

## 4. Premiers pas

1. **Paramètres** (menu Gestion) : complétez l’adresse, le numéro de TVA, l’IBAN et ajoutez votre logo.
   Ces informations apparaissent sur les tickets et les factures.
2. **Catégories** : créez vos familles de produits (« Coupes », « Soins », « Accessoires »…) et
   choisissez une couleur et une icône pour chacune.
3. **Produits** : ajoutez vos articles et prestations avec leur prix TTC et leur taux de TVA.
   Laissez le stock vide pour une prestation.
4. **Utilisateurs** : créez un compte caissier pour chaque membre de l’équipe.
5. **Ouvrir la caisse** : touchez les produits, choisissez le moyen de paiement, encaissez.
6. En fin de journée : **Clôture de caisse**, puis imprimez le rapport.

**Données de démonstration** : si vous les avez choisies à l’installation, un compte caissier
est aussi créé (identifiant `caissier`, mot de passe `Caissier2026!`).

**Imprimer un ticket ou une facture** : bouton « Imprimer », puis choisissez l’imprimante
de tickets (80 mm) ou « Enregistrer au format PDF ».

---

## 5. Utiliser MySQL au lieu de SQLite

SQLite convient parfaitement à un commerce avec un ou deux postes. Pour MySQL ou MariaDB :

1. Créez une base vide `caisse` en `utf8mb4` (par exemple dans phpMyAdmin).
2. Copiez `.env.example` sous le nom `.env` et activez le bloc MySQL :

   ```ini
   DB_DRIVER=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=caisse
   DB_USER=root
   DB_PASSWORD=
   ```

3. Ouvrez l’application : l’assistant crée les tables automatiquement.

---

## 6. Sauvegarde des données

| Base | Ce qu’il faut sauvegarder |
|---|---|
| SQLite | Le dossier `storage/database/` (fichier `caisse.sqlite`) et `storage/uploads/` (logo). |
| MySQL | Un export de la base `caisse` (phpMyAdmin → Exporter, ou `mysqldump caisse > sauvegarde.sql`). |

Pensez à faire une copie régulière sur une clé USB ou un espace de stockage en ligne.

---

## 7. Sécurité

- **Prix infalsifiables** : le navigateur n’envoie que des identifiants et des quantités ; les prix sont toujours relus en base.
- **Données comptables protégées par la base elle-même** : des déclencheurs SQL empêchent de supprimer ou de modifier
  une vente, une ligne de ticket, une facture ou le journal d’audit, même en accédant directement à la base.
- **Numérotation continue** des tickets et des factures, sans trou, même avec plusieurs caisses simultanées.
- Requêtes préparées (injection SQL), échappement systématique (XSS), jeton CSRF sur chaque formulaire,
  politique de sécurité du contenu (CSP) stricte, cookie de session `HttpOnly` et `SameSite`.
- Mots de passe hachés, blocage après 5 tentatives de connexion, déconnexion après 30 minutes d’inactivité.
- Logo envoyé vérifié (vraie image PNG, JPEG ou WebP) et stocké hors du dossier public.
- Rôles : seul le gérant peut modifier les prix, annuler une vente ou consulter les rapports.

> **Avertissement légal.** Certains pays imposent une caisse certifiée pour certains secteurs (par exemple
> l’horeca en Belgique), ce que ce logiciel n’est pas. Vérifiez les règles de votre pays. Caisse LM s’adresse au commerce
> de détail et aux services (boutiques, salons de coiffure, instituts…). Faites valider vos mentions de facture
> par votre comptable.

---

## 8. Pour les développeurs

### Architecture

Le projet suit une **architecture en couches (clean architecture)**, sans framework ni dépendance externe :

```
src/
├── Domain/          Règles métier pures : Sale, Product, Customer, Money, VatRate…
│                    (aucune dépendance vers la base de données ou le web)
├── Application/     Cas d'usage : CheckoutSale, VoidSale, CreateInvoiceFromSale, PeriodReport…
├── Infrastructure/  Détails techniques : PDO (SQLite / MySQL), sessions, sécurité, HTTP,
│                    installation, données de démonstration
└── Presentation/    Contrôleurs, routes et rendu des gabarits
templates/           Gabarits HTML (Bootstrap 5)
public/              Seul dossier exposé au navigateur : index.php, CSS, JS, images
database/migrations/ Schéma SQL (SQLite et MySQL) et déclencheurs de protection
tests/               Tests unitaires, d'intégration et d'attaque HTTP
```

Quelques choix expliqués :

- **Montants en centimes** (`Money`) : aucune erreur d’arrondi, `0,10 + 0,20` vaut toujours `0,30`.
- **Prix TTC** saisis comme en magasin ; le HT et la TVA sont recalculés par taux (`VatRate::split`).
- **Lignes de ticket figées** : le nom et le prix du produit sont recopiés au moment de la vente.
- **Graphiques en SVG générés côté serveur** : aucune bibliothèque JavaScript, compatibles avec la CSP stricte.
- **Bootstrap et Bootstrap Icons en local** (`public/assets/vendor/`) : l’application fonctionne sans Internet.

### Tests

```bash
php tests/run.php              # les 65 tests
php tests/run.php Unit         # uniquement les tests unitaires
```

Les tests de sécurité démarrent le vrai site sur une base temporaire et tentent les attaques
classiques : injection SQL, XSS, CSRF, falsification de prix, élévation de droits, faux logo, etc.
Ils fonctionnent sous Windows, macOS et Linux (l’extension `curl` est nécessaire).

### Configuration

Toute la configuration passe par le fichier facultatif `.env` (voir `.env.example`).
Sans lui, l’application démarre en mode production avec SQLite.

---

## 9. Problèmes fréquents

| Problème | Solution |
|---|---|
| `demarrer.bat` indique « PHP est introuvable » | Installez XAMPP, ou placez PHP pour Windows dans un dossier `php` à côté de `demarrer.bat`. |
| « Les extensions pdo_sqlite et mbstring doivent être activées » | Dans le dossier de PHP, copiez `php.ini-production` en `php.ini` et retirez le `;` devant `extension_dir = "ext"`, `extension=pdo_sqlite` et `extension=mbstring`. |
| Page blanche ou erreur 500 sous Apache | Vérifiez que `mod_rewrite` est activé et consultez `storage/logs/php-errors.log`. |
| L’assistant indique que `storage/` n’est pas accessible en écriture | Donnez les droits d’écriture au dossier `storage/` (sous Linux : `chmod -R 775 storage`). |
| « Le formulaire a expiré » | La session a expiré : rechargez la page et recommencez. |
| Le port 8000 est déjà utilisé | Modifiez la ligne `set "PORT=8000"` dans `demarrer.bat` (ou `PORT=8080 ./demarrer.sh`). |

---

## 10. Licence et crédits

**Caisse LM** est conçu et développé par **[LM-Code](https://lm-code.be)**.

Distribué sous licence [MIT](LICENSE) : vous pouvez l’utiliser, le modifier et le redistribuer,
à condition de conserver la mention de copyright de LM-Code.

Composants tiers inclus :
- [Bootstrap 5.3](https://getbootstrap.com) : © The Bootstrap Authors, licence MIT
- [Bootstrap Icons 1.11](https://icons.getbootstrap.com) : © The Bootstrap Authors, licence MIT

<p align="center">
  <a href="https://lm-code.be"><img src="public/assets/img/lm-code-logo.jpg" alt="LM-Code" width="48"></a><br>
  <sub>© 2026 LM-Code · <a href="https://lm-code.be">lm-code.be</a></sub>
</p>
