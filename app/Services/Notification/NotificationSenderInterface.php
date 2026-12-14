<?php

namespace App\Services\Notification;

interface NotificationSenderInterface
{
    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function sendEmail(string $recipient, string $subject, string $body, array $context = []): array;

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function sendSms(string $recipient, string $message, array $context = []): array;

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function send(string $channel, string $recipient, ?string $subject, string $body, array $context = []): array;
}
