# Диагностика

## Доставка не считается по API

- Пустой `api_url` (в `msDelivery.properties` и системных настройках) — skeleton сознательно вызывает стандартную формулу MiniShop3.
- API ответил ошибкой или таймаутом — skeleton пишет безопасный лог и тоже падает в стандартную формулу, чтобы checkout не ломался.
- Включите `debug`, чтобы увидеть HTTP-трассу с замаскированными секретами, и проверьте журнал ошибок MODX.

## Способ доставки не виден на витрине

- Resolver создаёт `msDelivery` неактивным: активируйте его в настройках MiniShop3.
- Проверьте, что `class` способа доставки указывает на класс пакета.
- Публичный список MiniShop3 отдаёт только активные способы.

## Пакет не устанавливается / ошибка FQCN

Колонка `msDelivery.class` — `varchar(255)`. Если FQCN длиннее, resolver пишет ошибку в лог и не создаёт строку. Сократите namespace или имя класса.

## Webhook

URL: `POST {site}/assets/components/minishop3/api.php?route=/api/v1/delivery/webhook/{delivery_id}`.

| Ответ | Причина |
| --- | --- |
| 404 | выключен `ms3_shipment_enabled` или не найден способ доставки |
| 401 | `verifyWebhook()` вернул false: нет подписи или секрета, подпись не совпала |
| 400 | тело не JSON-объект, `parseWebhook()` вернул null или неизвестный статус |
| 409 | событие конфликтует с текущим статусом отправления |

Тело — JSON-объект, не список. Для XML или form-data нужен свой скрипт (см. [provider-porting.md](provider-porting.md)).

## Отправление

- `Shipment not found` при cancel/sync: отправление ещё не создано.
- `Shipment has no external_id`: создание не записало внешний id, проверьте ответ API.
- Конфликт перехода (409): статус из webhook/API не разрешён из текущего. Разрешённые переходы зашиты в `ShipmentLifecycleService`.

## Вкладка менеджера

См. раздел «Отладка» в [manager-tab.md](manager-tab.md).

## Тесты

```bash
composer test
composer phpstan
composer lint
```

Контракт против исходников MiniShop3:

```bash
MS3_SRC=../MiniShop3/core/components/minishop3/src composer test
```

Интеграционных запросов к API перевозчиков тесты не делают.
