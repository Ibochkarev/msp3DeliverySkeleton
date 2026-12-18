<?php

declare(strict_types=1);

namespace Ibochkarev\Msp3DeliverySkeleton\Manager;

use Ibochkarev\Msp3DeliverySkeleton\Api\ApiClient;
use Ibochkarev\Msp3DeliverySkeleton\Api\Signature;
use Ibochkarev\Msp3DeliverySkeleton\Exception\DeliveryException;
use Ibochkarev\Msp3DeliverySkeleton\Service\SafeLogger;
use Ibochkarev\Msp3DeliverySkeleton\Service\Settings;
use Ibochkarev\Msp3DeliverySkeleton\Service\StatusMap;
use Ibochkarev\Msp3DeliverySkeleton\Shipment\SkeletonShipment;
use MiniShop3\Model\msDelivery;
use MiniShop3\Model\msOrder;
use MiniShop3\Router\Response;
use MiniShop3\Services\Shipment\ShipmentLifecycleException;
use MiniShop3\Services\Shipment\ShipmentLifecycleService;
use MiniShop3\Services\Shipment\ShipmentPublicDto;
use MODX\Revolution\modX;
use Throwable;

final class ShipmentActions
{
    /** Permission set: read-only actions. */
    private const PERM_VIEW = ['msorder_view', 'msorder_list'];

    /** Permission set: mutations. */
    private const PERM_SAVE = ['msorder_save'];

    /**
     * @param array<string, mixed> $vars
     */
    public static function get(array $vars, modX $modx): Response
    {
        return self::respond($modx, self::PERM_VIEW, static function () use ($vars, $modx): array {
            $order = self::requireOrder($vars, $modx);
            self::requireDelivery($order, $modx);
            $lifecycle = self::lifecycle($modx);

            return $lifecycle->findByOrderId((int) $order->get('id')) ?? [];
        });
    }

    /**
     * @param array<string, mixed> $vars
     */
    public static function create(array $vars, modX $modx): Response
    {
        return self::mutate($vars, $modx, static fn (SkeletonShipment $shipment, msOrder $order): array => $shipment->create($order));
    }

    /**
     * @param array<string, mixed> $vars
     */
    public static function cancel(array $vars, modX $modx): Response
    {
        return self::mutate($vars, $modx, static fn (SkeletonShipment $shipment, msOrder $order): array => $shipment->cancel($order));
    }

    /**
     * @param array<string, mixed> $vars
     */
    public static function sync(array $vars, modX $modx): Response
    {
        return self::mutate($vars, $modx, static fn (SkeletonShipment $shipment, msOrder $order): array => $shipment->sync($order));
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public static function toPublic(array $row): array
    {
        if ($row === []) {
            return [];
        }
        $public = class_exists(ShipmentPublicDto::class)
            ? ShipmentPublicDto::fromRow($row)
            : [
                'id' => (int) ($row['id'] ?? 0),
                'order_id' => (int) ($row['order_id'] ?? 0),
                'delivery_id' => (int) ($row['delivery_id'] ?? 0),
                'status' => (string) ($row['status'] ?? ''),
                'tracking_number' => $row['tracking_number'] ?? null,
                'carrier' => $row['carrier'] ?? null,
            ];
        $public['external_id'] = $row['external_id'] ?? null;
        $meta = $row['meta'] ?? [];
        $public['label_url'] = is_array($meta) ? ($meta['label_url'] ?? null) : null;

        return $public;
    }

    /**
     * @param array<string, mixed> $vars
     * @param callable(SkeletonShipment, msOrder): array<string, mixed> $action
     */
    private static function mutate(array $vars, modX $modx, callable $action): Response
    {
        return self::respond($modx, self::PERM_SAVE, static function () use ($vars, $modx, $action): array {
            $order = self::requireOrder($vars, $modx);
            $delivery = self::requireDelivery($order, $modx);
            $settings = Settings::fromDelivery($delivery, $modx);
            if (!$settings->isConfigured()) {
                throw new DeliveryException('Delivery provider is not configured', 400);
            }
            $logger = new SafeLogger($modx, $settings->debug());
            $api = ApiClient::fromModx($modx, $settings, new Signature($settings), $logger);
            $shipment = new SkeletonShipment($api, self::lifecycle($modx), new StatusMap(), $logger);

            return $action($shipment, $order);
        });
    }

    /**
     * @param list<string> $permissions
     * @param callable(): array<string, mixed> $action
     */
    private static function respond(modX $modx, array $permissions, callable $action): Response
    {
        if (!self::allowed($modx, $permissions)) {
            return Response::error('Access denied', 403);
        }

        try {
            return Response::success(self::toPublic($action()));
        } catch (DeliveryException $exception) {
            $status = $exception->httpStatus ?? 400;
            if ($status === 401 || $status === 403) {
                // Provider auth errors must not look like MODX session errors.
                $status = 502;
            }

            return Response::error($exception->getMessage(), $status, null, null, [
                'provider_status' => $exception->httpStatus,
            ]);
        } catch (ShipmentLifecycleException $exception) {
            $status = match ($exception->getKind()) {
                ShipmentLifecycleException::KIND_CONFLICT => 409,
                ShipmentLifecycleException::KIND_NOT_FOUND => 404,
                default => 400,
            };
            $modx->lexicon->load('minishop3:default');
            $message = $modx->lexicon($exception->getLexiconKey(), $exception->getPlaceholders());

            return Response::error($message !== '' ? $message : $exception->getMessage(), $status);
        } catch (Throwable $exception) {
            $modx->log(modX::LOG_LEVEL_ERROR, '[msp3DeliverySkeleton] Manager action failed: ' . $exception::class);

            return Response::error('Provider request failed', 500);
        }
    }

    /**
     * @param array<string, mixed> $vars
     */
    private static function requireOrder(array $vars, modX $modx): msOrder
    {
        $order = $modx->getObject(msOrder::class, (int) ($vars['id'] ?? 0));
        if (!$order instanceof msOrder) {
            throw new DeliveryException('Order not found', 404);
        }

        return $order;
    }

    private static function requireDelivery(msOrder $order, modX $modx): msDelivery
    {
        $delivery = $modx->getObject(msDelivery::class, (int) $order->get('delivery_id'));
        if (!$delivery instanceof msDelivery) {
            throw new DeliveryException('Delivery method not found', 400);
        }
        $class = (string) $delivery->get('class');
        if (!str_starts_with($class, 'Ibochkarev\\Msp3DeliverySkeleton\\')) {
            throw new DeliveryException('Delivery method is not this provider', 400);
        }

        return $delivery;
    }

    private static function lifecycle(modX $modx): ShipmentLifecycleService
    {
        $lifecycle = $modx->services->has('ms3_shipment_lifecycle')
            ? $modx->services->get('ms3_shipment_lifecycle')
            : null;
        if (!$lifecycle instanceof ShipmentLifecycleService) {
            throw new DeliveryException('Shipment lifecycle is unavailable', 500);
        }

        return $lifecycle;
    }

    /**
     * @param list<string> $permissions
     */
    private static function allowed(modX $modx, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($modx->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }
}
