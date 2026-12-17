<?php

/*
 * Cities offered in the donor app and dashboard, with an approximate centre used when a donor
 * prefers not to share a location (matching then falls back to the same city).
 */
return [
    'cities' => [
        'غزة' => [31.52, 34.45],
        'جباليا' => [31.53, 34.48],
        'بيت لاهيا' => [31.55, 34.50],
        'بيت حانون' => [31.54, 34.54],
        'النصيرات' => [31.45, 34.39],
        'البريج' => [31.44, 34.40],
        'المغازي' => [31.42, 34.38],
        'دير البلح' => [31.42, 34.35],
        'خانيونس' => [31.34, 34.30],
        'رفح' => [31.29, 34.25],
        'رام الله' => [31.90, 35.20],
        'نابلس' => [32.22, 35.26],
        'الخليل' => [31.53, 35.10],
        'جنين' => [32.46, 35.30],
    ],
    'radius_km' => ['min' => 1, 'max' => 100, 'default' => 15],
    'request_hours' => ['min' => 1, 'max' => 168, 'default' => 24],
    'min_age' => 17,
    'max_age' => 70,
];
