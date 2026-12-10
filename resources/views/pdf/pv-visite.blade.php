@extends('pdf._layout', ['title' => 'PROCÈS-VERBAL DE VISITE À DOMICILE — ' . $dossier->numero])

@push('styles')
    <style>
        @page { margin: 11mm 14mm; }
        body { margin: 0; font-size: 9.5px; line-height: 1.28; }
        .header { margin-bottom: 8px; padding-bottom: 6px; }
        .brand { font-size: 15px; }
        .doc-title { padding: 5px 10px; font-size: 11.5px; margin-bottom: 8px; }
        .section { margin-bottom: 7px; }
        .section-title { font-size: 9.5px; margin-bottom: 4px; padding-bottom: 2px; }
        table { margin-bottom: 4px; }
        th, td { padding: 3.5px 6px; }
        .footer { font-size: 8.5px; }
    </style>
@endpush

@section('content')
    @php
        $checklist = is_array($visiteAvis?->checklist) ? $visiteAvis->checklist : [];
        $checkItems = [
            'domicile_verifie' => 'Domicile physique identifié et conforme',
            'garant_joignable' => 'Domicile du garant identifié',
            'activite_taxi' => 'Activité taxi-moto confirmée',
            'voisinage_confirme' => 'Confirmation du domicile par le voisinage',
            'moto_thermiq_presente' => 'Moto thermique inspectée et en marche',
        ];

        $clientLoc = $dossier->client?->localisation;
        $garantLoc = $dossier->garant?->localisation;

        $codeMapClient = $checklist['code_unique_map_client']
            ?? ($clientLoc && $clientLoc->latitude !== null && $clientLoc->longitude !== null
                ? \App\Support\PlusCode::encode((float) $clientLoc->latitude, (float) $clientLoc->longitude)
                : ($visiteAvis?->gps_visite_lat !== null && $visiteAvis?->gps_visite_lng !== null
                    ? \App\Support\PlusCode::encode((float) $visiteAvis->gps_visite_lat, (float) $visiteAvis->gps_visite_lng)
                    : null));

        $codeMapGarant = $checklist['code_unique_map_garant']
            ?? ($garantLoc && $garantLoc->latitude !== null && $garantLoc->longitude !== null
                ? \App\Support\PlusCode::encode((float) $garantLoc->latitude, (float) $garantLoc->longitude)
                : null);

        $clientAdresse = $dossier->client?->adresse ?: '—';
        $garantAdresse = $dossier->garant?->meme_adresse_client
            ? ($dossier->client?->adresse ?: 'Même adresse que le client')
            : ($dossier->garant?->adresse ?: '—');
    @endphp

    <div class="section">
        <div class="section-title">1. Identification du dossier et des parties</div>
        <table>
            <tr>
                <td class="label">Dossier N°</td>
                <td><strong>{{ $dossier->numero }}</strong> • Date de visite : {{ ($visiteAvis?->created_at ?? $generatedAt)->format('d/m/Y à H:i') }}</td>
            </tr>
            <tr>
                <td class="label">Client</td>
                <td>{{ $dossier->client?->nom_complet ?? '—' }} • Tél : {{ $dossier->client?->telephone ?? '—' }} • CIP : {{ $dossier->client?->cip ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Domicile client</td>
                <td>
                    {{ $clientAdresse }}
                    @if ($codeMapClient)
                        • <strong>Code Map :</strong> <span style="font-family: monospace;">{{ $codeMapClient }}</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="label">Garant</td>
                <td>{{ $dossier->garant?->nom_complet ?? '—' }} • Tél : {{ $dossier->garant?->telephone ?? '—' }} • Lien : {{ $dossier->garant?->lien_avec_client ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Domicile garant</td>
                <td>
                    {{ $garantAdresse }}
                    @if ($codeMapGarant)
                        • <strong>Code Map :</strong> <span style="font-family: monospace;">{{ $codeMapGarant }}</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="label">Agent de visite</td>
                <td>{{ $visiteAvis?->user?->name ?? $dossier->visiteAgent?->name ?? 'Agent Visite SOROC-P' }}</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">2. Récapitulatif du checking terrain</div>
        <table>
            <thead>
                <tr>
                    <th style="width: 75%;">Point de contrôle</th>
                    <th style="width: 25%;">Résultat</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($checkItems as $key => $label)
                    @php $checked = ! empty($checklist[$key]); @endphp
                    <tr>
                        <td>{{ $label }}</td>
                        <td>
                            <span class="badge" style="{{ $checked ? '' : 'background:#fee2e2; color:#991b1b;' }}">
                                {{ $checked ? 'OUI — Vérifié' : 'NON' }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="section">
        <div class="section-title">3. Compte rendu et avis de visite</div>
        <table>
            @if ($visiteAvis?->note)
                <tr>
                    <td class="label">Note globale</td>
                    <td><strong>{{ $visiteAvis->note }} / 5</strong></td>
                </tr>
            @endif
            @if ($visiteAvis?->distance_ecart_metres !== null)
                <tr>
                    <td class="label">Écart GPS mesuré</td>
                    <td>{{ $visiteAvis->distance_ecart_metres }} m @if ($visiteAvis->commentaire_ecart) — {{ $visiteAvis->commentaire_ecart }} @endif</td>
                </tr>
            @endif
            <tr>
                <td class="label">Avis de l'agent</td>
                <td>{{ $visiteAvis?->contenu ?? 'Visite effectuée.' }}</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">4. Signatures des parties</div>
        <table style="width: 100%; border-collapse: separate; border-spacing: 6px 0;">
            <tr>
                <td style="width: 33%; border: 1px dashed #9ca3af; padding: 6px; height: 64px; vertical-align: top; font-size: 9px;">
                    <strong>Agent de visite</strong><br>
                    <span style="color:#4b5563;">{{ $visiteAvis?->user?->name ?? $dossier->visiteAgent?->name ?? '' }}</span><br>
                    @if (! empty($signatureAgentDataUri))
                        <img src="{{ $signatureAgentDataUri }}" alt="Signature agent" style="max-height: 38px; margin-top: 2px;">
                    @endif
                </td>
                <td style="width: 33%; border: 1px dashed #9ca3af; padding: 6px; height: 64px; vertical-align: top; font-size: 9px;">
                    <strong>Le Client</strong><br>
                    <span style="color:#4b5563;">{{ $dossier->client?->nom_complet ?? '' }}</span><br>
                    @if (! empty($signatureClientDataUri))
                        <img src="{{ $signatureClientDataUri }}" alt="Signature client" style="max-height: 38px; margin-top: 2px;">
                    @endif
                </td>
                <td style="width: 33%; border: 1px dashed #9ca3af; padding: 6px; height: 64px; vertical-align: top; font-size: 9px;">
                    <strong>Le Garant</strong><br>
                    <span style="color:#4b5563;">{{ $dossier->garant?->nom_complet ?? '' }}</span><br>
                    @if (! empty($signatureGarantDataUri))
                        <img src="{{ $signatureGarantDataUri }}" alt="Signature garant" style="max-height: 38px; margin-top: 2px;">
                    @endif
                </td>
            </tr>
        </table>
    </div>

    @if (! empty($qrCodeDataUri))
        <div style="margin-top: 6px; border: 1px solid #d1d5db; padding: 5px 8px; display: table; width: 100%; background: #f9fafb;">
            <div style="display: table-cell; width: 64px; vertical-align: middle;">
                <img src="{{ $qrCodeDataUri }}" alt="QR Code d'authenticité" style="width: 56px; height: 56px;">
            </div>
            <div style="display: table-cell; vertical-align: middle; font-size: 8.5px; color: #374151; padding-left: 8px;">
                <strong>Contrôle d'authenticité numérique</strong><br>
                Scannez ce QR code ou consultez : <span style="font-family: monospace;">{{ $verificationUrl }}</span><br>
                Document v{{ $documentVersion ?? 1 }} • Dossier {{ $dossier->numero }}
            </div>
        </div>
    @endif
@endsection
