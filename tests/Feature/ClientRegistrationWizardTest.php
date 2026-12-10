<?php

namespace Tests\Feature;

use App\Enums\DocumentType;
use App\Enums\DossierStatut;
use App\Livewire\ClientRegistrationWizard;
use App\Models\Dossier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class ClientRegistrationWizardTest extends TestCase
{
    use RefreshDatabase;

    public function test_inscription_page_displays_livewire_wizard(): void
    {
        $this->get(route('public.inscription.etape1'))
            ->assertOk()
            ->assertSeeLivewire(ClientRegistrationWizard::class);
    }

    public function test_registration_does_not_block_an_applicant_who_is_ineligible_or_leaves_answers_blank(): void
    {
        Livewire::test(ClientRegistrationWizard::class)
            ->set('possede_moto_thermiq', 'non')
            ->set('a_droit_taxi', 'oui')
            ->call('nextStep')
            ->assertHasNoErrors()
            ->assertSet('currentStep', 2);

        Livewire::test(ClientRegistrationWizard::class)
            ->call('nextStep')
            ->assertHasNoErrors()
            ->assertSet('currentStep', 2);
    }

    public function test_wizard_saves_a_complete_registration_as_incomplete_and_stores_private_images(): void
    {
        Storage::fake('local');

        $photoClient = UploadedFile::fake()->image('photo-client.jpg', 600, 900);
        $photoGarant = UploadedFile::fake()->image('photo-garant.jpg', 600, 900);
        $carteGriseRecto = UploadedFile::fake()->image('carte-grise-recto.jpg', 800, 600);
        $carteGriseVerso = UploadedFile::fake()->image('carte-grise-verso.png', 800, 600);

        $component = Livewire::test(ClientRegistrationWizard::class)
            ->set('possede_moto_thermiq', 'oui')
            ->set('a_droit_taxi', 'oui')
            ->call('nextStep')
            ->assertSet('currentStep', 2)
            ->set('client_nom', 'Dossou')
            ->set('client_prenom', 'Marc')
            ->set('client_date_naissance', '1994-05-12')
            ->set('client_telephone', '+229 01 97 00 00 00')
            ->set('client_cip', '1234567890123')
            ->set('date_expiration_droit_taxi', '2027-12-31')
            ->set('photo_client', $photoClient)
            ->call('nextStep')
            ->assertHasNoErrors()
            ->assertSet('currentStep', 3)
            ->set('garant_nom', 'Hounsou')
            ->set('garant_prenom', 'Paul')
            ->set('garant_telephone', '+229 01 96 00 00 00')
            ->set('garant_cip', '9876543210123')
            ->set('photo_garant', $photoGarant)
            ->call('nextStep')
            ->assertHasNoErrors()
            ->assertSet('currentStep', 4)
            ->set('moto_modele', 'Thermiq Boxer BM 150')
            ->set('moto_immatriculation', 'bj-4512-rb')
            ->set('moto_etat_acquisition', 'deuxieme_main')
            ->set('carte_grise_images', [$carteGriseRecto, $carteGriseVerso])
            ->set('cip_ancien_proprietaire', UploadedFile::fake()->image('cip-ancien.jpg', 600, 600))
            ->call('nextStep')
            ->assertSet('currentStep', 5)
            ->set('confirmation_exactitude', true)
            ->call('submit')
            ->assertHasNoErrors();

        $expectedNumero = sprintf('SP-%s-0001', now()->format('Y'));
        $component->assertSet('submittedNumero', $expectedNumero);

        $dossier = Dossier::with(['client', 'garant', 'motoThermiq', 'activeDocuments'])
            ->where('numero', $expectedNumero)
            ->firstOrFail();

        $this->assertSame(DossierStatut::Incomplet, $dossier->statut);
        $this->assertTrue($dossier->possede_moto_thermiq);
        $this->assertTrue($dossier->a_droit_taxi);
        $this->assertSame('Marc Dossou', $dossier->client->nom_complet);
        $this->assertSame('2027-12-31', $dossier->client->date_expiration_droit_taxi->toDateString());
        $this->assertSame('Paul Hounsou', $dossier->garant->nom_complet);
        $this->assertSame('BJ-4512-RB', $dossier->motoThermiq->immatriculation);
        $this->assertCount(2, $dossier->motoThermiq->carte_grise_images);
        $this->assertTrue($dossier->activeDocuments->contains('type', DocumentType::PhotoClient));
        $this->assertTrue($dossier->activeDocuments->contains('type', DocumentType::PhotoGarant));
        $this->assertTrue($dossier->activeDocuments->contains('type', DocumentType::CipAncienProprietaire));

        foreach ($dossier->activeDocuments as $doc) {
            Storage::disk('local')->assertExists($doc->chemin_prive);
        }

        foreach ($dossier->motoThermiq->carte_grise_images as $storedPath) {
            Storage::disk('local')->assertExists($storedPath);
        }

        $this->assertGreaterThanOrEqual(
            1,
            Activity::where('subject_type', Dossier::class)
                ->where('subject_id', $dossier->id)
                ->where('log_name', 'dossiers')
                ->count()
        );
    }

    public function test_empty_public_submission_creates_an_incomplete_dossier(): void
    {
        Storage::fake('local');

        $component = Livewire::test(ClientRegistrationWizard::class)
            ->call('submit')
            ->assertHasNoErrors();

        $dossier = Dossier::query()->where('numero', $component->get('submittedNumero'))->firstOrFail();

        $this->assertSame(DossierStatut::Incomplet, $dossier->statut);
        $this->assertNull($dossier->client->nom);
        $this->assertNull($dossier->client->date_expiration_droit_taxi);
        $this->assertNull($dossier->soumis_at);
    }
}
