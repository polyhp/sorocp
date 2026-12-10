<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Arborescence des menus et permissions SOROC-P
    |--------------------------------------------------------------------------
    | Source unique utilisée par MenuService (filtrage serveur de la sidebar
    | et fil d'Ariane), DatabaseSeeder, et l'écran "Droits d'accès".
    */
    'items' => [
        [
            'key' => 'accueil',
            'label' => 'Accueil',
            'icon' => 'home',
            'route' => 'dashboard',
            'active' => ['dashboard'],
            'permission' => null,
            'children' => [],
        ],
        [
            'key' => 'clients',
            'label' => 'Clients',
            'icon' => 'users',
            'route' => null,
            'active' => ['admin.clients.*', 'admin.dossiers.*', 'admin.exports.*', 'admin.visites.*', 'admin.validation.*', 'admin.retrait.*', 'admin.livraison.*', 'admin.secretariat.*'],
            'permission' => null,
            'children' => [
                [
                    'key' => 'clients.inscription',
                    'label' => 'Inscription',
                    'route' => 'admin.clients.inscription',
                    'active' => ['admin.clients.inscription', 'admin.clients.accueil-wizard'],
                    'permission' => 'clients.creer',
                    'actions' => [
                        'clients.creer' => 'Créer / inscrire un client (Accueil)',
                    ],
                ],
                [
                    'key' => 'clients.visites-affectations',
                    'label' => 'Affecter les visites',
                    'route' => 'admin.visites.affectations',
                    'active' => ['admin.visites.affectations'],
                    'permission' => 'dossiers.visite.assigner',
                    'actions' => [
                        'dossiers.visite.assigner' => 'Affecter les dossiers aux agents Visite',
                    ],
                ],
                [
                    'key' => 'clients.visites',
                    'label' => 'Visites terrain',
                    'route' => 'admin.visites.index',
                    'active' => ['admin.visites.*'],
                    'permission' => 'dossiers.visite.soumettre',
                    'actions' => [],
                ],
                
                [
                    'key' => 'clients.validation',
                    'label' => 'Validation dossiers',
                    'route' => 'admin.validation.index',
                    'active' => ['admin.validation.*'],
                    'permission' => 'clients.valider',
                    'actions' => [],
                ],
                [
                    'key' => 'clients.retrait',
                    'label' => 'Retrait motos thermiques',
                    'route' => 'admin.retrait.index',
                    'active' => ['admin.retrait.*'],
                    'permission' => 'dossiers.retrait.effectuer',
                    'actions' => [],
                ],
                [
                    'key' => 'clients.livraison',
                    'label' => 'Livraison électriques',
                    'route' => 'admin.livraison.index',
                    'active' => ['admin.livraison.*'],
                    'permission' => 'dossiers.livraison.effectuer',
                    'actions' => [],
                ],
                [
                    'key' => 'clients.secretariat',
                    'label' => 'Secrétariat (Impression)',
                    'route' => 'admin.secretariat.index',
                    'active' => ['admin.secretariat.*'],
                    'permission' => 'documents.imprimer',
                    'actions' => [],
                ],
                [
                    'key' => 'clients.exports',
                    'label' => 'Exports & Pilotage',
                    'route' => 'admin.exports.index',
                    'active' => ['admin.exports.*'],
                    'permission' => 'exports.pdf',
                    'actions' => [],
                ],
                [
                    'key' => 'clients.liste',
                    'label' => 'Liste des clients',
                    'route' => 'admin.dossiers.index',
                    'active' => ['admin.dossiers.*'],
                    'permission' => 'clients.voir',
                    'actions' => [
                        'clients.voir' => 'Voir la liste et les fiches clients',
                        'clients.modifier' => 'Modifier un dossier et téléverser des pièces signées',
                        'clients.documents.voir' => 'Consulter les documents privés',
                        'clients.historique.voir' => 'Consulter l\'historique et les consultations du dossier',
                        'dossiers.avis.rediger' => 'Rédiger un avis sur une étape du dossier',
                        'dossiers.visite.soumettre' => 'Soumettre un brouillon après visite à domicile (Visite)',
                        'clients.valider' => 'Valider ou refuser un dossier soumis (Validation)',
                        'dossiers.reouvrir' => 'Réouvrir un dossier refusé en brouillon (Accueil)',
                        'dossiers.retrait.effectuer' => 'Effectuer le retrait de la moto Thermiq et générer le bordereau',
                        'dossiers.livraison.effectuer' => 'Attribuer la moto électrique, livrer et générer attestation/bordereau',
                        'dossiers.cloturer' => 'Clôturer un dossier livré',
                        'documents.imprimer' => 'Télécharger et imprimer tous les documents et PDF (Secrétariat)',
                        'exports.pdf' => 'Exporter en PDF filtré les listes (clients, motos Thermiq, motos électriques)',
                    ],
                ],
            ],
        ],
        [
            'key' => 'stock',
            'label' => 'Parc Motos',
            'icon' => 'bolt',
            'route' => null,
            'active' => ['admin.motos-electriques.*'],
            'permission' => null,
            'children' => [
                [
                    'key' => 'stock.motos-electriques',
                    'label' => 'Motos électriques',
                    'route' => 'admin.motos-electriques.index',
                    'active' => ['admin.motos-electriques.*'],
                    'permission' => 'motos_electriques.voir',
                    'actions' => [
                        'motos_electriques.voir' => 'Consulter le stock des motos électriques disponibles et attribuées',
                        'motos_electriques.gerer' => 'Ajouter / modifier / gérer le stock des motos électriques',
                    ],
                ],
            ],
        ],
        [
            'key' => 'parametres',
            'label' => 'Paramètres',
            'icon' => 'settings',
            'route' => null,
            'active' => ['admin.parametres.*'],
            'permission' => null,
            'children' => [
                [
                    'key' => 'parametres.types-contrat',
                    'label' => 'Types de contrat',
                    'route' => 'admin.parametres.types-contrat',
                    'active' => ['admin.parametres.types-contrat'],
                    'permission' => 'parametres.types-contrat',
                    'actions' => [
                        'parametres.types-contrat' => 'Voir et configurer les types de contrat (9, 12, 15 mois)',
                    ],
                ],
            ],
        ],
        [
            'key' => 'administration',
            'label' => 'Administration',
            'icon' => 'shield',
            'route' => null,
            'active' => ['admin.users.*', 'admin.audit.*'],
            'permission' => null,
            'children' => [
                [
                    'key' => 'administration.utilisateurs',
                    'label' => 'Utilisateurs',
                    'route' => 'admin.users.index',
                    'active' => ['admin.users.*'],
                    'permission' => 'utilisateurs.gerer',
                    'actions' => [
                        'utilisateurs.gerer' => 'Gérer les comptes utilisateurs, rôles et droits',
                    ],
                ],
                [
                    'key' => 'administration.audit',
                    'label' => 'Journal d\'audit',
                    'route' => 'admin.audit.index',
                    'active' => ['admin.audit.*'],
                    'permission' => 'audit.voir',
                    'actions' => [
                        'audit.voir' => 'Consulter le journal d\'audit',
                    ],
                ],
            ],
        ],
    ],
];
