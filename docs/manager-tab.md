# Вкладка менеджера

Опциональная вкладка заказа с действиями перевозчика. Включается `--keep=manager` (автоматически включает `shipment`).

Вкладка ядра `ms3_shipment` уже есть в MiniShop3: она правит статус и трек-номер. Не дублируйте её. Своя вкладка показывает провайдера, external id, tracking, status, накладную и кнопки Create / Cancel / Sync.

## Регистрация вкладки

Скрипт вкладки подключается в `msOnManagerCustomCssJs` при `page === 'order'`:

- `window.MS3OrderTabsRegistry.register({ key, title, type: 'vue', component, position, hideOnCreate })`
- Ключ вкладки: `msp3deliveryskeleton`. Зарезервированы `info`, `products`, `address`, `ms3_shipment`, `history`.
- Ключ `msp3deliveryskeleton` регистрируется один раз, защита от повторной регистрации: флаг на `window`.

Порядок загрузки: бандл `order.min.js` регистрируется через `addVueModule` (`sjscripts`) и исполняется после HTML из `addHtml`. Если скрипт вкладки подключается через `addHtml` как ES-модуль, он успевает раньше, и `MS3OrderTabsRegistry` ещё нет. Тогда заранее создаётся шим:

```js
window.MS3OrderTabsRegistry = {
  pendingTabs: [],
  register(tab) { this.pendingTabs.push(tab); return true },
}
```

Бандл MiniShop3 забирает `pendingTabs` при загрузке и перерегистрирует их. Fallback на приватный глобал не работает: MiniShop3 его не читает.

Модуль вкладки импортирует `vue` и требует import map от VueTools. На странице заказа он уже есть, потому что его требует сам бандл MiniShop3.

## Коннектор

Запросы идут в коннектор MiniShop3 — `ms3.config.connector_url` (`assets/components/minishop3/connector.php`), не в глобальный `connector_url` MODX.

Параметры: `action=MiniShop3\Processors\Api\Router`, `route=/api/mgr/msp3deliveryskeleton/orders/{id}/shipment...`, `HTTP_MODAUTH` = `ms3.config.token` или `MODx.siteId`.

Ответ коннектора — MODX-конверт `{ success, message, total, errors, object }`: полезная нагрузка лежит в `object` (не в `data`). При ошибке `success === false` и текст в `message`.

## Роуты

Фрагмент `core/config/ms3.routes.d/manager/50-msp3deliveryskeleton.php` подключает `core/components/msp3deliveryskeleton/config/routes.manager.php`.

```
GET  /api/mgr/msp3deliveryskeleton/orders/{id}/shipment
POST /api/mgr/msp3deliveryskeleton/orders/{id}/shipment/create
POST /api/mgr/msp3deliveryskeleton/orders/{id}/shipment/cancel
POST /api/mgr/msp3deliveryskeleton/orders/{id}/shipment/sync
```

Middleware: `AuthMiddleware($modx, 'mgr')`. Сигнатура handler: `function (array $vars, modX $modx): Response`.

Права: чтение требует `msorder_view` или `msorder_list`, действия — `msorder_save`. Дополнительно проверяется, что способ доставки заказа принадлежит этому пакету. Действия требуют настроенного `api_url`: при пустом значении возвращается 400.

Ответ роутов: `ShipmentActions::toPublic()` отдаёт whitelist `ShipmentPublicDto` плюс `external_id` и `label_url` из `meta`. Секреты и `meta` целиком не отдаются.

Ошибки: `DeliveryException` отдаётся с её HTTP-статусом (по умолчанию 400; 401/403 перевозчика превращаются в 502, исходный статус — в `data.provider_status`), `ShipmentLifecycleException` — 400/404/409 по типу, остальное — 500.

## Отладка

- Вкладки нет: проверьте, что плагин поймал `msOnManagerCustomCssJs`, вкладка зарегистрирована через `pendingTabs`, а способ доставки заказа принадлежит пакету.
- Запрос 401: нет или протух `HTTP_MODAUTH`.
- Запрос 403: нет прав `msorder_*`.
- Запрос 500 «Shipment lifecycle is unavailable»: не зарегистрирован сервис `ms3_shipment_lifecycle`.
- Пустая вкладка при существующем отправлении: проверьте, что фронт читает `object`, а не `data`.
