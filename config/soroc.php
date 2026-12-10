<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Délai d'expiration par inactivité (en minutes)
    |--------------------------------------------------------------------------
    */
    'inactivity_timeout_minutes' => (int) env('SESSION_INACTIVITY_TIMEOUT', 30),

    /*
    |--------------------------------------------------------------------------
    | Âge minimum légal du client / garant (en années)
    |--------------------------------------------------------------------------
    */
    'minimum_age' => (int) env('CLIENT_MINIMUM_AGE', 18),

    /*
    |--------------------------------------------------------------------------
    | Stockage sécurisé des documents
    |--------------------------------------------------------------------------
    */
    'documents' => [
        'disk' => 'local',
        'max_size_kb' => (int) env('DOCUMENT_MAX_SIZE_KB', 5120),
        'max_dimension_px' => (int) env('DOCUMENT_MAX_DIMENSION_PX', 2000),
    ],

    /*
    |--------------------------------------------------------------------------
    | Paramètres du module Visite terrain
    |--------------------------------------------------------------------------
    */
    'visite' => [
        'max_distance_meters' => (int) env('VISITE_MAX_DISTANCE_METERS', 150),
    ],

    /*
    |--------------------------------------------------------------------------
    | Génération PDF et modèles configurables
    |--------------------------------------------------------------------------
    */
    'pdf' => [
        'async' => (bool) env('SOROC_PDF_ASYNC', true),
        'contrat_template' => env('SOROC_CONTRAT_PDF_TEMPLATE', 'pdf.contrat-leasing'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Seuil d'alerte SLA (nombre de jours d'attente max dans un statut)
    |--------------------------------------------------------------------------
    */
    'sla_pending_days' => (int) env('SOROC_SLA_PENDING_DAYS', 3),

    /*
    |--------------------------------------------------------------------------
    | Durcissement, HTTPS, journalisation des requêtes lentes & sécurité uploads
    |--------------------------------------------------------------------------
    */
    'force_https' => (bool) env('SOROC_FORCE_HTTPS', false),

    'slow_query_threshold_ms' => (int) env('SOROC_SLOW_QUERY_THRESHOLD_MS', 250),

    'security' => [
        'csp_enabled' => (bool) env('SOROC_CSP_ENABLED', true),
        'clamav_enabled' => (bool) env('SOROC_CLAMAV_ENABLED', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Référentiel des permissions SOROC-P (dérivé de config/menu.php)
    |--------------------------------------------------------------------------
    */
    'permissions' => [
        'Clients & Dossiers' => [
            'clients.voir' => 'Voir la liste et les fiches clients',
            'clients.creer' => 'Créer / inscrire un client',
            'clients.modifier' => 'Modifier les informations client',
            'clients.documents.voir' => 'Consulter les documents privés',
            'clients.valider' => 'Valider ou refuser un dossier',
        ],
        'Paramètres' => [
            'parametres.types-contrat' => 'Voir et configurer les types de contrat (9, 12, 15 mois)',
        ],
        'Administration' => [
            'utilisateurs.gerer' => 'Gérer les comptes secrétaires et leurs droits',
            'audit.voir' => 'Consulter le journal d\'audit',
        ],
    ],
];
