@extends('pdf._layout', ['title' => 'LISTE FILTRÉE DES MOTOS Thermique REPRISES / INSCRITES'])

@section('content')
    <p style="font-size:10px; color:#4b5563; margin-bottom:10px;">
        <strong>Total :</strong> {{ $motos->count() }} moto(s) Thermique
        @if (! empty($filterSummary))
            • <strong>Filtres :</strong> {{ $filterSummary }}
        @endif
    </p>

    <table>
        <thead>
            <tr>
                <th>Immatriculation</th>
                <th>N° Châssis</th>
                <th>Modèle</th>
                <th>Acquisition</th>
                <th>Client / Dossier</th>
                <th>Statut dossier</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($motos as $moto)
                <tr>
                    <td><strong>{{ $moto->immatriculation }}</strong></td>
                    <td>{{ $moto->numero_chassis ?? '—' }}</td>
                    <td>{{ $moto->modele }}</td>
                    <td>{{ $moto->etatAcquisitionLabel() }}</td>
                    <td>
                        {{ $moto->dossier?->numero ?? '—' }} — {{ $moto->client?->nom_complet ?? '—' }}
                    </td>
                    <td>{{ $moto->dossier?->statut?->shortLabel() ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align:center; color:#6b7280;">Aucune moto Thermique trouvée.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection
