<?php

namespace App\Services;

use App\Contracts\UploadScannerInterface;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;

class SignatureUploadScanner implements UploadScannerInterface
{
    /**
     * EICAR test string + executable / script polyglot markers.
     *
     * @var array<int, string>
     */
    private const FORBIDDEN_SIGNATURES = [
        'X5O!P%@AP[4\PZX54(P^)7CC)7}$EICAR-STANDARD-ANTIVIRUS-TEST-FILE!$H+H*',
        '<?php',
        '<?=',
        '<script',
    ];

    public function scanOrFail(string $realPath, string $detectedMime): void
    {
        // Les photos (téléphone, galerie, scan image) sont ré-encodées et assainies par SecureDocumentStorage :
        // ne pas appliquer l'analyse de signatures / antivirus sur les fichiers image pour éviter les faux positifs.
        if (str_starts_with(strtolower($detectedMime), 'image/')) {
            return;
        }

        $handle = @fopen($realPath, 'rb');
        if (! is_resource($handle)) {
            throw ValidationException::withMessages([
                'file' => 'Impossible de lire le fichier téléversé pour analyse de sécurité.',
            ]);
        }

        $header = (string) fread($handle, 4096);
        fclose($handle);

        // Bloquer les binaires ELF / Windows PE (MZ)
        if (str_starts_with($header, "\x7fELF") || str_starts_with($header, 'MZ')) {
            throw ValidationException::withMessages([
                'file' => 'Fichier rejeté par l\'analyse antivirus (binaire exécutable interdit).',
            ]);
        }

        $fullContent = file_get_contents($realPath);
        if (! is_string($fullContent)) {
            throw ValidationException::withMessages([
                'file' => 'Impossible d\'analyser le fichier téléversé.',
            ]);
        }

        $lower = strtolower($fullContent);

        foreach (self::FORBIDDEN_SIGNATURES as $sig) {
            if (str_contains($fullContent, $sig) || str_contains($lower, strtolower($sig))) {
                throw ValidationException::withMessages([
                    'file' => 'Fichier rejeté par l\'analyse antivirus (signature suspecte détectée).',
                ]);
            }
        }

        // Pour les PDF : interdire les scripts actifs (/JavaScript, /JS, /Launch, /RichMedia)
        if ($detectedMime === 'application/pdf') {
            foreach (['/javascript', '/js ', '/js(', '/launch', '/richmedia'] as $dangerToken) {
                if (str_contains($lower, $dangerToken)) {
                    throw ValidationException::withMessages([
                        'file' => 'PDF rejeté par l\'analyse de sécurité (action active ou JavaScript intégré interdit).',
                    ]);
                }
            }
        }

        if (config('soroc.security.clamav_enabled', false)) {
            $this->runClamAv($realPath);
        }
    }

    private function runClamAv(string $realPath): void
    {
        $binary = is_executable('/usr/bin/clamdscan') ? '/usr/bin/clamdscan' : '/usr/bin/clamscan';
        if (! is_executable($binary)) {
            return;
        }

        $process = new Process([$binary, '--no-summary', $realPath]);
        $process->setTimeout(20);
        $process->run();

        // Code 1 = virus trouvé ; Code 0 = sain ; Code 2 = erreur daemon (log sans bloquer ou fail-closed selon config)
        if ($process->getExitCode() === 1) {
            throw ValidationException::withMessages([
                'file' => 'Fichier bloqué par ClamAV : menace détectée.',
            ]);
        }
    }
}
