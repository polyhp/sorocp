<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>{{ $title ?? 'Document SOROC-P' }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111827; line-height: 1.45; margin: 24px; }
        .header { border-bottom: 2px solid #005235; padding-bottom: 10px; margin-bottom: 18px; display: table; width: 100%; }
        .header-left { display: table-cell; vertical-align: middle; }
        .header-right { display: table-cell; vertical-align: middle; text-align: right; font-size: 10px; color: #4b5563; }
        .brand { font-size: 18px; font-weight: bold; color: #005235; letter-spacing: 0.5px; }
        .subtitle { font-size: 10px; color: #007040; margin-top: 2px; }
        .doc-title { background: #e7f5ec; color: #005235; border-left: 4px solid #005235; padding: 8px 12px; font-size: 14px; font-weight: bold; margin-bottom: 16px; }
        .section { margin-bottom: 14px; }
        .section-title { font-size: 11px; font-weight: bold; text-transform: uppercase; color: #005235; border-bottom: 1px solid #d1d5db; padding-bottom: 3px; margin-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background: #f1f5f3; font-weight: bold; font-size: 10px; color: #003824; }
        .label { color: #4b5563; font-weight: bold; width: 32%; background: #f9fafb; }
        .signatures { margin-top: 28px; display: table; width: 100%; }
        .sig-box { display: table-cell; width: 48%; border: 1px dashed #9ca3af; padding: 10px 12px; height: 74px; vertical-align: top; font-size: 10px; }
        .sig-spacer { display: table-cell; width: 4%; }
        .footer { position: fixed; bottom: 0; left: 0; right: 0; text-align: center; font-size: 9px; color: #6b7280; border-top: 1px solid #e5e7eb; padding-top: 4px; }
        .badge { display: inline-block; padding: 2px 6px; border-radius: 4px; font-size: 9px; font-weight: bold; background: #e7f5ec; color: #005235; }
    </style>
    @stack('styles')
</head>
<body>
    @php
        $logoPath = public_path('images/logo.jpeg');
        $logoDataUri = null;
        if (is_file($logoPath)) {
            $mime = @mime_content_type($logoPath) ?: 'image/jpeg';
            $logoDataUri = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($logoPath));
        }
    @endphp
    <div class="header">
        @if ($logoDataUri)
            <div style="display: table-cell; width: 54px; vertical-align: middle; padding-right: 10px;">
                <img src="{{ $logoDataUri }}" alt="Logo SOROC-P" style="width: 46px; height: 46px; object-fit: contain; border-radius: 6px;">
            </div>
        @endif
        <div class="header-left">
            <div class="brand">SOROC — PROJET SOROC-P</div>
            <div class="subtitle">Mobilité électrique durable pour taxis-motos au Bénin</div>
        </div>
        <div class="header-right">
            République du Bénin<br>
            Édité le {{ $generatedAt->format('d/m/Y à H:i') }}
        </div>
    </div>

    <div class="doc-title">{{ $title ?? 'Document officiel' }}</div>

    @yield('content')

    <div class="footer">
        SOROC-P • Document officiel généré automatiquement • Dossier {{ $dossier->numero ?? '' }}
    </div>
</body>
</html>
