<?php

declare(strict_types=1);

namespace Ibochkarev\Msp3DeliverySkeleton\Api;

use Ibochkarev\Msp3DeliverySkeleton\Service\Settings;
// INIT:webhook:begin
use MiniShop3\Services\Shipment\ShipmentWebhookHmac;

// INIT:webhook:end

/**
 * PROVIDER: authentication. Replace Bearer with API key, Basic, HMAC or custom headers.
 */
final class Signature
{
    public function __construct(private readonly Settings $settings)
    {
    }

    /**
     * @param array<string, string> $headers
     * @return array<string, string>
     */
    public function apply(array $headers, string $method, string $path, string $body): array
    {
        // PROVIDER: authentication
        unset($method, $path, $body);
        $apiKey = $this->settings->apiKey();
        if ($apiKey !== '') {
            $headers['Authorization'] = 'Bearer ' . $apiKey;
        }
        $account = $this->settings->account();
        if ($account !== '') {
            $headers['X-Account'] = $account;
        }

        return $headers;
    }

    // INIT:webhook:begin
    /**
     * @param array<string, string> $headers
     */
    public function verifyWebhook(string $rawBody, array $headers): bool
    {
        // PROVIDER: webhook signature. Add a timestamp/replay check if the carrier sends one.
        $signature = trim($headers['x-signature'] ?? $headers['x-hub-signature'] ?? '');
        foreach (['sha256=', 'sha1='] as $prefix) {
            if (str_starts_with($signature, $prefix)) {
                $signature = substr($signature, strlen($prefix));
                break;
            }
        }
        $secret = $this->settings->secret();
        if ($secret === '' || $signature === '') {
            return false;
        }

        return ShipmentWebhookHmac::verify($rawBody, $signature, $secret);
    }
    // INIT:webhook:end
}
