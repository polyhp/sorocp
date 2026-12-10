@extends('pdf._layout', ['title' => 'ATTESTATION DE MISE À DISPOSITION — ' . $dossier->numero])

@push('styles')
<style>
    body {
        font-size: 15px;
        line-height: 1.6;
        color: #111;
    }

    .intro {
        font-size: 16px;
        line-height: 1.7;
        margin-bottom: 22px;
        text-align: justify;
    }

    .section {
        margin-bottom: 24px;
    }

    .section-title {
        font-size: 17px;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #fff;
        background: #1f2937;
        padding: 8px 12px;
        margin-bottom: 0;
    }

    table.info {
        width: 100%;
        border-collapse: collapse;
        border: 1.5px solid #1f2937;
    }

    table.info td {
        border: 1px solid #6b7280;
        padding: 10px 12px;
        font-size: 15px;
        vertical-align: middle;
    }

    table.info td.label {
        width: 36%;
        background: #f3f4f6;
        font-weight: bold;
        color: #111827;
    }

    table.info td.value {
        font-size: 15px;
    }

    table.info td.value strong {
        font-size: 16px;
    }

    .signatures {
        margin-top: 40px;
        width: 100%;
    }

    .sig-box {
        display: inline-block;
        width: 46%;
        min-height: 110px;
        border: 1.5px solid #1f2937;
        padding: 10px 12px;
        font-size: 15px;
        vertical-align: top;
    }

    .sig-spacer {
        display: inline-block;
        width: 6%;
    }
</style>
@endpush

@section('content')
    <div class="intro">
        La société <strong>SOROC</strong> reconnaît avoir mis à disposition du conducteur ci-dessous
        la moto électrique identifiée ci-après dans le cadre du contrat de leasing
        n° <strong>{{ $dossier->numero }}</strong>.
    </div>

    {{-- BÉNÉFICIAIRE & CONTRAT --}}
    <div class="section">
        <div class="section-title">Bénéficiaire &amp; Contrat</div>
        <table class="info">
            <tr>
                <td class="label">Conducteur bénéficiaire</td>
                <td class="value"><strong>{{ $dossier->client?->nom_complet ?? '—' }}</strong></td>
            </tr>
            <tr>
                <td class="label">CIP</td>
                <td class="value">{{ $dossier->client?->cip ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Téléphone</td>
                <td class="value">{{ $dossier->client?->telephone ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Formule</td>
                <td class="value">{{ $dossier->contractType?->libelle ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Début du contrat</td>
                <td class="value">{{ $dossier->date_debut?->format('d/m/Y') ?? '—' }}</td>
            </tr>
        </table>
    </div>

    {{-- MOTO --}}
    <div class="section">
        <div class="section-title">Moto électrique mise à disposition</div>
        <table class="info">
            <tr>
                <td class="label">Marque</td>
                <td class="value">{{ $dossier->motoElectrique?->marque ?? 'SPIRO' }}</td>
            </tr>
            <tr>
                <td class="label">Modèle</td>
                <td class="value">{{ $dossier->motoElectrique?->modele ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Numéro de châssis</td>
                <td class="value"><strong>{{ $dossier->motoElectrique?->numero_chassis ?? '—' }}</strong></td>
            </tr>
            <tr>
                <td class="label">Immatriculation (plaque)</td>
                <td class="value"><strong>{{ $dossier->motoElectrique?->immatriculation ?? 'En cours' }}</strong></td>
            </tr>
            <tr>
                <td class="label">Numéro de moteur</td>
                <td class="value">{{ $dossier->motoElectrique?->numero_moteur ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Date de mise à disposition</td>
                <td class="value">{{ $dossier->livre_at?->format('d/m/Y à H:i') ?? $generatedAt->format('d/m/Y à H:i') }}</td>
            </tr>
        </table>
    </div>

    {{-- SIGNATURES --}}
    <div class="signatures">
        <div class="sig-box">
            <strong>Signature du Conducteur</strong><br>
            @if (! empty($signatureClientDataUri))
                <img src="{{ $signatureClientDataUri }}" alt="Signature numérique client" style="max-height: 60px; margin-top: 6px;">
            @else
                <br>Date :
            @endif
        </div>
        <div class="sig-spacer"></div>
        <div class="sig-box">
            <strong>Direction / Livraison SOROC-P</strong><br><br>
            @if (! empty($signatureAgentDataUri))
                <img src="{{ $signatureAgentDataUri }}" alt="Signature numérique de l'agent de livraison" style="max-height: 60px; margin-top: 6px;"><br>
            @endif
            Visa &amp; Cachet : {{ $dossier->livraisonAgent?->name ?? '' }}
        </div>
    </div>

    @include('pdf._qr_block')
@endsection