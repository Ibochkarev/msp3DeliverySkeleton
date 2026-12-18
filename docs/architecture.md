# Архитектура

Назад: [README](../README.md). Смежные страницы: [конфигурация](configuration.md), [вкладка менеджера](manager-tab.md), [установка и сборка](installation.md), [интеграция с MiniShop3](ms3-integration.md).

MiniShop3 хранит заказ, способ доставки и отправление. Пакет ходит во внешний API и возвращает числа и события, которые ядро уже умеет принимать.

## Слои

```text
MiniShop3
├── order
├── delivery          ms3_deliveries.class = FQCN
├── shipment          ms3_shipments + ms3_shipment_events
└── lifecycle         ShipmentLifecycleService

Provider
├── authentication    Signature
├── API requests      ApiClient
├── cost              SkeletonDelivery::getCost
├── external IDs      ShipmentResponse
├── statuses          StatusMap
└── webhook parse     WebhookParser
```

## Delivery

`DeliveryService::loadDeliveryController()` делает `new $class($ms3, [])`. `$config` в проде пустой. В тестах туда можно передать `api`, `settings`, `logger`, `orderData`.

`getCost()`:

1. Читает `Settings` из `msDelivery.properties`
2. Пустой `api_url` → `parent::getCost()` (формула MiniShop3)
3. Иначе `OrderData` → `buildCostRequest()` → `ApiClient::post()` → `mapCostResponse()`
4. `DeliveryException` → безопасный лог → снова `parent::getCost()`

В класс доставки не кладите webhook-парсер огромного размера, manager UI и очередь задач.

## Shipment

`ShipmentProviderInterface` не содержит create/cancel/track. Эти действия — методы `SkeletonShipment`. Они вызывают API, затем:

- `create($orderId, $meta)`
- `applyProviderEvent($event, $deliveryId, $provider)`
- `transition($id, cancelled)`

`create()` сначала заводит локальную строку через lifecycle и только потом идёт в API: отказ плагина или ошибка запроса не оставят отправление, существующее только у перевозчика. После ответа API `applyProviderEvent()` пишет `external_id`, `carrier`, tracking и `meta`; `$provider` берётся из `msDelivery.class` — так же, как это делает webhook.

`eventType` должен быть константой `ShipmentStatus`. Переход `preparing → preparing` ядро разрешает. Так записывается `external_id` сразу после создания.

`sync()` передаёт `providerEventId` вида `sync:{status}:{hash tracking/external_id}`, поэтому новый трек-номер при том же статусе не считается уже обработанным событием.

## Webhook

```text
Provider
    ↓
POST /api/v1/delivery/webhook/{delivery_id}
    ↓
DeliveryWebhookController
    ↓
verifyWebhook / parseWebhook
    ↓
ShipmentWebhookEvent
    ↓
ShipmentLifecycleService::applyProviderEvent
```

Провайдер делает authentication, validation, parse и map status. Lifecycle и статус заказа трогает MiniShop3.

## API

`ApiClient` — тонкая обёртка PSR-18: GET, POST, PUT, DELETE, JSON, query, заголовки. Ответ не 2xx становится `DeliveryException` с HTTP status, кодом провайдера и request id. Тело ответа и секреты в сообщение не попадают.

Guzzle берётся из ядра MODX 3. Свой composer vendor в transport не кладётся.

## Settings и OrderData

`Settings` — pattern, не универсальная схема всех перевозчиков. Добавляйте свои ключи в том же классе. Ключи и приоритет источников: [configuration.md](configuration.md).

`OrderData` собирает адрес, товары, вес, суммы и комментарий из `msOrder`, `Address`, `Products`. Квартира в MiniShop3 называется `room`. Габаритов в схеме товара нет: `getDimensions()` читает `options` или возвращает `null`.

Публичные геттеры `OrderData`: `getOrder()`, `getAddress()`, `getProducts()`, `getWeight()`, `getQuantity()`, `getDimensions()`, `getCartCost()`, `getTotal()`, `getDeliveryId()`, `getPaymentId()`, `getPhone()`, `getEmail()`, `getCountry()`, `getRegion()`, `getCity()`, `getStreet()`, `getBuilding()`, `getRoom()`, `getIndex()`, `getComment()`.

Утилиты: `Settings::maskSecret()`, `SafeLogger::redact()`, `ScalarValue::stringOrNull()` и `ScalarValue::httpUrl()`.

## Manager

Фрагмент `core/config/ms3.routes.d/manager/50-*.php` подключает `routes.manager.php`. Handler проверяет mgr-сессию и права `msorder_*`, ответ ограничен whitelist. Вкладка ядра `ms3_shipment` остаётся как есть. Детали: [manager-tab.md](manager-tab.md).

## Build

`_build/build.php` собирает category, plugin `OnMODXInit`, system settings, file vehicles и resolvers. Resolver доставки создаёт неактивный `msDelivery` с FQCN handler. При `encrypt => true` категория уходит в `EncryptedVehicle`. Подробности: [installation.md](installation.md).
