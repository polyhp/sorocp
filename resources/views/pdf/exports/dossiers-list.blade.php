@extends('pdf._layout', ['title' => $title ?? 'LISTE FILTRÉE DES DOSSIERS CLIENTS'])

@section('content')
    <p style="font-size:10px; color:#4b5563; margin-bottom:10px;">
        <strong>Total :</strong> {{ $dossiers->count() }} dossier(s)
        @if (! empty($filterSummary))
            • <strong>Filtres :</strong> {{ $filterSummary }}
        @endif
    </p>

    <table>
        <thead>
            <tr>
                <th>N° Dossier</th>
                <th>Client &amp; Tél</th>
                <th>Moto Thermique (Plaque / Châssis)</th>
                <th>Moto Électrique</th>
                <th>Formule</th>
                <th>Statut</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($dossiers as $item)
                <tr>
                    <td><strong>{{ $item->numero }}</strong></td>
                    <td>
                        {{ $item->client?->nom_complet ?? 'Brouillon' }}<br>
                        <span style="color:#4b5563;">{{ $item->client?->telephone ?? '—' }}</span>
                    </td>
                    <td>
                        {{ $item->motoThermiq?->immatriculation ?? '—' }}<br>
                        <span style="color:#4b5563;">{{ $item->motoThermiq?->numero_chassis ?? '—' }}</span>
                    </td>
                    <td>{{ $item->motoElectrique?->numero_chassis ?? 'Non attribuée' }}</td>
                    <td>{{ $item->contractType?->libelle ?? '—' }}</td>
                    <td><span class="badge">{{ $item->statut->shortLabel() }}</span></td>
                    <td>{{ $item->created_at?->format('d/m/Y') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align:center; color:#6b7280;">Aucun dossier correspondant aux filtres.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection
