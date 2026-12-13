<?php

namespace App\Services\Support;

use App\Models\IntegrationLog;
use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Throwable;

class FakeIntegrationRunner
{
    public function isErrorModeEnabled(): bool
    {
        if ((bool) config('mebelshop.fake_error_mode', false)) {
            return true;
        }

        try {
            if (Schema::hasTable('settings')) {
                $dbValue = Setting::where('key', 'fake_services_error_mode')->value('value');
                if ($dbValue !== null) {
                    return filter_var($dbValue, FILTER_VALIDATE_BOOLEAN);
                }
            }
        } catch (Throwable) {
            // Игнорируем ошибки чтения настроек при отсутствии таблицы/соединения
        }

        return false;
    }

    /**
     * Выполняет вызов фейк-сервиса с имитацией задержки 1-2 с,
     * поддержкой FAKE_SERVICES_ERROR_MODE и обязательным логированием в integration_logs.
     *
     * @param  array<string, mixed>  $requestPayload
     * @param  callable(): array<string, mixed>  $callback
     * @return array<string, mixed>
     */
    public function run(
        string $service,
        string $action,
        ?int $orderId,
        array $requestPayload,
        callable $callback,
        bool $respectErrorMode = true
    ): array {
        $startedAt = hrtime(true);

        $this->simulateDelay();

        if ($respectErrorMode && $this->isErrorModeEnabled()) {
            $response = [
                'success' => false,
                'error_mode' => true,
                'message' => "Сервис «{$service}» временно недоступен (режим имитации сбоев FAKE_SERVICES_ERROR_MODE=true).",
            ];

            $this->log(
                service: $service,
                action: $action,
                orderId: $orderId,
                requestPayload: $requestPayload,
                responsePayload: $response,
                status: IntegrationLog::STATUS_ERROR,
                httpCode: 503,
                durationMs: $this->elapsedMs($startedAt),
                errorMessage: $response['message'],
            );

            return $response;
        }

        try {
            $result = $callback();
            $success = (bool) ($result['success'] ?? true);
            $httpCode = (int) ($result['http_code'] ?? ($success ? 200 : 422));
            $errorMessage = $success ? null : ($result['message'] ?? 'Ошибка внешнего сервиса');

            $this->log(
                service: $service,
                action: $action,
                orderId: $orderId,
                requestPayload: $requestPayload,
                responsePayload: $this->sanitizeForLog($result),
                status: $success ? IntegrationLog::STATUS_SUCCESS : IntegrationLog::STATUS_ERROR,
                httpCode: $httpCode,
                durationMs: $this->elapsedMs($startedAt),
                errorMessage: $errorMessage,
            );

            return $result;
        } catch (Throwable $e) {
            $response = [
                'success' => false,
                'message' => $e->getMessage(),
            ];

            $this->log(
                service: $service,
                action: $action,
                orderId: $orderId,
                requestPayload: $requestPayload,
                responsePayload: $response,
                status: IntegrationLog::STATUS_ERROR,
                httpCode: 500,
                durationMs: $this->elapsedMs($startedAt),
                errorMessage: $e->getMessage(),
            );

            return $response;
        }
    }

    private function simulateDelay(): void
    {
        if (! (bool) config('mebelshop.fake_delay_enabled', true)) {
            return;
        }

        $minMs = max(0, (int) config('mebelshop.fake_delay_min_ms', 1000));
        $maxMs = max($minMs, (int) config('mebelshop.fake_delay_max_ms', 2000));

        if ($maxMs > 0) {
            usleep(random_int($minMs * 1000, $maxMs * 1000));
        }
    }

    private function elapsedMs(int $startedAt): int
    {
        return (int) max(1, round((hrtime(true) - $startedAt) / 1_000_000));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function sanitizeForLog(array $data): array
    {
        $sanitized = [];
        foreach ($data as $key => $value) {
            if (is_object($value) && method_exists($value, 'getKey')) {
                $sanitized[$key . '_id'] = $value->getKey();
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }

    /**
     * @param  array<string, mixed>  $requestPayload
     * @param  array<string, mixed>  $responsePayload
     */
    private function log(
        string $service,
        string $action,
        ?int $orderId,
        array $requestPayload,
        array $responsePayload,
        string $status,
        int $httpCode,
        int $durationMs,
        ?string $errorMessage
    ): void {
        try {
            IntegrationLog::create([
                'service' => $service,
                'action' => $action,
                'order_id' => $orderId,
                'request_payload' => $requestPayload,
                'response_payload' => $responsePayload,
                'status' => $status,
                'http_code' => $httpCode,
                'duration_ms' => $durationMs,
                'error_message' => $errorMessage,
            ]);
        } catch (Throwable) {
            // Логирование не должно ломать основной поток выполнения
        }
    }
}
