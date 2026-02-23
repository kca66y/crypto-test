# Crypto Balance (Laravel)

Минимальный модуль учета крипто-баланса на Laravel: - Баланс считается
из журнала операций (`transactions`) - Депозиты: pending -\> posted по
confirmations - Выводы: HOLD (pending debit) -\> posted или void -
Защита от дублей: ref (депозиты) и Idempotency-Key (выводы) - Суммы
храним int в минимальных единицах (без float)

------------------------------------------------------------------------

## Требования

-   PHP 8.2+
-   Composer
-   MySQL/PostgreSQL

------------------------------------------------------------------------

## Быстрый старт

### Установка

composer install

### Настройка

cp .env.example .env php artisan key:generate

### База

php artisan migrate --seed

### Запуск

php artisan serve --port=8005

API: http://localhost:8005

------------------------------------------------------------------------

## Тесты

php artisan test

------------------------------------------------------------------------

## Примеры API

Баланс: GET /api/crypto/accounts/1/BTC/balance

Депозит: POST /api/crypto/transactions/deposit-webhook

Вывод: POST /api/crypto/transactions/withdraw

Финализация: POST /api/crypto/transactions/{ref}/finalize

------------------------------------------------------------------------

## Автор

Александр Бобров
