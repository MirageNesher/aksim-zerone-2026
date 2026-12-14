<?php

namespace App\Services\Notification;

use App\Models\Notification;
use App\Services\Support\FakeIntegrationRunner;
use Illuminate\Support\Facades\Log;

class LogNotificationSender implements NotificationSenderInterface
{
    public function __construct(
        private readonly FakeIntegrationRunner $runner,
    ) {
    }

    public function sendEmail(string $recipient, string $subject, string $body, array $context = []): array
    {
        return $this->send(Notification::CHANNEL_EMAIL, $recipient, $subject, $body, $context);
    }

    public function sendSms(string $recipient, string $message, array $context = []): array
    {
        return $this->send(Notification::CHANNEL_SMS, $recipient, null, $message, $context);
    }

    public function send(string $channel, string $recipient, ?string $subject, string $body, array $context = []): array
    {
        $userId = isset($context['user_id']) ? (int) $context['user_id'] : null;
        $orderId = isset($context['order_id']) ? (int) $context['order_id'] : null;
        $type = isset($context['type']) ? (string) $context['type'] : 'general';
        $payload = isset($context['payload']) && is_array($context['payload']) ? $context['payload'] : null;

        $requestLog = [
            'channel' => $channel,
            'recipient' => $recipient,
            'subject' => $subject,
            'type' => $type,
        ];

        $result = $this->runner->run('notification', "send:{$channel}", $orderId, $requestLog, function () use ($channel, $recipient, $subject, $body, $userId, $orderId, $type, $payload) {
            $notification = Notification::create([
                'user_id' => $userId,
                'order_id' => $orderId,
                'channel' => $channel,
                'recipient' => $recipient,
                'subject' => $subject,
                'body' => $body,
                'type' => $type,
                'status' => Notification::STATUS_SENT,
                'sent_at' => now(),
                'payload' => $payload,
            ]);

            Log::info("[FakeNotification:{$channel}] To: {$recipient}" . ($subject ? " | Subject: {$subject}" : ''), [
                'notification_id' => $notification->id,
                'order_id' => $orderId,
                'type' => $type,
            ]);

            return [
                'success' => true,
                'http_code' => 200,
                'notification' => $notification,
                'message' => 'Уведомление записано в почтовый ящик.',
            ];
        });

        // При включённом режиме сбоя фиксируем failed-уведомление в таблице notifications без падения основного процесса
        if (! ($result['success'] ?? false) && ($result['error_mode'] ?? false)) {
            $notification = Notification::create([
                'user_id' => $userId,
                'order_id' => $orderId,
                'channel' => $channel,
                'recipient' => $recipient,
                'subject' => $subject,
                'body' => $body,
                'type' => $type,
                'status' => Notification::STATUS_FAILED,
                'payload' => array_merge($payload ?? [], ['error' => $result['message'] ?? 'Fake error mode']),
            ]);

            $result['notification'] = $notification;
        }

        return $result;
    }
}
