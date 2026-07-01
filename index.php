<?php
// Données initiales
$products = [
    ["ref" => "REF001", "libele" => "lib1", "prix" => 2000, "quantite" => 12],
    ["ref" => "REF002", "libele" => "lib2", "prix" => 500, "quantite" => 2]
];
$productsArchived = [];

// Fonctions outils et validations
function showError(array $errors): void {
    foreach ($errors as $errorField) {
        foreach ($errorField as $error) {
            echo " " . $error . "\n";
        }
    }
}

function saisie(string $message): string {
    return readline($message . " : ");
}

function required(string $value, array &$errors, string $errorRequired, string $fieldName): void {
    if (empty(trim($value))) {
        $errors[$fieldName]['required'] = $errorRequired;
    }
}

function unique(array $datas, string $value, array &$errors, string $errorUnique, string $key = 'libele'): void {
    foreach ($datas as $data) {
        if (strcasecmp($data[$key], trim($value)) === 0) {
            $errors[$key]['unique'] = $errorUnique;
            break;
        }
    }
}

function positiveNumber($value, array &$errors, string $errorMsg, string $fieldName): void {
    if (!is_numeric($value) || $value <= 0) {
        $errors[$fieldName]['positive'] = $errorMsg;
    }
}

// FEAT 1 : Enregistrer un produit
function genererReference(array $products): string {
    $maxId = 0;
    foreach ($products as $product) {
        $num = (int) substr($product['ref'], 3);
        if ($num > $maxId) {
            $maxId = $num;
        }
    }
    $nextId = $maxId + 1;
    if ($nextId < 10) return "REF00" . $nextId;
    if ($nextId < 100) return "REF0" . $nextId;
    return "REF" . $nextId;
}

function saveProduct(): void {
    global $products;
    $errors = [];
    do {
        $errors = []; 
        $libelle = saisie("Entrez le libellé");
        required($libelle, $errors, "Le libellé est obligatoire", "libele");
        unique($products, $libelle, $errors, "Ce libellé existe déjà", "libele");

        $prix = saisie("Entrez le prix");
        positiveNumber($prix, $errors, "Le prix doit être positif", "prix");

        $quantite = saisie("Entrez la quantité");
        positiveNumber($quantite, $errors, "La quantité doit être positive", "quantite");

        if (count($errors) > 0) showError($errors);
    } while (count($errors) > 0);

    $products[] = [
        "ref" => genererReference($products),
        "libele" => trim($libelle),
        "prix" => (float) $prix,
        "quantite" => (int) $quantite
    ];
}

// FEAT 2 : Archiver un produit
function getProductByLibele(array $products, string $value): int {
    foreach ($products as $index => $product) {
        if (strcasecmp($product['libele'], trim($value)) === 0) {
            return $index;
        }
    }
    return -1;
}

function archiverProduit(): void {
    global $products;
    global $productsArchived;

    $value = saisie("Veuillez renseigner le libellé du produit à archiver");
    $index = getProductByLibele($products, $value);

    if ($index !== -1) {
        $extractedProduct = array_splice($products, $index, 1);
        $productsArchived[] = $extractedProduct[0]; // On stocke le produit extrait
        echo " Produit archivé avec succès.\n";
    } else {
        echo " Produit non trouvé.\n";
    }
}

// FEAT 3 : Lister les produits archivés ou non
function listerProduits(array $productsList, string $titre): void {
    echo "\n=== LISTE DES PRODUITS ($titre) ===\n";
    if (empty($productsList)) {
        echo "Aucun produit dans cette catégorie.\n";
        return;
    }
    foreach ($productsList as $product) {
        // Gère l'affichage que le produit soit dans la liste normale ou archivée
        $p = isset($product[0]) ? $product[0] : $product;
        echo " Réf : " . $p['ref'] . " | Libellé : " . $p['libele'] . " | Prix : " . $p['prix'] . " FCFA | Qté : " . $p['quantite'] . "\n";
    }
    echo "===================================\n";
}

// ==========================================
// DONNÉES INITIALES (CLIENTS & COMMANDES)
// ==========================================
$clients = [
    ["nomPrenom" => "Adama Timera", "tel" => "770001233", "address" => "yeumbeul"],
    ["nomPrenom" => "mami Cisse", "tel" => "771001233", "address" => "grand Dakar"]
];

$commandes = [
    [
        "client" => 1, 
        "date" => "12/06/2026", 
        "montant" => 0, 
        "etat" => "PAYER", 
        "product" => [["quantite" => 5, "productIndex" => 0], ["quantite" => 2, "productIndex" => 1]]
    ],
    [
        "client" => 1, 
        "date" => "16/06/2026", 
        "montant" => 0, 
        "etat" => "IMPAYER", 
        "product" => [["quantite" => 7, "productIndex" => 0], ["quantite" => 3, "productIndex" => 1]]
    ]
];

// ==========================================
// FEAT 1 : ENREGISTRER CLIENT
// ==========================================
function saveClient(): void {
    global $clients;
    $errors = [];

    do {
        $errors = [];

        $nom = saisie("Entrer votre nom et prenom");
        required($nom, $errors, "Le nom est obligatoire", "nomPrenom");

        $telephone = saisie("Entrer le telephone");
        required($telephone, $errors, "Le telephone est obligatoire", "tel");
        unique($clients, $telephone, $errors, "Le telephone existe deja", "tel");

        $adress = saisie("Entrer votre address");

        if (count($errors) > 0) {
            showError($errors);
        }

    } while (count($errors) > 0);

    $clients[] = [
        "nomPrenom" => trim($nom),
        "tel" => trim($telephone),
        "address" => trim($adress)
    ];
    echo " Client enregistré avec succès.\n";
}

// FEAT 2 : Afficher les clients qui n'ont pas de commandes
function afficherClientsSansCommande(): void {
    global $clients;
    global $commandes;

    echo "\n=== CLIENTS SANS COMMANDES ===\n";
    
    // 1. Récupérer tous les index des clients qui ont au moins une commande
    $clientsAvecCommande = [];
    foreach ($commandes as $commande) {
        $clientsAvecCommande[] = $commande['client'];
    }

    $trouve = false;

    // 2. Parcourir la liste de tous les clients
    foreach ($clients as $index => $client) {
        // Si l'index du client ne figure pas dans la liste des clients ayant commandé
        if (!in_array($index, $clientsAvecCommande)) {
            echo " Nom : " . $client['nomPrenom'] . " | Tel : " . $client['tel'] . " | Adresse : " . $client['address'] . "\n";
            $trouve = true;
        }
    }

    if (!$trouve) {
        echo "Tous les clients ont au moins une commande.\n";
    }
    echo "==============================\n";
}



