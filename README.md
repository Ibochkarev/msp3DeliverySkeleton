# msp3DeliverySkeleton

Шаблон дополнения доставки для MODX Revolution 3 и MiniShop3.

[![PHP](https://img.shields.io/badge/PHP-%3E%3D8.2-777bb4?style=flat-square)](https://www.php.net/)
[![MODX](https://img.shields.io/badge/MODX-3.x-1f8ceb?style=flat-square)](https://modx.com/)
[![MiniShop3](https://img.shields.io/badge/MiniShop3-%3E%3D1.14.0--beta1-2f9e44?style=flat-square)](https://github.com/modx-pro/MiniShop3)
[![License](https://img.shields.io/badge/license-GPL--2.0--or--later-blue?style=flat-square)](LICENSE)

MODX Revolution 3 + MiniShop3 delivery extra skeleton.

Копируете репозиторий, запускаете `bin/init.php` и получаете пакет вида `msp3Cdek` или `msp3RussianPost`. Код конкретного перевозчика пишете в местах с `// PROVIDER:`.

Это не универсальный logistics-framework. MiniShop3 владеет заказом, способом доставки и lifecycle отправления. Пакет отвечает за API перевозчика, расчёт стоимости и маппинг статусов.

## Возможности

- Расчёт стоимости через `getCost()` MiniShop3
- Fallback на стандартную формулу MiniShop3, если API не настроен или ответил ошибкой
- Опциональное создание, отмена и синхронизация отправления
- Опциональный webhook через стандартный роут MiniShop3
- Опциональная вкладка заказа с действиями перевозчика
- HTTP-клиент на PSR-18, настройки, `OrderData`, маскирование секретов

## Требования

- PHP 8.2+
- MODX Revolution 3.x (>= 3.0.3)
- MiniShop3 >= 1.14.0-beta1 (ветка `beta`, проверено на 1.15.0-beta1)

## Быстрый старт

```bash
git clone git@github.com:Ibochkarev/msp3DeliverySkeleton.git
cd msp3DeliverySkeleton
composer install
php bin/init.php --name=msp3Cdek --provider=Cdek
```

## Документация

- [Установка и сборка](docs/installation.md)
- [Настройки](docs/configuration.md)
- [Архитектура](docs/architecture.md)
- [Разработка провайдера](docs/provider-porting.md)
- [Вкладка менеджера](docs/manager-tab.md)
- [Интеграция с MiniShop3](docs/ms3-integration.md)
- [Диагностика](docs/troubleshooting.md)
- [Разработка и тесты](docs/contributing.md)

## Тесты

```bash
composer test
composer phpstan
composer lint
```

Контракт против исходников MiniShop3: `MS3_SRC=../MiniShop3/core/components/minishop3/src composer test`.

## Лицензия

GPL-2.0-or-later. См. [LICENSE](LICENSE).
