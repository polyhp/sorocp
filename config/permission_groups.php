<?php

return [
    'groups' => [
        'inscription' => [
            'label' => 'Inscription (Accueil)',
            'description' => 'Création et correction des dossiers clients.',
            'permissions' => [
                'clients.creer' => 'Créer / inscrire un client',
                'clients.modifier' => 'Modifier un dossier et téléverser les pièces signées',
                'dossiers.reouvrir' => 'Réouvrir un dossier refusé en brouillon',
            ],
        ],
        'consultation' => [
            'label' => 'Consultation des dossiers',
            'description' => 'Lecture des fiches, documents, historique et avis.',
            'permissions' => [
                'clients.voir' => 'Voir la liste et les fiches clients',
                'clients.documents.voir' => 'Consulter les documents privés',
                'clients.historique.voir' => 'Consulter l\'historique du dossier',
                'dossiers.avis.rediger' => 'Rédiger un avis sur une étape',
            ],
        ],
        'visite' => [
            'label' => 'Visite terrain',
            'description' => 'Affectation des visites, visite à domicile et soumission du dossier.',
            'permissions' => [
                'dossiers.visite.assigner' => 'Affecter / désaffecter les dossiers aux agents Visite',
                'dossiers.visite.soumettre' => 'Soumettre un brouillon après visite',
            ],
        ],
        'validation' => [
            'label' => 'Validation',
            'description' => 'Décision sur les dossiers soumis.',
            'permissions' => [
                'clients.valider' => 'Valider ou refuser un dossier soumis',
            ],
        ],
        'retrait' => [
            'label' => 'Retrait des motos Thermiq',
            'description' => 'Contrôle de la moto et bordereau de retrait.',
            'permissions' => [
                'dossiers.retrait.effectuer' => 'Effectuer le retrait et générer le bordereau',
            ],
        ],
        'livraison' => [
            'label' => 'Livraison des motos électriques',
            'description' => 'Attribution, livraison et clôture.',
            'permissions' => [
                'dossiers.livraison.effectuer' => 'Attribuer la moto, livrer, générer attestation et bordereau',
                'dossiers.cloturer' => 'Clôturer un dossier livré',
            ],
        ],
        'documents' => [
            'label' => 'Secrétariat et exports',
            'description' => 'Impression des documents et exports PDF.',
            'permissions' => [
                'documents.imprimer' => 'Télécharger et imprimer les documents',
                'exports.pdf' => 'Exporter les listes en PDF filtré',
            ],
        ],
        'parc' => [
            'label' => 'Parc motos électriques',
            'description' => 'Stock des motos électriques.',
            'permissions' => [
                'motos_electriques.voir' => 'Consulter le stock',
                'motos_electriques.gerer' => 'Ajouter / modifier / gérer le stock',
            ],
        ],
        'parametres' => [
            'label' => 'Paramètres',
            'description' => 'Configuration de l\'application.',
            'permissions' => [
                'parametres.types-contrat' => 'Configurer les types de contrat (9, 12, 15 mois)',
            ],
        ],
        'administration' => [
            'label' => 'Administration',
            'description' => 'Comptes, droits et audit.',
            'permissions' => [
                'utilisateurs.gerer' => 'Gérer les comptes, rôles et droits',
                'audit.voir' => 'Consulter le journal d\'audit',
            ],
        ],
    ],

    // Profils rapides : cochent un lot de permissions d'un clic (modifiables ensuite).
    'presets' => [
        'Accueil' => ['clients.creer', 'clients.modifier', 'clients.voir', 'clients.documents.voir', 'dossiers.avis.rediger', 'dossiers.reouvrir', 'dossiers.visite.assigner'],
        'Visite' => ['clients.voir', 'clients.documents.voir', 'dossiers.avis.rediger', 'dossiers.visite.soumettre'],
        'Validation' => ['clients.voir', 'clients.documents.voir', 'clients.historique.voir', 'clients.valider'],
        'Retrait' => ['clients.voir', 'clients.documents.voir', 'dossiers.avis.rediger', 'dossiers.retrait.effectuer'],
        'Livraison' => ['clients.voir', 'clients.documents.voir', 'dossiers.avis.rediger', 'dossiers.livraison.effectuer', 'dossiers.cloturer', 'motos_electriques.voir'],
        'Secrétariat' => ['clients.voir', 'clients.documents.voir', 'documents.imprimer', 'exports.pdf'],
    ],
];
