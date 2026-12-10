@extends('pdf._layout', ['title' => $title ?? 'Export SOROC-P'])

@section('content')
    <div class="section">
        <p style="font-size: 10px; color: #374151; margin-bottom: 10px;">
            <strong>Critères appliqués :</strong> {{ $filterSummary ?? 'Tous les enregistrements' }} •
            <strong>Total :</strong> {{ count($rows ?? []) }} ligne(s)
        </p>

        <table>
            <thead>
                <tr>
                    @foreach ($headers as $head)
                        <th>{{ $head }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        @foreach ($row as $cell)
                            <td>{{ $cell }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($headers) }}" style="text-align: center; color: #6b7280;">
                            Aucune donnée correspondant à ces filtres.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
