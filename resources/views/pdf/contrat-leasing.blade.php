@extends('pdf._layout', ['title' => 'CONTRAT DE LEASING MOTO ÉLECTRIQUE — ' . $dossier->numero])

@section('content')
    <div class="section">
        <div class="section-title">1. Identification du contrat &amp; des parties</div>
        <table>
            <tr>
                <td class="label">N° Contrat / Dossier</td>
                <td><strong>{{ $contractNumber ?? $dossier->numero }}</strong> (Dossier {{ $dossier->numero }} • v{{ $documentVersion ?? 1 }})</td>
            </tr>
            <tr>
                <td class="label">Bénéficiaire (Client)</td>
                <td>{{ $dossier->client?->nom_complet ?? '—' }} • Tél : {{ $dossier->client?->telephone ?? '—' }} • CIP : {{ $dossier->client?->cip ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Adresse &amp; Droit taxi</td>
                <td>{{ $dossier->client?->adresse ?? '—' }} • N° Droit taxi : {{ $dossier->client?->numero_droit_taxi ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Garant solidaire</td>
                <td>{{ $dossier->garant?->nom_complet ?? '—' }} ({{ $dossier->garant?->lien_avec_client ?? '—' }}) • Tél : {{ $dossier->garant?->telephone ?? '—' }} • CIP : {{ $dossier->garant?->cip ?? '—' }}</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">2. Moto Thermique engagée en reprise</div>
        <table>
            <tr>
                <td class="label">Modèle / Immatriculation</td>
                <td>{{ $dossier->motoThermiq?->modele ?? '—' }} — Plaque : <strong>{{ $dossier->motoThermiq?->immatriculation ?? '—' }}</strong></td>
            </tr>
            <tr>
                <td class="label">Numéro de châssis</td>
                <td><strong>{{ $dossier->motoThermiq?->numero_chassis ?? '—' }}</strong> • État : {{ $dossier->motoThermiq?->etatAcquisitionLabel() ?? '—' }}</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">3. Conditions financières et durée du contrat</div>
        <table>
            <tr>
                <td class="label">Formule de leasing</td>
                <td>{{ $dossier->contractType?->libelle ?? '—' }} ({{ $dossier->contractType?->jours_payants ?? 0 }} jours payants, hors dimanches)</td>
            </tr>
            <tr>
                <td class="label">Redevance journalière figée</td>
                <td><strong>{{ number_format((int) $dossier->prix_journalier_fige, 0, ',', ' ') }} FCFA / jour</strong></td>
            </tr>
            <tr>
                <td class="label">Montant total estimé / Acompte</td>
                <td>{{ number_format((int) $dossier->montant_total, 0, ',', ' ') }} FCFA • Acompte versé : {{ number_format((int) $dossier->acompte, 0, ',', ' ') }} FCFA</td>
            </tr>
            <tr>
                <td class="label">Dates du contrat</td>
                <td>Signature : {{ $dossier->date_signature?->format('d/m/Y') ?? '—' }} • Début : {{ $dossier->date_debut?->format('d/m/Y') ?? '—' }} • Fin estimée : {{ $dossier->date_fin_estimee?->format('d/m/Y') ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Validé par</td>
                <td>{{ $dossier->validateur?->name ?? 'Validation SOROC-P' }} le {{ $dossier->valide_at?->format('d/m/Y à H:i') ?? '—' }}</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">4. Localisation déclarée &amp; contrôle terrain</div>
        <table>
            <tr>
                <td class="label">Domicile client</td>
                <td>
                    {{ $dossier->client?->localisation?->point_de_repere ?? $dossier->client?->adresse ?? '—' }}
                    @if ($dossier->client?->localisation)
                        ({{ collect([$dossier->client->localisation->quartier, $dossier->client->localisation->commune])->filter()->implode(', ') }} • {{ number_format($dossier->client->localisation->latitude, 6) }}, {{ number_format($dossier->client->localisation->longitude, 6) }})
                    @endif
                </td>
            </tr>
            <tr>
                <td class="label">Domicile garant</td>
                <td>
                    {{ $dossier->garant?->localisation?->point_de_repere ?? $dossier->garant?->adresse ?? '—' }}
                    @if ($dossier->garant?->localisation)
                        ({{ collect([$dossier->garant->localisation->quartier, $dossier->garant->localisation->commune])->filter()->implode(', ') }})
                    @endif
                </td>
            </tr>
            @if ($visiteAvis ?? null)
                <tr>
                    <td class="label">Visite terrain GPS</td>
                    <td>
                        Écart mesuré : <strong>{{ $visiteAvis->distance_ecart_metres !== null ? $visiteAvis->distance_ecart_metres . ' m' : 'Non mesuré' }}</strong>
                        @if ($visiteAvis->gps_visite_lat && $visiteAvis->gps_visite_lng)
                            • {{ number_format($visiteAvis->gps_visite_lat, 6) }}, {{ number_format($visiteAvis->gps_visite_lng, 6) }}
                        @endif
                    </td>
                </tr>
            @endif
        </table>

        @if (! empty($staticMapDataUri))
            <div style="text-align: center; margin-top: 8px;">
                <img src="{{ $staticMapDataUri }}" alt="Carte de localisation client, garant et visite" style="max-width: 100%; border: 1px solid #d1d5db;">
            </div>
        @endif
    </div>

    <div class="section">
        <p>Le bénéficiaire s'engage à respecter l'échéancier journalier (du lundi au samedi, hors dimanches) et à entretenir le matériel selon les prescriptions SOROC.</p>
    </div>

    <div class="signatures">
        <div class="sig-box"><strong>Signature du Client (Bénéficiaire)</strong><br><br>Date et mention « Lu et approuvé » :</div>
        <div class="sig-spacer"></div>
        <div class="sig-box"><strong>Signature du Garant &amp; Cachet SOROC</strong><br><br>Date :</div>
    </div>

    @if (! empty($qrCodeDataUri))
        <div style="margin-top: 16px; border: 1px solid #d1d5db; padding: 8px 10px; display: table; width: 100%; background: #f9fafb;">
            <div style="display: table-cell; width: 92px; vertical-align: middle;">
                <img src="{{ $qrCodeDataUri }}" alt="QR Code d'authenticité" style="width: 84px; height: 84px;">
            </div>
            <div style="display: table-cell; vertical-align: middle; font-size: 9.5px; color: #374151; padding-left: 10px;">
                <strong>Contrôle d'authenticité numérique</strong><br>
                Scannez ce QR code ou consultez :<br>
                <span style="font-family: monospace;">{{ $verificationUrl }}</span><br>
                Contrat N° <strong>{{ $contractNumber ?? $dossier->numero }}</strong> • Version v{{ $documentVersion ?? 1 }}
            </div>
        </div>
    @endif
@endsection
