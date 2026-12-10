<?php

namespace App\Contracts;

interface UploadScannerInterface
{
    /**
     * Inspect an uploaded file on disk before persistence.
     * Throw ValidationException if suspicious or malicious content is detected.
     */
    public function scanOrFail(string $realPath, string $detectedMime): void;
}
