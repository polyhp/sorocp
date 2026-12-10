<?php

use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\ClientInscriptionController;
use App\Http\Controllers\Admin\ContractTypeController;
use App\Http\Controllers\Admin\DocumentController;
use App\Http\Controllers\Admin\DossierController;
use App\Http\Controllers\Admin\DossierWorkflowController;
use App\Http\Controllers\Admin\ExportHubController;
use App\Http\Controllers\Admin\ExportPdfController;
use App\Http\Controllers\Admin\LivraisonController;
use App\Http\Controllers\Admin\MotoElectriqueController;
use App\Http\Controllers\Admin\NotificationStreamController;
use App\Http\Controllers\Admin\RetraitController;
use App\Http\Controllers\Admin\SavedFilterController;
use App\Http\Controllers\Admin\SecretariatController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\ValidationController;
use App\Http\Controllers\Admin\VisiteController;
use App\Http\Controllers\Api\GeocodeController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\ContractVerificationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentVerificationController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('welcome');

Route::get('/connexion', [AuthenticatedSessionController::class, 'create'])
    ->middleware('guest')
    ->name('connexion');

Route::view('/inscription', 'public.inscription')->name('public.inscription.etape1');

Route::get('/contrats/verifier/{token}', [ContractVerificationController::class, 'show'])
    ->middleware('throttle:web-global')
    ->name('contracts.verify');

Route::get('/documents/verifier/{token}', [DocumentVerificationController::class, 'show'])
    ->middleware('throttle:web-global')
    ->name('documents.verify');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// --- Admin : routes protégées par middleware de permission et rate limiting ---
Route::middleware(['auth', 'verified', 'throttle:web-global'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // Clients : Inscription en 6 étapes (Accueil, enregistre en brouillon pour visite)
        Route::middleware('permission:clients.creer')->group(function () {
            Route::get('clients/assistant/{dossier?}', [ClientInscriptionController::class, 'assistant'])
                ->name('clients.accueil-wizard');
            Route::get('clients/inscription/{dossier?}', [ClientInscriptionController::class, 'show'])
                ->name('clients.inscription');
            Route::middleware('throttle:uploads')->group(function () {
                Route::post('clients/inscription/step-1/{dossier?}', [ClientInscriptionController::class, 'saveStep1'])
                    ->name('clients.inscription.step1');
                Route::post('clients/inscription/{dossier}/step-2', [ClientInscriptionController::class, 'saveStep2'])
                    ->name('clients.inscription.step2');
                Route::post('clients/inscription/{dossier}/step-3', [ClientInscriptionController::class, 'saveStep3'])
                    ->name('clients.inscription.step3');
                Route::post('clients/inscription/{dossier}/step-4', [ClientInscriptionController::class, 'saveStep4'])
                    ->name('clients.inscription.step4');
                Route::post('clients/inscription/{dossier}/step-5', [ClientInscriptionController::class, 'saveStep5'])
                    ->name('clients.inscription.step5');
                Route::post('clients/inscription/{dossier}/submit', [ClientInscriptionController::class, 'submit'])
                    ->name('clients.inscription.submit');
            });
        });

        // Clients : Liste scopée par rôle, fiche à onglets, modifications, statuts, archivage
        Route::get('dossiers', [DossierController::class, 'index'])
            ->middleware(['permission:clients.voir', 'throttle:live-search'])
            ->name('dossiers.index');

        Route::get('dossiers/{dossier}', [DossierController::class, 'show'])
            ->middleware('permission:clients.voir')
            ->name('dossiers.show');

        Route::get('dossiers/{dossier}/timeline', [DossierController::class, 'timeline'])
            ->middleware('permission:clients.voir')
            ->name('dossiers.timeline');

        Route::middleware(['permission:clients.modifier', 'throttle:uploads'])->group(function () {
            Route::put('dossiers/{dossier}/client', [DossierController::class, 'updateClient'])->name('dossiers.update-client');
            Route::put('dossiers/{dossier}/garant', [DossierController::class, 'updateGarant'])->name('dossiers.update-garant');
            Route::put('dossiers/{dossier}/moto', [DossierController::class, 'updateMoto'])->name('dossiers.update-moto');
            Route::put('dossiers/{dossier}/contrat', [DossierController::class, 'updateContract'])->name('dossiers.update-contrat');
            Route::post('documents/{document}/compliance', [DocumentController::class, 'updateCompliance'])->name('documents.compliance');
        });

        Route::get('dossiers/{dossier}/carte-grise/{index}', [DossierController::class, 'carteGrise'])
            ->whereNumber('index')
            ->middleware(['permission:clients.documents.voir|clients.voir', 'throttle:documents'])
            ->name('dossiers.carte-grise');

        // Documents sécurisés (stockage privé, URL signée et permissions strictes ; secrétariat strictement lecture seule)
        Route::post('dossiers/{dossier}/documents', [DocumentController::class, 'store'])
            ->middleware(['permission:clients.modifier|clients.creer|dossiers.retrait.effectuer|dossiers.livraison.effectuer', 'throttle:uploads'])
            ->name('dossiers.documents.store');

        Route::get('documents/{document}', [DocumentController::class, 'show'])
            ->middleware(['permission:clients.documents.voir|documents.imprimer', 'throttle:documents'])
            ->name('documents.show');

        Route::get('documents/{document}/signed', [DocumentController::class, 'signedShow'])
            ->middleware(['signed', 'permission:clients.documents.voir|documents.imprimer', 'throttle:documents'])
            ->name('documents.signed');

        // Module Visite terrain : consultation & fiche terrain (lecture sous throttle global)
        Route::get('visites/affectations', [VisiteController::class, 'affectations'])
            ->middleware('permission:dossiers.visite.assigner')
            ->name('visites.affectations');
        Route::post('visites/{dossier}/affectation', [VisiteController::class, 'affecter'])
            ->middleware(['permission:dossiers.visite.assigner', 'throttle:sensitive-writes'])
            ->name('visites.affecter');
        Route::post('visites/affectations', [VisiteController::class, 'affecterPlusieurs'])
            ->middleware(['permission:dossiers.visite.assigner', 'throttle:sensitive-writes'])
            ->name('visites.affecter-multiple');
        Route::post('visites/{dossier}/desaffectation', [VisiteController::class, 'desaffecter'])
            ->middleware(['permission:dossiers.visite.assigner', 'throttle:sensitive-writes'])
            ->name('visites.desaffecter');

        Route::middleware('permission:dossiers.visite.soumettre')->group(function () {
            Route::get('visites', [VisiteController::class, 'index'])->name('visites.index');
            Route::get('visites/{dossier}', [VisiteController::class, 'show'])->name('visites.show');
        });

        // Module Validation : dossiers soumis+, avis+photos, carte GPS et actions Valider/Refuser
        Route::middleware('permission:clients.valider')->group(function () {
            Route::get('validation', [ValidationController::class, 'index'])->name('validation.index');
            Route::get('validation/{dossier}', [ValidationController::class, 'show'])->name('validation.show');
            Route::get('validation/{dossier}/contrat-status', [ValidationController::class, 'contractStatus'])->name('validation.contrat-status');
        });

        // Module Retrait Thermiq : liste VALIDE, contrôle physique, bordereau PDF & signalement non-conformité
        Route::middleware('permission:dossiers.retrait.effectuer')->group(function () {
            Route::get('retrait', [RetraitController::class, 'index'])->name('retrait.index');
            Route::get('retrait/{dossier}', [RetraitController::class, 'show'])->name('retrait.show');
            Route::post('retrait/{dossier}/valider', [RetraitController::class, 'valider'])
                ->middleware('throttle:uploads')
                ->name('retrait.valider');
            Route::post('retrait/{dossier}/non-conforme', [RetraitController::class, 'nonConforme'])
                ->middleware('throttle:uploads')
                ->name('retrait.non-conforme');
        });

        // Module Livraison motos électriques : vérif docs, stock libre, réservation & livraison
        Route::middleware('permission:dossiers.livraison.effectuer')->group(function () {
            Route::get('livraison', [LivraisonController::class, 'index'])->name('livraison.index');
            Route::get('livraison/{dossier}', [LivraisonController::class, 'show'])->name('livraison.show');
            Route::post('livraison/{dossier}/reserver', [LivraisonController::class, 'reserverMoto'])
                ->middleware('throttle:sensitive-writes')
                ->name('livraison.reserver');
            Route::post('livraison/{dossier}/valider', [LivraisonController::class, 'livrer'])
                ->middleware('throttle:uploads')
                ->name('livraison.valider');
        });

        // Notifications utilisateur (flux SSE temps réel + marquer comme lu)
        Route::get('notifications/stream', [NotificationStreamController::class, 'stream'])
            ->name('notifications.stream');

        Route::post('notifications/{notification}/read', [NotificationStreamController::class, 'markAsRead'])
            ->name('notifications.read');

        // Workflow strict par rôle (transitions journalisées + génération PDF automatique)
        Route::middleware('throttle:sensitive-writes')->group(function () {
            Route::post('dossiers/{dossier}/avis', [DossierWorkflowController::class, 'storeAvis'])
                ->middleware('permission:dossiers.avis.rediger')
                ->name('dossiers.avis.store');

            Route::post('dossiers/{dossier}/soumettre-visite', [DossierWorkflowController::class, 'submitVisite'])
                ->middleware('permission:dossiers.visite.soumettre')
                ->name('dossiers.soumettre-visite');

            Route::middleware('permission:dossiers.visite.soumettre')->group(function () {
                Route::put('visites/{dossier}/localisation', [VisiteController::class, 'correctLocation'])->name('visites.localisation');
                Route::post('api/visites/{dossier}/sync', [VisiteController::class, 'syncOffline'])->name('api.visites.sync');
            });

            Route::post('dossiers/{dossier}/reouvrir', [DossierWorkflowController::class, 'reouvrir'])
                ->middleware('permission:dossiers.reouvrir')
                ->name('dossiers.reouvrir');

            Route::post('dossiers/{dossier}/retirer', [DossierWorkflowController::class, 'retirer'])
                ->middleware('permission:dossiers.retrait.effectuer')
                ->name('dossiers.retirer');

            Route::post('dossiers/{dossier}/cloturer', [DossierWorkflowController::class, 'cloturer'])
                ->middleware('permission:dossiers.cloturer')
                ->name('dossiers.cloturer');

            Route::middleware('permission:clients.valider')->group(function () {
                Route::post('dossiers/{dossier}/valider', [DossierWorkflowController::class, 'valider'])->name('dossiers.valider');
                Route::post('dossiers/{dossier}/refuser', [DossierWorkflowController::class, 'refuser'])->name('dossiers.refuser');
                Route::post('dossiers/{dossier}/statut', [DossierController::class, 'changeStatus'])->name('dossiers.statut');
                Route::post('dossiers/{dossier}/archiver', [DossierController::class, 'archive'])->name('dossiers.archiver');
            });
        });

        Route::post('dossiers/{dossier}/livrer', [DossierWorkflowController::class, 'livrer'])
            ->middleware(['permission:dossiers.livraison.effectuer', 'throttle:uploads'])
            ->name('dossiers.livrer');

        // Parc & stock des motos électriques
        Route::middleware('permission:motos_electriques.voir|dossiers.livraison.effectuer')->group(function () {
            Route::get('motos-electriques', [MotoElectriqueController::class, 'index'])
                ->middleware('throttle:live-search')
                ->name('motos-electriques.index');
            Route::get('motos-electriques/disponibles', [MotoElectriqueController::class, 'availableJson'])
                ->middleware('throttle:live-search')
                ->name('motos-electriques.disponibles');
        });

        Route::middleware(['permission:motos_electriques.gerer', 'throttle:sensitive-writes'])->group(function () {
            Route::post('motos-electriques', [MotoElectriqueController::class, 'store'])->name('motos-electriques.store');
            Route::put('motos-electriques/{motoElectrique}', [MotoElectriqueController::class, 'update'])->name('motos-electriques.update');
        });

        // Proxy Nominatim géocodage & géocodage inverse (cache Redis + rate limiting)
        Route::middleware('throttle:live-search')->prefix('geocode')->name('geocode.')->group(function () {
            Route::get('search', [GeocodeController::class, 'search'])->name('search');
            Route::get('reverse', [GeocodeController::class, 'reverse'])->name('reverse');
        });

        // Module Secrétariat : recherche lecture seule, téléchargement, impression & fusion dossier complet
        Route::middleware('permission:documents.imprimer')->prefix('secretariat')->name('secretariat.')->group(function () {
            Route::get('/', [SecretariatController::class, 'index'])->name('index');
            Route::get('/{dossier}', [SecretariatController::class, 'show'])->name('show');
            Route::post('/{dossier}/imprimer-complet', [SecretariatController::class, 'requestFullPrint'])
                ->middleware('throttle:sensitive-writes')
                ->name('full-print');
            Route::get('/{dossier}/imprimer-complet/{token}/statut', [SecretariatController::class, 'fullPrintStatus'])
                ->name('full-print.status');
            Route::get('/{dossier}/imprimer-complet/{token}', [SecretariatController::class, 'downloadFullPrint'])
                ->middleware('throttle:documents')
                ->name('full-print.download');
        });
        Route::middleware('throttle:documents')->prefix('exports')->name('exports.')->group(function () {
            Route::get('/', [ExportHubController::class, 'index'])
                ->middleware('permission:exports.pdf|documents.imprimer')
                ->name('index');
            Route::post('/', [ExportHubController::class, 'store'])
                ->middleware('permission:exports.pdf|documents.imprimer')
                ->name('store');
            Route::get('jobs/{export}/download', [ExportHubController::class, 'download'])
                ->middleware('permission:exports.pdf|documents.imprimer')
                ->name('download');
            Route::get('dossiers.pdf', [ExportPdfController::class, 'dossiers'])
                ->middleware('permission:exports.pdf|documents.imprimer|clients.voir')
                ->name('dossiers');
            Route::get('motos-thermiq.pdf', [ExportPdfController::class, 'motosThermiq'])
                ->middleware('permission:exports.pdf|documents.imprimer|clients.voir')
                ->name('motos-thermiq');
            Route::get('motos-electriques.pdf', [ExportPdfController::class, 'motosElectriques'])
                ->middleware('permission:exports.pdf|documents.imprimer|motos_electriques.voir')
                ->name('motos-electriques');
        });

        Route::post('filtres-favoris', [SavedFilterController::class, 'store'])->name('filtres-favoris.store');
        Route::delete('filtres-favoris/{savedFilter}', [SavedFilterController::class, 'destroy'])->name('filtres-favoris.destroy');

        // Paramètres : Types de contrat
        Route::middleware('permission:parametres.types-contrat')->group(function () {
            Route::get('parametres/types-contrat', [ContractTypeController::class, 'index'])
                ->name('parametres.types-contrat');
            Route::put('parametres/types-contrat/{contractType}', [ContractTypeController::class, 'updatePrice'])
                ->middleware('throttle:sensitive-writes')
                ->name('parametres.types-contrat.update');
        });

        // Administration : Journal d'audit (lecture seule)
        Route::get('audit', [AuditController::class, 'index'])
            ->middleware(['permission:audit.voir', 'throttle:live-search'])
            ->name('audit.index');

        // Administration : Utilisateurs (aucune suppression définitive)
        Route::middleware('permission:utilisateurs.gerer')->group(function () {
            Route::get('users', [UserController::class, 'index'])
                ->middleware('throttle:live-search')
                ->name('users.index');
            Route::resource('users', UserController::class)->except(['index', 'show', 'destroy']);
            Route::middleware('throttle:sensitive-writes')->group(function () {
                Route::post('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
                Route::post('users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
                Route::put('users/{user}/permissions', [UserController::class, 'updatePermissions'])->name('users.permissions.update');
            });
            Route::get('users/{user}/permissions', [UserController::class, 'editPermissions'])->name('users.permissions.edit');
        });
    });

require __DIR__.'/auth.php';
