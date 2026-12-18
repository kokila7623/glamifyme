<?php
declare(strict_types=1);

/** Service categories shown on the home page. Names must match the rows in database/seed.sql. */
function service_catalog(): array
{
    return [
        'Hair Services' => [
            'image' => 'hair.webp',
            'items' => ['Hair colouring & highlights', 'Hair treatments', 'Hair extensions', 'Straightening & curling'],
        ],
        'Skin Care' => [
            'image' => 'skin.webp',
            'items' => ['Facials', 'Waxing', 'Threading', 'Chemical peels'],
        ],
        'Nail Services' => [
            'image' => 'nails.webp',
            'items' => ['Manicures', 'Pedicures', 'Nail extensions', 'Nail art & design'],
        ],
        'Makeup Services' => [
            'image' => 'makeup.webp',
            'items' => ['Makeup application', 'Bridal makeup', 'Party makeup', 'Special effects makeup'],
        ],
        'Massage Therapy' => [
            'image' => 'massage.webp',
            'items' => ['Swedish massage', 'Deep tissue massage', 'Hot stone massage', 'Aromatherapy massage'],
        ],
        'Specialized Services' => [
            'image' => 'special.webp',
            'items' => ['Eyelash extensions', 'Eyebrow tinting & shaping', 'Scalp treatments', 'Ear piercing'],
        ],
        'Spa Treatments' => [
            'image' => 'spa.webp',
            'items' => ['Body wraps & scrubs', 'Hydrotherapy', 'Sauna sessions', 'Relaxation treatments'],
        ],
    ];
}

/** Images an admin may assign to a salon (whitelist read from the salons image folder). */
function salon_images(): array
{
    $files = glob(dirname(__DIR__) . '/public/assets/images/salons/*.webp') ?: [];
    $names = array_map('basename', $files);
    sort($names);
    return $names;
}
