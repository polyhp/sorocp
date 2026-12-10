@extends('pdf._layout', ['title' => 'DOSSIER CLIENT COMPLET — ' . $dossier->numero])

@section('content')
    <div class="section">
        <div class="section-title">Fiche récapitulative pour impression</div>
        <table>
            <tr>
                <td class="label">Dossier N° / Contrat</td>
                <td><strong>{{ $dossier->numero }}</strong> {{ $dossier->numero_contrat ? '• Contrat '.$dossier->numero_contrat : '' }}</td>
            </tr>
            <tr>
                <td class="label">Client</td>
                <td>{{ $dossier->client?->nom_complet ?? '—' }} • Tél : {{ $dossier->client?->telephone ?? '—' }} • CIP : {{ $dossier->client?->cip ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Moto Thermique</td>
                <td>{{ $dossier->motoThermiq?->modele ?? '—' }} • Plaque : {{ $dossier->motoThermiq?->immatriculation ?? '—' }} • Châssis : {{ $dossier->motoThermiq?->numero_chassis ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Moto électrique</td>
                <td>{{ $dossier->motoElectrique ? $dossier->motoElectrique->marque.' '.$dossier->motoElectrique->modele.' ('.$dossier->motoElectrique->numero_chassis.')' : 'Non attribuée' }}</td>
            </tr>
            <tr>
                <td class="label">Pièces incluses ({{ $dossier->activeDocuments->count() }})</td>
                <td>
                    @foreach ($dossier->activeDocuments as $doc)
                        • {{ $doc->type->label() }} (v{{ $doc->version }})<br>
                    @endforeach
                </td>
            </tr>
        </table>
    </div>
@endsection
