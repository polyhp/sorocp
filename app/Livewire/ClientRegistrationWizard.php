<?php

namespace App\Livewire;

use App\Enums\DocumentType;
use App\Enums\DossierStatut;
use App\Models\Client;
use App\Models\Dossier;
use App\Models\Garant;
use App\Models\MotoThermiq;
use App\Services\SecureDocumentStorage;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Throwable;

class ClientRegistrationWizard extends Component
{
    use WithFileUploads;

    public int $currentStep = 1;

    public int $maxReachedStep = 1;

    // Étape 1 : Éligibilité
    public ?string $possede_moto_thermiq = null;

    public ?string $a_droit_taxi = null;

    // Étape 2 : Infos Client
    public string $client_nom = '';

    public string $client_prenom = '';

    public string $client_date_naissance = '';

    public string $client_telephone = '';

    public string $client_cip = '';

    public string $date_expiration_droit_taxi = '';

    public ?TemporaryUploadedFile $photo_client = null;

    // Étape 3 : Infos Garant
    public string $garant_nom = '';

    public string $garant_prenom = '';

    public string $garant_telephone = '';

    public string $garant_cip = '';

    public ?TemporaryUploadedFile $photo_garant = null;

    // Étape 4 : Infos Moto thermique & Carte Grise
    public string $moto_modele = '';

    public string $moto_immatriculation = '';

    public string $moto_etat_acquisition = '';

    /** @var array<int, TemporaryUploadedFile> */
    public array $carte_grise_images = [];

    public ?TemporaryUploadedFile $cip_ancien_proprietaire = null;

    // Étape 5 : Validation finale & confirmation
    public bool $confirmation_exactitude = false;

    public ?string $submittedNumero = null;

    /**
     * Advance to the next step after validating the current step.
     */
    public function nextStep(): void
    {
        if ($this->submittedNumero !== null || $this->currentStep >= 5) {
            return;
        }

        $this->validate($this->rulesForStep($this->currentStep), $this->validationMessages());

        $this->currentStep++;
        $this->maxReachedStep = max($this->maxReachedStep, $this->currentStep);
    }

    /**
     * Return to the previous step.
     */
    public function previousStep(): void
    {
        if ($this->submittedNumero !== null || $this->currentStep <= 1) {
            return;
        }

        $this->currentStep--;
    }

    /**
     * Jump directly to a previously reached step.
     */
    public function goToStep(int $step): void
    {
        if ($this->submittedNumero !== null) {
            return;
        }

        if ($step >= 1 && $step <= $this->maxReachedStep) {
            $this->currentStep = $step;
        }
    }

    /**
     * Remove one temporary carte grise image before submission.
     */
    public function removeCarteGriseImage(int $index): void
    {
        if (isset($this->carte_grise_images[$index])) {
            unset($this->carte_grise_images[$index]);
            $this->carte_grise_images = array_values($this->carte_grise_images);
        }
    }

    /**
     * Validate all steps, store private images, persist entities, and log the dossier submission.
     */
    public function submit(): void
    {
        if ($this->submittedNumero !== null) {
            return;
        }

        for ($step = 1; $step <= 4; $step++) {
            try {
                $this->validate($this->rulesForStep($step), $this->validationMessages());
            } catch (ValidationException $e) {
                $this->currentStep = $step;
                throw $e;
            }
        }

        $storedPaths = [];
        $year = now()->format('Y');

        try {
            $dossier = DB::transaction(function () use (&$storedPaths, $year): Dossier {
                foreach ($this->carte_grise_images as $image) {
                    $storedPaths[] = $image->store("cartes-grises/{$year}", 'local');
                }

                $client = Client::create([
                    'nom' => filled($this->client_nom) ? trim($this->client_nom) : null,
                    'prenom' => filled($this->client_prenom) ? trim($this->client_prenom) : null,
                    'date_naissance' => $this->client_date_naissance ?: null,
                    'telephone' => filled($this->client_telephone) ? trim($this->client_telephone) : null,
                    'cip' => filled($this->client_cip) ? trim($this->client_cip) : null,
                    'date_expiration_droit_taxi' => $this->date_expiration_droit_taxi ?: null,
                ]);

                $garant = Garant::create([
                    'client_id' => $client->id,
                    'nom' => filled($this->garant_nom) ? trim($this->garant_nom) : null,
                    'prenom' => filled($this->garant_prenom) ? trim($this->garant_prenom) : null,
                    'telephone' => filled($this->garant_telephone) ? trim($this->garant_telephone) : null,
                    'cip' => filled($this->garant_cip) ? trim($this->garant_cip) : null,
                ]);

                $motoThermiq = MotoThermiq::create([
                    'client_id' => $client->id,
                    'modele' => filled($this->moto_modele) ? trim($this->moto_modele) : null,
                    'immatriculation' => filled($this->moto_immatriculation) ? strtoupper(trim($this->moto_immatriculation)) : null,
                    'etat_acquisition' => $this->moto_etat_acquisition ?: null,
                    'carte_grise_images' => $storedPaths,
                ]);

                $dossier = Dossier::create([
                    'numero' => Dossier::generateNumero('SP', 4),
                    'client_id' => $client->id,
                    'garant_id' => $garant->id,
                    'moto_thermiq_id' => $motoThermiq->id,
                    'possede_moto_thermiq' => $this->possede_moto_thermiq === 'oui',
                    'a_droit_taxi' => $this->a_droit_taxi === 'oui',
                    'statut' => DossierStatut::Incomplet,
                ]);

                $secureStorage = app(SecureDocumentStorage::class);

                if ($this->photo_client !== null) {
                    $clientDoc = $secureStorage->storeForDossier($dossier, DocumentType::PhotoClient, $this->photo_client);
                    $storedPaths[] = $clientDoc->chemin_prive;
                }

                if ($this->photo_garant !== null) {
                    $garantDoc = $secureStorage->storeForDossier($dossier, DocumentType::PhotoGarant, $this->photo_garant);
                    $storedPaths[] = $garantDoc->chemin_prive;
                }

                if ($this->moto_etat_acquisition === 'deuxieme_main' && $this->cip_ancien_proprietaire !== null) {
                    $oldOwnerCip = $secureStorage->storeForDossier($dossier, DocumentType::CipAncienProprietaire, $this->cip_ancien_proprietaire);
                    $storedPaths[] = $oldOwnerCip->chemin_prive;
                }

                return $dossier;
            });
        } catch (Throwable $e) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            throw $e;
        }

        $this->submittedNumero = $dossier->numero;
    }

    /**
     * Render the multi-step registration wizard view.
     */
    public function render(): View
    {
        return view('livewire.client-registration-wizard', [
            'steps' => [
                1 => 'Éligibilité',
                2 => 'Infos Client',
                3 => 'Infos Garant',
                4 => 'Moto thermique',
                5 => 'Récapitulatif',
            ],
        ]);
    }

    /**
     * Validation rules per wizard step.
     *
     * @return array<string, array<int, string>>
     */
    private function rulesForStep(int $step): array
    {
        $adultCutoff = now()->subYears(18)->format('Y-m-d');

        return match ($step) {
            1 => [
                'possede_moto_thermiq' => ['nullable', 'in:oui,non'],
                'a_droit_taxi' => ['nullable', 'in:oui,non'],
            ],
            2 => [
                'client_nom' => ['nullable', 'string', 'max:100'],
                'client_prenom' => ['nullable', 'string', 'max:100'],
                'client_date_naissance' => ['nullable', 'date', "before_or_equal:{$adultCutoff}"],
                'client_telephone' => ['nullable', 'string', 'max:30'],
                'client_cip' => ['nullable', 'string', 'max:50'],
                'date_expiration_droit_taxi' => ['nullable', 'date'],
                'photo_client' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            ],
            3 => [
                'garant_nom' => ['nullable', 'string', 'max:100'],
                'garant_prenom' => ['nullable', 'string', 'max:100'],
                'garant_telephone' => ['nullable', 'string', 'max:30'],
                'garant_cip' => ['nullable', 'string', 'max:50'],
                'photo_garant' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            ],
            4 => [
                'moto_modele' => ['nullable', 'string', 'max:120'],
                'moto_immatriculation' => ['nullable', 'string', 'max:50'],
                'moto_etat_acquisition' => ['nullable', 'in:premiere_main,deuxieme_main'],
                'carte_grise_images' => ['nullable', 'array', 'max:5'],
                'carte_grise_images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
                'cip_ancien_proprietaire' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            ],
            5 => [],
            default => [],
        };
    }

    /**
     * Custom French validation messages.
     *
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'client_date_naissance.before_or_equal' => 'Le conducteur doit être âgé d\'au moins 18 ans.',
            'photo_client.image' => 'La photo complète du client doit être une image valide (JPG, PNG, WEBP).',
            'photo_client.max' => 'La photo du client ne doit pas dépasser 5 Mo.',
            'garant_cip.different' => 'Le numéro CIP du garant doit être différent de celui du client.',
            'photo_garant.image' => 'La photo complète du garant doit être une image valide (JPG, PNG, WEBP).',
            'photo_garant.max' => 'La photo du garant ne doit pas dépasser 5 Mo.',
            'carte_grise_images.max' => 'Vous pouvez joindre au maximum 5 images.',
            'carte_grise_images.*.image' => 'Chaque fichier doit être une image valide (JPG, PNG, WEBP).',
            'carte_grise_images.*.max' => 'Chaque image ne doit pas dépasser 5 Mo.',
            'confirmation_exactitude.accepted' => 'Veuillez certifier l\'exactitude des informations fournies.',
        ];
    }
}
