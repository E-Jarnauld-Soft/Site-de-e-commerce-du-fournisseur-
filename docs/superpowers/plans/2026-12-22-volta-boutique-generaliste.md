# Volta, boutique généraliste : plan de construction

> **Pour les agents :** sous-compétence REQUISE : superpowers:subagent-driven-development (recommandé) ou superpowers:executing-plans, tâche par tâche. Les étapes se cochent (`- [ ]`).

**But :** transformer Volta (28 appareils électroniques, catégories à plat) en boutique généraliste avec un seul vendeur. Le site doit reproduire les 8 écrans validés le 22/12/2026.

**Architecture :** on garde le socle actuel, sans framework :
- PHP 8.2 et mysqli avec requêtes préparées ;
- des pages PHP minces qui appellent une API JSON (`api/*.php`) ;
- la logique métier dans `includes/*.php` ;
- du JavaScript sans bibliothèque (`window.Volta`).

Chaque lot ajoute ses tables par une migration SQL numérotée, rejouable sans dégât, et ses fonctions avec leurs tests. Le travail est découpé en **6 lots livrables un par un**. Le lot 1 est détaillé à l'étape près. Les lots 2 à 6 donnent les décisions (tables, fonctions, règles, tests clés) et seront détaillés de la même façon au début de chaque lot.

**Technique :** PHP 8.2 et MariaDB (XAMPP), mysqli, JavaScript natif, CSS maison (`assets/css/theme.css`). Les tests sont des scripts PHP en ligne de commande (`tests/outils.php` : `verifier()`, `bilan()`).

**Spécification :**
- **Maquettes validées :** la planche « Volta — la nouvelle boutique » (https://claude.ai/artifact/KMADMndLTMJC6Rmnis4Aeo) et le PDF `Volta-nouvelle-boutique.pdf`.
- **Source des maquettes :** `outils/maquettes/gen_marche.py`. On y trouve les textes, les prix d'exemple et les couleurs exactes.
- **Règles métier :** section ci-dessous.

## Règles métier (affichées dans les maquettes validées)

| Règle | Valeur |
|---|---|
| Livraison offerte | dès **50 000 FCFA** d'achat (sous-total après remises) |
| Frais de livraison | selon la zone, ville + quartier. Exemple : Douala / Bonamoussadi, 1 000 FCFA, livrée le lendemain |
| Point relais | gratuit |
| Paiement en 3 fois | sans frais, dès **50 000 FCFA** ; montant d'une échéance = total ÷ 3 arrondi au franc supérieur (98 000 → 32 667) |
| Prépaiement | **20 %** du total, par Mobile Money, quand le total dépasse **150 000 FCFA** ; le reste se paie à la livraison |
| Retours | sous **10 jours** |
| Quantité par article | 1 à 10 (règle actuelle `PANIER_QTE_MAX`) |
| Produits par page | 40, 80 ou 100 |
| Remise affichée | `-N %` avec N = arrondi de (1 − prix ÷ ancien prix) × 100 |
| Couleurs | nuit `#0A1F44`, bleu `#2563EB`, orange `#F97316`, fond `#F1F5F9` ; texte des boutons orange en `#0A1F44` |
| Police | Plus Jakarta Sans |

## Contraintes générales

- PHP 8.2 de XAMPP (`/c/xampp/php/php.exe`), base `amaclone`, client `mysql --default-character-set=utf8mb4`.
- Toute valeur venant du navigateur passe par une requête préparée. Le **prix vient toujours de la table `products`**, jamais de la requête.
- Toute action qui modifie quelque chose passe en POST, avec le jeton CSRF dans l'en-tête `X-CSRF` (`exiger_post_csrf()`).
- Les migrations sont numérotées (`migrations/004_…sql`, `005_…`) et rejouables : `IF NOT EXISTS`, `INSERT IGNORE`, gardes sur les colonnes.
- Tests d'abord. Chaque test crée ses propres données et les efface à la fin, comme le fait déjà la section « Meilleures ventes » de `tests/catalogue_test.php`.
- Textes de l'interface en français, prix au format `prix_fcfa()` (« 98 000 FCFA »).
- Commits en français, terminés par la ligne Co-Authored-By. Ne jamais commiter `styles.css` ni `assets/slick/`.
- Accessibilité :
  - zones cliquables d'au moins 44 px ;
  - de vrais `<button>` et `<a href>` ;
  - `aria-label` sur les boutons qui n'ont qu'une icône ;
  - contraste d'au moins 4,5:1 ;
  - animations coupées si `prefers-reduced-motion`.

## Préalable (décision de Christian)

- [ ] **Commiter la refonte « thème 3 » en cours avant de commencer.** Elle comprend la migration 003, les meilleures ventes, les favoris et la recherche par synonymes. Le lot 6 remplacera son apparence, mais sa logique est réutilisée. Il faut le « va y » de Christian.

## Points d'attention (rien ne les teste encore)

1. **Filtre sur une catégorie parente :** « Téléphones & tablettes » doit montrer les produits de toutes ses sous-catégories, pas une liste vide. Test : tâche 1.3.
2. **Combinaison de filtres :** deux marques cochées s'additionnent (OU), une marque et une mémoire se restreignent (ET). Les compteurs à côté de chaque case tiennent compte des autres filtres, mais pas de leur propre groupe. Test : tâche 1.3.
3. **Adresse trafiquée :** `?page=999`, `?par_page=7`, `?tri=xyz` ou `?prix_min=abc` ne cassent rien et retombent sur des valeurs sûres. Test : tâche 1.3.
4. **Prix ou frais envoyés par le navigateur :** le total, les frais et le prépaiement sont recalculés côté serveur, quoi que dise la requête. Test : lot 4.
5. **Quartier inconnu ou zone non desservie :** la commande est refusée avec un message clair, jamais acceptée à 0 FCFA de livraison. Test : lot 4.

---

## Vue d'ensemble des lots

| Lot | Écrans de la planche | Ce qu'il livre |
|---|---|---|
| **1. Catalogue généraliste** | 4 · Catégorie avec filtres | Rayons et sous-rayons, caractéristiques, ancien prix, stock, filtres combinés, tri, pagination, page `categorie.php` |
| **2. Fiche produit** | 5 · Fiche produit | Galerie de photos, caractéristiques, paiement en 3 fois affiché, « Commander sur WhatsApp », produits liés |
| **3. Panier** | 6 · Panier et volet | Volet « Ajouté au panier », jauge de livraison offerte, code promo, « Mettre de côté » |
| **4. Commande** | 7 · Commande | Zones de livraison (ville + quartier), point relais, modes de paiement, prépaiement, commande avec en-tête |
| **5. Suivi** | 8 · Suivi de commande | Statuts et historique, page de suivi, mini-administration des statuts |
| **6. Accueil et téléphone** | 1, 2, 3 | Nouvel en-tête, carrousel, ronds de catégories, Super deals, rangées par rayon, marques, menu catalogue et barre du bas sur téléphone |

**Hors maquettes, à décider avant le lot 5 :**
- **Administration :** produits, stock, commandes, zones, codes promo. Sans elle, tout se gère en SQL. Elle sera maquettée d'abord.
- **Paiement en ligne réel :** Mobile Money ou carte via un prestataire (CinetPay, Notch Pay…). D'ici là, le mode choisi est seulement enregistré, et le paiement se fait à la livraison ou par le service client.
- **Vrai catalogue :** les produits et les photos viennent du client. Le lot 1 installe un catalogue de démonstration.

---

## Lot 1 : catalogue généraliste

**Fichiers :**
- Créer : `migrations/004_catalogue_generaliste.sql`, `categorie.php`, `assets/js/categorie.js`
- Modifier : `includes/catalogue.php`, `api/catalogue.php`, `includes/gabarit.php` (lien des rayons vers `categorie.php`), `assets/css/theme.css` (styles de la page catégorie)
- Tester : `tests/catalogue_test.php`
- Images : copier dans `assets/prod_images/illustrations/` les 12 illustrations de `outils/maquettes/illus_general.py`, avec la commande `python outils/maquettes/illus_general.py assets/prod_images/illustrations`.

### Tâche 1.1 : migration 004, schéma et catalogue de démonstration

**Interfaces :**
- Produit (schéma) :
  - `categories` gagne `parent_id INT NULL` (NULL = rayon), `slug VARCHAR(80) NOT NULL UNIQUE`, `icone VARCHAR(120) NOT NULL DEFAULT ''` (chemin sous `assets/prod_images/`) et `ordre INT NOT NULL DEFAULT 0`.
  - `products` gagne `product_old_price INT NULL`, `product_stock INT NOT NULL DEFAULT 0`, `product_created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP`, `product_deal_fin DATETIME NULL` (fin d'un Super deal). `product_title` passe en `VARCHAR(160)`.
  - Nouvelle table `product_attributes(product_id INT NOT NULL, nom VARCHAR(40) NOT NULL, valeur VARCHAR(80) NOT NULL, PRIMARY KEY (product_id, nom, valeur), KEY (nom, valeur))`.

- [ ] **Étape 1 : écrire le test qui échoue**, section « Schéma » de `tests/catalogue_test.php` :
  - `SHOW COLUMNS FROM categories LIKE 'parent_id'` renvoie 1 ligne ; idem pour `slug`, `icone`, `ordre` ;
  - `SHOW COLUMNS FROM products` contient `product_old_price`, `product_stock`, `product_created_at`, `product_deal_fin` ;
  - `SHOW TABLES LIKE 'product_attributes'` renvoie 1 ligne ;
  - les 8 rayons existent avec `parent_id IS NULL`, dans l'ordre : `telephones-tablettes`, `electronique`, `electromenager`, `informatique`, `maison-bureau`, `beaute-sante`, `mode`, `jeux-jouets` ;
  - chacun des 28 produits actuels est rangé dans une catégorie qui a un parent (aucun produit dans un rayon directement) ;
  - les catégories 1 à 8 gardent leur `cat_id`, pour ne pas casser les commandes et les paniers.
- [ ] **Étape 2 : lancer le test et vérifier qu'il échoue.** Commande `php tests/catalogue_test.php`. Résultat attendu : des lignes « ECHEC » dans la section Schéma.
- [ ] **Étape 3 : écrire `migrations/004_catalogue_generaliste.sql`.**
  - **Colonnes :** `ALTER TABLE … ADD COLUMN IF NOT EXISTS` (MariaDB).
  - **Rayons :** `INSERT IGNORE` des 8 rayons, avec des `cat_id` à partir de 100 pour ne pas toucher aux ids 1 à 8.
  - **Sous-rayons :** les 8 catégories actuelles deviennent des sous-rayons, chacune rattachée par `UPDATE` :
    - Smartphones, Tablettes, Montres connectées → Téléphones & tablettes ;
    - Audio, TV & Image → Électronique ;
    - Ordinateurs, Accessoires → Informatique ;
    - Gaming → Jeux & jouets.
  - **Slugs :** donnés à chacune des catégories actuelles.
  - **Nouveaux sous-rayons :** Réfrigérateurs, Cuisson, Lavage, Petit électroménager, Ventilation (Électroménager) ; Salon, Bureau (Maison & bureau) ; Parfums, Soins du corps (Beauté & santé) ; Chaussures, Sacs (Mode).
  - **Produits de démonstration :** 12 produits, un par illustration, avec les noms, prix et anciens prix de `gen_marche.py` (dictionnaire `P`). Par exemple, le réfrigérateur combiné 245 L à 285 000, au lieu de 329 000.
  - **Stock :** `product_stock` vaut 10 pour tous les produits, sauf un qui reste à 0 pour tester « En stock ».
  - **Caractéristiques :** des `product_attributes` pour les smartphones (`Mémoire` : 64 Go, 128 Go ou 256 Go ; `SIM` : Double SIM).
  - **Encodage :** commencer le fichier par `SET NAMES utf8mb4;`.
- [ ] **Étape 4 : appliquer la migration, deux fois de suite**, pour vérifier qu'elle ne casse rien en la rejouant. Commande : `mysql -u root --default-character-set=utf8mb4 amaclone < migrations/004_catalogue_generaliste.sql`. Puis `php tests/catalogue_test.php`. Résultat attendu : section Schéma à OK, les autres sections toujours à OK.
- [ ] **Étape 5 : commit.** `git add migrations/004_catalogue_generaliste.sql tests/catalogue_test.php assets/prod_images/illustrations/`, message « Catalogue : rayons et sous-rayons, ancien prix, stock, caractéristiques (migration 004) ».

### Tâche 1.2 : arbre des rayons

**Interfaces :**
- Produit :
  - `catalogue_rayons($conn): array` renvoie `[['id'=>int,'nom'=>string,'slug'=>string,'icone'=>string,'enfants'=>[['id'=>int,'nom'=>string,'slug'=>string,'nb'=>int]]]]`, triés par `ordre` puis `nom`. `nb` est le nombre de produits du sous-rayon.
  - `catalogue_categorie_par_slug($conn, string $slug): ?array` renvoie `['id'=>int,'nom'=>string,'slug'=>string,'parent'=>?['id'=>int,'nom'=>string,'slug'=>string],'ids'=>int[]]`. `ids` contient la catégorie et tous ses enfants : c'est ce que le filtre utilise.

- [ ] **Étape 1 : écrire le test qui échoue**, section « Rayons » :
  - `count(catalogue_rayons($conn)) === 8` et `[0]['slug'] === 'telephones-tablettes'` ;
  - le rayon `telephones-tablettes` a un enfant `smartphones` avec `nb >= 1` ;
  - `catalogue_categorie_par_slug($conn, 'telephones-tablettes')['ids']` contient l'id de `smartphones` ;
  - `catalogue_categorie_par_slug($conn, 'smartphones')['parent']['slug'] === 'telephones-tablettes'` ;
  - `catalogue_categorie_par_slug($conn, "x' OR 1=1 -- ") === null`.
- [ ] **Étape 2 :** lancer le test, qui doit échouer avec « Call to undefined function catalogue_rayons ».
- [ ] **Étape 3 :** coder les deux fonctions dans `includes/catalogue.php`. Une seule requête suffit pour charger toutes les catégories avec leur compte de produits ; l'arbre se construit ensuite en PHP, sur deux niveaux seulement.
- [ ] **Étape 4 :** lancer `php tests/catalogue_test.php`. Résultat attendu : OK partout.
- [ ] **Étape 5 :** commit « Catalogue : arbre des rayons et recherche de catégorie par adresse ».

### Tâche 1.3 : liste filtrée avec compteurs

**Interfaces :**
- Consomme : `catalogue_categorie_par_slug()['ids']`.
- Produit :
  - `catalogue_filtrer($conn, array $f): array`. Clés de `$f`, toutes facultatives :
    - `ids` (int[]) ;
    - `q` (string, 80 caractères au plus) ;
    - `marques` (int[]) ;
    - `etats` (sous-ensemble de `neuf`, `reconditionne`, `occasion`) ;
    - `attributs` (`['Mémoire' => ['128 Go']]`) ;
    - `prix_min`, `prix_max` (int) ;
    - `dispo` (bool : stock > 0) ;
    - `tri` (`ventes` par défaut, `prix_asc`, `prix_desc`, `recent`, `nom`) ;
    - `page` (≥ 1) ;
    - `par_page` (40, 80 ou 100, sinon 40).
  - Renvoie `['items'=>array,'total'=>int,'page'=>int,'pages'=>int,'par_page'=>int,'facettes'=>['marques'=>[['id','nom','nb']],'etats'=>[['valeur','nb']],'attributs'=>['Mémoire'=>[['valeur','nb']]],'prix'=>['min'=>int,'max'=>int]]]`.
  - `catalogue_formater()` ajoute `ancien_prix` (?int), `ancien_prix_texte` (?string), `remise_pct` (?int) et `en_stock` (bool). Les clés existantes ne changent pas.

- [ ] **Étape 1 : écrire le test qui échoue**, section « Filtres ».
  - **Données :** le test crée une sous-catégorie `test-filtres` sous le rayon `mode`, avec 4 produits :
    - A : marque Samsung, 100 000, ancien prix 125 000, `Mémoire` = 128 Go, stock 5 ;
    - B : Samsung, 50 000, 64 Go, stock 0 ;
    - C : Tecno, 80 000, 128 Go, stock 3 ;
    - D : Tecno, 30 000, sans mémoire, état `occasion`, stock 2.
  - **Vérifications :**
    - `total === 4` avec `ids` = celui de `test-filtres` ;
    - avec `ids` = ceux du rayon `mode`, la liste contient A, B, C et D (filtre sur un parent) ;
    - `marques` = [Samsung, Tecno] → 4 ; `marques` = [Samsung] et `attributs` = Mémoire 128 Go → 1 (A) ;
    - facettes avec `marques` = [Samsung] : `facettes['marques']` donne toujours Tecno = 2 (son propre groupe est ignoré) ; `facettes['attributs']['Mémoire']` donne 128 Go = 1 et 64 Go = 1 ;
    - `prix_min` = 40 000 et `prix_max` = 90 000 → B et C ;
    - `dispo` = true → 3 produits, B exclu ;
    - `tri` = `prix_asc` → D, B, C, A ;
    - A a `remise_pct === 20` et `ancien_prix_texte === '125 000 FCFA'` ;
    - `page` = 999 → `page === pages` ; `par_page` = 7 → 40 ; `tri` = `xyz` → aucune erreur ; `prix_min` = `'abc'` → ignoré.
  - **Nettoyage :** à la fin, le test efface ses 4 produits, leurs caractéristiques et la catégorie.
- [ ] **Étape 2 :** lancer le test, qui doit échouer : la fonction n'existe pas.
- [ ] **Étape 3 :** coder `catalogue_filtrer` dans `includes/catalogue.php`.
  - Une fonction interne `catalogue_where(array $f, ?string $sauf_groupe): array{0:string,1:string,2:array}` renvoie le `WHERE` préparé, les types et les paramètres. Elle sert à la liste (`sauf_groupe` = null) et à chaque compteur (`sauf_groupe` = `'marques'`, `'etats'` ou le nom d'un attribut).
  - Chaque attribut coché devient une condition `EXISTS (SELECT 1 FROM product_attributes …)`.
  - Le tri `ventes` reprend la jointure de `catalogue_meilleures_ventes`.
  - Les fonctions existantes ne changent pas : `catalogue_produits` reste utilisée par l'accueil actuel.
- [ ] **Étape 4 :** lancer les trois suites de tests (`catalogue`, `auth`, `panier`). Résultat attendu : OK partout.
- [ ] **Étape 5 :** commit « Catalogue : filtres combinés, compteurs, tri et pagination ».

### Tâche 1.4 : API et page catégorie

**Interfaces :**
- Consomme : `catalogue_rayons`, `catalogue_categorie_par_slug`, `catalogue_filtrer`.
- Produit :
  - `GET api/catalogue.php?action=rayons` → `catalogue_rayons()` ;
  - `GET api/catalogue.php?action=liste&c=<slug>&q=&marque[]=&etat[]=&attr[Mémoire][]=&prix_min=&prix_max=&dispo=1&tri=&page=&par_page=` → `catalogue_filtrer()` plus `categorie` (le résultat de `catalogue_categorie_par_slug`, ou null) ;
  - un `c` inconnu renvoie 404 avec `{"erreur":"Catégorie introuvable"}`.
  - La page `categorie.php?c=<slug>` affiche :
    - le fil d'Ariane, le titre et « N produits » ;
    - à gauche, les filtres : curseur de prix, marques, caractéristiques, état, disponibilité, chacun avec son compteur ;
    - les étiquettes des filtres actifs, avec « Tout effacer » ;
    - le tri, l'affichage 40/80/100, une grille de 4 cartes par ligne et la pagination.
  - Les cartes sont celles de la maquette : remise, cœur des favoris, note masquée tant qu'il n'y a pas d'avis (lot 2), prix, ancien prix barré, bouton « Ajouter au panier ».
  - L'état des filtres vit dans l'adresse (`history.replaceState`) : on peut partager une recherche filtrée.

- [ ] **Étape 1 : écrire le test de l'API.** Fichier `tests/parcours_catalogue.sh`, lancé avec `bash tests/parcours_catalogue.sh` pendant que `php -S localhost:8000` tourne. Avec `curl -s`, il vérifie que :
  - `action=rayons` renvoie 8 éléments (vérification avec `php -r`) ;
  - `action=liste&c=smartphones` renvoie 200 et `total >= 1` ;
  - `action=liste&c=inconnu` renvoie 404 ;
  - `categorie.php?c=smartphones` renvoie 200 et contient « Smartphones ».
- [ ] **Étape 2 :** lancer le test, qui doit échouer (action inconnue, page absente).
- [ ] **Étape 3 :** ajouter les deux actions dans `api/catalogue.php`.
  - **Lecture des paramètres :** `(array)` pour les tableaux, `(int)` pour les nombres, `mb_substr(…, 0, 80)` pour `q`.
  - **Page :** `categorie.php`, qui utilise `page_debut()` et `page_fin(['assets/js/categorie.js'])` comme `index.php`.
  - **Script et styles :** `assets/js/categorie.js`, qui réutilise `Volta.ajouterAuPanier`, `Volta.echapper` et les favoris de `accueil.js` (à déplacer dans `commun.js`). Les styles reprennent la maquette (`gen_marche.py`, fonction `categorie()`).
  - **Écrans étroits :** sous 1024 px, 3 colonnes ; sous 760 px, 2 colonnes, et les filtres passent dans un volet ouvert par un bouton « Filtrer ».
  - **Liens :** dans `includes/gabarit.php`, les rayons de l'en-tête pointent vers `categorie.php?c=<slug>`.
- [ ] **Étape 4 :** lancer `bash tests/parcours_catalogue.sh`, puis les trois suites PHP. Contrôle dans Chrome, sur ordinateur et en largeur téléphone (390 px) :
  - cocher Samsung, puis 128 Go : les compteurs se mettent à jour ;
  - « Tout effacer » vide les filtres ;
  - aucune erreur dans la console.
- [ ] **Étape 5 :** commit « Catalogue : page catégorie avec filtres (écran 4 de la maquette) ».

---

## Lots 2 à 6 : décisions arrêtées

Chacun sera découpé en tâches de la même forme (test, échec, code, succès, commit) au début du lot.

### Lot 2 : fiche produit
- **Migration 005 :**
  - `product_images(id, product_id, chemin VARCHAR(200), ordre INT)` ;
  - `avis(id, product_id, user_id, note TINYINT CHECK (note BETWEEN 1 AND 5), texte TEXT, cree_le DATETIME)`, avec un seul avis par client et par produit (`UNIQUE(product_id, user_id)`).
- **Fonctions :**
  - `catalogue_fiche($conn, int $id): ?array` = `catalogue_produit` + `images[]`, `attributs` (`[['nom','valeur']]`), `note_moyenne` (?float, 1 décimale), `nb_avis`, `echeance_3x` (?int, null sous 50 000) ;
  - `catalogue_lies($conn, int $id, int $n = 5): array` : même sous-rayon d'abord, puis même rayon, sans le produit lui-même.
- **WhatsApp :** le lien « Commander sur WhatsApp » vaut `https://wa.me/<numéro>?text=<message encodé>`. Le message reprend le nom du produit, son prix et l'adresse de la fiche. Le numéro est une constante `VOLTA_WHATSAPP` dans un nouveau `includes/config.php`, à remplir par Christian.
- **Tests clés :**
  - `echeance_3x` de 98 000 = 32 667, de 49 999 = null ;
  - un produit sans avis a `note_moyenne` = null ;
  - `catalogue_lies` ne renvoie jamais le produit lui-même.
- **Page :** `produit.php?id=`.

#### Découpage (22/12/2026)

**Tâche 2.1 : migration 005, `catalogue_fiche`, `catalogue_lies`, quantité au panier**
- Tests « Fiche produit » dans `tests/catalogue_test.php` :
  - `echeance_3x` : 98 000 → 32 667, 49 999 → null, 50 000 → 16 667 ;
  - un produit sans avis → `note_moyenne` null, `nb_avis` 0 ; avec deux avis de test (5 et 4) → 4,5 et 2 ;
  - `images[]` commence toujours par l'image principale, puis les images de `product_images` dans l'ordre ;
  - `attributs` reprend `product_attributes` ;
  - `catalogue_lies(4)` : jamais le produit 4, 5 au plus, les smartphones d'abord ;
  - produit inexistant → null.
- Tests dans `tests/panier_test.php` : `panier_ajouter($conn, $uid, $pid, 3)` met 3 pièces ; 8 + 5 plafonne à 10 ; un produit épuisé (stock 0) est refusé.
- Migration `005_fiche_produit.sql` : `product_images`, `avis` (UNIQUE(product_id, user_id), note 1 à 5).
- Commit « Fiche produit : images, avis, produits liés, quantité au panier (migration 005) ».

**Tâche 2.2 : API, page `produit.php`, WhatsApp**
- `GET api/catalogue.php?action=fiche&id=` → `catalogue_fiche` + `lies` + `whatsapp` (lien ou null) ; id inconnu → 404.
- `POST api/panier.php?action=ajouter {id, quantite}`.
- `includes/config.php` : `VOLTA_WHATSAPP` (vide tant que Christian ne l'a pas donné : le bouton est alors masqué) et `volta_lien_whatsapp(array $produit, string $adresse): ?string`.
- Page : fil d'Ariane, vignettes + grande image, titre, note (masquée sans avis), prix, ancien prix, « 3 × … », caractéristiques, encart quantité/panier/WhatsApp/garanties, onglets Description / Caractéristiques / Avis / Livraison, « Souvent achetés ensemble ». Les cartes de tout le site mènent à la fiche.
- Tests HTTP dans `tests/parcours_catalogue.sh` : fiche 200 avec le titre, 404 pour un id inconnu, action `fiche` renvoie `lies` sans le produit.
- Commit « Fiche produit : page produit.php (écran 5 de la maquette) ».

### Lot 3 : panier
- **Migration 006 :** `codes_promo(code VARCHAR(30) PRIMARY KEY, type ENUM('pourcent','montant'), valeur INT, minimum INT DEFAULT 0, debut DATETIME, fin DATETIME, actif TINYINT)`.
- **Règle :** le code promo est gardé en session, jamais dans le navigateur. Le serveur le revalide à chaque calcul.
- **Fonction :** `panier_contenu()` gagne :
  - `economies` (somme de (ancien prix − prix) × quantité) ;
  - `remise_code` (int) et `code` (?string) ;
  - `livraison_offerte` (bool : sous-total après remise ≥ 50 000) ;
  - `reste_pour_livraison_offerte` (int ≥ 0).
- **Fonction :** `panier_appliquer_code($conn, $uid, string $code): array{ok:bool, message:string}`, avec les messages :
  - « Code inconnu » ;
  - « Ce code a expiré » ;
  - « Ce code demande un panier d'au moins N FCFA ».
- **Interface :** volet latéral à l'ajout, avec 2 suggestions venant de `catalogue_lies`. « Mettre de côté » déplace l'article vers les favoris.
- **Tests clés :**
  - un panier à 49 999 a `reste_pour_livraison_offerte` = 1 ;
  - un code de 10 % sur 93 500 donne une remise de 9 350 ;
  - un code expiré est refusé ;
  - un code recalculé ne descend jamais sous 0.

#### Découpage (22/12/2026)

**Tâche 3.1 : migration 006, calculs du panier, codes promo**
- `panier_contenu($conn, $uid, ?string $code = null)` : la page et l'API passent le code gardé en session (`$_SESSION['code_promo']`), la fonction le revalide. Champs ajoutés : `sous_total`, `economies`, `remise_code`, `code`, `total` (= sous-total − remise, ≥ 0), `livraison_offerte`, `reste_pour_livraison_offerte`, et `en_stock` + `ancien_prix` par ligne.
- `panier_appliquer_code($conn, $uid, string $code): array{ok, message, code}` : majuscules, espaces retirés ; inconnu, inactif ou pas encore commencé → « Code inconnu ».
- Codes de démonstration : `BIENVENUE10` (10 %), `VOLTA5000` (5 000 FCFA dès 50 000), `NOEL2025` (expiré).
- Commit « Panier : codes promo, économies, livraison offerte (migration 006) ».

**Tâche 3.2 : page panier et volet « Ajouté au panier »**
- API : `action=code {code}`, `action=retirer_code`, `ajouter` renvoie aussi `ajoute` (la ligne) et `suggestions` (2 produits de `catalogue_lies` en stock).
- Page `panier.php` à la maquette : bandeau de livraison offerte avec jauge, lignes (lien fiche, « Mettre de côté » → favoris, « Retirer »), code promo, récapitulatif.
- Volet latéral à l'ajout, sur toutes les pages (`commun.js`).
- Tests HTTP `tests/parcours_panier.sh` : inscription d'un client de test, ajout avec quantité, code, volet ; nettoyage à la fin.
- Commit « Panier : page à la maquette et volet d'ajout (écran 6) ».

### Lot 4 : commande
- **Migration 007 :**
  - `zones_livraison(id, ville VARCHAR(60), quartier VARCHAR(80), frais INT, delai_jours TINYINT, active TINYINT, UNIQUE(ville, quartier))` ;
  - `points_relais(id, ville, nom, adresse, horaires)` ;
  - `commandes(id, reference VARCHAR(20) UNIQUE, uid, statut, nom, telephone, zone_id NULL, relais_id NULL, repere VARCHAR(160), mode_livraison ENUM('domicile','relais'), mode_paiement ENUM('livraison','mobile_money','trois_fois','carte'), sous_total, remise, frais_livraison, total, prepaiement, cree_le)` ;
  - `commande_lignes(commande_id, product_id, titre, prix_unitaire, quantite)`.
  - Les anciennes lignes `customer_order` sont reprises dans ces tables, une commande par `tr_id`.
- **Fonction :** `commande_calculer($conn, $uid, array $choix): array`. Elle renvoie `sous_total`, `remise`, `frais_livraison`, `total`, `prepaiement` (20 % arrondi au franc supérieur si total > 150 000, sinon 0) et `echeance_3x`. Elle ne lit **aucun montant** dans `$choix`.
- **Fonction :** `commande_passer($conn, $uid, array $choix): array{reference, total, prepaiement}`. Elle fait tout dans une transaction : création de la commande, baisse du stock, vidage du panier. Elle refuse :
  - une zone inconnue ou inactive ;
  - le paiement en 3 fois sous 50 000 ;
  - un article dont le stock est insuffisant.
- **Tests clés :**
  - Bonamoussadi + panier de 93 500 → livraison 0 (offerte) ;
  - même zone + panier de 30 000 → livraison 1 000, total 31 000 ;
  - total de 200 000 → prépaiement de 40 000 ;
  - `frais_livraison` = 0 envoyé par le client → ignoré ;
  - quartier inconnu → refus ;
  - deux commandes simultanées sur le dernier article en stock → une seule passe.
- **Pages :** `commande.php` (étapes Panier › Livraison › Paiement › Confirmation) et `confirmation.php`.

#### Découpage (22/12/2026)

**Tâche 4.1 : migration 007, `includes/commande.php`**
- Zones de démonstration : Douala (Bonamoussadi, Akwa, Bonapriso, Deïdo, Kotto, Makepe à 1 000 FCFA, 1 jour ; Bonabéri, Logbessou à 1 500 FCFA) et Yaoundé (Bastos, Biyem-Assi, Essos, Mvan, Omnisport à 1 500 FCFA, 2 jours). Points relais : Volta Akwa (Douala), Volta Bastos (Yaoundé).
- `commande_calculer($conn, $uid, array $choix)` : `$choix` = mode_livraison, zone_id, relais_id, mode_paiement, code. Renvoie les montants + `erreurs[]`. Prépaiement seulement pour le paiement à la livraison. Carte refusée (« pas encore disponible »).
- `commande_passer($conn, $uid, array $choix)` : valide nom (2 à 80 caractères) et téléphone camerounais (9 chiffres commençant par 6, préfixe +237 accepté), puis transaction : commande, lignes, stock baissé par `UPDATE … WHERE product_stock >= ?` (deux commandes sur le dernier article : une seule passe), panier vidé. Renvoie `{ok, reference, total, prepaiement}` ou `{ok:false, erreurs}`.
- `commandes_du_client` et les meilleures ventes lisent désormais `commandes`/`commande_lignes` (commandes annulées exclues) ; `panier_commander` et l'action `commander` disparaissent.
- Tests `tests/commande_test.php` (ajouté à `tests/tout.sh`).
- Commit « Commande : zones de livraison, calcul et passage de commande (migration 007) ».

**Tâche 4.2 : pages `commande.php`, `confirmation.php`, `commandes.php`**
- API `api/commande.php` : `GET ?action=calculer&…` (récapitulatif), `POST ?action=passer`.
- Étapes à la maquette : adresse (nom, téléphone, ville, quartier, repère), mode de livraison, paiement, récapitulatif recalculé à chaque choix.
- Tests HTTP `tests/parcours_commande.sh`.
- Commit « Commande : pages de commande et de confirmation (écran 7) ».

### Lot 5 : suivi
- **Migration 008 :** `commande_etapes(commande_id, statut, note VARCHAR(160), cree_le)`.
- **Statuts :** `confirmee` → `preparee` → `en_livraison` → `livree`, plus `annulee`.
- **Fonction :** `commande_changer_statut($conn, int $commande_id, string $statut, string $note = ''): bool`. Elle refuse un retour en arrière (sauf `annulee`) et un statut inconnu.
- **Page :** `suivi.php?ref=`. Seul le client propriétaire de la commande peut la voir ; sinon la page affiche une 404, sans indice.
- **Administration minimale :** `admin/commandes.php`, protégée par un compte administrateur (à définir avec Christian), pour faire avancer les statuts.
- **Tests clés :**
  - `livree` → `preparee` est refusé ;
  - la commande d'un autre client n'est pas visible ;
  - chaque changement ajoute une étape datée.

#### Découpage (22/12/2026)

**Tâche 5.1 : migration 008, `includes/suivi.php`**
- `commande_etapes(id, commande_id, statut, note, cree_le)` ; colonne `user_info.est_admin` (0 par défaut, mise à 1 à la main par Christian) ; étape initiale reprise pour les commandes existantes.
- Ordre : `en_attente_paiement` (ajouté au lot 4) → `confirmee` → `preparee` → `en_livraison` → `livree`. On peut sauter une étape en avant, jamais revenir ; `annulee` possible tant que la commande n'est pas livrée, et l'annulation remet le stock.
- `commande_changer_statut`, `commande_ajouter_etape`, `commande_etapes`, `commande_statuts_suivants`, `est_admin`, `commandes_admin($conn, $statut = '')`.
- Avis : `avis_peut_noter($conn, $uid, $pid)` (produit d'une commande livrée, pas encore noté), `avis_publier($conn, $uid, $pid, $note, $texte)`.
- Tests `tests/suivi_test.php`.

**Tâche 5.2 : pages**
- `suivi.php?ref=` (écran 8 : jalons datés, articles, livraison et paiement, aide WhatsApp ; 404 si ce n'est pas la commande du client).
- `admin-commandes.php` (à la racine : le gabarit utilise des liens relatifs) : 404 pour qui n'est pas administrateur ; liste filtrée par statut, formulaire POST + jeton CSRF pour changer le statut.
- Formulaire d'avis dans l'onglet « Avis » de `produit.php` quand `avis_peut_noter` ; `api/avis.php`.
- Tests HTTP `tests/parcours_suivi.sh`.

### Lot 6 : accueil et téléphone
- **Nouveaux éléments :**
  - en-tête de la maquette : bandeau bleu nuit, recherche avec micro (`webkitSpeechRecognition` si le navigateur l'a ; sinon le micro est caché), « Bonjour / Mon compte », barre bleue « Tout le catalogue » + rayons, ligne « Livraison offerte dès 50 000 FCFA » ;
  - accueil : carrousel (3 bannières en configuration PHP, défilement arrêté si `prefers-reduced-motion`), 12 ronds de catégories, Super deals (produits avec `product_deal_fin` à venir et compte à rebours), une rangée par rayon, marques, garanties, pied de page ;
  - téléphone : menu catalogue en volet, barre de navigation en bas, bulle WhatsApp ;
  - `assets/css/theme.css` est réécrit aux mesures de `gen_marche.py`.
- **Tests clés :**
  - les Super deals ne montrent jamais un deal expiré ;
  - à 390 px de large, la page n'a aucun défilement horizontal (contrôle dans Chrome) ;
  - toutes les pages existantes (panier, inscription, commandes) gardent un en-tête cohérent.

#### Découpage (22/12/2026)

**Tâche 6.1 : données de l'accueil (migration 009, `includes/accueil.php`)**
- Migration 009 : fin de deal de démonstration (31/01/2027) sur les produits remisés.
- `accueil_super_deals($conn, $n = 10)` : deals en cours seulement (`product_deal_fin > NOW()`), en stock, la fin la plus proche d'abord.
- `accueil_categories($conn)` : les 12 ronds de la maquette (sous-rayons dans l'ordre de `ACCUEIL_CATEGORIES`), avec l'image d'un de leurs produits.
- `accueil_rangees($conn, $n = 5)` : une rangée par rayon non vide.
- `accueil_marques($conn)` : marques qui ont des produits (sauf « Générique »).
- `VOLTA_BANNIERES` (3 bannières) dans `includes/config.php`.
- Tests `tests/accueil_test.php`.

**Tâche 6.2 : en-tête, pied de page et téléphone (toutes les pages)**
- Bandeau bleu nuit, logo « Volta CAMEROUN », recherche avec micro (caché sans `webkitSpeechRecognition`/`SpeechRecognition`), « Bonjour / Mon compte », barre bleue « Tout le catalogue » + rayons, ligne promo.
- Volet « Catalogue » (rayons dépliables → sous-rayons), ouvert par « Tout le catalogue » et, sur téléphone, par le bouton menu et la barre du bas.
- Garanties, pied de page, bulle WhatsApp (seulement si `VOLTA_WHATSAPP` est rempli), barre de navigation du bas sur téléphone.
- Tests HTTP `tests/parcours_accueil.sh` (chaque page a l'en-tête, le volet et le pied) ; contrôle à 390 px dans Chrome.

**Tâche 6.3 : page d'accueil**
- Carrousel (3 bannières, défilement arrêté sous `prefers-reduced-motion`, au survol et au focus ; flèches, points, clavier), deux tuiles, 12 ronds, Super deals avec compte à rebours, une rangée par rayon, deux bannières, marques, « Pour vous » (vues ventes / tout / nouveautés / favoris conservées).

---

## Ordre et estimation

Préalable (commit), puis **lot 1** (2 à 3 jours), **2** (2 jours), **3** (2 jours), **4** (3 à 4 jours), **5** (2 jours avec l'administration minimale), **6** (3 jours). Chaque lot se termine par les trois suites de tests au vert, un contrôle dans Chrome sur ordinateur et téléphone, et un commit. On ne pousse et on ne déploie qu'après le « va y » de Christian.
