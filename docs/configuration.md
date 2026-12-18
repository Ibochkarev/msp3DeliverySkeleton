# Настройки

Ключи: `api_url`, `api_key`, `account`, `secret`, `test_mode`, `timeout`, `debug`.

Приоритет: `msDelivery.properties`, затем `msp3deliveryskeleton_*`. После init префикс становится именем пакета. Пустое свойство не перекрывает системную настройку.

## msDelivery.properties

Основной источник настроек провайдера. Заполняются в карточке способа доставки MiniShop3, поле `properties` (json):

```json
{
  "api_url": "https://api.example.test",
  "api_key": "sk_live_...",
  "account": "my-account",
  "secret": "webhook-secret",
  "test_mode": true,
  "timeout": 10
}
```

Секреты держите здесь: `properties` видны только менеджерам и не попадают в публичный список способов доставки на витрине (`DeliveryPublicFields`).

## Системные настройки

Резервный источник, если свойства способа доставки пусты. Настройки упаковываются vehicle'ами при установке (`_build/elements/settings.php`); resolver создаёт только namespace:

| Ключ | По умолчанию | Назначение |
| --- | --- | --- |
| `msp3deliveryskeleton_api_url` | пусто | Базовый URL API перевозчика. Пустое значение включает стандартный расчёт MiniShop3 |
| `msp3deliveryskeleton_api_key` | пусто | Bearer-токен или API-ключ |
| `msp3deliveryskeleton_account` | пусто | Идентификатор аккаунта, если перевозчик его требует |
| `msp3deliveryskeleton_secret` | пусто | HMAC или секрет webhook |
| `msp3deliveryskeleton_test_mode` | `true` | Использовать песочницу перевозчика |
| `msp3deliveryskeleton_timeout` | `10` | Таймаут HTTP-запроса для клиента, который создаёт пакет (fallback Guzzle). PSR-18 клиент из MODX использует свою конфигурацию |
| `msp3deliveryskeleton_debug` | `false` | Писать в журнал ошибок MODX HTTP-трассу с маскированием секретов |

Служебные переопределения путей (системные настройки не создаются, есть значения по умолчанию): `msp3deliveryskeleton_core_path`, `msp3deliveryskeleton_assets_url`.

## Поля способа доставки

MiniShop3 хранит способ доставки в `ms3_deliveries`. Провайдеру доступны `name`, `description`, `price`, `weight_price`, `distance_price`, `logo`, `position`, `active`, `class`, `properties`, `validation_rules`, `free_delivery_amount`.

Стандартная формула MiniShop3 использует `free_delivery_amount`, `weight_price` и `price` (число или процент). `distance_price` в ней не участвует.

## Безопасность

Не логируйте `api_key`, `secret`, `authorization`, телефон, email и адрес целиком. `SafeLogger` маскирует эти поля, формат маски для секретов: `********1234` (при длине < 12 — звёзды без хвоста).

Секреты не попадают в exception, лог, webhook payload, manager JSON и `__debugInfo()`. Debug-трасса включается только настройкой `debug`.
