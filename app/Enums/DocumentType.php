<?php

namespace App\Enums;

enum DocumentType: string
{
    case CipClient = 'cip_client';
    case CipClientRecto = 'cip_client_recto';
    case CipClientVerso = 'cip_client_verso';
    case PhotoClient = 'photo_client';
    case CipGarant = 'cip_garant';
    case PhotoGarant = 'photo_garant';
    case DroitTaxi = 'droit_taxi';
    case DroitTaxiElectrique = 'droit_taxi_electrique';
    case CarteGrise = 'carte_grise';
    case PhotoMotoThermiq = 'photo_moto_thermiq';
    case PhotoVisite = 'photo_visite';
    case DocumentVisiteSigne = 'document_visite_signe';
    case PhotoRetrait = 'photo_retrait';
    case ConventionVente = 'convention_vente';
    case CipAncienProprietaire = 'cip_ancien_proprietaire';
    case ContratLeasing = 'contrat_leasing';
    case BordereauRetrait = 'bordereau_retrait';
    case AttestationMiseDisposition = 'attestation_mise_disposition';
    case BordereauLivraison = 'bordereau_livraison';
    case Autre = 'autre';

    /**
     * Human-readable French label for the document type.
     */
    public function label(): string
    {
        return match ($this) {
            self::CipClient => 'CIP du client',
            self::CipClientRecto => 'CIP du client',
            self::CipClientVerso => 'CIP du client (verso - archive)',
            self::PhotoClient => 'Photo complète du client',
            self::CipGarant => 'CIP du garant',
            self::PhotoGarant => 'Photo complète du garant',
            self::DroitTaxi => 'Droit taxi (moto thermique client)',
            self::DroitTaxiElectrique => 'Droit taxi (moto électrique)',
            self::CarteGrise => 'Carte grise (moto thermique)',
            self::PhotoMotoThermiq => 'Photo de la moto Thermiq',
            self::PhotoVisite => 'Photo de visite à domicile',
            self::DocumentVisiteSigne => 'PV de visite signé (PDF)',
            self::PhotoRetrait => 'Photo de l\'état de la moto au retrait',
            self::ConventionVente => 'Convention de vente',
            self::CipAncienProprietaire => 'CIP de l\'ancien propriétaire',
            self::ContratLeasing => 'Contrat de leasing',
            self::BordereauRetrait => 'Bordereau de retrait moto thermique',
            self::AttestationMiseDisposition => 'Attestation de mise à disposition',
            self::BordereauLivraison => 'Bordereau de livraison',
            self::Autre => 'Autre document',
        };
    }

    /**
     * Whether PDF uploads/storage are allowed for this document type.
     */
    public function allowsPdf(): bool
    {
        return in_array($this, [
            self::DocumentVisiteSigne,
            self::ConventionVente,
            self::ContratLeasing,
            self::BordereauRetrait,
            self::AttestationMiseDisposition,
            self::BordereauLivraison,
            self::Autre,
        ], true);
    }

    public function isGeneratedContractualPdf(): bool
    {
        return in_array($this, [
            self::DocumentVisiteSigne,
            self::ContratLeasing,
            self::BordereauRetrait,
            self::AttestationMiseDisposition,
            self::BordereauLivraison,
        ], true);
    }
}
