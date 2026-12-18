# Разработка и тесты

## Локальный цикл

```bash
composer install
composer test      # PHPUnit
composer phpstan   # PHPStan level 6
composer lint      # PHP CS Fixer, dry-run
```

Исправить стиль: `vendor/bin/php-cs-fixer fix`.

Контракт против исходников MiniShop3:

```bash
MS3_SRC=../MiniShop3/core/components/minishop3/src composer test
```

Тесты не делают запросов к API перевозчиков. Юнит-тесты работают на стабах из `tests/Stubs/minishop3.php`, контрактные проверяют реальные исходники, если задан `MS3_SRC`.

## Структура проекта

```text
msp3DeliverySkeleton/
├── bin/init.php
├── docs/
├── _build/
├── core/components/msp3deliveryskeleton/src/
│   ├── Api/
│   ├── Delivery/SkeletonDelivery.php
│   ├── Shipment/
│   ├── Service/
│   ├── Transport/
│   └── Webhook/
└── assets/components/msp3deliveryskeleton/
```

## Перед релизом

- [ ] Package renamed
- [ ] Namespace renamed
- [ ] Provider class renamed
- [ ] API URL configured
- [ ] Authentication implemented
- [ ] Cost calculation implemented
- [ ] Address mapping implemented
- [ ] Product mapping implemented
- [ ] Weight mapping implemented
- [ ] Dimensions mapping implemented
- [ ] Shipment enabled if required
- [ ] Create shipment implemented
- [ ] Tracking implemented
- [ ] Cancel implemented
- [ ] Webhook implemented
- [ ] Status mapping implemented
- [ ] Secrets protected
- [ ] Manager UI implemented if required
- [ ] PHPUnit
- [ ] PHPStan
- [ ] `ENCRYPT=0 php _build/build.php` (локально) или шифрованный билд с ключом modstore
- [ ] Build successful
- [ ] MODX installation tested
- [ ] MiniShop3 integration tested

## Сборка

См. [installation.md](installation.md). Локально без лицензии: `ENCRYPT=0 php _build/build.php`.

`LICENSE` в корне — лицензия репозитория. `core/components/msp3deliveryskeleton/docs/license.txt` попадает в атрибуты transport-пакета (`_build/build.php`), поэтому остаётся отдельным файлом.
