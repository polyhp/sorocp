@extends('pdf._layout', ['title' => 'ÉTAT DU PARC DES MOTOS ÉLECTRIQUES SOROC-P'])

@section('content')
    <p style="font-size:10px; color:#4b5563; margin-bottom:10px;">
        <strong>Total :</strong> {{ $motos->count() }} moto(s) électrique(s)
        @if (! empty($filterSummary))
            • <strong>Filtres :</strong> {{ $filterSummary }}
        @endif
    </p>

    <table>
        <thead>
            <tr>
                <th>Marque / Modèle</th>
                <th>N° Châssis</th>
                <th>N° Moteur</th>
                <th>Immatriculation</th>
                <th>Statut stock</th>
                <th>Dossier / Client attribué</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($motos as $moto)
                <tr>
                    <td>{{ $moto->marque }} — {{ $moto->modele }}</td>
                    <td><strong>{{ $moto->numero_chassis }}</strong></td>
                    <td>{{ $moto->numero_moteur ?? '—' }}</td>
                    <td>{{ $moto->immatriculation ?? '—' }}</td>
                    <td><span class="badge">{{ $moto->statut->label() }}</span></td>
                    <td>
                        @if ($moto->dossier)
                            {{ $moto->dossier->numero }} ({{ $moto->dossier->client?->nom_complet ?? '—' }})
                        @else
                            Disponible en stock
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align:center; color:#6b7280;">Aucune moto électrique correspondante.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection
