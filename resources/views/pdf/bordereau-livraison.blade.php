@extends('pdf._layout', ['title' => 'BORDEREAU DE LIVRAISON MOTO ÉLECTRIQUE — ' . $dossier->numero])

@section('content')
    <div class="section">
        <div class="section-title">Récapitulatif de livraison</div>
        <table>
            <tr>
                <td class="label">Dossier N°</td>
                <td><strong>{{ $dossier->numero }}</strong></td>
            </tr>
            <tr>
                <td class="label">Client réceptionnaire</td>
                <td>{{ $dossier->client?->nom_complet ?? '—' }} • Tél : {{ $dossier->client?->telephone ?? '—' }} • Adresse : {{ $dossier->client?->adresse ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Moto électrique livrée</td>
                <td>{{ $dossier->motoElectrique?->marque ?? 'SPIRO' }} {{ $dossier->motoElectrique?->modele ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">N° Châssis / Immatriculation</td>
                <td>Châssis : <strong>{{ $dossier->motoElectrique?->numero_chassis ?? '—' }}</strong> • Plaque : {{ $dossier->motoElectrique?->immatriculation ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Agent Livraison SOROC-P</td>
                <td>{{ $dossier->livraisonAgent?->name ?? 'Service Livraison' }} le {{ $dossier->livre_at?->format('d/m/Y à H:i') ?? $generatedAt->format('d/m/Y à H:i') }}</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <p>Le client reconnaît avoir reçu la moto électrique en parfait état de fonctionnement, accompagnée de ses accessoires et du droit taxi électrique enregistré au dossier.</p>
    </div>

    <div class="signatures">
        <div class="sig-box">
            <strong>Signature du Client (Réception conforme)</strong><br>
            @if (! empty($signatureClientDataUri))
                <img src="{{ $signatureClientDataUri }}" alt="Signature numérique client" style="max-height: 48px; margin-top: 4px;">
            @else
                <br>Date :
            @endif
        </div>
        <div class="sig-spacer"></div>
        <div class="sig-box">
            <strong>Agent Livraison SOROC-P</strong><br>
            @if (! empty($signatureAgentDataUri))
                <img src="{{ $signatureAgentDataUri }}" alt="Signature numérique de l'agent de livraison" style="max-height: 48px; margin-top: 4px;"><br>
            @endif
            Nom : {{ $dossier->livraisonAgent?->name ?? '' }}
        </div>
    </div>

    @include('pdf._qr_block')
@endsection
