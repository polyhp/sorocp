<?php

namespace App\Contracts;

interface MessagingNotifierInterface
{
    /**
     * Send an external notification (WhatsApp / SMS) via a swappable provider.
     *
     * @param  array<string, mixed>  $context
     */
    public function sendMessage(string $phoneNumber, string $message, array $context = []): bool;
}
