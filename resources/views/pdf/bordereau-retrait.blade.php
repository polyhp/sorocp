@extends('pdf._layout', ['title' => 'BORDEREAU DE RETRAIT MOTO ThermiqUE — ' . $dossier->numero])

@section('content')
    <div class="section">
        <div class="section-title">Identification du client et du véhicule repris</div>
        <table>
            <tr>
                <td class="label">Dossier N°</td>
                <td><strong>{{ $dossier->numero }}</strong></td>
            </tr>
            <tr>
                <td class="label">Client propriétaire</td>
                <td>{{ $dossier->client?->nom_complet ?? '—' }} • Tél : {{ $dossier->client?->telephone ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Modèle moto Thermique</td>
                <td>{{ $dossier->motoThermiq?->modele ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Immatriculation (plaque)</td>
                <td><strong>{{ $dossier->motoThermiq?->immatriculation ?? '—' }}</strong></td>
            </tr>
            <tr>
                <td class="label">Numéro de châssis</td>
                <td><strong>{{ $dossier->motoThermiq?->numero_chassis ?? '—' }}</strong></td>
            </tr>
            <tr>
                <td class="label">Date et responsable du retrait</td>
                <td>Retirée le {{ $dossier->retrait_at?->format('d/m/Y à H:i') ?? $generatedAt->format('d/m/Y à H:i') }} par {{ $dossier->retraitAgent?->name ?? 'Service Retrait SOROC-P' }}</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <p>Les informations (plaque, numéro de châssis et carte grise) ont été vérifiées conformes lors de la remise physique de la moto Thermique au parc SOROC.</p>
    </div>

    <div class="signatures">
        <div class="sig-box">
            <strong>Le Client</strong><br>
            @if (! empty($signatureClientDataUri))
                <img src="{{ $signatureClientDataUri }}" alt="Signature numérique client" style="max-height: 48px; margin-top: 4px;">
            @else
                <br>Signature :
            @endif
        </div>
        <div class="sig-spacer"></div>
        <div class="sig-box">
            <strong>Agent Retrait SOROC-P</strong><br>
            @if (! empty($signatureAgentDataUri))
                <img src="{{ $signatureAgentDataUri }}" alt="Signature numérique de l'agent de retrait" style="max-height: 48px; margin-top: 4px;"><br>
            @endif
            Nom : {{ $dossier->retraitAgent?->name ?? '' }}
        </div>
    </div>

    @include('pdf._qr_block')
@endsection
