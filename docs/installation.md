# Установка и сборка

## Требования

- PHP 8.2+
- MODX Revolution 3.x (>= 3.0.3)
- MiniShop3 >= 1.14.0-beta1 (ветка `beta`, проверено на 1.15.0-beta1)

## Подготовка репозитория

Склонируйте репозиторий или скопируйте каталог в `Extras/` рядом с сайтом MODX, чтобы `_build/build.php` нашёл `core/config/config.inc.php`.

```bash
git clone git@github.com:Ibochkarev/msp3DeliverySkeleton.git
cd msp3DeliverySkeleton
composer install
```

## Создание дополнения из шаблона

```bash
git clone git@github.com:Ibochkarev/msp3DeliverySkeleton.git
cp -R msp3DeliverySkeleton ../msp3Cdek
cd ../msp3Cdek
php bin/init.php --name=msp3Cdek --provider=Cdek
```

После init в runtime-коде не остаётся `msp3DeliverySkeleton`, `SkeletonDelivery` и `Ibochkarev\Msp3DeliverySkeleton`. Каталог `bin/` удаляется.

Флаги CLI:

```bash
php bin/init.php --name=msp3Cdek --provider=Cdek
php bin/init.php --name=msp3Cdek --provider=Cdek --keep=shipment
php bin/init.php --name=msp3Cdek --provider=Cdek --keep=shipment,webhook,manager
php bin/init.php --name=msp3Cdek --provider=Cdek --vendor=Ibochkarev --skip-checks
php bin/init.php --name=msp3Cdek --provider=Cdek --no-encrypt
```

- `--name` только в форме `msp3Cdek`, `msp3RussianPost`, `msp3YandexDelivery`. Не пройдут `Cdek`, `ms3Cdek`, `msp3-cdek`.
- `--provider` — имя PHP-класса: `Cdek`, `RussianPost`.
- `--keep=manager` автоматически включает `shipment`.
- `--skip-checks` пропускает `composer install` и `composer test` после генерации.
- `--no-encrypt` ставит `$encryptEnabled = false` в `_build/config.inc.php`. Нужен, если extra не регистрируют в [modstore.pro](https://modstore.pro/info/api).

## Сборка пакета

По умолчанию категория пакета шифруется через `EncryptedVehicle` и ключ с [modstore.pro](https://modstore.pro/info/api). Resolver: [`_build/resolvers/resolve.encryption.php`](../_build/resolvers/resolve.encryption.php).

Локальная сборка без лицензии:

```bash
ENCRYPT=0 php _build/build.php
```

Для каталога modstore:

```bash
php _build/build.php
```

Пакет появится в `core/packages/` сайта MODX. Команд `pnpm` в этом репозитории нет.

## Установка пакета в MODX

1. Установите transport через Package Manager MODX.
2. Активируйте созданный способ доставки: resolver создаёт `msDelivery` неактивным.
3. Заполните `properties` способа доставки или системные настройки (см. [configuration.md](configuration.md)).
4. Проверьте оформление заказа.
