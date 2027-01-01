<?php

namespace App\Support;

/**
 * Fields of the product form that a company can show or hide (Ma Société › Champs du formulaire produit, 2026-12-21).
 * Only « Désignation » is always there. A hidden field keeps its value on edit and gets its usual default on creation
 * (reference = next free one, unit = default, prices and stock = 0).
 */
class ProductFormFields
{
    /** not every shop needs them: hidden until the company ticks them (2027-01-01) */
    public const OPT_IN = ['serie', 'couleur'];

    public const FIELDS = [
        'reference' => 'Référence',
        'barcode' => 'Code-barres',
        'category' => 'Catégorie',
        'brand' => 'Marque',
        'serie' => 'Série',
        'couleur' => 'Couleur',
        'photo' => 'Photo',
        'supplier' => 'Fournisseur',
        'unit' => 'Unité',
        'stock_alert' => "Seuil d'alerte",
        'type' => 'Type',
        'conditionnement' => 'Conditionnement',
        'poids' => 'Poids (KG/ML)',
        'longueur' => 'Longueur (m)',
        'largeur' => 'Largeur (m)',
        'prix_achat_kg' => "Prix d'achat au KG",
        'purchase_price' => "Prix d'achat",
        'sale_price' => 'Prix de vente TTC',
        'wholesale_price' => 'Prix de vente Gros',
        'tva_rate' => 'TVA du produit (%)',
        'stock_qty' => 'Stock',
    ];

    /** « Formulaire simple »: name, purchase price, sale price, stock and alert */
    public const SIMPLE_SHOWN = ['purchase_price', 'sale_price', 'stock_qty', 'stock_alert'];

    /**
     * One-click choices for the checklist. group « general » = generic shortcuts, group « activite » = by line of business:
     * each one keeps only the fields that kind of shop really needs (« Désignation » is always there).
     *
     * @return array<string, array{label: string, group: string, shown: list<string>}>
     */
    public static function presets(): array
    {
        $prix = ['purchase_price', 'sale_price', 'wholesale_price', 'tva_rate'];
        $stock = ['stock_qty', 'stock_alert'];

        return [
            'tout' => ['label' => 'Tout afficher', 'group' => 'general', 'shown' => array_keys(self::FIELDS)],
            'simple' => ['label' => 'Formulaire simple', 'group' => 'general', 'shown' => self::SIMPLE_SHOWN],
            'reference' => ['label' => 'Référence + désignation', 'group' => 'general', 'shown' => ['reference']],
            'nom' => ['label' => 'Désignation seule', 'group' => 'general', 'shown' => []],
            // iron, steel, wood, building materials: sold by weight / length, no barcode, no photo
            'fer-bois' => ['label' => 'Fer, bois, matériaux', 'group' => 'activite', 'shown' => array_merge(
                ['reference', 'category', 'supplier', 'unit', 'type', 'conditionnement', 'poids', 'longueur', 'largeur', 'prix_achat_kg'], $prix, $stock)],
            'quincaillerie' => ['label' => 'Quincaillerie, droguerie', 'group' => 'activite', 'shown' => array_merge(
                ['reference', 'barcode', 'category', 'brand', 'photo', 'supplier', 'unit', 'conditionnement'], $prix, $stock)],
            'parapharmacie' => ['label' => 'Parapharmacie, pharmacie', 'group' => 'activite', 'shown' => array_merge(
                ['reference', 'barcode', 'category', 'brand', 'photo', 'supplier'], ['purchase_price', 'sale_price', 'tva_rate'], $stock)],
            'alimentation' => ['label' => 'Alimentation, épicerie', 'group' => 'activite', 'shown' => array_merge(
                ['reference', 'barcode', 'category', 'brand', 'supplier', 'unit', 'conditionnement'], $prix, $stock)],
            'vetements' => ['label' => 'Vêtements, boutique', 'group' => 'activite', 'shown' => array_merge(
                ['reference', 'barcode', 'category', 'brand', 'photo', 'supplier'], ['purchase_price', 'sale_price', 'wholesale_price'], $stock)],
            'auto' => ['label' => 'Pièces auto, mécanique', 'group' => 'activite', 'shown' => array_merge(
                ['reference', 'barcode', 'category', 'brand', 'photo', 'supplier'], $prix, $stock)],
            // cafés, restaurants: drinks and dishes sold by the piece, photo for the till, no barcode / brand
            'cafe' => ['label' => 'Café, restaurant', 'group' => 'activite', 'shown' => array_merge(
                ['reference', 'category', 'photo', 'supplier', 'unit'], ['purchase_price', 'sale_price', 'tva_rate'], $stock)],
            // building contractors: materials and services bought for the sites (Chantiers menu is switched on at sign-up)
            'btp' => ['label' => 'Bâtiment, travaux (BTP)', 'group' => 'activite', 'shown' => array_merge(
                ['reference', 'category', 'supplier', 'unit'], ['purchase_price', 'sale_price', 'tva_rate'], $stock)],
        ];
    }

    /** key of the « activité » preset that matches exactly these shown fields, '' when the choice is hand-made */
    /** key => label of the trades offered in the sign-up forms and in Ma Société */
    public static function activites(): array
    {
        return collect(self::presets())->where('group', 'activite')->map(fn ($p) => $p['label'])->all();
    }

    public static function matching(array $shown): string
    {
        $a = array_values(array_unique($shown));
        sort($a);
        foreach (self::presets() as $key => $p) {
            $b = $p['shown'];
            sort($b);
            if ($p['group'] === 'activite' && $a === $b) {
                return $key;
            }
        }

        return '';
    }

    /** keys of the fields to hide, given the keys to show (unknown keys ignored, field order kept) */
    public static function hiddenFor(array $shown): array
    {
        return array_values(array_diff(array_keys(self::FIELDS), $shown));
    }

    /** keys to show, given the hidden ones */
    public static function shownFor(array $hidden): array
    {
        return array_values(array_diff(array_keys(self::FIELDS), $hidden));
    }
}
