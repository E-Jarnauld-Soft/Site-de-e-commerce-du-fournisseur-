<?php
// Réglages de la boutique, à remplir par Christian.

// Numéro WhatsApp de la boutique, au format international, ex. '237699000000'.
// Tant qu'il est vide, le bouton « Commander sur WhatsApp » n'est pas affiché.
const VOLTA_WHATSAPP = '';

/**
 * Lien « Commander sur WhatsApp » pour un produit : https://wa.me/<numéro>?text=<message>.
 * Le message reprend le nom, le prix et l'adresse de la fiche. null si aucun numéro n'est réglé.
 */
function volta_lien_whatsapp(array $produit, $adresse, $numero = VOLTA_WHATSAPP) {
    $chiffres = preg_replace('/\D+/', '', (string) $numero);
    if ($chiffres === '') return null;
    $message = "Bonjour JU TECH, je souhaite commander : {$produit['titre']} à {$produit['prix_texte']}.\n$adresse";
    return 'https://wa.me/' . $chiffres . '?text=' . rawurlencode($message);
}

/** Lien WhatsApp de contact (sans produit), ou null tant qu'aucun numéro n'est réglé. */
function volta_lien_contact($numero = VOLTA_WHATSAPP) {
    $chiffres = preg_replace('/\D+/', '', (string) $numero);
    return $chiffres === '' ? null : 'https://wa.me/' . $chiffres . '?text=' . rawurlencode('Bonjour JU TECH, ');
}

/** Numéro WhatsApp lisible, ex. « 6 99 00 00 00 » pour 237699000000. */
function volta_numero_lisible($numero = VOLTA_WHATSAPP) {
    $chiffres = preg_replace('/\D+/', '', (string) $numero);
    if (strlen($chiffres) === 12 && str_starts_with($chiffres, '237')) $chiffres = substr($chiffres, 3);
    return strlen($chiffres) === 9 ? preg_replace('/^(\d)(\d{2})(\d{2})(\d{2})(\d{2})$/', '$1 $2 $3 $4 $5', $chiffres) : $chiffres;
}

// Bannières du carrousel de l'accueil (3). Images : illustrations de assets/prod_images/.
// fond : 'nuit' (bleu nuit), 'orange' ou 'bleu'.
const VOLTA_BANNIERES = [
    [
        'tag'    => "Fête de fin d'année · jusqu'à -30 %",
        'titre'  => 'Équipez votre maison sans vous ruiner.',
        'texte'  => 'Réfrigérateurs, cuisinières, machines à laver : payez à la livraison, en une ou plusieurs fois.',
        'bouton' => 'Je découvre',
        'lien'   => 'categorie.php?c=electromenager',
        'fond'   => 'nuit',
        'images' => ['illustrations/refrigerateur.svg', 'illustrations/machine-a-laver.svg', 'illustrations/micro-ondes.svg'],
    ],
    [
        'tag'    => 'Nouveautés smartphones',
        'titre'  => 'Le bon téléphone, au bon prix.',
        'texte'  => 'Tecno, Infinix, Samsung, iPhone : livrés en 48 h à Douala et Yaoundé, payables en 3 fois dès 50 000 FCFA.',
        'bouton' => 'Voir les smartphones',
        'lien'   => 'categorie.php?c=smartphones',
        'fond'   => 'bleu',
        'images' => ['illustrations/iphone-13.svg', 'illustrations/spark-20.svg', 'illustrations/galaxy-a15.svg'],
    ],
    [
        'tag'    => 'Son et image',
        'titre'  => 'Le grand écran à la maison.',
        'texte'  => 'Téléviseurs, enceintes et casques pour profiter des matchs et des films en famille.',
        'bouton' => 'Je découvre',
        'lien'   => 'categorie.php?c=electronique',
        'fond'   => 'orange',
        'images' => ['illustrations/tv-43-crystal.svg', 'illustrations/flip-6.svg', 'illustrations/wh-ch520.svg'],
    ],
];
