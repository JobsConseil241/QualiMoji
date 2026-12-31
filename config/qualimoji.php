<?php

return [
    /*
     * Affiche des raccourcis de connexion sur /login et /c/{slug}, pour les présentations.
     * Ignoré en production.
     */
    'demo_login' => (bool) env('QUALIMOJI_DEMO_LOGIN', false),

    // Mot de passe des comptes créés par WhiteLabelDemoSeeder (jamais en production).
    'demo_password' => env('QUALIMOJI_DEMO_PASSWORD', 'password'),

    'demo_accounts' => [
        ['slug' => 'bgfi', 'label' => 'BGFIBank', 'email' => 'admin@bgfi.test'],
        ['slug' => 'gsez', 'label' => 'GSEZ', 'email' => 'admin@gsez.test'],
        ['slug' => null, 'label' => 'JOBS Conseil (superadmin)', 'email' => 'superadmin@jobs-conseil.test'],
    ],
];
