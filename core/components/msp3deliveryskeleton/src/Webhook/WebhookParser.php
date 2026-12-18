<?php

declare(strict_types=1);

namespace Ibochkarev\Msp3DeliverySkeleton\Webhook;

use Ibochkarev\Msp3DeliverySkeleton\Api\Signature;
use Ibochkarev\Msp3DeliverySkeleton\Service\SafeLogger;
use Ibochkarev\Msp3DeliverySkeleton\Service\StatusMap;
use Ibochkarev\Msp3DeliverySkeleton\Service\ScalarValue;
use MiniShop3\Controllers\Delivery\ShipmentWebhookEvent;

final class WebhookParser
{
    public function __construct(
        private readonly Signature $signature,
        private readonly SafeLogger $logger = new SafeLogger(),
        private readonly StatusMap $statusMap = new StatusMap(),
    ) {
    }

    /**
     * @param array<string, string> $headers
     */
    public function verify(string $rawBody, array $headers): bool
    {
        return $this->signature->verifyWebhook($rawBody, $headers);
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, string> $headers
     */
    public function parse(array $payload, array $headers): ?ShipmentWebhookEvent
    {
        unset($headers);
        // PROVIDER: parse webhook
        $status = $this->statusMap->map((string) ($payload['status'] ?? $payload['event'] ?? ''));
        if ($status === null) {
            $this->logger->debug('Webhook status not mapped', [
                'status' => (string) ($payload['status'] ?? ''),
            ]);

            return null;
        }

        $orderId = $payload['order_id'] ?? $payload['orderId'] ?? null;

        return new ShipmentWebhookEvent(
            $status,
            is_numeric($orderId) ? (int) $orderId : null,
            ScalarValue::stringOrNull($payload['external_id'] ?? $payload['id'] ?? null),
            ScalarValue::stringOrNull($payload['tracking_number'] ?? $payload['tracking'] ?? null),
            ScalarValue::stringOrNull($payload['event_id'] ?? $payload['eventId'] ?? null),
            ScalarValue::stringOrNull($payload['carrier'] ?? null),
            $this->safePayload($payload),
        );
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, string>
     */
    private function safePayload(array $payload): array
    {
        $clean = [];
        $labelUrl = ScalarValue::httpUrl($payload['label_url'] ?? null);
        if ($labelUrl !== null) {
            $clean['label_url'] = $labelUrl;
        }
        $carrier = ScalarValue::stringOrNull($payload['carrier'] ?? null);
        if ($carrier !== null) {
            $clean['carrier'] = $carrier;
        }

        return $clean;
    }
}
