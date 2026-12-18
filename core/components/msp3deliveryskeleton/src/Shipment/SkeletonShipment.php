<?php

declare(strict_types=1);

namespace Ibochkarev\Msp3DeliverySkeleton\Shipment;

use Ibochkarev\Msp3DeliverySkeleton\Api\ApiClient;
use Ibochkarev\Msp3DeliverySkeleton\Api\ApiResponse;
use Ibochkarev\Msp3DeliverySkeleton\Delivery\SkeletonDelivery;
use Ibochkarev\Msp3DeliverySkeleton\Exception\DeliveryException;
use Ibochkarev\Msp3DeliverySkeleton\Service\OrderData;
use Ibochkarev\Msp3DeliverySkeleton\Service\SafeLogger;
use Ibochkarev\Msp3DeliverySkeleton\Service\StatusMap;
use Ibochkarev\Msp3DeliverySkeleton\Service\ScalarValue;
use MiniShop3\Controllers\Delivery\ShipmentWebhookEvent;
use MiniShop3\Model\msDelivery;
use MiniShop3\Model\msOrder;
use MiniShop3\Services\Shipment\ShipmentLifecycleException;
use MiniShop3\Services\Shipment\ShipmentLifecycleService;
use MiniShop3\Services\Shipment\ShipmentStatus;

final class SkeletonShipment
{
    /** Statuses after which the same shipment must not be re-created. */
    private const CLOSED_STATUSES = [
        ShipmentStatus::CANCELLED,
        ShipmentStatus::FAILED,
        ShipmentStatus::RETURNED,
    ];

    public function __construct(
        private readonly ApiClient $api,
        private readonly ShipmentLifecycleService $lifecycle,
        private readonly StatusMap $statusMap = new StatusMap(),
        private readonly SafeLogger $logger = new SafeLogger(),
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function create(msOrder $order): array
    {
        $orderId = (int) $order->get('id');
        $existing = $this->lifecycle->findByOrderId($orderId);
        if (is_array($existing) && in_array($existing['status'] ?? '', self::CLOSED_STATUSES, true)) {
            throw new DeliveryException('Shipment is closed and cannot be re-created', 409);
        }
        if (is_array($existing) && $this->nonEmpty($existing['external_id'] ?? null)) {
            return $existing;
        }

        // Claim the local row before the provider call: a plugin veto or API error
        // must not leave a shipment that exists only on the carrier side.
        $this->lifecycle->create($orderId);

        $data = OrderData::fromOrder($order);
        $headers = [];
        // PROVIDER: idempotency
        $headers['Idempotency-Key'] = 'order-' . $orderId;
        // PROVIDER: create shipment
        $response = $this->api->post('/shipments', $this->buildCreateRequest($data), $headers);
        $mapped = $this->mapCreateResponse($response);

        try {
            return $this->lifecycle->applyProviderEvent(
                $this->event(
                    $mapped->status ?? ShipmentStatus::PREPARING,
                    $order,
                    $mapped,
                    'create:' . $mapped->externalId
                ),
                (int) $order->get('delivery_id'),
                $this->provider($order)
            );
        } catch (ShipmentLifecycleException $exception) {
            $this->logger->error('Provider shipment created but lifecycle update failed', [
                'external_id' => $mapped->externalId,
            ]);
            throw new DeliveryException('Provider shipment created, local update failed', 502, null, null, $exception);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function cancel(msOrder $order): array
    {
        $row = $this->requireShipment($order);
        $externalId = (string) ($row['external_id'] ?? '');
        if ($externalId !== '') {
            // PROVIDER: cancel shipment
            $this->api->post('/shipments/' . rawurlencode($externalId) . '/cancel');
        }

        return $this->lifecycle->transition((int) $row['id'], ShipmentStatus::CANCELLED);
    }

    /**
     * @return array<string, mixed>
     */
    public function sync(msOrder $order): array
    {
        $row = $this->requireShipment($order);
        $externalId = (string) ($row['external_id'] ?? '');
        if ($externalId === '') {
            throw new DeliveryException('Shipment has no external_id');
        }
        $response = $this->api->get('/shipments/' . rawurlencode($externalId));
        $mapped = $this->mapResponse($response, '');
        $status = $mapped->status;
        if ($status === null) {
            throw new DeliveryException('Unknown provider status', $response->status(), null, $response->requestId());
        }
        // Include tracking in the event id: the same status with new tracking must
        // not be treated as an already processed event by the lifecycle.
        $eventId = 'sync:' . $status . ':' . substr(sha1(implode('|', [$mapped->externalId, (string) $mapped->trackingNumber])), 0, 12);

        return $this->lifecycle->applyProviderEvent(
            $this->event($status, $order, $mapped, $eventId),
            (int) $order->get('delivery_id'),
            $this->provider($order)
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function buildCreateRequest(OrderData $data): array
    {
        return [
            'order_id' => (int) $data->getOrder()->get('id'),
            'weight' => $data->getWeight(),
            'city' => $data->getCity(),
            'index' => $data->getIndex(),
            'address' => [
                'street' => $data->getStreet(),
                'building' => $data->getBuilding(),
                'room' => $data->getRoom(),
            ],
            'products' => $data->getProducts(),
        ];
    }

    private function mapCreateResponse(ApiResponse $response): ShipmentResponse
    {
        $mapped = $this->mapResponse($response, ShipmentStatus::PREPARING);
        if ($mapped->externalId === '') {
            throw new DeliveryException('Provider shipment id missing', $response->status(), null, $response->requestId());
        }

        return $mapped;
    }

    private function mapResponse(ApiResponse $response, string $defaultStatus): ShipmentResponse
    {
        $json = $response->json();

        return new ShipmentResponse(
            (string) ($json['id'] ?? $json['external_id'] ?? ''),
            ScalarValue::stringOrNull($json['tracking_number'] ?? $json['tracking'] ?? null),
            $this->statusMap->map((string) ($json['status'] ?? $defaultStatus)),
            ScalarValue::httpUrl($json['label_url'] ?? $json['label'] ?? null),
            [],
            ScalarValue::stringOrNull($json['carrier'] ?? null),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function requireShipment(msOrder $order): array
    {
        $row = $this->lifecycle->findByOrderId((int) $order->get('id'));
        if (!is_array($row)) {
            throw new DeliveryException('Shipment not found');
        }

        return $row;
    }

    /**
     * @return array<string, scalar|null>
     */
    private function metaFrom(ShipmentResponse $mapped): array
    {
        $meta = $mapped->meta;
        if ($mapped->labelUrl !== null) {
            $meta['label_url'] = $mapped->labelUrl;
        }

        return $meta;
    }

    private function event(string $status, msOrder $order, ShipmentResponse $mapped, string $eventId): ShipmentWebhookEvent
    {
        $this->logger->debug('Shipment lifecycle event', [
            'event_id' => $eventId,
            'status' => $status,
            'order_id' => (int) $order->get('id'),
        ]);

        return new ShipmentWebhookEvent(
            $status,
            (int) $order->get('id'),
            $mapped->externalId !== '' ? $mapped->externalId : null,
            $mapped->trackingNumber,
            $eventId,
            $mapped->carrier,
            $this->metaFrom($mapped),
        );
    }

    private function nonEmpty(mixed $value): bool
    {
        return is_string($value) && $value !== '';
    }

    /**
     * Same value the lifecycle stores in the shipment `provider` column.
     */
    private function provider(msOrder $order): string
    {
        $delivery = $order->getOne('Delivery');
        $class = $delivery instanceof msDelivery ? $delivery->get('class') : null;

        return is_string($class) && $class !== '' ? $class : SkeletonDelivery::class;
    }
}
