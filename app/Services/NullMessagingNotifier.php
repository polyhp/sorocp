<?php

namespace App\Services;

use App\Contracts\MessagingNotifierInterface;
use Illuminate\Support\Facades\Log;

class NullMessagingNotifier implements MessagingNotifierInterface
{
    /**
     * Log outbound WhatsApp/SMS notifications when no external provider driver is active.
     *
     * @param  array<string, mixed>  $context
     */
    public function sendMessage(string $phoneNumber, string $message, array $context = []): bool
    {
        $cleanPhone = trim($phoneNumber);
        if ($cleanPhone === '') {
            return false;
        }

        Log::info('SOROC messaging gateway (WhatsApp/SMS stub)', [
            'phone' => $cleanPhone,
            'message' => $message,
            'context' => $context,
        ]);

        return true;
    }
}
