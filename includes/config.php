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
    $message = "Bonjour Volta, je souhaite commander : {$produit['titre']} à {$produit['prix_texte']}.\n$adresse";
    return 'https://wa.me/' . $chiffres . '?text=' . rawurlencode($message);
}
