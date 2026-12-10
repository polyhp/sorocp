@if (! empty($qrCodeDataUri))
    <div style="margin-top: 16px; border: 1px solid #d1d5db; padding: 8px 10px; display: table; width: 100%; background: #f9fafb;">
        <div style="display: table-cell; width: 92px; vertical-align: middle;">
            <img src="{{ $qrCodeDataUri }}" alt="QR Code d'authenticité" style="width: 84px; height: 84px;">
        </div>
        <div style="display: table-cell; vertical-align: middle; font-size: 9.5px; color: #374151; padding-left: 10px;">
            <strong>Contrôle d'authenticité numérique</strong><br>
            Scannez ce QR code ou consultez :<br>
            <span style="font-family: monospace;">{{ $verificationUrl }}</span><br>
            Document v{{ $documentVersion ?? 1 }} • Dossier {{ $dossier->numero }}
        </div>
    </div>
@endif
